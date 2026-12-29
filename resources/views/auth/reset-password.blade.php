<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nouveau mot de passe — ImmoSuite</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
    <div class="auth-shell">
        <section class="auth-main">
            <a class="brand" href="/">
                <span class="brand-mark">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
                </span>
                <span>ImmoSuite</span>
            </a>

            <div class="auth-card">
                <span class="auth-kicker">Sécurité</span>
                <h1>Choisir un nouveau mot de passe</h1>
                <p>Saisissez votre nouveau mot de passe ci-dessous.</p>

                @if($errors->any())
                    <div class="alert alert-error">
                        @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="field">
                        <label for="email">Adresse email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required>
                    </div>
                    <div class="field">
                        <label for="password">Nouveau mot de passe</label>
                        <input id="password" type="password" name="password" required>
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Confirmer le mot de passe</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required>
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Réinitialiser le mot de passe</button>
                </form>
            </div>
        </section>
    </div>
</body>
</html>
