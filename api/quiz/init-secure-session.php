<?php
/**
 * API pour initialiser une session d'examen sécurisée
 */
require_once '../../config/constants.php';
require_once '../../config/session.php';
require_once '../../config/database.php';
require_once '../../utils/QuizSecurity.php';
require_once '../../utils/Security.php';

SessionManager::start();

header('Content-Type: application/json');

// Vérifier l'authentification
if (!SessionManager::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Vérifier la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Données JSON invalides');
    }
    
    $examId = (int)($input['exam_id'] ?? 0);
    $userId = SessionManager::getUserId();
    $securityLevel = $input['security_level'] ?? 'standard';
    $browserFingerprint = $input['browser_fingerprint'] ?? '';
    $screenWidth = (int)($input['screen_width'] ?? 0);
    $screenHeight = (int)($input['screen_height'] ?? 0);
    $timezone = $input['timezone'] ?? '';
    
    if (!$examId) {
        throw new Exception('ID d\'examen requis');
    }
    
    // Vérifier que l'examen existe et est accessible
    $db = Database::getInstance();
    $sql = "SELECT * FROM examens WHERE id = ? AND actif = 1";
    $stmt = $db->query($sql, [$examId]);
    $exam = $stmt->fetch();
    
    if (!$exam) {
        throw new Exception('Examen non trouvé ou inactif');
    }
    
    // Initialiser le gestionnaire de sécurité
    $security = new QuizSecurity();
    
    // Vérifier si l'utilisateur peut accéder à l'examen
    $accessCheck = $security->canAccessExam($userId, $examId);
    if (!$accessCheck['allowed']) {
        $reasons = [
            'ACTIVE_SESSION_EXISTS' => 'Une session d\'examen est déjà active',
            'TOO_MANY_VIOLATIONS' => 'Trop de violations récentes détectées'
        ];
        
        throw new Exception($reasons[$accessCheck['reason']] ?? 'Accès refusé');
    }
    
    // Récupérer la configuration de sécurité pour cet examen
    $sql = "SELECT * FROM exam_security_config WHERE exam_id = ?";
    $stmt = $db->query($sql, [$examId]);
    $securityConfig = $stmt->fetch();
    
    if (!$securityConfig) {
        // Créer une configuration par défaut
        $sql = "INSERT INTO exam_security_config (exam_id, security_level) VALUES (?, ?)";
        $db->query($sql, [$examId, $securityLevel]);
        
        $securityConfig = [
            'security_level' => $securityLevel,
            'max_violations_allowed' => 3,
            'require_fullscreen' => true,
            'disable_right_click' => true,
            'disable_copy_paste' => true,
            'monitor_tab_switch' => true
        ];
    }
    
    // Initialiser la session sécurisée
    $sessionToken = $security->initSecureExamSession($userId, $examId, $securityLevel);
    
    // Mettre à jour les informations supplémentaires
    $sql = "UPDATE secure_exam_sessions 
            SET screen_resolution = ?, timezone = ?
            WHERE session_token = ?";
    $db->query($sql, [
        $screenWidth . 'x' . $screenHeight,
        $timezone,
        $sessionToken
    ]);
    
    // Log de l'activité
    $sql = "INSERT INTO exam_activity_logs (
        session_id, user_id, exam_id, activity_type, activity_data
    ) VALUES (
        (SELECT id FROM secure_exam_sessions WHERE session_token = ?),
        ?, ?, 'exam_start', ?
    )";
    
    $activityData = json_encode([
        'security_level' => $securityLevel,
        'screen_resolution' => $screenWidth . 'x' . $screenHeight,
        'timezone' => $timezone,
        'user_agent' => $_SERVER['HTTP_USER_AGENT']
    ]);
    
    $db->query($sql, [$sessionToken, $userId, $examId, $activityData]);
    
    echo json_encode([
        'success' => true,
        'session_token' => $sessionToken,
        'security_config' => $securityConfig,
        'max_violations' => $securityConfig['max_violations_allowed'],
        'exam_info' => [
            'id' => $exam['id'],
            'titre' => $exam['titre'],
            'duree_minutes' => $exam['duree_minutes'],
            'nombre_questions' => $exam['nombre_questions']
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
