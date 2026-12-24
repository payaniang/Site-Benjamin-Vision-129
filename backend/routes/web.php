<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\MemberAuthController;
use App\Http\Controllers\PublicController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureMemberSession;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/splash', [PublicController::class, 'home'])->name('splash');
Route::get('/actualites', [PublicController::class, 'publications'])->name('publications');
Route::get('/actualites/{post}', [PublicController::class, 'publicationShow'])->name('publications.show');
Route::get('/actualites/{post}/telecharger', [PublicController::class, 'downloadPublicationImage'])
    ->name('publications.download');
Route::get('/actualites/{post}/images/{media}/telecharger', [PublicController::class, 'downloadPublicationMedia'])
    ->name('publications.media.download');
Route::get('/evenements', [PublicController::class, 'events'])->name('events');
Route::get('/evenements/{event}/medias/telecharger', [PublicController::class, 'downloadEventMedia'])
    ->name('events.media.download');
Route::get('/evenements/{event}/medias/{media}/telecharger', [PublicController::class, 'downloadEventPhaseMedia'])
    ->name('events.phase-media.download');
Route::get('/evenements/{event}', [PublicController::class, 'eventShow'])->name('events.show');
Route::get('/evenements/{event}/suivi-complet', [PublicController::class, 'eventFollowUp'])->name('events.followup');
Route::get('/evenements/{event}/suivi/{phase}', [PublicController::class, 'eventPhase'])->name('events.phase');
Route::post('/adhesion', [PublicController::class, 'join'])->middleware('throttle:membership-application')->name('join');

Route::get('/espace-membre/connexion', [MemberAuthController::class, 'loginForm'])->name('member.login');
Route::post('/espace-membre/connexion', [MemberAuthController::class, 'login'])
    ->middleware('throttle:member-login');
Route::get('/espace-membre/inscription', [PublicController::class, 'registrationForm'])->name('member.register');
Route::get('/espace-membre/inscription/confirmation', [PublicController::class, 'registrationConfirmation'])
    ->name('member.registration.confirmation');
Route::post('/espace-membre/inscription/verification', [MemberAuthController::class, 'checkRegistrationStatus'])
    ->middleware('throttle:member-registration-status')
    ->name('member.registration.check');
Route::middleware(EnsureMemberSession::class)->prefix('espace-membre')->name('member.')->group(function () {
    Route::get('/', fn () => redirect()->route('member.profile.edit'))->name('dashboard');
    Route::get('/profil', [MemberAuthController::class, 'editProfile'])->name('profile.edit');
    Route::post('/profil/photo-upload-token', [MemberAuthController::class, 'createProfilePhotoUploadToken'])
        ->middleware('throttle:30,1')
        ->name('profile.photo-upload-token');
    Route::put('/profil', [MemberAuthController::class, 'updateProfile'])->name('profile.update');
    Route::get('/mot-de-passe', [MemberAuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/mot-de-passe', [MemberAuthController::class, 'updatePassword'])->name('password.update');
    Route::post('/deconnexion', [MemberAuthController::class, 'logout'])->name('logout');
});

Route::get('/admin/connexion', [AdminController::class, 'loginForm'])->name('admin.login');
Route::post('/admin/connexion', [AdminController::class, 'login'])
    ->middleware('throttle:admin-login')
    ->name('admin.login.submit');
Route::post('/admin/deconnexion', [AdminController::class, 'logout'])->name('admin.logout');

Route::middleware(['auth', EnsureAdmin::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/profil', [AdminController::class, 'editProfile'])->name('profile.edit');
    Route::post('/profil/photo-upload-token', [AdminController::class, 'createAdministratorProfilePhotoUploadToken'])
        ->middleware('throttle:30,1')
        ->name('profile.photo-upload-token');
    Route::put('/profil', [AdminController::class, 'updateProfile'])->name('profile.update');
    Route::get('/administrateurs', [AdminController::class, 'administratorsIndex'])->name('users.index');
    Route::get('/administrateurs/creer', [AdminController::class, 'createAdministrator'])->name('users.create');
    Route::post('/administrateurs', [AdminController::class, 'storeAdministrator'])->name('users.store');
    Route::get('/evenements', [AdminController::class, 'eventsIndex'])->name('events.index');
    Route::post('/publications/media-upload-token', [AdminController::class, 'createPublicationMediaUploadToken'])
        ->middleware('throttle:120,1')
        ->name('post.media-upload-token');
    Route::delete('/publications/{post}', [AdminController::class, 'deletePost'])->name('post.delete');
    Route::get('/publications', [AdminController::class, 'postsIndex'])->name('posts.index');
    Route::get('/publications/creer', [AdminController::class, 'createPost'])->name('post.create');
    Route::get('/publications/{post}/modifier', [AdminController::class, 'editPost'])->name('post.edit');
    Route::put('/publications/{post}', [AdminController::class, 'updatePost'])->name('post.update');
    Route::post('/publications', [AdminController::class, 'publish'])->name('publish');
    Route::get('/membres', [AdminController::class, 'membersIndex'])->name('members.index');
    Route::get('/membres/creer', [AdminController::class, 'createMember'])->name('member.create');
    Route::post('/membres/photo-upload-token', [AdminController::class, 'createMemberProfilePhotoUploadToken'])
        ->middleware('throttle:30,1')
        ->name('member.photo-upload-token');
    Route::get('/membres/{member}/modifier', [AdminController::class, 'editMember'])->name('member.edit');
    Route::get('/demandes', [AdminController::class, 'applicationsIndex'])->name('applications.index');
    Route::get('/commissions', [AdminController::class, 'commissionsIndex'])->name('commissions.index');
    Route::get('/commissions/creer', [AdminController::class, 'createCommission'])->name('commission.create');
    Route::get('/commissions/{commission}/modifier', [AdminController::class, 'editCommission'])->name('commission.edit');
    Route::get('/commissions/{commission}/supprimer', [AdminController::class, 'confirmDeleteCommission'])->name('commission.confirm-delete');
    Route::get('/suivis', [AdminController::class, 'followUpsIndex'])->name('followups.index');
    Route::post('/suivis', [AdminController::class, 'storeFollowUp'])->name('followups.store');
    Route::get('/suivis/{followUp}/modifier', [AdminController::class, 'editFollowUp'])->name('followups.edit');
    Route::patch('/suivis/{followUp}', [AdminController::class, 'updateFollowUp'])->name('followups.update');
    Route::delete('/suivis/{followUp}', [AdminController::class, 'deleteFollowUp'])->name('followups.delete');
    Route::get('/suivis/{followUp}/ouvrir', [AdminController::class, 'viewFollowUpAttachment'])->name('followups.view');
    Route::get('/suivis/{followUp}/fichier', [AdminController::class, 'downloadFollowUpAttachment'])->name('followups.download');
    Route::get('/evenements/creer', [AdminController::class, 'createEvent'])->name('event.create');
    Route::post('/evenements/media-upload-token', [AdminController::class, 'createEventMediaUploadToken'])
        ->middleware('throttle:30,1')
        ->name('event.media-upload-token');
    Route::post('/evenements', [AdminController::class, 'storeEvent'])->name('event.store');
    Route::get('/evenements/{event}/modifier', [AdminController::class, 'editEvent'])->name('event.edit');
    Route::put('/evenements/{event}', [AdminController::class, 'updateEvent'])->name('event.update');
    Route::delete('/evenements/{event}', [AdminController::class, 'deleteEvent'])->name('event.delete');
    Route::post('/evenements/{event}/suivi', [AdminController::class, 'savePhase'])->name('phase.save');
    Route::post('/evenements/{event}/suivi/media-upload-token', [AdminController::class, 'createEventPhaseMediaUploadToken'])
        ->middleware('throttle:120,1')
        ->name('phase.media-upload-token');
    Route::post('/commissions', [AdminController::class, 'saveCommission'])->name('commission.save');
    Route::put('/commissions/{commission}', [AdminController::class, 'updateCommission'])->name('commission.update');
    Route::delete('/commissions/{commission}', [AdminController::class, 'deleteCommission'])->name('commission.delete');
    Route::post('/membres', [AdminController::class, 'saveMember'])->name('member.save');
    Route::patch('/membres/{member}', [AdminController::class, 'updateMember'])->name('member.update');
    Route::delete('/membres/{member}', [AdminController::class, 'deleteMember'])->name('member.delete');
    Route::patch('/demandes/{application}', [AdminController::class, 'reviewApplication'])->name('application.review');
});
