<?php

use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CandidateProfileController;
use App\Http\Controllers\Api\V1\OpportunityController;
use Illuminate\Support\Facades\Route;

/*
| Versioned REST API: /api/v1/...
| Contract and examples: docs/API.md, Postman: docs/postman/
*/
Route::prefix('v1')->name('api.v1.')->group(function () {
    // Auth
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('auth.login');

    // Public catalogue
    Route::get('opportunities', [OpportunityController::class, 'index'])->name('opportunities.index');
    Route::get('opportunities/{opportunity}', [OpportunityController::class, 'show'])
        ->whereNumber('opportunity')
        ->name('opportunities.show');

    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');

        // Employer
        Route::middleware(['role:employer', 'ability:opportunities:write'])->group(function () {
            Route::post('opportunities', [OpportunityController::class, 'store'])->name('opportunities.store');
            Route::put('opportunities/{opportunity}', [OpportunityController::class, 'update'])->whereNumber('opportunity')->name('opportunities.update');
            Route::delete('opportunities/{opportunity}', [OpportunityController::class, 'destroy'])->whereNumber('opportunity')->name('opportunities.destroy');
        });

        // Candidate
        Route::middleware('role:candidate')->group(function () {
            Route::get('candidate/profile', [CandidateProfileController::class, 'show'])
                ->middleware('ability:profile:read')->name('candidate.profile.show');
            Route::put('candidate/profile', [CandidateProfileController::class, 'update'])
                ->middleware('ability:profile:write')->name('candidate.profile.update');
            Route::post('opportunities/{opportunity}/apply', [ApplicationController::class, 'store'])
                ->whereNumber('opportunity')
                ->middleware(['ability:applications:write', 'throttle:10,1'])
                ->name('applications.store');
        });

        // Candidate (own) or employer (received)
        Route::get('applications', [ApplicationController::class, 'index'])
            ->middleware('ability:applications:read')
            ->name('applications.index');
    });
});
