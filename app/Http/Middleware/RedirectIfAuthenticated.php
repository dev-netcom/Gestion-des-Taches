<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  ...$guards
     * @return mixed
     */
    public function handle(Request $request, Closure $next, ...$guards)
    {
        // Vérifier si l'utilisateur est déjà connecté via JWT
        $token = session('jwt_token');
        
        if ($token) {
            try {
                JWTAuth::setToken($token);
                $user = JWTAuth::authenticate();
                
                if ($user) {
                    // Définir l'utilisateur pour Laravel Auth
                    Auth::setUser($user);
                    // Si connecté, rediriger vers le dashboard
                    return redirect()->route('dashboard');
                }
            } catch (JWTException $e) {
                // Token invalide, supprimer la session et continuer
                Log::info('JWT Token invalid in redirect middleware: ' . $e->getMessage());
                session()->forget(['jwt_token', 'user']);
                Auth::logout();
            } catch (\Exception $e) {
                // Erreur inattendue
                Log::error('Unexpected error in redirect middleware: ' . $e->getMessage());
                session()->forget(['jwt_token', 'user']);
                Auth::logout();
            }
        }

        return $next($request);
    }
}