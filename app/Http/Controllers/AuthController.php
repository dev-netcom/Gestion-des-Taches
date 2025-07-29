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
            
            $user = Auth::user();
            
            // Vérifier si l'utilisateur est actif
            if (!$user->is_active) {
                Auth::logout();
                return back()->with('error', 'Votre compte a été désactivé. Contactez un administrateur.')
                            ->withInput();
            }

            // Log de la connexion
            Log::info('Utilisateur connecté', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_role' => $user->role,
                'ip' => $request->ip()
            ]);

            // Redirection selon le rôle
            return $this->redirectAfterLogin($user);
        }

        return back()->with('error', 'Identifiants invalides')->withInput();
    }

    /**
     * Rediriger l'utilisateur selon son rôle après connexion
     */
    private function redirectAfterLogin(User $user)
    {
        // Créer une notification de connexion
        $this->creerNotificationConnexion($user);

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')
                           ->with('success', "Bienvenue dans l'interface d'administration, {$user->nom} !");
        }

        return redirect()->route('dashboard')
                       ->with('success', "Bienvenue {$user->nom} !");
    }

    /**
     * Créer une notification de connexion
     */
    private function creerNotificationConnexion(User $user)
    {
        try {
            Notification::create([
                'user_id' => $user->id,
                'type' => 'connexion',
                'message' => "Connexion réussie le " . now()->format('d/m/Y à H:i'),
                'url' => $user->isAdmin() ? route('admin.dashboard') : route('dashboard'),
                'lu' => false,
                'created_at' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur création notification connexion: ' . $e->getMessage());
        }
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
                'role' => 'user', // Par défaut : utilisateur simple
                'is_active' => true
            ]);
            
            Auth::login($user);

            $this->creerNotificationBienvenue($user);

            Log::info('Nouveau compte créé', [
                'user_id' => $user->id,
                'user_email' => $user->email
            ]);

            return redirect()->route('dashboard')
                           ->with('success', 'Compte créé avec succès ! Bienvenue dans l\'application.');

        } catch (\Exception $e) {
            Log::error('Erreur lors de la création du compte: ' . $e->getMessage());
            return back()->with('error', 'Erreur lors de la création du compte')
                        ->withInput();
        }
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        
        if ($user) {
            Log::info('Utilisateur déconnecté', [
                'user_id' => $user->id,
                'user_email' => $user->email
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('show')->with('success', 'Déconnexion réussie !');
    }

    private function creerNotificationBienvenue(User $user)
    {
        try {
            $notification = Notification::create([
                'user_id' => $user->id,
                'type' => 'compte_cree',
                'message' => "Bienvenue {$user->nom} ! Votre compte a été créé avec succès. Vous pouvez maintenant créer et gérer vos tâches.",
                'url' => route('bienvenue'),
                'lu' => false,
                'created_at' => now()
            ]);

            // Envoyer email de bienvenue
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
}