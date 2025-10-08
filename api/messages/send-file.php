<?php
session_start();
require_once '../../config/database.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

$userId = $_SESSION['user_id'];

// Vérifier la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Vérifier les données
$recipientId = $_POST['recipient_id'] ?? null;

if (!$recipientId) {
    echo json_encode(['success' => false, 'message' => 'Destinataire manquant']);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'upload du fichier']);
    exit;
}

$file = $_FILES['file'];
$maxSize = 10 * 1024 * 1024; // 10 MB

// Vérifier la taille
if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'Le fichier est trop volumineux (max 10MB)']);
    exit;
}

// Types de fichiers autorisés
$allowedTypes = [
    'image/jpeg', 'image/png', 'image/gif', 'image/webp',
    'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'text/plain', 'application/zip'
];

$fileType = mime_content_type($file['tmp_name']);
if (!in_array($fileType, $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Type de fichier non autorisé']);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Créer le dossier uploads s'il n'existe pas
    $uploadDir = '../../uploads/messages/' . date('Y/m/');
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Générer un nom unique pour le fichier
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = uniqid('msg_') . '.' . $extension;
    $filePath = $uploadDir . $fileName;
    $relativePath = 'uploads/messages/' . date('Y/m/') . $fileName;
    
    // Déplacer le fichier
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        throw new Exception('Impossible de sauvegarder le fichier');
    }
    
    // Préparer le contenu du message
    $messageContent = json_encode([
        'type' => 'file',
        'file_name' => $file['name'],
        'file_path' => $relativePath,
        'file_size' => $file['size'],
        'file_type' => $fileType,
        'caption' => $_POST['caption'] ?? ''
    ]);
    
    // Insérer le message dans la base de données
    $stmt = $db->prepare("
        INSERT INTO messages (sender_id, receiver_id, content, message_type, created_at) 
        VALUES (?, ?, ?, 'file', NOW())
    ");
    $stmt->execute([$userId, $recipientId, $messageContent]);
    
    // Créer une notification pour le destinataire
    $stmt = $db->prepare("
        INSERT INTO notifications (user_id, type, title, message, data, created_at) 
        VALUES (?, 'message', 'Nouveau fichier reçu', ?, ?, NOW())
    ");
    
    $notificationMessage = "Vous avez reçu un fichier de {$_SESSION['user_name']}";
    $notificationData = json_encode(['sender_id' => $userId, 'file_name' => $file['name']]);
    $stmt->execute([$recipientId, $notificationMessage, $notificationData]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Fichier envoyé avec succès',
        'file' => [
            'name' => $file['name'],
            'path' => $relativePath,
            'size' => $file['size'],
            'type' => $fileType
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
