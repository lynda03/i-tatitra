<?php
/**
 * API pour générer un certificat
 * POST /api/certificates/generate.php
 */

require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../utils/Security.php';
require_once '../../utils/SimpleCertificateGenerator.php';

header('Content-Type: application/json');

SessionManager::start();

try {
    // Vérifier l'authentification
    if (!SessionManager::isLoggedIn()) {
        error_log("Session check failed - Session data: " . print_r($_SESSION, true));
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Non authentifié',
            'debug' => $_SESSION // Temporaire pour déboguer
        ]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
        exit;
    }

    $userId = SessionManager::getUserId();
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        // Fallback pour les données POST normales
        $courseId = $_POST['courseId'] ?? null;
        $type = $_POST['type'] ?? 'course';
    } else {
        $courseId = $input['courseId'] ?? null;
        $type = $input['type'] ?? 'course';
    }

    if (!$courseId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID du cours requis']);
        exit;
    }

    $db = Database::getInstance();

    // Vérifier si l'utilisateur a déjà un certificat pour ce cours
    $stmt = $db->query(
        "SELECT id, pdf_url FROM certificates WHERE user_id = ? AND course_id = ? AND is_revoked = 0",
        [$userId, $courseId]
    );

    $existingCert = $stmt->fetch();
    if ($existingCert && !empty($existingCert['pdf_url'])) {
        echo json_encode([
            'success' => true,
            'message' => 'Certificat déjà généré pour ce cours',
            'certificate' => [
                'id' => $existingCert['id'],
                'download_url' => './api/certificates/download.php?id=' . $existingCert['id']
            ]
        ]);
        exit;
    }

    // Récupérer les vraies données utilisateur
    $stmt = $db->query("SELECT id, prenom, nom, email FROM utilisateurs WHERE id = ?", [$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        throw new Exception('Utilisateur non trouvé');
    }

    $userInfo = [
        'id' => $user['id'],
        'name' => trim($user['prenom'] . ' ' . $user['nom']),
        'email' => $user['email']
    ];

    // Récupérer les données du cours (simulées pour le moment)
    $courseInfo = [
        'id' => $courseId,
        'title' => $courseId == 1 ? 'Code de la route - Théorie complète' : 'Conduite défensive avancée',
        'description' => 'Formation complète au code de la route français'
    ];

    // Générer le certificat PNG
    $generator = new SimpleCertificateGenerator();
    $certificatePath = $generator->generateCertificate($userInfo, $courseInfo);

    if (!$certificatePath || !file_exists($certificatePath)) {
        throw new Exception('Erreur lors de la génération du fichier certificat');
    }

    // Générer les données du certificat
    $certificateNumber = 'ITT-' . date('Y') . '-' . str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
    $verificationCode = 'VER-' . bin2hex(random_bytes(8));
    $recipientName = $userInfo['name'];

    // Enregistrer le certificat en base de données
    try {
        $stmt = $db->query(
            "INSERT INTO certificates (certificate_number, user_id, course_id, type, title, recipient_name, issue_date, verification_code, pdf_url, is_revoked) VALUES (?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, 0)",
            [
                $certificateNumber,
                $userId,
                $courseId,
                $type,
                "Certificat de Réussite - " . $courseInfo['title'],
                $recipientName,
                $verificationCode,
                $certificatePath
            ]
        );
    } catch (Exception $e) {
        error_log("Erreur SQL certificats détaillée: " . $e->getMessage());
        error_log("Données à insérer: " . print_r([
            $certificateNumber,
            $userId,
            $courseId,
            $type,
            "Certificat de Réussite - " . $courseInfo['title'],
            "Ce certificat atteste que $recipientName a complété avec succès le cours {$courseInfo['title']}",
            $recipientName,
            'A',
            95.0,
            $verificationCode,
            "https://i-tatitra.mg/verify/" . $verificationCode,
            $certificatePath
        ], true));
        throw new Exception('Erreur lors de l\'enregistrement en base de données: ' . $e->getMessage());
    }

    $certificateId = $db->lastInsertId();

    // Retourner les détails du certificat
    echo json_encode([
        'success' => true,
        'message' => 'Certificat généré avec succès',
        'certificate' => [
            'id' => $certificateId,
            'number' => $certificateNumber,
            'verification_code' => $verificationCode,
            'verification_url' => "https://i-tatitra.mg/verify/" . $verificationCode,
            'recipient_name' => $recipientName,
            'course_title' => $courseInfo['title'],
            'score' => 95.0,
            'grade' => 'A',
            'issue_date' => date('Y-m-d'),
            'download_url' => './api/certificates/download.php?id=' . $certificateId
        ]
    ]);

} catch (Exception $e) {
    error_log("Erreur génération certificat: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la génération du certificat: ' . $e->getMessage()]);
}