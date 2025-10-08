<?php
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'models/User.php';
require_once 'utils/Security.php';

class AuthController {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
        SessionManager::start();
    }
    
    public function login($email, $password, $csrfToken) {
        try {
            // Vérification CSRF
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            // Rate limiting
            if (!Security::rateLimit('login_' . $_SERVER['REMOTE_ADDR'], MAX_LOGIN_ATTEMPTS, LOGIN_LOCKOUT_TIME)) {
                throw new Exception(ERROR_MESSAGES['ACCOUNT_LOCKED']);
            }
            
            // Validation des données
            $email = Security::sanitizeInput($email);
            
            if (empty($email) || empty($password)) {
                throw new Exception("Tous les champs sont obligatoires");
            }
            
            if (!Security::validateEmail($email)) {
                throw new Exception("Adresse email invalide");
            }
            
            // Authentification
            $user = $this->userModel->authenticate($email, $password);
            
            if (!$user) {
                throw new Exception(ERROR_MESSAGES['LOGIN_FAILED']);
            }
            
            // Vérifier si le compte est actif
            if (!$user['actif']) {
                throw new Exception("Compte désactivé. Contactez l'administrateur.");
            }
            
            // Créer la session
            SessionManager::setUser($user);
            
            return [
                'success' => true,
                'message' => SUCCESS_MESSAGES['LOGIN'],
                'redirect' => $this->getRedirectUrl($user['role'])
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function register($data, $csrfToken) {
        try {
            // Vérification CSRF
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            // Rate limiting
            if (!Security::rateLimit('register_' . $_SERVER['REMOTE_ADDR'], 3, 3600)) {
                throw new Exception("Trop de tentatives d'inscription. Réessayez dans une heure.");
            }
            
            // Nettoyer les données
            $data = Security::sanitizeInput($data);
            
            // Validation
            $this->validateRegistrationData($data);
            
            // Créer l'utilisateur
            $userId = $this->userModel->create($data);
            
            // Auto-login après inscription
            $user = $this->userModel->findById($userId);
            SessionManager::setUser($user);
            
            return [
                'success' => true,
                'message' => SUCCESS_MESSAGES['REGISTER'],
                'redirect' => BASE_URL . '/dashboard.php'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    private function validateRegistrationData($data) {
        $required = ['email', 'password', 'password_confirm', 'prenom', 'nom', 'type_permis'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Le champ {$field} est obligatoire");
            }
        }
        
        if (!Security::validateEmail($data['email'])) {
            throw new Exception("Adresse email invalide");
        }
        
        if (!Security::validatePassword($data['password'])) {
            throw new Exception("Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial");
        }
        
        if ($data['password'] !== $data['password_confirm']) {
            throw new Exception("Les mots de passe ne correspondent pas");
        }
        
        if (!array_key_exists($data['type_permis'], PERMIS_TYPES)) {
            throw new Exception("Type de permis invalide");
        }
        
        if (!empty($data['date_naissance'])) {
            $birthDate = new DateTime($data['date_naissance']);
            $today = new DateTime();
            $age = $today->diff($birthDate)->y;
            
            if ($age < 15) {
                throw new Exception("Vous devez avoir au moins 15 ans pour vous inscrire");
            }
        }
    }
    
    public function logout() {
        SessionManager::logout();
    }
    
    public function forgotPassword($email, $csrfToken) {
        try {
            // Vérification CSRF
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            // Rate limiting
            if (!Security::rateLimit('forgot_password_' . $_SERVER['REMOTE_ADDR'], 3, 3600)) {
                throw new Exception("Trop de tentatives. Réessayez dans une heure.");
            }
            
            $email = Security::sanitizeInput($email);
            
            if (!Security::validateEmail($email)) {
                throw new Exception("Adresse email invalide");
            }
            
            $user = $this->userModel->findByEmail($email);
            
            // Pour la sécurité, on retourne toujours le même message
            // même si l'email n'existe pas
            if ($user) {
                $token = Security::generateRandomToken();
                // TODO: Sauvegarder le token et envoyer l'email
                // Pour cette démo, on simule l'envoi
            }
            
            return [
                'success' => true,
                'message' => 'Si cette adresse email existe, vous recevrez un lien de réinitialisation.'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    private function getRedirectUrl($role) {
        switch ($role) {
            case 'admin':
                return 'admin-dashboard.php';
            case 'instructeur':
            case 'instructor':
                return 'instructor-dashboard.php';
            default:
                return 'student-dashboard.php';
        }
    }
    
    public function updateProfile($data, $csrfToken) {
        try {
            SessionManager::requireAuth();
            
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            $data = Security::sanitizeInput($data);
            $userId = SessionManager::getUserId();
            
            // Validation des données
            $required = ['prenom', 'nom', 'type_permis'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    throw new Exception("Le champ {$field} est obligatoire");
                }
            }
            
            if (!array_key_exists($data['type_permis'], PERMIS_TYPES)) {
                throw new Exception("Type de permis invalide");
            }
            
            $this->userModel->updateProfile($userId, $data);
            
            return [
                'success' => true,
                'message' => SUCCESS_MESSAGES['PROFILE_UPDATED']
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function changePassword($currentPassword, $newPassword, $confirmPassword, $csrfToken) {
        try {
            SessionManager::requireAuth();
            
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                throw new Exception("Tous les champs sont obligatoires");
            }
            
            if ($newPassword !== $confirmPassword) {
                throw new Exception("Les nouveaux mots de passe ne correspondent pas");
            }
            
            $userId = SessionManager::getUserId();
            $user = $this->userModel->findById($userId);
            
            if (!Security::verifyPassword($currentPassword, $user['password'])) {
                throw new Exception("Mot de passe actuel incorrect");
            }
            
            $this->userModel->updatePassword($userId, $newPassword);
            
            return [
                'success' => true,
                'message' => SUCCESS_MESSAGES['PASSWORD_RESET']
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
?>