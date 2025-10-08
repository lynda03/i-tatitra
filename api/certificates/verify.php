<?php
/**
 * API pour vérifier l'authenticité d'un certificat
 * GET /api/certificates/verify.php?code=VERIFICATION_CODE
 */

require_once '../../config/config.php';

header('Content-Type: application/json');

$verification_code = $_GET['code'] ?? null;

if (!$verification_code) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Code de vérification requis']);
    exit;
}

try {
    // Récupérer le certificat
    $sql = "
        SELECT 
            c.*,
            u.nom, u.prenom, u.email,
            f.titre as course_title,
            f.description as course_description,
            ct.name as template_name
        FROM certificates c
        JOIN users u ON c.user_id = u.id
        LEFT JOIN formations f ON c.course_id = f.id
        LEFT JOIN certificate_templates ct ON c.template_id = ct.id
        WHERE c.verification_code = ? AND c.is_public = TRUE
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$verification_code]);
    $certificate = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$certificate) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Certificat non trouvé ou non public']);
        exit;
    }
    
    // Vérifier si le certificat est révoqué
    if ($certificate['is_revoked']) {
        echo json_encode([
            'success' => false,
            'message' => 'Ce certificat a été révoqué',
            'revoked_at' => $certificate['revoked_at'],
            'revoked_reason' => $certificate['revoked_reason']
        ]);
        exit;
    }
    
    // Vérifier si le certificat est expiré
    $is_expired = false;
    if ($certificate['expiry_date'] && strtotime($certificate['expiry_date']) < time()) {
        $is_expired = true;
    }
    
    // Enregistrer la vérification
    $log_sql = "
        INSERT INTO certificate_verifications (
            certificate_id, verification_code, verifier_ip, verifier_user_agent
        ) VALUES (?, ?, ?, ?)
    ";
    
    $log_stmt = $pdo->prepare($log_sql);
    $log_stmt->execute([
        $certificate['id'],
        $verification_code,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
    
    // Formater les données
    $certificate['skills'] = json_decode($certificate['skills'], true) ?? [];
    $certificate['is_expired'] = $is_expired;
    $certificate['issue_date_formatted'] = date('d F Y', strtotime($certificate['issue_date']));
    $certificate['expiry_date_formatted'] = $certificate['expiry_date'] 
        ? date('d F Y', strtotime($certificate['expiry_date'])) 
        : null;
    
    // Retourner les informations publiques du certificat
    echo json_encode([
        'success' => true,
        'valid' => !$is_expired,
        'certificate' => [
            'number' => $certificate['certificate_number'],
            'recipient_name' => $certificate['recipient_name'],
            'title' => $certificate['title'],
            'description' => $certificate['description'],
            'course_title' => $certificate['course_title'],
            'course_description' => $certificate['course_description'],
            'issue_date' => $certificate['issue_date_formatted'],
            'expiry_date' => $certificate['expiry_date_formatted'],
            'grade' => $certificate['grade'],
            'score' => $certificate['score'],
            'skills' => $certificate['skills'],
            'is_expired' => $is_expired,
            'verification_code' => $verification_code
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Erreur vérification certificat: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la vérification']);
}
