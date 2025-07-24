<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Mail\NotificationMail;
use Illuminate\Support\Facades\Mail;

class NotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        try {
            $notifications = Notification::where('user_id', Auth::id())
                ->recentes()
                ->paginate(20);

            return view('notifications.index', compact('notifications'));
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'affichage des notifications: ' . $e->getMessage());
            return back()->with('error', 'Erreur lors du chargement des notifications');
        }
    }

    public function nonLues()
    {
        try {
            $notifications = Notification::where('user_id', Auth::id())
                ->nonLues()
                ->recentes()
                ->get();

            $count = $notifications->count();

            // Log pour debug
            Log::info('Notifications non lues récupérées', [
                'user_id' => Auth::id(),
                'count' => $count,
                'route' => request()->route()->getName(),
                'method' => request()->method()
            ]);

            // Toujours retourner du JSON pour cette route
            return response()->json([
                'success' => true,
                'notifications' => $notifications,
                'count' => $count
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des notifications non lues: ' . $e->getMessage(), [
                'user_id' => Auth::id(),
                'route' => request()->route()->getName(),
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Erreur lors du chargement des notifications',
                'notifications' => [],
                'count' => 0
            ], 500);
        }
    }

    public function marquerCommeLue(Notification $notification)
    {
        try {
            // Vérifier que la notification appartient à l'utilisateur
            if ($notification->user_id != Auth::id()) {
                if (request()->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Accès non autorisé'
                    ], 403);
                }
                return redirect()->route('dashboard')->with('error', 'Accès non autorisé');
            }

            $notification->marquerCommeLue();

            Log::info('Notification marquée comme lue', [
                'notification_id' => $notification->id,
                'user_id' => Auth::id()
            ]);

            if (request()->wantsJson() || request()->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Notification marquée comme lue'
                ]);
            }

            return back()->with('success', 'Notification marquée comme lue');

        } catch (\Exception $e) {
            Log::error('Erreur lors du marquage comme lu: ' . $e->getMessage());

            if (request()->wantsJson() || request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Erreur lors du marquage'
                ], 500);
            }

            return back()->with('error', 'Erreur lors du marquage de la notification');
        }
    }

    public function marquerToutesCommeLues()
    {
        try {
            $updated = Notification::where('user_id', Auth::id())
                ->where('lu', false)
                ->update(['lu' => true]);

            Log::info('Toutes les notifications marquées comme lues', [
                'user_id' => Auth::id(),
                'updated_count' => $updated
            ]);

            if (request()->wantsJson() || request()->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Toutes les notifications ont été marquées comme lues',
                    'updated_count' => $updated
                ]);
            }

            return back()->with('success', 'Toutes les notifications ont été marquées comme lues');

        } catch (\Exception $e) {
            Log::error('Erreur lors du marquage de toutes les notifications: ' . $e->getMessage());

            if (request()->wantsJson() || request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Erreur lors du marquage'
                ], 500);
            }

            return back()->with('error', 'Erreur lors du marquage des notifications');
        }
    }

    public function supprimer(Notification $notification)
    {
        try {
            // Vérifier que la notification appartient à l'utilisateur
            if ($notification->user_id != Auth::id()) {
                if (request()->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Accès non autorisé'
                    ], 403);
                }
                return redirect()->route('dashboard')->with('error', 'Accès non autorisé');
            }

            $notification->delete();

            Log::info('Notification supprimée', [
                'notification_id' => $notification->id,
                'user_id' => Auth::id()
            ]);

            if (request()->wantsJson() || request()->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Notification supprimée'
                ]);
            }

            return back()->with('success', 'Notification supprimée');

        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression: ' . $e->getMessage());

            if (request()->wantsJson() || request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Erreur lors de la suppression'
                ], 500);
            }

            return back()->with('error', 'Erreur lors de la suppression de la notification');
        }
    }

    public function supprimerToutesLues()
    {
        try {
            $deleted = Notification::where('user_id', Auth::id())
                ->where('lu', true)
                ->delete();

            Log::info('Toutes les notifications lues supprimées', [
                'user_id' => Auth::id(),
                'deleted_count' => $deleted
            ]);

            if (request()->wantsJson() || request()->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Toutes les notifications lues ont été supprimées',
                    'deleted_count' => $deleted
                ]);
            }

            return back()->with('success', 'Toutes les notifications lues ont été supprimées');

        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression de toutes les notifications lues: ' . $e->getMessage());

            if (request()->wantsJson() || request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Erreur lors de la suppression'
                ], 500);
            }

            return back()->with('error', 'Erreur lors de la suppression des notifications');
        }
    }
    private function envoyerNotificationEmail($notification)
{
    $user = $notification->user;

    // Assure-toi que l'utilisateur a bien une adresse e-mail
    if ($user && $user->email) {
        Mail::to($user->email)->send(new NotificationMail(
            $user,
            $notification->type,
            $notification->message,
            $notification->url
        ));
    }
}
    
}