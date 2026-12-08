<?php

use App\Http\Controllers\{AuthController, DashboardController, MedicineController, PatientController, PaymentController, QueueController, RecordController, RegistrationController, ScheduleController};
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware(app()->environment('local') ? [] : ['throttle:5,1']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:admin,administrasi')->group(function () {
        Route::resource('patients', PatientController::class)->except('show');
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{registration}', [PaymentController::class, 'store'])->name('payments.store');
    });

    Route::middleware('role:pasien,administrasi,admin')->group(function () {
        Route::get('/registrations', [RegistrationController::class, 'index'])->name('registrations.index');
        Route::get('/registrations/create', [RegistrationController::class, 'create'])->name('registrations.create');
        Route::post('/registrations', [RegistrationController::class, 'store'])->name('registrations.store');
        Route::get('/registrations/{registration}', [RegistrationController::class, 'show'])->whereNumber('registration')->name('registrations.show');
        Route::get('/jadwal', [ScheduleController::class, 'index'])->name('schedules.index');
    });

    // Portal pasien: Antrean & Status (hanya milik pasien yang login)
    Route::get('/antrean', [QueueController::class, 'index'])->middleware('role:pasien')->name('queues.index');
    Route::get('/dokter/antrean', [QueueController::class, 'doctor'])->middleware('role:dokter')->name('queues.doctor');
    Route::patch('/dokter/antrean/{queue}/status', [QueueController::class, 'updateStatus'])
        ->middleware('role:dokter')->name('queues.update');
    Route::get('/admin/antrean', [QueueController::class, 'admin'])->middleware('role:admin')->name('queues.admin');
    Route::get('/admin/antrean/{queue}', [QueueController::class, 'showAdmin'])->middleware('role:admin')->name('queues.show');
    Route::patch('/admin/antrean/{queue}/status', [QueueController::class, 'updateStatus'])
        ->middleware('role:admin')->name('queues.admin.update');

    Route::middleware('role:dokter')->group(function () {
        Route::get('/records', [RecordController::class, 'index'])->name('records.index');
        Route::post('/records/{registration}', [RecordController::class, 'store'])->name('records.store');
    });

    Route::get('/medicines', [MedicineController::class, 'index'])->middleware('role:farmasi,admin')->name('medicines.index');
});
