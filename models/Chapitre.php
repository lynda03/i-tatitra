<?php
require_once __DIR__ . '/../config/database.php';

class Chapitre {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Créer un nouveau chapitre
     */
    public function create($data) {
        $sql = "INSERT INTO chapitres (formation_id, titre, description, objectifs, ordre, duree_estimee, points_requis, actif)
                VALUES (:formation_id, :titre, :description, :objectifs, :ordre, :duree_estimee, :points_requis, :actif)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }
    
    /**
     * Mettre à jour un chapitre
     */
    public function update($id, $data) {
        $fields = [];
        foreach ($data as $key => $value) {
            $fields[] = "$key = :$key";
        }
        
        $sql = "UPDATE chapitres SET " . implode(', ', $fields) . " WHERE id = :id";
        $data['id'] = $id;
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }
    
    /**
     * Supprimer un chapitre
     */
    public function delete($id) {
        $sql = "DELETE FROM chapitres WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }
    
    /**
     * Récupérer un chapitre par ID
     */
    public function getById($id) {
        $sql = "SELECT c.*, f.nom as formation_nom, f.code as formation_code,
                COUNT(DISTINCT l.id) as nombre_lecons,
                SUM(l.duree_estimee) as duree_totale
                FROM chapitres c
                JOIN formations f ON c.formation_id = f.id
                LEFT JOIN lecons l ON c.id = l.chapitre_id AND l.actif = 1
                WHERE c.id = :id
                GROUP BY c.id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Récupérer tous les chapitres d'une formation
     */
    public function getByFormation($formationId) {
        $sql = "SELECT c.*, 
                COUNT(DISTINCT l.id) as nombre_lecons,
                SUM(l.duree_estimee) as duree_totale,
                COUNT(DISTINCT p.user_id) as nombre_apprenants
                FROM chapitres c
                LEFT JOIN lecons l ON c.id = l.chapitre_id AND l.actif = 1
                LEFT JOIN progression_cours p ON l.id = p.lecon_id
                WHERE c.formation_id = :formation_id
                GROUP BY c.id
                ORDER BY c.ordre ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['formation_id' => $formationId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Récupérer les leçons d'un chapitre
     */
    public function getLecons($chapitreId) {
        $sql = "SELECT l.*, 
                COUNT(DISTINCT p.user_id) as nombre_apprenants,
                AVG(p.progression) as progression_moyenne,
                AVG(e.note) as note_moyenne
                FROM lecons l
                LEFT JOIN progression_cours p ON l.id = p.lecon_id
                LEFT JOIN evaluations_cours e ON l.id = e.lecon_id
                WHERE l.chapitre_id = :chapitre_id
                GROUP BY l.id
                ORDER BY l.ordre ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['chapitre_id' => $chapitreId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Déplacer un chapitre (changer l'ordre)
     */
    public function move($id, $newOrder) {
        // Récupérer le chapitre actuel
        $chapitre = $this->getById($id);
        if (!$chapitre) return false;
        
        $formationId = $chapitre['formation_id'];
        $currentOrder = $chapitre['ordre'];
        
        // Si même position, ne rien faire
        if ($currentOrder == $newOrder) return true;
        
        // Déterminer la direction du déplacement
        if ($newOrder > $currentOrder) {
            // Déplacement vers le bas
            $sql = "UPDATE chapitres SET ordre = ordre - 1 
                    WHERE formation_id = :formation_id 
                    AND ordre > :current_order 
                    AND ordre <= :new_order";
        } else {
            // Déplacement vers le haut
            $sql = "UPDATE chapitres SET ordre = ordre + 1 
                    WHERE formation_id = :formation_id 
                    AND ordre >= :new_order 
                    AND ordre < :current_order";
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'formation_id' => $formationId,
            'current_order' => $currentOrder,
            'new_order' => $newOrder
        ]);
        
        // Mettre à jour la position du chapitre
        $sql = "UPDATE chapitres SET ordre = :new_order WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id, 'new_order' => $newOrder]);
    }
    
    /**
     * Récupérer les statistiques d'un chapitre
     */
    public function getStats($chapitreId) {
        $sql = "SELECT 
                COUNT(DISTINCT l.id) as nombre_lecons,
                SUM(l.duree_estimee) as duree_totale,
                COUNT(DISTINCT p.user_id) as nombre_apprenants,
                COUNT(DISTINCT CASE WHEN p.statut = 'complete' THEN p.user_id END) as apprenants_complete,
                AVG(CASE WHEN p.statut = 'complete' THEN 100 ELSE p.progression END) as progression_moyenne,
                AVG(e.note) as note_moyenne,
                COUNT(DISTINCT e.id) as nombre_evaluations
                FROM chapitres c
                LEFT JOIN lecons l ON c.id = l.chapitre_id AND l.actif = 1
                LEFT JOIN progression_cours p ON l.id = p.lecon_id
                LEFT JOIN evaluations_cours e ON l.id = e.lecon_id
                WHERE c.id = :chapitre_id
                GROUP BY c.id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['chapitre_id' => $chapitreId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Dupliquer un chapitre avec ses leçons
     */
    public function duplicate($chapitreId) {
        $chapitre = $this->getById($chapitreId);
        if (!$chapitre) return false;
        
        // Créer le nouveau chapitre
        $newChapitre = $chapitre;
        unset($newChapitre['id']);
        unset($newChapitre['created_at']);
        unset($newChapitre['updated_at']);
        unset($newChapitre['formation_nom']);
        unset($newChapitre['formation_code']);
        unset($newChapitre['nombre_lecons']);
        unset($newChapitre['duree_totale']);
        
        $newChapitre['titre'] = $chapitre['titre'] . ' (Copie)';
        
        // Récupérer le prochain ordre
        $sql = "SELECT MAX(ordre) as max_ordre FROM chapitres WHERE formation_id = :formation_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['formation_id' => $chapitre['formation_id']]);
        $result = $stmt->fetch();
        $newChapitre['ordre'] = ($result['max_ordre'] ?? 0) + 1;
        
        // Créer le chapitre
        $this->create($newChapitre);
        $newChapitreId = $this->db->lastInsertId();
        
        // Dupliquer les leçons
        $lecons = $this->getLecons($chapitreId);
        foreach ($lecons as $lecon) {
            $sql = "INSERT INTO lecons (chapitre_id, titre, slug, contenu_texte, contenu_html, 
                    video_url, image_url, pdf_url, type, duree_estimee, points_completion, 
                    ordre, niveau, actif)
                    SELECT :new_chapitre_id, titre, CONCAT(slug, '-copy-', UNIX_TIMESTAMP()), 
                    contenu_texte, contenu_html, video_url, image_url, pdf_url, type, 
                    duree_estimee, points_completion, ordre, niveau, actif
                    FROM lecons WHERE id = :lecon_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'new_chapitre_id' => $newChapitreId,
                'lecon_id' => $lecon['id']
            ]);
        }
        
        return $newChapitreId;
    }
    
    /**
     * Vérifier les prérequis d'un chapitre pour un utilisateur
     */
    public function checkPrerequisites($userId, $chapitreId) {
        // Pour l'instant, on vérifie juste si le chapitre précédent est complété
        $chapitre = $this->getById($chapitreId);
        if (!$chapitre || $chapitre['ordre'] == 1) {
            return true; // Premier chapitre ou chapitre invalide
        }
        
        // Récupérer le chapitre précédent
        $sql = "SELECT c.id, 
                COUNT(DISTINCT l.id) as total_lecons,
                COUNT(DISTINCT CASE WHEN p.statut = 'complete' THEN p.lecon_id END) as lecons_completees
                FROM chapitres c
                LEFT JOIN lecons l ON c.id = l.chapitre_id AND l.actif = 1
                LEFT JOIN progression_cours p ON l.id = p.lecon_id AND p.user_id = :user_id
                WHERE c.formation_id = :formation_id AND c.ordre < :ordre AND c.actif = 1
                GROUP BY c.id
                ORDER BY c.ordre DESC
                LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'formation_id' => $chapitre['formation_id'],
            'ordre' => $chapitre['ordre']
        ]);
        
        $previousChapitre = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$previousChapitre) {
            return true; // Pas de chapitre précédent
        }
        
        // Vérifier si au moins 80% du chapitre précédent est complété
        if ($previousChapitre['total_lecons'] == 0) {
            return true;
        }
        
        $completion = ($previousChapitre['lecons_completees'] / $previousChapitre['total_lecons']) * 100;
        return $completion >= 80;
    }
}
