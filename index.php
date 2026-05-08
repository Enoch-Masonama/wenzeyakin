<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wenze ya Kin - L'Expérience Shopping Redéfinie</title>
    <style>
        /* Modern Editorial Design System */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --cream: #FCF9F2;
            --terracotta: #C96A4B;
            --terracotta-deep: #B25336;
            --terracotta-soft: #E2A88E;
            --anthracite: #2A2A2A;
            --anthracite-light: #3E3E3E;
            --sand-light: #F3EFE6;
            --border-soft: #EADDCB;
            --white: #FFFFFF;
        }

        html {
            overflow-x: hidden;
        }

        body {
            background-color: var(--cream);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: var(--anthracite);
            line-height: 1.6;
            overflow-x: hidden;
            width: 100%;
            max-width: 100vw;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 5vw;
        }

        /* ========== HERO: IMMERSIVE & CINEMATIC ========== */
        .hero {
            position: relative;
            height: 100vh;
            min-height: 700px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            overflow: hidden;
        }

        .hero-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
        }

        .hero-bg img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: brightness(0.7);
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to bottom, 
                rgba(0, 0, 0, 0.6) 0%, 
                rgba(0, 0, 0, 0.2) 50%, 
                rgba(0, 0, 0, 0.7) 100%);
            z-index: 1;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            text-align: center;
            max-width: 1000px;
            padding: 0 2rem;
        }

        .hero-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            color: var(--white);
            font-size: 0.9rem;
            font-weight: 600;
            padding: 0.5rem 1.5rem;
            border-radius: 100px;
            margin-bottom: 2rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .hero h1 {
            font-size: clamp(3rem, 10vw, 6.5rem);
            font-weight: 800;
            line-height: 0.9;
            letter-spacing: -0.05em;
            margin-bottom: 2.5rem;
        }

        .hero h1 span {
            display: block;
            color: transparent;
            -webkit-text-stroke: 1.5px var(--white);
        }

        .hero-description {
            font-size: clamp(1.1rem, 2vw, 1.5rem);
            max-width: 600px;
            margin: 0 auto 3rem;
            opacity: 0.9;
            font-weight: 300;
        }

        .btn-cta {
            display: inline-flex;
            align-items: center;
            gap: 1rem;
            background: var(--terracotta);
            color: var(--white);
            padding: 1.5rem 3.5rem;
            border-radius: 100px;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.1rem;
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            box-shadow: 0 15px 45px rgba(201, 106, 75, 0.3);
        }

        .btn-cta:hover {
            background: var(--terracotta-deep);
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 25px 60px rgba(201, 106, 75, 0.4);
        }

        /* ========== MANIFESTO SECTION ========== */
        .manifesto {
            padding: 10rem 0;
            text-align: center;
        }

        .manifesto p {
            font-size: clamp(1.5rem, 3vw, 2.5rem);
            font-weight: 500;
            color: var(--anthracite);
            max-width: 900px;
            margin: 0 auto;
            line-height: 1.3;
            letter-spacing: -0.02em;
        }

        .manifesto span {
            color: var(--terracotta);
        }

        /* ========== BENTO GRID: DYNAMIC & UNIQUE ========== */
        .bento-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            grid-template-rows: repeat(2, auto);
            gap: 2rem;
            margin-bottom: 10rem;
        }

        .bento-item {
            background: var(--sand-light);
            border-radius: 40px;
            padding: 4rem 3rem;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            transition: all 0.5s ease;
            border: 1px solid var(--border-soft);
            min-height: 350px;
        }

        .bento-item:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 60px rgba(0,0,0,0.05);
            border-color: var(--terracotta-soft);
        }



        .bento-item h3 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 1rem;
            z-index: 2;
            color: var(--anthracite);
        }

        .bento-item p {
            font-size: 1.1rem;
            color: var(--anthracite-light);
            z-index: 2;
            max-width: 400px;
        }

        .bento-icon {
            font-size: 3.5rem;
            color: var(--terracotta);
            margin-bottom: 2rem;
            z-index: 2;
            opacity: 1; /* Made it fully visible as it's centered now */
        }



        /* ========== EDITORIAL SECTION: ASYMMETRICAL ========== */
        .editorial {
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            margin-bottom: 2rem;
        }



        .editorial-content {
            flex: 1;
        }

        .editorial-content h2 {
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: 800;
            line-height: 1;
            margin-bottom: 2rem;
        }

        .editorial-content p {
            font-size: 1.2rem;
            color: var(--anthracite-light);
            margin-bottom: 3rem;
        }

        /* ========== MINIMALIST SOCIAL PROOF ========== */
        .social-proof {
            color: var(--anthracite);
            padding: 5rem 0;
            border-radius: 80px;
            margin-bottom: 2rem;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 3rem;
        }

        .testimonial-card {
            background: var(--sand-light);
            padding: 3rem 2rem;
            border-radius: 40px;
            text-align: center;
            border: 1px solid var(--border-soft);
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(0,0,0,0.02);
        }

        .testimonial-card:hover {
            transform: translateY(-10px);
            border-color: var(--terracotta-soft);
            box-shadow: 0 20px 40px rgba(201, 106, 75, 0.1);
        }

        .testimonial-card img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin-bottom: 1.5rem;
            object-fit: cover;
            border: 2px solid var(--terracotta);
        }

        .testimonial-card p {
            font-size: 1.1rem;
            font-style: italic;
            line-height: 1.6;
            margin-bottom: 2rem;
            color: var(--anthracite-light);
        }

        .testimonial-author {
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--terracotta);
            font-size: 0.9rem;
        }

        /* ========== FOOTER: REFINED ========== */
        .footer {
            padding: 4rem 0;
            border-top: 1px solid var(--border-soft);
            text-align: center;
        }

        .footer-logo {
            font-family: 'Outfit', sans-serif;
            font-size: 3rem;
            font-weight: 900;
            margin-bottom: 1rem;
            letter-spacing: -0.05em;
            text-transform: uppercase;
        }

        .footer-logo span {
            color: var(--terracotta);
            font-weight: 300;
        }

        .footer p {
            color: var(--anthracite-light);
            font-size: 1.1rem;
            max-width: 500px;
            margin: 0 auto 2rem;
        }

        .footer-bottom {
            padding-top: 2rem;
            border-top: 1px solid var(--border-soft);
            font-size: 0.9rem;
            color: #888;
        }

        /* Responsive */
        @media (max-width: 1100px) {
            .bento-grid {
                grid-template-columns: repeat(2, 1fr);
                grid-template-rows: auto;
            }
            .bento-item.large {
                grid-row: span 1;
            }
            .footer-main {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 6vw;
            }

            .hero {
                height: auto;
                min-height: 100vh;
                padding: 120px 0 60px;
            }

            .hero h1 {
                font-size: clamp(2.5rem, 12vw, 4rem);
                line-height: 1.1;
                letter-spacing: -0.03em;
            }

            .hero-description {
                font-size: 1.1rem;
                margin-bottom: 2.5rem;
            }

            .btn-cta {
                padding: 1.2rem 2.5rem;
                width: auto;
                justify-content: center;
            }

            .manifesto {
                padding: 6rem 0;
            }

            .editorial {
                text-align: center;
                margin-bottom: 1.5rem;
            }

            .editorial-image img {
                border-radius: 40px;
            }



            .manifesto p {
                font-size: 1.1rem;
            }

            .editorial-content h2 {
                font-size: 1.7rem;
            }

            .editorial-content p {
                font-size: 0.9rem;
            }

            .bento-grid {
                grid-template-columns: 1fr;
                grid-template-rows: auto;
                gap: 1.5rem;
                margin-bottom: 6rem;
            }

            .bento-item {
                padding: 2.5rem 1.5rem;
                min-height: 280px;
                border-radius: 30px;
                text-align: center;
            }

            .bento-item h3 {
                font-size: 1.2rem;
            }

            .bento-item p {
                font-size: 0.85rem;
            }

            .bento-item.medium, .bento-item.large {
                grid-column: span 1;
                grid-row: span 1;
                min-height: 320px;
            }

            .bento-icon {
                font-size: 2.8rem;
                margin-bottom: 1.5rem;
            }

            .social-proof {
                padding: 3rem 0;
                border-radius: 40px;
                margin-bottom: 1.5rem;
            }

            .testimonials-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .testimonial-card {
                padding: 2.5rem 1.5rem;
            }

            .testimonial-card p {
                font-size: 0.85rem;
            }

            .testimonial-author {
                font-size: 0.75rem;
            }

            .footer p {
                font-size: 0.85rem;
            }

            .footer-bottom {
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .hero h1 {
                font-size: 2.5rem;
            }

            .manifesto p {
                font-size: 1.1rem;
            }

            .bento-item h3 {
                font-size: 1.2rem;
            }

            .editorial-content h2 {
                font-size: 1.6rem;
            }
        }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<!-- HERO: IMMERSIVE -->
<section class="hero">
    <div class="hero-bg">
        <picture>
            <source srcset="multimedias/Fond2.png" media="(max-width: 768px)">
            <img src="multimedias/Fond1.png" alt="Wenze ya Kin Background">
        </picture>
    </div>
    <div class="hero-overlay"></div>
    <div class="hero-content">

        <h1>WENZE YA <span>KINSHASA</span></h1>
        <p class="hero-description">L'élégance de nos racines, la puissance du digital. Faites vos courses comme jamais auparavant.</p>
        <a href="article.php" class="btn-cta">
            Explorer
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
</section>

<!-- MANIFESTO -->
<section class="manifesto">
    <div class="container">
        <p>Nous croyons que <span>faire ses courses</span> ne devrait pas être une corvée, mais une expérience de <span>raffinement</span> et de simplicité, ancrée dans notre culture.</p>
    </div>
</section>

<!-- BENTO GRID -->
<div class="container">
    <div class="bento-grid">
        <div class="bento-item">
            <div class="bento-icon"><i class="fas fa-truck-fast"></i></div>
            <h3>Livraison Éclair</h3>
            <p>De nos étals à votre porte, partout dans Kinshasa, sans le moindre frais supplémentaire.</p>
        </div>
        
        <div class="bento-item">
            <div class="bento-icon"><i class="fas fa-user-slash"></i></div>
            <h3>Sans Friction</h3>
            <p>Zéro compte, zéro mot de passe. Commandez en 30 secondes chrono.</p>
        </div>

        <div class="bento-item">
            <div class="bento-icon"><i class="fas fa-shield-halved"></i></div>
            <h3>Confiance Totale</h3>
            <p>Payez uniquement à la réception. Cash ou Mobile Money, vous décidez.</p>
        </div>

        <div class="bento-item">
            <div class="bento-icon"><i class="fas fa-qrcode"></i></div>
            <h3>Smart Shopping</h3>
            <p>Un QR code unique pour valider votre livraison en un clin d'œil.</p>
        </div>
    </div>
</div>

<!-- EDITORIAL SECTION -->
<div class="container">
    <section class="editorial">

        <div class="editorial-content">
            <h2>L'Éclat de nos <span>Produits</span></h2>
            <p>Chaque article de notre catalogue est sélectionné pour sa fraîcheur et son authenticité.</p>
            <a href="article.php" class="btn-cta">Voir la sélection</a>
        </div>
    </section>
</div>

<!-- SOCIAL PROOF -->
<section class="social-proof">
    <div class="container">
        <div class="testimonials-grid">
            <div class="testimonial-card">
                <img src="multimedias/commentaire1.jpg" alt="Grace M.">
                <p>"J'adore ! Pas besoin de créer un compte, j'ai commandé en 1 minute. Livré le lendemain avec un sourire."</p>
                <div class="testimonial-author">Grace M.</div>
            </div>
            <div class="testimonial-card">
                <img src="multimedias/commentaire2.jpg" alt="Jean K.">
                <p>"Le livreur a scanné mon QR code, j'ai payé, facture reçue instantanément. Simple et sans stress."</p>
                <div class="testimonial-author">Jean K.</div>
            </div>
            <div class="testimonial-card">
                <img src="multimedias/commentaire3.jpg" alt="Nathalie T.">
                <p>"Enfin un site où je n'ai pas à me souvenir d'un mot de passe oublié. Je recommande vivement !"</p>
                <div class="testimonial-author">Nathalie T.</div>
            </div>
        </div>
    </div>
</section>

    <!-- FOOTER -->
    <div class="container">
        <footer class="footer" style="padding: 0;">
            <div class="footer-logo" style="margin-bottom: 0; padding: 0;">
            <img src="multimedias/logo.png" alt="Wenze ya Kin" style="height: 350px; width: auto; max-width: 100%;">
        </div>
            <p style="margin-top: 0; margin-bottom: 0;">Redéfinir le commerce à Kinshasa.</p>
        </footer>
    </div>

<script src="js/panier.js"></script>
<script>

    // Admin Easter Egg
    let clickCount = 0;
    let timer;
    document.querySelector('.footer-logo').addEventListener('click', function(e) {
        clickCount++;
        clearTimeout(timer);
        timer = setTimeout(() => { clickCount = 0; }, 1000);
        if (clickCount === 3) window.location.href = 'login.php';
    });
</script>

</body>
</html>