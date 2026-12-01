<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student;
use App\Http\Controllers\SuperAdmin;
use Illuminate\Support\Facades\Route;

/* ---------- Publik ---------- */
Route::get('/', [LandingController::class, 'home'])->name('home');
Route::get('/events', [LandingController::class, 'events'])->name('events.index');
Route::get('/events/{event:slug}', [LandingController::class, 'show'])->name('events.show');
Route::get('/fasilitas', [LandingController::class, 'facilities'])->name('facilities.public');
Route::get('/tentang', [LandingController::class, 'about'])->name('about');

/* ---------- Autentikasi ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [Auth\LoginController::class, 'create'])->name('login');
    Route::post('/login', [Auth\LoginController::class, 'store'])->name('login.store');
    Route::get('/super-admin/login', [Auth\LoginController::class, 'createSuper'])->name('super.login');
    Route::post('/super-admin/login', [Auth\LoginController::class, 'storeSuper'])->name('super.login.store');
    Route::get('/register/kampus', [Auth\RegisterController::class, 'campusForm'])->name('register.campus');
    Route::post('/register/kampus', [Auth\RegisterController::class, 'campusStore'])->middleware('throttle:5,1')->name('register.campus.store');
    Route::get('/register/mahasiswa', [Auth\RegisterController::class, 'studentForm'])->name('register.student');
    Route::post('/register/mahasiswa', [Auth\RegisterController::class, 'studentStore'])->middleware('throttle:5,1')->name('register.student.store');
    Route::get('/forgot-password', [Auth\PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [Auth\PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [Auth\PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [Auth\PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});
Route::post('/logout', [Auth\LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/* ---------- Pengguna login (semua role) ---------- */
Route::middleware(['auth', 'active.user', 'campus.approved'])->group(function () {
    Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readall');
});

/* ---------- Super Admin ---------- */
Route::middleware(['auth', 'active.user', 'role:super_admin'])->prefix('super-admin')->name('super.')->group(function () {
    Route::get('/dashboard', [SuperAdmin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/campuses', [SuperAdmin\CampusController::class, 'index'])->name('campuses.index');
    Route::get('/campuses/{campus}', [SuperAdmin\CampusController::class, 'show'])->name('campuses.show');
    Route::get('/campuses/{campus}/document', [SuperAdmin\CampusController::class, 'document'])->name('campuses.document');
    Route::post('/campuses/{campus}/approve', [SuperAdmin\CampusController::class, 'approve'])->name('campuses.approve');
    Route::post('/campuses/{campus}/reject', [SuperAdmin\CampusController::class, 'reject'])->name('campuses.reject');
    Route::get('/events', [SuperAdmin\EventController::class, 'index'])->name('events.index');
    Route::get('/categories', [SuperAdmin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [SuperAdmin\CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [SuperAdmin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [SuperAdmin\CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('/admins', [SuperAdmin\AdminController::class, 'index'])->name('admins.index');
    Route::post('/admins', [SuperAdmin\AdminController::class, 'store'])->name('admins.store');
    Route::put('/admins/{admin}', [SuperAdmin\AdminController::class, 'update'])->name('admins.update');
    Route::post('/admins/{admin}/toggle', [SuperAdmin\AdminController::class, 'toggle'])->name('admins.toggle');
    Route::post('/admins/{admin}/reset-password', [SuperAdmin\AdminController::class, 'resetPassword'])->name('admins.reset');
    Route::get('/reports', [SuperAdmin\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [SuperAdmin\ReportController::class, 'export'])->name('reports.export');
});

/* ---------- Admin Kampus ---------- */
Route::middleware(['auth', 'active.user', 'campus.approved', 'role:admin_kampus'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/kampus', [Admin\CampusProfileController::class, 'edit'])->name('campus.edit');
    Route::put('/kampus', [Admin\CampusProfileController::class, 'update'])->name('campus.update');

    Route::get('/students', [Admin\StudentController::class, 'index'])->name('students.index');
    Route::post('/students', [Admin\StudentController::class, 'store'])->name('students.store');
    Route::put('/students/{student}', [Admin\StudentController::class, 'update'])->name('students.update');
    Route::post('/students/{student}/toggle', [Admin\StudentController::class, 'toggle'])->name('students.toggle');

    Route::resource('events', Admin\EventController::class)->except(['show'])->parameters(['events' => 'event']);
    Route::post('/events/{event}/publish', [Admin\EventController::class, 'publish'])->name('events.publish');
    Route::post('/events/{event}/cancel', [Admin\EventController::class, 'cancel'])->name('events.cancel');
    Route::get('/events/{event}/participants', [Admin\ParticipantController::class, 'index'])->name('events.participants');
    Route::post('/registrations/{registration}/{action}', [Admin\ParticipantController::class, 'action'])->where('action', 'approve|reject|attend|cancel')->name('registrations.action');
    Route::get('/events/{event}/participants/export', [Admin\ParticipantController::class, 'export'])->name('events.participants.export');

    Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::resource('facilities', Admin\FacilityController::class)->parameters(['facilities' => 'facility']);
    Route::get('/schedules', [Admin\ScheduleController::class, 'index'])->name('schedules.index');
    Route::get('/schedules/create', [Admin\ScheduleController::class, 'create'])->name('schedules.create');
    Route::post('/schedules', [Admin\ScheduleController::class, 'store'])->name('schedules.store');
    Route::get('/schedules/check', [Admin\ScheduleController::class, 'check'])->name('schedules.check');
    Route::get('/schedules/{schedule}/edit', [Admin\ScheduleController::class, 'edit'])->name('schedules.edit');
    Route::put('/schedules/{schedule}', [Admin\ScheduleController::class, 'update'])->name('schedules.update');
    Route::post('/schedules/{schedule}/cancel', [Admin\ScheduleController::class, 'cancel'])->name('schedules.cancel');

    Route::get('/calendar', [Admin\CalendarController::class, 'index'])->name('calendar');
    Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [Admin\ReportController::class, 'export'])->name('reports.export');
});

/* ---------- Mahasiswa ---------- */
Route::middleware(['auth', 'active.user', 'campus.approved', 'role:mahasiswa'])->prefix('mahasiswa')->name('student.')->group(function () {
    Route::get('/dashboard', [Student\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/events', [Student\EventController::class, 'index'])->name('events.index');
    Route::get('/events/{event:slug}', [Student\EventController::class, 'show'])->name('events.show');
    Route::post('/events/{event:slug}/register', [Student\RegistrationController::class, 'store'])->name('events.register');
    Route::get('/registrations', [Student\RegistrationController::class, 'index'])->name('registrations.index');
    Route::post('/registrations/{registration}/cancel', [Student\RegistrationController::class, 'cancel'])->name('registrations.cancel');
    Route::get('/registrations/{registration}/ticket', [Student\RegistrationController::class, 'ticket'])->name('registrations.ticket');
    Route::get('/calendar', [Student\CalendarController::class, 'index'])->name('calendar');
});
