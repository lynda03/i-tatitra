<?php
/**
 * Classe de sécurité avancée pour les quiz
 * Gestion anti-triche et mode examen sécurisé
 */
class QuizSecurity {
    private $db;
    private $sessionId;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->sessionId = session_id();
    }
    
    /**
     * Initialise une session d'examen sécurisée
     */
    public function initSecureExamSession($userId, $examId, $securityLevel = 'standard') {
        $sessionToken = $this->generateSecureToken();
        $startTime = date('Y-m-d H:i:s');
        
        // Enregistrer la session sécurisée
        $sql = "INSERT INTO secure_exam_sessions (
            user_id, exam_id, session_token, security_level, 
            start_time, browser_fingerprint, ip_address, user_agent
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $userId,
            $examId,
            $sessionToken,
            $securityLevel,
            $startTime,
            $this->getBrowserFingerprint(),
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ];
        
        $this->db->query($sql, $params);
        
        // Stocker en session
        $_SESSION['secure_exam_token'] = $sessionToken;
        $_SESSION['exam_start_time'] = time();
        $_SESSION['security_level'] = $securityLevel;
        
        return $sessionToken;
    }
    
    /**
     * Vérifie l'intégrité de la session d'examen
     */
    public function validateExamSession($userId, $examId) {
        if (!isset($_SESSION['secure_exam_token'])) {
            return ['valid' => false, 'reason' => 'NO_TOKEN'];
        }
        
        $token = $_SESSION['secure_exam_token'];
        
        $sql = "SELECT * FROM secure_exam_sessions 
                WHERE user_id = ? AND exam_id = ? AND session_token = ? 
                AND status = 'active'";
        
        $stmt = $this->db->query($sql, [$userId, $examId, $token]);
        $session = $stmt->fetch();
        
        if (!$session) {
            return ['valid' => false, 'reason' => 'INVALID_SESSION'];
        }
        
        // Vérifier l'empreinte du navigateur
        if ($session['browser_fingerprint'] !== $this->getBrowserFingerprint()) {
            $this->logSecurityViolation($userId, $examId, 'BROWSER_CHANGE');
            return ['valid' => false, 'reason' => 'BROWSER_CHANGED'];
        }
        
        // Vérifier l'IP (optionnel selon le niveau de sécurité)
        if ($session['security_level'] === 'strict' && 
            $session['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
            $this->logSecurityViolation($userId, $examId, 'IP_CHANGE');
            return ['valid' => false, 'reason' => 'IP_CHANGED'];
        }
        
        return ['valid' => true, 'session' => $session];
    }
    
    /**
     * Détecte les tentatives de triche
     */
    public function detectCheatingAttempt($userId, $examId, $type, $data = []) {
        $violations = [
            'TAB_SWITCH' => 'Changement d\'onglet détecté',
            'COPY_PASTE' => 'Tentative de copier-coller',
            'RIGHT_CLICK' => 'Clic droit désactivé',
            'FULLSCREEN_EXIT' => 'Sortie du mode plein écran',
            'WINDOW_BLUR' => 'Perte de focus de la fenêtre',
            'DEVTOOLS_OPEN' => 'Outils de développement ouverts',
            'SUSPICIOUS_TIME' => 'Temps de réponse suspect',
            'MULTIPLE_SESSIONS' => 'Sessions multiples détectées'
        ];
        
        // Enregistrer la violation
        $this->logSecurityViolation($userId, $examId, $type, $data);
        
        // Compter les violations
        $violationCount = $this->getViolationCount($userId, $examId);
        
        // Actions selon le nombre de violations
        if ($violationCount >= 3) {
            $this->terminateExamSession($userId, $examId, 'SECURITY_VIOLATIONS');
            return ['action' => 'TERMINATE', 'message' => 'Examen terminé pour violations de sécurité'];
        } elseif ($violationCount >= 2) {
            return ['action' => 'WARNING', 'message' => 'Dernière chance - Une violation de plus terminera l\'examen'];
        } else {
            return ['action' => 'ALERT', 'message' => $violations[$type] ?? 'Violation de sécurité détectée'];
        }
    }
    
    /**
     * Active le mode plein écran sécurisé
     */
    public function enableSecureFullscreen() {
        return [
            'lockPointer' => true,
            'disableRightClick' => true,
            'disableF12' => true,
            'disableCtrlShortcuts' => true,
            'monitorVisibility' => true,
            'preventCopyPaste' => true
        ];
    }
    
    /**
     * Génère un token sécurisé
     */
    private function generateSecureToken() {
        return bin2hex(random_bytes(32));
    }
    
    /**
     * Génère une empreinte du navigateur
     */
    private function getBrowserFingerprint() {
        $data = [
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
            $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '',
            screen_width => $_POST['screen_width'] ?? '',
            screen_height => $_POST['screen_height'] ?? '',
            timezone => $_POST['timezone'] ?? ''
        ];
        
        return hash('sha256', implode('|', $data));
    }
    
    /**
     * Enregistre une violation de sécurité
     */
    private function logSecurityViolation($userId, $examId, $type, $data = []) {
        $sql = "INSERT INTO security_violations (
            user_id, exam_id, violation_type, violation_data, 
            ip_address, user_agent, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $userId,
            $examId,
            $type,
            json_encode($data),
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ];
        
        $this->db->query($sql, $params);
    }
    
    /**
     * Compte les violations pour un examen
     */
    private function getViolationCount($userId, $examId) {
        $sql = "SELECT COUNT(*) as count FROM security_violations 
                WHERE user_id = ? AND exam_id = ? 
                AND created_at >= (SELECT start_time FROM secure_exam_sessions 
                                  WHERE user_id = ? AND exam_id = ? AND status = 'active')";
        
        $stmt = $this->db->query($sql, [$userId, $examId, $userId, $examId]);
        $result = $stmt->fetch();
        
        return $result['count'] ?? 0;
    }
    
    /**
     * Termine une session d'examen
     */
    private function terminateExamSession($userId, $examId, $reason) {
        $sql = "UPDATE secure_exam_sessions 
                SET status = 'terminated', end_time = NOW(), termination_reason = ?
                WHERE user_id = ? AND exam_id = ? AND status = 'active'";
        
        $this->db->query($sql, [$reason, $userId, $examId]);
        
        // Nettoyer la session
        unset($_SESSION['secure_exam_token']);
        unset($_SESSION['exam_start_time']);
        unset($_SESSION['security_level']);
    }
    
    /**
     * Vérifie si l'utilisateur peut accéder à l'examen
     */
    public function canAccessExam($userId, $examId) {
        // Vérifier les sessions actives
        $sql = "SELECT COUNT(*) as active_sessions FROM secure_exam_sessions 
                WHERE user_id = ? AND status = 'active'";
        
        $stmt = $this->db->query($sql, [$userId]);
        $result = $stmt->fetch();
        
        if ($result['active_sessions'] > 0) {
            return ['allowed' => false, 'reason' => 'ACTIVE_SESSION_EXISTS'];
        }
        
        // Vérifier les violations récentes
        $sql = "SELECT COUNT(*) as recent_violations FROM security_violations 
                WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)";
        
        $stmt = $this->db->query($sql, [$userId]);
        $result = $stmt->fetch();
        
        if ($result['recent_violations'] >= 5) {
            return ['allowed' => false, 'reason' => 'TOO_MANY_VIOLATIONS'];
        }
        
        return ['allowed' => true];
    }
    
    /**
     * Génère un rapport de sécurité pour l'administrateur
     */
    public function getSecurityReport($examId = null, $startDate = null, $endDate = null) {
        $whereClause = "WHERE 1=1";
        $params = [];
        
        if ($examId) {
            $whereClause .= " AND sv.exam_id = ?";
            $params[] = $examId;
        }
        
        if ($startDate) {
            $whereClause .= " AND sv.created_at >= ?";
            $params[] = $startDate;
        }
        
        if ($endDate) {
            $whereClause .= " AND sv.created_at <= ?";
            $params[] = $endDate;
        }
        
        $sql = "SELECT 
                    sv.violation_type,
                    COUNT(*) as violation_count,
                    COUNT(DISTINCT sv.user_id) as affected_users,
                    u.prenom, u.nom, u.email,
                    sv.created_at
                FROM security_violations sv
                JOIN users u ON sv.user_id = u.id
                $whereClause
                GROUP BY sv.violation_type, sv.user_id
                ORDER BY sv.created_at DESC";
        
        $stmt = $this->db->query($sql, $params);
        return $stmt->fetchAll();
    }
}
?>
