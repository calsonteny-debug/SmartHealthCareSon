<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

Route::post('/login', [Api\AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(['api.token', 'throttle:120,1'])->name('api.')->group(function () {
    Route::post('/logout', [Api\AuthController::class, 'logout']);

    // Lookup untuk form dinamis (Fetch API)
    Route::get('/branches', [Api\LookupController::class, 'branches']);
    Route::get('/doctors', [Api\LookupController::class, 'doctors']);
    Route::get('/schedules', [Api\LookupController::class, 'schedules']);
    Route::get('/registrations/{registration}/queue', [Api\LookupController::class, 'queue']);

    Route::middleware('role:pasien,dokter,admin')->group(function () {
        Route::get('/queues', [Api\QueueController::class, 'index']);
        Route::get('/queues/{queue}', [Api\QueueController::class, 'show']);
    });
    Route::post('/queues', [Api\QueueController::class, 'store'])->middleware('role:pasien');
    Route::patch('/queues/{queue}/status', [Api\QueueController::class, 'updateStatus'])->middleware('role:dokter,admin');

    Route::get('/medical-records', [Api\MedicalRecordController::class, 'index'])->middleware('role:pasien,dokter,admin');
    Route::get('/medical-records/{medicalRecord}', [Api\MedicalRecordController::class, 'show'])->middleware('role:pasien,dokter,admin');
    Route::get('/prescriptions', [Api\PrescriptionController::class, 'index'])->middleware('role:farmasi,admin,dokter');
    Route::get('/prescriptions/{prescription}', [Api\PrescriptionController::class, 'show'])->middleware('role:farmasi,admin,dokter');
    Route::get('/payments', [Api\PaymentController::class, 'index'])->middleware('role:admin,administrasi');
    Route::get('/payments/{payment}', [Api\PaymentController::class, 'show'])->middleware('role:admin,administrasi');
    Route::post('/registrations/{registration}/payments', [Api\PaymentController::class, 'store'])
        ->middleware('role:admin,administrasi');

    Route::post('/registrations', [Api\RegistrationController::class, 'store'])->middleware('role:pasien,administrasi,admin');

    Route::middleware('role:admin,administrasi')->group(function () {
        Route::apiResource('patients', Api\PatientController::class);
        Route::post('/registrations/{registration}/bpjs-claim', [Api\RegistrationController::class, 'payBpjs']);
    });
    Route::patch('/schedules/{schedule}/status', [Api\ScheduleController::class, 'updateStatus'])->middleware('role:admin');
    Route::post('/registrations/{registration}/medical-records', [Api\RegistrationController::class, 'medicalRecord'])->middleware('role:dokter');
    Route::apiResource('medicines', Api\MedicineController::class)->middleware('role:farmasi,admin');
    Route::get('/dashboard/summary', [Api\DashboardController::class, 'summary'])->middleware('role:admin,manajemen,administrasi');
});
