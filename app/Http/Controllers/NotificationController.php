<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        // Correction: Utiliser le modèle Notification directement
        $notifications = Notification::where('user_id', Auth::id())
            ->recentes()
            ->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function nonLues()
    {
        // Correction: Utiliser le modèle Notification directement
        $notifications = Notification::where('user_id', Auth::id())
            ->nonLues()
            ->recentes()
            ->get();

        return response()->json([
            'notifications' => $notifications,
            'count' => $notifications->count()
        ]);
    }

    public function marquerCommeLue(Notification $notification)
    {
        // Vérifier que la notification appartient à l'utilisateur
        if ($notification->user_id != Auth::id()) {
            abort(403, 'Accès non autorisé');
        }

        $notification->marquerCommeLue();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Notification marquée comme lue');
    }

    public function marquerToutesCommeLues()
    {
        // Correction: Utiliser le modèle Notification directement
        Notification::where('user_id', Auth::id())
            ->nonLues()
            ->update(['lu' => true]);

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Toutes les notifications ont été marquées comme lues');
    }

    public function supprimer(Notification $notification)
    {
        // Vérifier que la notification appartient à l'utilisateur
        if ($notification->user_id != Auth::id()) {
            abort(403, 'Accès non autorisé');
        }

        $notification->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Notification supprimée');
    }

    public function supprimerToutesLues()
    {
        // Correction: Utiliser le modèle Notification directement
        Notification::where('user_id', Auth::id())
            ->lues()
            ->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Toutes les notifications lues ont été supprimées');
    }
}