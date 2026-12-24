<?php

namespace Tests\Feature;

use App\Models\Commission;
use App\Models\CommissionFollowUp;
use App\Models\Event;
use App\Models\EventPhase;
use App\Models\EventPhaseMedia;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_splash_url_displays_the_splash_without_bypassing_first_visit_behavior(): void
    {
        $this->get('/splash')
            ->assertOk()
            ->assertSee('data-splash-screen', false)
            ->assertDontSee('data-splash-always', false)
            ->assertSee('data-splash-countdown>30</strong>', false);
    }

    public function test_member_registration_uses_outlined_svg_brand_logos(): void
    {
        $this->get('/espace-membre/inscription')
            ->assertOk()
            ->assertSee('brand-logo-svg', false)
            ->assertDontSee('assets/images/logo.png');
    }

    public function test_commissions_are_not_listed_on_the_homepage(): void
    {
        Commission::create(['name' => 'Commission confidentielle']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Commission confidentielle')
            ->assertDontSee('>Commissions</a>', false);

        $this->get('/commissions')->assertNotFound();
    }

    public function test_welcome_placeholder_publication_is_not_shown_on_the_homepage(): void
    {
        Post::create([
            'title' => 'Bienvenue sur le site de Benjamin Vision 129',
            'body' => 'Texte de présentation de bienvenue.',
            'type' => 'article',
            'published_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Bienvenue sur le site de Benjamin Vision 129')
            ->assertDontSee('Texte de présentation de bienvenue.');
    }

    public function test_homepage_has_animated_values_and_separate_member_actions_without_old_hero_details(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Association layenne')
            ->assertSee('Mausolée de Seydina Limamou Laye')
            ->assertSee('Découvrir nos événements')
            ->assertSee('Rejoindre l’association')
            ->assertSee('class="ticker-track"', false)
            ->assertSee('data-splash-screen', false)
            ->assertDontSee('data-splash-always', false)
            ->assertSee('aria-label="Logo Vision 129 en tracé animé"', false)
            ->assertSee('Vivre notre foi')
            ->assertSee('Servir ensemble')
            ->assertSee('Transmettre nos valeurs')
            ->assertSee('Se connecter')
            ->assertSee('Devenir membre')
            ->assertDontSee('hero-stats')
            ->assertDontSee('art-stamp');
    }

    public function test_homepage_shows_the_three_vision_129_values(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Nos Valeurs')
            ->assertSee('Les piliers de Vision 129')
            ->assertSee('Service')
            ->assertSee('Unité')
            ->assertSee('Spiritualité')
            ->assertSee('dévouement et sincérité')
            ->assertSee('force collective')
            ->assertSee('Seydina Limamou Lahi');
    }

    public function test_homepage_shows_contact_details_and_the_nearest_upcoming_events(): void
    {
        Event::create([
            'title' => 'Événement plus éloigné',
            'starts_at' => now()->addDays(10),
            'location' => 'Dakar',
        ]);
        Event::create([
            'title' => 'Événement le plus proche',
            'starts_at' => now()->addDays(2),
            'location' => 'Yoff',
        ]);
        Event::create([
            'title' => 'Événement passé',
            'starts_at' => now()->subDay(),
            'location' => 'Dakar',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Les événements')
            ->assertSeeInOrder(['Événement le plus proche', 'Événement plus éloigné', 'Événement passé'])
            ->assertSee(route('events.show', Event::where('title', 'Événement le plus proche')->first()), false)
            ->assertSee('id="contact"', false)
            ->assertSee('n.paya04@gmail.com')
            ->assertSee('78 191 68 48')
            ->assertSee('78 918 40 34')
            ->assertSee('mailto:n.paya04@gmail.com', false)
            ->assertSee('tel:+221781916848', false)
            ->assertSee('tel:+221789184034', false);
    }

    public function test_event_status_uses_start_and_end_dates_without_times(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 22)->setTime(12, 0));

        $upcoming = Event::create([
            'title' => 'Événement à venir',
            'starts_at' => '2026-12-23',
            'location' => 'Dakar',
        ]);
        $ongoing = Event::create([
            'title' => 'Événement en cours',
            'starts_at' => '2026-12-20',
            'ends_at' => '2026-12-22',
            'location' => 'Dakar',
        ]);
        $singleDay = Event::create([
            'title' => 'Événement sans date de fin',
            'starts_at' => '2026-12-22',
            'location' => 'Dakar',
        ]);
        $past = Event::create([
            'title' => 'Événement terminé',
            'starts_at' => '2026-12-20',
            'ends_at' => '2026-12-21',
            'location' => 'Dakar',
        ]);

        $this->assertSame('upcoming', $upcoming->status());
        $this->assertSame('ongoing', $ongoing->status());
        $this->assertSame('ongoing', $singleDay->status());
        $this->assertSame('past', $past->status());

        $this->get(route('events'))
            ->assertOk()
            ->assertSee('À VENIR')
            ->assertSee('EN COURS')
            ->assertSee('ÉVÉNEMENT PASSÉ')
            ->assertDontSee('à H:i');
    }

    public function test_homepage_event_cards_open_a_public_detail_page_with_phase_information(): void
    {
        $event = Event::create([
            'title' => 'Rencontre annuelle',
            'description' => 'Une journée de partage et de préparation.',
            'starts_at' => now()->addDays(8),
            'location' => 'Yoff',
        ]);
        EventPhase::create([
            'event_id' => $event->id,
            'phase' => 'avant',
            'notes' => 'Préparation des équipes.',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Rencontre annuelle')
            ->assertSee(route('events.show', $event), false);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Rencontre annuelle')
            ->assertSee('Une journée de partage et de préparation.')
            ->assertSee('Yoff')
            ->assertSee('Avant l’événement')
            ->assertSee('Pendant l’événement')
            ->assertSee('Après l’événement')
            ->assertSee('Préparation des équipes.')
            ->assertDontSee(route('admin.event.edit', $event), false);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee(route('admin.event.edit', $event), false)
            ->assertSee(route('admin.event.delete', $event), false);
    }

    public function test_events_page_uses_clickable_cards_and_shows_admin_controls_only_to_administrators(): void
    {
        $event = Event::create([
            'title' => 'Rencontre communautaire',
            'starts_at' => now()->addDays(5),
            'location' => 'Dakar',
        ]);

        $this->get(route('events'))
            ->assertOk()
            ->assertSee('class="home-event-card"', false)
            ->assertSee(route('events.show', $event), false)
            ->assertSee('Rencontre communautaire')
            ->assertDontSee(route('admin.event.edit', $event), false);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('events'))
            ->assertOk()
            ->assertSee(route('admin.event.edit', $event), false)
            ->assertSee(route('admin.event.delete', $event), false);
    }

    public function test_footer_navigation_is_appropriate_for_visitors_members_and_administrators(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('aria-label="Liens visiteurs"', false)
            ->assertSee(route('home').'#contact', false)
            ->assertSee(route('events'), false);

        $member = Member::create([
            'first_name' => 'Awa',
            'last_name' => 'Ndiaye',
            'phone' => '771111111',
            'password' => Hash::make('MemberPass123'),
        ]);

        $this->withSession(['member_id' => $member->id])
            ->get('/')
            ->assertOk()
            ->assertSee('aria-label="Liens membre"', false)
            ->assertSee(route('member.profile.edit'), false)
            ->assertDontSee('Liens d’administration');

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('aria-label="Liens d’administration"', false)
            ->assertSee(route('home').'#contact', false)
            ->assertSee(route('admin.members.index'), false)
            ->assertSee(route('admin.applications.index'), false)
            ->assertSee(route('admin.users.index'), false);
    }

    public function test_administrator_homepage_hides_membership_actions_and_shows_management_links(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Découvrir nos événements')
            ->assertDontSee('Rejoindre l’association')
            ->assertDontSee('S’inscrire')
            ->assertSee('Ouvrir l’administration')
            ->assertSee('Espace de pilotage')
            ->assertSee('Publications');
    }

    public function test_admin_navigation_shows_only_new_membership_request_count(): void
    {
        MembershipApplication::create([
            'first_name' => 'Awa',
            'last_name' => 'Ndiaye',
            'age' => 28,
            'phone' => '770000001',
            'city' => 'Dakar',
            'status' => 'nouvelle',
        ]);
        MembershipApplication::create([
            'first_name' => 'Moussa',
            'last_name' => 'Fall',
            'age' => 31,
            'phone' => '770000002',
            'city' => 'Dakar',
            'status' => 'nouvelle',
        ]);
        MembershipApplication::create([
            'first_name' => 'Fatou',
            'last_name' => 'Diop',
            'age' => 25,
            'phone' => '770000003',
            'city' => 'Dakar',
            'status' => 'acceptee',
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.members.index'))
            ->assertOk()
            ->assertSee('Demandes')
            ->assertSee('(2)')
            ->assertSee('aria-label="2 demandes en attente"', false)
            ->assertDontSee('aria-label="3 demandes en attente"', false);
    }

    public function test_logged_in_members_do_not_see_guest_homepage_actions(): void
    {
        $member = Member::create([
            'first_name' => 'Awa',
            'last_name' => 'Ndiaye',
            'phone' => '771111111',
            'password' => Hash::make('MemberPass123'),
        ]);

        $this->withSession(['member_id' => $member->id])
            ->get('/')
            ->assertOk()
            ->assertDontSee('Découvrir nos événements')
            ->assertDontSee('Rejoindre l’association')
            ->assertDontSee('Faites partie de l’aventure')
            ->assertDontSee('S’inscrire')
            ->assertSee('Tous les événements')
            ->assertSee('Mon profil')
            ->assertDontSee('Mon espace');
    }

    public function test_published_posts_events_and_values_appear_in_the_requested_order(): void
    {
        foreach (range(1, 8) as $number) {
            $post = Post::create([
                'title' => 'Publication '.$number,
                'type' => 'article',
                'published_at' => now()->addMinutes(9 - $number),
            ]);
            $post->forceFill(['created_at' => now()->addMinutes($number)])->save();
        }

        Post::create([
            'title' => 'Brouillon invisible',
            'type' => 'article',
            'published_at' => null,
        ]);

        $response = $this->get('/');
        $response->assertOk()
            ->assertDontSee('Brouillon invisible');

        $response->assertSee('Publication 8');
        foreach (range(3, 7) as $number) {
            $response->assertSee('Publication '.$number);
        }
        foreach (range(1, 2) as $number) {
            $response->assertDontSee('Publication '.$number);
        }

        $response->assertSeeInOrder([
            'RASSEMBLER LA COMMUNAUTÉ',
            'Actualité et infos',
            'Publication 8',
            'Les événements',
            'Nos Valeurs',
        ])
            ->assertSee(route('publications'), false);
        $response->assertSee('class="publication-view-all"', false)
            ->assertSee('Voir toutes les publications');

        $publicationsResponse = $this->get(route('publications'));
        $publicationsResponse
            ->assertOk()
            ->assertSee('Toutes les actualités')
            ->assertSee('Retour à la page précédente')
            ->assertSee('data-history-back', false)
            ->assertSee('href="'.route('home').'"', false)
            ->assertDontSee('Brouillon invisible');
        foreach (range(1, 8) as $number) {
            $publicationsResponse->assertSee('Publication '.$number);
        }

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSeeInOrder(['Publication 8', 'Publication 7']);
    }

    public function test_administrator_can_edit_a_publication(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $post = Post::create([
            'title' => 'Ancien titre',
            'body' => 'Ancien texte',
            'type' => 'article',
            'published_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSee('Modifier')
            ->assertSee(route('admin.post.edit', $post), false);

        $this->get(route('admin.post.edit', $post))
            ->assertOk()
            ->assertSee('Ancien titre')
            ->assertSee('Ancien texte');

        $this->put(route('admin.post.update', $post), [
            'title' => 'Titre corrigé',
            'body' => 'Texte corrigé',
            'type' => 'article',
        ])->assertRedirect(route('admin.posts.index'));

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Titre corrigé',
            'body' => 'Texte corrigé',
        ]);
        $this->get('/')->assertOk()->assertSee('Titre corrigé')->assertSee('Texte corrigé');
    }

    public function test_admin_can_replace_a_publication_media_and_remove_selected_gallery_media(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('publications/cover.png', 'cover');
        Storage::disk('public')->put('publications/gallery.jpg', 'gallery');
        $post = Post::create([
            'title' => 'Publication à modifier',
            'type' => 'image',
            'media_path' => 'storage/publications/cover.png',
            'published_at' => now(),
        ]);
        $galleryMedia = $post->media()->create([
            'file_path' => 'storage/publications/gallery.jpg',
            'original_name' => 'gallery.jpg',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.post.edit', $post))
            ->assertOk()
            ->assertSee('gallery.jpg')
            ->assertSee('name="delete_media[]"', false);

        $this->put(route('admin.post.update', $post), [
            'title' => 'Publication à modifier',
            'type' => 'article',
            'remove_media' => '1',
            'delete_media' => [$galleryMedia->id],
            'images' => [UploadedFile::fake()->create('nouvelle-video.mp4', 100, 'video/mp4')],
        ])->assertRedirect(route('admin.posts.index'));

        $post->refresh();
        $this->assertNull($post->media_path);
        $this->assertDatabaseMissing('post_media', ['id' => $galleryMedia->id]);
        $replacementMedia = $post->media()->firstOrFail();
        $this->assertSame('nouvelle-video.mp4', $replacementMedia->original_name);
        $this->assertStringEndsWith('.mp4', $replacementMedia->file_path);
        Storage::disk('public')->assertMissing('publications/cover.png');
        Storage::disk('public')->assertMissing('publications/gallery.jpg');
        Storage::disk('public')->assertExists(str_replace('storage/', '', $replacementMedia->file_path));
        $this->get(route('publications.show', $post))
            ->assertOk()
            ->assertSee('nouvelle-video.mp4')
            ->assertSee('<video', false);
    }

    public function test_publication_creation_uses_a_separate_form_and_redirects_to_home(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSee('Publier une publication')
            ->assertSee(route('admin.post.create'), false)
            ->assertDontSee('name="title"', false);

        $this->get(route('admin.post.create'))
            ->assertOk()
            ->assertSee('name="title"', false)
            ->assertSee('Publier');

        $this->post(route('admin.publish'), [
            'title' => 'Actualité depuis formulaire',
            'body' => 'Contenu publié',
            'type' => 'article',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Publication mise en ligne.')
            ->assertDontSee('data-splash-screen', false)
            ->assertDontSee('Publié par : '.$admin->name)
            ->assertSee('Actualité depuis formulaire')
            ->assertSee('Contenu publié');

        $this->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSee('Publié par : '.$admin->name);

        $this->post(route('admin.logout'))
            ->assertRedirect(route('home'));
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="Liens visiteurs"', false)
            ->assertDontSee('Publication mise en ligne.')
            ->assertDontSee('data-splash-screen', false);
    }

    public function test_homepage_displays_publication_title_above_its_media(): void
    {
        Post::create([
            'title' => 'Affiche de la journée',
            'type' => 'image',
            'media_path' => 'storage/publications/affiche.jpg',
            'published_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('class="publication-view-all"', false)
            ->assertSeeInOrder([
                '<div class="publication-heading">',
                '<h2>Affiche de la journée</h2>',
                '<div class="publication-media">',
                '<img class="publication-image"',
            ], false);
    }

    public function test_published_publication_images_and_videos_can_be_downloaded_but_drafts_cannot(): void
    {
        config([
            'services.vercel_blob.required' => true,
            'services.vercel_blob.public_token' => 'vercel_blob_rw_publicstore_testtoken',
        ]);
        Http::fake([
            'https://publicstore.public.blob.vercel-storage.com/publications/affiche.png' => Http::response(
                'image contents', 200, ['Content-Type' => 'image/png']
            ),
            'https://publicstore.public.blob.vercel-storage.com/publications/video.mp4' => Http::response(
                'video contents', 200, ['Content-Type' => 'video/mp4']
            ),
        ]);

        $post = Post::create([
            'title' => 'Affiche de l’événement',
            'type' => 'image',
            'media_path' => 'publications/affiche.png',
            'published_at' => now(),
        ]);

        $response = $this->get(route('publications.download', $post));
        $response
            ->assertOk()
            ->assertHeader('content-type', 'image/png')
            ->assertHeader('x-content-type-options', 'nosniff');

        $this->get(route('publications'))
            ->assertOk()
            ->assertSee(route('publications.download', $post), false)
            ->assertSee('Télécharger le média principal');
        $this->get(route('publications.show', $post))
            ->assertOk()
            ->assertSee('Affiche de l’événement');

        $this->assertStringContainsString(
            'attachment',
            $response->headers->get('content-disposition')
        );

        $draft = Post::create([
            'title' => 'Brouillon',
            'type' => 'image',
            'media_path' => 'publications/brouillon.png',
            'published_at' => null,
        ]);
        $video = Post::create([
            'title' => 'Vidéo',
            'type' => 'video',
            'media_path' => 'publications/video.mp4',
            'published_at' => now(),
        ]);

        $this->get(route('publications.download', $draft))->assertNotFound();
        $this->get(route('publications.download', $video))
            ->assertOk()
            ->assertHeader('content-type', 'video/mp4');
        $this->get(route('publications.show', $draft))->assertNotFound();
    }

    public function test_admin_can_publish_and_download_multiple_images_in_one_publication(): void
    {
        config([
            'services.vercel_blob.required' => true,
            'services.vercel_blob.public_token' => 'vercel_blob_rw_publicstore_testtoken',
        ]);
        Http::fake([
            'https://publicstore.public.blob.vercel-storage.com/*' => Http::response(
                'image contents',
                200,
                ['Content-Type' => 'image/png']
            ),
        ]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('admin.post.create'))
            ->assertOk()
            ->assertSee('name="images[]"', false)
            ->assertSee('multiple', false)
            ->assertSee(route('admin.post.media-upload-token'), false);

        $uploads = [];
        foreach (['premiere.png', 'deuxieme.png', 'temoignage.mp4'] as $name) {
            $upload = $this->postJson(route('admin.post.media-upload-token'), [
                'name' => $name,
                'size' => 1024,
            ])->assertOk()->json();
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $this->assertMatchesRegularExpression(
                '#^publications/[0-9a-f-]+\.'.preg_quote($extension, '#').'$#',
                $upload['pathname']
            );
            $uploads[] = [
                'pathname' => $upload['pathname'],
                'name' => $upload['name'],
                'signature' => $upload['signature'],
            ];
        }

        $this->post(route('admin.publish'), [
            'title' => 'Publication avec plusieurs images',
            'type' => 'image',
            'uploaded_images' => json_encode($uploads, JSON_THROW_ON_ERROR),
        ])->assertRedirect(route('home'));

        $post = Post::where('title', 'Publication avec plusieurs images')->firstOrFail();
        $this->assertCount(3, $post->media);
        $response = $this->get(route('publications'))
            ->assertOk()
            ->assertSee('Publication avec plusieurs images')
            ->assertSee(route('publications.show', $post), false)
            ->assertSee('Voir tout · 3 médias');

        foreach ($post->media as $image) {
            $this->get(route('publications.media.download', [$post, $image]))
                ->assertOk();
        }

        $detail = $this->get(route('publications.show', $post))
            ->assertOk()
            ->assertSee('premiere.png')
            ->assertSee('deuxieme.png')
            ->assertSee('temoignage.mp4');
        foreach ($post->media as $media) {
            $detail->assertSee(route('publications.media.download', [$post, $media]), false);
        }
        $this->assertStringContainsString('Voir tout · 3 médias', $response->getContent());
        $this->post(route('admin.publish'), [
            'title' => 'Publication avec image non vérifiée',
            'type' => 'image',
            'uploaded_images' => json_encode([[
                'pathname' => $uploads[0]['pathname'],
                'name' => $uploads[0]['name'],
                'signature' => str_repeat('0', 64),
            ]], JSON_THROW_ON_ERROR),
        ])->assertSessionHasErrors('images');
        $this->assertDatabaseMissing('posts', ['title' => 'Publication avec image non vérifiée']);
    }

    public function test_admin_can_upload_publication_video_directly_to_blob(): void
    {
        config([
            'services.vercel_blob.required' => true,
            'services.vercel_blob.public_token' => 'vercel_blob_rw_publicstore_testtoken',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('admin.post.create'))
            ->assertOk()
            ->assertSee('data-publication-media', false)
            ->assertSee('uploaded_media_signature', false);

        $upload = $this->postJson(route('admin.post.media-upload-token'), [
            'name' => 'temoignage.mp4',
            'size' => 40 * 1024 * 1024,
        ])->assertOk()->json();

        $this->assertMatchesRegularExpression('#^publications/[0-9a-f-]+\.mp4$#', $upload['pathname']);
        $this->assertSame('video/mp4', $upload['content_type']);

        $this->post(route('admin.publish'), [
            'title' => 'Vidéo publiée directement',
            'type' => 'video',
            'uploaded_media_path' => $upload['pathname'],
            'uploaded_media_name' => $upload['name'],
            'uploaded_media_signature' => $upload['signature'],
        ])->assertRedirect(route('home'));

        $post = Post::where('title', 'Vidéo publiée directement')->firstOrFail();
        $this->assertSame($upload['pathname'], $post->media_path);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="publication-video"', false)
            ->assertSee(app(\App\Support\VercelBlobStorage::class)->publicUrl($upload['pathname']), false);

        $this->post(route('admin.publish'), [
            'title' => 'Vidéo non vérifiée',
            'type' => 'video',
            'uploaded_media_path' => $upload['pathname'],
            'uploaded_media_name' => $upload['name'],
            'uploaded_media_signature' => str_repeat('0', 64),
        ])->assertSessionHasErrors('media');
        $this->assertDatabaseMissing('posts', ['title' => 'Vidéo non vérifiée']);
    }

    public function test_admin_can_add_multiple_images_and_videos_from_the_local_upload_form_and_remove_them_with_the_post(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->post(route('admin.publish'), [
                'title' => 'Images locales',
                'type' => 'article',
                'images' => [
                    UploadedFile::fake()->image('une.png'),
                    UploadedFile::fake()->create('deux.mp4', 100, 'video/mp4'),
                ],
                'uploaded_images' => '[]',
            ])
            ->assertRedirect(route('home'));

        $post = Post::where('title', 'Images locales')->firstOrFail();
        $this->assertCount(2, $post->media);
        foreach ($post->media as $image) {
            $this->assertStringStartsWith('storage/publications/', $image->file_path);
            Storage::disk('public')->assertExists(str_replace('storage/', '', $image->file_path));
        }

        $this->actingAs($admin)->delete(route('admin.post.delete', $post))
            ->assertRedirect(route('admin.posts.index'));
        $this->assertSame(0, PostMedia::where('post_id', $post->id)->count());
        Storage::disk('public')->assertDirectoryEmpty('publications');
    }

    public function test_admin_member_list_includes_live_name_search_controls(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = Member::create([
            'first_name' => 'Moussa',
            'last_name' => 'Fall',
            'phone' => '770000123',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.members.index'))
            ->assertOk()
            ->assertSee('data-member-search-input', false)
            ->assertSee('data-member-search="Moussa Fall"', false)
            ->assertSee('data-member-search-count', false);
    }

    public function test_only_administrators_can_open_the_admin_area_or_sign_in(): void
    {
        $user = User::factory()->create();

        $this->withSession(['pending_membership_application_id' => 999])
            ->get(route('admin.login'))
            ->assertOk()
            ->assertSee('<div class="page-back"><a href="'.route('member.login').'"', false)
            ->assertDontSee('Votre demande est en attente de validation.');

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

        $this->post(route('admin.login'), [
            'identifier' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_administrator_can_sign_in_and_open_the_management_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'secret-password',
            'is_admin' => true,
        ]);

        $this->post(route('admin.login'), [
            'identifier' => $admin->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Membres')
            ->assertSee('Votre association en un coup d’œil');
    }

    public function test_administrator_can_sign_in_with_their_phone_number(): void
    {
        $admin = User::factory()->create([
            'email' => 'phone-admin@example.test',
            'phone' => '7891840434',
            'password' => 'secret-password',
            'is_admin' => true,
        ]);

        $this->post(route('admin.login'), [
            'identifier' => $admin->phone,
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_administrator_and_member_login_are_rate_limited(): void
    {
        $this->withSession(['pending_membership_application_id' => 999]);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('admin.login'), [
                'identifier' => 'wrong-admin@example.test',
                'password' => 'incorrect-password',
            ])->assertSessionHasErrors('identifier');
        }

        $this->post(route('admin.login'), [
            'identifier' => 'wrong-admin@example.test',
            'password' => 'incorrect-password',
        ])->assertStatus(429)
            ->assertSee('Trop de tentatives')
            ->assertSee('veuillez attendre une minute avant de réessayer.')
            ->assertDontSee('Votre demande est en attente de validation.');

        $this->post(route('member.login'), [
            'phone' => '771234567',
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('phone');

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.2']);
        foreach (range(1, 5) as $attempt) {
            $this->post(route('member.login'), [
                'phone' => '771234567',
                'password' => 'incorrect-password',
            ])->assertSessionHasErrors('phone');
        }

        $this->post(route('member.login'), [
            'phone' => '771234567',
            'password' => 'incorrect-password',
        ])->assertStatus(429)
            ->assertSee('Trop de tentatives')
            ->assertSee(route('member.login'));
    }

    public function test_only_an_administrator_can_create_another_administrator_account(): void
    {
        $this->get(route('admin.users.create'))->assertRedirect(route('admin.login'));

        $creator = User::factory()->create(['is_admin' => true]);
        $this->actingAs($creator)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Créer un compte administrateur');

        $this->post(route('admin.users.store'), [
            'name' => 'Nouvel administrateur',
            'email' => 'new-admin@example.test',
            'phone' => '7891234567',
            'password' => 'AdminSecure123',
            'password_confirmation' => 'AdminSecure123',
        ])->assertRedirect(route('admin.users.index'));

        $newAdministrator = User::where('email', 'new-admin@example.test')->firstOrFail();
        $this->assertTrue($newAdministrator->is_admin);
        $this->assertSame('7891234567', $newAdministrator->phone);
        $this->assertTrue(Hash::check('AdminSecure123', $newAdministrator->password));

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('new-admin@example.test')
            ->assertSee('7891234567')
            ->assertDontSee($newAdministrator->password);

        $this->post(route('admin.logout'));
        $this->post(route('admin.login'), [
            'identifier' => '7891234567',
            'password' => 'AdminSecure123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_initial_administrator_command_uses_a_secret_hashed_password_and_only_runs_once(): void
    {
        $password = 'Admin123';

        $this->artisan('admin:create-first', [
            'name' => 'First Administrator',
            'email' => 'first-admin@example.test',
        ])
            ->expectsQuestion('Choisissez un mot de passe admin de 8 caractères minimum', $password)
            ->expectsQuestion('Confirmez le mot de passe', $password)
            ->expectsOutput('Le premier compte administrateur a été créé.')
            ->assertExitCode(0);

        $administrator = User::where('email', 'first-admin@example.test')->firstOrFail();
        $this->assertTrue(Hash::check($password, $administrator->password));
        $this->assertNotSame($password, $administrator->password);
        $this->assertTrue($administrator->is_admin);

        $this->artisan('admin:create-first', [
            'name' => 'Second Administrator',
            'email' => 'second-admin@example.test',
        ])
            ->expectsOutput('Un administrateur existe déjà. Utilisez l’espace d’administration pour en ajouter un autre.')
            ->assertExitCode(1);
    }

    public function test_administrator_password_reset_command_updates_only_the_selected_admin_password(): void
    {
        $administrator = User::factory()->create([
            'email' => 'first-admin@example.test',
            'password' => 'OldAdminPassword123',
            'is_admin' => true,
        ]);
        $password = 'Reset123';

        $this->artisan('admin:reset-password', ['email' => ' FIRST-ADMIN@example.test '])
            ->expectsQuestion('Choisissez un mot de passe admin de 8 caractères minimum', $password)
            ->expectsQuestion('Confirmez le mot de passe', $password)
            ->expectsOutput('Le mot de passe administrateur a été réinitialisé.')
            ->assertExitCode(0);

        $administrator->refresh();
        $this->assertTrue(Hash::check($password, $administrator->password));
        $this->assertFalse(Hash::check('OldAdminPassword123', $administrator->password));
        $this->assertTrue($administrator->is_admin);
    }

    public function test_administrator_password_reset_command_rejects_non_admins_and_mismatched_passwords(): void
    {
        User::factory()->create([
            'email' => 'member@example.test',
            'password' => 'OriginalMemberPassword123',
            'is_admin' => false,
        ]);

        $this->artisan('admin:reset-password', ['email' => 'member@example.test'])
            ->expectsOutput('Aucun administrateur ne correspond à cette adresse e-mail.')
            ->assertExitCode(1);

        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'OriginalAdminPassword123',
            'is_admin' => true,
        ]);

        $this->artisan('admin:reset-password', ['email' => 'admin@example.test'])
            ->expectsQuestion('Choisissez un mot de passe admin de 8 caractères minimum', 'NewPass123')
            ->expectsQuestion('Confirmez le mot de passe', 'WrongPass123')
            ->expectsOutput('Le mot de passe doit contenir au moins 8 caractères et les deux saisies doivent correspondre.')
            ->assertExitCode(1);

        $this->assertTrue(Hash::check('OriginalAdminPassword123', $administrator->fresh()->password));
    }

    public function test_administrator_can_edit_their_own_profile_and_password(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin initial',
            'email' => 'profile-admin@example.test',
            'phone' => '7891234567',
            'password' => 'CurrentAdmin123',
            'is_admin' => true,
        ]);

        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
        $this->actingAs($admin)
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee('Mon profil');

        $this->put(route('admin.profile.update'), [
            'name' => 'Admin initial',
            'email' => 'profile-admin@example.test',
            'phone' => '7891234567',
            'current_password' => 'WrongCurrentPassword',
            'new_password' => 'UpdatedAdmin123',
            'new_password_confirmation' => 'UpdatedAdmin123',
        ])->assertSessionHasErrors([
            'current_password' => 'Le mot de passe actuel est incorrect.',
        ]);

        $this->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee('Le mot de passe actuel est incorrect.')
            ->assertDontSee('validation.current_password');

        $this->put(route('admin.profile.update'), [
            'name' => 'Admin modifié',
            'email' => 'profile-admin@example.test',
            'phone' => '+221 77 123 45 68',
            'current_password' => 'CurrentAdmin123',
            'new_password' => 'UpdatedAdmin123',
            'new_password_confirmation' => 'UpdatedAdmin123',
        ])->assertRedirect(route('admin.profile.edit'));

        $admin->refresh();
        $this->assertSame('Admin modifié', $admin->name);
        $this->assertSame('771234568', $admin->phone);
        $this->assertTrue(Hash::check('UpdatedAdmin123', $admin->password));
        $this->assertNotSame('UpdatedAdmin123', $admin->password);
    }

    public function test_logged_in_non_administrator_cannot_open_admin_pages(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
        $this->get(route('admin.users.create'))->assertForbidden();
        $this->get(route('admin.profile.edit'))->assertForbidden();
    }

    public function test_admin_sections_have_separate_pages_and_their_links_are_in_the_header(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        foreach ([
            'admin.events.index',
            'admin.members.index',
            'admin.applications.index',
            'admin.posts.index',
            'admin.commissions.index',
            'admin.users.index',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk()
                ->assertSee('Demandes')
                ->assertSee('Publications')
                ->assertDontSee('Devenir membre');
        }

        $this->get(route('admin.events.index'))
            ->assertSeeInOrder(['Mon profil', 'Déconnexion'])
            ->assertSee(route('admin.logout'), false);
    }

    public function test_administrator_can_manage_commissions_and_their_members(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $commission = Commission::create([
            'name' => 'Commission initiale',
            'description' => 'Description initiale',
            'responsible' => 'Responsable initial',
        ]);
        $member = Member::create([
            'first_name' => 'Membre',
            'last_name' => 'Affecté',
            'phone' => '771234501',
            'commission_id' => $commission->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.commissions.index'))
            ->assertOk()
            ->assertSee('+ Ajouter une commission')
            ->assertSee(route('admin.commission.create'), false)
            ->assertSee(route('admin.commission.edit', $commission), false)
            ->assertSee(route('admin.commission.confirm-delete', $commission), false)
            ->assertSee(route('admin.member.create', ['commission_id' => $commission->id]), false)
            ->assertSee(route('admin.followups.index', ['commission_id' => $commission->id]), false)
            ->assertSee('Membre Affecté')
            ->assertSee(route('admin.member.edit', $member), false)
            ->assertSee(route('admin.member.delete', $member), false);

        $this->get(route('admin.commission.create'))
            ->assertOk()
            ->assertSee('Ajouter une commission');
        $this->get(route('admin.commission.edit', $commission))
            ->assertOk()
            ->assertSee('Commission initiale');

        $this->get(route('admin.member.create', ['commission_id' => $commission->id]))
            ->assertOk()
            ->assertSee('<option value="'.$commission->id.'" selected>', false);
        $this->get(route('admin.followups.index', ['commission_id' => $commission->id]))
            ->assertOk()
            ->assertSee('<option value="'.$commission->id.'" selected>', false);

        $this->put(route('admin.commission.update', $commission), [
            'name' => 'Commission modifiée',
            'description' => 'Nouvelle description',
            'responsible' => 'Nouvelle responsable',
        ])->assertRedirect(route('admin.commissions.index'));

        $followUp = CommissionFollowUp::create([
            'commission_id' => $commission->id,
            'commission_name' => 'Commission modifiée',
            'user_id' => $admin->id,
            'author_name' => $admin->name,
            'title' => 'Compte rendu de commission',
            'report' => 'Les tâches sont réparties.',
        ]);

        $this->get(route('admin.commissions.index'))
            ->assertOk()
            ->assertSee('Compte rendu de commission')
            ->assertSee($admin->name);

        $this->assertDatabaseHas('commissions', [
            'id' => $commission->id,
            'name' => 'Commission modifiée',
            'description' => 'Nouvelle description',
            'responsible' => 'Nouvelle responsable',
        ]);

        $this->post(route('admin.member.save'), [
            'first_name' => 'Nouveau',
            'last_name' => 'Membre',
            'phone' => '771234502',
            'commission_id' => $commission->id,
        ])->assertRedirect(route('admin.members.index'));

        $addedMember = Member::where('phone', '771234502')->firstOrFail();
        $this->assertSame($commission->id, $addedMember->commission_id);

        $this->get(route('admin.commission.confirm-delete', $commission))
            ->assertOk()
            ->assertSee('Confirmer la suppression');
        $this->delete(route('admin.commission.delete', $commission))
            ->assertRedirect(route('admin.commissions.index'));
        $this->assertDatabaseMissing('commissions', ['id' => $commission->id]);
        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'commission_id' => null,
        ]);
        $this->assertDatabaseHas('commission_follow_ups', [
            'id' => $followUp->id,
            'commission_id' => null,
        ]);
    }

    public function test_commission_followups_are_private_and_record_admin_commission_and_attachment(): void
    {
        Storage::fake('local');
        $commission = Commission::create(['name' => 'Commission organisation']);
        $admin = User::factory()->create([
            'name' => 'Administrateur chargé',
            'is_admin' => true,
        ]);

        $this->get(route('admin.followups.index'))
            ->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())
            ->get(route('admin.followups.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.followups.index'))
            ->assertOk()
            ->assertSee('Commission organisation')
            ->assertSee('Administrateur chargé');

        $this->post(route('admin.followups.store'), [
            'commission_id' => $commission->id,
            'title' => 'Compte rendu réunion',
            'report' => 'Les préparatifs avancent.',
            'observations' => 'Confirmer le lieu.',
            'attachment' => UploadedFile::fake()->create('compte-rendu.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('admin.followups.index'));

        $followUp = CommissionFollowUp::firstOrFail();
        $this->assertSame($admin->id, $followUp->user_id);
        $this->assertSame($admin->name, $followUp->author_name);
        $this->assertSame($commission->id, $followUp->commission_id);
        $this->assertSame($commission->name, $followUp->commission_name);
        Storage::disk('local')->assertExists($followUp->attachment_path);

        $this->get(route('admin.followups.index'))
            ->assertOk()
            ->assertSee('Compte rendu réunion')
            ->assertSee('Les préparatifs avancent.')
            ->assertSee('Confirmer le lieu.')
            ->assertSee('Ouvrir pour lire compte-rendu.pdf')
            ->assertSee('Télécharger compte-rendu.pdf');

        $previewResponse = $this->get(route('admin.followups.view', $followUp))
            ->assertOk()
            ->assertHeader('content-disposition');
        $this->assertStringStartsWith('inline', $previewResponse->headers->get('content-disposition'));
        $this->get(route('admin.followups.download', $followUp))
            ->assertOk()
            ->assertHeader('content-disposition');

        $anotherAdmin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($anotherAdmin)
            ->get(route('admin.followups.index'))
            ->assertOk()
            ->assertDontSee(route('admin.followups.edit', $followUp), false)
            ->assertDontSee('action="'.route('admin.followups.delete', $followUp).'"', false);

        $this->get(route('admin.followups.edit', $followUp))->assertForbidden();
        $this->patch(route('admin.followups.update', $followUp), [
            'commission_id' => $commission->id,
            'title' => 'Modification interdite',
            'report' => 'Autre admin',
        ])->assertForbidden();
        $this->delete(route('admin.followups.delete', $followUp))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.followups.edit', $followUp))
            ->assertOk()
            ->assertSee('Compte rendu réunion');

        $this->patch(route('admin.followups.update', $followUp), [
            'commission_id' => $commission->id,
            'title' => 'Compte rendu modifié',
            'report' => 'Les actions sont terminées.',
            'observations' => 'Aucun point bloquant.',
        ])->assertRedirect(route('admin.followups.index'));

        $this->assertDatabaseHas('commission_follow_ups', [
            'id' => $followUp->id,
            'title' => 'Compte rendu modifié',
            'report' => 'Les actions sont terminées.',
        ]);

        $this->delete(route('admin.followups.delete', $followUp))
            ->assertRedirect(route('admin.followups.index'));
        $this->assertDatabaseMissing('commission_follow_ups', ['id' => $followUp->id]);
        Storage::disk('local')->assertMissing($followUp->attachment_path);
    }

    public function test_administrator_can_publish_edit_and_delete_events(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $this->get(route('admin.event.create'))
            ->assertOk()
            ->assertSee('type="date" name="starts_at"', false)
            ->assertSee('type="date" name="ends_at"', false)
            ->assertDontSee('datetime-local', false);

        $this->post(route('admin.event.store'), [
            'title' => 'Assemblée de test',
            'starts_at' => now()->addDays(8)->format('Y-m-d\TH:i'),
            'location' => 'Dakar',
        ])->assertRedirect(route('home'));

        $event = Event::where('title', 'Assemblée de test')->firstOrFail();
        $this->assertSame($admin->id, $event->created_by);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Événement ajouté et publié.')
            ->assertDontSee('data-splash-screen', false)
            ->assertDontSee('Publié par : '.$admin->name);
        $this->get(route('admin.events.index'))
            ->assertOk()
            ->assertSee('Publié par : '.$admin->name);

        $this->get(route('events'))->assertOk()->assertSee('Assemblée de test')->assertSee('Dakar');

        $this->put(route('admin.event.update', $event), [
            'title' => 'Assemblée mise à jour',
            'starts_at' => now()->addDays(9)->format('Y-m-d\TH:i'),
            'location' => 'Pikine',
        ])->assertRedirect(route('events.show', $event));

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Assemblée mise à jour',
            'location' => 'Pikine',
        ]);

        $this->delete(route('admin.event.delete', $event))->assertRedirect();
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_commission_members_show_their_photo_and_unassigned_members_are_called_simple_members(): void
    {
        $commission = Commission::create(['name' => 'Commission de test']);
        Member::create([
            'first_name' => 'Paya',
            'last_name' => 'Laye',
            'phone' => '789184034',
            'commission_id' => $commission->id,
            'profile_photo_path' => 'profile-photos/paya.png',
        ]);
        Member::create([
            'first_name' => 'Baba',
            'last_name' => 'Ba',
            'phone' => '778413855',
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get(route('admin.commissions.index'))
            ->assertOk()
            ->assertSee('Commission de test')
            ->assertSee('profile-photos/paya.png', false)
            ->assertSee('Paya Laye');

        $this->get(route('admin.members.index'))
            ->assertOk()
            ->assertSee('Membre simple')
            ->assertDontSee('Sans commission');
    }

    public function test_event_phase_sections_stay_open_and_support_multiple_public_media(): void
    {
        Storage::fake('public');
        $event = Event::create([
            'title' => 'Événement avec suivi',
            'starts_at' => now()->addDays(4),
            'location' => 'Dakar',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.events.index'))
            ->assertOk()
            ->assertSee(route('events.show', $event), false)
            ->assertSee(route('admin.event.edit', $event), false)
            ->assertDontSee('data-event-phase-media-upload', false)
            ->assertDontSee('name="report"', false);

        $this->get(route('admin.event.edit', $event))
            ->assertOk()
            ->assertSee('<section class="phase-details event-editor-followup">', false)
            ->assertDontSee('<details class="phase-details">', false)
            ->assertSee('name="media[]"', false)
            ->assertDontSee('name="document"', false)
            ->assertDontSee('Document interne')
            ->assertSee('name="report"', false)
            ->assertSee('name="observations"', false)
            ->assertSee('multiple', false)
            ->assertSee('data-event-phase-media-upload', false)
            ->assertSee(route('admin.phase.media-upload-token', $event), false)
            ->assertSee('Préparation de l’événement')
            ->assertSee('Déroulement de l’événement')
            ->assertSee('Bilan et activités après l’événement')
            ->assertSeeInOrder(['Enregistrer cette étape', 'Voir la galerie (0)'])
            ->assertSee(route('events.phase', ['event' => $event, 'phase' => 'avant']), false);

        $this->post(route('admin.phase.save', $event), [
            'phase' => 'avant',
            'notes' => 'Préparation terminée.',
            'report' => 'Les équipes sont prêtes.',
            'observations' => 'Confirmer le transport.',
            'media' => [
                UploadedFile::fake()->image('preparation.jpg'),
                UploadedFile::fake()->create('interview.mp4', 100, 'video/mp4'),
                UploadedFile::fake()->create('temoignage.mp3', 100, 'audio/mpeg'),
                UploadedFile::fake()->create('rapport.pdf', 100, 'application/pdf'),
            ],
        ])->assertRedirect();

        $phase = EventPhase::where('event_id', $event->id)->where('phase', 'avant')->firstOrFail();
        $this->assertSame(4, $phase->media()->count());
        $this->assertSame('Les équipes sont prêtes.', $phase->report);
        $this->assertSame('Confirmer le transport.', $phase->observations);
        $this->assertDatabaseHas('event_phase_media', [
            'event_phase_id' => $phase->id,
            'media_type' => 'image',
            'original_name' => 'preparation.jpg',
        ]);
        $this->assertDatabaseHas('event_phase_media', [
            'event_phase_id' => $phase->id,
            'media_type' => 'file',
            'original_name' => 'rapport.pdf',
        ]);

        foreach ($phase->media as $item) {
            Storage::disk('public')->assertExists($item->file_path);
        }

        foreach ([
            'pendant' => ['phase' => 'pendant', 'file' => 'pendant.jpg'],
            'apres' => ['phase' => 'apres', 'file' => 'apres.jpg'],
        ] as $phaseData) {
            $additionalPhase = EventPhase::create([
                'event_id' => $event->id,
                'phase' => $phaseData['phase'],
            ]);
            $file = UploadedFile::fake()->image($phaseData['file']);
            $filePath = $file->store('event-phases/'.$event->id, 'public');
            EventPhaseMedia::create([
                'event_phase_id' => $additionalPhase->id,
                'media_type' => 'image',
                'file_path' => $filePath,
                'original_name' => $phaseData['file'],
            ]);
        }

        $this->get(route('events'))
            ->assertOk()
            ->assertSee('Voir tout le suivi · 6 médias')
            ->assertSee(route('events.followup', $event), false)
            ->assertDontSee('Voir avant ·')
            ->assertDontSee('Voir pendant ·')
            ->assertDontSee('Voir après ·');

        $this->get(route('events.followup', $event))
            ->assertOk()
            ->assertSeeInOrder([
                '<h2>Avant l’événement</h2>',
                'Événement : Événement avec suivi',
                'preparation.jpg',
                '<h2>Pendant l’événement</h2>',
                'Événement : Événement avec suivi',
                'pendant.jpg',
                '<h2>Après l’événement</h2>',
                'Événement : Événement avec suivi',
                'apres.jpg',
            ], false);

        $this->get(route('events.phase', ['event' => $event, 'phase' => 'avant']))
            ->assertOk()
            ->assertSee('Événement : Événement avec suivi')
            ->assertSee('Phase <em>Avant l’événement</em>', false)
            ->assertSee('preparation.jpg')
            ->assertSee(route('events.phase-media.download', [
                'event' => $event,
                'media' => $phase->media->firstWhere('original_name', 'preparation.jpg'),
            ]), false)
            ->assertSee('Les équipes sont prêtes.')
            ->assertSee('Confirmer le transport.')
            ->assertSee('interview.mp4')
            ->assertSee('temoignage.mp3')
            ->assertSee('rapport.pdf')
            ->assertSee('<video controls', false)
            ->assertSee('<audio controls', false);

        $phaseImage = $phase->media->firstWhere('original_name', 'preparation.jpg');
        $phaseDownloadResponse = $this->get(route('events.phase-media.download', [
            'event' => $event,
            'media' => $phaseImage,
        ]))->assertOk();
        $this->assertStringContainsString(
            'attachment',
            $phaseDownloadResponse->headers->get('content-disposition')
        );

        $this->get(route('events.phase', ['event' => $event, 'phase' => 'invalide']))
            ->assertNotFound();

        $this->get(route('admin.event.edit', $event))
            ->assertOk()
            ->assertSee('Les équipes sont prêtes.')
            ->assertSee('Confirmer le transport.')
            ->assertSee('rapport.pdf');

        $otherEvent = Event::create([
            'title' => 'Autre événement',
            'starts_at' => now()->addDays(5),
            'location' => 'Dakar',
        ]);
        $this->get(route('events.phase-media.download', [
            'event' => $otherEvent,
            'media' => $phaseImage,
        ]))->assertNotFound();
    }

    public function test_event_phase_videos_upload_directly_to_blob_and_require_a_valid_signature(): void
    {
        config([
            'services.vercel_blob.required' => true,
            'services.vercel_blob.public_token' => 'vercel_blob_rw_publicstore_testtoken',
        ]);
        $event = Event::create([
            'title' => 'Événement avec vidéo de suivi',
            'starts_at' => now()->addDays(4),
            'location' => 'Dakar',
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->postJson(route('admin.phase.media-upload-token', $event), [
                'name' => 'interview.mp4',
                'size' => 40 * 1024 * 1024,
            ])
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $upload = $this->postJson(route('admin.phase.media-upload-token', $event), [
            'name' => 'interview.mp4',
            'size' => 40 * 1024 * 1024,
        ])->assertOk()->json();

        $this->assertMatchesRegularExpression(
            '#^event-phases/'.$event->id.'/[0-9a-f-]+\.mp4$#',
            $upload['pathname']
        );
        $this->assertSame('video/mp4', $upload['content_type']);
        preg_match('/^vercel_blob_client_publicstore_(.+)$/', $upload['client_token'], $matches);
        $decodedToken = base64_decode($matches[1] ?? '', true);
        $this->assertIsString($decodedToken);
        [, $payload] = explode('.', $decodedToken, 2);
        $constraints = json_decode(base64_decode($payload, true), true);
        $this->assertSame($upload['pathname'], $constraints['pathname']);
        $this->assertSame(['video/mp4'], $constraints['allowedContentTypes']);
        $this->assertSame(50 * 1024 * 1024, $constraints['maximumSizeInBytes']);

        $this->post(route('admin.phase.save', $event), [
            'phase' => 'pendant',
            'uploaded_media' => json_encode([[
                'pathname' => $upload['pathname'],
                'name' => $upload['name'],
                'signature' => str_repeat('0', 64),
            ]], JSON_THROW_ON_ERROR),
        ])->assertSessionHasErrors('media');
        $this->assertDatabaseMissing('event_phases', [
            'event_id' => $event->id,
            'phase' => 'pendant',
        ]);

        $this->post(route('admin.phase.save', $event), [
            'phase' => 'avant',
            'uploaded_media' => json_encode([[
                'pathname' => $upload['pathname'],
                'name' => $upload['name'],
                'signature' => $upload['signature'],
            ]], JSON_THROW_ON_ERROR),
        ])->assertRedirect();

        $phase = EventPhase::where('event_id', $event->id)->where('phase', 'avant')->firstOrFail();
        $this->assertDatabaseHas('event_phase_media', [
            'event_phase_id' => $phase->id,
            'media_type' => 'video',
            'file_path' => $upload['pathname'],
            'original_name' => 'interview.mp4',
        ]);
    }

    public function test_admin_can_remove_phase_media_without_touching_another_phase(): void
    {
        Storage::fake('public');
        $event = Event::create([
            'title' => 'Événement avec médias par étape',
            'starts_at' => now()->addDays(4),
            'location' => 'Dakar',
        ]);
        $before = EventPhase::create(['event_id' => $event->id, 'phase' => 'avant']);
        $during = EventPhase::create(['event_id' => $event->id, 'phase' => 'pendant']);
        $beforePath = 'event-phases/'.$event->id.'/avant.jpg';
        $duringPath = 'event-phases/'.$event->id.'/pendant.jpg';
        Storage::disk('public')->put($beforePath, 'before');
        Storage::disk('public')->put($duringPath, 'during');
        $beforeMedia = EventPhaseMedia::create([
            'event_phase_id' => $before->id,
            'media_type' => 'image',
            'file_path' => $beforePath,
            'original_name' => 'avant.jpg',
        ]);
        $duringMedia = EventPhaseMedia::create([
            'event_phase_id' => $during->id,
            'media_type' => 'image',
            'file_path' => $duringPath,
            'original_name' => 'pendant.jpg',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.event.edit', $event))
            ->assertOk()
            ->assertSee('avant.jpg')
            ->assertSee('pendant.jpg');

        $this->post(route('admin.phase.save', $event), [
            'phase' => 'avant',
            'delete_media' => [$duringMedia->id],
        ])->assertSessionHasErrors('delete_media');
        $this->assertDatabaseHas('event_phase_media', ['id' => $duringMedia->id]);

        $this->post(route('admin.phase.save', $event), [
            'phase' => 'avant',
            'delete_media' => [$beforeMedia->id],
        ])->assertRedirect(route('events.show', $event));

        $this->assertDatabaseMissing('event_phase_media', ['id' => $beforeMedia->id]);
        $this->assertDatabaseHas('event_phase_media', ['id' => $duringMedia->id]);
        Storage::disk('public')->assertMissing($beforePath);
        Storage::disk('public')->assertExists($duringPath);
    }

    public function test_homepage_orders_upcoming_events_by_date_while_other_lists_use_recent_addition(): void
    {
        $olderEvent = Event::create([
            'title' => 'Événement ajouté plus tôt',
            'starts_at' => now()->addDays(2),
            'location' => 'Dakar',
        ]);
        $olderEvent->forceFill(['created_at' => now()->subDay()])->save();

        $newerEvent = Event::create([
            'title' => 'Événement ajouté récemment',
            'starts_at' => now()->addDays(30),
            'location' => 'Pikine',
        ]);
        $newerEvent->forceFill(['created_at' => now()])->save();

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Événement ajouté plus tôt', 'Événement ajouté récemment']);

        $this->get(route('events'))
            ->assertOk()
            ->assertSeeInOrder(['Événement ajouté récemment', 'Événement ajouté plus tôt']);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('admin.events.index'))
            ->assertOk()
            ->assertSeeInOrder(['Événement ajouté récemment', 'Événement ajouté plus tôt']);
    }

    public function test_event_image_upload_and_external_link_are_displayed_together(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->post(route('admin.event.store'), [
            'title' => 'Événement avec affiche',
            'starts_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'location' => 'Dakar',
            'media_url' => 'https://example.test/infos',
            'media' => UploadedFile::fake()->image('affiche.png'),
        ])->assertRedirect(route('home'));

        $event = Event::where('title', 'Événement avec affiche')->firstOrFail();
        $this->assertSame('image', $event->media_type);
        Storage::disk('public')->assertExists($event->media_path);

        $this->get('/')
            ->assertOk()
            ->assertSee('Événement avec affiche')
            ->assertSee('class="event-media-image"', false)
            ->assertSee(route('events.show', $event), false)
            ->assertDontSee('href="https://example.test/infos"', false);

        $this->get(route('events'))
            ->assertOk()
            ->assertSee('Dakar')
            ->assertSee(asset('storage/'.$event->media_path), false)
            ->assertSee(route('events.media.download', $event), false);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('href="https://example.test/infos"', false);
    }

    public function test_event_video_and_document_uploads_render_as_playable_media_or_file_links(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $eventDate = now()->addDays(7)->format('Y-m-d\TH:i');

        $this->post(route('admin.event.store'), [
            'title' => 'Événement vidéo',
            'starts_at' => $eventDate,
            'location' => 'Dakar',
            'media' => UploadedFile::fake()->create('presentation.mp4', 100, 'video/mp4'),
        ])->assertRedirect(route('home'));

        $video = Event::where('title', 'Événement vidéo')->firstOrFail();
        $this->assertSame('video', $video->media_type);
        $this->get(route('events'))
            ->assertSee(route('events.show', $video), false)
            ->assertSee('<video class="event-media-video" muted', false);
        $this->get(route('events.show', $video))
            ->assertSee('<video class="event-media-video" controls', false)
            ->assertSee(route('events.media.download', $video), false);

        $videoDownloadResponse = $this->get(route('events.media.download', $video))->assertOk();
        $this->assertStringContainsString(
            'attachment',
            $videoDownloadResponse->headers->get('content-disposition')
        );
        $this->assertStringContainsString(
            'presentation.mp4',
            $videoDownloadResponse->headers->get('content-disposition')
        );

        $this->post(route('admin.event.store'), [
            'title' => 'Événement document',
            'starts_at' => $eventDate,
            'location' => 'Dakar',
            'media' => UploadedFile::fake()->create('programme.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('home'));

        $document = Event::where('title', 'Événement document')->firstOrFail();
        $this->assertSame('file', $document->media_type);
        $this->get(route('events'))
            ->assertSee('programme.pdf')
            ->assertSee(route('events.show', $document), false);
        $this->get(route('events.show', $document))
            ->assertSee('programme.pdf')
            ->assertSee('Ouvrir ou télécharger le fichier')
            ->assertSee(route('events.media.download', $document), false);

        $documentDownloadResponse = $this->get(route('events.media.download', $document))->assertOk();
        $this->assertStringContainsString(
            'programme.pdf',
            $documentDownloadResponse->headers->get('content-disposition')
        );
    }

    public function test_admin_can_upload_event_media_directly_to_blob_and_save_the_signed_path(): void
    {
        config([
            'services.vercel_blob.required' => true,
            'services.vercel_blob.public_token' => 'vercel_blob_rw_publicstore_testtoken',
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.event.create'))
            ->assertOk()
            ->assertSee('data-event-media-upload', false)
            ->assertSee(route('admin.event.media-upload-token'), false);

        $tokenResponse = $this->postJson(route('admin.event.media-upload-token'), [
            'name' => 'affiche.png',
            'size' => 1024,
        ])->assertOk();
        $upload = $tokenResponse->json();

        $this->assertMatchesRegularExpression('#^events/[0-9a-f-]+\.png$#', $upload['pathname']);
        $this->assertSame('image/png', $upload['content_type']);

        preg_match('/^vercel_blob_client_publicstore_(.+)$/', $upload['client_token'], $matches);
        $decodedToken = base64_decode($matches[1] ?? '', true);
        $this->assertIsString($decodedToken);
        [$signature, $payload] = explode('.', $decodedToken, 2);
        $this->assertSame(hash_hmac('sha256', $payload, 'vercel_blob_rw_publicstore_testtoken'), $signature);
        $constraints = json_decode(base64_decode($payload, true), true);
        $this->assertSame($upload['pathname'], $constraints['pathname']);
        $this->assertSame(['image/png'], $constraints['allowedContentTypes']);
        $this->assertSame(35840 * 1024, $constraints['maximumSizeInBytes']);

        $this->post(route('admin.event.store'), [
            'title' => 'Événement avec envoi direct',
            'starts_at' => now()->addDays(6)->format('Y-m-d\TH:i'),
            'location' => 'Dakar',
            'uploaded_media_path' => $upload['pathname'],
            'uploaded_media_name' => $upload['name'],
            'uploaded_media_signature' => $upload['signature'],
        ])->assertRedirect(route('home'));

        $event = Event::where('title', 'Événement avec envoi direct')->firstOrFail();
        $this->assertSame($upload['pathname'], $event->media_path);
        $this->assertSame('affiche.png', $event->media_name);
        $this->assertSame('image', $event->media_type);

        $this->post(route('admin.event.store'), [
            'title' => 'Événement avec fichier non vérifié',
            'starts_at' => now()->addDays(6)->format('Y-m-d\TH:i'),
            'location' => 'Dakar',
            'uploaded_media_path' => 'events/not-authorized.png',
            'uploaded_media_name' => 'fake.png',
            'uploaded_media_signature' => str_repeat('0', 64),
        ])->assertSessionHasErrors('media');
        $this->assertDatabaseMissing('events', ['title' => 'Événement avec fichier non vérifié']);
    }

    public function test_event_media_upload_tokens_are_admin_only_and_limited_to_35_mib(): void
    {
        config([
            'services.vercel_blob.required' => true,
            'services.vercel_blob.public_token' => 'vercel_blob_rw_publicstore_testtoken',
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->postJson(route('admin.event.media-upload-token'), [
                'name' => 'affiche.png',
                'size' => 1024,
            ])
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson(route('admin.event.media-upload-token'), [
                'name' => 'affiche.png',
                'size' => (35840 * 1024) + 1,
            ])
            ->assertUnprocessable();
    }

    public function test_accepting_a_membership_application_adds_the_person_to_the_private_member_list(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $application = MembershipApplication::create([
            'first_name' => 'Aminata',
            'last_name' => 'Diallo',
            'age' => 28,
            'phone' => '770000001',
            'city' => 'Dakar',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.application.review', $application), ['status' => 'acceptee'])
            ->assertRedirect();

        $this->assertDatabaseHas('members', [
            'first_name' => 'Aminata',
            'last_name' => 'Diallo',
            'phone' => '770000001',
        ]);
        $this->assertDatabaseHas('membership_applications', [
            'id' => $application->id,
            'status' => 'acceptee',
        ]);

        $member = Member::where('phone', '770000001')->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.member.update', $member), [
                'first_name' => 'Aminata',
                'last_name' => 'Ndiaye',
                'age' => 29,
                'phone' => '770000002',
                'city' => 'Pikine',
                'commission_id' => null,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'last_name' => 'Ndiaye',
            'phone' => '770000002',
        ]);

        $this->delete(route('admin.member.delete', $member))->assertRedirect();
        $this->assertDatabaseMissing('members', ['id' => $member->id]);
    }

    public function test_passwords_are_hashed_and_hidden_on_account_models(): void
    {
        $plainPassword = 'S3curePasswordForCast';
        $models = [
            new User(['password' => $plainPassword]),
            new Member(['password' => $plainPassword]),
            new MembershipApplication(['password' => $plainPassword]),
        ];

        foreach ($models as $model) {
            $this->assertNotSame($plainPassword, $model->password);
            $this->assertTrue(Hash::check($plainPassword, $model->password));
            $this->assertArrayNotHasKey('password', $model->toArray());
        }
    }

    public function test_member_login_uses_phone_and_password_and_prompts_unknown_numbers_to_register(): void
    {
        $member = Member::create([
            'first_name' => 'Moussa',
            'last_name' => 'Fall',
            'phone' => '770000123',
            'password' => Hash::make('MemberPass123'),
        ]);

        $this->get(route('member.login'))
            ->assertOk()
            ->assertSee('name="phone"', false)
            ->assertSee('name="password"', false)
            ->assertSee(route('admin.login'))
            ->assertDontSee('name="first_name"', false)
            ->assertDontSee('name="last_name"', false);

        $this->post(route('member.login'), [
            'phone' => '+221 77 000 01 23',
            'password' => 'MemberPass123',
        ])->assertRedirect(route('member.profile.edit'));

        $this->assertEquals($member->id, session('member_id'));
        $this->post(route('member.logout'));

        $this->from(route('member.login'))->post(route('member.login'), [
            'phone' => '761234567',
            'password' => 'MemberPass123',
        ])->assertRedirect(route('member.login'))
            ->assertSessionHasErrors('phone');

        $this->get(route('member.login'))
            ->assertSee('Aucun compte membre actif ne correspond à ce numéro.')
            ->assertSee('Inscription');
    }

    public function test_member_can_edit_their_own_profile_without_access_to_another_member_profile(): void
    {
        $member = Member::create([
            'first_name' => 'Awa',
            'last_name' => 'Ndiaye',
            'phone' => '771111111',
            'city' => 'Dakar',
            'password' => Hash::make('MemberPass123'),
        ]);
        Member::create([
            'first_name' => 'Moussa',
            'last_name' => 'Fall',
            'phone' => '772222222',
            'city' => 'Pikine',
            'password' => Hash::make('MemberPass123'),
        ]);

        $this->get(route('member.profile.edit'))->assertRedirect(route('member.login'));

        $this->withSession(['member_id' => $member->id])
            ->get(route('member.profile.edit'))
            ->assertOk()
            ->assertSee('Modifier mon profil')
            ->assertSee('Awa')
            ->assertDontSee('Moussa')
            ->assertDontSee('Mon espace');

        $this->withSession(['member_id' => $member->id])
            ->get(route('member.dashboard'))
            ->assertRedirect(route('member.profile.edit'));

        $this->withSession(['member_id' => $member->id])
            ->put(route('member.profile.update'), [
                'first_name' => 'Awa',
                'last_name' => 'Ndiaye',
                'age' => 28,
                'phone' => '+221 77 111 11 12',
                'city' => 'Rufisque',
            ])
            ->assertRedirect(route('member.profile.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'phone' => '771111112',
            'city' => 'Rufisque',
        ]);

        $this->withSession(['member_id' => $member->id])
            ->put(route('member.profile.update'), [
                'first_name' => 'Awa',
                'last_name' => 'Ndiaye',
                'phone' => '772222222',
                'city' => 'Dakar',
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_profile_photos_are_shown_in_connected_menus_and_account_lists(): void
    {
        Storage::fake('public');
        $member = Member::create([
            'first_name' => 'Awa',
            'last_name' => 'Ndiaye',
            'phone' => '771111111',
            'city' => 'Dakar',
            'password' => Hash::make('MemberPass123'),
        ]);

        $this->withSession(['member_id' => $member->id])
            ->put(route('member.profile.update'), [
                'first_name' => 'Awa',
                'last_name' => 'Ndiaye',
                'phone' => '771111111',
                'city' => 'Dakar',
                'profile_photo' => UploadedFile::fake()->image('awa.png'),
            ])
            ->assertRedirect(route('member.profile.edit'));

        $member->refresh();
        $this->assertNotNull($member->profile_photo_path);
        Storage::disk('public')->assertExists($member->profile_photo_path);

        $this->withSession(['member_id' => $member->id])
            ->get(route('member.profile.edit'))
            ->assertOk()
            ->assertSee(asset('storage/'.$member->profile_photo_path), false)
            ->assertSee('data-profile-photo="'.asset('storage/'.$member->profile_photo_path).'"', false)
            ->assertSee('id="profile-photo-dialog"', false)
            ->assertSee('name="profile_photo"', false);

        $this->post(route('member.logout'))->assertRedirect(route('home'));
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="Liens visiteurs"', false)
            ->assertDontSee('data-splash-screen', false);

        $administrator = User::factory()->create([
            'is_admin' => true,
            'phone' => '7891840434',
        ]);
        $this->actingAs($administrator)
            ->put(route('admin.profile.update'), [
                'name' => $administrator->name,
                'email' => $administrator->email,
                'phone' => $administrator->phone,
                'profile_photo' => UploadedFile::fake()->image('admin.png'),
            ])
            ->assertRedirect(route('admin.profile.edit'));

        $administrator->refresh();
        $this->assertNotNull($administrator->profile_photo_path);
        Storage::disk('public')->assertExists($administrator->profile_photo_path);

        $this->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee(asset('storage/'.$administrator->profile_photo_path), false);
        $this->get(route('admin.members.index'))
            ->assertOk()
            ->assertSee(asset('storage/'.$member->profile_photo_path), false);
        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee(asset('storage/'.$administrator->profile_photo_path), false);
    }

    public function test_member_profile_photo_can_be_uploaded_directly_and_requires_a_valid_signature(): void
    {
        config([
            'services.vercel_blob.required' => true,
            'services.vercel_blob.public_token' => 'vercel_blob_rw_publicstore_testtoken',
        ]);
        $member = Member::create([
            'first_name' => 'Awa',
            'last_name' => 'Ndiaye',
            'phone' => '771111111',
            'city' => 'Dakar',
            'password' => Hash::make('MemberPass123'),
        ]);

        $upload = $this->withSession(['member_id' => $member->id])
            ->postJson(route('member.profile.photo-upload-token'), [
                'name' => 'awa.png',
                'size' => 1024,
            ])
            ->assertOk()
            ->json();

        $this->assertMatchesRegularExpression('#^profile-photos/members/[0-9a-f-]+\.png$#', $upload['pathname']);
        $this->assertSame('image/png', $upload['content_type']);
        preg_match('/^vercel_blob_client_publicstore_(.+)$/', $upload['client_token'], $matches);
        $decodedToken = base64_decode($matches[1] ?? '', true);
        $this->assertIsString($decodedToken);
        [, $payload] = explode('.', $decodedToken, 2);
        $constraints = json_decode(base64_decode($payload, true), true);
        $this->assertSame(5120 * 1024, $constraints['maximumSizeInBytes']);
        $this->assertSame(['image/png'], $constraints['allowedContentTypes']);
        $this->withSession(['member_id' => $member->id])
            ->postJson(route('member.profile.photo-upload-token'), [
                'name' => 'trop-grande.png',
                'size' => (5120 * 1024) + 1,
            ])
            ->assertUnprocessable();

        $profileData = [
            'first_name' => 'Awa',
            'last_name' => 'Ndiaye',
            'phone' => '771111111',
            'city' => 'Dakar',
            'uploaded_profile_photo_path' => $upload['pathname'],
            'uploaded_profile_photo_name' => $upload['name'],
            'uploaded_profile_photo_signature' => str_repeat('0', 64),
        ];
        $this->withSession(['member_id' => $member->id])
            ->put(route('member.profile.update'), $profileData)
            ->assertSessionHasErrors('profile_photo');
        $this->assertNull($member->fresh()->profile_photo_path);

        $profileData['uploaded_profile_photo_signature'] = $upload['signature'];
        $this->withSession(['member_id' => $member->id])
            ->put(route('member.profile.update'), $profileData)
            ->assertRedirect(route('member.profile.edit'));
        $this->assertSame($upload['pathname'], $member->fresh()->profile_photo_path);
    }

    public function test_administrator_and_admin_managed_member_photos_can_be_uploaded_directly(): void
    {
        config([
            'services.vercel_blob.required' => true,
            'services.vercel_blob.public_token' => 'vercel_blob_rw_publicstore_testtoken',
        ]);
        $administrator = User::factory()->create([
            'is_admin' => true,
            'phone' => '7891840434',
        ]);
        $member = Member::create([
            'first_name' => 'Moussa',
            'last_name' => 'Fall',
            'phone' => '770000123',
            'city' => 'Dakar',
        ]);

        $this->actingAs($administrator);
        $adminUpload = $this->postJson(route('admin.profile.photo-upload-token'), [
            'name' => 'admin.webp',
            'size' => 1024,
        ])->assertOk()->json();

        $this->put(route('admin.profile.update'), [
            'name' => $administrator->name,
            'email' => $administrator->email,
            'phone' => $administrator->phone,
            'uploaded_profile_photo_path' => $adminUpload['pathname'],
            'uploaded_profile_photo_name' => $adminUpload['name'],
            'uploaded_profile_photo_signature' => $adminUpload['signature'],
        ])->assertRedirect(route('admin.profile.edit'));
        $this->assertSame($adminUpload['pathname'], $administrator->fresh()->profile_photo_path);

        $memberUpload = $this->postJson(route('admin.member.photo-upload-token'), [
            'name' => 'moussa.jpg',
            'size' => 1024,
        ])->assertOk()->json();
        $this->patch(route('admin.member.update', $member), [
            'first_name' => 'Moussa',
            'last_name' => 'Fall',
            'phone' => '770000123',
            'city' => 'Dakar',
            'uploaded_profile_photo_path' => $memberUpload['pathname'],
            'uploaded_profile_photo_name' => $memberUpload['name'],
            'uploaded_profile_photo_signature' => $memberUpload['signature'],
        ])->assertRedirect(route('admin.members.index'));
        $this->assertSame($memberUpload['pathname'], $member->fresh()->profile_photo_path);
    }

    public function test_publication_images_are_lazy_loaded_and_videos_are_not_preloaded(): void
    {
        Post::create([
            'title' => 'Image optimisée',
            'type' => 'image',
            'media_path' => 'publications/exemple.png',
            'published_at' => now(),
        ]);
        Post::create([
            'title' => 'Vidéo optimisée',
            'type' => 'video',
            'media_path' => 'publications/exemple.mp4',
            'published_at' => now(),
        ]);

        $this->get(route('publications'))
            ->assertOk()
            ->assertSee('data-lazy-src=', false)
            ->assertSee('loading="lazy" decoding="async"', false)
            ->assertSee('preload="none"', false);
    }

    public function test_administrator_can_reset_a_member_password_but_cannot_view_the_existing_password(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $oldPasswordHash = Hash::make('MemberPass123');
        $member = Member::create([
            'first_name' => 'Moussa',
            'last_name' => 'Fall',
            'phone' => '770000123',
            'city' => 'Dakar',
            'password' => $oldPasswordHash,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.members.index'))
            ->assertOk()
            ->assertSee('Identifiant :')
            ->assertSee('https://wa.me/221770000123', false)
            ->assertDontSee($oldPasswordHash);

        $this->actingAs($admin)
            ->get(route('admin.member.edit', $member))
            ->assertOk()
            ->assertSee('temporary_password')
            ->assertSee('name="profile_photo"', false)
            ->assertDontSee($oldPasswordHash);

        $this->patch(route('admin.member.update', $member), [
            'first_name' => 'Moussa',
            'last_name' => 'Fall',
            'phone' => '770000123',
            'city' => 'Dakar',
            'temporary_password' => 'TemporaryPass123',
            'temporary_password_confirmation' => 'TemporaryPass123',
            'profile_photo' => UploadedFile::fake()->image('moussa.png'),
        ])->assertRedirect(route('admin.members.index'));

        $member->refresh();
        $this->assertNotNull($member->profile_photo_path);
        Storage::disk('public')->assertExists($member->profile_photo_path);
        $this->assertTrue(Hash::check('TemporaryPass123', $member->password));
        $this->assertNotSame('TemporaryPass123', $member->password);
        $this->assertTrue($member->must_change_password);

        $this->post(route('member.login'), [
            'phone' => '770000123',
            'password' => 'TemporaryPass123',
        ])->assertRedirect(route('member.password.edit'));

        $this->put(route('member.password.update'), [
            'password' => 'UpdatedPass123',
            'password_confirmation' => 'UpdatedPass123',
        ])->assertRedirect(route('member.profile.edit'));
    }

    public function test_member_can_register_with_a_private_password_and_sign_in_after_admin_approval(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->get(route('member.login'))
            ->assertOk()
            ->assertSee(route('member.register'))
            ->assertSee('+221')
            ->assertDontSee('name="first_name"', false)
            ->assertDontSee('name="last_name"', false);
        $this->get(route('member.register'))
            ->assertOk()
            ->assertSee('password_confirmation')
            ->assertSee('+221')
            ->assertSee('aria-current="page"', false);
        $this->post(route('member.login'), [
            'phone' => '770000123',
            'password' => 'MemberPass123',
        ])->assertSessionHasErrors('phone');

        $this->post(route('join'), [
            'first_name' => 'Moussa',
            'last_name' => 'Fall',
            'phone' => '770000123',
            'city' => 'Dakar',
            'password' => 'MemberPass123',
            'password_confirmation' => 'MemberPass123',
        ])->assertRedirect(route('member.registration.confirmation'))
            ->assertSessionHas('membership_notice', 'Votre demande est en attente de validation. Vous serez connecté automatiquement après son acceptation.');

        $this->get(route('member.registration.confirmation'))
            ->assertOk()
            ->assertSee('data-auto-dismiss-notice', false)
            ->assertSee('Votre demande est en attente de validation. Vous serez connecté automatiquement après son acceptation.')
            ->assertSee('data-member-approval-check', false)
            ->assertSee('Demande envoyée.')
            ->assertDontSee('Votre demande est en attente de validation.</h1>')
            ->assertSee('← Retour à l’accueil')
            ->assertDontSee('password_confirmation')
            ->assertDontSee('action="'.route('join').'"', false);

        $this->get(route('member.registration.confirmation'))
            ->assertOk()
            ->assertDontSee('Votre demande est en attente de validation. Vous serez connecté automatiquement après son acceptation.');

        $application = MembershipApplication::where('phone', '770000123')->firstOrFail();
        $this->assertNull($application->age);
        $this->assertTrue(Hash::check('MemberPass123', $application->password));
        $this->assertNotSame('MemberPass123', $application->password);
        $this->assertEquals($application->id, session('pending_membership_application_id'));

        $this->post(route('member.login'), [
            'phone' => '770000123',
            'password' => 'MemberPass123',
        ])->assertSessionHasErrors([
            'phone' => 'Veuillez attendre que l’administrateur accepte votre demande avant de vous connecter.',
        ]);
        $this->get(route('member.login'))
            ->assertOk()
            ->assertSee('Veuillez attendre que l’administrateur accepte votre demande avant de vous connecter.');

        $this->actingAs($admin)
            ->patch(route('admin.application.review', $application), ['status' => 'acceptee'])
            ->assertRedirect(route('admin.applications.index'));

        $member = Member::where('phone', '770000123')->firstOrFail();
        $this->assertTrue(Hash::check('MemberPass123', $member->password));
        $this->assertFalse($member->must_change_password);

        $this->post(route('member.registration.check'))
            ->assertOk()
            ->assertJson([
                'status' => 'accepted',
                'redirect' => route('member.profile.edit'),
            ]);
        $this->assertEquals($member->id, session('member_id'));

        $this->get(route('member.profile.edit'))
            ->assertOk()
            ->assertSee('Modifier mon profil')
            ->assertSee('Moussa');
        $this->post(route('member.logout'));
        $this->post(route('member.login'), [
            'phone' => '770000123',
            'password' => 'MemberPass123',
        ])->assertRedirect(route('member.profile.edit'));
        $this->assertEquals($member->id, session('member_id'));
        $this->get(route('admin.members.index'))->assertRedirect(route('admin.login'));
    }

    public function test_member_login_explains_when_a_membership_application_was_refused(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->post(route('join'), [
            'first_name' => 'Awa',
            'last_name' => 'Ndiaye',
            'phone' => '771234567',
            'city' => 'Dakar',
            'password' => 'MemberPass123',
            'password_confirmation' => 'MemberPass123',
        ])->assertRedirect(route('member.registration.confirmation'));

        $application = MembershipApplication::where('phone', '771234567')->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.application.review', $application), ['status' => 'refusee'])
            ->assertRedirect(route('admin.applications.index'));

        $refusalMessage = 'Votre demande a été refusée. Vous ne pouvez pas devenir membre de l’association. Veuillez nous contacter au +221 78 191 68 48 ou au +221 78 918 40 34, ou par e-mail à n.paya04@gmail.com.';
        $this->post(route('member.login'), [
            'phone' => '771234567',
            'password' => 'MemberPass123',
        ])->assertSessionHasErrors(['phone' => $refusalMessage]);

        $this->get(route('member.login'))
            ->assertOk()
            ->assertSee($refusalMessage)
            ->assertSee('+221 78 191 68 48')
            ->assertSee('+221 78 918 40 34')
            ->assertSee('n.paya04@gmail.com');
    }

    public function test_member_registration_requires_a_confirmed_password_and_duplicate_pending_signup_is_rejected(): void
    {
        $signup = [
            'first_name' => 'Awa',
            'last_name' => 'Ndiaye',
            'phone' => '771234567',
            'city' => 'Dakar',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ];

        $this->post(route('join'), array_merge($signup, [
            'password_confirmation' => 'different-password',
        ]))->assertSessionHasErrors('password');
        $this->get(route('member.register'))
            ->assertSee('La confirmation du mot de passe ne correspond pas.')
            ->assertDontSee('validation.confirmed');

        $this->post(route('join'), $signup)->assertRedirect(route('member.registration.confirmation'));
        $this->post(route('join'), $signup)->assertSessionHasErrors('phone');

        $this->assertDatabaseCount('membership_applications', 1);
    }

    public function test_admin_added_member_can_register_and_get_access_after_approval(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post(route('admin.member.save'), [
            'first_name' => 'Fatou',
            'last_name' => 'Ba',
            'phone' => '779999111',
            'city' => 'Pikine',
        ])->assertRedirect(route('admin.members.index'));

        $this->post(route('join'), [
            'first_name' => 'Fatou',
            'last_name' => 'Ba',
            'phone' => '779999111',
            'city' => 'Pikine',
            'password' => 'FatouPass123',
            'password_confirmation' => 'FatouPass123',
        ])->assertRedirect(route('member.registration.confirmation'));

        $application = MembershipApplication::where('phone', '779999111')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.application.review', $application), [
            'status' => 'acceptee',
        ])->assertRedirect(route('admin.applications.index'));

        $this->assertDatabaseCount('members', 1);
        $this->assertTrue(Hash::check('FatouPass123', Member::where('phone', '779999111')->value('password')));
    }

    public function test_member_list_is_not_publicly_accessible(): void
    {
        $this->get(route('admin.members.index'))->assertRedirect(route('admin.login'));
        $this->get(route('member.dashboard'))->assertRedirect(route('member.login'));
        $this->get('/espace-membre/membres')->assertNotFound();
    }

    public function test_member_and_application_phones_link_to_whatsapp_only_in_admin_pages(): void
    {
        $member = Member::create([
            'first_name' => 'Moussa',
            'last_name' => 'Fall',
            'phone' => '770000123',
            'city' => 'Dakar',
        ]);
        MembershipApplication::create([
            'first_name' => 'Awa',
            'last_name' => 'Ndiaye',
            'age' => 28,
            'phone' => '770000456',
            'city' => 'Dakar',
            'status' => 'nouvelle',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('wa.me');
        $this->get(route('admin.members.index'))
            ->assertRedirect(route('admin.login'));

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('admin.members.index'))
            ->assertOk()
            ->assertSee('https://wa.me/221770000123', false)
            ->assertSee('Identifiant :');

        $this->get(route('admin.applications.index'))
            ->assertOk()
            ->assertSee('https://wa.me/221770000456', false)
            ->assertSee('WhatsApp l’indiquera');
    }
}
