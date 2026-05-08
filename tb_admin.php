<?php
require_once 'db.php';
session_start();

// Vérifier si l'utilisateur est connecté et a le rôle admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Récupérer le taux de change depuis la table configuration
$taux_actuel = 1250; // Valeur par défaut
try {
    $result = $conn->query("SELECT valeur FROM configuration WHERE intitule = 'Taux de change' LIMIT 1");
    if ($result && $row = $result->fetch_assoc()) {
        $taux_actuel = (int)$row['valeur'];
    }
} catch (Exception $e) {
    $taux_actuel = 1250; // Valeur par défaut en cas d'erreur
}

// --- HANDLERS PHP ---

// 1. Ajouter un nouvel article
if (isset($_POST['add_article'])) {
    $nom = $_POST['nom_article'] ?? '';
    $description = $_POST['description'] ?? '';
    $prix = $_POST['prix_unitaire'] ?? 0;
    
    if ($nom && $prix > 0) {
        try {
            $stmt = $conn->prepare("INSERT INTO article (nom_article, description, prix_unitaire) VALUES (?, ?, ?)");
            $stmt->execute([$nom, $description, $prix]);
            header('Location: tb_admin.php?section=articles');
            exit();
        } catch (Exception $e) {
            // Erreur silencieuse pour le moment
        }
    }
}

// 1.5. Basculer le statut d'un article
if (isset($_POST['toggle_article_status'])) {
    // Forcer le content-type JSON
    header('Content-Type: application/json');
    
    $article_id = (int)$_POST['id_article'];
    $new_status = $_POST['new_status'] === 'actif' ? 'actif' : 'inactif';
    
    try {
        $stmt = $conn->prepare("UPDATE article SET statut = ? WHERE id_article = ?");
        $stmt->execute([$new_status, $article_id]);
        echo json_encode(['success' => true, 'new_status' => $new_status]);
        exit();
    } catch (Exception $e) {
        error_log("Erreur toggle status: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour du statut']);
        exit();
    }
}

// 2. Modifier le taux de change
if (isset($_POST['update_rate'])) {
    $new_rate = (int)$_POST['taux'];
    
    // Mettre à jour la table configuration
    $stmt = $conn->prepare("UPDATE configuration SET valeur = ? WHERE intitule = 'Taux de change'");
    $stmt->bind_param('i', $new_rate);
    
    if ($stmt->execute()) {
        header('Location: tb_admin.php?section=settings&success=1');
    } else {
        header('Location: tb_admin.php?section=settings&error=1');
    }
    exit();
}

// 2. Attribuer une livraison
if (isset($_POST['assign_delivery'])) {
    $cmd_id = (int)$_POST['id_commande'];
    $livreur_id = (int)$_POST['id_livreur'];
    if($livreur_id > 0) {
        // Vérifier si une livraison existe déjà
        $check = $conn->query("SELECT id_livraison FROM livraison WHERE id_commande = $cmd_id");
        if ($check->num_rows > 0) {
            // Mettre à jour le livreur et le statut à "Expédiée"
            $conn->query("UPDATE livraison SET id_utilisateur = $livreur_id, statut = 'Expédiée' WHERE id_commande = $cmd_id");
        } else {
            // Créer la livraison avec statut "Expédiée"
            $conn->query("INSERT INTO livraison (id_commande, id_utilisateur, statut) VALUES ($cmd_id, $livreur_id, 'Expédiée')");
        }
        // Mettre à jour le statut de la commande à "En cours"
        $conn->query("UPDATE commande SET statut = 'En cours' WHERE id_commande = $cmd_id");
    }
    header('Location: tb_admin.php?section=orders');
    exit();
}

// 3. Ajouter un livreur
if (isset($_POST['add_livreur'])) {
    $nom = $conn->real_escape_string($_POST['nom']);
    $postnom = $conn->real_escape_string($_POST['postnom']);
    $prenom = $conn->real_escape_string($_POST['prenom']);
    $phone = $conn->real_escape_string($_POST['telephone']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $conn->query("INSERT INTO utilisateur (nom, postnom, prenom, telephone, motdepasse, role, statut) VALUES ('$nom', '$postnom', '$prenom', '$phone', '$pass', 'livreur', 'actif')");
    header('Location: tb_admin.php?section=delivery');
    exit();
}

// 4. Changer statut commande (uniquement annulation)
if (isset($_POST['update_status'])) {
    $cmd_id = (int)$_POST['id_commande'];
    $new_status = $conn->real_escape_string($_POST['new_status']);
    
    if($new_status == 'Annulée') {
        // Mettre à jour le statut de la commande
        $conn->query("UPDATE commande SET statut = 'Annulée' WHERE id_commande = $cmd_id");
        
        // Mettre à jour le statut de la livraison correspondante
        $conn->query("UPDATE livraison SET statut = 'Annulée' WHERE id_commande = $cmd_id");
    }
    
    header('Location: tb_admin.php?section=orders');
    exit();
}

// 5. Récupérer facture
if (isset($_POST['get_facture'])) {
    $commande_id = (int)$_POST['commande_id'];
    
    // Récupérer le chemin de la facture
    $stmt = $conn->prepare("SELECT pdf_path FROM facture WHERE id_commande = ?");
    $stmt->bind_param('i', $commande_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $facture = $result->fetch_assoc();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'pdf_path' => $facture['pdf_path']]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Facture non trouvée']);
    }
    exit();
}

// 5. Modifier statut livreur
if (isset($_POST['toggle_livreur_status'])) {
    $id_u = (int)$_POST['id_utilisateur'];
    $new_statut = $_POST['new_statut_select'] ?? ($_POST['new_statut'] === 'actif' ? 'inactif' : 'actif');
    $conn->query("UPDATE utilisateur SET statut = '$new_statut' WHERE id_utilisateur = $id_u");
    header('Location: tb_admin.php?section=delivery');
    exit();
}

// --- DATA FETCHING ---

// Statistiques rapides
$stats = [
    'total_orders' => $conn->query("SELECT COUNT(*) FROM commande")->fetch_row()[0],
    'unassigned_orders' => $conn->query("SELECT COUNT(*) FROM commande c LEFT JOIN livraison l ON c.id_commande = l.id_commande WHERE l.id_utilisateur IS NULL")->fetch_row()[0],
    'active_articles' => $conn->query("SELECT COUNT(*) FROM article")->fetch_row()[0],
    'active_deliverers' => $conn->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'livreur' AND statut = 'actif'")->fetch_row()[0],
    'total_revenue' => $conn->query("SELECT SUM(cc.quantite * cc.prix_unitaire) FROM contenu_commande cc JOIN commande c ON cc.id_commande = c.id_commande WHERE c.statut = 'livrée'")->fetch_row()[0] ?? 0
];

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Wenze ya Kin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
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
            --success: #27AE60;
            --warning: #F2994A;
            --error: #EB5757;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--cream);
            color: var(--anthracite);
            min-height: 100vh;
            display: flex;
            overflow-x: hidden;
        }

        /* Navigation Sidebar */
        .sidebar {
            width: 280px;
            background: white;
            border-right: 1px solid var(--border-soft);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            display: flex;
            flex-direction: column;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .sidebar-header {
            padding: 2rem 2rem;
            border-bottom: 1px solid var(--sand-light);
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }

        .close-sidebar {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--anthracite-light);
            cursor: pointer;
            position: absolute;
            right: 2rem;
            top: 50%;
            transform: translateY(-50%);
        }

        @media (max-width: 768px) {
            .close-sidebar { 
                display: none; 
            }
        }

        @media (max-width: 768px) {
            .close-sidebar { display: block; }
        }

        .logo {
            cursor: pointer;
            flex-shrink: 0;
            text-decoration: none;
            transform: translateY(5px);
        }

        .logo img {
            height: 150px;
            width: auto;
        }

        .nav-links {
            padding: 0.0017rem 1rem;
            flex: 1;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            text-decoration: none;
            color: var(--anthracite-light);
            font-weight: 600;
            border-radius: 16px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .nav-item:hover, .nav-item.active {
            background: var(--sand-light);
            color: var(--terracotta);
        }

        .nav-item i {
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
        }

        .sidebar-footer {
            padding: 2rem;
            border-top: 1px solid var(--sand-light);
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: var(--error);
            text-decoration: none;
            font-weight: 700;
            font-size: 0.95rem;
        }

        /* Main Content Area */
        .main-container {
            margin-left: 280px;
            flex: 1;
            padding: 3rem;
            max-width: 1600px;
            background-color: var(--cream);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3rem;
        }

        .page-title h1 {
            font-family: 'Outfit', sans-serif;
            font-size: 2.5rem;
            font-weight: 900;
            letter-spacing: -0.02em;
        }

        .page-title p {
            color: var(--anthracite-light);
            opacity: 0.7;
            margin-top: 0.5rem;
        }

        /* Bento Grid Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 24px;
            border: 1px solid var(--border-soft);
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 900;
            color: var(--anthracite);
            margin-bottom: 0.3rem;
        }

        .stat-label {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--anthracite-light);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            opacity: 0.6;
        }

        /* Sections / Tabs */
        .admin-section {
            display: none;
            animation: fadeIn 0.5s ease;
        }

        .admin-section.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Tables */
        .data-card {
            background: white;
            border-radius: 32px;
            border: 1px solid var(--border-soft);
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .card-header {
            padding: 2rem;
            border-bottom: 1px solid var(--sand-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h2 {
            font-family: 'Outfit', sans-serif;
            font-size: 1.5rem;
            font-weight: 800;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        
        /* Largeurs fixes pour les colonnes de la table articles */
        #section-articles table th:nth-child(1),
        #section-articles table td:nth-child(1) {
            width: 100px; /* Multimedia - +20px */
            text-align: center;
        }
        
        #section-articles table th:nth-child(2),
        #section-articles table td:nth-child(2) {
            width: 200px; /* Désignation */
        }
        
        #section-articles table th:nth-child(3),
        #section-articles table td:nth-child(3) {
            width: 180px; /* Description - -70px */
            max-width: 180px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        #section-articles table th:nth-child(4),
        #section-articles table td:nth-child(4) {
            width: 150px; /* Prix - +30px */
            text-align: right;
            font-weight: 600;
        }
        
        #section-articles table th:nth-child(5),
        #section-articles table td:nth-child(5) {
            width: 180px; /* Actions */
            text-align: center;
        }
        
        /* Largeurs fixes pour les colonnes de la table commandes */
        #section-orders table th:nth-child(1),
        #section-orders table td:nth-child(1) {
            width: 80px; /* Référence - -40px */
            text-align: left;
            font-weight: 700;
        }
        
        #section-orders table th:nth-child(2),
        #section-orders table td:nth-child(2) {
            width: 120px; /* Livreur - -80px */
        }
        
        #section-orders table th:nth-child(3),
        #section-orders table td:nth-child(3) {
            width: 100px; /* Statut +20px */
            text-align: center;
        }
        
        #section-orders table th:nth-child(4),
        #section-orders table td:nth-child(4) {
            width: 25px; /* QR -15px */
            text-align: center;
        }
        
        #section-orders table th:nth-child(5),
        #section-orders table td:nth-child(5) {
            width: 60px; /* Facture - -20px */
            text-align: center;
        }
        
        #section-orders table th:nth-child(6),
        #section-orders table td:nth-child(6) {
            width: 80px; /* Contenu - -20px */
            text-align: center;
        }
        
        
        th {
            background: var(--sand-light);
            padding: 1.2rem 2rem;
            text-align: left;
            font-size: 0.85rem;
            font-weight: 800;
            color: var(--anthracite-light);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        td {
            padding: 1.2rem 2rem;
            border-bottom: 1px solid var(--sand-light);
            font-size: 0.95rem;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .status-badge {
            padding: 0.4rem 1rem;
            border-radius: 100px;
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
        }

        .status-pending { background: #FFF9E6; color: #D4A017; }
        .status-active { background: #E6FFF1; color: #27AE60; }
        .status-error { background: #FFF1F0; color: #EB5757; }
        
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-active {
            background: var(--success);
            color: white;
        }
        
        .status-inactive {
            background: var(--anthracite-light);
            color: white;
        }

        /* Forms / Modals */
        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 14px;
            font-weight: 700;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            font-family: inherit;
        }

        .btn-primary {
            background: var(--terracotta);
            color: white;
        }

        .btn-primary:hover {
            background: var(--terracotta-deep);
            transform: translateY(-2px);
        }

        /* Modals */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(42, 42, 42, 0.6);
            backdrop-filter: blur(8px);
            z-index: 2000;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            padding: 3rem;
            border-radius: 32px;
            width: 100%;
            max-width: 800px;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 30px 60px rgba(0,0,0,0.2);
            animation: modalIn 0.4s cubic-bezier(0.17, 0.67, 0.83, 0.67);
        }

        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 700;
            font-size: 0.85rem;
            color: var(--anthracite-light);
            text-transform: uppercase;
        }

        .form-group input {
            width: 100%;
            padding: 1rem;
            border-radius: 12px;
            border: 1px solid var(--border-soft);
            font-family: inherit;
            outline: none;
            transition: 0.3s;
        }

        .form-group input:focus {
            border-color: var(--terracotta);
            box-shadow: 0 0 0 4px rgba(201, 106, 75, 0.05);
        }

        /* Order details (from tb_livreur) */
        .order-details {
            text-align: left;
            background: var(--cream);
            padding: 1.5rem;
            border-radius: 24px;
            border: 1px solid var(--border-soft);
        }

        .order-details p {
            color: var(--anthracite-light);
            margin: 0.8rem 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            font-size: 0.95rem;
        }
            
        .order-details p strong {
            color: var(--anthracite);
            font-size: 0.9rem;
        }

        .order-details table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 2rem;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid var(--border-soft);
        }

        .order-details th, .order-details td {
            padding: 1.2rem;
            text-align: left;
        }

        .order-details th {
            background: var(--sand-light);
            color: var(--anthracite);
            font-weight: 700;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .order-details td {
            background: white;
            border-bottom: 1px solid var(--sand-light);
            font-size: 0.95rem;
            border-top: none;
            border-left: none;
            border-right: none;
        }

        .order-details tr:last-child td {
            border-bottom: none;
        }

        .order-details .total {
            margin-top: 2rem;
            padding: 1.5rem;
            background: white;
            border-radius: 16px;
            border: 2px solid var(--terracotta-soft);
        }
            
        .order-details .total p {
            font-size: 1.2rem;
            color: var(--terracotta);
            font-weight: 700;
            border: none;
            margin: 0;
            padding-bottom: 0;
        }

        .mobile-header {
            display: none;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                width: 80px;
            }
            .sidebar .logo span, .sidebar .nav-item span {
                display: none;
            }
            .main-container {
                margin-left: 80px;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .main-container {
                padding: 1.5rem;
            }
            .sidebar {
                transform: translateX(-100%);
                width: 280px !important;
                visibility: hidden;
            }
            .sidebar.active {
                transform: translateX(0);
                visibility: visible;
                box-shadow: 20px 0 50px rgba(0,0,0,0.1);
            }
            .sidebar.active span { display: inline; }
            .main-container { margin-left: 0; padding: 1.5rem; }
            
            .sidebar {
                font-size: 0.75rem;
            }
            
            .sidebar .logo img {
                height: 70px;
            }
            
            .sidebar .nav-item {
                font-size: 0.7rem;
                padding: 0.7rem 0.9rem;
            }
            
            .sidebar .nav-item i {
                font-size: 0.9rem;
            }
            
            .sidebar .logout-btn {
                font-size: 0.65rem;
            }
            
            #section-delivery .page-header {
                justify-content: flex-end !important;
            }
            
            .modal-content {
                max-width: 95vw;
                max-height: 90vh;
                padding: 1rem;
                margin: 1rem;
                overflow-y: auto;
            }
            
            .order-details {
                font-size: 0.75rem !important;
            }
            
            .order-details p {
                font-size: 0.7rem !important;
            }
            
            .order-details p strong {
                font-size: 0.65rem !important;
            }
            
            .order-details table {
                font-size: 0.7rem !important;
            }
            
            .order-details th, .order-details td {
                font-size: 0.65rem !important;
                padding: 0.6rem !important;
            }
            
            #contenu-title {
                font-size: 1rem !important;
            }
            
            /* Correction pour l'affichage du statut sur mobile */
            td[data-label="Statut"] span {
                display: inline-block !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
                text-align: left !important;
            }
            
                        
            #modal-livreur h2 {
                font-size: 1rem !important;
            }
            
            #modal-livreur .form-group label {
                font-size: 0.65rem !important;
            }
            
            #modal-livreur .form-group input {
                font-size: 0.75rem !important;
                padding: 0.8rem !important;
            }
            
            #modal-livreur .modal-content {
                padding: 2rem !important;
            }
            
            /* Correction spécifique pour les data-label sur mobile */
            @media (max-width: 768px) {
                /* Garder l'affichage bloc sur mobile */
                .data-card table {
                    display: block !important;
                }
                
                .data-card thead {
                    display: none !important;
                }
                
                .data-card tbody {
                    display: block !important;
                }
                
                .data-card tr {
                    display: block !important;
                    margin-bottom: 1rem !important;
                    border: 1px solid var(--border-soft) !important;
                    border-radius: 0 !important;
                    padding: 0.5rem !important;
                    background: white !important;
                    max-width: 100% !important;
                    overflow: hidden !important;
                }
                
                .data-card td {
                    display: block !important;
                    width: 100% !important;
                    max-width: 100% !important;
                    text-align: left !important;
                    padding: 0.5rem 0.8rem !important;
                    border-bottom: 1px solid var(--border-soft) !important;
                    position: relative !important;
                    padding-left: 35% !important;
                    overflow: hidden !important;
                    text-overflow: ellipsis !important;
                    white-space: nowrap !important;
                    box-sizing: border-box !important;
                }
                
                .data-card td:before {
                    content: attr(data-label) !important;
                    position: absolute !important;
                    left: 0.8rem !important;
                    width: 30% !important;
                    text-align: left !important;
                    font-weight: 800 !important;
                    color: var(--terracotta) !important;
                    font-size: 0.6rem !important;
                    text-transform: uppercase !important;
                    letter-spacing: 0.05em !important;
                    white-space: nowrap !important;
                }
                
                .data-card td:last-child {
                    border-bottom: none !important;
                }
                
                /* Ajuster la taille des polices pour mobile */
                .data-card td {
                    font-size: 0.75rem !important;
                }
                
                /* Correction pour la largeur de la description sur mobile */
                .data-card td[data-label="Description"] {
                    width: 100% !important;
                    max-width: 100% !important;
                    padding-left: 35% !important;
                }
            }

            .main-container {
                max-width: 100vw !important;
                overflow-x: hidden !important;
            }

            .admin-section {
                max-width: 100% !important;
                overflow-x: hidden !important;
            }
            .mobile-header {
                display: flex;
                align-items: center;
                gap: 1rem;
                margin-bottom: 2rem;
            }

            .menu-toggle {
                display: flex;
                width: 40px;
                height: 40px;
                background: white;
                border: 1px solid var(--border-soft);
                border-radius: 12px;
                align-items: center;
                justify-content: center;
                font-size: 1rem;
                cursor: pointer;
                color: var(--terracotta);
                box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            }

            /* Table to Cards */
            table, thead, tbody, th, td, tr { 
                display: block; 
            }
            
            thead tr { 
                position: absolute;
                top: -9999px;
                left: -9999px;
            }
            
            tr { 
                margin-bottom: 1.5rem; 
                border-radius: 0; 
                border: 1px solid var(--border-soft);
                overflow: hidden;
                background: white;
                box-shadow: 0 5px 15px rgba(0,0,0,0.02);
            }
            
            td { 
                border: none;
                border-bottom: 1px solid var(--sand-light); 
                position: relative;
                padding: 2rem 1.2rem 1.2rem 1.2rem !important; 
                text-align: left;
                min-height: 4rem;
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                justify-content: center;
                font-size: 0.9rem;
            }

            td > div, td > form {
                justify-content: flex-start !important;
                width: 100%;
            }
            
            td:last-child { border-bottom: none; }
            
            td:before { 
                position: absolute;
                top: 0.8rem;
                left: 1.2rem;
                width: 100%; 
                text-align: left;
                font-weight: 800;
                color: var(--terracotta);
                content: attr(data-label);
                font-size: 0.6rem;
                text-transform: uppercase;
                letter-spacing: 0.05em;
                opacity: 0.8;
            }

            .data-card {
                background: none;
                border: none;
                box-shadow: none;
                overflow: visible;
            }

            /* Empêcher les cartes articles de s'élargir avec les descriptions longues */
            #section-articles .data-card {
                width: 100% !important;
                overflow-x: hidden !important;
                overflow-y: visible !important;
            }

            #section-articles table {
                width: 100% !important;
                table-layout: fixed !important;
            }

            #section-articles tr {
                width: 100% !important;
                max-width: 100% !important;
                overflow: hidden !important;
                border-radius: 0 !important;
            }

            #section-articles td {
                width: 100% !important;
                max-width: 100% !important;
                overflow: hidden !important;
                word-break: break-word !important;
            }

            #section-articles td[data-label="Description"] {
                white-space: nowrap;
                text-overflow: ellipsis;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
                margin-bottom: 2rem;
            }

            .filters {
                width: 100%;
            }

            .filters select {
                width: 100%;
            }

            .page-header h1 { font-size: 1.5rem; }
            .page-header h2 { font-size: 1.2rem; }
            .page-title p { font-size: 0.8rem; }
            
            .btn span { display: none; }
            #section-delivery .btn span { display: inline; }
            #section-articles .btn span { display: inline; }
            #section-delivery .btn-primary {
                background: var(--terracotta) !important;
                color: white !important;
            }
            
            /* Responsivité modal médias sur mobile */
            #modal-media .modal-content {
                width: 95vw !important;
                height: 90vh !important;
                max-width: 95vw !important;
                max-height: 90vh !important;
                border-radius: 12px !important;
            }
            
            /* Responsivité modal modifier article sur mobile */
            #modal-edit-article .modal-content {
                padding: 2rem !important;
            }
            
            #modal-edit-article h2 {
                font-size: 1.2rem !important;
            }

            /* Responsivité modal nouveau article sur mobile */
            #modal-article .modal-content {
                padding: 2rem !important;
            }
            
            #modal-article h2 {
                font-size: 1.2rem !important;
            }
            
            #modal-article .form-group {
                margin-bottom: 1.5rem !important;
            }
            
            #modal-article label {
                margin-bottom: 0.8rem !important;
                font-size: 0.7rem !important;
            }
            
            #modal-article input,
            #modal-article textarea {
                padding: 1rem !important;
                font-size: 0.8rem !important;
            }
            
            /* Responsivité modal détails commande sur mobile */
            #modal-contenu .modal-content {
                padding: 2rem !important;
            }
            
            #modal-contenu h2 {
                font-size: 1.2rem !important;
            }
            
            #modal-edit-article .form-group {
                margin-bottom: 1.5rem !important;
            }
            
            #modal-edit-article label {
                margin-bottom: 0.8rem !important;
                font-size: 0.7rem !important;
            }
            
            #modal-edit-article input,
            #modal-edit-article textarea {
                padding: 1rem !important;
                font-size: 0.8rem !important;
            }
            
            #modal-media button {
                width: 45px !important;
                height: 45px !important;
                font-size: 16px !important;
            }
            
            #modal-media button[onclick*="addMedia"] {
                top: 45% !important;
            }
            .btn { padding: 0.8rem !important; min-width: 45px; justify-content: center; }
            
            .status-btn { margin-right: 1.5rem !important; }
            
            /* Responsive section Paramètres sur mobile */
            #section-settings .data-card {
                padding: 1.5rem !important;
                margin: 1rem !important;
                background: white !important;
                border: 1px solid var(--border-soft) !important;
            }
            
            #section-settings .form-group {
                margin-bottom: 1.5rem !important;
            }
            
            #section-settings label {
                display: block !important;
                margin-bottom: 0.8rem !important;
                font-weight: 700 !important;
                color: var(--anthracite-light) !important;
                font-size: 0.7rem !important;
            }
            
            #section-settings .input-group {
                display: flex !important;
                flex-direction: column !important;
                gap: 1.5rem !important;
            }
            
            /* Desktop styles for section settings */
            @media (min-width: 768px) {
                #section-settings .input-group {
                    flex-direction: row !important;
                    gap: 1rem !important;
                    align-items: center !important;
                }
            }
            
            #section-settings input {
                flex: 1 !important;
                padding: 1rem !important;
                border-radius: 12px !important;
                border: 1px solid var(--border-soft) !important;
                font-size: 0.8rem !important;
                font-weight: 600 !important;
            }
            
            #section-settings .btn-primary {
                padding: 1rem !important;
                border-radius: 12px !important;
                font-size: 0.8rem !important;
                font-weight: 600 !important;
            }
            
            #section-settings .form-group div[style*="background: var(--sand-light)"] {
                padding: 0.8rem !important;
            }
            
            #section-settings .form-group div[style*="text-align: center"] p {
                font-size: 0.8rem !important;
                font-weight: 700 !important;
            }
            
            #section-settings .form-group p[style*="opacity: 0.6"] {
                text-align: center !important;
            }
            
            .stat-value { font-size: 1.5rem; }
            .stat-label { font-size: 0.7rem; }
            .stat-card { padding: 1.2rem; }
            
            td { font-size: 0.85rem; padding: 1.8rem 1rem 1rem 1rem !important; }
            td:before { font-size: 0.55rem; top: 0.6rem; left: 1rem; }

            .order-details p {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.3rem;
                padding-bottom: 0.8rem;
            }

            .order-details p strong {
                font-size: 0.8rem;
                opacity: 0.7;
            }

            .order-details p span {
                width: 100%;
                font-weight: 600;
                word-break: break-word;
            }

            /* FORCE TABLE RESET FOR MOBILE */
            .order-details table, 
            .order-details thead, 
            .order-details tbody, 
            .order-details th, 
            .order-details td, 
            .order-details tr {
                display: revert !important;
            }

            .order-details table {
                width: 100% !important;
                display: table !important;
                font-size: 0.85rem;
            }

            .order-details thead {
                display: table-header-group !important;
            }

            .order-details thead tr { 
                position: static !important;
            }

            .order-details tr { 
                display: table-row !important;
                margin-bottom: 0 !important;
                border-radius: 0 !important;
                border: none !important;
                box-shadow: none !important;
            }

            .order-details th, .order-details td {
                display: table-cell !important;
                padding: 0.8rem !important;
                text-align: left !important;
                min-height: auto !important;
            }
            
            .order-details td {
                border-bottom: 1px solid var(--border-soft) !important;
            }
            
            .order-details th {
                background: var(--sand-light) !important;
            }
            
            .order-details td:before { 
                display: none !important;
            }

            .order-details .total p,
            #order-total p {
                flex-direction: row !important;
                justify-content: space-between;
                align-items: center;
                padding-bottom: 0.5rem;
            }

            #order-total p span {
                width: auto !important;
                text-align: right;
            }
        }
    </style>
</head>
<body>

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo" style="cursor: default;">
                <img src="multimedias/logo.png" alt="Wenze ya Kin">
            </div>
            <button class="close-sidebar" onclick="toggleSidebar()">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <nav class="nav-links">
            <div class="nav-item active" onclick="showSection('dashboard')">
                <i class="fas fa-th-large"></i>
                <span>Dashboard</span>
            </div>
            <div class="nav-item" onclick="showSection('articles')">
                <i class="fas fa-box"></i>
                <span>Articles</span>
            </div>
            <div class="nav-item" onclick="showSection('orders')">
                <i class="fas fa-shopping-cart"></i>
                <span>Commandes</span>
            </div>
            <div class="nav-item" onclick="showSection('delivery')">
                <i class="fas fa-truck"></i>
                <span>Livreurs</span>
            </div>
            <div class="nav-item" onclick="showSection('settings')">
                <i class="fas fa-cog"></i>
                <span>Paramètres</span>
            </div>
        </nav>

        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </aside>

    <main class="main-container">
        <div class="mobile-header">
            <button class="menu-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <header class="page-header">
            <div class="page-title">
                <h1 id="section-title">Dashboard</h1>
                <p id="section-subtitle">Bienvenue, Admin. Voici l'état actuel de votre boutique.</p>
            </div>
        </header>

        <!-- Module: Dashboard Overview -->
        <section id="section-dashboard" class="admin-section active">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(201, 106, 75, 0.1); color: var(--terracotta);">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['total_orders']; ?></div>
                    <div class="stat-label">Commandes Totales</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(242, 153, 74, 0.1); color: var(--warning);">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['unassigned_orders']; ?></div>
                    <div class="stat-label">Non Attribuées</div>
                </div>
                                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(42, 42, 42, 0.1); color: var(--anthracite);">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['active_deliverers']; ?></div>
                    <div class="stat-label">Livreurs Actifs</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(42, 42, 42, 0.1); color: var(--anthracite);">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['active_articles']; ?></div>
                    <div class="stat-label">Articles Actifs</div>
                </div>
            </div>
        </section>

        <!-- Module: Articles -->
        <section id="section-articles" class="admin-section">
            <div class="page-header">
                <button class="btn btn-primary" onclick="document.getElementById('modal-article').style.display='flex'"><i class="fas fa-plus"></i> <span>Nouveau article</span></button>
            </div>
            <div class="data-card">
                <table>
                    <thead>
                        <tr>
                            <th>Multimedia</th>
                            <th>Désignation</th>
                            <th>Description</th>
                            <th>Prix (FC)</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $articles = $conn->query("SELECT * FROM article ORDER BY id_article DESC");
                        while($art = $articles->fetch_assoc()):
                            // Récupérer tous les médias pour cet article
                            $medias = $conn->query("SELECT id_multimedia, url FROM multimedia WHERE id_article = ".$art['id_article']." ORDER BY id_multimedia");
                            $media_list = [];
                            while($media = $medias->fetch_assoc()) {
                                $media_list[] = [
                                    'id_multimedia' => $media['id_multimedia'],
                                    'url' => $media['url']
                                ];
                            }
                        ?>
                        <tr>
                            <td data-label="Multimedia">
                                <button class="btn media-btn" data-article-id="<?php echo $art['id_article']; ?>" data-media-list="<?= htmlspecialchars(json_encode($media_list)) ?>" style="padding: 0.4rem; background: var(--sand-light);">
                                    <i class="fas fa-photo-video"></i>
                                    <span style="margin-left: 0.3rem; font-size: 0.7rem;"><?php echo count($media_list); ?></span>
                                </button>
                            </td>
                            <td data-label="Désignation" style="font-weight: 700;"><?php echo $art['nom_article']; ?></td>
                            <td data-label="Description"><?php echo substr($art['description'], 0, 100) . (strlen($art['description']) > 100 ? '...' : ''); ?></td>
                            <td data-label="Prix (FC)"><?php echo number_format($art['prix_unitaire'], 0, ',', ' '); ?></td>
                            <td data-label="Actions">
                                <button class="btn status-btn" data-article-id="<?php echo $art['id_article']; ?>" data-current-status="<?php echo $art['statut'] ?? 'actif'; ?>" style="padding: 0.4rem; background: var(--sand-light); margin-right: 1.5rem;">
                                    <i class="fas <?php echo ($art['statut'] ?? 'actif') === 'actif' ? 'fa-eye' : 'fa-eye-slash'; ?>"></i>
                                </button>
                                <button class="btn edit-btn" data-article-id="<?php echo $art['id_article']; ?>" data-nom="<?php echo htmlspecialchars($art['nom_article']); ?>" data-description="<?php echo htmlspecialchars($art['description']); ?>" data-prix="<?php echo $art['prix_unitaire']; ?>" style="padding: 0.4rem; background: var(--sand-light);"><i class="fas fa-edit"></i></button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Module: Orders -->
        <section id="section-orders" class="admin-section">
            <div class="page-header">
                <div class="filters" style="display: flex; gap: 1rem;">
                    <select class="btn" style="background: white; border: 1px solid var(--border-soft);" onchange="filterOrders(this.value)">
                        <option value="all">Toutes les commandes</option>
                        <option value="en attente">En attente</option>
                        <option value="livrée">Livrée</option>
                        <option value="annulée">Annulée</option>
                    </select>
                </div>
            </div>
            <div class="data-card">
                <table>
                    <thead>
                        <tr>
                            <th>Réf</th>
                            <th>Livreur</th>
                            <th>Statut</th>
                            <th>QR</th>
                            <th>Facture</th>
                            <th>Contenu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $orders_sql = "SELECT c.*, l.id_utilisateur as livreur_id, u.nom as livreur_nom 
                                       FROM commande c 
                                       LEFT JOIN livraison l ON c.id_commande = l.id_commande 
                                       LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur 
                                       ORDER BY c.date_commande DESC";
                        $orders_res = $conn->query($orders_sql);
                        while($o = $orders_res->fetch_assoc()):
                        ?>
                        <tr>
                            <td data-label="Réf" style="font-weight: 700;"><?php echo $o['reference_commande']; ?></td>
                            <td data-label="Livreur">
                                <?php if($o['statut'] == 'Annulée'): ?>
                                    <select name="id_livreur" disabled style="padding: 0.2rem; border-radius: 6px; border: 1px solid var(--border-soft); width: 100%; font-weight: 600; font-size: 0.75rem; color: var(--anthracite); min-width: 35px; background: #f5f5f5; cursor: not-allowed;">
                                        <option value="">Non attribuable</option>
                                    </select>
                                <?php elseif($o['statut'] == 'Complétée'): ?>
                                    <select name="id_livreur" disabled style="padding: 0.2rem; border-radius: 6px; border: 1px solid var(--border-soft); width: 100%; font-weight: 600; font-size: 0.75rem; color: var(--anthracite); min-width: 35px; background: #f5f5f5; cursor: not-allowed;">
                                        <?php
                                        if($o['livreur_id']) {
                                            $livreur_info = $conn->query("SELECT nom, postnom, prenom FROM utilisateur WHERE id_utilisateur = " . $o['livreur_id'])->fetch_assoc();
                                            $livreur_name = htmlspecialchars(ucfirst(strtolower($livreur_info['nom'])) . ' ' . ucfirst(strtolower($livreur_info['postnom'])) . ' ' . ucfirst(strtolower($livreur_info['prenom'])));
                                            echo "<option value='{$o['livreur_id']}' selected>$livreur_name</option>";
                                        } else {
                                            echo "<option value=''>Non attribuable</option>";
                                        }
                                        ?>
                                    </select>
                                <?php else: ?>
                                    <form method="POST">
                                        <input type="hidden" name="id_commande" value="<?php echo $o['id_commande']; ?>">
                                        <select name="id_livreur" onchange="this.form.submit()" required style="padding: 0.2rem; border-radius: 6px; border: 1px solid var(--border-soft); width: 100%; font-weight: 600; font-size: 0.75rem; color: var(--anthracite); min-width: 35px;">
                                            <option value="">Attribuer à...</option>
                                            <?php
                                            $livreurs = $conn->query("SELECT id_utilisateur, nom, postnom, prenom FROM utilisateur WHERE role = 'livreur'");
                                            while($lv = $livreurs->fetch_assoc()):
                                                $selected = ($lv['id_utilisateur'] == $o['livreur_id']) ? 'selected' : '';
                                                $fullName = htmlspecialchars(ucfirst(strtolower($lv['nom'])) . ' ' . ucfirst(strtolower($lv['postnom'])) . ' ' . ucfirst(strtolower($lv['prenom'])));
                                                echo "<option value='{$lv['id_utilisateur']}' $selected>$fullName</option>";
                                            endwhile;
                                            ?>
                                        </select>
                                        <input type="hidden" name="assign_delivery" value="1">
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td data-label="Statut">
                                <div style="display: flex; gap: 0.5rem; align-items: center; width: 100%;">
                                    <?php if($o['statut'] == 'Annulée'): ?>
                                        <span style="padding: 0.3rem; border-radius: 8px; color: var(--anthracite); font-weight: 600; font-size: 0.85rem; width: 100%; text-align: center;">Annulée</span>
                                    <?php elseif($o['statut'] == 'Complétée'): ?>
                                        <span style="padding: 0.3rem; border-radius: 8px; background: #f3fefe6; color: var(--anthracite); font-weight: 600; font-size: 0.85rem; width: 100%; text-align: center;">Complétée</span>
                                    <?php else: ?>
                                        <form method="POST" style="width: 100%;" onsubmit="return confirmAnnulation(event)">
                                            <input type="hidden" name="id_commande" value="<?php echo $o['id_commande']; ?>">
                                            <select name="new_status" onchange="if(this.value == 'Annulée') { this.form.submit(); }" style="padding: 0.3rem; border-radius: 8px; border: 1px solid var(--border-soft); width: 100%; font-weight: 600; font-size: 0.85rem; color: var(--anthracite);">
                                                <option value=""><?php echo htmlspecialchars($o['statut']); ?></option>
                                                <option value="Annulée">Annuler la commande</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td data-label="QR Code">
                                <button class="btn" style="padding: 0.4rem; background: var(--sand-light);" onclick="showQR('<?php echo $o['qr_code_path']; ?>', '<?php echo $o['reference_commande']; ?>')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                            <td data-label="Facture">
                                <button class="btn" style="padding: 0.4rem; background: var(--sand-light);" onclick="showFacture('<?php echo $o['id_commande']; ?>', '<?php echo $o['statut']; ?>')">
                                    <i class="fas fa-file-invoice"></i>
                                </button>
                            </td>
                            <td data-label="Contenu">
                                <button class="btn" style="padding: 0.4rem; background: var(--sand-light); color: var(--anthracite);" onclick="showContenu('<?php echo $o['reference_commande']; ?>')">
                                    <i class="fas fa-list-ul"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="section-delivery" class="admin-section">
            <div class="page-header" style="justify-content: flex-start;">
                <button class="btn btn-primary" onclick="document.getElementById('modal-livreur').style.display='flex'"><i class="fas fa-user-plus"></i> <span>Nouveau Livreur</span></button>
            </div>
            
            <div class="data-card">
                <table>
                    <thead>
                        <tr>
                            <th>Livreur</th>
                            <th>Téléphone</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $liv_list = $conn->query("SELECT * FROM utilisateur WHERE role = 'livreur'");
                        while($l = $liv_list->fetch_assoc()):
                            $is_active = $l['statut'] === 'actif';
                        ?>
                        <tr>
                            <td data-label="Livreur">
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--terracotta); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.8rem;">
                                        <?php echo substr($l['nom'], 0, 1); ?>
                                    </div>
                                    <span style="font-weight: 700;"><?php echo htmlspecialchars($l['nom'] . ' ' . $l['postnom'] . ' ' . $l['prenom']); ?></span>
                                </div>
                            </td>
                            <td data-label="Téléphone"><?php echo $l['telephone']; ?></td>
                            <td data-label="Statut">
                                <form method="POST">
                                    <input type="hidden" name="id_utilisateur" value="<?php echo $l['id_utilisateur']; ?>">
                                    <input type="hidden" name="toggle_livreur_status" value="1">
                                    <select name="new_statut_select" onchange="this.form.submit()" style="padding: 0.2rem; border-radius: 4px; font-size: 0.85rem; border: 1px solid var(--border-soft); font-weight: 600; color: var(--anthracite); width: 100%;">
                                        <option value="actif" <?php if($l['statut'] == 'actif') echo 'selected'; ?>>Actif</option>
                                        <option value="inactif" <?php if($l['statut'] == 'inactif') echo 'selected'; ?>>Inactif</option>
                                    </select>
                                    <input type="hidden" name="new_statut" value="<?php echo $l['statut']; ?>">
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Module: Settings -->
        <section id="section-settings" class="admin-section">
            <div class="page-header">
            </div>
            <div class="data-card" style="max-width: 600px; padding: 2rem; margin: 0 auto;">
                <form method="POST">
                    <div class="form-group">
                        <div style="text-align: center; margin-bottom: 1rem;">
                            <p style="margin: 0; font-size: 1.2rem; font-weight: 800; color: var(--anthracite-light);">
                                Taux actuel : 1 USD = <?php echo number_format($taux_actuel, 0, ',', ' '); ?> FC
                            </p>
                        </div>
                        <div class="input-group" style="display: flex; align-items: center; gap: 1rem;">
                            <input type="number" name="taux" placeholder="Entrez le nouveau taux" required style="flex: 1; padding: 1rem; border-radius: 12px; border: 1px solid var(--border-soft); font-size: 1rem; font-weight: 800;">
                            <button type="submit" name="update_rate" class="btn btn-primary" style="padding: 1rem; border-radius: 12px; font-size: 1rem; font-weight: 800;">Mettre à jour</button>
                        </div>
                        <p style="font-size: 0.8rem; color: var(--anthracite-light); margin-top: 0.5rem; opacity: 0.6;">Ce taux sera utilisé pour toutes les nouvelles commandes.</p>
                    </div>
                </form>
            </div>
        </section>

        <!-- Other sections will be added sequentially -->

        <!-- Modal: Nouveau Livreur -->
        <div id="modal-livreur" class="modal">
            <div class="modal-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h2 style="font-family: 'Outfit', sans-serif; font-weight: 900;">Nouveau Livreur</h2>
                    <button onclick="this.closest('.modal').style.display='none'" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--anthracite-light);">&times;</button>
                </div>
                <form method="POST">
                    <div class="form-group">
                        <label>Nom</label>
                        <input type="text" name="nom" required placeholder="Nom">
                    </div>
                    <div class="form-group">
                        <label>Postnom</label>
                        <input type="text" name="postnom" placeholder="Postnom">
                    </div>
                    <div class="form-group">
                        <label>Prénom</label>
                        <input type="text" name="prenom" required placeholder="Prénom">
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="text" name="telephone" required placeholder="Ex: 0810000000">
                    </div>
                    <div class="form-group">
                        <label>Mot de passe</label>
                        <input type="password" name="password" required>
                    </div>
                    <button type="submit" name="add_livreur" class="btn btn-primary" style="width: 100%; justify-content: center;">Créer le compte</button>
                </form>
            </div>
        </div>

        <!-- Modal: Contenu Commande -->
        <div id="modal-contenu" class="modal">
            <div class="modal-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h2 id="contenu-title" style="font-family: 'Outfit', sans-serif; font-weight: 900; font-size: 1.5rem;">Contenu Commande</h2>
                    <button onclick="document.getElementById('modal-contenu').style.display='none'" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--anthracite-light);">&times;</button>
                </div>
                <div id="contenu-details" style="background: white; padding: 1.5rem; border-radius: 16px; border: 1px solid var(--border-soft); width: 100%;">
                    <!-- Items go here -->
                </div>
            </div>
        </div>

        <!-- Modal: QR Code -->
        <div id="modal-qr" class="modal">
            <div class="modal-content" style="text-align: center;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h2 id="qr-title" style="font-family: 'Outfit', sans-serif; font-weight: 900;">QR Code</h2>
                    <button onclick="document.getElementById('modal-qr').style.display='none'" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
                </div>
                <img id="qr-image" src="" style="width: 200px; height: 200px;">
            </div>
        </div>

        <!-- Modal: Médias Article -->
        <div id="modal-media" class="modal">
            <div class="modal-content" style="padding: 0; border-radius: 16px; width: 600px; height: 90vh; max-width: 600px; max-height: 900px; background: #000;">
                <!-- Conteneur des médias plein écran -->
                <div id="media-container" style="display: flex; overflow-x: auto; scroll-snap-type: x mandatory; gap: 0; padding: 0; width: 100%; height: 100%;">
                    <!-- Les médias seront chargés ici dynamiquement -->
                </div>
                
                <!-- Bouton flottant fermer (droite, haut) -->
                <button onclick="document.getElementById('modal-media').style.display='none'" style="position: absolute; right: 20px; top: 20px; width: 50px; height: 50px; border-radius: 50%; background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.2); color: white; font-size: 18px; cursor: pointer; z-index: 30; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;">
                    <i class="fas fa-times"></i>
                </button>
                
                <!-- Boutons flottants cote à cote (droite, bas) -->
                <div style="position: absolute; right: 20px; bottom: 20px; display: flex; gap: 10px; z-index: 20;">
                    <!-- Bouton ajouter -->
                    <button onclick="addMedia()" style="width: 50px; height: 50px; border-radius: 50%; background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.2); color: white; font-size: 18px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;">
                        <i class="fas fa-plus"></i>
                    </button>
                    
                    <!-- Bouton supprimer -->
                    <button id="delete-current-media" onclick="deleteCurrentMedia()" style="width: 50px; height: 50px; border-radius: 50%; background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.2); color: white; font-size: 18px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal: Nouveau Article -->
        <div id="modal-article" class="modal">
            <div class="modal-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h2 style="font-family: 'Outfit', sans-serif; font-weight: 900;">Nouveau article</h2>
                    <button onclick="document.getElementById('modal-article').style.display='none'" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--anthracite-light);">&times;</button>
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Nom de l'article</label>
                        <input type="text" name="nom_article" required placeholder="Nom de l'article">
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="6" placeholder="Description de l'article" style="min-height: 120px; resize: vertical; width: 100%; max-width: 100%; padding: 0.8rem;"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Prix (FC)</label>
                        <input type="number" name="prix_unitaire" required placeholder="Prix en FC" min="0" step="1">
                    </div>
                    
                    <button type="submit" name="add_article" class="btn btn-primary" style="width: 100%; justify-content: center;">Ajouter l'article</button>
                </form>
            </div>
        </div>

        <!-- Modal: Modifier Article -->
        <div id="modal-edit-article" class="modal">
            <div class="modal-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h2 style="font-family: 'Outfit', sans-serif; font-weight: 900;">Modifier l'article</h2>
                    <button onclick="document.getElementById('modal-edit-article').style.display='none'" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--anthracite-light);">&times;</button>
                </div>
                
                <form id="edit-article-form" method="POST">
                    <input type="hidden" name="action" value="update_article">
                    <input type="hidden" id="edit-article-id" name="id_article">
                    
                    <div class="form-group">
                        <label>Nom de l'article</label>
                        <input type="text" id="edit-nom-article" name="nom_article" required placeholder="Nom de l'article">
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea id="edit-description-article" name="description" rows="6" placeholder="Description de l'article" style="min-height: 120px; resize: vertical; width: 100%; max-width: 100%; padding: 0.8rem;"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Prix (FC)</label>
                        <input type="number" id="edit-prix-article" name="prix_unitaire" required placeholder="Prix en FC" min="0" step="1">
                    </div>
                    
                    <button type="submit" name="update_article" class="btn btn-primary" style="width: 100%; justify-content: center;">Mettre à jour</button>
                </form>
            </div>
        </div>

    </main>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        // Charger la section par défaut au démarrage
        window.onload = function() {
            const urlParams = new URLSearchParams(window.location.search);
            const section = urlParams.get('section') || 'dashboard';
            showSection(section);
        };

        function showSection(sectionId) {
            // Hide all sections
            document.querySelectorAll('.admin-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Show the selected one
            const target = document.getElementById('section-' + sectionId);
            if (target) target.classList.add('active');
            
            // Update sidebar nav
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });
            
            // Highlight the clicked item
            const navItem = document.querySelector(`.nav-item[onclick*="${sectionId}"]`);
            if (navItem) navItem.classList.add('active');

            // Mettre à jour l'URL sans recharger la page
            const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?section=' + sectionId;
            window.history.pushState({path:newUrl}, '', newUrl);

            // Close sidebar on mobile after selection
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.remove('active');
            }

            // Update title
            const titles = {
                'dashboard': ['Dashboard', 'Bienvenue, Admin. Voici l\'état actuel de votre boutique.'],
                'articles': ['Articles', 'Gérez votre catalogue de produits, les prix et les stocks.'],
                'orders': ['Commandes', 'Suivez toutes les transactions et attribuez les livraisons.'],
                'delivery': ['Livreurs', 'Gérez votre équipe de livraison et suivez leurs performances.'],
                'settings': ['Paramètres', 'Configurez le taux de change et les paramètres du système.']
            };

            document.getElementById('section-title').innerText = titles[sectionId][0];
            document.getElementById('section-subtitle').innerText = titles[sectionId][1];
        }
        function showQR(path, ref) {
            document.getElementById('qr-image').src = path;
            document.getElementById('qr-title').innerText = "QR Code " + ref;
            document.getElementById('modal-qr').style.display = 'flex';
        }

        function showFacture(commandeId, statut) {
            if (statut !== 'Complétée') {
                alert('Le paiement n\'a pas encore été effectué pour cette commande');
                return;
            }
            
            // Récupérer la facture via AJAX
            fetch('tb_admin.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `get_facture=1&commande_id=${commandeId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Ouvrir le PDF dans un nouvel onglet
                    window.open(data.pdf_path, '_blank');
                } else {
                    alert(data.message || 'Facture non disponible');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors du chargement de la facture');
            });
        }

        function confirmAnnulation(event) {
            if (event.target.value === 'Annulée') {
                if (!confirm('Cette action est irréversible. Voulez-vous vraiment annuler cette commande ?')) {
                    event.preventDefault();
                    return false;
                }
            }
            return true;
        }

        function showContenu(ref) {
            document.getElementById('contenu-title').innerText = "Détails de la commande";
            document.getElementById('contenu-details').innerHTML = '<div style="text-align: center; padding: 2rem;"><i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--terracotta);"></i></div>';
            document.getElementById('modal-contenu').style.display = 'flex';

            fetch('details_commande.php?reference=' + encodeURIComponent(ref))
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = `
                            <div class="order-details" style="display: block; border: none; padding: 0; margin-top: 0; background: none;">
                                <div style="margin-bottom: 1.5rem;">
                                    <h4 style="color: var(--terracotta); margin-bottom: 0.8rem; font-size: 1.1rem;"><i class="fas fa-shopping-cart"></i> Infos de la commande</h4>
                                    <div style="padding: 1rem; border-radius: 8px;">
                                        <p><strong>RÉFÉRENCE</strong> <span>${data.commande.reference_commande}</span></p>
                                        <p><strong>DATE</strong> <span>${data.commande.date_commande}</span></p>
                                        <p><strong>STATUT</strong> <span>${data.commande.statut}</span></p>
                                    </div>
                                </div>
                                
                                <div style="margin-bottom: 1.5rem;">
                                    <h4 style="color: var(--terracotta); margin-bottom: 0.8rem; font-size: 1.1rem;"><i class="fas fa-user"></i> Infos du client</h4>
                                    <div style="padding: 1rem; border-radius: 8px;">
                                        <p><strong>NOM</strong> <span>${data.livraison.noms_destinateur}</span></p>
                                        <p><strong>ADRESSE</strong> <span>${data.livraison.adresse_livraison}</span></p>
                                        <p><strong>TÉLÉPHONE</strong> <span>${data.livraison.tel_destinateur}</span></p>
                                    </div>
                                </div>
                                
                                <div style="margin-bottom: 1.5rem;">
                                    <h4 style="color: var(--terracotta); margin-bottom: 0.8rem; font-size: 1.1rem;"><i class="fas fa-truck"></i> Infos de la livraison</h4>
                                    <div style="padding: 1rem; border-radius: 8px;">
                                        <p><strong>DATE DE LIVRAISON</strong> <span>${data.livraison.date_livraison || 'À venir'}</span></p>
                                        <p><strong>STATUT LIVRAISON</strong> <span>${data.livraison.statut}</span></p>
                                    </div>
                                </div>
                                <div id="order-articles">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Article</th>
                                                <th>Qté</th>
                                                <th>PU</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                        `;
                        
                        let totalHT = 0;
                        data.articles.forEach(article => {
                            const sousTotal = article.quantite * article.prix_unitaire;
                            totalHT += sousTotal;
                            html += `
                                            <tr>
                                                <td data-label="Article">${article.nom_article}</td>
                                                <td data-label="Qté">${article.quantite}</td>
                                                <td data-label="PU">${Math.round(article.prix_unitaire)} FC</td>
                                            </tr>
                            `;
                        });
                        
                        const tva = totalHT * 0.16;
                        const ttc = totalHT + tva;
                        
                        html += `
                                        </tbody>
                                    </table>
                                </div>
                                <div id="order-total" class="total">
                                    <p><strong>SOUS-TOTAL HT</strong> <span>${totalHT} FC</span></p>
                                    <p><strong>TVA (16%)</strong> <span>${tva} FC</span></p>
                                    <p><strong>TTC</strong> <span>${ttc} FC</span></p>
                                </div>
                            </div>
                        `;
                        document.getElementById('contenu-details').innerHTML = html;
                    } else {
                        document.getElementById('contenu-details').innerHTML = '<p style="color: red; text-align: center;">' + data.message + '</p>';
                    }
                })
                .catch(error => {
                    document.getElementById('contenu-details').innerHTML = '<p style="color: red; text-align: center;">Erreur de connexion.</p>';
                });
        }

        function filterOrders(status) {
            const rows = document.querySelectorAll('#section-orders tbody tr');
            rows.forEach(row => {
                const select = row.querySelector('select[name="new_status"]');
                const rowStatus = select ? select.value.toLowerCase() : '';

                if (status === 'all') {
                    row.style.display = ''; // reset to default display
                } else {
                    row.style.display = rowStatus === status ? '' : 'none';
                }
            });
        }

        // Variables globales pour les médias
        let currentArticleId = null;
        let currentMediaList = [];

        // Fonction pour afficher le modal des médias
        function showMediaModal(articleId, mediaList) {
            currentArticleId = articleId;
            currentMediaList = mediaList;
            
            document.getElementById('modal-media').style.display = 'flex';
            loadMediaDisplay();
        }
        
        // Fonction pour recharger la page après ajout de média
        function reloadAfterMediaUpdate() {
            setTimeout(() => {
                location.reload();
            }, 500);
        }

        // Fonction pour initialiser les écouteurs d'événements (appelée au chargement et après refresh AJAX)
        function initAdminEvents() {
            // Ajouter les écouteurs d'événements aux boutons médias
            document.querySelectorAll('.media-btn').forEach(button => {
                // On clone pour éviter les doublons si on appelle plusieurs fois (quoique innerHTML règle ça)
                button.onclick = function() {
                    const articleId = this.getAttribute('data-article-id');
                    const mediaList = JSON.parse(this.getAttribute('data-media-list'));
                    showMediaModal(parseInt(articleId), mediaList);
                };
            });
            
            // Ajouter les écouteurs d'événements aux boutons edit
            document.querySelectorAll('.edit-btn').forEach(button => {
                button.onclick = function() {
                    const articleId = this.getAttribute('data-article-id');
                    const nom = this.getAttribute('data-nom');
                    const description = this.getAttribute('data-description');
                    const prix = this.getAttribute('data-prix');
                    showEditArticleModal(articleId, nom, description, prix);
                };
            });
            
            // Ajouter les écouteurs d'événements aux boutons de statut
            document.querySelectorAll('.status-btn').forEach(button => {
                button.onclick = function() {
                    const articleId = this.getAttribute('data-article-id');
                    const currentStatus = this.getAttribute('data-current-status');
                    const newStatus = currentStatus === 'actif' ? 'inactif' : 'actif';
                    
                    toggleArticleStatus(articleId, newStatus, this);
                };
            });
        }

        // Gestionnaire d'événements initial
        // Gestionnaire d'événements initial
        document.addEventListener('DOMContentLoaded', function() {
            initAdminEvents();
        });

        // Fonction pour basculer le statut d'un article
        function toggleArticleStatus(articleId, newStatus, buttonElement) {
                const formData = new FormData();
                formData.append('toggle_article_status', '1');
                formData.append('id_article', articleId);
                formData.append('new_status', newStatus);
                
                fetch('tb_admin.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    // Vérifier que la réponse est bien du JSON
                    const contentType = response.headers.get('content-type');
                    if (!contentType || !contentType.includes('application/json')) {
                        throw new Error('Réponse non-JSON reçue');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Mettre à jour l'icône
                        const icon = buttonElement.querySelector('i');
                        if (newStatus === 'actif') {
                            icon.className = 'fas fa-eye';
                        } else {
                            icon.className = 'fas fa-eye-slash';
                        }
                        
                        // Mettre à jour l'attribut data-current-status
                        buttonElement.setAttribute('data-current-status', newStatus);
                        
                        showNotification('Statut mis à jour avec succès');
                    } else {
                        showNotification('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    showNotification('Erreur lors de la mise à jour du statut');
                });
            }

        // Fonction pour charger l'affichage des médias
        function loadMediaDisplay() {
            const container = document.getElementById('media-container');
            
            container.innerHTML = '';
            
            if (currentMediaList.length === 0) {
                container.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; width: 100%; color: white; text-align: center; padding: 2rem;"><div style="text-align: center;"><i class="fas fa-image" style="font-size: 64px; margin-bottom: 20px; opacity: 0.5;"></i><p style="font-size: 18px; margin: 0;">Aucun média pour cet article</p></div></div>';
                return;
            }
            
            // Créer les médias
            currentMediaList.forEach((media, index) => {
                const mediaItem = createMediaItem(media.url, index);
                container.appendChild(mediaItem);
            });
        }

        // Fonction pour défiler vers un média spécifique
        function scrollToMedia(index) {
            const container = document.getElementById('media-container');
            const containerWidth = container.clientWidth;
            container.scrollTo({
                left: index * containerWidth,
                behavior: 'smooth'
            });
        }

        // Fonction pour mettre à jour les indicateurs de points
        function updateDots() {
            const container = document.getElementById('media-container');
            const dots = document.querySelectorAll('#media-dots > div');
            const containerWidth = container.clientWidth;
            const currentIndex = Math.round(container.scrollLeft / containerWidth);
            
            dots.forEach((dot, index) => {
                dot.style.background = index === currentIndex ? 'var(--terracotta)' : 'var(--border-soft)';
                dot.style.transform = index === currentIndex ? 'scale(1.2)' : 'scale(1)';
            });
        }

        // Fonction pour créer un élément média
        function createMediaItem(url, index) {
            const div = document.createElement('div');
            div.style.cssText = 'flex: 0 0 100%; height: 100%; position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center; scroll-snap-align: start; background: #000;';
            
            const extension = url.split('.').pop().toLowerCase();
            const videoExtensions = ['mp4', 'webm', 'ogg', 'mov'];
            const audioExtensions = ['mp3', 'wav', 'pm3'];
            
            let content = '';
            if (videoExtensions.includes(extension)) {
                content = `<video src="${url}" style="width: 100%; height: 100%; object-fit: contain; background: #000;" controls playsinline></video>`;
            } else if (audioExtensions.includes(extension)) {
                content = `
                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 100%;">
                        <i class="fas fa-music" style="font-size: 80px; color: white; margin-bottom: 30px;"></i>
                        <audio src="${url}" controls style="width: 90%; max-width: 500px;"></audio>
                    </div>
                `;
            } else {
                content = `<img src="${url}" style="width: 100%; height: 100%; object-fit: cover;">`;
            }
            
            // Indicateur de position (style TikTok)
            const indicator = document.createElement('div');
            indicator.style.cssText = 'position: absolute; bottom: 20px; left: 20px; background: rgba(0, 0, 0, 0.7); color: white; padding: 8px 15px; border-radius: 20px; font-size: 14px; font-weight: 600; z-index: 10; backdrop-filter: blur(10px);';
            indicator.textContent = `${index + 1} / ${currentMediaList.length}`;
            
            div.innerHTML = content;
            div.appendChild(indicator);
            
            return div;
        }

        // Fonction pour défiler les médias
        function scrollMedia(direction) {
            const container = document.getElementById('media-container');
            const containerWidth = container.clientWidth;
            
            if (direction === 'left') {
                // Aller au média précédent
                const currentScroll = container.scrollLeft;
                const newIndex = Math.max(0, Math.floor(currentScroll / containerWidth) - 1);
                container.scrollTo({
                    left: newIndex * containerWidth,
                    behavior: 'smooth'
                });
            } else {
                // Aller au média suivant
                const currentScroll = container.scrollLeft;
                const newIndex = Math.min(currentMediaList.length - 1, Math.floor(currentScroll / containerWidth) + 1);
                container.scrollTo({
                    left: newIndex * containerWidth,
                    behavior: 'smooth'
                });
            }
        }

        // Fonction pour ajouter un média
        function addMedia() {
            // Créer un input file temporaire
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*,video/*,audio/*';
            input.onchange = function(e) {
                const file = e.target.files[0];
                if (!file) return;
                
                // Créer FormData pour l'upload
                const formData = new FormData();
                formData.append('action', 'add_media');
                formData.append('article_id', currentArticleId);
                formData.append('media_file', file);
                
                // Afficher un indicateur de chargement
                showNotification('Ajout du média en cours...');
                
                // Envoyer au serveur
                fetch('ajax_media.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Ajouter le nouveau média à la liste
                        currentMediaList.push({id_multimedia: data.id_multimedia, url: data.url});
                        loadMediaDisplay();
                        updateMediaCounter();
                        
                        // Afficher un message de succès
                        showNotification('Média ajouté avec succès');
                    } else {
                        showNotification('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    showNotification('Erreur lors de l\'ajout du média');
                });
            };
            input.click();
        }

        // Fonction pour supprimer le média actuel
        function deleteCurrentMedia() {
            const container = document.getElementById('media-container');
            const containerWidth = container.clientWidth;
            const currentScroll = container.scrollLeft;
            const currentIndex = Math.round(currentScroll / containerWidth);
            
            console.log('=== DÉBUT SUPPRESSION ===');
            console.log('currentMediaList:', currentMediaList);
            console.log('currentIndex:', currentIndex);
            
            if (currentMediaList.length === 0) {
                showNotification('Aucun média à supprimer');
                return;
            }
            
            const currentMedia = currentMediaList[currentIndex];
            console.log('currentMedia:', currentMedia);
            
            // Vérifier si le média a la bonne structure
            if (!currentMedia || typeof currentMedia !== 'object') {
                console.error('ERREUR: currentMedia n\'est pas un objet valide');
                showNotification('Erreur: Données du média invalides');
                return;
            }
            
            const mediaId = currentMedia.id_multimedia;
            console.log('mediaId:', mediaId);
            console.log('Type de mediaId:', typeof mediaId);
            
            if (!mediaId) {
                console.error('ERREUR: ID du média non trouvé');
                showNotification('Erreur: ID du média non trouvé');
                return;
            }
            
            if (confirm(`Êtes-vous sûr de vouloir supprimer ce média (${currentIndex + 1}/${currentMediaList.length}) ?`)) {
                // Afficher un indicateur de chargement
                showNotification('Suppression du média en cours...');
                
                // Envoyer la requête de suppression au serveur
                const formData = new FormData();
                formData.append('action', 'delete_media');
                formData.append('media_id', mediaId);
                
                console.log('Envoi de la requête de suppression pour media_id:', mediaId);
                
                fetch('ajax_media.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    console.log('Response status:', response.status);
                    console.log('Response headers:', response.headers);
                    return response.text(); // Utiliser text() pour voir la réponse brute
                })
                .then(text => {
                    console.log('Response text brute:', text);
                    try {
                        const data = JSON.parse(text);
                        console.log('Response data parsée:', data);
                        
                        if (data.success) {
                            // Supprimer le média de la liste
                            currentMediaList.splice(currentIndex, 1);
                            
                            if (currentMediaList.length === 0) {
                                loadMediaDisplay();
                            } else {
                                // Recharger et ajuster la position
                                loadMediaDisplay();
                                // Si on supprime le dernier média, aller à l'avant-dernier
                                if (currentIndex >= currentMediaList.length && currentMediaList.length > 0) {
                                    setTimeout(() => {
                                        scrollToMedia(currentMediaList.length - 1);
                                    }, 100);
                                }
                            }
                            
                            updateMediaCounter();
                            showNotification('Média supprimé avec succès');
                        } else {
                            showNotification('Erreur: ' + data.message);
                        }
                    } catch (e) {
                        console.error('Erreur de parsing JSON:', e);
                        console.error('Réponse non-JSON reçue:', text);
                        showNotification('Erreur: Réponse serveur invalide');
                    }
                })
                .catch(error => {
                    console.error('Erreur fetch:', error);
                    showNotification('Erreur lors de la suppression du média');
                });
            }
        }

        // Fonction pour supprimer un média (gardée pour compatibilité)
        function deleteMedia(index) {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce média ?')) {
                // Simulation de suppression (à remplacer par une vraie suppression)
                currentMediaList.splice(index, 1);
                loadMediaDisplay();
                showNotification('Média supprimé avec succès');
            }
        }

        // Fonction pour mettre à jour le compteur de médias
        function updateMediaCounter() {
            const button = document.querySelector(`.media-btn[data-article-id="${currentArticleId}"]`);
            if (button) {
                const count = currentMediaList.length;
                button.innerHTML = `<i class="fas fa-eye"></i> (${count})`;
            }
        }

        // Fonction pour afficher le modal de modification d'article
        function showEditArticleModal(articleId, nom, description, prix) {
            // Remplir les champs avec les données actuelles
            document.getElementById('edit-article-id').value = articleId;
            document.getElementById('edit-nom-article').value = nom;
            document.getElementById('edit-description-article').value = description;
            document.getElementById('edit-prix-article').value = prix;
            
            // Afficher le modal
            document.getElementById('modal-edit-article').style.display = 'flex';
        }

        // Gestion de la soumission du formulaire de modification d'article
        document.getElementById('edit-article-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('ajax_media.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Article mis à jour avec succès');
                    document.getElementById('modal-edit-article').style.display = 'none';
                    // Recharger la page pour voir les changements
                    reloadAfterMediaUpdate();
                } else {
                    showNotification('Erreur: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                showNotification('Erreur lors de la mise à jour de l\'article');
            });
        });

        // Fonction pour afficher une notification
        function showNotification(message) {
            // Supprimer les notifications existantes
            const existingNotifications = document.querySelectorAll('.notification');
            existingNotifications.forEach(n => n.remove());
            
            const notification = document.createElement('div');
            notification.className = 'notification';
            notification.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #28a745; color: white; padding: 1rem 1.5rem; border-radius: 8px; z-index: 9999; animation: slideIn 0.3s ease; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 400px;';
            notification.textContent = message;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
    </script>
    <script>
        // Rafraîchissement automatique silencieux toutes les 30 secondes
        setInterval(function() {
            // Détecter si un modal est ouvert (plus robuste)
            const anyModalOpen = Array.from(document.querySelectorAll('.modal')).some(m => {
                return m.style.display === 'flex' || m.style.display === 'block';
            });

            // Ne pas rafraîchir si un modal est ouvert ou si l'utilisateur saisit du texte
            if (anyModalOpen ||
                document.activeElement.tagName === 'INPUT' || 
                document.activeElement.tagName === 'TEXTAREA' ||
                document.activeElement.tagName === 'SELECT') {
                return;
            }

            // Ajouter un paramètre pour éviter le cache
            const refreshUrl = window.location.href + (window.location.href.includes('?') ? '&' : '?') + 'refresh=' + Date.now();

            fetch(refreshUrl)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newContent = doc.querySelector('.main-container');
                    const currentContent = document.querySelector('.main-container');
                    
                    if (newContent && currentContent) {
                        // On compare le texte brut pour voir s'il y a un changement réel de données
                        // sans s'arrêter aux différences de whitespace ou de scripts
                        if (newContent.innerText !== currentContent.innerText) {
                            currentContent.innerHTML = newContent.innerHTML;
                            
                            // Ré-appliquer la section active après le refresh
                            const urlParams = new URLSearchParams(window.location.search);
                            const section = urlParams.get('section') || 'dashboard';
                            showSection(section);
                            
                            // Ré-initialiser les événements pour les nouveaux boutons
                            initAdminEvents();
                            
                            console.log('Données administrateur mises à jour.');
                        }
                    }
                })
                .catch(err => console.error('Erreur de rafraîchissement Admin:', err));
        }, 30000);
    </script>
</body>
</html>
