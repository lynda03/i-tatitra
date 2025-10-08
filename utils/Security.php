<?php
class Security {
    
    public static function generateCSRFToken() {
        if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }
    
    public static function verifyCSRFToken($token) {
        return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }
    
    public static function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitizeInput'], $input);
        }
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    public static function hashPassword($password) {
        // Utilisation de bcrypt au lieu d'Argon2id pour compatibilité
        return password_hash($password, PASSWORD_BCRYPT, [
            'cost' => 12
        ]);
    }
    
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    public static function validatePassword($password) {
        // Au moins 8 caractères, 1 majuscule, 1 minuscule, 1 chiffre, 1 caractère spécial
        $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';
        return preg_match($pattern, $password);
    }
    
    public static function generateRandomToken($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }
    
    public static function rateLimit($identifier, $maxAttempts = 5, $timeWindow = 3600) {
        try {
            $db = Database::getInstance();
            $tableName = 'rate_limiting';
            
            // Vérifier si la table existe, sinon la créer
            $checkTable = $db->query("SHOW TABLES LIKE '{$tableName}'");
            if ($checkTable->rowCount() === 0) {
                $createTable = "CREATE TABLE {$tableName} (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    identifier VARCHAR(255) NOT NULL,
                    attempts INT DEFAULT 1,
                    first_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY unique_identifier (identifier)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
                $db->query($createTable);
            }
            
            // Nettoyer les anciennes entrées
            $cleanup = "DELETE FROM {$tableName} WHERE last_attempt < DATE_SUB(NOW(), INTERVAL ? SECOND)";
            $db->query($cleanup, [$timeWindow]);
            
            // Vérifier les tentatives actuelles
            $check = "SELECT attempts, first_attempt FROM {$tableName} WHERE identifier = ?";
            $stmt = $db->query($check, [$identifier]);
            $result = $stmt->fetch();
            
            if ($result) {
                $attempts = (int)$result['attempts'];
                $firstAttempt = strtotime($result['first_attempt']);
                $timeSinceFirst = time() - $firstAttempt;
                
                // Vérifier si la fenêtre de temps est dépassée
                if ($timeSinceFirst > $timeWindow) {
                    // Réinitialiser les tentatives
                    $reset = "UPDATE {$tableName} SET attempts = 1, first_attempt = NOW() WHERE identifier = ?";
                    $db->query($reset, [$identifier]);
                    return true;
                }
                
                // Vérifier si le nombre maximum de tentatives est atteint
                if ($attempts >= $maxAttempts) {
                    return false; // Bloquer la requête
                }
                
                // Incrémenter les tentatives
                $update = "UPDATE {$tableName} SET attempts = attempts + 1 WHERE identifier = ?";
                $db->query($update, [$identifier]);
                
                return true;
            } else {
                // Première tentative
                $insert = "INSERT INTO {$tableName} (identifier, attempts) VALUES (?, 1)";
                $db->query($insert, [$identifier]);
                return true;
            }
            
        } catch (Exception $e) {
            // En cas d'erreur, logger et permettre la requête
            error_log("Rate limiting error: " . $e->getMessage());
            return true;
        }
    }
    
    public static function escapeOutput($output) {
        return htmlspecialchars($output ?? '', ENT_QUOTES, 'UTF-8');
    }
    
    public static function validateFileUpload($file, $allowedTypes = [], $maxSize = 5242880) { // 5MB par défaut
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        
        if ($file['size'] > $maxSize) {
            return false;
        }
        
        if (!empty($allowedTypes)) {
            $fileType = mime_content_type($file['tmp_name']);
            if (!in_array($fileType, $allowedTypes)) {
                return false;
            }
        }
        
        return true;
    }
}
?>