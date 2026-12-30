<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ImmoSuite — Le logiciel de gestion immobilière pour agences et propriétaires</title>
    <meta name="description" content="ImmoSuite réunit biens, locataires, contrats et loyers dans une plateforme claire et sécurisée pour les agences immobilières et les propriétaires.">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing-page">
    <div class="hero-shell">
        <header class="site-header">
            <nav class="site-nav" aria-label="Navigation principale">
                <a class="brand site-brand" href="/">
                    <span class="brand-mark">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
                    </span>
                    <span>ImmoSuite</span>
                </a>
                <div class="site-links">
                    <a href="#produit">Produit</a>
                    <a href="#fonctionnalites">Fonctionnalités</a>
                    <a href="#tarifs">Tarifs</a>
                    <a href="/demo">Démo vidéo</a>
                    <a href="#demande">Comment accéder</a>
                </div>
                <div class="site-actions">
                    <a class="site-login" href="/connexion">Se connecter</a>
                    <a class="site-cta" href="#demande">Demander un accès</a>
                </div>
            </nav>
        </header>

        <section class="hero">
            <div class="hero-copy">
                <span class="hero-badge"><i></i> Plateforme SaaS de gestion immobilière</span>
                <h1>Pilotez votre patrimoine immobilier, <span class="grad">sans angle mort.</span></h1>
                <p class="hero-lead">Biens, locataires, contrats et loyers réunis dans un espace clair et sécurisé. ImmoSuite donne aux agences et aux propriétaires une vision nette de leur activité, en temps réel.</p>
                <div class="hero-actions">
                    <a class="btn btn-primary btn-lg" href="/demo">
                        Voir la démonstration
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </a>
                    <a class="btn btn-light btn-lg" href="#demande">Demander un accès</a>
                </div>
                <div class="hero-points">
                    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 10-11"/></svg> Sans installation</span>
                    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 10-11"/></svg> Accès sécurisé</span>
                    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 10-11"/></svg> Agences &amp; propriétaires</span>
                </div>
            </div>

            <div class="hero-stage">
                <div class="demo-player hero-player">
                    <div class="mock-bar">
                        <div class="mock-dots"><i></i><i></i><i></i></div>
                        <div class="mock-url">app.immosuite.io/demo</div>
                        <span class="demo-live"><i></i> Démo vidéo · 40 s</span>
                    </div>
                    <a class="hero-player-link" href="/demo" aria-label="Voir la démonstration vidéo d'ImmoSuite">
                        <video
                            data-demo-video
                            poster="/videos/immosuite-demo-poster.jpg"
                            autoplay
                            muted
                            loop
                            playsinline
                            preload="metadata"
                            aria-label="Démonstration vidéo d'ImmoSuite : tableau de bord, biens, contrats et paiements"
                        >
                            <source src="/demo/video" type="video/mp4">
                        </video>
                        <span class="hero-player-cta">
                            <svg class="ico" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.2v13.6a.6.6 0 0 0 .92.5l10.6-6.8a.6.6 0 0 0 0-1L8.92 4.7a.6.6 0 0 0-.92.5Z"/></svg>
                            Voir la démo complète
                        </span>
                    </a>
                </div>
            </div>
        </section>

        <div class="hero-metrics">
            <div class="hero-metrics-inner">
                <div><strong>1 200+</strong><span>comptes professionnels</span></div>
                <div><strong>18 000+</strong><span>biens enregistrés</span></div>
                <div><strong>96%</strong><span>des loyers suivis</span></div>
                <div><strong>24/7</strong><span>accès à vos données</span></div>
            </div>
        </div>
    </div>

    <main>
        <section class="section" id="produit">
            <div class="container">
                <div class="section-head">
                    <div>
                        <span class="kicker">Une vue d'ensemble</span>
                        <h2>Tout ce que vous gérez,<br>dans un seul outil.</h2>
                    </div>
                    <p>Une plateforme pensée pour le quotidien des agences et des propriétaires : moins de fichiers éparpillés, plus de clarté pour décider.</p>
                </div>

                <div class="bento" id="fonctionnalites">
                    <article class="bento-card featured">
                        <div class="bento-icon">
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 17 6-6 4 4 8-8"/><path d="M14 7h7v7"/></svg>
                        </div>
                        <h3>Pilotage en temps réel</h3>
                        <p>Tableau de bord consolidé : biens, locataires, contrats et paiements. Les indicateurs clés sont toujours à portée de main.</p>
                    </article>
                    <article class="bento-card">
                        <div class="bento-icon">
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M8 15h2M14 15h2M10 21v-3h4v3"/></svg>
                        </div>
                        <h3>Portefeuille immobilier</h3>
                        <p>Centralisez les biens, les propriétaires et les informations essentielles de chaque propriété.</p>
                    </article>
                    <article class="bento-card">
                        <div class="bento-icon">
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                        <h3>Locataires &amp; contrats</h3>
                        <p>Suivez les baux actifs, les échéances et les personnes liées à chaque bien en un coup d'œil.</p>
                    </article>
                    <article class="bento-card">
                        <div class="bento-icon">
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/><path d="M7 15h4"/></svg>
                        </div>
                        <h3>Encaissements</h3>
                        <p>Visualisez les loyers encaissés, les montants attendus et les situations à relancer sans tableau complexe.</p>
                    </article>
                    <article class="bento-card">
                        <div class="bento-icon">
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/></svg>
                        </div>
                        <h3>Accès maîtrisé</h3>
                        <p>Chaque compte est provisionné par notre équipe, avec des données isolées par agence ou propriétaire.</p>
                    </article>
                    <article class="bento-card">
                        <div class="bento-icon">
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/></svg>
                        </div>
                        <h3>Espace sur mesure</h3>
                        <p>Agence ou propriétaire : chacun profite d'une interface adaptée à son périmètre et à ses responsabilités.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="section workflow">
            <div class="container workflow-grid">
                <div class="workflow-copy">
                    <span class="kicker">Mise en route</span>
                    <h2>De la demande d'accès au suivi des loyers, en trois étapes.</h2>
                    <p>Pas de formulaire interminable ni d'installation technique : notre équipe vous accompagne jusqu'à votre première connexion.</p>
                    <ol class="steps">
                        <li>
                            <span>01</span>
                            <div>
                                <strong>Envoyez votre demande</strong>
                                <p>Partagez quelques informations sur votre structure et votre activité.</p>
                            </div>
                        </li>
                        <li>
                            <span>02</span>
                            <div>
                                <strong>Nous configurons votre espace</strong>
                                <p>Les accès sont créés et adaptés à votre profil : agence ou propriétaire.</p>
                            </div>
                        </li>
                        <li>
                            <span>03</span>
                            <div>
                                <strong>Connectez-vous et pilotez</strong>
                                <p>Biens, contrats, locataires et paiements vous attendent au même endroit.</p>
                            </div>
                        </li>
                    </ol>
                </div>

                <div class="workflow-card" aria-hidden="true">
                    <div class="feed-head">
                        <strong>Activité du jour</strong>
                        <span>Temps réel</span>
                    </div>
                    <div class="feed-row ok">
                        <span class="float-ico">
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 10-11"/></svg>
                        </span>
                        <div><strong>Loyer encaissé</strong><small>Awa Konaté · Résidence Les Palmiers</small></div>
                        <time>450 000</time>
                    </div>
                    <div class="feed-row">
                        <span class="float-ico">
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/></svg>
                        </span>
                        <div><strong>Nouveau bail signé</strong><small>Villa Mermoz · Moussa Sarr</small></div>
                        <time>2 h</time>
                    </div>
                    <div class="feed-row warn">
                        <span class="float-ico">
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        </span>
                        <div><strong>Échéance proche</strong><small>Appartement Almadies · dans 5 jours</small></div>
                        <time>À suivre</time>
                    </div>
                </div>
            </div>
        </section>

        <section class="section pricing" id="tarifs">
            <div class="container">
                <div class="section-head pricing-head">
                    <div>
                        <span class="kicker">Nos formules</span>
                        <h2>Une formule adaptée<br>à la taille de votre activité.</h2>
                    </div>
                    <p>Commencez simplement, puis évoluez quand votre portefeuille ou votre équipe grandit.</p>
                </div>

                <div class="pricing-grid">
                    @foreach($formules as $cle => $info)
                        @if($cle === 'essai')
                            @continue
                        @endif
                        <article class="pricing-card {{ $cle === 'pro' ? 'featured-plan' : '' }}">
                            @if($cle === 'pro')
                                <span class="popular-badge">Recommandée</span>
                            @endif
                            <span class="plan-name">{{ $info['nom'] }}</span>
                            <div class="plan-price">
                                <strong>{{ number_format($info['prix'], 0, ',', ' ') }}</strong>
                                <span>FCFA<br><small>/ mois</small></span>
                            </div>
                            <p>{{ $info['description'] }}</p>
                            <ul>
                                <li><span>✓</span> {{ $info['max_biens'] ? $info['max_biens'].' biens maximum' : 'Biens illimités' }}</li>
                                <li><span>✓</span> {{ $info['max_utilisateurs'] ? $info['max_utilisateurs'].' utilisateurs' : 'Utilisateurs illimités' }}</li>
                                <li><span>✓</span> Paiement Wave, Orange Money ou MTN</li>
                            </ul>
                            <a href="#demande" class="btn {{ $cle === 'pro' ? 'btn-primary' : 'btn-light' }} btn-block" data-plan="{{ $cle }}">Choisir {{ $info['nom'] }}</a>
                        </article>
                    @endforeach
                    <article class="pricing-card trial-plan">
                        <span class="plan-name">{{ $formules['essai']['nom'] }}</span>
                        <div class="plan-price">
                            <strong>30</strong>
                            <span>jours<br><small>d'essai gratuit</small></span>
                        </div>
                        <p>{{ $formules['essai']['description'] }}</p>
                        <ul>
                            <li><span>✓</span> Jusqu'à 5 biens</li>
                            <li><span>✓</span> Jusqu'à 2 utilisateurs</li>
                            <li><span>✓</span> Toutes les fonctions essentielles</li>
                        </ul>
                        <a href="#demande" class="btn btn-light btn-block" data-plan="essai">Commencer l'essai</a>
                    </article>
                </div>
            </div>
        </section>

        <section class="section access" id="demande">
            <div class="container">
                <div class="access-panel">
                    <div class="access-copy">
                        <span class="kicker">Accès ImmoSuite</span>
                        <h2>Votre espace est créé sur mesure.</h2>
                        <p>ImmoSuite est activé après étude de votre demande. Nous vous attribuons les bons accès selon votre profil, avec des identifiants personnels.</p>
                        <ol class="access-steps">
                            <li><b>1</b><div><strong>Envoyez votre demande</strong><small>Quelques informations suffisent.</small></div></li>
                            <li><b>2</b><div><strong>Notre équipe configure votre accès</strong><small>Agence immobilière ou propriétaire.</small></div></li>
                            <li><b>3</b><div><strong>Vous vous connectez</strong><small>Vos identifiants vous sont communiqués.</small></div></li>
                        </ol>
                    </div>

                    <form class="access-form" method="POST" action="/demande-compte">
                        @csrf
                        @if(session('request_status'))
                            <div class="alert alert-success">{{ session('request_status') }}</div>
                        @endif
                        @if($errors->any())
                            <div class="alert alert-error">
                                @foreach($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        @endif
                        <div class="form-head">
                            <span>Demande d'accès</span>
                            <h3>Parlez-nous de votre activité</h3>
                        </div>
                        <div class="field">
                            <label for="formule">Formule souhaitée</label>
                            <select id="formule" name="formule" required>
                                <option value="essai" @selected(old('formule', 'essai') === 'essai')>Essai — 30 jours gratuits</option>
                                <option value="standard" @selected(old('formule') === 'standard')>Standard — 15 000 FCFA / mois</option>
                                <option value="pro" @selected(old('formule') === 'pro')>Pro — 35 000 FCFA / mois</option>
                            </select>
                        </div>
                        <div class="choice-grid">
                            <label class="choice">
                                <input type="radio" name="type" value="agence" {{ old('type', 'agence') === 'agence' ? 'checked' : '' }}>
                                <span><b>Agence immobilière</b><small>Je gère les biens de plusieurs propriétaires</small></span>
                            </label>
                            <label class="choice">
                                <input type="radio" name="type" value="proprietaire" {{ old('type') === 'proprietaire' ? 'checked' : '' }}>
                                <span><b>Propriétaire</b><small>Je gère mes propres biens</small></span>
                            </label>
                        </div>
                        <div class="form-grid-2">
                            <div class="field">
                                <label for="nom_agence">Nom de votre structure</label>
                                <input id="nom_agence" name="nom_agence" value="{{ old('nom_agence') }}" placeholder="Ex. Horizon Immobilier" required>
                            </div>
                            <div class="field">
                                <label for="name">Votre nom</label>
                                <input id="name" name="name" value="{{ old('name') }}" placeholder="Nom et prénom" required>
                            </div>
                            <div class="field">
                                <label for="telephone">Numéro de téléphone</label>
                                <input id="telephone" name="telephone" value="{{ old('telephone') }}" placeholder="+221..." required>
                            </div>
                            <div class="field">
                                <label for="email">Adresse email</label>
                                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="vous@entreprise.com" required>
                            </div>
                        </div>
                        <div class="field">
                            <label for="message">Votre besoin <small>facultatif</small></label>
                            <textarea id="message" name="message" rows="3" placeholder="Dites-nous comment vous gérez votre portefeuille...">{{ old('message') }}</textarea>
                        </div>
                        <button class="btn btn-primary btn-block" type="submit">
                            Envoyer ma demande
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <a class="brand" href="/">
                <span class="brand-mark">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
                </span>
                <span>ImmoSuite</span>
            </a>
            <p>© {{ date('Y') }} ImmoSuite. Gestion immobilière simplifiée.</p>
            <div class="footer-links">
                <a href="/demo">Démonstration</a>
                <a href="/connexion">Accès client</a>
            </div>
        </div>
    </footer>
</body>
</html>
