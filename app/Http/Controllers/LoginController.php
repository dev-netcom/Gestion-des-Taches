<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
     public function __construct()
    {
        $this->middleware('auth')->except(['show', 'ajouter']);
    }
    public function index()
    {
        $user = Auth::user();
        $user->load(['tachesCreees', 'tachesAssignees', 'tachesEnEquipe']);
        
        return view('index', compact('user'));
    }
    public function show()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('show');
    }
    public function ajouter()
    {
        return view('ajouterC');
    }
    public function modifier($id)
    {
        $login = User::findOrFail($id);
        if (Auth::id() !== (int)$id) {
            return redirect()->route('index')->with('error', 'Vous ne pouvez modifier que votre propre profil');
        }
        
        return view('modifierC', compact('login'));
    }
    public function edit(Request $request, $id)
    {
        $login = User::findOrFail($id);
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
        if (!empty($validatedData['password'])) {
            $updateData['password'] = Hash::make($validatedData['password']);
        }

        $login->update($updateData);

        return redirect()->route('index')->with('successModif', 'Profil modifié avec succès');
    }
    public function delete($id)
    {
        return redirect()->route('index')->with('error', 'Vous ne pouvez pas supprimer votre propre compte depuis cette page');
    }
}