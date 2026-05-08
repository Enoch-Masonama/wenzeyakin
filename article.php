<?php

require_once 'db.php';



// Récupérer le taux de conversion depuis la table configuration



$sql = "SELECT valeur 

        FROM configuration 

        WHERE intitule = 'Taux de change' 

        LIMIT 1";



$result = $conn->query($sql);

if ($result && $row = $result->fetch_assoc()) {

    $taux_actuel = (int)$row['valeur'];

} else {

    $taux_actuel = 1250; // Valeur par défaut

}



// Si le taux n'est pas trouvé, utiliser une valeur par défaut

if (!$taux_actuel) {

    $taux_actuel = 2500; // Valeur par défaut

}



// Récupérer les articles actifs avec leurs médias

$articles_query = "SELECT a.*, i.url as image_url FROM article a LEFT JOIN multimedia i ON a.id_article = i.id_article WHERE a.statut = 'actif' ORDER BY a.nom_article, i.id_multimedia";

$articles_result = $conn->query($articles_query);



// Organiser les articles avec leurs médias

$articles = [];

while ($row = $articles_result->fetch_assoc()) {

    $id_article = $row['id_article'];

    

    // Si l'article n'existe pas encore, le créer

    if (!isset($articles[$id_article])) {

        $articles[$id_article] = [

            'id_article' => $row['id_article'],

            'nom_article' => $row['nom_article'],

            'description' => $row['description'],

            'prix_unitaire' => $row['prix_unitaire'],

            'multimedia' => []

        ];

    }

    

    // Ajouter le média s'il existe

    if ($row['image_url']) {

        $articles[$id_article]['multimedia'][] = $row['image_url'];

    }

}



// Convertir en tableau indexé

$articles = array_values($articles);

?>

<!DOCTYPE html>

<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Articles - Wenze ya Kin</title>

    <style>

        * {

            margin: 0;

            padding: 0;

            box-sizing: border-box;

        }



        body {

            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;

            background: #000;

            min-height: 100vh;

            margin: 0;

            padding: 0;

            overflow: hidden;

        }



        /* Header fixe */

        header {

            position: fixed;

            top: 0;

            left: 0;

            right: 0;

            z-index: 1000;

            background: rgba(255, 255, 255, 0.95);

            backdrop-filter: blur(10px);

            box-shadow: 0 2px 20px rgba(0,0,0,0.1);

        }



        /* Main container */

        .main-content {

            margin-top: 0;

            height: 100vh;

            overflow-y: scroll;

            scroll-snap-type: y mandatory;

            -webkit-overflow-scrolling: touch;

            scroll-padding-top: 0;

            overscroll-behavior-y: contain;

            /* Masquer scrollbar mais garder fonctionnalité */

            scrollbar-width: none;

            -ms-overflow-style: none;

            will-change: scroll-position;

        }



        .main-content::-webkit-scrollbar {

            display: none;

        }



        /* Article container - chaque article prend tout l'écran */

        .article-container {

            height: 100vh;

            width: 100%;

            scroll-snap-align: start;

            scroll-snap-stop: always;

            display: flex;

            align-items: center;

            justify-content: center;

            position: relative;

            background: #000;

            overflow: hidden;

            /* GPU acceleration */

            will-change: transform;

            transform: translateZ(0);

        }



        /* Pas d'animation d'entrée pour éviter les tremblements au scroll */



        /* Background image container */

        .article-background {

            position: absolute;

            top: 0;

            left: 0;

            width: 100%;

            height: 100%;

            z-index: 1;

        }



        .images-scroll-container {

            width: 100%;

            height: 100%;

            display: flex;

            overflow-x: auto;

            overflow-y: hidden;

            scroll-snap-type: x mandatory;

            -webkit-overflow-scrolling: touch; /* momentum fluide iOS */

            /* pas de scroll-behavior:smooth → laisse le snap natif agir librement */

            scrollbar-width: none;

            -ms-overflow-style: none;

        }



        .images-scroll-container::-webkit-scrollbar {

            display: none;

        }



        .media-slide {

            min-width: 100%;

            height: 100%;

            scroll-snap-align: start;

            position: relative;

            overflow: hidden;

            background: #000;

        }



        .background-media {

            width: 100%;

            height: 100%;

            object-fit: cover;

            display: block;

        }



        .media-overlay-gradient {

            position: absolute;

            top: 0;

            left: 0;

            right: 0;

            bottom: 0;

            background: linear-gradient(to bottom, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0.5) 100%);

            pointer-events: none;

            z-index: 2;

        }



        /* Image indicators */

        .image-indicators {

            position: absolute;

            bottom: 20px;

            left: 50%;

            transform: translateX(-50%);

            display: flex;

            gap: 8px;

            z-index: 3;

        }



        .indicator {

            width: 8px;

            height: 8px;

            border-radius: 50%;

            background: rgba(255, 255, 255, 0.4);

            cursor: pointer;

            transition: all 0.3s ease;

        }



        .indicator.active {

            background: white;

            width: 24px;

            border-radius: 4px;

        }



        /* ===== Boutons navigation images gauche/droite ===== */

        .img-nav-btn {

            position: absolute;

            top: 50%;

            transform: translateY(-50%);

            z-index: 10;

            width: 44px;

            height: 44px;

            border-radius: 50%;

            background: rgba(255, 255, 255, 0.20);

            backdrop-filter: blur(8px);

            border: 1.5px solid rgba(255, 255, 255, 0.40);

            display: flex;

            align-items: center;

            justify-content: center;

            pointer-events: none;

            box-shadow: 0 2px 12px rgba(0,0,0,0.25);

            transition: opacity 0.25s ease;

            opacity: 1;

        }



        .img-nav-btn.right { right: 14px; }

        .img-nav-btn.left  { left: 14px; }



        .img-nav-btn i {

            font-size: 16px;

            color: #fff;

            filter: drop-shadow(0 1px 3px rgba(0,0,0,0.5));

        }



        .img-nav-btn.hidden {

            opacity: 0;

            pointer-events: none;

        }



        /* Video Controls */

        .video-controls-overlay {

            position: absolute;

            top: 0;

            left: 0;

            right: 0;

            bottom: 0;

            z-index: 5;

            display: flex;

            align-items: center;

            justify-content: center;

            pointer-events: auto;

            cursor: pointer;

        }



        .play-pause-icon {

            width: 80px;

            height: 80px;

            background: rgba(0, 0, 0, 0.5);

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            color: white;

            font-size: 32px;

            opacity: 0;

            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);

            transform: scale(1.5);

            pointer-events: none;

        }



        .play-pause-icon.visible {

            opacity: 1;

            transform: scale(1);

        }



        .video-mute-btn {

            position: absolute;

            bottom: 110px;

            right: 80px;

            z-index: 10;

            width: 44px;

            height: 44px;

            background: rgba(0, 0, 0, 0.4);

            backdrop-filter: blur(8px);

            border: 1px solid rgba(255, 255, 255, 0.2);

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            color: white;

            cursor: pointer;

            pointer-events: auto;

            transition: all 0.3s ease;

        }



        .video-mute-btn:hover {

            background: rgba(0, 0, 0, 0.6);

            transform: scale(1.1);

        }



        /* Article overlay - TikTok/Facebook style */

        .article-overlay {

            position: absolute;

            bottom: 0;

            left: 0;

            right: 0;

            z-index: 2;

            padding: 80px 20px 50px;

            background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.4) 50%, transparent 100%);

            color: white;

            pointer-events: none; /* Laisse passer les événements tactiles (scroll) à travers l'overlay */

        }



        .article-info {

            margin-bottom: 15px;

        }



        .article-title {

            font-size: 24px;

            font-weight: 700;

            margin-bottom: 8px;

            text-shadow: 2px 2px 4px rgba(0,0,0,0.8);

        }



        .article-description {

            font-size: 16px;

            line-height: 1.4;

            opacity: 0.9;

            margin-bottom: 12px;

            display: -webkit-box;

            -webkit-line-clamp: 2;

            -webkit-box-orient: vertical;

            overflow: hidden;

            text-shadow: 1px 1px 2px rgba(0,0,0,0.8);

        }



        .article-price {

            font-size: 28px;

            font-weight: 800;

            color: #fff;

            text-shadow: 2px 2px 4px rgba(0,0,0,0.8);

            margin-bottom: 20px;

        }



        .article-price .fc {

            font-size: 16px;

            font-weight: 500;

            opacity: 0.8;

        }



        /* Action buttons - TikTok style */

        .article-actions {

            display: flex;

            align-items: center;

            gap: 15px;

            pointer-events: auto; /* Réactive les interactions pour les boutons */

        }



        .quantity-controls {

            display: flex;

            align-items: center;

            background: rgba(255, 255, 255, 0.2);

            backdrop-filter: blur(10px);

            border-radius: 25px;

            overflow: hidden;

            border: 1px solid rgba(255, 255, 255, 0.3);

        }



        .quantity-btn {

            width: 40px;

            height: 40px;

            border: none;

            background: transparent;

            color: white;

            font-size: 18px;

            cursor: pointer;

            transition: background 0.3s ease;

            display: flex;

            align-items: center;

            justify-content: center;

        }



        .quantity-btn:hover {

            background: rgba(255, 255, 255, 0.2);

        }



        .quantity-display {

            width: 50px;

            text-align: center;

            font-weight: 600;

            font-size: 16px;

            color: white;

        }



        .btn-add-cart {

            background: linear-gradient(135deg, var(--terracotta), var(--terracotta-deep));

            color: white;

            border: none;

            padding: 12px 24px;

            border-radius: 25px;

            font-size: 16px;

            font-weight: 600;

            cursor: pointer;

            transition: all 0.3s ease;

            display: flex;

            align-items: center;

            gap: 8px;

            box-shadow: 0 4px 15px rgba(201, 106, 75, 0.4);

        }



        .btn-add-cart:hover {

            transform: translateY(-2px);

            box-shadow: 0 6px 20px rgba(201, 106, 75, 0.5);

        }



        .btn-add-cart:active {

            transform: translateY(0);

        }



        .btn-add-cart.added {

            background: linear-gradient(135deg, #27ae60, #229954);

            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.4);

        }



        /* Right side actions - TikTok style */

        .side-actions {

            position: absolute;

            right: 15px;

            bottom: 100px;

            display: flex;

            flex-direction: column;

            gap: 20px;

            z-index: 3;

        }



        .side-action-btn {

            width: 50px;

            height: 50px;

            border-radius: 50%;

            background: rgba(255, 255, 255, 0.2);

            backdrop-filter: blur(10px);

            border: 1px solid rgba(255, 255, 255, 0.3);

            color: white;

            border: none;

            cursor: pointer;

            transition: all 0.3s ease;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 20px;

        }



        .side-action-btn:hover {

            background: rgba(255, 255, 255, 0.3);

            transform: scale(1.1);

        }



        .side-action-count {

            position: absolute;

            top: -8px;

            right: -8px;

            background: var(--terracotta);

            color: white;

            font-size: 12px;

            font-weight: 600;

            padding: 2px 6px;

            border-radius: 10px;

            min-width: 20px;

            text-align: center;

        }



        /* Search overlay */

        .search-overlay {

            position: fixed;

            top: 80px;

            left: 0;

            right: 0;

            z-index: 999;

            display: none;

            padding: 15px 20px;

            pointer-events: none;

        }



        .search-overlay.active {

            display: block;

        }



        .search-container {

            width: 100%;

            max-width: 500px;

            margin: 0 auto;

            position: relative;

            pointer-events: auto;

        }



        .search-input {

            width: 100%;

            padding: 15px 50px 15px 20px;

            border: none;

            border-radius: 30px;

            font-size: 16px;

            background: rgba(255, 255, 255, 0.95);

            box-shadow: 0 4px 15px rgba(0,0,0,0.2);

            outline: none;

        }



        .search-close {

            position: absolute;

            top: 50%;

            right: 5px;

            transform: translateY(-50%);

            width: 38px;

            height: 38px;

            border-radius: 50%;

            background: var(--terracotta);

            border: none;

            color: white;

            font-size: 16px;

            cursor: pointer;

            display: flex;

            align-items: center;

            justify-content: center;

            transition: all 0.3s ease;

            box-shadow: 0 2px 8px rgba(201, 106, 75, 0.4);

        }

        

        .search-close:hover {

            background: var(--terracotta-deep);

            transform: translateY(-50%) scale(1.05);

        }



        .quantity-input::-webkit-inner-spin-button,

        .quantity-input::-webkit-outer-spin-button {

            opacity: 1;

            height: 40px;

        }

        

        /* Pour Firefox */

        .quantity-input[type=number] {

            -moz-appearance: textfield;

        }

        

        .quantity-input[type=number]::-webkit-inner-spin-button,

        .quantity-input[type=number]::-webkit-outer-spin-button {

            opacity: 1;

            display: block;

            width: 16px;

            height: 16px;

        }



        .add-to-cart-btn {

            width: 100%;

            background: var(--terracotta);

            color: white;

            border: none;

            padding: 12px;

            border-radius: 8px;

            font-size: 16px;

            font-weight: 600;

            cursor: pointer;

            transition: 0.3s;

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

        }



        .add-to-cart-btn:hover {

            background: var(--terracotta-deep);

            transform: scale(1.02);

        }



        .add-to-cart-btn:active {

            transform: scale(0.98);

        }



        /* No articles message */

        .no-articles {

            text-align: center;

            padding: 40px;

            color: #666;

            font-size: 18px;

        }



        /* Loading animation */

        .loading {

            text-align: center;

            padding: 40px;

            color: var(--terracotta);

        }



        .loading i {

            font-size: 48px;

            animation: spin 1s linear infinite;

        }



        @keyframes spin {

            0% { transform: rotate(0deg); }

            100% { transform: rotate(360deg); }

        }



        /* Cart Notification */

        .cart-notification {

            position: fixed;

            top: 100px;

            right: 20px;

            background: rgba(39, 174, 96, 0.9);

            color: white;

            padding: 15px 20px;

            border-radius: 10px;

            box-shadow: 0 4px 20px rgba(0,0,0,0.2);

            z-index: 1001;

            transform: translateX(400px);

            transition: transform 0.3s ease;

            backdrop-filter: blur(10px);

        }



        .cart-notification.show {

            transform: translateX(0);

        }



        /* === Indicateur de progression vertical style TikTok === */

        .feed-progress {

            position: fixed;

            right: 8px;

            top: 50%;

            transform: translateY(-50%);

            z-index: 200;

            display: flex;

            flex-direction: column;

            align-items: center;

            gap: 6px;

            opacity: 0;

            transition: opacity 0.3s ease;

        }



        .feed-progress.visible {

            opacity: 1;

        }



        .feed-dot {

            width: 4px;

            height: 4px;

            border-radius: 2px;

            background: rgba(255, 255, 255, 0.35);

            cursor: pointer;

            transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);

            position: relative;

        }



        .feed-dot.active {

            background: #fff;

            height: 20px;

            box-shadow: 0 0 8px rgba(255,255,255,0.6);

        }



        /* Scroll hint initial */

        .scroll-hint {

            position: fixed;

            bottom: 28px;

            left: 50%;

            transform: translateX(-50%);

            display: flex;

            flex-direction: column;

            align-items: center;

            gap: 6px;

            z-index: 150;

            color: rgba(255,255,255,0.85);

            font-size: 12px;

            letter-spacing: 0.5px;

            animation: fadeInHint 1s ease 1.5s both;

            pointer-events: none;

        }



        .scroll-hint-arrow {

            width: 26px;

            height: 26px;

            border: 2px solid rgba(255,255,255,0.6);

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            animation: bounceArrow 1.4s ease-in-out infinite;

        }



        .scroll-hint.hidden {

            animation: fadeOutHint 0.4s ease forwards;

        }



        @keyframes fadeInHint {

            from { opacity: 0; transform: translateX(-50%) translateY(12px); }

            to   { opacity: 1; transform: translateX(-50%) translateY(0); }

        }



        @keyframes fadeOutHint {

            to { opacity: 0; transform: translateX(-50%) translateY(8px); }

        }



        @keyframes bounceArrow {

            0%, 100% { transform: translateY(0); }

            50%       { transform: translateY(5px); }

        }



        /* Responsive */

        @media (max-width: 768px) {

            .main-content {

                margin-top: 0;

                padding: 0;

                height: 100vh;

            }

            

            .article-container {

                height: 100vh;

            }

            

            .article-overlay {

                padding: 20px 20px 80px;

            }

            

            .article-title {

                font-size: 18px;

            }

            

            .article-description {

                font-size: 12px;

            }

            

            .article-price {

                font-size: 16px;

            }



            .article-price .fc {

                font-size: 12px;

                opacity: 0.8;

            }



            .article-actions {

                gap: 10px;

            }



            .quantity-controls {

                background: rgba(255, 255, 255, 0.2);

                backdrop-filter: blur(10px);

                border: 1px solid rgba(255, 255, 255, 0.3);

            }



            .quantity-btn {

                width: 32px;

                height: 32px;

                font-size: 14px;

            }



            .quantity-display {

                width: 40px;

                font-size: 12px;

                color: white;

            }



            .btn-add-cart {

                padding: 8px 16px;

                font-size: 12px;

                border-radius: 20px;

                box-shadow: 0 4px 15px rgba(201, 106, 75, 0.4);

            }

            #currencyToggle span {

                font-size: 12px !important;

            }

            #currencyToggle i {

                font-size: 11px !important;

            }

        }



        @media (max-width: 480px) {

            .articles-grid {

                grid-template-columns: 1fr;

            }

            

            .tab {

                padding: 7px 12px;

                font-size: 10px;

            }

            

            .search-container {

                margin-top: 20px;

                padding: 12px;

            }

            

            .search-input {

                padding: 10px 35px 10px 12px;

                font-size: 12px;

            }

        }

        .add-to-cart-btn i {

            color: #ffffff !important;

        }

    </style>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

</head>

<body>

<?php include 'header.php'; ?>



<!-- Search Overlay -->

<div class="search-overlay" id="searchOverlay">

    <div class="search-container">

        <input type="text" class="search-input" id="searchInput" placeholder="Rechercher un article...">

        <button class="search-close" onclick="closeSearch()">

            <i class="fas fa-times"></i>

        </button>

    </div>

</div>



<!-- Main Content -->

<div class="main-content" id="mainContent">

    <?php if (!empty($articles)): ?>

        <?php foreach ($articles as $index => $article): ?>

            <div class="article-container" data-article-id="<?php echo $article['id_article']; ?>">

                <!-- Background images with horizontal scroll -->

                <div class="article-background">

                    <div class="images-scroll-container" id="images-<?php echo $article['id_article']; ?>">

                        <?php if (!empty($article['multimedia'])): ?>

                            <?php foreach ($article['multimedia'] as $image): ?>

                                <div class="media-slide">

                                    <?php 

                                    $extension = strtolower(pathinfo($image, PATHINFO_EXTENSION));

                                    $video_extensions = ['mp4', 'webm', 'ogg', 'mov'];

                                    $audio_extensions = ['mp3', 'wav', 'pm3'];

                                    

                                    if (in_array($extension, $video_extensions)): 

                                    ?>

                                        <video src="<?php echo htmlspecialchars($image); ?>" 

                                               class="background-media" 

                                               autoplay loop playsinline muted></video>

                                        <div class="video-controls-overlay" onclick="toggleVideo(this)">

                                            <div class="play-pause-icon"><i class="fas fa-play"></i></div>

                                        </div>

                                        <div class="video-mute-btn" onclick="toggleMute(this, event)">

                                            <i class="fas fa-volume-mute"></i>

                                        </div>

                                    <?php elseif (in_array($extension, $audio_extensions)): ?>

                                        <div class="background-media" style="display: flex; flex-direction: column; align-items: center; justify-content: center; background: #1a1a1a;">

                                            <i class="fas fa-music" style="font-size: 64px; color: var(--terracotta); margin-bottom: 20px;"></i>

                                            <span style="color: white; font-size: 14px;"><?php echo htmlspecialchars($article['nom_article']); ?></span>

                                            <audio src="<?php echo htmlspecialchars($image); ?>" autoplay loop muted></audio>

                                        </div>

                                        <div class="video-controls-overlay" onclick="toggleVideo(this)">

                                            <div class="play-pause-icon"><i class="fas fa-play"></i></div>

                                        </div>

                                        <div class="video-mute-btn" onclick="toggleMute(this, event)">

                                            <i class="fas fa-volume-mute"></i>

                                        </div>

                                    <?php else: ?>

                                        <img src="<?php echo htmlspecialchars($image); ?>" 

                                             alt="<?php echo htmlspecialchars($article['nom_article']); ?>" 

                                             class="background-media">

                                    <?php endif; ?>

                                    <div class="media-overlay-gradient"></div>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="media-slide">

                                <img src="multimedias/placeholder.png"

                                     alt="<?php echo htmlspecialchars($article['nom_article']); ?>"

                                     class="background-media">

                                <div class="media-overlay-gradient"></div>

                            </div>

                        <?php endif; ?>

                    </div>

                </div>

                

                <!-- Image indicators for multiple images -->

                <?php if (count($article['multimedia']) > 1): ?>

                    <div class="image-indicators" id="indicators-<?php echo $article['id_article']; ?>">

                        <?php foreach ($article['multimedia'] as $imgIndex => $image): ?>

                            <div class="indicator <?php echo $imgIndex === 0 ? 'active' : ''; ?>" 

                                 onclick="scrollToImage(<?php echo $article['id_article']; ?>, <?php echo $imgIndex; ?>)"></div>

                        <?php endforeach; ?>

                    </div>

                    <!-- Bouton droite (caché si on est sur la dernière image) -->

                    <div class="img-nav-btn right" id="img-btn-right-<?php echo $article['id_article']; ?>">

                        <i class="fas fa-chevron-right"></i>

                    </div>

                    <!-- Bouton gauche (caché au départ car on est sur la première image) -->

                    <div class="img-nav-btn left hidden" id="img-btn-left-<?php echo $article['id_article']; ?>">

                        <i class="fas fa-chevron-left"></i>

                    </div>

                <?php endif; ?>

                

                <!-- TikTok/Facebook style overlay -->

                <div class="article-overlay">

                    <div class="article-info">

                        <h2 class="article-title"><?php echo htmlspecialchars($article['nom_article']); ?></h2>

                        <p class="article-description"><?php echo htmlspecialchars($article['description']); ?></p>

                        <div class="article-price">

                            <?php echo number_format($article['prix_unitaire'], 0, '.', ' '); ?> 

                            <span class="fc">FC</span>

                        </div>

                        

                        <!-- Actions -->

                        <div class="article-actions">

                            <div class="quantity-controls">

                                <button class="quantity-btn" onclick="decreaseQuantity(<?php echo $article['id_article']; ?>)">

                                    <i class="fas fa-minus"></i>

                                </button>

                                <div class="quantity-display" id="quantity-<?php echo $article['id_article']; ?>">1</div>

                                <button class="quantity-btn" onclick="increaseQuantity(<?php echo $article['id_article']; ?>)">

                                    <i class="fas fa-plus"></i>

                                </button>

                            </div>

                            <button class="btn-add-cart" id="btn-<?php echo $article['id_article']; ?>" 

                                    onclick="addToCart(<?php echo $article['id_article']; ?>, '<?php echo htmlspecialchars($article['nom_article']); ?>', <?php echo $article['prix_unitaire']; ?>)">

                                <i class="fas fa-shopping-cart"></i> Ajouter

                            </button>

                        </div>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

        

        <!-- Message Aucun Résultat de Recherche -->

        <div id="noSearchResults" style="display: none; height: 100vh; width: 100%; scroll-snap-align: start; scroll-snap-stop: always; align-items: center; justify-content: center; position: relative; background: #000; overflow: hidden;">

            <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, var(--anthracite) 0%, #000 100%); display: flex; flex-direction: column; align-items: center; justify-content: center; z-index: 1;">

                <i class="fas fa-search" style="font-size: 64px; color: rgba(255,255,255,0.1); margin-bottom: 20px;"></i>

                <h2 class="article-title" style="color: white; font-size: 24px; margin-bottom: 10px; text-shadow: none;">Aucun résultat</h2>

                <p class="article-description" style="color: rgba(255,255,255,0.8); font-size: 16px; text-align: center; max-width: 80%; text-shadow: none;">Aucun article ne correspond à votre recherche.</p>

            </div>

        </div>



    <?php else: ?>

        <div class="article-container">

            <div class="article-background">

                <div class="background-image" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center;">

                    <i class="fas fa-box-open" style="font-size: 64px; color: rgba(255,255,255,0.3);"></i>

                </div>

            </div>

            <div class="article-overlay">

                <div class="article-info" style="text-align: center;">

                    <h2 class="article-title">Aucun article disponible</h2>

                    <p class="article-description">Revenez plus tard pour découvrir nos nouveaux produits.</p>

                </div>

            </div>

        </div>

    <?php endif; ?>

</div>



<!-- Indicateur de progression vertical -->

<div class="feed-progress" id="feedProgress"></div>



<!-- Scroll hint initial -->

<div class="scroll-hint" id="scrollHint">

    <span>Faire défiler</span>

    <div class="scroll-hint-arrow">

        <i class="fas fa-chevron-down" style="font-size:10px;"></i>

    </div>

</div>



<!-- Cart Notification -->

<div class="cart-notification" id="cartNotification">

    <i class="fas fa-check-circle"></i> <span id="notificationText">Article ajouté au panier!</span>

</div>



<!-- Search Button in Header -->

<script>

// Add search button to header

document.addEventListener('DOMContentLoaded', function() {

    const headerActions = document.querySelector('.header-actions');

    if (headerActions) {

        const searchBtn = document.createElement('button');

        searchBtn.className = 'search-btn';

        searchBtn.innerHTML = '<i class="fas fa-search"></i>';

        searchBtn.onclick = openSearch;

        searchBtn.style.cssText = `

            background: transparent;

            border: none;

            color: #333;

            font-size: 18px;

            cursor: pointer;

            padding: 8px;

            border-radius: 8px;

            transition: background 0.3s ease;

            margin-right: 10px;

        `;

        searchBtn.onmouseover = function() { this.style.background = '#f0f0f0'; };

        searchBtn.onmouseout = function() { this.style.background = 'transparent'; };

        headerActions.insertBefore(searchBtn, headerActions.firstChild);

    }

});



// Search functions

function openSearch() {

    document.getElementById('searchOverlay').classList.add('active');

    document.getElementById('searchInput').focus();

}



function closeSearch() {

    document.getElementById('searchOverlay').classList.remove('active');

    document.getElementById('searchInput').value = '';

    showAllArticles();

}



// Search functionality

document.getElementById('searchInput').addEventListener('input', function(e) {

    const searchTerm = e.target.value.toLowerCase();

    const containers = document.querySelectorAll('.article-container');

    let visibleCount = 0;

    

    containers.forEach(container => {

        const title = container.querySelector('.article-title').textContent.toLowerCase();

        const description = container.querySelector('.article-description').textContent.toLowerCase();

        

        if (title.includes(searchTerm) || description.includes(searchTerm)) {

            container.style.display = 'flex';

            visibleCount++;

        } else {

            container.style.display = 'none';

        }

    });



    const noResults = document.getElementById('noSearchResults');

    if (noResults) {

        if (visibleCount === 0 && searchTerm.length > 0) {

            noResults.style.display = 'flex';

        } else {

            noResults.style.display = 'none';

        }

    }



    const feedProgress = document.getElementById('feedProgress');

    if (searchTerm.length > 0) {

        if (feedProgress) feedProgress.style.display = 'none';

    } else {

        if (feedProgress) feedProgress.style.display = 'flex';

    }

});



function showAllArticles() {

    document.querySelectorAll('.article-container').forEach(container => {

        container.style.display = 'flex';

    });

    

    const noResults = document.getElementById('noSearchResults');

    if (noResults) noResults.style.display = 'none';

    

    const feedProgress = document.getElementById('feedProgress');

    if (feedProgress) feedProgress.style.display = 'flex';

}



// Quantity controls

const quantities = {};



function increaseQuantity(articleId) {

    if (!quantities[articleId]) quantities[articleId] = 1;

    quantities[articleId]++;

    updateQuantityDisplay(articleId);

}



function decreaseQuantity(articleId) {

    if (!quantities[articleId]) quantities[articleId] = 1;

    if (quantities[articleId] > 1) {

        quantities[articleId]--;

        updateQuantityDisplay(articleId);

    }

}



function updateQuantityDisplay(articleId) {

    const display = document.getElementById(`quantity-${articleId}`);

    if (display) {

        display.textContent = quantities[articleId] || 1;

    }

}



// Add to cart

function addToCart(articleId, articleName, price) {

    const quantity = quantities[articleId] || 1;

    

    // Get existing cart

    let cart = JSON.parse(localStorage.getItem('cart') || '[]');

    

    // Check if article already exists

    const existingIndex = cart.findIndex(item => item.id_article === articleId);

    

    if (existingIndex !== -1) {

        showNotification(`${articleName} est déjà dans le panier !`, 'warning');

        return;

    }

    

    cart.push({

        id_article: articleId,

        nom_article: articleName,

        prix_unitaire: price,

        quantite: quantity

    });

    

    // Save cart

    localStorage.setItem('cart', JSON.stringify(cart));

    

    // Update cart count

    updateCartCount();

    

    // Show notification

    showNotification(`${articleName} ajouté au panier!`);

    

    // Reset quantity

    quantities[articleId] = 1;

    updateQuantityDisplay(articleId);

    

    // Animate button

    const btn = document.getElementById(`btn-${articleId}`);

    btn.classList.add('added');

    btn.innerHTML = '<i class="fas fa-check"></i> Ajouté';

    

    setTimeout(() => {

        btn.classList.remove('added');

        btn.innerHTML = '<i class="fas fa-shopping-cart"></i> Ajouter';

    }, 1500);

}



// Update cart count

function updateCartCount() {

    const cart = JSON.parse(localStorage.getItem('cart') || '[]');

    const totalItems = cart.reduce((sum, item) => sum + item.quantite, 0);

    

    // Update cart count in mobile header

    const cartCountMobile = document.getElementById('cartCountMobile');

    if (cartCountMobile) {

        cartCountMobile.textContent = totalItems;

    }

    

    // Update any other elements with class .cart-count

    document.querySelectorAll('.cart-count').forEach(el => {

        el.textContent = totalItems;

    });

}



// Show notification

function showNotification(message, type = 'success') {

    const notification = document.getElementById('cartNotification');

    const notificationText = document.getElementById('notificationText');

    const icon = notification.querySelector('i');

    

    notificationText.textContent = message;

    

    if (type === 'warning') {

        notification.style.background = 'rgba(201, 106, 75, 0.95)'; // Terracotta (New Theme)

        icon.className = 'fas fa-exclamation-circle';

    } else {

        notification.style.background = 'rgba(39, 174, 96, 0.95)'; // Green

        icon.className = 'fas fa-check-circle';

    }

    

    notification.classList.add('show');

    

    setTimeout(() => {

        notification.classList.remove('show');

    }, 3000);

}



// Initialize cart count on load

updateCartCount();



// =========================================================

// SCROLL FLUIDE STYLE TIKTOK / FACEBOOK

// =========================================================



const mainContent   = document.getElementById('mainContent');

const containers    = document.querySelectorAll('.article-container');

const totalArticles = containers.length;

let   currentIndex  = 0;

let   isAnimating   = false;



// --- Construire les points de progression ---

const feedProgress = document.getElementById('feedProgress');

const MAX_DOTS = 8; // max dots affichés



function buildProgressDots() {

    if (totalArticles <= 1) return;

    feedProgress.innerHTML = '';

    const count = Math.min(totalArticles, MAX_DOTS);

    for (let i = 0; i < count; i++) {

        const dot = document.createElement('div');

        dot.className = 'feed-dot' + (i === 0 ? ' active' : '');

        dot.dataset.index = i;

        dot.title = `Article ${i + 1}`;

        dot.addEventListener('click', () => navigateTo(i));

        feedProgress.appendChild(dot);

    }

    feedProgress.classList.add('visible');

}



function updateProgressDots(index) {

    const dots = feedProgress.querySelectorAll('.feed-dot');

    const dotIndex = Math.min(index, MAX_DOTS - 1);

    dots.forEach((d, i) => d.classList.toggle('active', i === dotIndex));

}



// --- Marquer l'article actif et gérer la lecture média ---

function animateIn(container) {

    container.classList.remove('entering');

    container.classList.add('visible');

    handleMediaPlayback();

}



// --- Naviguer vers un index précis (clavier / points de progression uniquement) ---

function navigateTo(index) {

    if (index < 0 || index >= totalArticles || isAnimating) return;

    isAnimating = true;

    currentIndex = index;



    const containerH = mainContent.clientHeight;

    const target = index * containerH;



    mainContent.scrollTo({ top: target, behavior: 'smooth' });

    updateProgressDots(index);

    animateIn(containers[index]);



    setTimeout(() => { isAnimating = false; }, 600);

}



// Alias public

function scrollToArticle(index) { navigateTo(index); }



// --- Masquer le hint au premier scroll ---

mainContent.addEventListener('scroll', function () {

    const hint = document.getElementById('scrollHint');

    if (hint && !hint.classList.contains('hidden')) {

        hint.classList.add('hidden');

        setTimeout(() => hint.remove(), 500);

    }

}, { passive: true });



// --- Mettre à jour les points après snap (sans relancer de scrollTo) ---

function onSnapEnd() {

    const containerH = mainContent.clientHeight;

    const scrollTop  = mainContent.scrollTop;

    const newIndex   = Math.round(scrollTop / containerH);

    if (newIndex !== currentIndex) {

        currentIndex = newIndex;

        updateProgressDots(currentIndex);

        animateIn(containers[currentIndex]);

    }

}



// scrollend : navigateurs modernes (Chrome 85+, Firefox 109+)

mainContent.addEventListener('scrollend', onSnapEnd, { passive: true });



// Fallback pour Safari / anciens navigateurs

let scrollFallbackTimer;

mainContent.addEventListener('scroll', function () {

    clearTimeout(scrollFallbackTimer);

    scrollFallbackTimer = setTimeout(onSnapEnd, 150);

}, { passive: true });



// --- Support clavier ---

window.addEventListener('keydown', function (e) {

    if (e.key === 'ArrowDown' || e.key === 'PageDown') {

        e.preventDefault();

        navigateTo(currentIndex + 1);

    } else if (e.key === 'ArrowUp' || e.key === 'PageUp') {

        e.preventDefault();

        navigateTo(currentIndex - 1);

    }

});



// --- Touch : on laisse le scroll-snap CSS gérer entièrement sur mobile ---

// (pas de navigateTo au touchend pour éviter le double-scroll)



// --- Initialisation ---

document.addEventListener('DOMContentLoaded', function () {

    buildProgressDots();

    // Marquer le premier article comme visible

    if (containers[0]) animateIn(containers[0]);

});



// Image scroll functionality

function scrollToImage(articleId, imageIndex) {

    const container = document.getElementById(`images-${articleId}`);

    if (container) {

        const slides = container.querySelectorAll('.media-slide');

        if (slides[imageIndex]) {

            slides[imageIndex].scrollIntoView({ behavior: 'smooth', inline: 'start' });

            updateIndicators(articleId, imageIndex);

        }

    }

}



function updateIndicators(articleId, activeIndex) {

    const indicators = document.querySelectorAll(`#indicators-${articleId} .indicator`);

    indicators.forEach((indicator, index) => {

        if (index === activeIndex) {

            indicator.classList.add('active');

        } else {

            indicator.classList.remove('active');

        }

    });

}



// Setup scroll listeners for image containers

document.addEventListener('DOMContentLoaded', function() {

    document.querySelectorAll('.images-scroll-container').forEach(container => {

        const totalImages = container.querySelectorAll('.media-slide').length;

        const articleId   = container.id.replace('images-', '');

        const btnRight    = document.getElementById('img-btn-right-' + articleId);

        const btnLeft     = document.getElementById('img-btn-left-'  + articleId);



        function updateNavBtns() {

            const scrollLeft  = container.scrollLeft;

            const containerW  = container.clientWidth;

            const activeIndex = Math.round(scrollLeft / containerW);



            updateIndicators(articleId, activeIndex);

            handleMediaPlayback();



            // Bouton DROITE : visible s'il y a une image à droite

            if (btnRight) {

                if (activeIndex >= totalImages - 1) {

                    btnRight.classList.add('hidden');

                } else {

                    btnRight.classList.remove('hidden');

                }

            }



            // Bouton GAUCHE : visible s'il y a une image à gauche

            if (btnLeft) {

                if (activeIndex <= 0) {

                    btnLeft.classList.add('hidden');

                } else {

                    btnLeft.classList.remove('hidden');

                }

            }

        }



        container.addEventListener('scroll', updateNavBtns, { passive: true });

    });

});



// --- Gestion globale de la lecture média ---

let isGlobalMuted = true;



function handleMediaPlayback() {

    // 1. Mettre en pause TOUS les médias

    document.querySelectorAll('video, audio').forEach(media => {

        media.pause();

    });



    // 2. Identifier l'article actif

    const activeArticle = containers[currentIndex];

    if (!activeArticle) return;



    // 3. Identifier le média actif dans le scroll horizontal

    const scrollContainer = activeArticle.querySelector('.images-scroll-container');

    if (!scrollContainer) return;



    const scrollLeft = scrollContainer.scrollLeft;

    const containerW = scrollContainer.clientWidth;

    const activeSlideIndex = Math.round(scrollLeft / containerW);

    

    const slides = scrollContainer.children;

    const activeSlide = slides[activeSlideIndex];

    

    if (activeSlide) {

        const video = activeSlide.querySelector('video');

        const audio = activeSlide.querySelector('audio');

        const media = video || audio;

        const icon = activeSlide.querySelector('.play-pause-icon');

        

        if (media) {

            media.muted = isGlobalMuted;

            media.play().then(() => {

                if (icon) icon.classList.remove('visible');

            }).catch(e => {

                console.log("Lecture média bloquée, tentative avec mute...");

                media.muted = true;

                media.play();

                if (icon) icon.classList.remove('visible');

            });

            updateMuteIcons();

        }

    }

}



function toggleVideo(overlay) {

    const slide = overlay.parentElement;

    const media = slide.querySelector('video') || slide.querySelector('audio');

    if (!media) return;



    const icon = overlay.querySelector('.play-pause-icon');

    const iconI = icon.querySelector('i');



    // Débloquer le son sur la première interaction si nécessaire

    if (isGlobalMuted) {

        isGlobalMuted = false;

        document.querySelectorAll('video, audio').forEach(m => m.muted = false);

        updateMuteIcons();

    }



    if (media.paused) {

        media.play();

        iconI.className = 'fas fa-play';

        icon.classList.add('visible');

        setTimeout(() => {

            if (!media.paused) icon.classList.remove('visible');

        }, 500);

    } else {

        media.pause();

        iconI.className = 'fas fa-play'; // On montre l'icône Play quand c'est en pause

        icon.classList.add('visible');

    }

}



function toggleMute(btn, event) {

    if (event) event.stopPropagation();

    isGlobalMuted = !isGlobalMuted;

    

    document.querySelectorAll('video, audio').forEach(media => {

        media.muted = isGlobalMuted;

    });

    

    updateMuteIcons();

}



function updateMuteIcons() {

    const icons = document.querySelectorAll('.video-mute-btn i');

    icons.forEach(icon => {

        icon.className = isGlobalMuted ? 'fas fa-volume-mute' : 'fas fa-volume-up';

    });

}



// Débloquer l'autoplay au premier clic sur la page

document.addEventListener('click', function() {

    if (isGlobalMuted) {

        isGlobalMuted = false;

        document.querySelectorAll('video, audio').forEach(media => {

            media.muted = false;

        });

        updateMuteIcons();

    }

}, { once: true });



// Clavier : navigation image (instantané, sans smooth)

document.addEventListener('keydown', function(e) {

    const imgContainer = e.target.closest('.images-scroll-container');

    if (imgContainer) {

        if (e.key === 'ArrowLeft') {

            e.preventDefault();

            imgContainer.scrollLeft -= imgContainer.clientWidth;

        } else if (e.key === 'ArrowRight') {

            e.preventDefault();

            imgContainer.scrollLeft += imgContainer.clientWidth;

        }

    }

});



// Sur mobile : le scroll-snap natif gère le swipe horizontal directement

// (pas de JS supplémentaire pour éviter la lourdeur)

</script>



<!-- Currency Toggle Button -->
<div id="currencyToggle" style="position: fixed; top: 90px; right: 15px; z-index: 998; background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.3); border-radius: 25px; padding: 8px 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); display: flex; align-items: center; gap: 8px; cursor: pointer; transition: all 0.3s ease;" onclick="toggleCurrency()">
    <span style="color: white; font-weight: 600; font-size: 16px;">Voir en</span>
    <span id="currentCurrency" style="color: white; font-weight: 600; font-size: 16px;">$</span>
    <i class="fas fa-exchange-alt" style="color: white; font-size: 14px;"></i>
</div>



<script>
// Taux de conversion depuis PHP
const tauxConversion = <?php echo $taux_actuel; ?>;

// Devise actuelle depuis localStorage ou FC par défaut
let currentCurrency = localStorage.getItem('currency') || 'FC';

function toggleCurrency() {
    currentCurrency = currentCurrency === 'FC' ? '$' : 'FC';
    // Sauvegarder dans localStorage
    localStorage.setItem('currency', currentCurrency);
    updateCurrencyDisplay();
    updateAllPrices();
}

function updateCurrencyDisplay() {
    const currencySpan = document.getElementById('currentCurrency');
    const voirEnSpan = currencySpan.previousElementSibling;
    
    if (currentCurrency === 'FC') {
        voirEnSpan.textContent = 'Voir en';
        currencySpan.textContent = '$';
    } else {
        voirEnSpan.textContent = 'Voir en';
        currencySpan.textContent = 'FC';
    }
}



function updateAllPrices() {
    document.querySelectorAll('.article-price').forEach(priceElement => {

        // Récupérer le prix original en FC depuis l'attribut data-original-price

        const originalPriceFC = parseFloat(priceElement.getAttribute('data-original-price'));

        if (!originalPriceFC) {

            // Si l'attribut n'existe pas, le créer avec le prix actuel en supposant qu'il est en FC

            const priceText = priceElement.textContent.trim();

            const priceMatch = priceText.match(/([\d\s,.]+)/);

            if (priceMatch) {

                const currentPrice = parseFloat(priceMatch[1].replace(/\s/g, '').replace(',', '.'));

                priceElement.setAttribute('data-original-price', currentPrice);

            }

        }

        

        const originalPrice = parseFloat(priceElement.getAttribute('data-original-price'));

        let convertedPrice = originalPrice;

        

        if (currentCurrency === '$') {

            convertedPrice = originalPrice / tauxConversion;

        }

        

        priceElement.innerHTML = `

            ${number_format(convertedPrice, 0, '.', ' ')} 

            <span class="fc">${currentCurrency}</span>

        `;

    });

}



// Fonction PHP number_format en JavaScript

function number_format(number, decimals, dec_point, thousands_sep) {

    number = (number + '').replace(/[^0-9+\-Ee.]/g, '');

    let n = !isFinite(+number) ? 0 : +number;

    let prec = !isFinite(+decimals) ? 0 : Math.abs(decimals);

    let sep = (typeof thousands_sep === 'undefined') ? ',' : thousands_sep;

    let dec = (typeof dec_point === 'undefined') ? '.' : dec_point;

    let s = '';

    let toFixedFix = function (n, prec) {

        let k = Math.pow(10, prec);

        return '' + Math.round(n * k) / k;

    };

    s = (prec ? toFixedFix(n, prec) : '' + Math.round(n)).split('.');

    if (thousands_sep) {

        let re = /(-?\d+)(\d{3})/;

        while (re.test(s[0])) {

            s[0] = s[0].replace(re, '$1' + thousands_sep + '$2');

        }

    }

    if ((s[1] || '').length < prec) {

        s[1] = s[1] || '';

        s[1] += new Array(prec - s[1].length + 1).join('0');

    }

    return s.join(dec);

}

// Initialiser la devise au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    updateCurrencyDisplay();
    updateAllPrices();
});

</script>



</body>

</html>