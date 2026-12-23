<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MembershipApplication;
use App\Support\PhoneNumber;
use App\Support\VercelBlobStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MemberAuthController extends Controller
{
    private const MAX_PROFILE_PHOTO_SIZE = 5120 * 1024;

    private const PROFILE_PHOTO_CONTENT_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    public function __construct(private readonly VercelBlobStorage $blobStorage)
    {
    }

    public function loginForm(Request $request)
    {
        if ($request->session()->has('member_id')) {
            return redirect()->route('member.profile.edit');
        }

        return view('member-login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'phone' => 'required|string|max:30',
            'password' => 'required|string',
        ]);

        $phone = PhoneNumber::normalize($credentials['phone']);

        if (! PhoneNumber::isValidSenegalese($phone)) {
            return back()
                ->withErrors(['phone' => 'Saisissez les 9 chiffres de votre numéro après l’indicatif +221.'])
                ->onlyInput('phone');
        }

        $member = Member::where('phone', $phone)->first();

        if (! $member || ! $member->password) {
            $application = MembershipApplication::where('phone', $phone)
                ->latest('id')
                ->first();

            if ($application && Hash::check($credentials['password'], $application->password ?? '')) {
                if ($application->status === 'nouvelle') {
                    return back()
                        ->withErrors(['phone' => 'Veuillez attendre que l’administrateur accepte votre demande avant de vous connecter.'])
                        ->onlyInput('phone');
                }

                if ($application->status === 'refusee') {
                    return back()
                        ->withErrors(['phone' => 'Votre demande a été refusée. Vous ne pouvez pas devenir membre de l’association. Veuillez nous contacter au +221 78 191 68 48 ou au +221 78 918 40 34, ou par e-mail à n.paya04@gmail.com.'])
                        ->onlyInput('phone');
                }
            }

            return back()
                ->withErrors(['phone' => 'Aucun compte membre actif ne correspond à ce numéro. Inscrivez-vous grâce au lien ci-dessus.'])
                ->onlyInput('phone');
        }

        if (! Hash::check($credentials['password'], $member->password)) {
            return back()
                ->withErrors(['password' => 'Le mot de passe est incorrect.'])
                ->onlyInput('phone');
        }

        Auth::logout();
        $request->session()->forget('pending_membership_application_id');
        $request->session()->forget('member_id');
        $request->session()->regenerate();
        $request->session()->put('member_id', $member->id);

        return $member->must_change_password
            ? redirect()->route('member.password.edit')
            : redirect()->route('member.profile.edit');
    }

    public function checkRegistrationStatus(Request $request)
    {
        $applicationId = $request->session()->get('pending_membership_application_id');

        if (! $applicationId) {
            return response()->json(['status' => 'unavailable']);
        }

        $application = MembershipApplication::find($applicationId);

        if (! $application) {
            $request->session()->forget('pending_membership_application_id');

            return response()->json(['status' => 'unavailable']);
        }

        if ($application->status === 'nouvelle') {
            return response()->json(['status' => 'pending']);
        }

        if ($application->status === 'refusee') {
            $request->session()->forget('pending_membership_application_id');

            return response()->json(['status' => 'refused']);
        }

        if ($application->status !== 'acceptee') {
            $request->session()->forget('pending_membership_application_id');

            return response()->json(['status' => 'unavailable']);
        }

        $member = Member::where('first_name', $application->first_name)
            ->where('last_name', $application->last_name)
            ->where('phone', $application->phone)
            ->first();

        if (! $member || ! $member->password) {
            abort(409, 'Le compte membre accepté est introuvable ou incomplet.');
        }

        Auth::logout();
        $request->session()->forget('pending_membership_application_id');
        $request->session()->regenerate();
        $request->session()->put('member_id', $member->id);

        return response()->json([
            'status' => 'accepted',
            'redirect' => route('member.profile.edit'),
        ]);
    }

    public function editProfile(Request $request)
    {
        return view('member-profile-edit', [
            'member' => $request->attributes->get('member'),
        ]);
    }

    public function createProfilePhotoUploadToken(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'size' => 'required|integer|min:1|max:'.self::MAX_PROFILE_PHOTO_SIZE,
        ]);
        $name = basename(str_replace('\\', '/', $data['name']));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $contentType = self::PROFILE_PHOTO_CONTENT_TYPES[$extension] ?? null;

        if (! $contentType) {
            throw ValidationException::withMessages([
                'name' => 'Seules les images JPG, PNG ou WebP sont autorisées.',
            ]);
        }

        $pathname = 'profile-photos/members/'.Str::uuid().'.'.$extension;
        $upload = $this->blobStorage->createClientUploadToken(
            $pathname,
            [$contentType],
            self::MAX_PROFILE_PHOTO_SIZE
        );

        if (! $upload) {
            return response()->json([
                'message' => 'Le stockage direct des photos n’est pas configuré.',
            ], 503);
        }

        $safeName = Str::limit($name, 255, '');

        return response()->json([
            ...$upload,
            'content_type' => $contentType,
            'name' => $safeName,
            'signature' => $this->profilePhotoUploadSignature($pathname, $safeName),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $member = $request->attributes->get('member');
        $phone = PhoneNumber::normalize((string) $request->input('phone', ''));
        $request->merge(['phone' => $phone]);

        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'age' => 'nullable|integer|min:15|max:110',
            'phone' => 'required|regex:/^\d{9}$/',
            'city' => 'required|string|max:255',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'uploaded_profile_photo_path' => 'nullable|string|max:255',
            'uploaded_profile_photo_name' => 'nullable|string|max:255',
            'uploaded_profile_photo_signature' => 'nullable|string|size:64',
        ], [
            'phone.regex' => 'Saisissez les 9 chiffres de votre numéro sénégalais après l’indicatif +221.',
        ]);

        $phoneInUse = Member::where('phone', $data['phone'])
            ->where('id', '!=', $member->id)
            ->exists();
        $phoneHasPendingApplication = MembershipApplication::where('phone', $data['phone'])
            ->where('status', 'nouvelle')
            ->exists();

        if ($phoneInUse || $phoneHasPendingApplication) {
            return back()
                ->withErrors(['phone' => 'Ce numéro est déjà associé à un compte ou à une demande en attente.'])
                ->withInput();
        }

        $profilePhoto = $data['profile_photo'] ?? null;
        $uploadedProfilePhoto = $this->validatedUploadedProfilePhoto($data);
        if ($profilePhoto && $uploadedProfilePhoto) {
            throw ValidationException::withMessages([
                'profile_photo' => 'Veuillez sélectionner la photo à envoyer à nouveau.',
            ]);
        }

        unset(
            $data['profile_photo'],
            $data['uploaded_profile_photo_path'],
            $data['uploaded_profile_photo_name'],
            $data['uploaded_profile_photo_signature']
        );
        $oldProfilePhotoPath = $member->profile_photo_path;
        $member->fill($data);

        if ($profilePhoto || $uploadedProfilePhoto) {
            $newProfilePhotoPath = $uploadedProfilePhoto['file_path']
                ?? $this->blobStorage->storePublic($profilePhoto, 'profile-photos/members');
            if (! $newProfilePhotoPath) {
                throw new RuntimeException('La photo de profil n’a pas pu être enregistrée.');
            }

            $member->profile_photo_path = $newProfilePhotoPath;
        }

        $member->save();

        if (($profilePhoto || $uploadedProfilePhoto) && $oldProfilePhotoPath) {
            $this->blobStorage->deletePublic($oldProfilePhotoPath);
        }

        return redirect()->route('member.profile.edit')->with('success', 'Votre profil a été mis à jour.');
    }

    private function validatedUploadedProfilePhoto(array $data): ?array
    {
        $path = $data['uploaded_profile_photo_path'] ?? null;
        $name = $data['uploaded_profile_photo_name'] ?? null;
        $signature = $data['uploaded_profile_photo_signature'] ?? null;

        if ($path === null && $name === null && $signature === null) {
            return null;
        }

        $safeName = is_string($name) ? basename(str_replace('\\', '/', $name)) : '';
        if (! is_string($path)
            || ! preg_match('#^profile-photos/members/[A-Za-z0-9-]+\.(?:jpg|jpeg|png|webp)$#D', $path)
            || ! is_string($name)
            || $safeName !== $name
            || ! is_string($signature)
            || ! preg_match('/^[a-f0-9]{64}$/D', $signature)
            || ! hash_equals($this->profilePhotoUploadSignature($path, $name), $signature)) {
            throw ValidationException::withMessages([
                'profile_photo' => 'La photo envoyée n’a pas pu être vérifiée. Veuillez la sélectionner à nouveau.',
            ]);
        }

        return ['file_path' => $path];
    }

    private function profilePhotoUploadSignature(string $pathname, string $name): string
    {
        return hash_hmac('sha256', $pathname."\n".$name, (string) config('app.key'));
    }

    public function editPassword()
    {
        return view('member-password');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $member = $request->attributes->get('member');
        $member->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ])->save();

        return redirect()->route('member.profile.edit')->with('success', 'Votre mot de passe a été modifié.');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['member_id', 'success', 'membership_notice']);
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('skip_splash', true);
    }
}
