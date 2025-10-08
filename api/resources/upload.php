<?php
header('Content-Type: application/json');

require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../config/session.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'instructeur' && $_SESSION['role'] !== 'admin')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

try {
    // Valider les données
    $titre = trim($_POST['titre'] ?? '');
    $type = $_POST['type'] ?? 'document';
    $cours_id = !empty($_POST['cours_id']) ? intval($_POST['cours_id']) : null;
    $description = trim($_POST['description'] ?? '');
    
    if (empty($titre)) {
        throw new Exception('Le titre est requis');
    }
    
    // Vérifier le fichier
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Erreur lors de l\'upload du fichier');
    }
    
    $file = $_FILES['file'];
    $maxSize = 50 * 1024 * 1024; // 50MB
    
    if ($file['size'] > $maxSize) {
        throw new Exception('Le fichier est trop volumineux (max 50MB)');
    }
    
    // Déterminer le type MIME et l'extension
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    // Vérifier le type MIME selon le type de ressource
    $allowedMimes = [
        'pdf' => ['application/pdf'],
        'video' => ['video/mp4', 'video/mpeg', 'video/quicktime', 'video/x-msvideo', 'video/webm'],
        'document' => [
            'application/msword', 
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'text/plain'
        ],
        'image' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'],
        'audio' => ['audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/webm']
    ];
    
    if (!in_array($mimeType, $allowedMimes[$type])) {
        throw new Exception('Type de fichier non autorisé pour ce type de ressource');
    }
    
    // Créer le dossier de destination
    $uploadDir = '../../uploads/resources/' . date('Y/m/');
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Générer un nom unique pour le fichier
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('res_') . '_' . time() . '.' . $extension;
    $uploadPath = $uploadDir . $filename;
    
    // Déplacer le fichier
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        throw new Exception('Erreur lors de l\'enregistrement du fichier');
    }
    
    // URL relative pour la base de données
    $fileUrl = 'uploads/resources/' . date('Y/m/') . $filename;
    
    // Insérer dans la base de données
    $sql = "INSERT INTO ressources (instructeur_id, cours_id, titre, description, type, fichier_url, taille_fichier, mime_type) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        $_SESSION['user_id'],
        $cours_id,
        $titre,
        $description,
        $type,
        $fileUrl,
        $file['size'],
        $mimeType
    ]);
    
    if (!$result) {
        // Supprimer le fichier uploadé en cas d'erreur DB
        unlink($uploadPath);
        throw new Exception('Erreur lors de l\'enregistrement en base de données');
    }
    
    $resourceId = $pdo->lastInsertId();
    
    // Logging de l'action
    $log_sql = "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details) 
                VALUES (?, 'create', 'resource', ?, ?)";
    $log_stmt = $pdo->prepare($log_sql);
    $log_stmt->execute([
        $_SESSION['user_id'],
        $resourceId,
        json_encode([
            'titre' => $titre,
            'type' => $type,
            'fichier' => $file['name'],
            'taille' => $file['size']
        ])
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Ressource uploadée avec succès',
        'resource_id' => $resourceId,
        'file_url' => $fileUrl
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
