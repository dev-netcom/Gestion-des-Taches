<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class SimpleJWT
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // Vérifier si le token existe en session
        if (!session('jwt_token')) {
            return redirect()->route('show')->with('error', 'Veuillez vous connecter');
        }

        try {
            // Définir le token pour JWT
            JWTAuth::setToken(session('jwt_token'));
            
            // Authentifier l'utilisateur
            $user = JWTAuth::authenticate();
            
            if (!$user) {
                throw new JWTException('Utilisateur non trouvé');
            }
            
            return $next($request);
            
        } catch (JWTException $e) {
            // Token invalide, nettoyer la session
            session()->flush();
            return redirect()->route('show')->with('error', 'Session expirée, veuillez vous reconnecter');
        }
    }
}