<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Démonstration vidéo — ImmoSuite</title>
    <meta name="description" content="Découvrez ImmoSuite en vidéo : tableau de bord, biens immobiliers, contrats de bail et paiements présentés en 40 secondes.">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing-page demo-page">
    <div class="hero-shell demo-shell">
        <header class="site-header">
            <nav class="site-nav" aria-label="Navigation principale">
                <a class="brand site-brand" href="/">
                    <span class="brand-mark">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
                    </span>
                    <span>ImmoSuite</span>
                </a>
                <div class="site-links">
                    <a href="/#produit">Produit</a>
                    <a href="/#fonctionnalites">Fonctionnalités</a>
                    <a href="/#demande">Comment accéder</a>
                </div>
                <div class="site-actions">
                    <a class="site-login" href="/connexion">Se connecter</a>
                    <a class="site-cta" href="/#demande">Demander un accès</a>
                </div>
            </nav>
        </header>

        <section class="demo-hero">
            <div class="demo-head">
                <span class="hero-badge"><i></i> Démonstration vidéo · 40 secondes</span>
                <h1>ImmoSuite en action, <span class="grad">comme si vous y étiez.</span></h1>
                <p class="hero-lead">Suivez le parcours complet dans un véritable espace de travail : tableau de bord, portefeuille de biens, contrats de bail et encaissement des loyers.</p>
            </div>

            <div class="demo-player demo-player-page">
                <div class="mock-bar">
                    <div class="mock-dots"><i></i><i></i><i></i></div>
                    <div class="mock-url">app.immosuite.io/demo</div>
                    <span class="demo-live"><i></i> Lecture vidéo</span>
                </div>
                <video
                    id="demo-video"
                    data-demo-video
                    controls
                    playsinline
                    preload="metadata"
                    poster="/videos/immosuite-demo-poster.jpg"
                    aria-label="Démonstration vidéo d'ImmoSuite"
                >
                    <source src="/demo/video" type="video/mp4">
                    Votre navigateur ne prend pas en charge la lecture vidéo.
                </video>
            </div>

            <div class="demo-chapters" role="group" aria-label="Chapitres de la démonstration">
                <button type="button" class="chapter active" data-video-seek="0">
                    <span>01</span>
                    <div>
                        <strong>Tableau de bord</strong>
                        <small>0:00</small>
                    </div>
                </button>
                <button type="button" class="chapter" data-video-seek="7.1">
                    <span>02</span>
                    <div>
                        <strong>Biens immobiliers</strong>
                        <small>0:07</small>
                    </div>
                </button>
                <button type="button" class="chapter" data-video-seek="16.6">
                    <span>03</span>
                    <div>
                        <strong>Contrats de bail</strong>
                        <small>0:16</small>
                    </div>
                </button>
                <button type="button" class="chapter" data-video-seek="24.9">
                    <span>04</span>
                    <div>
                        <strong>Paiements</strong>
                        <small>0:25</small>
                    </div>
                </button>
                <button type="button" class="chapter" data-video-seek="35">
                    <span>05</span>
                    <div>
                        <strong>Conclusion</strong>
                        <small>0:35</small>
                    </div>
                </button>
            </div>
        </section>
    </div>

    <main>
        <section class="section demo-points">
            <div class="container">
                <div class="section-head">
                    <div>
                        <span class="kicker">Ce que montre la vidéo</span>
                        <h2>Du portefeuille au loyer,<br>tout est lié.</h2>
                    </div>
                    <p>Chaque écran de la démonstration correspond à une étape réelle de votre quotidien : suivre l'activité, retrouver un bien, encadrer un bail et encaisser les loyers.</p>
                </div>

                <div class="bento">
                    <article class="bento-card">
                        <span class="bento-icon">
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                        </span>
                        <h3>Une vue consolidée</h3>
                        <p>Biens, propriétaires, locataires, contrats et paiements réunis sur un seul tableau de bord, mis à jour en temps réel.</p>
                    </article>
                    <article class="bento-card">
                        <span class="bento-icon">
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                        </span>
                        <h3>Recherche instantanée</h3>
                        <p>Filtrez vos biens, locataires ou paiements en quelques lettres : la liste se met à jour immédiatement, sans rechargement.</p>
                    </article>
                    <article class="bento-card">
                        <span class="bento-icon">
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/><path d="M7 15h4"/></svg>
                        </span>
                        <h3>Paiements sous contrôle</h3>
                        <p>Wave, Orange Money, MTN Money ou espèces : chaque loyer encaissé est daté, tracé et rattaché au bon bail.</p>
                    </article>
                </div>

                <div class="demo-cta">
                    <div>
                        <strong>Prêt à voir votre propre espace ?</strong>
                        <p>Envoyez votre demande d'accès, notre équipe configure votre compte et vous accompagne au démarrage.</p>
                    </div>
                    <div class="page-actions">
                        <a class="btn btn-light btn-lg" href="/connexion">Se connecter</a>
                        <a class="btn btn-primary btn-lg" href="/#demande">Demander un accès</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <p>© 2026 ImmoSuite — La gestion immobilière, simplement.</p>
            <div class="footer-links">
                <a href="/">Accueil</a>
                <a href="/#fonctionnalites">Fonctionnalités</a>
                <a href="/connexion">Se connecter</a>
            </div>
        </div>
    </footer>
</body>
</html>
