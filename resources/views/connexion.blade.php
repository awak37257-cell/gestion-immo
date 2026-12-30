<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — ImmoSuite</title>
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
                <span class="auth-kicker">Espace sécurisé</span>
                <h1>Heureux de vous revoir</h1>
                <p>Connectez-vous à votre espace de gestion.</p>

                @if(session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-error">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="/connexion">
                    @csrf
                    <div class="field">
                        <label for="email">Adresse email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="vous@agence.com">
                    </div>
                    <div class="field">
                        <label class="auth-row" for="password">
                            <span>Mot de passe</span>
                            <a href="{{ route('password.request') }}">Mot de passe oublié ?</a>
                        </label>
                        <div style="position:relative;display:flex;align-items:center;">
                            <input id="password" type="password" name="password" required placeholder="Votre mot de passe" style="width:100%;padding-right:76px;">
                            <button type="button" data-toggle-password="password" style="position:absolute;right:10px;background:none;border:0;color:var(--brand);font-size:12px;font-weight:600;cursor:pointer;">Afficher</button>
                        </div>
                    </div>
                    <label class="remember">
                        <input type="checkbox" name="remember">
                        <span>Se souvenir de moi</span>
                    </label>
                    <button class="btn btn-primary btn-block" type="submit">
                        Se connecter
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </button>
                </form>

                <p class="auth-footer">Pas encore d'accès ? <a href="/#demande">Demander un compte</a></p>
                <a class="btn btn-light btn-block auth-home-link" href="/">
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                    Retour à l’accueil
                </a>
            </div>
        </section>

        <aside class="auth-side">
            <span class="brand">
                <span class="brand-mark">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
                </span>
                <span>ImmoSuite</span>
            </span>

            <div class="auth-quote">
                <span class="quote-mark">
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 11H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v6a4 4 0 0 1-4 4"/><path d="M20 11h-4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v6a4 4 0 0 1-4 4"/></svg>
                </span>
                <blockquote>Une vision claire de notre portefeuille, accessible où que nous soyons.</blockquote>
                <b>Abdoulaye Koné</b>
                <small>Fondateur, AK Immobilier</small>
            </div>

            <div class="auth-side-stats">
                <div><strong>18 000+</strong><span>biens suivis</span></div>
                <div><strong>96%</strong><span>des loyers tracés</span></div>
                <div><strong>24/7</strong><span>accès sécurisé</span></div>
            </div>
        </aside>
    </div>
</body>
</html>
