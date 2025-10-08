<?php
/**
 * API pour télécharger un certificat en PDF
 * GET /api/certificates/download.php?id=CERTIFICATE_ID
 */

require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../utils/Security.php';

SessionManager::start();

// Vérifier l'authentification
if (!SessionManager::isLoggedIn()) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

$certificateId = $_GET['id'] ?? null;
$userId = SessionManager::getUserId();

if (!$certificateId) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID du certificat requis']);
    exit;
}

try {
    $db = Database::getInstance();

    // Récupérer le certificat avec vérification de propriété
    $stmt = $db->query(
        "SELECT * FROM certificates WHERE id = ? AND user_id = ? AND is_revoked = 0",
        [$certificateId, $userId]
    );

    $certificate = $stmt->fetch();

    if (!$certificate) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Certificat non trouvé ou accès refusé']);
        exit;
    }

    // Vérifier si le fichier du certificat existe
    $certificatePath = $certificate['pdf_url'];

    if (!$certificatePath || !file_exists($certificatePath)) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Fichier certificat non trouvé']);
        exit;
    }

    // Déterminer le type de fichier et l'extension
    $fileExtension = pathinfo($certificatePath, PATHINFO_EXTENSION);
    $contentType = $fileExtension === 'png' ? 'image/png' : 'application/pdf';
    $filename = $certificate['certificate_number'] . '.' . $fileExtension;

    // Envoyer le fichier au navigateur
    header('Content-Type: ' . $contentType);
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($certificatePath));
    header('Cache-Control: private, must-revalidate, post-check=0, pre-check=0, max-age=1');
    header('Pragma: public');
    header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');

    // Nettoyer le buffer de sortie
    if (ob_get_level()) {
        ob_end_clean();
    }

    // Lire et envoyer le fichier
    readfile($certificatePath);

} catch (Exception $e) {
    error_log("Erreur téléchargement certificat: " . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur lors du téléchargement']);
}