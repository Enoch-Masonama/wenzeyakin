<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'db.php';

// Empêcher l'affichage direct des warnings qui pourraient casser la réponse JSON
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');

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

// Handler AJAX pour la création de la commande
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	header('Content-Type: application/json; charset=utf-8');
	// Ne pas afficher les warnings/alerts dans la réponse JSON (prévenir les réponses non-JSON côté client)
	@ini_set('display_errors', '0');
	@ini_set('display_startup_errors', '0');
	error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);

	// Helper: envoie une réponse JSON + log pour débogage
	$raw = null;
	$debugFile = __DIR__ . '/commande_debug.log';
	@file_put_contents($debugFile, "[".date('Y-m-d H:i:s')."] DEBUG: POST handler start\n", FILE_APPEND);
	function respond($payload) {
		global $raw, $conn;
		$logFile = __DIR__ . '/commande_debug.log';
		$entry = "[" . date('Y-m-d H:i:s') . "]\n";
		$entry .= "RAW_REQUEST: " . substr((string)$raw, 0, 10000) . "\n";
		$entry .= "RESPONSE: " . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n";
		if (isset($conn) && $conn instanceof mysqli) { $entry .= "DB_ERROR: " . $conn->error . "\n"; }
		@file_put_contents($logFile, $entry, FILE_APPEND);
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode($payload);
		exit;
	}

	$raw = file_get_contents('php://input');
	@file_put_contents($debugFile, "[".date('Y-m-d H:i:s')."] DEBUG: raw length=".strlen((string)$raw)."\n", FILE_APPEND);
	$data = json_decode($raw, true);
	if (!$data) {
		@file_put_contents($debugFile, "[".date('Y-m-d H:i:s')."] DEBUG: json_decode failed or empty data\n", FILE_APPEND);
		respond(['success' => false, 'message' => 'Données invalides.']);
	}

	$client_name = isset($data['client_name']) ? trim($data['client_name']) : '';
	$client_gender = isset($data['client_gender']) ? trim($data['client_gender']) : '';
	$client_address = isset($data['client_address']) ? trim($data['client_address']) : '';
	$client_phone = isset($data['client_phone']) ? trim($data['client_phone']) : '';
	$cart = isset($data['cart']) && is_array($data['cart']) ? $data['cart'] : [];

	if ($client_name === '' || $client_gender === '' || $client_address === '' || $client_phone === '') {
		respond(['success' => false, 'message' => 'Veuillez remplir tous les champs du formulaire.']);
	}

	// Calculer total (en FC attendu)
	$totalHT_FC = 0;
	foreach ($cart as $item) {
		$qty = isset($item['quantite']) ? (int)$item['quantite'] : 1;
		$price = isset($item['prix_unitaire']) ? floatval($item['prix_unitaire']) : 0;
		$totalHT_FC += $qty * $price;
	}

	// Générer la référence AVANT d'insérer pour éviter la contrainte UNIQUE sur reference_commande
	$today = date('Y-m-d');
	$countResult = $conn->query("SELECT COUNT(*) FROM commande WHERE DATE(date_commande) = '" . $conn->real_escape_string($today) . "'");
	$count = 0;
	if ($countResult) { $rowCnt = $countResult->fetch_row(); if ($rowCnt) { $count = (int)$rowCnt[0]; } }
	$numero = str_pad($count + 1, 3, '0', STR_PAD_LEFT);
	$reference = 'CMD' . date('dmy') . $numero;

	// Préparer le chemin du QR et créer le dossier si besoin
	$qrDir = __DIR__ . '/qr';
	if (!is_dir($qrDir)) { @mkdir($qrDir, 0755, true); }
	$qrFilename = 'qr_' . $reference . '.png';
	$qrPath = 'qr/' . $qrFilename;
	$qrFullPath = __DIR__ . '/' . $qrPath;
	$qrText = $reference;

	// Insérer directement la commande avec la référence et le chemin QR
	$stmt = $conn->prepare("INSERT INTO commande (reference_commande, qr_code_path, date_commande, statut) VALUES (?, ?, NOW(), 'En attente')");
	if (!$stmt) { respond(['success' => false, 'message' => 'Erreur base (commande insert): ' . $conn->error]); }
	$stmt->bind_param('ss', $reference, $qrPath);
	$stmt->execute();
	$commande_id = $conn->insert_id;
	@file_put_contents($debugFile, "[".date('Y-m-d H:i:s')."] DEBUG: inserted commande_id={$commande_id}, reference={$reference}, qr={$qrPath}\n", FILE_APPEND);
	$stmt->close();

	// Chercher qrlib.php dans lib/ d'abord, puis à la racine
	$qrlibCandidates = [__DIR__ . '/lib/qrlib.php', __DIR__ . '/qrlib.php'];
	$qrlibFound = null;
	foreach ($qrlibCandidates as $p) {
		@file_put_contents($debugFile, "[".date('Y-m-d H:i:s')."] DEBUG: checking qrlib candidate=".$p." exists=".(file_exists($p)?'yes':'no')."\n", FILE_APPEND);
		if (file_exists($p)) { $qrlibFound = $p; break; }
	}
	if ($qrlibFound) {
		@file_put_contents($debugFile, "[".date('Y-m-d H:i:s')."] DEBUG: including qrlib={$qrlibFound}\n", FILE_APPEND);
		include_once $qrlibFound;

		// Vérifier la présence de l'extension GD (nécessaire pour la génération PNG)
		if (!extension_loaded('gd') || !function_exists('imagepng') || !function_exists('imagecreate')) {
			respond(['success' => false, 'message' => 'Extension GD manquante. Activez l\'extension GD (php_gd2) dans votre php.ini et redémarrez Apache.']);
		}

		// S'assurer que le dossier de sortie existe et est inscriptible
		if (!is_dir($qrDir) && !@mkdir($qrDir, 0755, true)) {
			respond(['success' => false, 'message' => 'Impossible de créer le dossier qr. Vérifiez les permissions.']);
		}
		@file_put_contents($debugFile, "[".date('Y-m-d H:i:s')."] DEBUG: qrDir exists and writable\n", FILE_APPEND);
		if (!is_writable($qrDir)) {
			respond(['success' => false, 'message' => 'Le dossier qr n\'est pas inscriptible par PHP. Vérifiez les permissions.']);
		}

		// Convertir les warnings en exceptions durant la génération pour pouvoir les capturer
		$prev_error_handler = set_error_handler(function($severity, $message, $file, $line) {
			throw new ErrorException($message, 0, $severity, $file, $line);
		});
		try {
			// Use lower error correction and a smaller size for reliability
			QRcode::png($qrText, $qrFullPath, QR_ECLEVEL_L, 4);
		} catch (Throwable $e) {
			if ($prev_error_handler !== null) { set_error_handler($prev_error_handler); }
			respond(['success' => false, 'message' => 'Erreur génération QR: ' . $e->getMessage()]);
		}
		if ($prev_error_handler !== null) { set_error_handler($prev_error_handler); }

		if (!file_exists($qrFullPath)) {
			respond(['success' => false, 'message' => 'Échec écriture fichier QR. Vérifiez les permissions du dossier qr.']);
		}
	} else {
		respond(['success' => false, 'message' => 'Bibliothèque qrlib.php introuvable. Placez qrlib.php dans lib/ ou à la racine du projet.']);
	}

	// Insertion initiale utilise maintenant la bonne référence et le chemin QR — pas d'UPDATE nécessaire

	// Insérer les articles de la commande dans `contenu_commande`
	if (!empty($cart)) {
		$itemStmt = $conn->prepare("INSERT INTO contenu_commande (id_commande, id_article, quantite, prix_unitaire) VALUES (?, ?, ?, ?)");
		if (!$itemStmt) { respond(['success' => false, 'message' => 'Erreur base (contenu_commande insert): ' . $conn->error]); }
		
		foreach ($cart as $item) {
			$itemStmt->bind_param('iiid', $commande_id, $item['id_article'], $item['quantite'], $item['prix_unitaire']);
			$itemStmt->execute();
		}
	}

	// Créer la livraison associée avec les informations client et statut "En préparation"
	$livraisonStmt = $conn->prepare("INSERT INTO livraison (id_commande, noms_destinateur, sexe_destinateur, adresse_livraison, tel_destinateur, statut) VALUES (?, ?, ?, ?, ?, 'En préparation')");
	if (!$livraisonStmt) { respond(['success' => false, 'message' => 'Erreur base (livraison insert): ' . $conn->error]); }
	$livraisonStmt->bind_param('issss', $commande_id, $client_name, $client_gender, $client_address, $client_phone);
	$livraisonStmt->execute();
	$livraisonStmt->close();

	respond(['success' => true, 'message' => 'Commande créée avec succès.', 'qr' => $qrPath, 'reference' => $reference, 'commande_id' => $commande_id]);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Valider la commande - Wenze ya Kin</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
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
			line-height: 1.6;
		}

		.container {
			max-width: 1280px;
			margin: 100px auto 40px;
			padding: 0 2rem;
		}

		h1 { 
			text-align: center; 
			color: var(--anthracite); 
			margin-bottom: 3rem; 
			font-size: clamp(2rem, 5vw, 2.8rem);
			font-weight: 700;
			letter-spacing: -0.02em;
		}

		.order-form {
			background: white;
			border-radius: 32px;
			box-shadow: 0 20px 40px rgba(0, 0, 0, 0.05);
			padding: 3rem;
			max-width: 700px;
			margin-left: auto;
			margin-right: auto;
			border: 1px solid var(--border-soft);
			animation: fadeIn 0.6s cubic-bezier(0.4, 0, 0.2, 1);
		}

		@keyframes fadeIn {
			from { opacity: 0; transform: translateY(20px); }
			to { opacity: 1; transform: translateY(0); }
		}

		label { 
			display: block; 
			margin-bottom: 0.8rem; 
			font-weight: 600; 
			color: var(--anthracite);
			font-size: 0.95rem;
		}

		input[type=text], textarea, select { 
			width: 100%; 
			padding: 1.1rem; 
			border: 2px solid var(--sand-light); 
			border-radius: 16px; 
			outline: none;
			font-size: 1rem;
			transition: 0.3s;
			background: white;
			font-family: inherit;
		}

		input[type=text]:focus, textarea:focus, select:focus { 
			border-color: var(--terracotta); 
			box-shadow: 0 0 0 4px rgba(201, 106, 75, 0.05);
		}

		.btn { 
			background: var(--terracotta); 
			color: white; 
			border: none; 
			padding: 0.8rem 1.5rem; 
			border-radius: 50px; 
			cursor: pointer; 
			display: inline-block; 
			text-decoration: none; 
			font-weight: 600;
			font-size: 1.1rem;
			transition: all 0.3s ease;
			box-shadow: 0 4px 15px rgba(201, 106, 75, 0.2);
		}

		.btn:hover { 
			background: var(--terracotta-deep); 
			transform: translateY(-3px); 
			box-shadow: 0 12px 25px rgba(201, 106, 75, 0.3);
		}

		.btn:disabled { background: #ccc; cursor: not-allowed; transform: none; box-shadow: none; }

		.qr-box { 
			text-align: center; 
			margin-top: 3rem; 
			padding: 3rem; 
			background: white;
			border-radius: 32px;
			box-shadow: 0 20px 40px rgba(0, 0, 0, 0.05);
			border: 1px solid var(--border-soft);
		}

		.success-msg { 
			background: #F0FFF4; 
			border-left: 5px solid #48BB78; 
			padding: 1.5rem; 
			border-radius: 16px; 
			color: #22543D;
			font-weight: 600;
			margin-bottom: 2rem;
			font-size: 1.1rem;
		}

		/* Force vertical form layout */
		.order-form form { display: flex; flex-direction: column; gap: 1.5rem; }
		.order-form label { display: flex; flex-direction: column; gap: 0.8rem; }
		.form-actions { display:flex; flex-direction:column; gap:1rem; align-items:stretch; margin-top:1rem; }
		.form-actions .btn { width: 100%; text-align: center; }

		@media (max-width: 768px) {
			.container { margin: 80px 1.5rem 20px; padding: 0; }
			.order-form { padding: 1.5rem; border-radius: 24px; }
			h1 { font-size: 1.5rem; margin-bottom: 1.5rem; }
			label { font-size: 0.85rem; margin-bottom: 0.5rem; }
			input[type=text], textarea, select { padding: 0.8rem; font-size: 0.9rem; border-radius: 12px; }
			.btn { font-size: 1rem; padding: 0.7rem 1.2rem; }
			.success-msg { font-size: 0.95rem; padding: 1rem; }
			.qr-box { padding: 1.5rem; border-radius: 24px; }
			.qr-box h4 { font-size: 1.1rem; }
			.qr-box p { font-size: 0.85rem; }
		}
	</style>
</head>
<body>

<?php include 'header.php'; ?>

<div class="container">
	<h1>Finaliser la commande</h1>

	<div class="order-form">
		<form id="orderForm">
			<label>Nom du client
				<input type="text" id="client_name" required placeholder="Votre nom complet">
			</label>
			<label>Sexe
				<select id="client_gender" required>
					<option value="">Sélectionner</option>
					<option value="M">Masculin</option>
					<option value="F">Féminin</option>
				</select>
			</label>
			<label>Adresse de livraison
				<textarea id="client_address" rows="3" required placeholder="Votre adresse complète"></textarea>
			</label>
			<label>Téléphone
				<input type="text" id="client_phone" required placeholder="Votre numéro de téléphone">
			</label>
			<div class="form-actions">
				<button class="btn" id="placeOrderBtn" type="submit">Valider</button>
				<div id="formStatus" style="color:#666; font-weight: 500;"></div>
			</div>
		</form>
	</div>

	<div id="resultArea"></div>
</div>

<script>
	document.getElementById('orderForm').addEventListener('submit', function(e) {
		e.preventDefault();
		const client_name = document.getElementById('client_name').value.trim();
		const client_gender = document.getElementById('client_gender').value;
		const client_address = document.getElementById('client_address').value.trim();
		const client_phone = document.getElementById('client_phone').value.trim();
		const cart = JSON.parse(localStorage.getItem('cart') || '[]');
		if (!cart.length) { alert('Le panier est vide.'); return; }
		if (!client_name || !client_gender || !client_address || !client_phone) { alert('Veuillez remplir tous les champs.'); return; }

		document.getElementById('placeOrderBtn').disabled = true;
		document.getElementById('formStatus').textContent = 'Envoi en cours...';

		fetch('commande.php', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ client_name, client_gender, client_address, client_phone, cart })
		}).then(async r => {
			const text = await r.text();
			let json = null;
			try {
				json = text ? JSON.parse(text) : null;
			} catch (e) {
				console.error('Réponse serveur non JSON:', text);
				document.getElementById('placeOrderBtn').disabled = false;
				document.getElementById('formStatus').textContent = '';
				alert('Erreur serveur — réponse invalide (voir console)');
				return;
			}

			document.getElementById('placeOrderBtn').disabled = false;
			document.getElementById('formStatus').textContent = '';
			if (!json || !json.success) {
				alert((json && json.message) ? json.message : 'Erreur serveur');
				console.error('Réponse erreur:', json);
				return;
			}

			// Masquer le formulaire
			document.querySelector('.order-form').style.display = 'none';
			document.querySelector('h1').style.display = 'none';

			// Afficher QR et confirmation avec consigne
			const area = document.getElementById('resultArea');
			area.innerHTML = `
					<div class="success-msg">Commande créée avec succès</div>
					<div class="qr-box">
						<h4 style="margin-bottom: 15px;">Code QR de la commande</h4>
						<img src="${json.qr}" alt="QR code" style="max-width:320px; width:100%; height:auto; display:block; margin:10px auto; border-radius: 10px;" />
						<p style="margin: 20px 0; color: var(--anthracite); font-weight: 500; line-height: 1.4;">
							<i class="fas fa-info-circle" style="color: var(--terracotta);"></i> 
							Veuillez récupérer ce code QR et bien le garder car vous en aurez besoin lors de votre livraison.
						</p>
						<p style="margin-top: 15px;"><a class="btn" href="${json.qr}" download="qr_${json.reference}.png">Télécharger le QR</a></p>
					</div>
			`;

			// Vider le panier côté client
			localStorage.removeItem('cart');
			// Mettre à jour compteur s'il existe
			const cartCountMobile = document.getElementById('cartCountMobile');
			if (cartCountMobile) cartCountMobile.innerText = '0';
			
			// Nettoyer tous les champs du formulaire
			document.getElementById('orderForm').reset();
		}).catch(err => {
			document.getElementById('placeOrderBtn').disabled = false;
			document.getElementById('formStatus').textContent = '';
			console.error(err);
			alert('Erreur réseau.');
		});
	});
</script>

</body>
</html>
