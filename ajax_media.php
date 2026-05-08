<?php
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_media') {
        $articleId = $_POST['article_id'] ?? 0;
        
        if (!$articleId || !isset($_FILES['media_file'])) {
            echo json_encode(['success' => false, 'message' => 'Données manquantes']);
            exit;
        }
        
        $file = $_FILES['media_file'];
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileError = $file['error'];
        
        if ($fileError !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'upload']);
            exit;
        }
        
        if ($fileSize > 10 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'Fichier trop volumineux (max 10MB)']);
            exit;
        }
        
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'video/webm', 'video/ogg', 'audio/mp3', 'audio/wav', 'audio/ogg'];
        $fileType = mime_content_type($fileTmpName);
        
        // Log pour debug
        error_log("DEBUG: Fichier: $fileName, Taille: $fileSize, MIME détecté: $fileType");
        
        if (!in_array($fileType, $allowedTypes)) {
            echo json_encode(['success' => false, 'message' => 'Type de fichier non autorisé. MIME: ' . $fileType]);
            exit;
        }
        
        $uploadDir = __DIR__ . '/multimedias/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
        $uniqueFileName = uniqid('media_', true) . '.' . $fileExtension;
        $filePath = $uploadDir . $uniqueFileName;
        
        if (move_uploaded_file($fileTmpName, $filePath)) {
            try {
                $url = 'multimedias/' . $uniqueFileName;
                $stmt = $conn->prepare("INSERT INTO multimedia (id_article, url) VALUES (?, ?)");
                $stmt->bind_param('is', $articleId, $url);
                
                if ($stmt->execute()) {
                    echo json_encode([
                        'success' => true, 
                        'message' => 'Média ajouté avec succès',
                        'url' => $url,
                        'id_multimedia' => $conn->insert_id
                    ]);
                } else {
                    unlink($filePath);
                    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'insertion']);
                }
            } catch (Exception $e) {
                unlink($filePath);
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur lors du déplacement du fichier']);
        }
        
    } elseif ($action === 'delete_media') {
        $mediaId = $_POST['media_id'] ?? 0;
        
        if (!$mediaId) {
            echo json_encode(['success' => false, 'message' => 'ID du média manquant']);
            exit;
        }
        
        try {
            // Récupérer l'URL du média avant suppression
            $stmt = $conn->prepare("SELECT url FROM multimedia WHERE id_multimedia = ?");
            $stmt->bind_param('i', $mediaId);
            $stmt->execute();
            $result = $stmt->get_result();
            $media = $result->fetch_assoc();
            
            if (!$media) {
                echo json_encode(['success' => false, 'message' => 'Média non trouvé']);
                exit;
            }
            
            // Supprimer de la base de données
            $stmt = $conn->prepare("DELETE FROM multimedia WHERE id_multimedia = ?");
            $stmt->bind_param('i', $mediaId);
            $result = $stmt->execute();
            
            if ($result) {
                // Supprimer le fichier physique du dossier images
                $filePath = __DIR__ . '/' . $media['url'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                
                echo json_encode(['success' => true, 'message' => 'Média supprimé avec succès']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
        }
    } elseif ($action === 'update_article') {
        $articleId = $_POST['id_article'] ?? 0;
        $nom = $_POST['nom_article'] ?? '';
        $description = $_POST['description'] ?? '';
        $prix = $_POST['prix_unitaire'] ?? 0;
        
        if (!$articleId || !$nom || $prix <= 0) {
            echo json_encode(['success' => false, 'message' => 'Données manquantes ou invalides']);
            exit;
        }
        
        try {
            $stmt = $conn->prepare("UPDATE article SET nom_article = ?, description = ?, prix_unitaire = ? WHERE id_article = ?");
            $stmt->bind_param('ssdi', $nom, $description, $prix, $articleId);
            $result = $stmt->execute();
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Article mis à jour avec succès']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
        }
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>
