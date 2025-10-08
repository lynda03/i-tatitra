<?php
require_once '../config/constants.php';
require_once '../config/session.php';
require_once '../config/database.php';

header('Content-Type: application/json');

// Démarrer la session sécurisée et vérifier l'authentification
SessionManager::start();

if (!SessionManager::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit();
}

$userId = SessionManager::getUserId();
$method = $_SERVER['REQUEST_METHOD'];

try {
    $db = Database::getInstance();

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            http_response_code(400);
            echo json_encode(['error' => 'Données invalides']);
            exit();
        }

        $messageType = $input['type'] ?? '';
        $targetUserId = intval($input['targetUserId'] ?? 0);

        if (!$targetUserId) {
            http_response_code(400);
            echo json_encode(['error' => 'ID utilisateur cible requis']);
            exit();
        }

        // Vérifier que l'utilisateur cible existe
        $sql = "SELECT id, prenom, nom FROM utilisateurs WHERE id = ?";
        $stmt = $db->query($sql, [$targetUserId]);
        $targetUser = $stmt->fetch();

        if (!$targetUser) {
            http_response_code(404);
            echo json_encode(['error' => 'Utilisateur cible introuvable']);
            exit();
        }

        // Traiter selon le type de message
        switch ($messageType) {
            case 'call-offer':
                handleCallOffer($db, $userId, $targetUserId, $input);
                break;

            case 'call-answer':
                handleCallAnswer($db, $userId, $targetUserId, $input);
                break;

            case 'call-reject':
                handleCallReject($db, $userId, $targetUserId);
                break;

            case 'call-end':
                handleCallEnd($db, $userId, $targetUserId);
                break;

            case 'ice-candidate':
                handleIceCandidate($db, $userId, $targetUserId, $input);
                break;

            default:
                http_response_code(400);
                echo json_encode(['error' => 'Type de message non reconnu']);
                exit();
        }

    } elseif ($method === 'GET') {
        // Récupérer les messages de signalisation en attente
        $sql = "SELECT * FROM webrtc_signals
                WHERE target_user_id = ? AND processed = 0
                ORDER BY created_at ASC";
        $stmt = $db->query($sql, [$userId]);
        $signals = $stmt->fetchAll();

        // Marquer les messages comme traités
        if (!empty($signals)) {
            $signalIds = array_column($signals, 'id');
            $placeholders = str_repeat('?,', count($signalIds) - 1) . '?';
            $sql = "UPDATE webrtc_signals SET processed = 1 WHERE id IN ($placeholders)";
            $db->query($sql, $signalIds);
        }

        echo json_encode(['success' => true, 'signals' => $signals]);

    } else {
        http_response_code(405);
        echo json_encode(['error' => 'Méthode non autorisée']);
    }

} catch (Exception $e) {
    error_log("Erreur WebRTC signaling: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
}

function handleCallOffer($db, $fromUserId, $toUserId, $data) {
    // Enregistrer l'offre d'appel
    $sql = "INSERT INTO webrtc_signals (from_user_id, target_user_id, signal_type, signal_data, created_at)
            VALUES (?, ?, 'call-offer', ?, NOW())";

    $signalData = json_encode([
        'offer' => $data['offer'],
        'callType' => $data['callType'] ?? 'audio',
        'callerName' => $data['callerName'] ?? 'Utilisateur'
    ]);

    $db->query($sql, [$fromUserId, $toUserId, $signalData]);

    // Optionnel : Envoyer une notification push/email
    logCallEvent($db, $fromUserId, $toUserId, 'call_initiated', $data['callType'] ?? 'audio');

    echo json_encode(['success' => true, 'message' => 'Offre d\'appel envoyée']);
}

function handleCallAnswer($db, $fromUserId, $toUserId, $data) {
    // Enregistrer la réponse d'appel
    $sql = "INSERT INTO webrtc_signals (from_user_id, target_user_id, signal_type, signal_data, created_at)
            VALUES (?, ?, 'call-answer', ?, NOW())";

    $signalData = json_encode([
        'answer' => $data['answer']
    ]);

    $db->query($sql, [$fromUserId, $toUserId, $signalData]);

    logCallEvent($db, $fromUserId, $toUserId, 'call_answered');

    echo json_encode(['success' => true, 'message' => 'Réponse d\'appel envoyée']);
}

function handleCallReject($db, $fromUserId, $toUserId) {
    // Enregistrer le rejet d'appel
    $sql = "INSERT INTO webrtc_signals (from_user_id, target_user_id, signal_type, signal_data, created_at)
            VALUES (?, ?, 'call-reject', '{}', NOW())";

    $db->query($sql, [$fromUserId, $toUserId]);

    logCallEvent($db, $fromUserId, $toUserId, 'call_rejected');

    echo json_encode(['success' => true, 'message' => 'Rejet d\'appel envoyé']);
}

function handleCallEnd($db, $fromUserId, $toUserId) {
    // Enregistrer la fin d'appel
    $sql = "INSERT INTO webrtc_signals (from_user_id, target_user_id, signal_type, signal_data, created_at)
            VALUES (?, ?, 'call-end', '{}', NOW())";

    $db->query($sql, [$fromUserId, $toUserId]);

    logCallEvent($db, $fromUserId, $toUserId, 'call_ended');

    echo json_encode(['success' => true, 'message' => 'Fin d\'appel envoyée']);
}

function handleIceCandidate($db, $fromUserId, $toUserId, $data) {
    // Enregistrer le candidat ICE
    $sql = "INSERT INTO webrtc_signals (from_user_id, target_user_id, signal_type, signal_data, created_at)
            VALUES (?, ?, 'ice-candidate', ?, NOW())";

    $signalData = json_encode([
        'candidate' => $data['candidate']
    ]);

    $db->query($sql, [$fromUserId, $toUserId, $signalData]);

    echo json_encode(['success' => true, 'message' => 'Candidat ICE envoyé']);
}

function logCallEvent($db, $fromUserId, $toUserId, $eventType, $callType = null) {
    try {
        $sql = "INSERT INTO call_logs (from_user_id, to_user_id, event_type, call_type, created_at)
                VALUES (?, ?, ?, ?, NOW())";
        $db->query($sql, [$fromUserId, $toUserId, $eventType, $callType]);
    } catch (Exception $e) {
        error_log("Erreur lors du log d'appel: " . $e->getMessage());
    }
}
?>