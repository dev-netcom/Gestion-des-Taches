<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TacheController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RechercheController;
use Illuminate\Support\Facades\Mail;

Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/show', [LoginController::class, 'show'])->name('show');
Route::get('/ajouterC', [LoginController::class, 'ajouter'])->name('ajouterC');

// Routes d'authentification
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/save', [AuthController::class, 'register'])->name('save');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/bienvenue', function () {
    return view('bienvenue');
})->name('bienvenue')->middleware('auth');
// Routes protégées par authentification
Route::middleware(['auth'])->group(function () {
    // Dashboard principal
    Route::get('/dashboard', [TacheController::class, 'index'])->name('dashboard');

    // Gestion des utilisateurs
    Route::get('/index', [LoginController::class, 'index'])->name('index');
    Route::get('/modifierC/{id}', [LoginController::class, 'modifier'])->name('modifierC');
    Route::post('/edit/{id}', [LoginController::class, 'edit'])->name('edit');
    Route::get('/supprimerC/{id}', [LoginController::class, 'delete'])->name('supprimerC');

    // Routes des tâches
    Route::get('/taches', [TacheController::class, 'index'])->name('taches.index');
    Route::get('/taches/create', [TacheController::class, 'create'])->name('taches.create');
    Route::post('/taches', [TacheController::class, 'store'])->name('taches.store');
    Route::get('/taches/{tache}', [TacheController::class, 'show'])->name('taches.show');
    Route::get('/taches/{tache}/edit', [TacheController::class, 'edit'])->name('taches.edit');
    Route::put('/taches/{tache}', [TacheController::class, 'update'])->name('taches.update');
    Route::delete('/taches/{tache}', [TacheController::class, 'destroy'])->name('taches.destroy');
    Route::patch('/taches/{tache}/statut', [TacheController::class, 'updateStatut'])->name('taches.updateStatut');

    // Routes pour la gestion des équipes
    Route::post('/taches/{tache}/equipe/ajouter', [TacheController::class, 'ajouterEquipe'])->name('taches.equipe.ajouter');
    Route::post('/taches/{tache}/equipe', [TacheController::class, 'ajouterEquipe'])->name('taches.equipe.store');
    Route::delete('/taches/{tache}/equipe/retirer', [TacheController::class, 'retirerEquipe'])->name('taches.equipe.retirer');

    // Routes pour la gestion des ressources
    Route::post('/taches/{tache}/ressources', [TacheController::class, 'ajouterRessource'])->name('taches.ressources.store');
    Route::post('/taches/{tache}/ressources/ajouter', [TacheController::class, 'ajouterRessource'])->name('taches.ressources.ajouter');
    Route::put('/taches/{tache}/ressources/{ressource}/gerer', [TacheController::class, 'gererRessource'])->name('taches.ressources.gerer');
    Route::patch('/taches/ressources/{ressource}/valider', [TacheController::class, 'validerRessource'])->name('taches.ressources.valider');
    Route::patch('/taches/ressources/{ressource}/fournir', [TacheController::class, 'fournirRessource'])->name('taches.ressources.fournir');
    Route::delete('/taches/ressources/{ressource}', [TacheController::class, 'supprimerRessource'])->name('taches.ressources.destroy');
    Route::patch('/taches/{tache}/ressources/{ressource}', [TacheController::class, 'gererRessource'])->name('taches.ressources.update');
    // Dans web.php
    Route::get('/taches/{tache}/documents/{document}/view', [TacheController::class, 'viewDocument'])->name('taches.documents.view');

    // Routes pour la gestion des documents
    Route::post('/taches/{tache}/documents/ajouter', [TacheController::class, 'ajouterDocuments'])->name('taches.ajouterDocuments');
    Route::delete('/documents/{document}', [TacheController::class, 'supprimerDocument'])->name('taches.documents.destroy');

    // Routes pour la gestion des commentaires
    Route::post('/taches/{tache}/commentaires', [TacheController::class, 'ajouterCommentaire'])->name('taches.ajouterCommentaire');
    Route::post('/taches/{tache}/commentaires/ajouter', [TacheController::class, 'ajouterCommentaire'])->name('taches.commentaires.ajouter');
    Route::post('/taches/{tache}/commentaires/store', [TacheController::class, 'ajouterCommentaire'])->name('taches.commentaires.store');
    Route::delete('/commentaires/{commentaire}', [TacheController::class, 'supprimerCommentaire'])->name('taches.commentaires.destroy');
    Route::delete('/commentaires/{commentaire}/supprimer', [TacheController::class, 'supprimerCommentaire'])->name('taches.commentaires.supprimer');

    // Routes des notifications - CORRIGÉES
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/lue', [NotificationController::class, 'marquerCommeLue'])->name('notifications.marquerCommeLue');
    Route::patch('/notifications/toutes-lues', [NotificationController::class, 'marquerToutesCommeLues'])->name('notifications.marquerToutesCommeLues');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'supprimer'])->name('notifications.supprimer');
    Route::delete('/notifications/toutes-lues', [NotificationController::class, 'supprimerToutesLues'])->name('notifications.supprimerToutesLues');

    // Routes API pour les notifications - AJOUTÉES ET CORRIGÉES
    Route::get('/api/notifications/non-lues', [NotificationController::class, 'nonLues'])->name('api.notifications.non-lues');
    Route::get('/notifications/non-lues', [NotificationController::class, 'nonLues'])->name('notifications.non-lues');
    Route::get('/recherche', [RechercheController::class, 'index'])->name('recherche.index');

    // Route pour les suggestions AJAX
    Route::post('/recherche/suggestions', [RechercheController::class, 'suggestions'])->name('recherche.suggestions');
});

Route::get('/test-mail', function () {
    Mail::raw('Ceci est un test d\'envoi réel via Gmail', function ($message) {
        $message->to('cheikhseyid6@email.com') // ← remplace par ton adresse perso
                ->subject('Test Laravel - Gmail réel');
    });

    return 'E-mail envoyé avec succès !';
});