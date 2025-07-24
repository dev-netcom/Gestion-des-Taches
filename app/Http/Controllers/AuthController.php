<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Mail\NotificationMail;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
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
            Auth::login($user);

            $this->creerNotificationBienvenue($user);

            return redirect()->route('dashboard')->with('success', 'Compte créé avec succès ! Bienvenue dans l\'application.');

        } catch (\Exception $e) {
            Log::error('Erreur lors de la création du compte: ' . $e->getMessage());
            return back()->with('error', 'Erreur lors de la création du compte');
        }
    }
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('show')->with('success', 'Déconnexion réussie !');
    }
    private function creerNotificationBienvenue(User $user)
    {
        try {
           $notification= Notification::create([
                'user_id' => $user->id,
                'type' => 'compte_cree',
                'message' => "Bienvenue {$user->nom} ! Votre compte a été créé avec succès. Vous pouvez maintenant créer et gérer vos tâches.",
                'url' => route('bienvenue'),
                'lu' => false,
                'created_at' => now()
            ]);
            $this->envoyerNotificationEmail($notification);

            Mail::to($user->email)->send(new NotificationMail(
                $user,
                'compte_cree',
                "Bienvenue dans l'application ! Votre compte a été créé avec succès.",
                route('dashboard')
            ));

            Log::info('Notification de bienvenue créée et email envoyé', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_nom' => $user->nom
            ]);

        } catch (\Exception $e) {

            Log::error('Erreur lors de la création de la notification de bienvenue: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'error' => $e->getMessage()
            ]);
        }
    }
    private function envoyerNotificationEmail($notification)
    {
        $user = $notification->user;
        if ($user && $user->email) {
            \Mail::to($user->email)->send(new \App\Mail\NotificationMail(
                $user,
                $notification->type,
                $notification->message,
                $notification->url
            ));
        }
    }

}