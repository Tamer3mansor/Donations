<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CaseAttachmentController;
use App\Http\Controllers\CaseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\Internal\SchedulerController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\PharmacyDebtController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});

/*
 * مسار التشغيل الخارجي للـ scheduler (بديل الـ cron على Render).
 * محمي بتوكن في SCHEDULER_TOKEN، ولو التوكن مش متظبط الراوت بيقفل.
 */
Route::get('internal/run-scheduler', [SchedulerController::class, 'run'])
    ->name('internal.scheduler');

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('cases', CaseController::class);
    Route::post('cases/{case}/attachments', [CaseController::class, 'storeAttachment'])
        ->name('cases.attachments.store');
    Route::delete('cases/{case}/attachments/{attachment}', [CaseController::class, 'destroyAttachment'])
        ->name('cases.attachments.destroy');

    Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('transactions', [TransactionController::class, 'store'])->name('transactions.store');
    // مفيش صفحة تفاصيل لحركة — بنرجّع 404 واضح بدل صفحة 405 من الـ framework.
    Route::get('transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::delete('transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    Route::resource('pharmacies', PharmacyController::class);

    Route::resource('debts', PharmacyDebtController::class)->only(['index', 'create', 'store', 'destroy']);

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::patch('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');

    Route::get('institution', [InstitutionController::class, 'edit'])->name('institution.edit');
    Route::put('institution', [InstitutionController::class, 'update'])->name('institution.update');

    // رابط موقّع مؤقت لتحميل مرفق (بيتصدر من AttachmentService).
    Route::get('attachments/{attachment}/download', [CaseAttachmentController::class, 'download'])
        ->middleware('signed')
        ->name('attachments.download');
});
