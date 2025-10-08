<?php
require_once __DIR__ . '/../config/database.php';

class Formation {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Récupère toutes les formations actives
     */
    public function getAllFormations($activeOnly = true) {
        $sql = "SELECT * FROM formations";
        if ($activeOnly) {
            $sql .= " WHERE actif = 1";
        }
        $sql .= " ORDER BY ordre ASC";
        
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Récupère une formation par son ID avec ses chapitres
     */
    public function getFormationById($id) {
        $sql = "SELECT * FROM formations WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $formation = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($formation) {
            // Récupérer les chapitres
            $formation['chapitres'] = $this->getChapitresByFormation($id);
        }
        
        return $formation;
    }
    
    /**
     * Récupère une formation par son code
     */
    public function getFormationByCode($code) {
        $sql = "SELECT * FROM formations WHERE code = :code";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['code' => $code]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Récupère les chapitres d'une formation
     */
    public function getChapitresByFormation($formationId, $activeOnly = true) {
        $sql = "SELECT c.*, 
                COUNT(DISTINCT l.id) as nombre_lecons,
                SUM(l.duree_estimee) as duree_totale
                FROM chapitres c
                LEFT JOIN lecons l ON c.id = l.chapitre_id AND l.actif = 1
                WHERE c.formation_id = :formation_id";
        
        if ($activeOnly) {
            $sql .= " AND c.actif = 1";
        }
        
        $sql .= " GROUP BY c.id ORDER BY c.ordre ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['formation_id' => $formationId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Récupère un chapitre par son ID avec ses leçons
     */
    public function getChapitreById($id) {
        $sql = "SELECT c.*, f.nom as formation_nom, f.code as formation_code
                FROM chapitres c
                JOIN formations f ON c.formation_id = f.id
                WHERE c.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $chapitre = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($chapitre) {
            // Récupérer les leçons
            $chapitre['lecons'] = $this->getLeconsByChapitre($id);
        }
        
        return $chapitre;
    }
    
    /**
     * Récupère les leçons d'un chapitre
     */
    public function getLeconsByChapitre($chapitreId, $activeOnly = true) {
        $sql = "SELECT * FROM lecons WHERE chapitre_id = :chapitre_id";
        
        if ($activeOnly) {
            $sql .= " AND actif = 1";
        }
        
        $sql .= " ORDER BY ordre ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['chapitre_id' => $chapitreId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Récupère une leçon par son ID
     */
    public function getLeconById($id) {
        $sql = "SELECT l.*, c.titre as chapitre_titre, c.formation_id,
                f.nom as formation_nom, f.code as formation_code
                FROM lecons l
                JOIN chapitres c ON l.chapitre_id = c.id
                JOIN formations f ON c.formation_id = f.id
                WHERE l.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Récupère une leçon par son slug
     */
    public function getLeconBySlug($slug) {
        $sql = "SELECT l.*, c.titre as chapitre_titre, c.formation_id,
                f.nom as formation_nom, f.code as formation_code
                FROM lecons l
                JOIN chapitres c ON l.chapitre_id = c.id
                JOIN formations f ON c.formation_id = f.id
                WHERE l.slug = :slug";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['slug' => $slug]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Récupère la progression d'un utilisateur pour une formation
     */
    public function getUserFormationProgress($userId, $formationId) {
        $sql = "SELECT 
                COUNT(DISTINCT l.id) as total_lecons,
                COUNT(DISTINCT CASE WHEN p.statut = 'complete' THEN p.lecon_id END) as lecons_completees,
                SUM(CASE WHEN p.statut = 'complete' THEN l.points_completion ELSE 0 END) as points_gagnes,
                SUM(p.temps_passe) as temps_total
                FROM formations f
                JOIN chapitres c ON f.id = c.formation_id
                JOIN lecons l ON c.id = l.chapitre_id
                LEFT JOIN progression_cours p ON l.id = p.lecon_id AND p.user_id = :user_id
                WHERE f.id = :formation_id AND l.actif = 1 AND c.actif = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'formation_id' => $formationId]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($stats && $stats['total_lecons'] > 0) {
            $stats['pourcentage'] = round(($stats['lecons_completees'] / $stats['total_lecons']) * 100);
        } else {
            $stats['pourcentage'] = 0;
        }
        
        return $stats;
    }
    
    /**
     * Récupère la progression d'un utilisateur pour un chapitre
     */
    public function getUserChapitreProgress($userId, $chapitreId) {
        $sql = "SELECT 
                COUNT(DISTINCT l.id) as total_lecons,
                COUNT(DISTINCT CASE WHEN p.statut = 'complete' THEN p.lecon_id END) as lecons_completees,
                SUM(CASE WHEN p.statut = 'complete' THEN l.points_completion ELSE 0 END) as points_gagnes,
                SUM(p.temps_passe) as temps_total
                FROM chapitres c
                JOIN lecons l ON c.id = l.chapitre_id
                LEFT JOIN progression_cours p ON l.id = p.lecon_id AND p.user_id = :user_id
                WHERE c.id = :chapitre_id AND l.actif = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'chapitre_id' => $chapitreId]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($stats && $stats['total_lecons'] > 0) {
            $stats['pourcentage'] = round(($stats['lecons_completees'] / $stats['total_lecons']) * 100);
        } else {
            $stats['pourcentage'] = 0;
        }
        
        return $stats;
    }
    
    /**
     * Récupère la progression d'un utilisateur pour une leçon
     */
    public function getUserLeconProgress($userId, $leconId) {
        $sql = "SELECT * FROM progression_cours 
                WHERE user_id = :user_id AND lecon_id = :lecon_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'lecon_id' => $leconId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Met à jour la progression d'une leçon
     */
    public function updateLeconProgress($userId, $leconId, $data) {
        // Vérifier si une progression existe
        $progress = $this->getUserLeconProgress($userId, $leconId);
        
        if ($progress) {
            // Mise à jour
            $sql = "UPDATE progression_cours SET 
                    statut = :statut,
                    progression = :progression,
                    temps_passe = temps_passe + :temps_passe,
                    derniere_position = :derniere_position,
                    points_gagnes = :points_gagnes,
                    date_fin = CASE WHEN :statut = 'complete' THEN NOW() ELSE date_fin END
                    WHERE user_id = :user_id AND lecon_id = :lecon_id";
        } else {
            // Insertion
            $lecon = $this->getLeconById($leconId);
            $sql = "INSERT INTO progression_cours 
                    (user_id, lecon_id, chapitre_id, formation_id, statut, progression, 
                    temps_passe, derniere_position, points_gagnes, date_debut)
                    VALUES 
                    (:user_id, :lecon_id, :chapitre_id, :formation_id, :statut, :progression,
                    :temps_passe, :derniere_position, :points_gagnes, NOW())";
            $data['chapitre_id'] = $lecon['chapitre_id'];
            $data['formation_id'] = $lecon['formation_id'];
        }
        
        $data['user_id'] = $userId;
        $data['lecon_id'] = $leconId;
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }
    
    /**
     * Marque une leçon comme complétée
     */
    public function completeLecon($userId, $leconId) {
        $lecon = $this->getLeconById($leconId);
        
        return $this->updateLeconProgress($userId, $leconId, [
            'statut' => 'complete',
            'progression' => 100,
            'temps_passe' => 0,
            'derniere_position' => 0,
            'points_gagnes' => $lecon['points_completion']
        ]);
    }
    
    /**
     * Récupère les leçons suivantes recommandées
     */
    public function getNextLessons($userId, $limit = 3) {
        $sql = "SELECT l.*, c.titre as chapitre_titre, f.nom as formation_nom,
                COALESCE(p.statut, 'non_commence') as statut_progression
                FROM lecons l
                JOIN chapitres c ON l.chapitre_id = c.id
                JOIN formations f ON c.formation_id = f.id
                LEFT JOIN progression_cours p ON l.id = p.lecon_id AND p.user_id = :user_id
                WHERE l.actif = 1 AND c.actif = 1 AND f.actif = 1
                AND (p.statut IS NULL OR p.statut != 'complete')
                ORDER BY f.ordre, c.ordre, l.ordre
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Ajoute une note à une leçon
     */
    public function addNote($userId, $leconId, $contenu, $positionTemps = null) {
        $sql = "INSERT INTO notes_cours (user_id, lecon_id, contenu, position_temps)
                VALUES (:user_id, :lecon_id, :contenu, :position_temps)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $userId,
            'lecon_id' => $leconId,
            'contenu' => $contenu,
            'position_temps' => $positionTemps
        ]);
    }
    
    /**
     * Récupère les notes d'un utilisateur pour une leçon
     */
    public function getUserNotes($userId, $leconId) {
        $sql = "SELECT * FROM notes_cours 
                WHERE user_id = :user_id AND lecon_id = :lecon_id
                ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'lecon_id' => $leconId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Ajoute/retire un favori
     */
    public function toggleFavorite($userId, $leconId) {
        // Vérifier si le favori existe
        $sql = "SELECT id FROM favoris WHERE user_id = :user_id AND lecon_id = :lecon_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'lecon_id' => $leconId]);
        
        if ($stmt->fetch()) {
            // Supprimer le favori
            $sql = "DELETE FROM favoris WHERE user_id = :user_id AND lecon_id = :lecon_id";
            $action = 'removed';
        } else {
            // Ajouter le favori
            $lecon = $this->getLeconById($leconId);
            $sql = "INSERT INTO favoris (user_id, lecon_id, chapitre_id, formation_id)
                    VALUES (:user_id, :lecon_id, :chapitre_id, :formation_id)";
            $action = 'added';
        }
        
        $stmt = $this->db->prepare($sql);
        $params = ['user_id' => $userId, 'lecon_id' => $leconId];
        
        if ($action === 'added') {
            $params['chapitre_id'] = $lecon['chapitre_id'];
            $params['formation_id'] = $lecon['formation_id'];
        }
        
        $stmt->execute($params);
        return $action;
    }
    
    /**
     * Évalue une leçon
     */
    public function rateLecon($userId, $leconId, $note, $commentaire = null) {
        $lecon = $this->getLeconById($leconId);
        
        // Vérifier si une évaluation existe déjà
        $sql = "SELECT id FROM evaluations_cours WHERE user_id = :user_id AND lecon_id = :lecon_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'lecon_id' => $leconId]);
        
        if ($stmt->fetch()) {
            // Mise à jour
            $sql = "UPDATE evaluations_cours SET note = :note, commentaire = :commentaire
                    WHERE user_id = :user_id AND lecon_id = :lecon_id";
        } else {
            // Insertion
            $sql = "INSERT INTO evaluations_cours 
                    (user_id, lecon_id, chapitre_id, formation_id, note, commentaire)
                    VALUES 
                    (:user_id, :lecon_id, :chapitre_id, :formation_id, :note, :commentaire)";
        }
        
        $stmt = $this->db->prepare($sql);
        $params = [
            'user_id' => $userId,
            'lecon_id' => $leconId,
            'note' => $note,
            'commentaire' => $commentaire
        ];
        
        if (strpos($sql, 'INSERT') !== false) {
            $params['chapitre_id'] = $lecon['chapitre_id'];
            $params['formation_id'] = $lecon['formation_id'];
        }
        
        return $stmt->execute($params);
    }
    
    /**
     * Récupère les statistiques d'une formation
     */
    public function getFormationStats($formationId) {
        $sql = "SELECT 
                COUNT(DISTINCT c.id) as nombre_chapitres,
                COUNT(DISTINCT l.id) as nombre_lecons,
                SUM(l.duree_estimee) as duree_totale,
                COUNT(DISTINCT p.user_id) as nombre_apprenants,
                AVG(e.note) as note_moyenne
                FROM formations f
                LEFT JOIN chapitres c ON f.id = c.formation_id AND c.actif = 1
                LEFT JOIN lecons l ON c.id = l.chapitre_id AND l.actif = 1
                LEFT JOIN progression_cours p ON l.id = p.lecon_id
                LEFT JOIN evaluations_cours e ON l.id = e.lecon_id
                WHERE f.id = :formation_id
                GROUP BY f.id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['formation_id' => $formationId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
