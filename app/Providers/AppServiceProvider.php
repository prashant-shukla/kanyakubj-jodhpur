<?php

namespace App\Providers;

use App\Http\Middleware\MemberLogin;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Colours for Filament forms on the public site (/register). The panel sets its own.
        FilamentColor::register(['primary' => Color::hex(config('samaj.colors.primary'))]);

        // Forms on the account pages check the login again on every request, not only when the page opens.
        Livewire::addPersistentMiddleware([MemberLogin::class]);

        // Behind Cloudflare, so the form limits count each visitor and not everyone together.
        TrustProxies::at(config('samaj.trusted_proxies'));
        TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR);
    }
}
