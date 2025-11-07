<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Auth\PhoneAuthController;
use App\Http\Controllers\Auth\PhoneRegisterController;
use App\Http\Controllers\Auth\PhonePasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Debug\WhatsAppTestController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SectionsController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\PracticeSessionController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// Dashboard protegido
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('auth')->name('dashboard');
Route::post('/dashboard/practice-tables', [DashboardController::class, 'savePracticeTables'])->middleware('auth')->name('dashboard.practice.save');
Route::post('/dashboard/reset-level', [DashboardController::class, 'resetLevel'])->middleware('auth')->name('dashboard.level.reset');
Route::get('/dashboard/multiplication', [DashboardController::class, 'multiplication'])->middleware('auth')->name('dashboard.multiplication');
Route::post('/dashboard/multiplication/submit', [DashboardController::class, 'submitMultiplication'])->middleware('auth')->name('dashboard.multiplication.submit');
// Detalle de sesión de práctica
Route::get('/sessions/{id}', [PracticeSessionController::class, 'show'])->middleware('auth')->name('sessions.show');

// Perfil de usuario (ver/editar apodo y avatar)
Route::middleware('auth')->group(function(){
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Secciones informativas
Route::get('/s/{slug}', [SectionsController::class, 'show'])->name('sections.show');

// Ranking mundial por juego
Route::get('/leaderboard/{slug?}', [LeaderboardController::class, 'index'])->name('leaderboard.index');

// Ruta de prueba para WhatsApp Cloud API (requiere login). Ejemplo:
// /whatsapp/test?to=5917XXXXXXXX&mode=cloud
Route::get('/whatsapp/test', [WhatsAppTestController::class, 'send'])
    ->middleware(['auth', 'throttle:3,1'])
    ->name('whatsapp.test');

// Login por teléfono con WhatsApp
Route::get('/login-phone', [PhoneAuthController::class, 'showForm'])->name('phone.login.show');
Route::post('/login-phone', [PhoneAuthController::class, 'sendOtp'])->middleware('throttle:5,1')->name('phone.login.send');

Route::get('/verify-otp', [PhoneAuthController::class, 'showVerify'])->name('otp.verify.show');
Route::post('/verify-otp', [PhoneAuthController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('otp.verify.submit');
Route::post('/verify-otp/resend', [PhoneAuthController::class, 'resendOtp'])->middleware('throttle:5,1')->name('otp.verify.resend');

Route::post('/logout', [PhoneAuthController::class, 'logout'])->name('logout');

// Registro por teléfono (email sintético + password) y verificación por código
Route::get('/register-phone', [PhoneRegisterController::class, 'showRegister'])->name('register.phone.show');
Route::post('/register-phone', [PhoneRegisterController::class, 'register'])->middleware('throttle:5,1')->name('register.phone.submit');
Route::get('/verify-register', [PhoneRegisterController::class, 'showVerify'])->name('register.verify.show');
Route::post('/verify-register', [PhoneRegisterController::class, 'verifyCode'])->middleware('throttle:10,1')->name('register.verify.submit');
Route::post('/verify-register/resend', [PhoneRegisterController::class, 'resendCode'])->middleware('throttle:5,1')->name('register.verify.resend');

// Login visual: teléfono + contraseña (mapeado a email interno)
Route::get('/login-phone-password', [PhoneRegisterController::class, 'showLoginPassword'])->name('login.phone.password.show');
Route::post('/login-phone-password', [PhoneRegisterController::class, 'loginPassword'])->middleware('throttle:10,1')->name('login.phone.password.submit');

// Olvidé mi contraseña (por teléfono)
Route::get('/forgot-phone', [PhonePasswordResetController::class, 'showRequest'])->name('password.phone.request');
Route::post('/forgot-phone', [PhonePasswordResetController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.phone.send');
Route::get('/reset-phone-verify', [PhonePasswordResetController::class, 'showVerify'])->name('password.phone.verify.show');
Route::post('/reset-phone-verify', [PhonePasswordResetController::class, 'verifyCode'])->middleware('throttle:10,1')->name('password.phone.verify.submit');
Route::post('/reset-phone-verify/resend', [PhonePasswordResetController::class, 'resend'])->middleware('throttle:5,1')->name('password.phone.verify.resend');
Route::get('/reset-phone-new', [PhonePasswordResetController::class, 'showNew'])->name('password.phone.new.show');
Route::post('/reset-phone-new', [PhonePasswordResetController::class, 'setNew'])->middleware('throttle:5,1')->name('password.phone.new.submit');
