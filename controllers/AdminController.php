<?php
require_once 'config/session.php';
require_once 'models/User.php';
require_once 'models/Cours.php';
require_once 'models/Examen.php';
require_once 'utils/Security.php';

class AdminController {
    private $userModel;
    private $coursModel;
    private $examenModel;
    
    public function __construct() {
        $this->userModel = new User();
        $this->coursModel = new Cours();
        $this->examenModel = new Examen();
        SessionManager::start();
        SessionManager::requireRole(USER_ROLES['ADMIN']);
    }
    
    public function getDashboardStats() {
        try {
            $stats = [
                'users' => $this->userModel->getAdminStats(),
                'cours' => $this->coursModel->getAdminStats(),
                'examens' => $this->examenModel->getAdminStats(),
                'activity' => $this->userModel->getRecentActivity(null, 10)
            ];
            
            return [
                'success' => true,
                'data' => $stats
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getUsers($filters = []) {
        try {
            $users = $this->userModel->getAdminUsersList($filters);
            
            return [
                'success' => true,
                'data' => $users
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function createUser($data, $csrfToken) {
        try {
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            // Validation des données
            $this->validateUserData($data);
            
            // Générer un mot de passe temporaire
            $tempPassword = $this->generateTempPassword();
            $data['password'] = $tempPassword;
            
            $userId = $this->userModel->create($data);
            
            // TODO: Envoyer email avec mot de passe temporaire
            
            return [
                'success' => true,
                'message' => 'Utilisateur créé avec succès. Mot de passe temporaire : ' . $tempPassword,
                'data' => ['user_id' => $userId]
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function updateUser($userId, $data, $csrfToken) {
        try {
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            $this->validateUserData($data, false);
            
            $this->userModel->updateByAdmin($userId, $data);
            
            return [
                'success' => true,
                'message' => 'Utilisateur mis à jour avec succès'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function toggleUserStatus($userId, $csrfToken) {
        try {
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            $result = $this->userModel->toggleStatus($userId);
            
            return [
                'success' => true,
                'message' => $result['active'] ? 'Utilisateur activé' : 'Utilisateur désactivé',
                'data' => $result
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function deleteUser($userId, $csrfToken) {
        try {
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            // Vérifier qu'on ne supprime pas le dernier admin
            if ($this->userModel->isLastAdmin($userId)) {
                throw new Exception("Impossible de supprimer le dernier administrateur");
            }
            
            $this->userModel->delete($userId);
            
            return [
                'success' => true,
                'message' => 'Utilisateur supprimé avec succès'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getCourses($filters = []) {
        try {
            $courses = $this->coursModel->getAdminCoursesList($filters);
            
            return [
                'success' => true,
                'data' => $courses
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function createCourse($data, $csrfToken) {
        try {
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            $this->validateCourseData($data);
            
            $courseId = $this->coursModel->createCourse($data);
            
            return [
                'success' => true,
                'message' => 'Cours créé avec succès',
                'data' => ['course_id' => $courseId]
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getQuestions($filters = []) {
        try {
            $questions = $this->coursModel->getAdminQuestionsList($filters);
            
            return [
                'success' => true,
                'data' => $questions
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function createQuestion($data, $csrfToken) {
        try {
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            $this->validateQuestionData($data);
            
            $questionId = $this->coursModel->createQuestion($data);
            
            return [
                'success' => true,
                'message' => 'Question créée avec succès',
                'data' => ['question_id' => $questionId]
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getDetailedStats($period = '30days') {
        try {
            $stats = [
                'users' => $this->userModel->getDetailedStats($period),
                'courses' => $this->coursModel->getDetailedStats($period),
                'exams' => $this->examenModel->getDetailedStats($period),
                'performance' => $this->getPerformanceStats($period)
            ];
            
            return [
                'success' => true,
                'data' => $stats
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function exportData($type, $format = 'csv') {
        try {
            switch ($type) {
                case 'users':
                    $data = $this->userModel->getExportData();
                    break;
                case 'exams':
                    $data = $this->examenModel->getExportData();
                    break;
                case 'stats':
                    $data = $this->getExportStats();
                    break;
                default:
                    throw new Exception("Type d'export invalide");
            }
            
            return $this->generateExportFile($data, $type, $format);
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    private function validateUserData($data, $requirePassword = true) {
        $required = ['email', 'prenom', 'nom', 'role', 'type_permis'];
        if ($requirePassword) {
            $required[] = 'password';
        }
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Le champ {$field} est obligatoire");
            }
        }
        
        if (!Security::validateEmail($data['email'])) {
            throw new Exception("Adresse email invalide");
        }
        
        if (!array_key_exists($data['role'], array_flip(USER_ROLES))) {
            throw new Exception("Rôle invalide");
        }
        
        if (!array_key_exists($data['type_permis'], PERMIS_TYPES)) {
            throw new Exception("Type de permis invalide");
        }
    }
    
    private function validateCourseData($data) {
        $required = ['titre', 'description', 'type_permis', 'niveau'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Le champ {$field} est obligatoire");
            }
        }
        
        if (!array_key_exists($data['type_permis'], PERMIS_TYPES)) {
            throw new Exception("Type de permis invalide");
        }
    }
    
    private function validateQuestionData($data) {
        $required = ['question', 'reponse_a', 'reponse_b', 'reponse_correcte', 'explication'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Le champ {$field} est obligatoire");
            }
        }
        
        if (!in_array($data['reponse_correcte'], ['A', 'B', 'C', 'D'])) {
            throw new Exception("Réponse correcte invalide");
        }
    }
    
    private function generateTempPassword() {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%';
        $password = '';
        for ($i = 0; $i < 12; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $password;
    }
    
    private function getPerformanceStats($period) {
        // Statistiques de performance de la plateforme
        return [
            'avg_exam_score' => $this->examenModel->getAverageScore($period),
            'completion_rate' => $this->coursModel->getCompletionRate($period),
            'user_engagement' => $this->userModel->getEngagementStats($period)
        ];
    }
    
    private function getExportStats() {
        return [
            'users_total' => $this->userModel->getTotalUsers(),
            'courses_total' => $this->coursModel->getTotalCours(),
            'exams_total' => $this->examenModel->getTotalExamens(),
            'success_rate' => $this->examenModel->getGlobalSuccessRate()
        ];
    }
    
    private function generateExportFile($data, $type, $format) {
        $filename = "i-tatitra-{$type}-" . date('Y-m-d') . ".{$format}";
        
        if ($format === 'csv') {
            return $this->generateCSV($data, $filename);
        } elseif ($format === 'json') {
            return $this->generateJSON($data, $filename);
        }
        
        throw new Exception("Format d'export non supporté");
    }
    
    private function generateCSV($data, $filename) {
        $output = fopen('php://temp', 'r+');
        
        if (!empty($data)) {
            // En-têtes
            fputcsv($output, array_keys($data[0]));
            
            // Données
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return [
            'success' => true,
            'data' => $csv,
            'filename' => $filename,
            'content_type' => 'text/csv'
        ];
    }
    
    private function generateJSON($data, $filename) {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        return [
            'success' => true,
            'data' => $json,
            'filename' => $filename,
            'content_type' => 'application/json'
        ];
    }
}
?>