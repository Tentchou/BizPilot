<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invitation à rejoindre {{ $company->name }}</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9f9f9; }
        .header { background-color: #007bff; color: white; padding: 10px; text-align: center; }
        .content { padding: 20px; background-color: white; border-radius: 5px; }
        .footer { margin-top: 20px; text-align: center; font-size: 12px; color: #777; }
        .button { display: inline-block; padding: 10px 20px; background-color: #007bff; color: white; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Invitation à rejoindre {{ $company->name }}</h1>
        </div>
        <div class="content">
            <p>Bonjour,</p>
            <p>Vous avez été invité à rejoindre <strong>{{ $company->name }}</strong> en tant que <strong>{{ $role->name }}</strong>.</p>
            <p>Pour accepter l'invitation, cliquez sur le bouton ci-dessous :</p>
            <p><a href="{{ url('/api/invitations/' . $invitation->token . '/accept') }}" class="button">Accepter l'invitation</a></p>
            <p>Ce lien expirera le {{ $invitation->expires_at->format('d/m/Y') }}.</p>
            <p>Cordialement,</p>
            <p>L'équipe {{ $company->name }}</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ $company->name }}. Tous droits réservés.</p>
        </div>
    </div>
</body>
</html>
