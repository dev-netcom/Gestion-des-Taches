<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        // Vérifier si une langue est définie dans la session
        if (Session::has('locale')) {
            $locale = Session::get('locale');
        } else {
            // Langue par défaut
            $locale = config('app.locale');
        }

        // Vérifier que la langue est supportée
        if (in_array($locale, config('app.available_locales'))) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}