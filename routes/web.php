<?php

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Dashboard;
use App\Livewire\Leases;
use App\Livewire\Properties;
use App\Livewire\Tenants;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => Auth::check() ? redirect()->route('dashboard') : redirect()->route('login'))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/inscription', Register::class)->name('register');
    Route::get('/connexion', Login::class)->name('login');
    Route::get('/mot-de-passe-oublie', ForgotPassword::class)->name('password.forgot');
});

Route::middleware('auth')->group(function () {
    Route::get('/tableau-de-bord', Dashboard::class)->name('dashboard');
    Route::get('/biens', Properties\Index::class)->name('properties.index');
    Route::get('/biens/{property}', Properties\Show::class)->name('properties.show');
    Route::get('/locataires', Tenants\Index::class)->name('tenants.index');
    Route::get('/locataires/{tenant}', Tenants\Show::class)->name('tenants.show');
    Route::get('/baux/nouveau', Leases\Create::class)->name('leases.create');
    Route::get('/baux/{lease}', Leases\Show::class)->name('leases.show');

    Route::post('/deconnexion', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
