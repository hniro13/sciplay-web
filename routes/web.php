<?php

use App\Http\Controllers\Modul1Controller;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TeacherDashboardController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function (Request $request): RedirectResponse {
    if ($request->user()?->isTeacher()) {
        return redirect()->route('guru.dashboard');
    }

    return redirect()->route('modul1.index');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'role:student', 'modul1.enabled'])->group(function (): void {
    Route::get('/modul-1', [Modul1Controller::class, 'index'])->name('modul1.index');
    Route::get('/eksperimen/{code}', [Modul1Controller::class, 'show'])->name('modul1.experiments.show');
    Route::post('/eksperimen/{code}/simulasi/nilai', [Modul1Controller::class, 'evaluateSimulation'])->name('modul1.experiments.simulation.evaluate');
    Route::post('/eksperimen/{code}/pemerhatian', [Modul1Controller::class, 'saveObservation'])->name('modul1.experiments.observation.store');
    Route::post('/eksperimen/{code}/titik-semak', [Modul1Controller::class, 'saveCheckpoint'])->name('modul1.experiments.checkpoint.store');
    Route::post('/eksperimen/{code}/petunjuk', [Modul1Controller::class, 'requestHint'])->name('modul1.experiments.hint.request');
    Route::post('/eksperimen/{code}/selesai-simulasi', [Modul1Controller::class, 'completeSimulation'])->name('modul1.experiments.simulation.complete');
    Route::post('/eksperimen/{code}/laporan', [Modul1Controller::class, 'submitReport'])->name('modul1.experiments.report.store');
    Route::get('/eksperimen/{code}/laporan/cetak', [Modul1Controller::class, 'exportReport'])->name('modul1.experiments.report.export');
});

Route::middleware(['auth', 'role:teacher'])->group(function (): void {
    Route::get('/guru/dashboard', [TeacherDashboardController::class, 'index'])->name('guru.dashboard');
    Route::get('/guru/percubaan/{attempt}', [TeacherDashboardController::class, 'showAttempt'])->name('guru.attempts.show');
    Route::patch('/guru/laporan/{report}/tp', [TeacherDashboardController::class, 'confirmTp'])->name('guru.reports.confirm-tp');
    Route::patch('/guru/kebenaran/{student}', [TeacherDashboardController::class, 'updatePermissions'])->name('guru.permissions.update');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
