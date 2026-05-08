<?php
// Afficher les erreurs PHP pour le débogage
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'db.php';
require_once 'dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;

session_start();

// Vérifier si l'utilisateur est connecté et a le rôle livreur
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'livreur') {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = '';
$user_phone = '';

// Récupérer les infos du livreur
$stmt = $conn->prepare("SELECT nom, postnom, prenom, telephone FROM utilisateur WHERE id_utilisateur = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $user_name = $user['nom'] . ' ' . $user['postnom'] . ' ' . $user['prenom'];
    $user_phone = $user['telephone'];
}
$stmt->close();

// Récupérer la liste des livraisons assignées au livreur (statut = 'expédié')
$deliveries = [];
$stmt = $conn->prepare("SELECT id_livraison, id_commande, noms_destinateur, sexe_destinateur, adresse_livraison, tel_destinateur, statut FROM livraison WHERE id_utilisateur = ? AND statut = 'Expédiée'");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $deliveries[] = $row;
}
$stmt->close();

// Traitement de la validation de commande
$invoice_error = '';
$invoice_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['validate_order'])) {
    $commande_id = isset($_POST['commande_id']) ? intval($_POST['commande_id']) : 0;
    
    if ($commande_id > 0) {
        try {
            // Récupérer la référence de la commande pour le nom du fichier
            $stmt_ref = $conn->prepare("SELECT reference_commande FROM commande WHERE id_commande = ?");
            $stmt_ref->bind_param('i', $commande_id);
            $stmt_ref->execute();
            $result_ref = $stmt_ref->get_result();
            $reference = $result_ref->fetch_assoc()['reference_commande'];
            $stmt_ref->close();
            
            // Générer la facture PDF avec la référence
            $invoice_path = 'factures/facture_' . $reference . '.pdf';
            
            // Créer le dossier factures s'il n'existe pas
            if (!file_exists('factures')) {
                mkdir('factures', 0777, true);
            }
            
            // Configuration des options DomPDF
            $options = new Options();
            $options->set('defaultFont', 'Arial');
            $options->set('isRemoteEnabled', true);
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', false);
            
            // Créer le PDF avec DomPDF
            $dompdf = new Dompdf($options);
            
            // Récupérer les détails de la commande pour le template
            $stmt2 = $conn->prepare("SELECT c.reference_commande, c.date_commande, c.statut, l.noms_destinateur, l.adresse_livraison, l.tel_destinateur FROM commande c JOIN livraison l ON c.id_commande = l.id_commande WHERE c.id_commande = ?");
            $stmt2->bind_param('i', $commande_id);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            $cmd = $result2->fetch_assoc();
            
            // Récupérer les articles
            $stmt3 = $conn->prepare("SELECT cc.quantite, cc.prix_unitaire, a.nom_article FROM contenu_commande cc JOIN article a ON cc.id_article = a.id_article WHERE cc.id_commande = ?");
            $stmt3->bind_param('i', $commande_id);
            $stmt3->execute();
            $result3 = $stmt3->get_result();
            
            $articles = [];
            $totalHT = 0;
            while ($article = $result3->fetch_assoc()) {
                $sous_total = $article['quantite'] * $article['prix_unitaire'];
                $totalHT += $sous_total;
                $articles[] = [
                    'name' => $article['nom_article'],
                    'quantity' => $article['quantite'],
                    'price' => $article['prix_unitaire'],
                    'total' => $sous_total
                ];
            }
            
            // Calculer TVA (16%) et TTC
            $tva = $totalHT * 0.16;
            $ttc = $totalHT + $tva;
            
            // Préparer les données pour le template
            $invoiceData = [
                'invoice_number' => 'FACTURE-' . $reference,
                'invoice_date' => date('d/m/Y'),
                'company' => [
                    'name' => 'WENZE YA KIN',
                    'address' => 'Service de Livraison à Domicile',
                    'siret' => '',
                    'email' => 'contact@wenzeyakin.com',
                    'phone' => '+243 894 934 665'
                ],
                'client' => [
                    'name' => $cmd['noms_destinateur'],
                    'address' => $cmd['adresse_livraison'],
                    'email' => '',
                    'phone' => $cmd['tel_destinateur']
                ],
                'items' => $articles,
                'reference' => $cmd['reference_commande'],
                'date_commande' => $cmd['date_commande'],
                'totalHT' => $totalHT,
                'tva' => $tva,
                'ttc' => $ttc
            ];
            
            // Génération du HTML pour la facture
            ob_start();
            ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture <?= htmlspecialchars($invoiceData['invoice_number']) ?></title>
    <style>
        @page {
            margin: 0;
            size: A5;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9px;
            color: #2A2A2A;
            background: #FFFFFF;
        }

        /* ====== HEADER ====== */
        .header-band {
            background-color: #FFFFFF;
            padding: 25px 24px 20px 24px;
            border-bottom: 1px solid #EEEEEE;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-logo-cell {
            width: 50%;
            vertical-align: middle;
            text-align: center;
        }

        .header-logo-cell img {
            height: 65px;
            display: block;
            margin: 0 auto 10px auto;
        }

        .brand-name {
            font-family: Impact, Arial Narrow, sans-serif;
            font-size: 22px;
            font-weight: 900;
            color: #2A2A2A;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .brand-sub {
            font-size: 8px;
            color: #555555;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .header-invoice-cell {
            width: 50%;
            vertical-align: middle;
            text-align: right;
        }

        .invoice-label {
            font-family: Impact, Arial Narrow, sans-serif;
            font-size: 28px;
            font-weight: 900;
            color: #2A2A2A;
            letter-spacing: 4px;
        }

        .invoice-num {
            font-size: 9px;
            color: #2A2A2A;
            margin-top: 5px;
            letter-spacing: 0.5px;
            font-weight: bold;
        }

        .invoice-date {
            font-size: 9px;
            color: #555555;
            margin-top: 3px;
        }

        /* ====== ACCENT STRIPE ====== */
        .accent-stripe {
            background-color: #2A2A2A;
            border-bottom: 1px solid #CCCCCC;
            padding: 8px 24px;
        }

        .stripe-table {
            width: 100%;
            border-collapse: collapse;
        }

        .stripe-item {
            font-size: 8px;
            color: #FFFFFF;
            padding-right: 24px;
        }

        .stripe-item span {
            font-weight: 700;
            color: #FFFFFF;
        }

        /* ====== BODY ====== */
        .body-wrap {
            padding: 16px 24px;
        }

        /* Info Boxes */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }

        .info-box {
            width: 50%;
            vertical-align: top;
            padding: 12px 14px;
        }

        .info-box-inner {
            border-left: 3px solid #2A2A2A;
            padding-left: 10px;
        }

        .info-box-right .info-box-inner {
            border-left: 3px solid #2A2A2A;
        }

        .info-box-label {
            font-size: 6.5px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #2A2A2A;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .info-box-right .info-box-label {
            color: #2A2A2A;
        }

        .info-name {
            font-size: 10px;
            font-weight: 700;
            color: #2A2A2A;
            margin-bottom: 3px;
        }

        .info-line {
            font-size: 8px;
            color: #333333;
            margin-bottom: 2px;
        }

        /* ====== PRODUCTS TABLE ====== */
        .section-title {
            font-size: 7px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #2A2A2A;
            font-weight: 700;
            margin-bottom: 8px;
            padding-bottom: 4px;
            border-bottom: 1px solid #2A2A2A;
        }

        .products-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }

        .products-table thead tr {
            background-color: #2A2A2A;
        }

        .products-table thead th {
            color: #FFFFFF;
            font-size: 7.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 7px 8px;
            text-align: left;
        }

        .products-table thead th.text-right {
            text-align: right;
        }

        .products-table tbody tr.row-odd {
            background-color: #FFFFFF;
        }

        .products-table tbody tr.row-even {
            background-color: #F2F2F2;
        }

        .products-table td {
            padding: 7px 8px;
            font-size: 8.5px;
            color: #2A2A2A;
            border-bottom: 1px solid #CCCCCC;
        }

        .td-right {
            text-align: right;
        }

        .td-product {
            font-weight: 600;
        }

        /* ====== TOTALS ====== */
        .totals-wrap {
            width: 100%;
            border-collapse: collapse;
        }

        .totals-spacer {
            width: 50%;
        }

        .totals-box {
            width: 50%;
            vertical-align: top;
        }

        .totals-inner {
            border: 1px solid #CCCCCC;
        }

        .total-row-table {
            width: 100%;
            border-collapse: collapse;
        }

        .trow-label {
            padding: 5px 10px;
            font-size: 8px;
            color: #333333;
        }

        .trow-value {
            padding: 5px 10px;
            font-size: 8px;
            color: #2A2A2A;
            font-weight: 600;
            text-align: right;
        }

        .trow-divider td {
            border-bottom: 1px dashed #CCCCCC;
        }

        .trow-grand {
            background-color: #2A2A2A;
        }

        .trow-grand td {
            padding: 8px 10px;
        }

        .trow-grand .trow-label {
            font-size: 9px;
            font-weight: 700;
            color: #FFFFFF;
            padding: 8px 10px;
        }

        .trow-grand .trow-value {
            font-size: 10px;
            font-weight: 900;
            color: #FFFFFF;
            padding: 8px 10px;
        }

        /* ====== FOOTER ====== */
        .footer-band {
            background-color: #FFFFFF;
            padding: 10px 24px;
            margin-top: 20px;
            border-top: 1px solid #EEEEEE;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }

        .footer-left {
            font-size: 7px;
            color: #555555;
            vertical-align: middle;
        }

        .footer-right {
            font-size: 7px;
            color: #555555;
            text-align: right;
            vertical-align: middle;
        }

        .footer-thanks {
            font-size: 8px;
            color: #2A2A2A;
            font-weight: 700;
            text-align: center;
            padding: 5px 0 2px;
        }
    </style>
</head>
<body>

    <!-- ===== HEADER ===== -->
    <div class="header-band">
        <table class="header-table">
            <tr>
                <td class="header-logo-cell">
                    <?php
                        $logo_path = __DIR__ . '/multimedias/logo.png';
                        if (file_exists($logo_path)) {
                            $logo_data = base64_encode(file_get_contents($logo_path));
                            $logo_mime = 'image/png';
                            echo '<img src="data:' . $logo_mime . ';base64,' . $logo_data . '" alt="Wenze Ya Kin">';
                        }
                    ?>
                    <div class="brand-name">WENZE YA KIN</div>
                    <div class="brand-sub">Redéfinir le commerce à Kinshasa</div>
                </td>
                <td class="header-invoice-cell">
                    <div class="invoice-label">FACTURE</div>
                    <div class="invoice-num">N° <?= htmlspecialchars($invoiceData['invoice_number']) ?></div>
                    <div class="invoice-date">Date : <?= htmlspecialchars($invoiceData['invoice_date']) ?></div>
                </td>
            </tr>
        </table>
    </div>

    <!-- ===== ACCENT STRIPE ===== -->
    <div class="accent-stripe">
        <table class="stripe-table">
            <tr>
                <td class="stripe-item">Réf. commande : <span><?= htmlspecialchars($invoiceData['reference']) ?></span></td>
                <td class="stripe-item">Date commande : <span><?= date('d/m/Y', strtotime($invoiceData['date_commande'])) ?></span></td>
                <td class="stripe-item" style="text-align:right;">Statut : <span>Livrée</span></td>
            </tr>
        </table>
    </div>

    <!-- ===== BODY ===== -->
    <div class="body-wrap">

        <!-- Info Blocks -->
        <table class="info-table">
            <tr>
                <td class="info-box" style="padding-left:0;">
                    <div class="info-box-inner">
                        <div class="info-box-label">Émetteur</div>
                        <div class="info-name"><?= htmlspecialchars($invoiceData['company']['name']) ?></div>
                        <div class="info-line"><?= htmlspecialchars($invoiceData['company']['address']) ?></div>
                        <div class="info-line"><?= htmlspecialchars($invoiceData['company']['email']) ?></div>
                        <div class="info-line"><?= htmlspecialchars($invoiceData['company']['phone']) ?></div>
                    </div>
                </td>
                <td class="info-box info-box-right" style="padding-right:0;">
                    <div class="info-box-inner">
                        <div class="info-box-label">Destinataire</div>
                        <div class="info-name"><?= htmlspecialchars($invoiceData['client']['name']) ?></div>
                        <div class="info-line"><?= htmlspecialchars($invoiceData['client']['address']) ?></div>
                        <div class="info-line"><?= htmlspecialchars($invoiceData['client']['phone']) ?></div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Products -->
        <div class="section-title">Détail des articles</div>
        <table class="products-table">
            <thead>
                <tr>
                    <th style="width:45%;">Produit</th>
                    <th style="width:15%;" class="text-right">Qté</th>
                    <th style="width:20%;" class="text-right">P.U (FC)</th>
                    <th style="width:20%;" class="text-right">Total (FC)</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 0; foreach ($invoiceData['items'] as $item): ?>
                <tr class="<?= ($i % 2 === 0) ? 'row-odd' : 'row-even' ?>">
                    <td class="td-product"><?= htmlspecialchars($item['name']) ?></td>
                    <td class="td-right"><?= htmlspecialchars($item['quantity']) ?></td>
                    <td class="td-right"><?= number_format($item['price'], 0, ',', ' ') ?></td>
                    <td class="td-right"><?= number_format($item['total'], 0, ',', ' ') ?></td>
                </tr>
                <?php $i++; endforeach; ?>
            </tbody>
        </table>

        <!-- Totals -->
        <table class="totals-wrap">
            <tr>
                <td class="totals-spacer"></td>
                <td class="totals-box">
                    <div class="totals-inner">
                        <table class="total-row-table">
                            <tr class="trow-divider">
                                <td class="trow-label">Sous-total HT</td>
                                <td class="trow-value"><?= number_format($invoiceData['totalHT'], 0, ',', ' ') ?> FC</td>
                            </tr>
                            <tr class="trow-divider">
                                <td class="trow-label">TVA (16%)</td>
                                <td class="trow-value"><?= number_format($invoiceData['tva'], 0, ',', ' ') ?> FC</td>
                            </tr>
                            <tr class="trow-grand">
                                <td class="trow-label">TOTAL TTC</td>
                                <td class="trow-value"><?= number_format($invoiceData['ttc'], 0, ',', ' ') ?> FC</td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

    </div>

    <!-- ===== FOOTER ===== -->
    <div class="footer-band">
        <div class="footer-thanks">Merci pour votre confiance !</div>
        <table class="footer-table">
            <tr>
                <td class="footer-left"><?= htmlspecialchars($invoiceData['company']['email']) ?></td>
                <td class="footer-right"><?= htmlspecialchars($invoiceData['company']['phone']) ?></td>
            </tr>
        </table>
    </div>

</body>
</html>
            <?php
            $html = ob_get_clean();
            
            // Charger le HTML dans DomPDF
            $dompdf->loadHtml($html);
            
            // Configuration du format et de l'orientation
            $dompdf->setPaper('A5', 'portrait');
            
            // Rendu du PDF
            $dompdf->render();
            
            $stmt3->close();
            $stmt2->close();
            
            // Sauvegarder le PDF avec DomPDF
            file_put_contents($invoice_path, $dompdf->output());
            
            // Insérer dans la table facture
            $stmt4 = $conn->prepare("INSERT INTO facture (id_commande, pdf_path, date_generation) VALUES (?, ?, NOW())");
            $stmt4->bind_param('is', $commande_id, $invoice_path);
            $stmt4->execute();
            $stmt4->close();
            
            // Mettre à jour le statut de la livraison à "Livrée" avec la date de livraison
            $stmt5 = $conn->prepare("UPDATE livraison SET statut = 'Livrée', date_livraison = NOW() WHERE id_commande = ?");
            $stmt5->bind_param('i', $commande_id);
            $stmt5->execute();
            $stmt5->close();
            
            // Mettre à jour le statut de la commande à "Complétée"
            $stmt6 = $conn->prepare("UPDATE commande SET statut = 'Complétée' WHERE id_commande = ?");
            $stmt6->bind_param('i', $commande_id);
            $stmt6->execute();
            $stmt6->close();
            
            // Rediriger pour éviter le resoumission du formulaire
            header('Location: tb_livreur.php?success=1&file=' . urlencode($invoice_path));
            exit();
            
        } catch (Exception $e) {
            $invoice_error = 'Erreur lors de la validation de la commande: ' . $e->getMessage();
        }
    }
}

// Vérifier les messages de succès via GET
if (isset($_GET['success']) && $_GET['success'] == 1 && isset($_GET['file'])) {
    $invoice_success = 'Facture générée avec succès! <a href="' . htmlspecialchars($_GET['file']) . '" target="_blank">Télécharger</a>';
    // Nettoyer l'URL pour éviter le message de resoumission
    echo '<script>window.history.replaceState({}, document.title, "tb_livreur.php");</script>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Livreur - Wenze ya Kin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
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
            --success: #48BB78;
            --warning: #ECC94B;
            --error: #F56565;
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
            flex-direction: column;
        }

        /* Header */
        header {
            background: white;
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
        }

        .logo {
            cursor: pointer;
            flex-shrink: 0;
            text-decoration: none;
            transform: translateY(5px);
        }

        .logo img {
            height: 100px;
            width: auto;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .logout-btn {
            background: #FEE2E2;
            color: #EF4444;
            padding: 0.6rem 1.2rem;
            border-radius: 12px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: 0.3s;
        }

        .logout-btn:hover {
            background: #FECACA;
            transform: translateY(-2px);
        }

        .main-content {
            flex: 1;
            padding: 110px 2rem 3rem;
            max-width: 1280px;
            margin: 0 auto;
            width: 100%;
        }

        .section {
            background: white;
            padding: 2.5rem;
            border-radius: 32px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.05);
            margin-bottom: 2.5rem;
            border: 1px solid var(--border-soft);
        }

        .section h2 {
            color: var(--anthracite);
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--sand-light);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .section h2 i {
            color: var(--terracotta);
        }

        /* Section 1 - Deliveries list */
        .deliveries-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
        }

        .delivery-card {
            background: var(--cream);
            padding: 1.5rem;
            border-radius: 20px;
            border: 1px solid var(--border-soft);
            transition: all 0.3s ease;
            position: relative;
        }

        .delivery-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            border-color: var(--terracotta-soft);
        }

        .delivery-card h3 {
            color: var(--anthracite);
            font-size: 1.2rem;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .delivery-card p {
            color: var(--anthracite-light);
            margin: 0.6rem 0;
            font-size: 0.9rem;
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
        }

        .delivery-card p i {
            color: var(--terracotta);
            margin-top: 0.2rem;
            width: 1rem;
        }

        .delivery-card .status {
            display: inline-block;
            padding: 0.4rem 1rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 700;
            margin-top: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .status.en-cours {
            background: #FFFBEB;
            color: #B45309;
            border: 1px solid #FEF3C7;
        }

        .status.livree {
            background: #F0FFF4;
            color: #2F855A;
            border: 1px solid #C6F6D5;
        }

        .no-deliveries {
            text-align: center;
            color: var(--anthracite-light);
            padding: 4rem;
            opacity: 0.6;
        }

        .no-deliveries i {
            font-size: 4rem;
            color: var(--terracotta-soft);
            margin-bottom: 1.5rem;
        }

        /* Section 2 - QR Scanner */
        .qr-scanner-container {
            text-align: center;
        }

        #reader {
            width: 100%;
            max-width: 500px;
            margin: 0 auto 2rem;
            border-radius: 20px;
            overflow: hidden;
            border: 4px solid var(--sand-light) !important;
        }

        .scan-controls {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 16px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
        }

        .btn-primary {
            background: var(--terracotta);
            color: white;
            box-shadow: 0 4px 15px rgba(201, 106, 75, 0.2);
        }

        .btn-primary:hover {
            background: var(--terracotta-deep);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(201, 106, 75, 0.3);
        }

        .btn-secondary {
            background: var(--sand-light);
            color: var(--anthracite);
        }

        .btn-secondary:hover {
            background: var(--border-soft);
        }

        /* Order details */
        .order-details {
            background: var(--cream);
            padding: 2.5rem;
            border-radius: 24px;
            margin-top: 2rem;
            display: none;
            border: 1px solid var(--border-soft);
            text-align: left;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .order-details.show {
            display: block;
        }

        .order-details h3 {
            color: var(--anthracite);
            margin-bottom: 2rem;
            font-size: 1.4rem;
            font-weight: 700;
        }

        .order-details p {
            color: var(--anthracite-light);
            margin: 0.8rem 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
            
        .order-details p strong {
            color: var(--anthracite);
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
        }

        .invoice-form {
            margin-top: 2rem;
        }

        .error-message {
            background: #FFF5F5;
            color: #C53030;
            padding: 1rem 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            border-left: 5px solid var(--error);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .success-message {
            background: #F0FFF4;
            color: #2F855A;
            padding: 1rem 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            border-left: 5px solid var(--success);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .success-message a {
            color: var(--terracotta);
            font-weight: 700;
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 768px) {
            header {
                height: 70px;
            }
            .header-container {
                padding: 0 1.5rem;
            }

            .logo img {
                height: 70px;
            }

            .user-info span {
                display: none;
            }

            .main-content {
                padding: 100px 1.5rem 30px;
            }

            .section {
                padding: 1.5rem;
            }

            .deliveries-list {
                grid-template-columns: 1fr;
            }

            .delivery-card h3 {
                font-size: 0.95rem;
            }

            .delivery-card p {
                font-size: 0.8rem;
            }

            .scan-controls {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                font-size: 0.85rem;
                padding: 0.7rem 1.2rem;
            }

            .section h2 {
                font-size: 1rem;
                margin-bottom: 1.5rem;
            }

            .order-details h3 {
                font-size: 0.95rem;
                margin-bottom: 1.5rem;
            }

            .order-details {
                padding: 1.2rem;
            }

            .order-details p {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.3rem;
                padding-bottom: 0.8rem;
                font-size: 0.8rem;
            }

            .order-details p strong {
                font-size: 0.7rem;
                opacity: 0.7;
            }

            .order-details p span {
                width: 100%;
                font-weight: 600;
                word-break: break-word;
                font-size: 0.85rem;
            }

            .order-details table {
                font-size: 0.75rem;
                display: table;
            }

            .order-details th, .order-details td {
                padding: 0.5rem;
                display: table-cell;
                font-size: 0.75rem;
            }

            .order-details th {
                font-size: 0.7rem;
            }
            
            .order-details thead tr { 
                position: static;
            }
            
            .order-details tr { 
                display: table-row;
            }
            
            .order-details td:before { 
                display: none;
            }

            .order-details .total p,
            #order-total p {
                flex-direction: row !important;
                justify-content: space-between;
                align-items: center;
                padding-bottom: 0.5rem;
                font-size: 0.95rem;
            }

            #order-total p span {
                width: auto;
                text-align: right;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo" style="cursor: default;">
                <img src="multimedias/logo.png" alt="Wenze ya Kin">
            </div>
            <div class="user-info">
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    </header>

    <div class="main-content">
        <!-- Section 1: Liste des livraisons -->
        <div class="section">
            <h2><i class="fas fa-truck"></i> Livraisons a effectuées</h2>
            <?php if (!empty($deliveries)): ?>
                <div class="deliveries-list">
                    <?php foreach ($deliveries as $index => $delivery): ?>
                        <div class="delivery-card">
                            <h3><i class="fas fa-box"></i> Livraison <?php echo $index + 1; ?></h3>
                            <p><i class="fas fa-user"></i> <?php echo htmlspecialchars($delivery['noms_destinateur']); ?></p>
                            <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($delivery['adresse_livraison']); ?></p>
                            <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($delivery['tel_destinateur']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-deliveries">
                    <i class="fas fa-check-circle" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>Aucune livraison expédiée pour le moment.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Section 2: Scanner QR Code -->
        <div class="section">
            <h2><i class="fas fa-qrcode"></i> Scanner QR Code</h2>
            <div class="qr-scanner-container">
                <?php if ($invoice_error): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($invoice_error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($invoice_success): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i> <?php echo $invoice_success; ?>
                    </div>
                <?php endif; ?>
                
                <div id="reader"></div>
                
                <div class="scan-controls">
                    <button class="btn btn-primary" id="scannerToggle" onclick="toggleScanner()">
                        <i class="fas fa-camera"></i> Démarrer le scanner
                    </button>
                    <button class="btn btn-secondary" onclick="switchCamera()">
                        <i class="fas fa-sync-alt"></i> Changer caméra
                    </button>
                </div>
                
                <div id="scan-result" style="margin-top: 20px;"></div>
                
                <!-- Order details -->
                <div id="order-details" class="order-details">
                    <h3>Détails de la commande</h3>
                    <div id="order-info"></div>
                    <div id="order-articles"></div>
                    <div id="order-total" class="total"></div>
                    
                    <form method="POST" class="invoice-form" id="invoiceForm">
                        <input type="hidden" name="commande_id" id="commande_id" value="">
                        <button type="submit" name="validate_order" class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-check-circle"></i> Valider la commande
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let html5QrcodeScanner = null;
        let currentCamera = "environment"; // "environment" = caméra arrière, "user" = caméra avant

        function toggleScanner() {
            const toggleBtn = document.getElementById('scannerToggle');
            
            if (html5QrcodeScanner) {
                // Scanner is running, stop it
                stopScanner();
                toggleBtn.innerHTML = '<i class="fas fa-camera"></i> Démarrer le scanner';
                toggleBtn.className = 'btn btn-primary';
            } else {
                // Scanner is stopped, start it
                startScanner();
                toggleBtn.innerHTML = '<i class="fas fa-stop"></i> Arrêter le scanner';
                toggleBtn.className = 'btn btn-secondary';
            }
        }

        function startScanner() {
            // Vérifier si le navigateur supporte getUserMedia
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('Votre navigateur ne supporte pas l\'accès à la caméra. Veuillez utiliser un navigateur moderne.');
                return;
            }
            
            // Vérifier si le site est en HTTPS
            if (location.protocol !== 'https:' && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                alert('L\'accès à la caméra nécessite une connexion HTTPS. Veuillez accéder au site via HTTPS.');
                return;
            }
            
            html5QrcodeScanner = new Html5Qrcode("reader");
            const config = { fps: 10, qrbox: { width: 250, height: 250 } };
            
            html5QrcodeScanner.start(
                { facingMode: currentCamera },
                config,
                onScanSuccess,
                onScanFailure
            ).catch(err => {
                console.error("Erreur lors du démarrage du scanner:", err);
                let errorMessage = "Erreur lors de l'accès à la caméra: ";
                
                if (err.name === 'NotAllowedError') {
                    errorMessage += "Permission refusée. Veuillez autoriser l'accès à la caméra dans les paramètres de votre navigateur.";
                } else if (err.name === 'NotFoundError') {
                    errorMessage += "Aucune caméra trouvée sur cet appareil.";
                } else if (err.name === 'NotSupportedError') {
                    errorMessage += "Votre navigateur ne supporte pas l'accès à la caméra.";
                } else if (err.name === 'NotReadableError') {
                    errorMessage += "La caméra est déjà utilisée par une autre application.";
                } else {
                    errorMessage += err.message || "Erreur inconnue.";
                }
                
                alert(errorMessage);
                // Réinitialiser le bouton
                const toggleBtn = document.getElementById('scannerToggle');
                toggleBtn.innerHTML = '<i class="fas fa-camera"></i> Démarrer le scanner';
                toggleBtn.className = 'btn btn-primary';
            });
        }

        function stopScanner() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop().then(() => {
                    html5QrcodeScanner.clear();
                    html5QrcodeScanner = null;
                }).catch(err => {
                    console.error("Erreur lors de l'arrêt du scanner:", err);
                });
            }
        }

        function switchCamera() {
            if (!html5QrcodeScanner) {
                return;
            }
            
            // Arrêter le scanner actuel
            html5QrcodeScanner.stop().then(() => {
                html5QrcodeScanner.clear();
                html5QrcodeScanner = null;
                
                // Changer la caméra
                currentCamera = currentCamera === "environment" ? "user" : "environment";
                
                // Redémarrer avec la nouvelle caméra
                startScanner();
            }).catch(err => {
                console.error("Erreur lors du changement de caméra:", err);
            });
        }

        function onScanSuccess(decodedText, decodedResult) {
            stopScanner();
            const toggleBtn = document.getElementById('scannerToggle');
            toggleBtn.innerHTML = '<i class="fas fa-camera"></i> Démarrer le scanner';
            toggleBtn.className = 'btn btn-primary';
            document.getElementById('scan-result').innerHTML = '<p style="color: green;"><i class="fas fa-check"></i> QR Code scanné: ' + decodedText + '</p>';
            
            // Récupérer les détails de la commande via AJAX
            fetch('details_commande.php?reference=' + encodeURIComponent(decodedText))
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayOrderDetails(data);
                    } else {
                        document.getElementById('scan-result').innerHTML = '<p style="color: red;"><i class="fas fa-exclamation-triangle"></i> ' + data.message + '</p>';
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    document.getElementById('scan-result').innerHTML = '<p style="color: red;"><i class="fas fa-exclamation-triangle"></i> Erreur lors de la récupération des détails.</p>';
                });
        }

        function onScanFailure(error) {
            // Ignorer les erreurs de scan normal
        }

        function displayOrderDetails(data) {
            const orderDetails = document.getElementById('order-details');
            const orderInfo = document.getElementById('order-info');
            const orderArticles = document.getElementById('order-articles');
            const orderTotal = document.getElementById('order-total');
            const commandeIdInput = document.getElementById('commande_id');
            const invoiceForm = document.getElementById('invoiceForm');
            
            // Vérifier si la commande est déjà livrée
            if (data.livraison.statut === 'Livrée') {
                // Masquer le formulaire et afficher un message
                invoiceForm.innerHTML = `
                    <div style="padding: 1.5rem; text-align: center; background: #dcfce7; border-radius: 8px; border: 2px solid #16a34a;">
                        <i class="fas fa-check-circle" style="font-size: 3rem; color: #16a34a; margin-bottom: 1rem;"></i>
                        <h4 style="color: #16a34a; margin: 0;">Cette commande a déjà été effectuée</h4>
                        <p style="margin: 0.5rem 0 0 0; color: #16a34a; text-align: center;">Date de livraison: ${data.livraison.date_livraison || 'Non spécifiée'}</p>
                    </div>
                `;
            } else if (data.livraison.statut === 'Annulée') {
                // Afficher un message pour commande annulée
                invoiceForm.innerHTML = `
                    <div style="padding: 1.5rem; text-align: center; background: #fee2e2; border-radius: 8px; border: 2px solid #dc2626;">
                        <i class="fas fa-times-circle" style="font-size: 3rem; color: #dc2626; margin-bottom: 1rem;"></i>
                        <h4 style="color: #dc2626; margin: 0;">Cette commande a été annulée</h4>
                    </div>
                `;
            } else {
                // Afficher le formulaire normal
                invoiceForm.innerHTML = `
                    <input type="hidden" name="commande_id" id="commande_id" value="${data.commande.id_commande}">
                    <button type="submit" name="validate_order" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-check-circle"></i> Valider la commande
                    </button>
                `;
            }
            
            // Afficher les infos de la commande
            orderInfo.innerHTML = `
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
            `;
            
            // Afficher les articles
            let articlesHtml = '<table><thead><tr><th>Article</th><th>Qté</th><th>PU</th></tr></thead><tbody>';
            let totalHT = 0;
            
            data.articles.forEach(article => {
                const sousTotal = article.quantite * article.prix_unitaire;
                totalHT += sousTotal;
                articlesHtml += `
                    <tr>
                        <td data-label="Article">${article.nom_article}</td>
                        <td data-label="Qté">${article.quantite}</td>
                        <td data-label="PU">${article.prix_unitaire} FC</td>
                    </tr>
                `;
            });
            
            articlesHtml += '</tbody></table>';
            orderArticles.innerHTML = articlesHtml;
            
            // Calculer TVA (16%) et TTC
            const tva = totalHT * 0.16;
            const ttc = totalHT + tva;
            
            orderTotal.innerHTML = `
                <p><strong>SOUS-TOTAL HT</strong> <span>${totalHT} FC</span></p>
                <p><strong>TVA (16%)</strong> <span>${tva} FC</span></p>
                <p><strong>TTC</strong> <span>${ttc} FC</span></p>
            `;
            
            // Définir l'ID de la commande
            commandeIdInput.value = data.commande.id_commande;
            
            // Afficher la section
            orderDetails.classList.add('show');
        }
    </script>
    <script>
        // Rafraîchissement automatique silencieux toutes les 30 secondes
        setInterval(function() {
            // Ne pas rafraîchir si :
            // 1. Un modal est ouvert
            // 2. Le scanner est actif
            // 3. Les détails d'une commande sont affichés (pour éviter de perdre la vue)
            const orderDetails = document.getElementById('order-details');
            if (document.querySelector('.modal[style*="display: block"]') || 
                document.querySelector('.modal-content[style*="display: block"]') ||
                (typeof html5QrcodeScanner !== 'undefined' && html5QrcodeScanner !== null) ||
                (orderDetails && orderDetails.classList.contains('show'))) {
                return;
            }

            fetch(window.location.href)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newContent = doc.querySelector('.main-content');
                    const currentContent = document.querySelector('.main-content');
                    
                    if (newContent && currentContent && newContent.innerHTML !== currentContent.innerHTML) {
                        currentContent.innerHTML = newContent.innerHTML;
                        console.log('Tableau de bord mis à jour automatiquement.');
                    }
                })
                .catch(err => console.error('Erreur de rafraîchissement:', err));
        }, 30000);
    </script>
</body>
</html>