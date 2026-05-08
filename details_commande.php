<?php
require_once 'db.php';

header('Content-Type: application/json');

$reference = isset($_GET['reference']) ? trim($_GET['reference']) : '';

if (empty($reference)) {
    echo json_encode(['success' => false, 'message' => 'Référence manquante']);
    exit();
}

// Récupérer les détails de la commande
$stmt = $conn->prepare("SELECT id_commande, reference_commande, taux_conversion, qr_code_path, date_commande, statut FROM commande WHERE reference_commande = ?");
$stmt->bind_param('s', $reference);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Commande non trouvée']);
    exit();
}

$commande = $result->fetch_assoc();
$stmt->close();

// Récupérer les informations de livraison
$stmt2 = $conn->prepare("SELECT noms_destinateur, sexe_destinateur, adresse_livraison, tel_destinateur, date_livraison, statut FROM livraison WHERE id_commande = ?");
$stmt2->bind_param('i', $commande['id_commande']);
$stmt2->execute();
$result2 = $stmt2->get_result();

if ($result2->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Informations de livraison non trouvées']);
    exit();
}

$livraison = $result2->fetch_assoc();
$stmt2->close();

// Récupérer les articles de la commande
$articles = [];
$stmt3 = $conn->prepare("SELECT cc.id_article, cc.quantite, cc.prix_unitaire, a.nom_article FROM contenu_commande cc JOIN article a ON cc.id_article = a.id_article WHERE cc.id_commande = ?");
$stmt3->bind_param('i', $commande['id_commande']);
$stmt3->execute();
$result3 = $stmt3->get_result();

while ($row = $result3->fetch_assoc()) {
    $articles[] = $row;
}
$stmt3->close();

echo json_encode([
    'success' => true,
    'commande' => $commande,
    'livraison' => $livraison,
    'articles' => $articles
]);
