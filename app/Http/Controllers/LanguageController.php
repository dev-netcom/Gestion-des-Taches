<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Redirect;

class LanguageController extends Controller
{
    public function changeLanguage(Request $request, $locale)
    {
        // Vérifier que la langue est supportée
        if (in_array($locale, config('app.available_locales'))) {
            Session::put('locale', $locale);
        }

        return Redirect::back();
    }
}