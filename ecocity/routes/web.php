<?php

use App\Http\Controllers\Action;
use App\Http\Controllers\Page;
use App\Http\Middleware\Active;
use App\Services\Accounts;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]+');
Route::pattern('other', '[0-9]+');
Route::middleware(Active::class)->group(function () {
    Route::get('/', Page::class)->name('home');
    Route::get('/about', Page::class)->name('about');
    Route::get('/events', Page::class)->name('events');
    Route::get('/events/{id}', Page::class)->name('event');
    Route::get('/teams', Page::class)->middleware(['auth'])->name('teams');
    Route::get('/teams/{id}', Page::class)->middleware(['auth'])->name('team');
    Route::get('/volunteer', Page::class)->name('volunteer');
    Route::get('/volunteer/thanks', Page::class)->name('thanks');
    Route::get('/sitemap.xml', Page::class)->name('sitemap');
    Route::get('/robots.txt', Page::class)->name('robots');

    Route::get('/login', Page::class)->middleware('guest')->name('login');
    Route::get('/register', Page::class)->middleware('guest')->name('register');
    Route::post('/register', ['uses' => Action::class.'@__invoke', 'access' => 'public', 'service' => Accounts::class])->middleware('guest')->name('register.save');
    Route::post('/login', ['uses' => Action::class.'@__invoke', 'access' => 'public', 'service' => Accounts::class])->middleware('guest')->name('login.save');
    Route::post('/volunteer', ['uses' => Action::class.'@__invoke', 'access' => 'public', 'service' => Accounts::class])->middleware('guest')->name('volunteer.save');
    Route::get('/profile', Page::class)->middleware(['auth'])->name('profile');
    Route::get('/profile/password', Page::class)->middleware(['auth'])->name('password');
    Route::get('/notifications', Page::class)->middleware(['auth'])->name('notifications');
    Route::post('/logout', ['uses' => Action::class.'@__invoke', 'access' => 'account', 'service' => Accounts::class])->middleware(['auth'])->name('logout');
    Route::post('/profile', ['uses' => Action::class.'@__invoke', 'access' => 'account', 'service' => Accounts::class])->middleware(['auth'])->name('profile.save');
    Route::post('/profile/password', ['uses' => Action::class.'@__invoke', 'access' => 'account', 'service' => Accounts::class])->middleware(['auth'])->name('password.save');
    Route::post('/notifications/{id}', ['uses' => Action::class.'@__invoke', 'access' => 'account', 'service' => Accounts::class])->middleware(['auth'])->name('read');
    Route::post('/notifications', ['uses' => Action::class.'@__invoke', 'access' => 'account', 'service' => Accounts::class])->middleware(['auth'])->name('readAll');
    Route::get('/users', Page::class)->middleware(['auth', 'can:admin'])->name('users');
    Route::get('/users/export.csv', Page::class)->middleware(['auth', 'can:admin'])->name('export');
    Route::get('/applications', Page::class)->middleware(['auth', 'can:admin'])->name('applications');
    Route::post('/users/{id}/block', ['uses' => Action::class.'@__invoke', 'access' => 'admin', 'service' => Accounts::class])->middleware(['auth', 'can:admin'])->name('block');
    Route::post('/users/{id}/unblock', ['uses' => Action::class.'@__invoke', 'access' => 'admin', 'service' => Accounts::class])->middleware(['auth', 'can:admin'])->name('unblock');
    Route::post('/applications/{id}/approve', ['uses' => Action::class.'@__invoke', 'access' => 'admin', 'service' => Accounts::class])->middleware(['auth', 'can:admin'])->name('approve');
    Route::post('/applications/{id}/reject', ['uses' => Action::class.'@__invoke', 'access' => 'admin', 'service' => Accounts::class])->middleware(['auth', 'can:admin'])->name('reject');
});
