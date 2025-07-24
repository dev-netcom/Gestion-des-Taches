<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? 'Nouvelle notification' }}</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .email-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .email-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        .email-header h1 {
            margin: 0;
            font-size: 24px;
        }
        .email-header .icon {
            font-size: 48px;
            margin-bottom: 10px;
            display: block;
        }
        .email-body {
            padding: 30px 20px;
        }
        .notification-card {
            background-color: #f8f9fa;
            border-left: 4px solid {{ $typeColor }};
            padding: 20px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .notification-type {
            color: {{ $typeColor }};
            font-weight: bold;
            font-size: 14px;
            text-transform: uppercase;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }
        .notification-type .icon {
            margin-right: 8px;
            font-size: 16px;
        }
        .notification-message {
            font-size: 16px;
            margin-bottom: 15px;
            color: #333;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 500;
            text-align: center;
            margin-top: 20px;
            transition: transform 0.2s;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .email-footer {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #6c757d;
            border-top: 1px solid #dee2e6;
        }
        .divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, #ddd, transparent);
            margin: 20px 0;
        }
        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            .email-header, .email-body {
                padding: 20px 15px;
            }
            .btn {
                display: block;
                margin: 20px 0;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            <span class="icon">{{ $typeIcon }}</span>
            <h1>Nouvelle notification</h1>
        </div>
        
        <div class="email-body">
            <p>Bonjour <strong>{{ $userName }}</strong>,</p>
            
            <p>Vous avez reçu une nouvelle notification concernant vos tâches :</p>
            
            <div class="notification-card">
                <div class="notification-type">
                    <span class="icon">{{ $typeIcon }}</span>
                    {{ ucfirst(str_replace('_', ' ', $notificationType)) }}
                </div>
                
                <div class="notification-message">
                    {{ $notificationMessage }}
                </div>
                
                @if($notificationUrl)
                    <a href="{{ $notificationUrl }}" class="btn">
                        Voir les détails
                    </a>
                @endif
            </div>
            
            <div class="divider"></div>
            
            <p>Vous pouvez consulter toutes vos notifications en vous connectant à votre espace personnel.</p>
            
            <p>
                Cordialement,<br>
                <strong>L'équipe de gestion des tâches</strong>
            </p>
        </div>
        
        <div class="email-footer">
            <p>
                Cet email a été envoyé automatiquement. Merci de ne pas y répondre.<br>
                Si vous ne souhaitez plus recevoir ces notifications, contactez votre administrateur.
            </p>
            <p>© {{ date('Y') }} Système de gestion des tâches(dydh). Tous droits réservés.</p>
        </div>
    </div>
</body>
</html>