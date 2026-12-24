<?php

namespace App\Http\Controllers;

use App\Models\Commission;
use App\Models\CommissionFollowUp;
use App\Models\Event;
use App\Models\EventPhase;
use App\Models\EventPhaseMedia;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\Post;
use App\Models\User;
use App\Support\PhoneNumber;
use App\Support\VercelBlobStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AdminController extends Controller
{
    private const MAX_EVENT_MEDIA_SIZE = 35840 * 1024;

    private const MAX_PUBLICATION_MEDIA_SIZE = 51200 * 1024;

    private const MAX_EVENT_PHASE_MEDIA_SIZE = 51200 * 1024;

    private const MAX_PROFILE_PHOTO_SIZE = 5120 * 1024;

    private const PROFILE_PHOTO_CONTENT_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    private const PUBLICATION_MEDIA_CONTENT_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'mp4' => 'video/mp4',
        'mov' => 'video/quicktime',
        'webm' => 'video/webm',
    ];

    private const EVENT_MEDIA_CONTENT_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'mp4' => 'video/mp4',
        'mov' => 'video/quicktime',
        'webm' => 'video/webm',
        'avi' => 'video/x-msvideo',
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    private const EVENT_PHASE_MEDIA_CONTENT_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'mp4' => 'video/mp4',
        'mov' => 'video/quicktime',
        'webm' => 'video/webm',
        'm4v' => 'video/x-m4v',
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'm4a' => 'audio/mp4',
        'aac' => 'audio/aac',
        'ogg' => 'audio/ogg',
    ];

    public function __construct(private readonly VercelBlobStorage $blobStorage)
    {
    }

    public function loginForm()
    {
        if (Auth::check() && Auth::user()->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin-login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'identifier' => 'required|string|max:255',
            'password' => 'required',
        ]);

        $isEmail = filter_var($credentials['identifier'], FILTER_VALIDATE_EMAIL) !== false;
        $identifier = $isEmail
            ? $credentials['identifier']
            : PhoneNumber::normalize($credentials['identifier']);
        $loginCredentials = [
            $isEmail ? 'email' : 'phone' => $identifier,
            'password' => $credentials['password'],
            'is_admin' => true,
        ];

        if (Auth::attempt($loginCredentials, $request->boolean('remember'))) {
            $request->session()->forget('member_id');
            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }

        return back()
            ->withErrors(['identifier' => 'Identifiants administrateur incorrects.'])
            ->onlyInput('identifier');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('skip_splash', true);
    }

    public function dashboard()
    {
        return view('admin', [
            'eventCount' => Event::count(),
            'memberCount' => Member::count(),
            'applicationCount' => MembershipApplication::where('status', 'nouvelle')->count(),
            'postCount' => Post::count(),
            'commissionCount' => Commission::count(),
            'followUpCount' => CommissionFollowUp::count(),
        ]);
    }

    public function administratorsIndex()
    {
        return view('admin-users', [
            'administrators' => User::where('is_admin', true)->orderBy('name')->get(),
        ]);
    }

    public function createAdministrator()
    {
        return view('admin-user-form');
    }

    public function storeAdministrator(Request $request)
    {
        $request->merge([
            'phone' => PhoneNumber::normalize((string) $request->input('phone', '')),
        ]);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'regex:/^\d{9,15}$/', Rule::unique('users', 'phone')],
            'password' => 'required|string|min:8|confirmed',
        ]);

        $administrator = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
        ]);
        $administrator->forceFill(['is_admin' => true])->save();

        return redirect()->route('admin.users.index')->with('success', 'Compte administrateur créé.');
    }

    public function editProfile(Request $request)
    {
        return view('admin-profile', [
            'administrator' => $request->user(),
        ]);
    }

    public function createAdministratorProfilePhotoUploadToken(Request $request)
    {
        return $this->createProfilePhotoUploadToken($request, 'administrators');
    }

    public function createMemberProfilePhotoUploadToken(Request $request)
    {
        return $this->createProfilePhotoUploadToken($request, 'members');
    }

    private function createProfilePhotoUploadToken(Request $request, string $directory)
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

        $pathname = 'profile-photos/'.$directory.'/'.Str::uuid().'.'.$extension;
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
            'signature' => $this->mediaUploadSignature($pathname, $safeName),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $administrator = $request->user();
        $request->merge([
            'phone' => PhoneNumber::normalize((string) $request->input('phone', '')),
        ]);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($administrator->id)],
            'phone' => ['required', 'regex:/^\d{9,15}$/', Rule::unique('users', 'phone')->ignore($administrator->id)],
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'uploaded_profile_photo_path' => 'nullable|string|max:255',
            'uploaded_profile_photo_name' => 'nullable|string|max:255',
            'uploaded_profile_photo_signature' => 'nullable|string|size:64',
            'current_password' => 'required_with:new_password|current_password',
            'new_password' => 'nullable|string|min:8|confirmed',
        ], [
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'new_password.confirmed' => 'La confirmation du nouveau mot de passe ne correspond pas.',
        ]);

        $newPassword = $data['new_password'] ?? null;
        $profilePhoto = $data['profile_photo'] ?? null;
        $uploadedProfilePhoto = $this->validatedUploadedProfilePhoto($data, 'administrators');
        if ($profilePhoto && $uploadedProfilePhoto) {
            throw ValidationException::withMessages([
                'profile_photo' => 'Veuillez sélectionner la photo à envoyer à nouveau.',
            ]);
        }

        unset(
            $data['current_password'],
            $data['new_password'],
            $data['profile_photo'],
            $data['uploaded_profile_photo_path'],
            $data['uploaded_profile_photo_name'],
            $data['uploaded_profile_photo_signature']
        );
        $oldProfilePhotoPath = $administrator->profile_photo_path;
        $administrator->fill($data);

        if ($profilePhoto || $uploadedProfilePhoto) {
            $newProfilePhotoPath = $uploadedProfilePhoto['file_path']
                ?? $this->blobStorage->storePublic($profilePhoto, 'profile-photos/administrators');
            if (! $newProfilePhotoPath) {
                throw new RuntimeException('La photo de profil n’a pas pu être enregistrée.');
            }

            $administrator->profile_photo_path = $newProfilePhotoPath;
        }

        if ($newPassword) {
            $administrator->password = Hash::make($newPassword);
        }

        $administrator->save();

        if (($profilePhoto || $uploadedProfilePhoto) && $oldProfilePhotoPath) {
            $this->blobStorage->deletePublic($oldProfilePhotoPath);
        }

        if ($newPassword) {
            $request->session()->regenerate();
        }

        return redirect()->route('admin.profile.edit')->with('success', 'Votre profil administrateur a été mis à jour.');
    }

    public function eventsIndex()
    {
        return view('admin-events', [
            'events' => Event::with(['creator', 'phases.media'])->latest('created_at')->latest('id')->get(),
        ]);
    }

    public function membersIndex()
    {
        return view('admin-members', [
            'members' => Member::with('commission')->latest()->get(),
        ]);
    }

    public function createMember(Request $request)
    {
        $member = new Member();
        if ($request->filled('commission_id')) {
            $member->commission_id = Commission::findOrFail($request->query('commission_id'))->id;
        }

        return view('admin-member-form', [
            'member' => $member,
            'commissions' => Commission::all(),
        ]);
    }

    public function editMember(Member $member)
    {
        return view('admin-member-form', [
            'member' => $member,
            'commissions' => Commission::all(),
        ]);
    }

    public function applicationsIndex()
    {
        return view('admin-applications', [
            'applications' => MembershipApplication::latest()->get(),
        ]);
    }

    public function postsIndex()
    {
        return view('admin-posts', [
            'posts' => Post::with(['creator', 'media'])->latest('created_at')->latest('id')->get(),
        ]);
    }

    public function createPost()
    {
        return view('admin-post-create');
    }

    public function editPost(Post $post)
    {
        return view('admin-post-edit', ['post' => $post->load('media')]);
    }

    public function createPublicationMediaUploadToken(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'size' => 'required|integer|min:1|max:'.self::MAX_PUBLICATION_MEDIA_SIZE,
        ]);
        $name = basename(str_replace('\\', '/', $data['name']));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $contentType = self::PUBLICATION_MEDIA_CONTENT_TYPES[$extension] ?? null;

        if (! $contentType) {
            throw ValidationException::withMessages([
                'name' => 'Ce format de fichier ne peut pas être envoyé.',
            ]);
        }

        $pathname = 'publications/'.Str::uuid().'.'.$extension;
        $upload = $this->blobStorage->createClientUploadToken(
            $pathname,
            [$contentType],
            self::MAX_PUBLICATION_MEDIA_SIZE
        );

        if (! $upload) {
            return response()->json([
                'message' => 'Le stockage direct des médias n’est pas configuré.',
            ], 503);
        }

        $safeName = Str::limit($name, 255, '');

        return response()->json([
            ...$upload,
            'content_type' => $contentType,
            'name' => $safeName,
            'signature' => $this->mediaUploadSignature($pathname, $safeName),
        ]);
    }

    public function updatePost(Request $request, Post $post)
    {
        $data = $request->validate([
            'title' => 'required|string|max:180',
            'body' => 'nullable|string|max:10000',
            'type' => 'required|in:article,image,video,interview',
            'media' => 'nullable|file|max:51200|mimes:jpg,jpeg,png,webp,mp4,mov,webm',
            'images' => 'nullable|array',
            'images.*' => 'file|max:51200|mimes:jpg,jpeg,png,webp,mp4,mov,webm',
            'uploaded_images' => 'nullable|string|max:50000|json',
            'uploaded_media_path' => 'nullable|string|max:255',
            'uploaded_media_name' => 'nullable|string|max:255',
            'uploaded_media_signature' => 'nullable|string|size:64',
            'remove_media' => 'nullable|boolean',
            'delete_media' => 'nullable|array',
            'delete_media.*' => 'required|integer|distinct|exists:post_media,id',
        ]);
        $uploadedImages = $this->validatedUploadedPublicationImages($data['uploaded_images'] ?? null);
        $uploadedMedia = $this->validatedUploadedPublicationMedia($request);
        $deleteIds = array_map('intval', $data['delete_media'] ?? []);
        $mediaToDelete = $post->media()->whereIn('id', $deleteIds)->get();

        if ($mediaToDelete->count() !== count($deleteIds)) {
            throw ValidationException::withMessages([
                'delete_media' => 'Un média sélectionné ne fait pas partie de cette publication.',
            ]);
        }

        $oldMediaPath = $post->media_path;
        $media = $request->file('media');
        if ($uploadedMedia && $media) {
            throw ValidationException::withMessages([
                'media' => 'Veuillez sélectionner le média à remplacer à nouveau.',
            ]);
        }

        $newMediaPath = $uploadedMedia['file_path'] ?? null;
        if ($media) {
            $storedPath = $this->blobStorage->storePublic($media, 'publications');
            if (! $storedPath) {
                throw new RuntimeException('Le fichier de la publication n’a pas pu être enregistré.');
            }

            $newMediaPath = 'storage/'.$storedPath;
        }

        $post->fill([
            'title' => $data['title'],
            'body' => $data['body'] ?? null,
            'type' => $data['type'],
            'media_path' => $newMediaPath ?: ($request->boolean('remove_media') ? null : $post->media_path),
        ])->save();
        $this->appendPostMedia($post, $uploadedImages, $request->file('images', []));

        if ($oldMediaPath && ($newMediaPath || $request->boolean('remove_media'))) {
            $this->blobStorage->deletePublic($oldMediaPath);
        }

        foreach ($mediaToDelete as $media) {
            $this->blobStorage->deletePublic($media->file_path);
            $media->delete();
        }

        return redirect()->route('admin.posts.index')->with('success', 'Publication modifiée.');
    }

    public function commissionsIndex()
    {
        return view('admin-commissions', [
            'commissions' => Commission::with([
                'members' => fn ($query) => $query->orderBy('first_name')->orderBy('last_name'),
                'followUps' => fn ($query) => $query->latest('created_at')->latest('id'),
            ])->orderBy('name')->get(),
        ]);
    }

    public function createCommission()
    {
        return view('admin-commission-form', ['commission' => new Commission()]);
    }

    public function editCommission(Commission $commission)
    {
        return view('admin-commission-form', ['commission' => $commission]);
    }

    public function confirmDeleteCommission(Commission $commission)
    {
        return view('admin-commission-delete', ['commission' => $commission]);
    }

    public function publish(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:180',
            'body' => 'nullable|string|max:10000',
            'type' => 'required|in:article,image,video,interview',
            'media' => 'nullable|file|max:51200|mimes:jpg,jpeg,png,webp,mp4,mov,webm',
            'images' => 'nullable|array',
            'images.*' => 'file|max:51200|mimes:jpg,jpeg,png,webp,mp4,mov,webm',
            'uploaded_images' => 'nullable|string|max:50000|json',
            'uploaded_media_path' => 'nullable|string|max:255',
            'uploaded_media_name' => 'nullable|string|max:255',
            'uploaded_media_signature' => 'nullable|string|size:64',
        ]);
        $uploadedImages = $this->validatedUploadedPublicationImages($data['uploaded_images'] ?? null);
        $uploadedMedia = $this->validatedUploadedPublicationMedia($request);

        $media = $request->file('media');
        if ($uploadedMedia && $media) {
            throw ValidationException::withMessages([
                'media' => 'Veuillez sélectionner le média à publier à nouveau.',
            ]);
        }

        $path = $uploadedMedia['file_path'] ?? null;
        if ($media) {
            $storedPath = $this->blobStorage->storePublic($media, 'publications');
            if (! $storedPath) {
                throw new RuntimeException('Le fichier de la publication n’a pas pu être enregistré.');
            }

            $path = 'storage/'.$storedPath;
        }

        $post = Post::create([
            'title' => $data['title'],
            'body' => $data['body'] ?? null,
            'type' => $data['type'],
            'media_path' => $path,
            'published_at' => now(),
            'created_by' => Auth::id(),
        ]);
        $this->appendPostMedia($post, $uploadedImages, $request->file('images', []));

        return redirect()->route('home')->with([
            'admin_success' => 'Publication mise en ligne.',
            'skip_splash' => true,
        ]);
    }

    public function deletePost(Post $post)
    {
        if ($post->media_path) {
            $this->blobStorage->deletePublic($post->media_path);
        }

        foreach ($post->media as $media) {
            $this->blobStorage->deletePublic($media->file_path);
        }

        $post->delete();

        return redirect()->route('admin.posts.index')->with('success', 'Publication supprimée.');
    }

    public function createEvent()
    {
        return view('admin-event-form', ['event' => new Event()]);
    }

    public function createEventMediaUploadToken(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'size' => 'required|integer|min:1|max:'.self::MAX_EVENT_MEDIA_SIZE,
        ]);
        $name = basename(str_replace('\\', '/', $data['name']));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $contentType = self::EVENT_MEDIA_CONTENT_TYPES[$extension] ?? null;

        if (! $contentType) {
            throw ValidationException::withMessages([
                'name' => 'Ce format de fichier ne peut pas être envoyé.',
            ]);
        }

        $pathname = 'events/'.Str::uuid().'.'.$extension;
        $upload = $this->blobStorage->createClientUploadToken(
            $pathname,
            [$contentType],
            self::MAX_EVENT_MEDIA_SIZE
        );

        if (! $upload) {
            return response()->json([
                'message' => 'Le stockage direct des fichiers n’est pas configuré.',
            ], 503);
        }

        return response()->json([
            ...$upload,
            'content_type' => $contentType,
            'name' => Str::limit($name, 255, ''),
            'signature' => $this->mediaUploadSignature($pathname, Str::limit($name, 255, '')),
        ]);
    }

    public function createEventPhaseMediaUploadToken(Request $request, Event $event)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'size' => 'required|integer|min:1|max:'.self::MAX_EVENT_PHASE_MEDIA_SIZE,
        ]);
        $name = basename(str_replace('\\', '/', $data['name']));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $contentType = self::EVENT_PHASE_MEDIA_CONTENT_TYPES[$extension] ?? null;

        if (! $contentType) {
            throw ValidationException::withMessages([
                'name' => 'Ce format de fichier ne peut pas être envoyé dans le suivi.',
            ]);
        }

        $pathname = 'event-phases/'.$event->id.'/'.Str::uuid().'.'.$extension;
        $upload = $this->blobStorage->createClientUploadToken(
            $pathname,
            [$contentType],
            self::MAX_EVENT_PHASE_MEDIA_SIZE
        );

        if (! $upload) {
            return response()->json([
                'message' => 'Le stockage direct des médias de suivi n’est pas configuré.',
            ], 503);
        }

        $safeName = Str::limit($name, 255, '');

        return response()->json([
            ...$upload,
            'content_type' => $contentType,
            'name' => $safeName,
            'signature' => $this->mediaUploadSignature($pathname, $safeName),
        ]);
    }

    public function storeEvent(Request $request)
    {
        $event = new Event();
        $event->created_by = Auth::id();
        $event->fill(Arr::only($this->validateEvent($request), [
            'title',
            'description',
            'location',
            'starts_at',
            'ends_at',
            'media_url',
        ]));
        $this->applyEventMedia($request, $event);

        $event->save();

        foreach (['avant', 'pendant', 'apres'] as $phase) {
            EventPhase::firstOrCreate(['event_id' => $event->id, 'phase' => $phase]);
        }

        return redirect()->route('home')->with([
            'admin_success' => 'Événement ajouté et publié.',
            'skip_splash' => true,
        ]);
    }

    public function editEvent(Event $event)
    {
        $event->load('phases.media');

        return view('admin-event-form', compact('event'));
    }

    public function updateEvent(Request $request, Event $event)
    {
        $event->fill(Arr::only($this->validateEvent($request), [
            'title',
            'description',
            'location',
            'starts_at',
            'ends_at',
            'media_url',
        ]));
        $this->applyEventMedia($request, $event);

        $event->save();

        return redirect()->route('events.show', $event)->with('admin_success', 'Événement modifié.');
    }

    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:180',
            'description' => 'nullable|string|max:10000',
            'location' => 'required|string|max:180',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'media' => 'nullable|file|max:35840|mimes:jpg,jpeg,png,webp,gif,mp4,mov,webm,avi,pdf,doc,docx,ppt,pptx,xls,xlsx',
            'media_url' => 'nullable|url:http,https|max:2048',
            'uploaded_media_path' => ['nullable', 'string', 'max:950', 'regex:/^events\/[A-Za-z0-9-]+\.[A-Za-z0-9]+$/'],
            'uploaded_media_name' => 'nullable|string|max:255',
            'uploaded_media_signature' => 'nullable|string|size:64',
        ], [
            'media.max' => 'Le fichier ne doit pas dépasser 35 Mo.',
        ]);
    }

    private function applyEventMedia(Request $request, Event $event): void
    {
        if ($request->hasFile('media')) {
            $file = $request->file('media');
            $mimeType = $file->getMimeType() ?? '';
            $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
            $path = $this->blobStorage->storePublic($file, 'events');

            if (! $path) {
                throw new \RuntimeException('Le fichier de l’événement n’a pas pu être enregistré.');
            }

            $this->clearEventMedia($event);
            $event->media_path = $path;
            $event->media_name = Str::limit($file->getClientOriginalName(), 255, '');
            $event->media_type = str_starts_with($mimeType, 'image/')
                || in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
                    ? 'image'
                    : (str_starts_with($mimeType, 'video/')
                        || in_array($extension, ['mp4', 'mov', 'webm', 'avi'], true)
                            ? 'video'
                            : 'file');
        } elseif ($request->filled('uploaded_media_path')
            || $request->filled('uploaded_media_name')
            || $request->filled('uploaded_media_signature')) {
            $path = (string) $request->input('uploaded_media_path');
            $name = (string) $request->input('uploaded_media_name');
            $signature = (string) $request->input('uploaded_media_signature');
            $expectedSignature = $this->mediaUploadSignature($path, $name);

            if (! hash_equals($expectedSignature, $signature)) {
                throw ValidationException::withMessages([
                    'media' => 'Le fichier envoyé n’a pas pu être vérifié. Veuillez le sélectionner à nouveau.',
                ]);
            }

            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (! isset(self::EVENT_MEDIA_CONTENT_TYPES[$extension])) {
                throw ValidationException::withMessages([
                    'media' => 'Le format du fichier envoyé n’est pas autorisé.',
                ]);
            }

            $this->clearEventMedia($event);
            $event->media_path = $path;
            $event->media_name = Str::limit($name, 255, '');
            $event->media_type = str_starts_with(self::EVENT_MEDIA_CONTENT_TYPES[$extension], 'image/')
                ? 'image'
                : (str_starts_with(self::EVENT_MEDIA_CONTENT_TYPES[$extension], 'video/')
                    ? 'video'
                    : 'file');
        } elseif ($request->boolean('remove_media')) {
            $this->clearEventMedia($event);
        }
    }

    private function validatedUploadedPublicationImages(?string $serialized): array
    {
        if (! $serialized) {
            return [];
        }

        $uploads = json_decode($serialized, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($uploads) || ! array_is_list($uploads)) {
            throw ValidationException::withMessages([
                'images' => 'Les médias envoyés n’ont pas pu être vérifiés.',
            ]);
        }

        $validated = [];
        foreach ($uploads as $upload) {
            $path = is_array($upload) ? ($upload['pathname'] ?? null) : null;
            $name = is_array($upload) ? ($upload['name'] ?? null) : null;
            $signature = is_array($upload) ? ($upload['signature'] ?? null) : null;
            $extension = is_string($path) ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';
            $safeName = is_string($name) ? basename(str_replace('\\', '/', $name)) : '';

            if (! is_string($path)
                || ! preg_match('#^publications/[A-Za-z0-9-]+\.(?:jpg|jpeg|png|webp|mp4|mov|webm)$#D', $path)
                || ! is_string($name)
                || $safeName !== $name
                || ! is_string($signature)
                || ! preg_match('/^[a-f0-9]{64}$/D', $signature)
                || ! isset(self::PUBLICATION_MEDIA_CONTENT_TYPES[$extension])
                || ! hash_equals($this->mediaUploadSignature($path, $name), $signature)) {
                throw ValidationException::withMessages([
                    'images' => 'Un média envoyé n’a pas pu être vérifié. Veuillez le sélectionner à nouveau.',
                ]);
            }

            $validated[] = [
                'file_path' => $path,
                'original_name' => $name,
            ];
        }

        return $validated;
    }

    private function validatedUploadedPublicationMedia(Request $request): ?array
    {
        $path = $request->input('uploaded_media_path');
        $name = $request->input('uploaded_media_name');
        $signature = $request->input('uploaded_media_signature');

        if ($path === null && $name === null && $signature === null) {
            return null;
        }

        $extension = is_string($path) ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';
        $safeName = is_string($name) ? basename(str_replace('\\', '/', $name)) : '';
        if (! is_string($path)
            || ! preg_match('#^publications/[A-Za-z0-9-]+\.(?:jpg|jpeg|png|webp|mp4|mov|webm)$#D', $path)
            || ! is_string($name)
            || $safeName !== $name
            || ! is_string($signature)
            || ! preg_match('/^[a-f0-9]{64}$/D', $signature)
            || ! isset(self::PUBLICATION_MEDIA_CONTENT_TYPES[$extension])
            || ! hash_equals($this->mediaUploadSignature($path, $name), $signature)) {
            throw ValidationException::withMessages([
                'media' => 'Le fichier envoyé n’a pas pu être vérifié. Veuillez le sélectionner à nouveau.',
            ]);
        }

        return [
            'file_path' => $path,
            'original_name' => $name,
        ];
    }

    private function validatedUploadedEventPhaseMedia(?string $serialized, Event $event): array
    {
        if (! $serialized) {
            return [];
        }

        $uploads = json_decode($serialized, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($uploads) || ! array_is_list($uploads)) {
            throw ValidationException::withMessages([
                'media' => 'Les fichiers de suivi envoyés n’ont pas pu être vérifiés.',
            ]);
        }

        $validated = [];
        foreach ($uploads as $upload) {
            $path = is_array($upload) ? ($upload['pathname'] ?? null) : null;
            $name = is_array($upload) ? ($upload['name'] ?? null) : null;
            $signature = is_array($upload) ? ($upload['signature'] ?? null) : null;
            $extension = is_string($path) ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';
            $safeName = is_string($name) ? basename(str_replace('\\', '/', $name)) : '';
            $eventPath = '#^event-phases/'.preg_quote((string) $event->id, '#').'/[A-Za-z0-9-]+\.(?:'
                .implode('|', array_keys(self::EVENT_PHASE_MEDIA_CONTENT_TYPES)).')$#D';

            if (! is_string($path)
                || ! preg_match($eventPath, $path)
                || ! is_string($name)
                || $safeName !== $name
                || ! is_string($signature)
                || ! preg_match('/^[a-f0-9]{64}$/D', $signature)
                || ! isset(self::EVENT_PHASE_MEDIA_CONTENT_TYPES[$extension])
                || ! hash_equals($this->mediaUploadSignature($path, $name), $signature)) {
                throw ValidationException::withMessages([
                    'media' => 'Un fichier de suivi n’a pas pu être vérifié. Veuillez le sélectionner à nouveau.',
                ]);
            }

            $contentType = self::EVENT_PHASE_MEDIA_CONTENT_TYPES[$extension];
            $validated[] = [
                'file_path' => $path,
                'original_name' => $name,
                'media_type' => str_starts_with($contentType, 'image/')
                    ? 'image'
                    : (str_starts_with($contentType, 'audio/')
                        ? 'audio'
                        : (str_starts_with($contentType, 'video/') ? 'video' : 'file')),
            ];
        }

        return $validated;
    }

    private function appendPostMedia(Post $post, array $uploadedImages, array $files): void
    {
        $media = $uploadedImages;

        foreach ($files as $file) {
            $path = $this->blobStorage->storePublic($file, 'publications');
            if (! $path) {
                throw new RuntimeException('Un média de la publication n’a pas pu être enregistré.');
            }

            $media[] = [
                'file_path' => 'storage/'.$path,
                'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
            ];
        }

        if ($media) {
            $post->media()->createMany($media);
        }
    }

    private function mediaUploadSignature(string $pathname, string $name): string
    {
        return hash_hmac('sha256', $pathname."\n".$name, (string) config('app.key'));
    }

    private function clearEventMedia(Event $event): void
    {
        if ($event->media_path) {
            $this->blobStorage->deletePublic($event->media_path);
        }

        if ($event->poster_path) {
            $this->blobStorage->deletePublic($event->poster_path);
        }

        $event->media_path = null;
        $event->media_name = null;
        $event->media_type = null;
        $event->poster_path = null;
    }

    public function deleteEvent(Event $event)
    {
        if ($event->media_path) {
            $this->blobStorage->deletePublic($event->media_path);
        }

        if ($event->poster_path) {
            $this->blobStorage->deletePublic($event->poster_path);
        }

        $event->delete();

        return back()->with('success', 'Événement supprimé.');
    }

    public function savePhase(Request $request, Event $event)
    {
        $data = $request->validate([
            'phase' => 'required|in:avant,pendant,apres',
            'notes' => 'nullable|string|max:20000',
            'report' => 'nullable|string|max:20000',
            'observations' => 'nullable|string|max:20000',
            'media' => 'nullable|array',
            'media.*' => 'file|max:51200|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,ppt,pptx,xls,xlsx,mp4,mov,webm,m4v,mp3,wav,m4a,aac,ogg',
            'uploaded_media' => 'nullable|string|max:100000|json',
            'delete_media' => 'nullable|array',
            'delete_media.*' => 'required|integer|distinct|exists:event_phase_media,id',
        ]);
        $uploadedMedia = $this->validatedUploadedEventPhaseMedia($data['uploaded_media'] ?? null, $event);
        $files = $data['media'] ?? [];
        if ($uploadedMedia && $files) {
            throw ValidationException::withMessages([
                'media' => 'Veuillez envoyer les nouveaux fichiers séparément.',
            ]);
        }

        $phase = EventPhase::firstOrNew([
            'event_id' => $event->id,
            'phase' => $data['phase'],
        ]);
        $deleteIds = array_map('intval', $data['delete_media'] ?? []);
        $mediaToDelete = $phase->exists
            ? $phase->media()->whereIn('id', $deleteIds)->get()
            : collect();

        if ($mediaToDelete->count() !== count($deleteIds)) {
            throw ValidationException::withMessages([
                'delete_media' => 'Un média sélectionné ne fait pas partie de cette étape.',
            ]);
        }

        $phase->fill([
            'notes' => $data['notes'] ?? null,
            'report' => $data['report'] ?? null,
            'observations' => $data['observations'] ?? null,
        ]);

        foreach ($files as $file) {
            $mimeType = $file->getMimeType() ?? '';
            $mediaType = Str::startsWith($mimeType, 'image/')
                ? 'image'
                : (Str::startsWith($mimeType, 'audio/')
                    ? 'audio'
                    : (Str::startsWith($mimeType, 'video/') ? 'video' : 'file'));

            $path = $this->blobStorage->storePublic($file, 'event-phases/'.$event->id);
            if (! $path) {
                throw new RuntimeException('Un fichier de suivi n’a pas pu être enregistré.');
            }

            $uploadedMedia[] = [
                'media_type' => $mediaType,
                'file_path' => $path,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            ];
        }

        $phase->save();

        foreach ($uploadedMedia as $media) {
            EventPhaseMedia::create([
                'event_phase_id' => $phase->id,
                ...$media,
            ]);
        }

        foreach ($mediaToDelete as $media) {
            $this->blobStorage->deletePublic($media->file_path);
            $media->delete();
        }

        return redirect()->route('events.show', $event)->with('admin_success', 'Suivi de l’événement mis à jour.');
    }

    public function saveCommission(Request $request)
    {
        Commission::create($request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:5000',
            'responsible' => 'nullable|string|max:150',
        ]));

        return redirect()->route('admin.commissions.index')->with('success', 'Commission ajoutée.');
    }

    public function updateCommission(Request $request, Commission $commission)
    {
        $commission->fill($request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:5000',
            'responsible' => 'nullable|string|max:150',
        ]))->save();

        return redirect()->route('admin.commissions.index')->with('success', 'Commission modifiée.');
    }

    public function deleteCommission(Commission $commission)
    {
        $commission->delete();

        return redirect()->route('admin.commissions.index')->with('success', 'Commission supprimée. Ses membres ne sont plus affectés à une commission.');
    }

    public function followUpsIndex(Request $request)
    {
        return view('admin-followups', [
            'selectedCommissionId' => $request->query('commission_id'),
            'commissions' => Commission::with([
                'followUps' => fn ($query) => $query->latest('created_at')->latest('id'),
            ])->orderBy('name')->get(),
            'unassignedFollowUps' => CommissionFollowUp::whereNull('commission_id')
                ->latest('created_at')
                ->latest('id')
                ->get()
                ->groupBy('commission_name'),
        ]);
    }

    public function storeFollowUp(Request $request)
    {
        $data = $request->validate([
            'commission_id' => 'required|exists:commissions,id',
            'title' => 'required|string|max:180',
            'report' => 'nullable|string|max:20000',
            'observations' => 'nullable|string|max:20000',
            'attachment' => 'nullable|file|max:51200',
        ]);

        if (! ($data['report'] ?? null) && ! ($data['observations'] ?? null) && ! $request->hasFile('attachment')) {
            throw ValidationException::withMessages([
                'report' => 'Ajoutez un compte rendu, un constat ou un fichier.',
            ]);
        }

        $commission = Commission::findOrFail($data['commission_id']);
        $attachment = $request->file('attachment');
        $attachmentPath = $attachment
            ? $this->blobStorage->storePrivate($attachment, 'commission-followups')
            : null;

        if ($attachment && ! $attachmentPath) {
            throw new RuntimeException('Le fichier du suivi n’a pas pu être enregistré.');
        }

        CommissionFollowUp::create([
            'commission_id' => $commission->id,
            'commission_name' => $commission->name,
            'user_id' => $request->user()->id,
            'author_name' => $request->user()->name,
            'title' => $data['title'],
            'report' => $data['report'] ?? null,
            'observations' => $data['observations'] ?? null,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachment
                ? mb_substr($attachment->getClientOriginalName(), 0, 255)
                : null,
        ]);

        return redirect()->route('admin.followups.index')->with('success', 'Suivi enregistré pour '.$commission->name.'.');
    }

    public function editFollowUp(Request $request, CommissionFollowUp $followUp)
    {
        $this->ensureFollowUpOwner($request, $followUp);

        return view('admin-followup-edit', [
            'followUp' => $followUp,
            'commissions' => Commission::orderBy('name')->get(),
        ]);
    }

    public function updateFollowUp(Request $request, CommissionFollowUp $followUp)
    {
        $this->ensureFollowUpOwner($request, $followUp);

        $data = $request->validate([
            'commission_id' => 'required|exists:commissions,id',
            'title' => 'required|string|max:180',
            'report' => 'nullable|string|max:20000',
            'observations' => 'nullable|string|max:20000',
            'attachment' => 'nullable|file|max:51200',
            'remove_attachment' => 'nullable|boolean',
        ]);

        $attachment = $request->file('attachment');
        $newAttachmentPath = $attachment
            ? $this->blobStorage->storePrivate($attachment, 'commission-followups')
            : null;
        if ($attachment && ! $newAttachmentPath) {
            throw new RuntimeException('Le fichier du suivi n’a pas pu être enregistré.');
        }

        $removeAttachment = $request->boolean('remove_attachment');
        if (! ($data['report'] ?? null)
            && ! ($data['observations'] ?? null)
            && ! $newAttachmentPath
            && ! ($followUp->attachment_path && ! $removeAttachment)) {
            throw ValidationException::withMessages([
                'report' => 'Ajoutez un compte rendu, un constat ou un fichier.',
            ]);
        }

        $commission = Commission::findOrFail($data['commission_id']);
        $oldAttachmentPath = $followUp->attachment_path;
        $followUp->fill([
            'commission_id' => $commission->id,
            'commission_name' => $commission->name,
            'title' => $data['title'],
            'report' => $data['report'] ?? null,
            'observations' => $data['observations'] ?? null,
            'attachment_path' => $newAttachmentPath
                ?: ($removeAttachment ? null : $followUp->attachment_path),
            'attachment_name' => $attachment
                ? mb_substr($attachment->getClientOriginalName(), 0, 255)
                : ($removeAttachment ? null : $followUp->attachment_name),
        ])->save();

        if ($oldAttachmentPath && ($newAttachmentPath || $removeAttachment)) {
            $this->blobStorage->deletePrivate($oldAttachmentPath);
        }

        return redirect()->route('admin.followups.index')->with('success', 'Suivi modifié.');
    }

    public function deleteFollowUp(Request $request, CommissionFollowUp $followUp)
    {
        $this->ensureFollowUpOwner($request, $followUp);

        if ($followUp->attachment_path) {
            $this->blobStorage->deletePrivate($followUp->attachment_path);
        }

        $followUp->delete();

        return redirect()->route('admin.followups.index')->with('success', 'Suivi supprimé.');
    }

    private function ensureFollowUpOwner(Request $request, CommissionFollowUp $followUp): void
    {
        abort_unless($followUp->user_id && $followUp->user_id === $request->user()->id, 403);
    }

    public function viewFollowUpAttachment(CommissionFollowUp $followUp)
    {
        abort_unless($followUp->attachment_path, 404);
        return $this->blobStorage->privateFileResponse(
            $followUp->attachment_path,
            $followUp->attachment_name ?? 'document',
            'inline'
        );
    }

    public function downloadFollowUpAttachment(CommissionFollowUp $followUp)
    {
        abort_unless($followUp->attachment_path, 404);
        return $this->blobStorage->privateFileResponse(
            $followUp->attachment_path,
            $followUp->attachment_name ?? 'document',
            'attachment'
        );
    }

    public function saveMember(Request $request)
    {
        $data = $this->validateMember($request);
        $member = new Member();
        $this->fillMember($member, $data);

        return redirect()->route('admin.members.index')->with('success', 'Membre ajouté avec succès.');
    }

    public function updateMember(Request $request, Member $member)
    {
        $data = $this->validateMember($request, $member);
        $this->fillMember($member, $data);

        return redirect()->route('admin.members.index')->with('success', 'Membre modifié avec succès.');
    }

    private function validateMember(Request $request, ?Member $member = null): array
    {
        $request->merge([
            'phone' => PhoneNumber::normalize((string) $request->input('phone', '')),
        ]);
        $uniquePhone = Rule::unique('members', 'phone');

        if ($member?->exists) {
            $uniquePhone->ignore($member->getKey());
        }

        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'age' => 'nullable|integer|min:15|max:110',
            'phone' => ['required', 'regex:/^\d{9}$/', $uniquePhone],
            'city' => 'nullable|string|max:255',
            'commission_id' => 'nullable|exists:commissions,id',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'uploaded_profile_photo_path' => 'nullable|string|max:255',
            'uploaded_profile_photo_name' => 'nullable|string|max:255',
            'uploaded_profile_photo_signature' => 'nullable|string|size:64',
            'temporary_password' => $member?->exists
                ? 'nullable|string|min:8|confirmed'
                : 'prohibited',
        ]);

        if (MembershipApplication::where('phone', $data['phone'])->where('status', 'nouvelle')->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'Ce numéro est utilisé par une demande d’adhésion en attente.',
            ]);
        }

        return $data;
    }

    private function fillMember(Member $member, array $data): void
    {
        $temporaryPassword = $data['temporary_password'] ?? null;
        $profilePhoto = $data['profile_photo'] ?? null;
        $uploadedProfilePhoto = $this->validatedUploadedProfilePhoto($data, 'members');
        if ($profilePhoto && $uploadedProfilePhoto) {
            throw ValidationException::withMessages([
                'profile_photo' => 'Veuillez sélectionner la photo à envoyer à nouveau.',
            ]);
        }

        unset(
            $data['temporary_password'],
            $data['profile_photo'],
            $data['uploaded_profile_photo_path'],
            $data['uploaded_profile_photo_name'],
            $data['uploaded_profile_photo_signature']
        );
        $oldProfilePhotoPath = $member->profile_photo_path;
        $member->fill($data);

        if ($temporaryPassword) {
            $member->password = Hash::make($temporaryPassword);
            $member->must_change_password = true;
        }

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
    }

    private function validatedUploadedProfilePhoto(array $data, string $directory): ?array
    {
        $path = $data['uploaded_profile_photo_path'] ?? null;
        $name = $data['uploaded_profile_photo_name'] ?? null;
        $signature = $data['uploaded_profile_photo_signature'] ?? null;

        if (in_array($path, [null, ''], true)
            && in_array($name, [null, ''], true)
            && in_array($signature, [null, ''], true)) {
            return null;
        }

        $safeName = is_string($name) ? basename(str_replace('\\', '/', $name)) : '';
        if (! is_string($path)
            || ! preg_match('#^profile-photos/'.preg_quote($directory, '#').'/[A-Za-z0-9-]+\.(?:jpg|jpeg|png|webp)$#D', $path)
            || ! is_string($name)
            || $safeName !== $name
            || ! is_string($signature)
            || ! preg_match('/^[a-f0-9]{64}$/D', $signature)
            || ! hash_equals($this->mediaUploadSignature($path, $name), $signature)) {
            throw ValidationException::withMessages([
                'profile_photo' => 'La photo envoyée n’a pas pu être vérifiée. Veuillez la sélectionner à nouveau.',
            ]);
        }

        return ['file_path' => $path];
    }

    public function deleteMember(Member $member)
    {
        if ($member->profile_photo_path) {
            $this->blobStorage->deletePublic($member->profile_photo_path);
        }

        $member->delete();

        return redirect()->route('admin.members.index')->with('success', 'Membre supprimé.');
    }

    public function reviewApplication(Request $request, MembershipApplication $application)
    {
        $data = $request->validate([
            'status' => 'required|in:nouvelle,acceptee,refusee',
        ]);

        DB::transaction(function () use ($application, $data): void {
            if ($data['status'] === 'acceptee') {
                $member = Member::firstOrNew([
                    'first_name' => $application->first_name,
                    'last_name' => $application->last_name,
                    'phone' => $application->phone,
                ]);

                if (! $member->exists) {
                    $member->age = $application->age;
                    $member->city = $application->city;
                }

                if ($application->password) {
                    $member->password = $application->password;
                    $member->must_change_password = false;
                }

                $member->save();
            }

            $application->update($data);
        });

        return redirect()->route('admin.applications.index')->with('success', 'Demande mise à jour.');
    }
}
