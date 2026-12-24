<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventPhaseMedia;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\Post;
use App\Models\PostMedia;
use App\Support\PhoneNumber;
use App\Support\VercelBlobStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PublicController extends Controller
{
    private const HOME_PUBLICATION_LIMIT = 6;

    public function home()
    {
        $now = now();
        $upcomingEvents = Event::where('starts_at', '>=', $now)
            ->orderBy('starts_at')
            ->take(4)
            ->get();
        $recentPastEvents = collect();
        $remainingEventSlots = 4 - $upcomingEvents->count();

        if ($remainingEventSlots > 0) {
            $recentPastEvents = Event::where('starts_at', '<', $now)
                ->orderByDesc('starts_at')
                ->take($remainingEventSlots)
                ->get();
        }

        $posts = $this->publishedPostsQuery()
            ->latest('created_at')
            ->latest('id')
            ->take(self::HOME_PUBLICATION_LIMIT)
            ->get();

        return view('home', [
            'posts' => $posts,
            'homeEvents' => $upcomingEvents->concat($recentPastEvents),
        ]);
    }

    public function publications()
    {
        return view('publications', [
            'posts' => $this->publishedPostsQuery()
                ->latest('created_at')
                ->latest('id')
                ->get(),
        ]);
    }

    public function publicationShow(Post $post)
    {
        $post = $this->publishedPostsQuery()->whereKey($post->getKey())->firstOrFail();

        return view('publication-show', [
            'post' => $post,
            'mediaItems' => $post->mediaItems(),
        ]);
    }

    public function downloadPublicationImage(Post $post, VercelBlobStorage $blobStorage)
    {
        abort_unless($this->publishedPostsQuery()->whereKey($post->getKey())->exists(), 404);

        $mediaPath = $post->media_path;
        abort_unless(is_string($mediaPath) && $mediaPath !== '', 404);

        $extension = strtolower(pathinfo($mediaPath, PATHINFO_EXTENSION));
        abort_unless(in_array($extension, ['avif', 'gif', 'jpeg', 'jpg', 'mp4', 'mov', 'png', 'webm', 'webp'], true), 404);

        return $blobStorage->publicFileResponse($mediaPath, $post->title.'.'.$extension);
    }

    public function downloadPublicationMedia(Post $post, PostMedia $media, VercelBlobStorage $blobStorage)
    {
        abort_unless($this->publishedPostsQuery()->whereKey($post->getKey())->exists(), 404);
        abort_unless($post->media()->whereKey($media->getKey())->exists(), 404);

        return $blobStorage->publicFileResponse($media->file_path, $media->original_name);
    }

    public function events()
    {
        return view('events', [
            'events' => Event::with('phases.media')->latest('created_at')->latest('id')->get(),
        ]);
    }

    public function eventShow(Event $event)
    {
        $event->load('phases.media');

        $phaseLabels = [
            'avant' => 'Avant l’événement',
            'pendant' => 'Pendant l’événement',
            'apres' => 'Après l’événement',
        ];

        return view('event-show', [
            'event' => $event,
            'phaseLabels' => $phaseLabels,
            'mediaCount' => $event->phases->sum(fn ($phase) => $phase->media->count()),
        ]);
    }

    public function downloadEventMedia(Event $event, VercelBlobStorage $blobStorage)
    {
        $path = $event->media_path ?: $event->poster_path;
        abort_unless(is_string($path) && $path !== '', 404);

        return $blobStorage->publicFileResponse(
            $path,
            $event->media_name ?: basename(str_replace('\\', '/', $path))
        );
    }

    public function downloadEventPhaseMedia(
        Event $event,
        EventPhaseMedia $media,
        VercelBlobStorage $blobStorage
    ) {
        abort_unless($media->phase()->where('event_id', $event->getKey())->exists(), 404);

        return $blobStorage->publicFileResponse($media->file_path, $media->original_name);
    }

    public function eventFollowUp(Event $event)
    {
        $event->load('phases.media');

        return view('event-followup', [
            'event' => $event,
            'phases' => [
                'avant' => 'Avant l’événement',
                'pendant' => 'Pendant l’événement',
                'apres' => 'Après l’événement',
            ],
            'mediaCount' => $event->phases->sum(fn ($phase) => $phase->media->count()),
        ]);
    }

    public function eventPhase(Event $event, string $phase)
    {
        $phaseLabels = [
            'avant' => 'Avant l’événement',
            'pendant' => 'Pendant l’événement',
            'apres' => 'Après l’événement',
        ];
        abort_unless(isset($phaseLabels[$phase]), 404);

        $phaseRecord = $event->phases()
            ->with('media')
            ->where('phase', $phase)
            ->first();

        return view('event-phase-media', [
            'event' => $event,
            'phaseLabel' => $phaseLabels[$phase],
            'phaseRecord' => $phaseRecord,
            'media' => $phaseRecord?->media ?? collect(),
        ]);
    }

    private function publishedPostsQuery(): Builder
    {
        return Post::query()
            ->with('media')
            ->whereNotNull('published_at')
            ->where('title', '!=', 'Bienvenue sur le site de Benjamin Vision 129');
    }

    public function registrationForm()
    {
        return view('member-register');
    }

    public function registrationConfirmation(Request $request)
    {
        if (! $request->session()->has('pending_membership_application_id')) {
            return redirect()->route('home');
        }

        return view('member-registration-confirmation');
    }

    public function join(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'age' => 'nullable|integer|min:15|max:110',
            'phone' => 'required|string|max:30',
            'city' => 'required|string|max:255',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ]);

        $data['phone'] = PhoneNumber::normalize($data['phone']);

        if (! PhoneNumber::isValidSenegalese($data['phone'])) {
            return back()
                ->withErrors(['phone' => 'Saisissez les 9 chiffres de votre numéro sénégalais après l’indicatif +221.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        $existingMember = Member::where('phone', $data['phone'])->first();

        if ($existingMember?->password) {
            return back()
                ->withErrors(['phone' => 'Un compte membre existe déjà pour ce numéro. Connectez-vous à votre espace membre.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        if ($existingMember && (
            mb_strtolower($existingMember->first_name) !== mb_strtolower($data['first_name'])
            || mb_strtolower($existingMember->last_name) !== mb_strtolower($data['last_name'])
        )) {
            return back()
                ->withErrors(['phone' => 'Ce numéro est déjà associé à un membre. Contactez un administrateur.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        $pendingApplication = MembershipApplication::where('phone', $data['phone'])
            ->where('status', 'nouvelle')
            ->exists();

        if ($pendingApplication) {
            return back()
                ->withErrors(['phone' => 'Une demande est déjà en attente pour ces coordonnées.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        $data['password'] = Hash::make($data['password']);
        unset($data['password_confirmation']);

        $application = MembershipApplication::create($data);
        $request->session()->put('pending_membership_application_id', $application->id);

        return redirect()->route('member.registration.confirmation')->with(
            'membership_notice',
            'Votre demande est en attente de validation. Vous serez connecté automatiquement après son acceptation.'
        );
    }
}
