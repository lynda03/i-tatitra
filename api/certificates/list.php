<?php
/**
 * API pour lister les certificats d'un utilisateur
 * GET /api/certificates/list.php
 */

require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../utils/Security.php';

header('Content-Type: application/json');

SessionManager::start();

try {
    // Vérifier l'authentification
    if (!SessionManager::isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Non authentifié']);
        exit;
    }

    $userId = SessionManager::getUserId();
    $db = Database::getInstance();

    // Récupérer tous les certificats actifs de l'utilisateur
    $stmt = $db->query(
        "SELECT * FROM certificates WHERE user_id = ? AND is_revoked = 0 ORDER BY created_at DESC",
        [$userId]
    );

    $certificates = $stmt->fetchAll();

    // Transformer les données pour l'affichage
    $formattedCertificates = [];
    foreach ($certificates as $cert) {
        $formattedCertificates[] = [
            'id' => $cert['id'],
            'title' => $cert['title'],
            'course_title' => $cert['title'], // Pour compatibilité
            'number' => $cert['certificate_number'],
            'recipient_name' => $cert['recipient_name'],
            'issue_date' => $cert['issue_date'],
            'grade' => $cert['grade'],
            'score' => $cert['score'],
            'type' => $cert['type'],
            'status' => $cert['is_revoked'] ? 'revoked' : 'active',
            'verification_code' => $cert['verification_code'],
            'download_url' => './api/certificates/download.php?id=' . $cert['id'],
            'file_exists' => !empty($cert['pdf_url'])
        ];
    }

    echo json_encode([
        'success' => true,
        'certificates' => $formattedCertificates,
        'total' => count($formattedCertificates)
    ]);

} catch (Exception $e) {
    error_log("Erreur liste certificats: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la récupération des certificats']);
}