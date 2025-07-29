<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TacheController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RechercheController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminRessourcesController;
use App\Http\Controllers\LanguageController;
use Illuminate\Support\Facades\Mail;

Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/show', [LoginController::class, 'show'])->name('show');
Route::get('/ajouterC', [LoginController::class, 'ajouter'])->name('ajouterC');

Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/save', [AuthController::class, 'register'])->name('save');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/bienvenue', function () {
    return view('bienvenue');
})->name('bienvenue')->middleware('auth');

// Routes admin 
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    // Gestion des utilisateurs
    Route::get('/users', [AdminController::class, 'users'])->name('users.index');
    Route::get('/users/{user}', [AdminController::class, 'showUser'])->name('users.show');
    Route::post('/users', [AdminController::class, 'createUser'])->name('users.create');
    Route::patch('/users/{user}/toggle-status', [AdminController::class, 'toggleUserStatus'])->name('users.toggle-status');
    Route::patch('/users/{user}/toggle-role', [AdminController::class, 'toggleUserRole'])->name('users.toggle-role');
    Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.delete');

    // Gestion des tâches (LECTURE SEULE - PLUS DE MODIFICATION DE STATUT)
    Route::get('/taches', [AdminController::class, 'taches'])->name('taches.index');
    Route::get('/taches/{tache}', [AdminController::class, 'showTache'])->name('taches.show');
    Route::get('/taches/{tache}/export', [AdminController::class, 'exportTacheDetail'])->name('taches.export');

    // Gestion des ressources disponibles
    Route::get('/ressources', [AdminRessourcesController::class, 'index'])->name('ressources.index');
    Route::post('/ressources', [AdminRessourcesController::class, 'store'])->name('ressources.store');
    Route::get('/ressources/{ressource}', [AdminRessourcesController::class, 'show'])->name('ressources.show');
    Route::put('/ressources/{ressource}', [AdminRessourcesController::class, 'update'])->name('ressources.update');
    Route::patch('/ressources/{ressource}/toggle-disponibilite', [AdminRessourcesController::class, 'toggleDisponibilite'])->name('ressources.toggle-disponibilite');
    Route::delete('/ressources/{ressource}', [AdminRessourcesController::class, 'destroy'])->name('ressources.destroy');

    // API pour les ressources - ROUTES CORRIGÉES
    Route::get('/api/ressources/by-type', [AdminRessourcesController::class, 'getRessourcesByType'])->name('ressources.by-type');
    Route::get('/api/ressources/stats', [AdminRessourcesController::class, 'getStats'])->name('ressources.stats');
    
    // Rapports
    Route::get('/rapport', [AdminController::class, 'rapport'])->name('rapport');
    Route::get('/taches/{tache}/documents', [AdminController::class, 'getTacheDocuments'])->name('taches.documents');
    Route::get('/taches/{tache}/commentaires', [AdminController::class, 'getTacheCommentaires'])->name('taches.commentaires');
    Route::get('/taches/{tache}/ressources', [AdminController::class, 'getTacheRessources'])->name('taches.ressources');
});

Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', [TacheController::class, 'index'])->name('dashboard');

    Route::get('/index', [LoginController::class, 'index'])->name('index');
    Route::get('/modifierC/{id}', [LoginController::class, 'modifier'])->name('modifierC');
    Route::post('/edit/{id}', [LoginController::class, 'edit'])->name('edit');
    Route::get('/supprimerC/{id}', [LoginController::class, 'delete'])->name('supprimerC');

    Route::get('/taches', [TacheController::class, 'index'])->name('taches.index');
    Route::get('/taches/create', [TacheController::class, 'create'])->name('taches.create');
    Route::post('/taches', [TacheController::class, 'store'])->name('taches.store');
    Route::get('/taches/{tache}', [TacheController::class, 'show'])->name('taches.show');
    Route::get('/taches/{tache}/edit', [TacheController::class, 'edit'])->name('taches.edit');
    Route::put('/taches/{tache}', [TacheController::class, 'update'])->name('taches.update');
    Route::delete('/taches/{tache}', [TacheController::class, 'destroy'])->name('taches.destroy');
    Route::patch('/taches/{tache}/statut', [TacheController::class, 'updateStatut'])->name('taches.updateStatut');

    Route::post('/taches/{tache}/equipe/ajouter', [TacheController::class, 'ajouterEquipe'])->name('taches.equipe.ajouter');
    Route::post('/taches/{tache}/equipe', [TacheController::class, 'ajouterEquipe'])->name('taches.equipe.store');
    Route::delete('/taches/{tache}/equipe/retirer', [TacheController::class, 'retirerEquipe'])->name('taches.equipe.retirer');

    Route::post('/taches/{tache}/ressources', [TacheController::class, 'ajouterRessource'])->name('taches.ressources.store');
    Route::post('/taches/{tache}/ressources/ajouter', [TacheController::class, 'ajouterRessource'])->name('taches.ressources.ajouter');
    Route::put('/taches/{tache}/ressources/{ressource}/gerer', [TacheController::class, 'gererRessource'])->name('taches.ressources.gerer');
    Route::patch('/taches/ressources/{ressource}/valider', [TacheController::class, 'validerRessource'])->name('taches.ressources.valider');
    Route::patch('/taches/ressources/{ressource}/fournir', [TacheController::class, 'fournirRessource'])->name('taches.ressources.fournir');
    Route::delete('/taches/ressources/{ressource}', [TacheController::class, 'supprimerRessource'])->name('taches.ressources.destroy');
    Route::patch('/taches/{tache}/ressources/{ressource}', [TacheController::class, 'gererRessource'])->name('taches.ressources.update');

    Route::get('/taches/{tache}/documents/{document}/view', [TacheController::class, 'viewDocument'])->name('taches.documents.view');

    Route::post('/taches/{tache}/documents/ajouter', [TacheController::class, 'ajouterDocuments'])->name('taches.ajouterDocuments');
    Route::delete('/documents/{document}', [TacheController::class, 'supprimerDocument'])->name('taches.documents.destroy');

    // ROUTE MANQUANTE AJOUTÉE ICI
    Route::get('/documents/{document}/download', [TacheController::class, 'downloadDocument'])->name('documents.download');

    Route::post('/taches/{tache}/commentaires', [TacheController::class, 'ajouterCommentaire'])->name('taches.ajouterCommentaire');
    Route::post('/taches/{tache}/commentaires/ajouter', [TacheController::class, 'ajouterCommentaire'])->name('taches.commentaires.ajouter');
    Route::post('/taches/{tache}/commentaires/store', [TacheController::class, 'ajouterCommentaire'])->name('taches.commentaires.store');
    Route::delete('/commentaires/{commentaire}', [TacheController::class, 'supprimerCommentaire'])->name('taches.commentaires.destroy');
    Route::delete('/commentaires/{commentaire}/supprimer', [TacheController::class, 'supprimerCommentaire'])->name('taches.commentaires.supprimer');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/lue', [NotificationController::class, 'marquerCommeLue'])->name('notifications.marquerCommeLue');
    Route::patch('/notifications/toutes-lues', [NotificationController::class, 'marquerToutesCommeLues'])->name('notifications.marquerToutesCommeLues');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'supprimer'])->name('notifications.supprimer');
    Route::delete('/notifications/toutes-lues', [NotificationController::class, 'supprimerToutesLues'])->name('notifications.supprimerToutesLues');

    Route::get('/api/notifications/non-lues', [NotificationController::class, 'nonLues'])->name('api.notifications.non-lues');
    Route::get('/notifications/non-lues', [NotificationController::class, 'nonLues'])->name('notifications.non-lues');
    Route::get('/recherche', [RechercheController::class, 'index'])->name('recherche.index');
    
    // ROUTES RESSOURCES CORRIGÉES - Utiliser la bonne route admin
    Route::get('/taches/ressources/by-type', [TacheController::class, 'getRessourcesDisponibles'])->name('taches.ressources.by-type');
    
    Route::post('/recherche/suggestions', [RechercheController::class, 'suggestions'])->name('recherche.suggestions');
});
Route::get('/test-ressources', function () {
    return response()->json(['message' => 'ça fonctionne ✅']);
});
Route::get('/language/{locale}', [LanguageController::class, 'changeLanguage'])->name('language.change');