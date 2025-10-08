<?php
require_once dirname(__FILE__) . '/../config/database.php';
require_once dirname(__FILE__) . '/../utils/Security.php';

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function create($data) {
        // Validation des données
        if (!Security::validateEmail($data['email'])) {
            throw new Exception("Adresse email invalide");
        }

        if (!Security::validatePassword($data['password'])) {
            throw new Exception("Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial");
        }

        // Vérifier si l'email existe déjà
        if ($this->findByEmail($data['email'])) {
            throw new Exception("Un compte avec cette adresse email existe déjà");
        }

        $sql = "INSERT INTO utilisateurs (email, password, prenom, nom, telephone, date_naissance, type_permis, role, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

        $params = [
            $data['email'],
            Security::hashPassword($data['password']),
            Security::sanitizeInput($data['prenom']),
            Security::sanitizeInput($data['nom']),
            Security::sanitizeInput($data['telephone'] ?? ''),
            $data['date_naissance'] ?? null,
            $data['type_permis'] ?? 'B',
            $data['role'] ?? USER_ROLES['APPRENANT']
        ];

        $stmt = $this->db->query($sql, $params);
        return $this->db->lastInsertId();
    }

    /**
     * Méthode pour créer un utilisateur avec gestion des erreurs pour l'interface admin
     */
    public function createUser($data) {
        try {
            // Validation des champs requis
            $requiredFields = ['email', 'password', 'prenom', 'nom'];
            foreach ($requiredFields as $field) {
                if (empty($data[$field])) {
                    return [
                        'success' => false,
                        'message' => "Le champ {$field} est requis"
                    ];
                }
            }

            // Créer l'utilisateur
            $userId = $this->create($data);

            return [
                'success' => true,
                'message' => 'Utilisateur créé avec succès',
                'user_id' => $userId
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function findByEmail($email) {
        $sql = "SELECT * FROM utilisateurs WHERE email = ? LIMIT 1";
        $stmt = $this->db->query($sql, [$email]);
        return $stmt->fetch();
    }
    
    public function findById($id) {
        $sql = "SELECT * FROM utilisateurs WHERE id = ? LIMIT 1";
        $stmt = $this->db->query($sql, [$id]);
        return $stmt->fetch();
    }
    
    public function authenticate($email, $password) {
        $user = $this->findByEmail($email);
        
        if ($user && Security::verifyPassword($password, $user['password'])) {
            // Mettre à jour la dernière connexion
            $this->updateLastLogin($user['id']);
            return $user;
        }
        
        return false;
    }
    
    public function updateLastLogin($userId) {
        $sql = "UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?";
        $this->db->query($sql, [$userId]);
    }
    
    public function updateProfile($userId, $data) {
        $sql = "UPDATE utilisateurs SET prenom = ?, nom = ?, telephone = ?, date_naissance = ?, type_permis = ?, updated_at = NOW() 
                WHERE id = ?";
        
        $params = [
            Security::sanitizeInput($data['prenom']),
            Security::sanitizeInput($data['nom']),
            Security::sanitizeInput($data['telephone']),
            $data['date_naissance'],
            $data['type_permis'],
            $userId
        ];
        
        return $this->db->query($sql, $params);
    }
    
    public function updatePassword($userId, $newPassword) {
        if (!Security::validatePassword($newPassword)) {
            throw new Exception("Le mot de passe ne respecte pas les critères de sécurité");
        }
        
        $sql = "UPDATE utilisateurs SET password = ?, updated_at = NOW() WHERE id = ?";
        $params = [Security::hashPassword($newPassword), $userId];
        
        return $this->db->query($sql, $params);
    }
    
    public function getStats($userId) {
        $sql = "SELECT 
                    COUNT(CASE WHEN er.statut = 'termine' THEN 1 END) as examens_termines,
                    COUNT(CASE WHEN er.statut = 'termine' AND er.score >= ? THEN 1 END) as examens_reussis,
                    AVG(CASE WHEN er.statut = 'termine' THEN er.score END) as score_moyen,
                    COUNT(DISTINCT cp.chapitre_id) as chapitres_vus,
                    COUNT(rq.id) as questions_repondues,
                    COUNT(CASE WHEN rq.est_correcte = 1 THEN 1 END) as bonnes_reponses
                FROM utilisateurs u
                LEFT JOIN examens_resultats er ON u.id = er.user_id
                LEFT JOIN cours_progres cp ON u.id = cp.user_id
                LEFT JOIN reponses_questions rq ON u.id = rq.user_id
                WHERE u.id = ?
                GROUP BY u.id";
        
        $stmt = $this->db->query($sql, [EXAM_CONFIG['PASSING_SCORE'], $userId]);
        return $stmt->fetch() ?: [
            'examens_termines' => 0,
            'examens_reussis' => 0,
            'score_moyen' => 0,
            'chapitres_vus' => 0,
            'questions_repondues' => 0,
            'bonnes_reponses' => 0
        ];
    }
    
    public function getBadges($userId) {
        $sql = "SELECT badge_type, obtenu_le FROM user_badges WHERE user_id = ?";
        $stmt = $this->db->query($sql, [$userId]);
        return $stmt->fetchAll();
    }
    
    public function awardBadge($userId, $badgeType) {
        // Vérifier si le badge n'a pas déjà été obtenu
        $sql = "SELECT id FROM user_badges WHERE user_id = ? AND badge_type = ?";
        $stmt = $this->db->query($sql, [$userId, $badgeType]);
        
        if (!$stmt->fetch()) {
            $sql = "INSERT INTO user_badges (user_id, badge_type, obtenu_le) VALUES (?, ?, NOW())";
            $this->db->query($sql, [$userId, $badgeType]);
            return true;
        }
        
        return false;
    }
    
    public function getRecentActivity($userId, $limit = 10) {
        // S'assurer que limit est un entier
        $limit = intval($limit);
        
        // Utiliser une sous-requête pour éviter le problème avec LIMIT et UNION
        $sql = "SELECT * FROM (
                    SELECT 'examen' as type, 'Examen terminé' as titre, er.score as details, er.created_at as date
                    FROM examens_resultats er
                    WHERE er.user_id = ? AND er.statut = 'termine'
                    UNION ALL
                    SELECT 'cours' as type, CONCAT('Chapitre ', ch.titre, ' terminé') as titre, '' as details, cp.completed_at as date
                    FROM cours_progres cp
                    JOIN chapitres ch ON cp.chapitre_id = ch.id
                    JOIN cours c ON ch.formation_id = c.id
                    WHERE cp.user_id = ? AND cp.completed_at IS NOT NULL
                ) as activity
                ORDER BY date DESC
                LIMIT " . $limit;
        
        $stmt = $this->db->query($sql, [$userId, $userId]);
        return $stmt->fetchAll();
    }
    
    public function getEtudiantsInstructeur($instructeurId) {
        // Récupérer les étudiants assignés à cet instructeur
        // On suppose que les étudiants inscrits aux cours de l'instructeur sont ses étudiants
        $sql = "SELECT DISTINCT u.id, u.prenom, u.nom, u.email, u.derniere_connexion,
                COUNT(DISTINCT cp.cours_id) as cours_suivis,
                MAX(cp.date_inscription) as derniere_inscription
                FROM utilisateurs u
                LEFT JOIN cours_progress cp ON u.id = cp.user_id
                LEFT JOIN cours c ON cp.cours_id = c.id
                WHERE u.role = ? AND (c.instructeur_id = ? OR u.instructeur_id = ?)
                GROUP BY u.id
                ORDER BY u.prenom, u.nom";
        
        try {
            $stmt = $this->db->query($sql, [USER_ROLES['APPRENANT'], $instructeurId, $instructeurId]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            // Si la table cours_progress n'existe pas, on récupère simplement tous les apprenants
            $sql = "SELECT u.id, u.prenom, u.nom, u.email, u.derniere_connexion,
                    0 as cours_suivis, NULL as derniere_inscription
                    FROM utilisateurs u
                    WHERE u.role = ?
                    ORDER BY u.prenom, u.nom";
            $stmt = $this->db->query($sql, [USER_ROLES['APPRENANT']]);
            return $stmt->fetchAll();
        }
    }
    
    public function getStatistiquesInstructeur($instructeurId) {
        // Statistiques de base pour l'instructeur
        $stats = [];
        
        // Nombre total d'étudiants
        $sql = "SELECT COUNT(DISTINCT u.id) as total_etudiants
                FROM utilisateurs u
                WHERE u.role = ?";
        $stmt = $this->db->query($sql, [USER_ROLES['APPRENANT']]);
        $result = $stmt->fetch();
        $stats['total_etudiants'] = $result['total_etudiants'] ?? 0;
        
        // Nombre de cours créés (si la table existe)
        try {
            $sql = "SELECT COUNT(*) as total_cours FROM cours WHERE instructeur_id = ?";
            $stmt = $this->db->query($sql, [$instructeurId]);
            $result = $stmt->fetch();
            $stats['total_cours'] = $result['total_cours'] ?? 0;
        } catch (Exception $e) {
            $stats['total_cours'] = 0;
        }
        
        // Nombre d'examens créés
        try {
            $sql = "SELECT COUNT(*) as total_examens FROM examens WHERE created_by = ?";
            $stmt = $this->db->query($sql, [$instructeurId]);
            $result = $stmt->fetch();
            $stats['total_examens'] = $result['total_examens'] ?? 0;
        } catch (Exception $e) {
            $stats['total_examens'] = 0;
        }
        
        // Étudiants actifs (connectés dans les 7 derniers jours)
        $sql = "SELECT COUNT(*) as etudiants_actifs
                FROM users
                WHERE role = ? AND derniere_connexion >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $stmt = $this->db->query($sql, [USER_ROLES['APPRENANT']]);
        $result = $stmt->fetch();
        $stats['etudiants_actifs'] = $result['etudiants_actifs'] ?? 0;
        
        // Taux de réussite moyen aux examens
        try {
            $sql = "SELECT AVG(score) as score_moyen
                    FROM exam_sessions
                    WHERE status = 'completed'";
            $stmt = $this->db->query($sql);
            $result = $stmt->fetch();
            $stats['score_moyen'] = round($result['score_moyen'] ?? 0, 1);
        } catch (Exception $e) {
            $stats['score_moyen'] = 0;
        }
        
        return $stats;
    }
}
?>