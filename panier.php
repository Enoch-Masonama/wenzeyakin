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


// Récupérer les médias et descriptions des articles
$articles_query = "SELECT a.id_article, a.description, i.url as image_url FROM article a LEFT JOIN multimedia i ON a.id_article = i.id_article ORDER BY a.id_article, i.id_multimedia";
$articles_result = $conn->query($articles_query);

$article_multimedia = [];
$article_descriptions = [];
while ($row = $articles_result->fetch_assoc()) {
    $id_article = $row['id_article'];
    
    if (!isset($article_descriptions[$id_article])) {
        $article_descriptions[$id_article] = $row['description'];
    }
    
    if (!isset($article_multimedia[$id_article])) {
        $article_multimedia[$id_article] = [];
    }
    if ($row['image_url']) {
        $article_multimedia[$id_article][] = $row['image_url'];
    }
}

// Récupérer les articles du panier depuis localStorage (via JavaScript)
// On va passer les données des articles en PHP pour récupérer leur monnaie
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Panier - Wenze ya Kin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--cream);
            min-height: 100vh;
            margin: 0;
            padding: 0;
            color: var(--anthracite);
        }

        h1, h2, h3, .page-title, .summary-title {
            font-family: 'Outfit', sans-serif;
        }

        /* Main content */
        .main-content {
            margin-top: 80px;
            padding: 4rem 1rem;
            min-height: calc(100vh - 80px);
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--anthracite);
            margin-bottom: 3rem;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: -0.02em;
        }

        /* Currency toggle */
        .currency-toggle {
            display: flex;
            justify-content: center;
            margin-bottom: 3rem;
        }

        .toggle-container {
            background: white;
            border-radius: 100px;
            padding: 6px;
            display: flex;
            gap: 5px;
            border: 1px solid var(--border-soft);
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }

        .toggle-btn {
            padding: 10px 24px;
            border: none;
            border-radius: 100px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 700;
            transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: transparent;
            color: var(--anthracite-light);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .toggle-btn.active {
            background: var(--terracotta);
            color: white;
            box-shadow: 0 4px 12px rgba(201, 106, 75, 0.3);
        }

        /* Cart layout */
        .cart-layout {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 2.5rem;
            align-items: start;
        }

        /* Cart items */
        .cart-items {
            background: white;
            border-radius: 30px;
            border: 1px solid var(--border-soft);
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.03);
        }

        .cart-item {
            display: flex;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid var(--sand-light);
            gap: 2rem;
            transition: 0.3s;
        }

        .cart-item:hover {
            background: var(--cream);
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-images {
            flex: 0 0 150px;
            width: 150px;
            height: 150px;
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            background: var(--sand-light);
        }

        .item-images-scroll {
            width: 100%;
            height: 100%;
            overflow-x: auto;
            overflow-y: hidden;
            display: flex;
            scroll-snap-type: x mandatory;
            scrollbar-width: none; /* Firefox */
        }

        .item-images-scroll::-webkit-scrollbar {
            display: none; /* Chrome/Safari */
        }

        .img-nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 32px;
            height: 32px;
            background: rgba(0, 0, 0, 0.4);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 5;
            border: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            opacity: 1; /* Always visible on mobile if not hidden */
        }

        .img-nav-btn.hidden {
            opacity: 0 !important;
            pointer-events: none !important;
            transform: translateY(-50%) scale(0.5);
        }

        @media (min-width: 1024px) {
            .img-nav-btn {
                opacity: 0;
                pointer-events: none;
            }
            .item-images:hover .img-nav-btn:not(.hidden) {
                opacity: 1;
                pointer-events: auto;
            }
        }

        .img-nav-btn.left {
            left: 8px;
        }

        .img-nav-btn.right {
            right: 8px;
        }

        .img-nav-btn:hover {
            background: rgba(0, 0, 0, 0.4);
            transform: translateY(-50%) scale(1.1);
        }

        .images-wrapper {
            display: flex;
            min-width: 100%;
            height: 100%;
        }

        .item-image {
            flex: 0 0 100%;
            width: 100%;
            height: 100%;
            object-fit: cover;
            scroll-snap-align: start;
        }

        .item-details {
            flex: 1;
        }

        .item-name {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--anthracite);
            margin-bottom: 0.5rem;
            letter-spacing: -0.01em;
        }

        .item-price {
            font-size: 1.1rem;
            color: var(--terracotta);
            font-weight: 700;
            margin-bottom: 0.2rem;
        }

        .item-currency {
            font-size: 0.85rem;
            color: var(--anthracite-light);
            opacity: 0.7;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            border: 1px solid var(--border-soft);
            border-radius: 12px;
            overflow: hidden;
        }

        .qty-btn {
            width: 32px;
            height: 32px;
            border: none;
            background: transparent;
            color: var(--anthracite);
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 700;
            transition: 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .qty-btn:hover {
            background: var(--sand-light);
        }

        .qty-input {
            width: 45px;
            border: none;
            background: transparent;
            text-align: center;
            font-size: 1rem;
            font-weight: 800;
            color: var(--anthracite);
            -moz-appearance: textfield;
        }

        .qty-input::-webkit-outer-spin-button,
        .qty-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .delete-btn {
            background: transparent;
            color: #EF4444;
            border: none;
            width: 44px;
            height: 44px;
            border-radius: 15px;
            cursor: pointer;
            font-size: 1.1rem;
            transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .delete-btn:hover {
            background: #EF4444;
            color: white;
            transform: rotate(8deg) scale(1.1);
        }

        /* Summary section */
        .summary {
            background: white;
            border-radius: 30px;
            border: 1px solid var(--border-soft);
            padding: 2.5rem;
            box-shadow: 0 20px 50px rgba(0,0,0,0.04);
            position: sticky;
            top: 100px;
        }

        .summary-title {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--anthracite);
            margin-bottom: 2rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-align: center;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid var(--sand-light);
        }

        .summary-row:last-of-type {
            border-bottom: none;
        }

        .summary-label {
            font-size: 0.95rem;
            color: var(--anthracite-light);
            font-weight: 500;
        }

        .summary-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--anthracite);
        }

        .summary-total {
            margin-top: 1rem;
        }

        .summary-total .summary-label {
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--anthracite);
        }

        .summary-total .summary-value {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--terracotta);
        }

        .order-btn {
            width: 100%;
            background: var(--terracotta);
            color: white;
            border: none;
            padding: 1.25rem;
            border-radius: 20px;
            font-size: 1.1rem;
            font-weight: 800;
            cursor: pointer;
            transition: 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            box-shadow: 0 10px 25px rgba(201, 106, 75, 0.3);
        }

        .order-btn:hover {
            background: var(--terracotta-deep);
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(201, 106, 75, 0.4);
        }

        /* Empty cart */
        .empty-cart {
            text-align: center;
            padding: 5rem 2rem;
            background: white;
            border-radius: 40px;
            border: 1px solid var(--border-soft);
        }

        .empty-cart i {
            font-size: 5rem;
            color: var(--sand-light);
            margin-bottom: 2rem;
        }

        .empty-cart h2 {
            font-size: 2rem;
            font-weight: 900;
            margin-bottom: 1rem;
        }

        .empty-cart a {
            display: inline-block;
            background: var(--terracotta);
            color: white;
            padding: 1rem 2.5rem;
            border-radius: 100px;
            text-decoration: none;
            font-weight: 800;
            margin-top: 2rem;
            transition: 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Responsive Improvements */
        @media (max-width: 992px) {
            .cart-layout {
                grid-template-columns: 1fr;
            }
            .summary {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-top: 70px;
                padding: 2rem 1rem;
            }
            
            .page-title {
                font-size: 1.4rem;
            }

            .toggle-btn {
                padding: 8px 16px;
                font-size: 0.8rem;
            }

            .cart-item {
                flex-direction: column;
                align-items: stretch;
                gap: 1rem;
                position: relative;
                padding: 1rem;
            }

            .item-images {
                flex: none;
                width: 100%;
                height: 200px;
                border-radius: 20px;
            }

            .item-details {
                text-align: center;
            }

            .item-name {
                font-size: 1rem;
            }

            .item-price {
                font-size: 0.95rem;
            }

            .item-description {
                font-size: 0.8rem !important;
            }

            .quantity-controls {
                justify-content: center;
                margin: 0.5rem auto;
                max-width: 160px;
            }

            .qty-btn {
                width: 28px;
                height: 28px;
                font-size: 14px;
            }

            .qty-input {
                width: 35px;
                font-size: 0.85rem;
            }

            .delete-btn {
                font-size: 0.85rem;
                width: 36px;
                height: 36px;
                position: absolute;
                top: 10px;
                right: 10px;
                z-index: 10;
                background: rgba(255, 255, 255, 0.8);
                backdrop-filter: blur(4px);
                border-radius: 10px;
                box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            }

            .summary {
                padding: 1.5rem;
            }

            .summary-title {
                font-size: 1.1rem;
                margin-bottom: 1.5rem;
            }

            .summary-label {
                font-size: 0.8rem;
            }

            .summary-value {
                font-size: 0.9rem;
            }

            .summary-total .summary-label {
                font-size: 0.95rem;
            }

            .summary-total .summary-value {
                font-size: 1.2rem;
            }

            .order-btn {
                padding: 1rem;
                font-size: 1rem;
                border-radius: 15px;
            }
        }


    </style>
</head>
<body>

<?php include 'header.php'; ?>

<div class="main-content">
    <div class="container">
        <h1 class="page-title">Mon Panier</h1>

        <!-- Currency toggle -->
        <div class="currency-toggle">
            <div class="toggle-container">
                <button class="toggle-btn active" id="btnFC" onclick="setCurrency('FC')">
                    Voir en FC
                </button>
                <button class="toggle-btn" id="btnUSD" onclick="setCurrency('$')">
                    Voir en $
                </button>
            </div>
        </div>

        <!-- Cart content -->
        <div id="cartContent">
            <div class="loading">
                <i class="fas fa-spinner"></i>
            </div>
        </div>
    </div>
</div>

<script src="js/panier.js"></script>
<script>
    // Taux de conversion depuis PHP
    const tauxConversion = <?php echo $taux_actuel; ?>;
    
    // Médias des articles depuis PHP
    const articleMultimedia = <?php echo json_encode($article_multimedia); ?>;
    
    // Descriptions des articles depuis PHP
    const articleDescriptions = <?php echo json_encode($article_descriptions); ?>;
    
    // Devise actuelle
    let currentCurrency = localStorage.getItem('currency') || 'FC';
    
    // Initialiser le toggle
    function initCurrencyToggle() {
        document.getElementById('btnFC').classList.remove('active');
        document.getElementById('btnUSD').classList.remove('active');
        
        if (currentCurrency === 'FC') {
            document.getElementById('btnFC').classList.add('active');
        } else {
            document.getElementById('btnUSD').classList.add('active');
        }
    }
    
    // Changer la devise
    function setCurrency(currency) {
        currentCurrency = currency;
        localStorage.setItem('currency', currency);
        initCurrencyToggle();
        renderCart();
    }
    
    // Formater un prix selon la devise
    function formatPrice(price, originalCurrency) {
        let convertedPrice = price;
        let displayCurrency = originalCurrency;
        
        if (currentCurrency === '$' && originalCurrency === 'FC') {
            // Convertir FC en $
            convertedPrice = price / tauxConversion;
            displayCurrency = '$';
        } else if (currentCurrency === 'FC' && originalCurrency === '$') {
            // Convertir $ en FC
            convertedPrice = price * tauxConversion;
            displayCurrency = 'FC';
        } else {
            displayCurrency = originalCurrency;
        }
        
        // Formater le nombre
        if (displayCurrency === 'FC') {
            return Math.round(convertedPrice).toLocaleString('fr-FR') + ' FC';
        } else {
            return convertedPrice.toFixed(2) + ' $';
        }
    }
    
    // Rendre le panier
    function renderCart() {
        const cartContent = document.getElementById('cartContent');
        const cart = JSON.parse(localStorage.getItem('cart') || '[]');
        
        if (cart.length === 0) {
            cartContent.innerHTML = `
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h2>Votre panier est vide</h2>
                    <p>Ajoutez des articles pour commencer vos achats.</p>
                    <a href="article.php">Voir les articles</a>
                </div>
            `;
            updateCartCount();
            return;
        }
        
        // Calculer le total (tous les prix sont en FC)
        let totalHT_FC = 0;
        
        cart.forEach(item => {
            totalHT_FC += item.prix_unitaire * item.quantite;
        });
        
        // Convertir dans la devise actuelle pour l'affichage
        let totalHT = currentCurrency === 'FC' ? totalHT_FC : totalHT_FC / tauxConversion;
        
        const tva = totalHT * 0.16;
        const ttc = totalHT + tva;
        
        // Générer le HTML
        let itemsHTML = cart.map(item => {
            // Récupérer les médias de l'article ou utiliser le placeholder
            const medias = articleMultimedia[item.id_article] || [];
            const displayImages = medias.length > 0 ? medias : ['multimedias/placeholder.png'];
            
            // Générer les images/vidéos
            const imagesHTML = displayImages.map((img, index) => {
                const extension = img.split('.').pop().toLowerCase();
                const videoExtensions = ['mp4', 'webm', 'ogg', 'mov'];
                const audioExtensions = ['mp3', 'wav', 'pm3'];
                
                if (videoExtensions.includes(extension)) {
                    return `<video src="${img}" class="item-image" autoplay loop muted playsinline style="object-fit: cover;"></video>`;
                } else if (audioExtensions.includes(extension)) {
                    return `<div class="item-image" style="display: flex; flex-direction: column; align-items: center; justify-content: center; background: #f0f0f0;">
                                <i class="fas fa-music" style="font-size: 32px; color: var(--terracotta); margin-bottom: 5px;"></i>
                                <audio src="${img}" loop></audio>
                            </div>`;
                } else {
                    return `<img src="${img}" alt="${item.nom_article} - Image ${index + 1}" class="item-image">`;
                }
            }).join('');
            
            // Générer les indicateurs si plusieurs images
            const indicatorsHTML = displayImages.length > 1 ? 
                displayImages.map((_, index) => 
                    `<div class="indicator ${index === 0 ? 'active' : ''}" data-index="${index}"></div>`
                ).join('') : '';
            
            return `
            <div class="cart-item" data-id="${item.id_article}">
                <div class="item-images">
                    <div class="item-images-scroll">
                        <div class="images-wrapper">
                            ${imagesHTML}
                        </div>
                    </div>
                    ${displayImages.length > 1 ? `
                    <div class="img-nav-btn left hidden" onclick="scrollCartItem(${item.id_article}, -1)">
                        <i class="fas fa-chevron-left"></i>
                    </div>
                    <div class="img-nav-btn right" onclick="scrollCartItem(${item.id_article}, 1)">
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    ` : ''}
                    <div class="image-indicators">
                        ${indicatorsHTML}
                    </div>
                </div>
                <div class="item-details">
                    <h3 class="item-name">${item.nom_article}</h3>
                    <p class="item-description" style="font-size: 0.9rem; color: var(--anthracite-light); margin-bottom: 0.5rem; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">${articleDescriptions[item.id_article] || ''}</p>
                    <div class="item-price">${formatPrice(item.prix_unitaire, 'FC')}</div>
                </div>
                <div class="quantity-controls">
                    <button class="qty-btn" onclick="updateQuantity(${item.id_article}, -1)">-</button>
                    <input type="number" class="qty-input" value="${item.quantite}" min="1" max="99"
                           onchange="setQuantity(${item.id_article}, this.value)">
                    <button class="qty-btn" onclick="updateQuantity(${item.id_article}, 1)">+</button>
                </div>
                <button class="delete-btn" onclick="removeFromCart(${item.id_article})">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `}).join('');
        
        let summaryHTML = `
            <div class="summary-row">
                <span class="summary-label">Sous-total HT</span>
                <span class="summary-value">${formatPrice(totalHT, currentCurrency)}</span>
            </div>
            <div class="summary-row">
                <span class="summary-label">TVA (16%)</span>
                <span class="summary-value">${formatPrice(tva, currentCurrency)}</span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Livraison</span>
                <span class="summary-value">Gratuit</span>
            </div>
            <div class="summary-row summary-total">
                <span class="summary-label">TTC</span>
                <span class="summary-value">${formatPrice(ttc, currentCurrency)}</span>
            </div>
            <button class="order-btn" onclick="window.location.href='commande.php'">
                <i class="fas fa-store"></i> Commander
            </button>
        `;
        
        cartContent.innerHTML = `
            <div class="cart-layout">
                <div class="cart-items">
                    ${itemsHTML}
                </div>
                <div class="summary">
                    <h2 class="summary-title">Récapitulatif</h2>
                    ${summaryHTML}
                </div>
            </div>
        `;
        
        updateCartCount();
        
        // Gestion du scroll horizontal pour les images multiples
        document.querySelectorAll('.item-images').forEach(wrapper => {
            const container = wrapper.querySelector('.item-images-scroll');
            if (!container) return;

            const images = container.querySelectorAll('.item-image');
            const indicators = wrapper.querySelector('.image-indicators');
            
            if (images.length > 1) {
                const updateArrows = () => {
                    const leftBtn = wrapper.querySelector('.img-nav-btn.left');
                    const rightBtn = wrapper.querySelector('.img-nav-btn.right');
                    
                    if (leftBtn && rightBtn) {
                        const scrollLeft = container.scrollLeft;
                        const maxScroll = container.scrollWidth - container.clientWidth;
                        
                        if (scrollLeft <= 10) {
                            leftBtn.classList.add('hidden');
                        } else {
                            leftBtn.classList.remove('hidden');
                        }
                        
                        if (scrollLeft >= maxScroll - 10) {
                            rightBtn.classList.add('hidden');
                        } else {
                            rightBtn.classList.remove('hidden');
                        }
                    }
                };

                container.addEventListener('scroll', updateArrows);
                setTimeout(updateArrows, 100);

                // Clic sur les indicateurs
                if (indicators) {
                    indicators.querySelectorAll('.indicator').forEach((indicator, index) => {
                        indicator.addEventListener('click', () => {
                            const imageWidth = container.clientWidth;
                            container.scrollTo({
                                left: index * imageWidth,
                                behavior: 'smooth'
                            });
                        });
                    });
                }
            }
        });
    }

    // Naviguer entre les images du panier
    function scrollCartItem(articleId, direction) {
        const container = document.querySelector(`.cart-item[data-id="${articleId}"] .item-images-scroll`);
        if (container) {
            const width = container.clientWidth;
            container.scrollBy({
                left: direction * width,
                behavior: 'smooth'
            });
        }
    }
    
    // Mettre à jour la quantité
    function updateQuantity(articleId, change) {
        const cart = JSON.parse(localStorage.getItem('cart') || '[]');
        const item = cart.find(i => i.id_article === articleId);
        
        if (item) {
            item.quantite += change;
            if (item.quantite < 1) {
                item.quantite = 1;
            }
            if (item.quantite > 99) {
                item.quantite = 99;
            }
            localStorage.setItem('cart', JSON.stringify(cart));
            renderCart();
        }
    }
    
    // Définir une quantité spécifique
    function setQuantity(articleId, value) {
        const cart = JSON.parse(localStorage.getItem('cart') || '[]');
        const item = cart.find(i => i.id_article === articleId);
        
        if (item) {
            let qty = parseInt(value);
            if (isNaN(qty) || qty < 1) {
                qty = 1;
            }
            if (qty > 99) {
                qty = 99;
            }
            item.quantite = qty;
            localStorage.setItem('cart', JSON.stringify(cart));
            renderCart();
        }
    }
    
    // Supprimer du panier
    function removeFromCart(articleId) {
        if (confirm('Êtes-vous sûr de vouloir supprimer cet article du panier ?')) {
            const cart = JSON.parse(localStorage.getItem('cart') || '[]');
            const newCart = cart.filter(i => i.id_article !== articleId);
            localStorage.setItem('cart', JSON.stringify(newCart));
            renderCart();
        }
    }
    
    // Mettre à jour le compteur du panier
    function updateCartCount() {
        const cart = JSON.parse(localStorage.getItem('cart') || '[]');
        const count = cart.reduce((sum, item) => sum + item.quantite, 0);
        const cartCountMobile = document.getElementById('cartCountMobile');
        if (cartCountMobile) cartCountMobile.innerText = count;
    }
    
    // Initialisation
    initCurrencyToggle();
    renderCart();

    // Débloquer l'autoplay au premier clic
    document.addEventListener('click', function() {
        document.querySelectorAll('video').forEach(v => {
            if (v.paused) v.play().catch(e => {});
        });
    }, { once: true });
</script>

</body>
</html>
