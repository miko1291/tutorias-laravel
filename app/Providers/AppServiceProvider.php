<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrapFour();

        View::composer(['layouts.app', 'layouts.blank', 'grupo-master.index'], function ($view): void {
            $palettes = [
                'azul' => [
                    'name' => 'Azul ITSVA', 'primary' => '#00325f', 'hover' => '#002548',
                    'soft' => '#edf3f9', 'line' => '#cbdbea', 'focus' => '#79a9d4', 'focusRing' => '#00325f30',
                ],
                'guinda' => [
                    'name' => 'Guinda institucional', 'primary' => '#741d3c', 'hover' => '#55142b',
                    'soft' => '#f8edf1', 'line' => '#e7cbd5', 'focus' => '#c8849b', 'focusRing' => '#741d3c30',
                ],
            ];
            $selected = Cache::rememberForever('portal_theme_name', fn (): string => DB::table('portal_theme_settings')->value('theme') ?? 'azul');
            $brandLogo = DB::table('portal_theme_settings')->value('logo_path');

            $view->with('portalTheme', $palettes[$selected] ?? $palettes['azul']);
            $view->with('portalBrandLogo', asset($brandLogo ? 'storage/'.$brandLogo : 'images/logoitsva.png'));
        });
    }
}
