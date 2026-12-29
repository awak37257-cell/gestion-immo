<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mot de passe oublié — ImmoSuite</title>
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
                <span class="auth-kicker">Récupération de compte</span>
                <h1>Mot de passe oublié</h1>
                <p>Indiquez votre adresse e-mail pour recevoir un lien de réinitialisation.</p>

                @if(session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-error">
                        @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="field">
                        <label for="email">Adresse email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="vous@agence.com">
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Envoyer le lien de réinitialisation</button>
                </form>

                <p class="auth-footer"><a href="{{ route('login') }}">Retour à la connexion</a></p>
            </div>
        </section>
    </div>
</body>
</html>
