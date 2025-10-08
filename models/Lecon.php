<?php
require_once __DIR__ . '/../config/database.php';

class Lecon {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Créer une nouvelle leçon
     */
    public function create($data) {
        // Générer un slug si non fourni
        if (empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['titre']);
        }
        
        $sql = "INSERT INTO lecons (chapitre_id, titre, slug, contenu_texte, contenu_html, 
                video_url, image_url, pdf_url, type, duree_estimee, points_completion, 
                ordre, niveau, actif, created_by)
                VALUES (:chapitre_id, :titre, :slug, :contenu_texte, :contenu_html,
                :video_url, :image_url, :pdf_url, :type, :duree_estimee, :points_completion,
                :ordre, :niveau, :actif, :created_by)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }
    
    /**
     * Mettre à jour une leçon
     */
    public function update($id, $data) {
        // Si le titre change, mettre à jour le slug
        if (isset($data['titre'])) {
            $currentLecon = $this->getById($id);
            if ($currentLecon && $currentLecon['titre'] != $data['titre']) {
                $data['slug'] = $this->generateSlug($data['titre']);
            }
        }
        
        $fields = [];
        foreach ($data as $key => $value) {
            $fields[] = "$key = :$key";
        }
        
        $sql = "UPDATE lecons SET " . implode(', ', $fields) . " WHERE id = :id";
        $data['id'] = $id;
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }
    
    /**
     * Supprimer une leçon
     */
    public function delete($id) {
        $sql = "DELETE FROM lecons WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }
    
    /**
     * Récupérer une leçon par ID
     */
    public function getById($id) {
        $sql = "SELECT l.*, c.titre as chapitre_titre, c.formation_id,
                f.nom as formation_nom, f.code as formation_code,
                COUNT(DISTINCT p.user_id) as nombre_apprenants,
                AVG(p.progression) as progression_moyenne,
                AVG(e.note) as note_moyenne,
                COUNT(DISTINCT e.id) as nombre_evaluations
                FROM lecons l
                JOIN chapitres c ON l.chapitre_id = c.id
                JOIN formations f ON c.formation_id = f.id
                LEFT JOIN progression_cours p ON l.id = p.lecon_id
                LEFT JOIN evaluations_cours e ON l.id = e.lecon_id
                WHERE l.id = :id
                GROUP BY l.id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Récupérer une leçon par slug
     */
    public function getBySlug($slug) {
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
     * Récupérer toutes les leçons d'un chapitre
     */
    public function getByChapitre($chapitreId) {
        $sql = "SELECT l.*, 
                COUNT(DISTINCT p.user_id) as nombre_apprenants,
                AVG(p.progression) as progression_moyenne
                FROM lecons l
                LEFT JOIN progression_cours p ON l.id = p.lecon_id
                WHERE l.chapitre_id = :chapitre_id
                GROUP BY l.id
                ORDER BY l.ordre ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['chapitre_id' => $chapitreId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Récupérer les ressources d'une leçon
     */
    public function getRessources($leconId) {
        $sql = "SELECT * FROM ressources 
                WHERE lecon_id = :lecon_id
                ORDER BY ordre ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['lecon_id' => $leconId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Ajouter une ressource à une leçon
     */
    public function addRessource($leconId, $data) {
        $data['lecon_id'] = $leconId;
        
        // Récupérer le chapitre et la formation
        $lecon = $this->getById($leconId);
        $data['chapitre_id'] = $lecon['chapitre_id'];
        $data['formation_id'] = $lecon['formation_id'];
        
        $sql = "INSERT INTO ressources (lecon_id, chapitre_id, formation_id, titre, 
                description, type, url, taille, duree, ordre, telechargeable)
                VALUES (:lecon_id, :chapitre_id, :formation_id, :titre,
                :description, :type, :url, :taille, :duree, :ordre, :telechargeable)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }
    
    /**
     * Récupérer la leçon précédente
     */
    public function getPrevious($leconId) {
        $lecon = $this->getById($leconId);
        if (!$lecon) return null;
        
        // D'abord, chercher dans le même chapitre
        $sql = "SELECT l.id, l.titre, l.slug 
                FROM lecons l
                WHERE l.chapitre_id = :chapitre_id 
                AND l.ordre < :ordre 
                AND l.actif = 1
                ORDER BY l.ordre DESC
                LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'chapitre_id' => $lecon['chapitre_id'],
            'ordre' => $lecon['ordre']
        ]);
        
        $previous = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Si pas de leçon précédente dans le chapitre, chercher dans le chapitre précédent
        if (!$previous) {
            $sql = "SELECT l.id, l.titre, l.slug
                    FROM chapitres c
                    JOIN lecons l ON c.id = l.chapitre_id
                    WHERE c.formation_id = :formation_id
                    AND c.ordre < (SELECT ordre FROM chapitres WHERE id = :chapitre_id)
                    AND c.actif = 1 AND l.actif = 1
                    ORDER BY c.ordre DESC, l.ordre DESC
                    LIMIT 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'formation_id' => $lecon['formation_id'],
                'chapitre_id' => $lecon['chapitre_id']
            ]);
            
            $previous = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        return $previous;
    }
    
    /**
     * Récupérer la leçon suivante
     */
    public function getNext($leconId) {
        $lecon = $this->getById($leconId);
        if (!$lecon) return null;
        
        // D'abord, chercher dans le même chapitre
        $sql = "SELECT l.id, l.titre, l.slug 
                FROM lecons l
                WHERE l.chapitre_id = :chapitre_id 
                AND l.ordre > :ordre 
                AND l.actif = 1
                ORDER BY l.ordre ASC
                LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'chapitre_id' => $lecon['chapitre_id'],
            'ordre' => $lecon['ordre']
        ]);
        
        $next = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Si pas de leçon suivante dans le chapitre, chercher dans le chapitre suivant
        if (!$next) {
            $sql = "SELECT l.id, l.titre, l.slug
                    FROM chapitres c
                    JOIN lecons l ON c.id = l.chapitre_id
                    WHERE c.formation_id = :formation_id
                    AND c.ordre > (SELECT ordre FROM chapitres WHERE id = :chapitre_id)
                    AND c.actif = 1 AND l.actif = 1
                    ORDER BY c.ordre ASC, l.ordre ASC
                    LIMIT 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'formation_id' => $lecon['formation_id'],
                'chapitre_id' => $lecon['chapitre_id']
            ]);
            
            $next = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        return $next;
    }
    
    /**
     * Déplacer une leçon (changer l'ordre)
     */
    public function move($id, $newOrder) {
        $lecon = $this->getById($id);
        if (!$lecon) return false;
        
        $chapitreId = $lecon['chapitre_id'];
        $currentOrder = $lecon['ordre'];
        
        // Si même position, ne rien faire
        if ($currentOrder == $newOrder) return true;
        
        // Déterminer la direction du déplacement
        if ($newOrder > $currentOrder) {
            // Déplacement vers le bas
            $sql = "UPDATE lecons SET ordre = ordre - 1 
                    WHERE chapitre_id = :chapitre_id 
                    AND ordre > :current_order 
                    AND ordre <= :new_order";
        } else {
            // Déplacement vers le haut
            $sql = "UPDATE lecons SET ordre = ordre + 1 
                    WHERE chapitre_id = :chapitre_id 
                    AND ordre >= :new_order 
                    AND ordre < :current_order";
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'chapitre_id' => $chapitreId,
            'current_order' => $currentOrder,
            'new_order' => $newOrder
        ]);
        
        // Mettre à jour la position de la leçon
        $sql = "UPDATE lecons SET ordre = :new_order WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id, 'new_order' => $newOrder]);
    }
    
    /**
     * Rechercher des leçons
     */
    public function search($query, $filters = []) {
        $sql = "SELECT l.*, c.titre as chapitre_titre, f.nom as formation_nom
                FROM lecons l
                JOIN chapitres c ON l.chapitre_id = c.id
                JOIN formations f ON c.formation_id = f.id
                WHERE l.actif = 1 AND c.actif = 1 AND f.actif = 1";
        
        $params = [];
        
        // Recherche textuelle
        if (!empty($query)) {
            $sql .= " AND (l.titre LIKE :query OR l.contenu_texte LIKE :query)";
            $params['query'] = '%' . $query . '%';
        }
        
        // Filtres
        if (!empty($filters['formation_id'])) {
            $sql .= " AND f.id = :formation_id";
            $params['formation_id'] = $filters['formation_id'];
        }
        
        if (!empty($filters['chapitre_id'])) {
            $sql .= " AND c.id = :chapitre_id";
            $params['chapitre_id'] = $filters['chapitre_id'];
        }
        
        if (!empty($filters['type'])) {
            $sql .= " AND l.type = :type";
            $params['type'] = $filters['type'];
        }
        
        if (!empty($filters['niveau'])) {
            $sql .= " AND l.niveau = :niveau";
            $params['niveau'] = $filters['niveau'];
        }
        
        $sql .= " ORDER BY f.ordre, c.ordre, l.ordre";
        
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT " . intval($filters['limit']);
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Générer un slug unique
     */
    private function generateSlug($titre) {
        // Convertir en minuscules et remplacer les espaces par des tirets
        $slug = strtolower(trim($titre));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');
        
        // Vérifier l'unicité
        $baseSlug = $slug;
        $counter = 1;
        
        while (true) {
            $sql = "SELECT id FROM lecons WHERE slug = :slug";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['slug' => $slug]);
            
            if (!$stmt->fetch()) {
                break;
            }
            
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
    
    /**
     * Récupérer les statistiques d'une leçon
     */
    public function getStats($leconId) {
        $sql = "SELECT 
                COUNT(DISTINCT p.user_id) as nombre_apprenants,
                COUNT(DISTINCT CASE WHEN p.statut = 'complete' THEN p.user_id END) as apprenants_complete,
                AVG(p.progression) as progression_moyenne,
                SUM(p.temps_passe) as temps_total,
                AVG(p.temps_passe) as temps_moyen,
                AVG(e.note) as note_moyenne,
                COUNT(DISTINCT e.id) as nombre_evaluations,
                COUNT(DISTINCT n.id) as nombre_notes,
                COUNT(DISTINCT f.id) as nombre_favoris
                FROM lecons l
                LEFT JOIN progression_cours p ON l.id = p.lecon_id
                LEFT JOIN evaluations_cours e ON l.id = e.lecon_id
                LEFT JOIN notes_cours n ON l.id = n.lecon_id
                LEFT JOIN favoris f ON l.id = f.lecon_id
                WHERE l.id = :lecon_id
                GROUP BY l.id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['lecon_id' => $leconId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
