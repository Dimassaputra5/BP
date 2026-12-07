<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\ParticipantController as AdminParticipantController;
use App\Http\Controllers\Admin\RegistrationController as AdminRegistrationController;
use App\Http\Controllers\Admin\SpeakerController as AdminSpeakerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// Language Switcher (ID / EN)
Route::get('/locale/{locale}', [AuthController::class, 'switchLocale'])->name('locale.switch');

// Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/events/{event:slug}', [HomeController::class, 'show'])->name('events.show');
Route::get('/verify-certificate/{token}', [HomeController::class, 'verifyCertificate'])->name('certificates.verify');

// Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
});

// Authenticated Routes (Participant + Admin)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Participant Dashboard & Actions
    Route::get('/dashboard', [ParticipantController::class, 'dashboard'])->name('participant.dashboard');
    Route::post('/events/{event}/register', [ParticipantController::class, 'registerEvent'])->name('events.register');
    Route::post('/registrations/{registration}/payment', [ParticipantController::class, 'uploadPayment'])->name('registrations.payment');
    Route::get('/payments/{payment}/proof', [ParticipantController::class, 'downloadPaymentProof'])->name('payments.proof');
    Route::post('/registrations/{registration}/paper', [ParticipantController::class, 'uploadPaper'])->name('registrations.paper');
    Route::get('/papers/{paper}/download', [ParticipantController::class, 'downloadPaper'])->name('papers.download');
    Route::get('/registrations/{registration}/eticket', [ParticipantController::class, 'showETicket'])->name('registrations.eticket');
    Route::get('/certificates/{certificate}/download', [ParticipantController::class, 'downloadCertificate'])->name('certificates.download');
    Route::post('/events/{event}/reviews', [ParticipantController::class, 'submitReview'])->name('events.reviews.store');

    Route::get('/notifications', [ParticipantController::class, 'notifications'])->name('participant.notifications');
    Route::post('/notifications/{notification}/read', [ParticipantController::class, 'markNotificationRead'])->name('participant.notifications.read');

    Route::get('/profile', [ParticipantController::class, 'profile'])->name('participant.profile');
    Route::put('/profile', [ParticipantController::class, 'updateProfile'])->name('participant.profile.update');
    Route::put('/profile/password', [ParticipantController::class, 'updatePassword'])->name('participant.profile.password');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/check-update', [SettingsController::class, 'checkUpdate'])->name('settings.check-update');
    Route::put('/settings/app', [SettingsController::class, 'updateApp'])->middleware('role:admin')->name('settings.app.update');
    Route::get('/settings/backup-db', [SettingsController::class, 'backupDb'])->middleware('role:admin')->name('settings.backup');
});

// Admin / Panitia Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/export/participants', [AdminDashboardController::class, 'exportAllParticipants'])->name('export.all');
    Route::get('/events/{event}/export', [AdminDashboardController::class, 'exportEventParticipants'])->name('events.export');

    // Master Categories
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    // Master Speakers
    Route::get('/speakers', [AdminSpeakerController::class, 'index'])->name('speakers.index');
    Route::post('/speakers', [AdminSpeakerController::class, 'store'])->name('speakers.store');
    Route::put('/speakers/{speaker}', [AdminSpeakerController::class, 'update'])->name('speakers.update');
    Route::delete('/speakers/{speaker}', [AdminSpeakerController::class, 'destroy'])->name('speakers.destroy');

    // Master Participants
    Route::get('/participants', [AdminParticipantController::class, 'index'])->name('participants.index');
    Route::post('/participants', [AdminParticipantController::class, 'store'])->name('participants.store');
    Route::put('/participants/{user}', [AdminParticipantController::class, 'update'])->name('participants.update');
    Route::delete('/participants/{user}', [AdminParticipantController::class, 'destroy'])->name('participants.destroy');

    // Events + Schedules (Rundown) + Committees
    Route::get('/events', [AdminEventController::class, 'index'])->name('events.index');
    Route::get('/events/create', [AdminEventController::class, 'create'])->name('events.create');
    Route::post('/events', [AdminEventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [AdminEventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [AdminEventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [AdminEventController::class, 'destroy'])->name('events.destroy');
    Route::get('/events/{event}/manage', [AdminEventController::class, 'manage'])->name('events.manage');
    Route::post('/events/{event}/schedules', [AdminEventController::class, 'storeSchedule'])->name('events.schedules.store');
    Route::delete('/schedules/{schedule}', [AdminEventController::class, 'destroySchedule'])->name('schedules.destroy');
    Route::post('/events/{event}/committees', [AdminEventController::class, 'storeCommittee'])->name('events.committees.store');
    Route::delete('/committees/{committee}', [AdminEventController::class, 'destroyCommittee'])->name('committees.destroy');

    // Registrations, Payments, Papers & Certificates
    Route::get('/registrations', [AdminRegistrationController::class, 'index'])->name('registrations.index');
    Route::post('/registrations/check-in', [AdminRegistrationController::class, 'checkIn'])->name('registrations.checkin');
    Route::patch('/registrations/{registration}/status', [AdminRegistrationController::class, 'updateStatus'])->name('registrations.status');
    Route::patch('/payments/{payment}/verify', [AdminRegistrationController::class, 'verifyPayment'])->name('payments.verify');
    Route::patch('/papers/{paper}/review', [AdminRegistrationController::class, 'reviewPaper'])->name('papers.review');
    Route::post('/registrations/{registration}/certificate', [AdminRegistrationController::class, 'issueCertificate'])->name('registrations.certificate');
});
