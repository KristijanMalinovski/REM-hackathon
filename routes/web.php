<?php

use App\Http\Controllers\InvestmentController as I;
use App\Http\Controllers\InvitationController as V;
use App\Http\Controllers\PasswordResetController as R;
use App\Http\Controllers\PortalController as P;
use App\Http\Controllers\PropertyController as L;
use App\Http\Controllers\SiteController as S;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\TrackAttribution;
use Illuminate\Support\Facades\Route;

// Public website. Registered twice: Macedonian at /, English and Turkish under /en and /tr.
$site = function () {
    Route::get('/', [S::class, 'home']);

    // Buyers (REA), renters and guests (REM). One detail URL for every listing keeps rem.mk's indexed links alive.
    Route::view('/buy/start', 'site.journey', ['journey' => 'buy']);
    Route::view('/sell', 'site.journey', ['journey' => 'sell']);
    Route::view('/rent/start', 'site.journey', ['journey' => 'rent']);
    Route::get('/buy', [L::class, 'buy']);
    Route::get('/buy/guide', [S::class, 'page'])->defaults('slug', 'buying-guide');
    Route::get('/rent', [L::class, 'rent']);
    Route::get('/stay', [L::class, 'stay']);
    Route::get('/properties', fn () => redirect(lurl('/stay'), 301)); // rem.mk's old grid was all short stays
    Route::get('/properties/{property}', [L::class, 'show']);

    // Investors (REM Invest): public pitch and case studies; the private portal is /portal.
    Route::get('/invest', [S::class, 'invest']);
    // Where the "Investments" menu item lands: two cards, log in or get an account (contact page).
    Route::view('/invest/start', 'site.invest-start');
    Route::get('/projects', [S::class, 'projects']);
    Route::get('/projects/{project:slug}', [S::class, 'project']);

    // Owners: services of REM, RAC Lynx and REM China.
    Route::get('/services', [S::class, 'services']);
    Route::get('/services/{service:slug}', [S::class, 'service']);
    Route::get('/pricing', [S::class, 'pricing']);

    Route::get('/blog', [S::class, 'blog']);
    Route::get('/blog/{post}', [S::class, 'post']);
    Route::get('/team', [S::class, 'team']);
    Route::get('/contact', [S::class, 'contact']);
    Route::post('/contact', [S::class, 'inquire'])->middleware('throttle:5,1');
    Route::get('/{slug}', [S::class, 'page'])->whereIn('slug', ['about', 'real-estate-agencies-macedonia', 'privacy']);
};

Route::middleware([SetLocale::class, TrackAttribution::class])->group(function () use ($site) {
    Route::get('/lang/{l}', function (string $l) {
        session(['locale' => $l]);

        return back();
    })->whereIn('l', SetLocale::LOCALES);
    Route::get('/sitemap.xml', [S::class, 'sitemap']);

    // Investor portal (private, invite-only: REM staff create accounts after a call).
    Route::prefix('portal')->group(function () {
        // Shown even to someone already signed in, so they can switch accounts; `bare` hides their portal sidebar.
        Route::view('/login', 'login', ['bare' => true])->name('login');
        Route::post('/login', [P::class, 'login'])->middleware('throttle:5,1');

        Route::view('/forgot-password', 'portal.forgot-password', ['bare' => true]);
        Route::post('/forgot-password', [R::class, 'send'])->middleware('throttle:5,1,forgot');
        Route::get('/reset-password/{token}', fn (string $token) => view('portal.reset-password', ['token' => $token]))->name('password.reset');
        Route::post('/reset-password', [R::class, 'update'])->middleware('throttle:5,1,reset');

        Route::get('/invitations/{token}', [V::class, 'show'])->middleware('throttle:20,1');
        Route::post('/invitations/{token}', [V::class, 'accept'])->middleware('throttle:10,1');

        Route::middleware('auth')->group(function () {
            Route::post('/logout', [P::class, 'logout']);
            Route::get('/', [P::class, 'dashboard']);
            Route::get('/investments', [I::class, 'show']);
            Route::post('/investments', [I::class, 'save']);
            Route::post('/investments/reopen', [I::class, 'reopen']);
            Route::get('/projects', [P::class, 'projects']);
            Route::get('/projects/{project}', [P::class, 'project']);
            Route::get('/analytics', [P::class, 'analytics']);
            Route::view('/profile', 'profile');
            Route::post('/profile', [P::class, 'privacy']);
        });
    });

    Route::prefix('{locale}')->whereIn('locale', array_diff(SetLocale::LOCALES, [SetLocale::DEFAULT]))->group($site);
    $site();
});
