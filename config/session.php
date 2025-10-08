<?php
class SessionManager {
    
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            // Configuration sécurisée de la session
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
            ini_set('session.use_strict_mode', 1);
            ini_set('session.cookie_samesite', 'Strict');
            
            session_start();
            
            // Vérifier la validité de la session
            self::validateSession();
        }
    }
    
    public static function validateSession() {
        // Vérifier l'expiration de la session
        if (isset($_SESSION['last_activity'])) {
            if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
                self::destroy();
                return false;
            }
        }
        
        // Mettre à jour la dernière activité
        $_SESSION['last_activity'] = time();
        
        // Vérifier l'IP (optionnel pour plus de sécurité)
        if (isset($_SESSION['ip_address'])) {
            if ($_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
                self::destroy();
                return false;
            }
        } else {
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
        }
        
        return true;
    }
    
    public static function regenerateId() {
        session_regenerate_id(true);
    }
    
    public static function set($key, $value) {
        $_SESSION[$key] = $value;
    }
    
    public static function get($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }
    
    public static function has($key) {
        return isset($_SESSION[$key]);
    }
    
    public static function remove($key) {
        unset($_SESSION[$key]);
    }
    
    public static function destroy() {
        session_destroy();
        $_SESSION = [];
    }
    
    public static function isLoggedIn() {
        return self::has('user_id');
    }
    
    public static function getUserId() {
        return self::get('user_id');
    }
    
    public static function getUserRole() {
        // Gérer les deux clés possibles pour la compatibilité
        $role = self::get('role') ?? self::get('user_role') ?? 'apprenant';
        return $role;
    }
    
    public static function setUser($user) {
        self::set('user_id', $user['id']);
        self::set('user_email', $user['email']);
        self::set('user_role', $user['role']);
        self::set('role', $user['role']); // Ajouter pour compatibilité
        self::set('user_name', $user['prenom'] . ' ' . $user['nom']);
        self::set('prenom', $user['prenom']); // Ajouter pour compatibilité
        self::set('nom', $user['nom']); // Ajouter pour compatibilité
        self::regenerateId();
    }
    
    public static function logout() {
        self::destroy();
        header('Location: ' . BASE_URL . '/login.php');
        exit();
    }
    
    public static function requireAuth() {
        if (!self::isLoggedIn()) {
            header('Location: ' . BASE_URL . '/login.php');
            exit();
        }
    }
    
    public static function requireRole($role) {
        self::requireAuth();
        if (self::getUserRole() !== $role) {
            header('Location: ' . BASE_URL . '/dashboard.php?error=access_denied');
            exit();
        }
    }
}
?>