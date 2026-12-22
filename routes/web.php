<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\BetController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\MyBetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StreamController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:admin')->group(function () {
    Route::get('admin/login', [Admin\Auth\AuthenticatedSessionController::class, 'create'])->name('admin.login');
    Route::post('admin/login', [Admin\Auth\AuthenticatedSessionController::class, 'store']);
});

Route::post('admin/logout', [Admin\Auth\AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth:admin')
    ->name('admin.logout');

Route::middleware('guest')->group(function () {
    Route::get('login', [Auth\AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [Auth\AuthenticatedSessionController::class, 'store']);

    Route::get('register', [Auth\RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [Auth\RegisteredUserController::class, 'store']);

    Route::get('forgot-password', [Auth\PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [Auth\PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('reset-password/{token}', [Auth\NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [Auth\NewPasswordController::class, 'store'])->name('password.store');

    Route::get('two-factor-challenge', [Auth\TwoFactorChallengeController::class, 'create'])->name('two-factor.login');
    Route::post('two-factor-challenge', [Auth\TwoFactorChallengeController::class, 'store']);
});

Route::post('logout', [Auth\AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['participant', 'auth'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::post('sala/{stream}/comentarios', [CommentController::class, 'store'])->name('comments.store');
    Route::post('sala/{stream}/ofertas', [BetController::class, 'store'])->name('bets.store');
    Route::post('ofertas/{bet}/cubrir', [BetController::class, 'cover'])->name('bets.cover');
    Route::post('ofertas/{bet}/cancelar', [BetController::class, 'cancel'])->name('bets.cancel');

    Route::get('mis-apuestas', MyBetController::class)->name('bets.index');
    Route::get('historial', HistoryController::class)->name('history.index');

    Route::get('cuenta', [AccountController::class, 'index'])->name('account.index');
    Route::post('cuenta/deposito', [AccountController::class, 'deposit'])->name('account.deposit');
    Route::get('cuenta/deposito/{movement}/ficha', [AccountController::class, 'depositTicket'])->name('account.deposit.ticket');
    Route::post('cuenta/deposito/{movement}/comprobante', [AccountController::class, 'uploadReceipt'])->name('account.deposit.receipt');
    Route::post('cuenta/retiro', [AccountController::class, 'withdraw'])->name('account.withdraw');
});

Route::middleware('auth:web,admin')->group(function () {
    Route::get('transmisiones', [StreamController::class, 'index'])->name('streams.index');
    Route::get('sala/{stream}', [StreamController::class, 'show'])->name('streams.show');
    Route::get('sala/{stream}/comentarios', [CommentController::class, 'index'])->name('comments.index');
});

Route::middleware('auth')->group(function () {

    Route::get('perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('perfil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('perfil/notificaciones', [ProfileController::class, 'updateNotifications'])->name('profile.notifications');
    Route::post('perfil/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');

    Route::get('perfil/2fa', [Auth\TwoFactorSetupController::class, 'show'])->name('two-factor.setup');
    Route::post('perfil/2fa', [Auth\TwoFactorSetupController::class, 'confirm'])->name('two-factor.confirm');
    Route::delete('perfil/2fa', [Auth\TwoFactorSetupController::class, 'destroy'])->name('two-factor.disable');
    Route::post('perfil/2fa/recovery', [Auth\TwoFactorSetupController::class, 'regenerateRecoveryCodes'])->name('two-factor.recovery');

    Route::get('ayuda', HelpController::class)->name('help');
});

Route::prefix('admin')->name('admin.')->middleware('auth:admin')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('depositos', [Admin\MovementController::class, 'index'])->name('movements.index');
    Route::get('movimientos/{movement}/comprobante', [Admin\MovementController::class, 'receipt'])->name('movements.receipt');
    Route::post('movimientos/{movement}/aprobar', [Admin\MovementController::class, 'approve'])->name('movements.approve');
    Route::post('movimientos/{movement}/rechazar', [Admin\MovementController::class, 'reject'])->name('movements.reject');

    Route::get('configuracion', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('configuracion', [Admin\SettingController::class, 'update'])->name('settings.update');

    Route::get('transmisiones', [Admin\StreamController::class, 'index'])->name('streams.index');
    Route::post('transmisiones', [Admin\StreamController::class, 'store'])->name('streams.store');
    Route::post('transmisiones/preview', [Admin\StreamController::class, 'preview'])->name('streams.preview');
    Route::put('transmisiones/{stream}', [Admin\StreamController::class, 'update'])->name('streams.update');
    Route::post('transmisiones/{stream}/publicar', [Admin\StreamController::class, 'publish'])->name('streams.publish');
    Route::post('transmisiones/{stream}/jugadas', [Admin\StreamController::class, 'openRound'])->name('streams.rounds.open');
    Route::post('transmisiones/{stream}/finalizar', [Admin\StreamController::class, 'finishStream'])->name('streams.finish');
    Route::delete('transmisiones/{stream}', [Admin\StreamController::class, 'destroy'])->name('streams.destroy');
    Route::post('jugadas/{round}/cerrar', [Admin\StreamController::class, 'closeOffers'])->name('rounds.close');
    Route::get('jugadas/{round}/confirmar', [Admin\ResultController::class, 'confirm'])->name('results.confirm');
    Route::post('jugadas/{round}/resultado', [Admin\ResultController::class, 'store'])->name('results.store');

    Route::get('usuarios', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('usuarios/{user}/apuestas', [Admin\UserController::class, 'bets'])->name('users.bets');
    Route::get('usuarios/{user}/movimientos', [Admin\UserController::class, 'money'])->name('users.movements');
    Route::get('usuarios/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::post('usuarios/{user}/verificar/{field}', [Admin\UserController::class, 'verify'])
        ->whereIn('field', ['email', 'phone', 'identity'])
        ->name('users.verify');
    Route::post('usuarios/{user}/bloquear', [Admin\UserController::class, 'block'])->name('users.block');
    Route::post('usuarios/{user}/desbloquear', [Admin\UserController::class, 'unblock'])->name('users.unblock');
    Route::post('usuarios/{user}/ajuste', [Admin\UserController::class, 'adjust'])->name('users.adjust');
});
