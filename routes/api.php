<?php

use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\TrainingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (machine to machine)
|--------------------------------------------------------------------------
| Protected by a bearer token (LMS_API_TOKEN) and throttled. Disabled while the token is empty.
*/

Route::middleware(['api.token', 'throttle:60,1'])->prefix('v1')->group(function () {
    Route::post('employees', [EmployeeController::class, 'store'])->name('api.employees.store');
    Route::get('trainings', [TrainingController::class, 'index'])->name('api.trainings');
    Route::post('employees/password-link', [EmployeeController::class, 'sendPasswordLink'])->name('api.employees.password_link');
});

// Legacy URL used by the HR system until it is switched to /api/v1/employees.
Route::post('new-user', [EmployeeController::class, 'store'])
    ->middleware(['api.token', 'throttle:60,1']);

// Legacy URL of the old training-survey application. It used to be open to everybody; it now needs the bearer token like the rest.
Route::get('trainings', [TrainingController::class, 'index'])->middleware(['api.token', 'throttle:60,1']);
