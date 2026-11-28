<?php

use App\Http\Controllers\PrainhaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PrainhaController::class, 'home'])->name('home');
Route::get('/quadras', [PrainhaController::class, 'courts'])->name('courts');
Route::get('/reservas/disponibilidade', [PrainhaController::class, 'checkAvailability'])->name('reservations.availability');
Route::post('/reservas', [PrainhaController::class, 'storeReservation'])->name('reservations.create');
Route::middleware('guest')->group(function () {
    Route::get('/entrar', [PrainhaController::class, 'loginForm'])->name('login');
    Route::post('/entrar', [PrainhaController::class, 'login']);
    Route::post('/cadastro-equipe', [PrainhaController::class, 'registerTeamMember'])->name('team.register');
});
Route::middleware(['auth', 'admin'])->group(function () {
    Route::post('/sair', [PrainhaController::class, 'logout'])->name('logout');
    Route::get('/painel', [PrainhaController::class, 'dashboard'])->name('dashboard');
    Route::get('/reservas', [PrainhaController::class, 'reservations'])->name('reservations');
    Route::delete('/reservas/{reservation}', [PrainhaController::class, 'cancelReservation'])->name('reservations.cancel');
    Route::patch('/gestao/reservas/{reservation}/pagamento', [PrainhaController::class, 'updateReservationPayment'])->name('admin.reservations.payment');
    Route::put('/gestao/reservas/{reservation}/dados', [PrainhaController::class, 'updateReservationDetails'])->name('admin.reservations.details');
    Route::delete('/gestao/reservas/{reservation}/excluir', [PrainhaController::class, 'deleteReservation'])->name('admin.reservations.delete');
    Route::get('/gestao/quadras', [PrainhaController::class, 'manageCourts'])->name('admin.courts');
    Route::post('/gestao/quadras', [PrainhaController::class, 'storeCourt'])->name('admin.courts.create');
    Route::put('/gestao/quadras/{court}', [PrainhaController::class, 'updateCourt'])->name('admin.courts.update');
    Route::patch('/gestao/reservas/{reservation}', [PrainhaController::class, 'updateReservation'])->name('admin.reservations.update');
    Route::get('/gestao/equipe', [PrainhaController::class, 'team'])->name('admin.team');
    Route::post('/gestao/equipe', [PrainhaController::class, 'storeTeamMember'])->name('admin.team.create');
    Route::delete('/gestao/equipe/{member}', [PrainhaController::class, 'deleteTeamMember'])->name('admin.team.delete');
});
