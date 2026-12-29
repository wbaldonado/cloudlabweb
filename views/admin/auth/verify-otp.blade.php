<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verificar código - CloudLab Latam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="login-card p-5">
                    <h2 class="text-center mb-3">Verificación por correo</h2>
                    <p class="text-center text-muted">Enviamos un código de 4 dígitos a {{ $maskedEmail }}.</p>

                    @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                    @endif

                    <form method="POST" action="{{ route('admin.otp.verify') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="code" class="form-label">Código de 4 dígitos</label>
                            <input type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" class="form-control text-center" id="code" name="code" required autofocus autocomplete="one-time-code">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Verificar</button>
                    </form>

                    <form method="POST" action="{{ route('admin.otp.resend') }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary w-100" @disabled(($resendWait ?? 0) > 0)>
                            {{ ($resendWait ?? 0) > 0 ? 'Reenviar código en '.$resendWait.' s' : 'Reenviar código' }}
                        </button>
                    </form>

                    <p class="text-center mt-3 mb-0">
                        <a href="{{ route('admin.login') }}">Volver al login</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
