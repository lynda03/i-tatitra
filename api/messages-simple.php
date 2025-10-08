<?php
require_once '../config/constants.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../utils/Security.php';

header('Content-Type: application/json');

// Démarrer la session sécurisée et vérifier l'authentification
SessionManager::start();

if (!SessionManager::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit();
}

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    $db = Database::getInstance();

    if ($method === 'GET') {
        $action = $_GET['action'] ?? '';

        if ($action === 'messages') {
            $otherUserId = intval($_GET['user_id'] ?? 0);
            if ($otherUserId) {
                // SÉCURITÉ: Vérifier que l'utilisateur cible existe
                $sql = "SELECT id FROM utilisateurs WHERE id = ?";
                $stmt = $db->query($sql, [$otherUserId]);
                if (!$stmt->fetch()) {
                    http_response_code(404);
                    echo json_encode(['error' => 'Utilisateur cible introuvable']);
                    exit();
                }

                // Récupérer les messages (en excluant les messages supprimés)
                // ISOLATION STRICTE : seuls les messages entre l'utilisateur connecté et l'utilisateur cible
                $sql = "SELECT m.*,
                               u.prenom as sender_prenom,
                               u.nom as sender_nom
                        FROM messages m
                        JOIN utilisateurs u ON m.sender_id = u.id
                        WHERE ((m.sender_id = ? AND m.recipient_id = ?)
                           OR (m.sender_id = ? AND m.recipient_id = ?))
                        AND m.deleted_at IS NULL
                        ORDER BY m.created_at ASC";

                $stmt = $db->query($sql, [$userId, $otherUserId, $otherUserId, $userId]);
                $messages = $stmt->fetchAll();

                // Log de sécurité : enregistrer l'accès aux messages
                error_log("Messages API - ACCÈS SÉCURISÉ: Utilisateur $userId accède à ses messages avec utilisateur $otherUserId (" . count($messages) . " messages)");

                // Marquer les messages comme lus (seulement ceux reçus par l'utilisateur actuel)
                $sql = "UPDATE messages
                        SET is_read = 1
                        WHERE sender_id = ? AND recipient_id = ? AND is_read = 0 AND deleted_at IS NULL";
                $db->query($sql, [$otherUserId, $userId]);

                echo json_encode(['success' => true, 'messages' => $messages]);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'ID utilisateur requis']);
            }
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Action non reconnue']);
        }

    } elseif ($method === 'POST') {
        // Gérer les deux types de requêtes : JSON et FormData
        $action = '';
        $recipientId = 0;
        $content = '';
        $messageType = 'text';
        $filePath = null;

        // Si c'est une requête avec FormData (fichiers)
        if (!empty($_POST)) {
            $action = $_POST['action'] ?? '';
            $recipientId = intval($_POST['recipient_id'] ?? 0);
            $content = trim($_POST['content'] ?? '');
            $messageType = $_POST['message_type'] ?? 'text';
        } else {
            // Sinon c'est du JSON
            $input = json_decode(file_get_contents('php://input'), true);

            if (!$input) {
                http_response_code(400);
                echo json_encode(['error' => 'Données invalides']);
                exit();
            }

            $action = $input['action'] ?? '';
            $recipientId = intval($input['recipient_id'] ?? 0);
            $content = trim($input['content'] ?? '');
            $messageType = $input['message_type'] ?? 'text';
        }

        if ($action === 'send') {
            if (!$recipientId) {
                http_response_code(400);
                echo json_encode(['error' => 'Destinataire requis']);
                exit();
            }

            // Gérer les fichiers uploadés
            if (!empty($_FILES)) {
                $filePath = handleFileUpload($_FILES, $messageType);
                if (!$filePath && $messageType !== 'text') {
                    http_response_code(400);
                    echo json_encode(['error' => 'Erreur lors de l\'upload du fichier']);
                    exit();
                }
            }

            // Si pas de contenu et pas de fichier
            if (!$content && !$filePath) {
                http_response_code(400);
                echo json_encode(['error' => 'Contenu ou fichier requis']);
                exit();
            }

            // SÉCURITÉ: Vérifier que le destinataire existe et n'est pas l'utilisateur connecté
            if ($recipientId === $userId) {
                http_response_code(400);
                echo json_encode(['error' => 'Impossible d\'envoyer un message à soi-même']);
                exit();
            }

            $sql = "SELECT id FROM utilisateurs WHERE id = ?";
            $stmt = $db->query($sql, [$recipientId]);

            if (!$stmt->fetch()) {
                http_response_code(404);
                echo json_encode(['error' => 'Destinataire introuvable']);
                exit();
            }

            // Insérer le message
            $sql = "INSERT INTO messages (sender_id, recipient_id, content, message_type, file_path, created_at)
                    VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt = $db->query($sql, [$userId, $recipientId, $content, $messageType, $filePath]);

            $messageId = $db->getConnection()->lastInsertId();

            // Log de sécurité : enregistrer l'envoi de message
            error_log("Messages API - ENVOI SÉCURISÉ: Utilisateur $userId envoie un message (type: $messageType) à utilisateur $recipientId");

            // Récupérer le message créé avec les infos utilisateur
            $sql = "SELECT m.*, u.prenom as sender_prenom, u.nom as sender_nom
                    FROM messages m
                    JOIN utilisateurs u ON m.sender_id = u.id
                    WHERE m.id = ?";
            $stmt = $db->query($sql, [$messageId]);
            $message = $stmt->fetch();

            echo json_encode(['success' => true, 'message' => $message]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Action non reconnue']);
        }

    } else {
        http_response_code(405);
        echo json_encode(['error' => 'Méthode non autorisée']);
    }

} catch (Exception $e) {
    error_log("Erreur API messages simple: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
}

function handleFileUpload($files, $messageType) {
    // Créer le dossier d'upload s'il n'existe pas
    $uploadDir = dirname(__FILE__) . '/../uploads/messages/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            error_log("Impossible de créer le dossier: $uploadDir");
            return null;
        }
        error_log("Dossier créé: $uploadDir");
    }

    // Forcer les permissions
    chmod($uploadDir, 0777);

    // Log pour debug
    error_log("handleFileUpload appelé avec messageType: " . $messageType);
    error_log("Fichiers reçus: " . print_r(array_keys($files), true));

    // Gérer les différents noms de champs de fichiers
    $fileField = null;
    $fileName = '';

    // Rechercher le bon champ de fichier
    foreach ($files as $key => $file) {
        error_log("Traitement fichier $key: " . print_r($file, true));
        if ($file['error'] === UPLOAD_ERR_OK) {
            $fileField = $file;
            $fileName = $key;
            break;
        }
    }

    if (!$fileField) {
        error_log("Aucun fichier valide trouvé");
        return null;
    }

    error_log("Fichier trouvé: $fileName");

    $originalName = $fileField['name'];
    $fileSize = $fileField['size'];
    $tmpName = $fileField['tmp_name'];
    $fileType = $fileField['type'];

    // Vérifications de sécurité
    $maxSize = 10 * 1024 * 1024; // 10MB
    if ($fileSize > $maxSize) {
        error_log("Fichier trop volumineux: " . $fileSize);
        return null;
    }

    // Extensions autorisées
    $allowedTypes = [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/webm',
        'video/mp4', 'video/webm', 'video/ogg',
        'application/pdf', 'text/plain',
        'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];

    // Pour les messages vocaux, accepter aussi les types vides ou non détectés
    if ($messageType === 'voice' && (empty($fileType) || $fileType === 'application/octet-stream')) {
        // Vérifier l'extension du nom de fichier pour les fichiers audio
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['webm', 'wav', 'mp3', 'ogg'])) {
            error_log("Extension audio non autorisée: " . $ext);
            return null;
        }
        // Continuer le traitement
    } elseif (!in_array($fileType, $allowedTypes)) {
        error_log("Type de fichier non autorisé: " . $fileType . " pour messageType: " . $messageType);
        return null;
    }

    // Générer un nom de fichier unique
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    $fileName = uniqid() . '_' . time() . '.' . $extension;
    $filePath = $uploadDir . $fileName;

    if (move_uploaded_file($tmpName, $filePath)) {
        error_log("Fichier uploadé avec succès: uploads/messages/" . $fileName);
        return 'uploads/messages/' . $fileName;
    } else {
        error_log("Erreur lors du déplacement du fichier vers: " . $filePath);
        error_log("Dossier parent existe: " . (is_dir(dirname($filePath)) ? 'OUI' : 'NON'));
        error_log("Dossier parent accessible: " . (is_writable(dirname($filePath)) ? 'OUI' : 'NON'));
        error_log("Fichier source existe: " . (file_exists($tmpName) ? 'OUI' : 'NON'));
        return null;
    }
}
?>