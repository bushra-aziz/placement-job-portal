<?php

use App\Http\Controllers\Candidate\CandidateProfileController;
use App\Http\Controllers\Employer\CompanyController;
use App\Http\Controllers\Employer\OpportunityController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'role:candidate'])
    ->prefix('candidate')->name('candidate.')
    ->group(function () {
        Route::get('/profile', [CandidateProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [CandidateProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [CandidateProfileController::class, 'destroy'])->name('profile.destroy');
    });

Route::middleware(['auth', 'verified', 'role:employer'])
    ->prefix('employer')->name('employer.')
    ->group(function () {
        Route::resource('company', CompanyController::class)
            ->parameters(['company' => 'company'])
            ->except(['index', 'show']);
        Route::resource('opportunities', OpportunityController::class)->except(['show']);
    });

require __DIR__.'/auth.php';
