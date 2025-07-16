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
     * Afficher la liste des utilisateurs (page d'accueil après connexion)
     */
    public function index()
    {
        $Users = User::paginate(10);
        return view('index', compact('Users'));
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
        return view('modifierC', compact('login'));
    }

    /**
     * Modifier un utilisateur
     */
    public function edit(Request $request, $id)
    {
        $login = User::findOrFail($id);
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

        return redirect()->route('index')->with('successModif', 'Compte modifié avec succès');
    }

    /**
     * Supprimer un utilisateur
     */
    public function delete($id)
    {
        $login = User::findOrFail($id);
        
        // Empêcher la suppression de son propre compte
        if (Auth::id() == $id) {
            return redirect()->route('index')->with('error', 'Vous ne pouvez pas supprimer votre propre compte');
        }

        $login->delete();
        return redirect()->route('index')->with('successSupp', 'Compte supprimé avec succès');
    }
}