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
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AdminController extends Controller
{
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

        return redirect()->route('home');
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
            'current_password' => 'required_with:new_password|current_password',
            'new_password' => 'nullable|string|min:8|confirmed',
        ], [
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'new_password.confirmed' => 'La confirmation du nouveau mot de passe ne correspond pas.',
        ]);

        $newPassword = $data['new_password'] ?? null;
        $profilePhoto = $data['profile_photo'] ?? null;
        unset($data['current_password'], $data['new_password'], $data['profile_photo']);
        $oldProfilePhotoPath = $administrator->profile_photo_path;
        $administrator->fill($data);

        if ($profilePhoto) {
            $newProfilePhotoPath = $this->blobStorage->storePublic($profilePhoto, 'profile-photos/administrators');
            if (! $newProfilePhotoPath) {
                throw new RuntimeException('La photo de profil n’a pas pu être enregistrée.');
            }

            $administrator->profile_photo_path = $newProfilePhotoPath;
        }

        if ($newPassword) {
            $administrator->password = Hash::make($newPassword);
        }

        $administrator->save();

        if ($profilePhoto && $oldProfilePhotoPath) {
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
            'events' => Event::with('phases.media')->latest('created_at')->latest('id')->get(),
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
        return view('admin-posts', ['posts' => Post::latest('created_at')->latest('id')->get()]);
    }

    public function createPost()
    {
        return view('admin-post-create');
    }

    public function editPost(Post $post)
    {
        return view('admin-post-edit', ['post' => $post]);
    }

    public function updatePost(Request $request, Post $post)
    {
        $data = $request->validate([
            'title' => 'required|string|max:180',
            'body' => 'nullable|string|max:10000',
            'type' => 'required|in:article,image,video,interview',
            'media' => 'nullable|file|max:51200|mimes:jpg,jpeg,png,webp,mp4,mov,webm',
            'remove_media' => 'nullable|boolean',
        ]);

        $oldMediaPath = $post->media_path;
        $media = $request->file('media');
        $newMediaPath = $media ? $this->blobStorage->storePublic($media, 'publications') : null;
        if ($media && ! $newMediaPath) {
            throw new RuntimeException('Le fichier de la publication n’a pas pu être enregistré.');
        }

        $post->fill([
            'title' => $data['title'],
            'body' => $data['body'] ?? null,
            'type' => $data['type'],
            'media_path' => $newMediaPath
                ? 'storage/'.$newMediaPath
                : ($request->boolean('remove_media') ? null : $post->media_path),
        ])->save();

        if ($oldMediaPath && ($newMediaPath || $request->boolean('remove_media'))) {
            $this->blobStorage->deletePublic($oldMediaPath);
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
        ]);

        $media = $request->file('media');
        $path = $media ? $this->blobStorage->storePublic($media, 'publications') : null;
        if ($media && ! $path) {
            throw new RuntimeException('Le fichier de la publication n’a pas pu être enregistré.');
        }

        Post::create([
            'title' => $data['title'],
            'body' => $data['body'] ?? null,
            'type' => $data['type'],
            'media_path' => $path ? 'storage/'.$path : null,
            'published_at' => now(),
        ]);

        return redirect()->route('home')->with('success', 'Publication mise en ligne.');
    }

    public function deletePost(Post $post)
    {
        if ($post->media_path) {
            $this->blobStorage->deletePublic($post->media_path);
        }

        $post->delete();

        return redirect()->route('admin.posts.index')->with('success', 'Publication supprimée.');
    }

    public function createEvent()
    {
        return view('admin-event-form', ['event' => new Event()]);
    }

    public function storeEvent(Request $request)
    {
        $event = new Event();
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

        return redirect()->route('events')->with('success', 'Événement ajouté et publié.');
    }

    public function editEvent(Event $event)
    {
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

        return redirect()->route('events')->with('success', 'Événement modifié.');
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
        } elseif ($request->boolean('remove_media')) {
            $this->clearEventMedia($event);
        }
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
            'media' => 'nullable|array',
            'media.*' => 'file|max:51200|mimes:jpg,jpeg,png,gif,webp,mp4,mov,webm,m4v,mp3,wav,m4a,aac,ogg',
        ]);

        $phase = EventPhase::firstOrNew([
            'event_id' => $event->id,
            'phase' => $data['phase'],
        ]);
        $phase->notes = $data['notes'] ?? null;

        $phase->save();

        foreach ($data['media'] ?? [] as $file) {
            $mimeType = $file->getMimeType() ?? '';
            $mediaType = Str::startsWith($mimeType, 'image/')
                ? 'image'
                : (Str::startsWith($mimeType, 'audio/') ? 'audio' : 'video');

            $path = $this->blobStorage->storePublic($file, 'event-phases/'.$event->id);
            if (! $path) {
                throw new RuntimeException('Un fichier de suivi n’a pas pu être enregistré.');
            }

            EventPhaseMedia::create([
                'event_phase_id' => $phase->id,
                'media_type' => $mediaType,
                'file_path' => $path,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            ]);
        }

        return back()->with('success', 'Suivi enregistré.');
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
        unset($data['temporary_password'], $data['profile_photo']);
        $oldProfilePhotoPath = $member->profile_photo_path;
        $member->fill($data);

        if ($temporaryPassword) {
            $member->password = Hash::make($temporaryPassword);
            $member->must_change_password = true;
        }

        $member->save();

        if ($profilePhoto) {
            $newProfilePhotoPath = $this->blobStorage->storePublic($profilePhoto, 'profile-photos/members');
            if (! $newProfilePhotoPath) {
                throw new RuntimeException('La photo de profil n’a pas pu être enregistrée.');
            }

            $member->profile_photo_path = $newProfilePhotoPath;
            $member->save();

            if ($oldProfilePhotoPath) {
                $this->blobStorage->deletePublic($oldProfilePhotoPath);
            }
        }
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
