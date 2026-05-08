<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Outfit:wght@100..900&family=Playfair+Display:ital,wght@0,400..900;1,400..900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
    :root {
        --cream: #FCF9F2;
        --terracotta: #C96A4B;
        --terracotta-deep: #B25336;
        --terracotta-soft: #E2A88E;
        --anthracite: #2A2A2A;
        --anthracite-light: #3E3E3E;
        --sand-light: #F3EFE6;
        --border-soft: #EADDCB;
    }

    /* Global Typography */
    body {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: var(--anthracite);
        background-color: var(--cream);
    }

    /* Header */
    header {
        background: #fefefe;
        border-bottom: 1px solid var(--border-soft);
        position: fixed;
        width: 100%;
        top: 0;
        z-index: 1000;
        height: 80px;
        display: flex;
        align-items: center;
    }

    .header-container {
        width: 100%;
        max-width: 1280px;
        margin: 0 auto;
        padding: 0 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: relative;
    }

    .logo {
        cursor: pointer;
        flex-shrink: 0;
        font-family: 'Outfit', sans-serif;
        font-size: 1.8rem;
        font-weight: 900;
        letter-spacing: -0.05em;
        color: var(--anthracite);
        text-transform: uppercase;
        line-height: 1;
        transform: translateY(5px);
    }

    .logo span {
        color: var(--terracotta);
        font-weight: 300;
    }


    /* Hamburger Menu Button */
    .hamburger {
        display: none;
        flex-direction: column;
        cursor: pointer;
        padding: 8px;
        background: var(--terracotta);
        border-radius: 40px;
        transition: 0.3s;
        width: 44px;
        height: 44px;
        justify-content: center;
        align-items: center;
    }

    .hamburger:hover {
        background: var(--terracotta-deep);
        transform: scale(1.05);
    }

    .hamburger span {
        width: 20px;
        height: 2px;
        background: white;
        margin: 2px 0;
        transition: 0.3s;
        border-radius: 2px;
    }

    .hamburger.active span:nth-child(1) {
        transform: rotate(45deg) translate(4px, 4px);
    }

    .hamburger.active span:nth-child(2) {
        opacity: 0;
    }

    .hamburger.active span:nth-child(3) {
        transform: rotate(-45deg) translate(4px, -4px);
    }

    /* Mobile Menu Overlay */
    .mobile-menu {
        display: none;
        position: fixed;
        top: 80px;
        left: 0;
        width: 100%;
        background: white;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        padding: 1rem 0;
        z-index: 999;
        animation: slideDown 0.3s ease;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .mobile-menu.active {
        display: block;
    }

    .mobile-menu a {
        display: flex;
        align-items: center;
        padding: 1rem 2rem;
        text-decoration: none;
        color: var(--anthracite);
        font-size: 1.1rem;
        font-weight: 500;
        transition: 0.3s;
        border-bottom: 1px solid var(--sand-light);
    }

    .mobile-menu a:last-child {
        border-bottom: none;
    }

    .mobile-menu a:hover {
        background: var(--cream);
        color: var(--terracotta);
        padding-left: 2.5rem;
    }

    .mobile-menu a i {
        margin-right: 1rem;
        width: 24px;
        font-size: 1.2rem;
        text-align: center;
        color: var(--terracotta);
    }

    /* Responsive */
    @media (max-width: 768px) {
        header {
            height: 70px;
        }

        .hamburger {
            display: flex;
        }

        .header-container {
            padding: 0 1.5rem;
        }

        .logo {
            font-size: 1.4rem;
        }

        .mobile-menu {
            top: 70px;
            padding: 0.5rem 0;
        }

        .mobile-menu a {
            padding: 0.7rem 1.2rem;
            font-size: 0.85rem;
        }

        .mobile-menu a i {
            font-size: 0.9rem;
            width: 18px;
        }
    }

    /* Show hamburger on all screens for a consistent clean look if preferred, 
       but here we keep it as it was (mobile only or all) */
    @media (min-width: 769px) {
        .hamburger {
            display: flex;
        }
    }
</style>

<header>
    <div class="header-container">
        <div class="logo">
            <img src="multimedias/logo.png" alt="Wenze ya Kin" style="height: 100px; width: auto;">
        </div>
        
        <div class="header-actions" style="display: flex; align-items: center; gap: 1.5rem;">
            <div class="hamburger" onclick="toggleMenu()">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </div>
</header>

<!-- Mobile Menu -->
<div class="mobile-menu" id="mobileMenu">
    <a href="index.php" onclick="closeMenu()">
        <i class="fas fa-home"></i> Accueil
    </a>
    <a href="article.php" onclick="closeMenu()">
        <i class="fas fa-store"></i> Articles
    </a>
    <a href="panier.php" onclick="closeMenu()">
        <i class="fas fa-shopping-cart"></i> Panier
        <span id="cartCountMobile" style="background: #e74c3c; color: white; border-radius: 50%; padding: 2px 6px; font-size: 11px; margin-left: 5px;">0</span>
    </a>
</div>

<script>
    function toggleMenu() {
        const hamburger = document.querySelector('.hamburger');
        const mobileMenu = document.getElementById('mobileMenu');
        
        hamburger.classList.toggle('active');
        mobileMenu.classList.toggle('active');
    }

    function closeMenu() {
        const hamburger = document.querySelector('.hamburger');
        const mobileMenu = document.getElementById('mobileMenu');
        
        hamburger.classList.remove('active');
        mobileMenu.classList.remove('active');
    }

    // Close menu when clicking outside
    document.addEventListener('click', function(event) {
        const hamburger = document.querySelector('.hamburger');
        const mobileMenu = document.getElementById('mobileMenu');
        
        if (!hamburger.contains(event.target) && !mobileMenu.contains(event.target)) {
            closeMenu();
        }
    });

    // Update cart count
    function updateCartCount() {
        let cart = JSON.parse(localStorage.getItem('cart') || '[]');
        let count = cart.reduce((sum, item) => sum + item.quantite, 0);
        
        const cartCountMobile = document.getElementById('cartCountMobile');
        if (cartCountMobile) cartCountMobile.innerText = count;
        
        document.querySelectorAll('.cart-count').forEach(el => {
            el.innerText = count;
        });
    }

    // Admin Easter Egg (3 clics sur le logo) - SEULEMENT sur la page d'accueil
    let logoClicks = 0;
    let logoTimer;
    document.addEventListener('click', function(e) {
        // Vérifier si on est sur la page d'accueil
        if (window.location.pathname.endsWith('index.php') || window.location.pathname === '/' || window.location.pathname.endsWith('/wenzeyakin') || window.location.pathname.endsWith('/wenzeyakin/')) {
            if (e.target.closest('.logo') || e.target.closest('.footer-logo')) {
                logoClicks++;
                clearTimeout(logoTimer);
                
                if (logoClicks === 3) {
                    window.location.href = 'login.php';
                    return;
                }
                
                logoTimer = setTimeout(() => {
                    if (logoClicks === 1) {
                        window.location.href = 'index.php';
                    }
                    logoClicks = 0;
                }, 300);
            }
        }
    });
    
    // Initial cart count update
    updateCartCount();
</script>