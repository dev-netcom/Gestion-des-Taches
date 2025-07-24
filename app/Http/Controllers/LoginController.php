<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * Appliquer le middleware auth à toutes les méthodes sauf show
     */
     public function __construct()
    {
        $this->middleware('auth')->except(['show', 'ajouter']);
    }

    /**
     * Afficher le profil de l'utilisateur connecté
     */
    public function index()
    {
        // Récupérer l'utilisateur connecté avec ses tâches
        $user = Auth::user();
        $user->load(['tachesCreees', 'tachesAssignees', 'tachesEnEquipe']); // Charger les différentes relations de tâches
        
        return view('index', compact('user'));
    }

    /**
     * Afficher le formulaire de connexion
     */
    public function show()
    {
        // Rediriger vers dashboard si déjà connecté
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('show');
    }

    /**
     * Afficher le formulaire d'inscription
     */
    public function ajouter()
    {
        return view('ajouterC');
    }

    /**
     * Afficher le formulaire de modification
     */
    public function modifier($id)
    {
        $login = User::findOrFail($id);
        
        // Vérifier que l'utilisateur peut modifier ce profil
        if (Auth::id() !== (int)$id) {
            return redirect()->route('index')->with('error', 'Vous ne pouvez modifier que votre propre profil');
        }
        
        return view('modifierC', compact('login'));
    }

    /**
     * Modifier un utilisateur
     */
    public function edit(Request $request, $id)
    {
        $login = User::findOrFail($id);
        
        // Vérifier que l'utilisateur peut modifier ce profil
        if (Auth::id() !== (int)$id) {
            return redirect()->route('index')->with('error', 'Vous ne pouvez modifier que votre propre profil');
        }
        
        $validatedData = $request->validate([
            'nom' => 'required',
            'email' => 'required|email|unique:users,email,' . $id,
            'password' => 'nullable|min:6',
        ]);

        $updateData = [
            'nom' => $validatedData['nom'],
            'email' => $validatedData['email'],
        ];

        // Mettre à jour le mot de passe seulement s'il est fourni
        if (!empty($validatedData['password'])) {
            $updateData['password'] = Hash::make($validatedData['password']);
        }

        $login->update($updateData);

        return redirect()->route('index')->with('successModif', 'Profil modifié avec succès');
    }

    /**
     * Supprimer un utilisateur (désactivé pour le profil personnel)
     */
    public function delete($id)
    {
        // Désactiver la suppression du profil personnel
        return redirect()->route('index')->with('error', 'Vous ne pouvez pas supprimer votre propre compte depuis cette page');
    }
}