<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Connexion simple avec session Laravel
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            return redirect()->route('dashboard')->with('success', 'Connexion réussie !');
        }

        return back()->with('error', 'Identifiants invalides')->withInput();
    }

    /**
     * Inscription simple
     */
    public function register(Request $request)
    {
        $validatedData = $request->validate([
            'nom' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        try {
            $user = User::create([
                'nom' => $validatedData['nom'],
                'email' => $validatedData['email'],
                'password' => Hash::make($validatedData['password']),
            ]);

            // Connecter automatiquement l'utilisateur après inscription
            Auth::login($user);

            return redirect()->route('dashboard')->with('success', 'Compte créé avec succès !');
            
        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de la création du compte');
        }
    }

    /**
     * Déconnexion
     */
    public function logout(Request $request)
    {
        Auth::logout();
        
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect()->route('show')->with('success', 'Déconnexion réussie !');
    }
}