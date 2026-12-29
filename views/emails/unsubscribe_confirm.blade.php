<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cancelar suscripción</title>
    <link rel="stylesheet" href="{{ \App\Support\Branding::assetUrl('css/unsubscribe.css') }}">
</head>
<body class="unsub-page">
    <div class="unsub-card">
        <h1>Cancelar suscripción</h1>
        <p>Vas a dejar de recibir correos de campañas en <strong>{{ $email }}</strong>.</p>
        <form method="POST" action="{{ $action }}">
            @csrf
            <button type="submit">Confirmar baja</button>
        </form>
        <p><a href="{{ url('/') }}">Volver al sitio</a></p>
    </div>
</body>
</html>
