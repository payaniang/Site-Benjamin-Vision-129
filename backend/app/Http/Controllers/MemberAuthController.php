<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MembershipApplication;
use App\Support\PhoneNumber;
use App\Support\VercelBlobStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class MemberAuthController extends Controller
{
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
        unset($data['profile_photo']);
        $oldProfilePhotoPath = $member->profile_photo_path;
        $member->fill($data);

        if ($profilePhoto) {
            $newProfilePhotoPath = $this->blobStorage->storePublic($profilePhoto, 'profile-photos/members');
            if (! $newProfilePhotoPath) {
                throw new RuntimeException('La photo de profil n’a pas pu être enregistrée.');
            }

            $member->profile_photo_path = $newProfilePhotoPath;
        }

        $member->save();

        if ($profilePhoto && $oldProfilePhotoPath) {
            $this->blobStorage->deletePublic($oldProfilePhotoPath);
        }

        return redirect()->route('member.profile.edit')->with('success', 'Votre profil a été mis à jour.');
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
