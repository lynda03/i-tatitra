<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Modèle Cours consolidé - Gestion complète des cours, chapitres, leçons et progression
 */
class Cours {
    private $db;
    private $conn;
    
    // Tables utilisées - on garde les existantes et on ajoute les nouvelles si nécessaire
    const TABLE_COURS = 'cours_formations'; // Nouvelle table pour éviter conflits
    const TABLE_CHAPITRES = 'cours_chapitres';
    const TABLE_LECONS = 'cours_lecons';
    const TABLE_INSCRIPTIONS = 'cours_inscriptions';
    const TABLE_PROGRESSION = 'cours_progression';
    const TABLE_QUIZ_QUESTIONS = 'cours_quiz_questions';
    const TABLE_QUIZ_REPONSES = 'cours_quiz_reponses';
    const TABLE_NOTES = 'cours_notes_utilisateur';
    const TABLE_EVALUATIONS = 'cours_evaluations';
    
    // Tables existantes pour compatibilité
    const TABLE_OLD_COURS = 'cours';
    const TABLE_OLD_FORMATIONS = 'formations';
    const TABLE_OLD_CHAPITRES = 'chapitres';
    const TABLE_OLD_LECONS = 'lecons';
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->conn = $this->db->getConnection();
    }
    
    // =================== MÉTHODES POUR COMPATIBILITÉ AVEC L'ANCIEN SYSTÈME ===================
    
    /**
     * Récupérer tous les cours de l'ancien système
     */
    public function getAll($typePermis = null) {
        $sql = "SELECT * FROM " . self::TABLE_OLD_COURS . " WHERE actif = 1";
        $params = [];
        
        if ($typePermis) {
            $sql .= " AND type_permis = ?";
            $params[] = $typePermis;
        }
        
        $sql .= " ORDER BY ordre, titre";
        
        $stmt = $this->db->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Récupérer un cours par ID (ancien système)
     */
    public function getById($id) {
        $sql = "SELECT * FROM " . self::TABLE_OLD_COURS . " WHERE id = ? AND actif = 1";
        $stmt = $this->db->query($sql, [$id]);
        return $stmt->fetch();
    }
    
    // =================== MÉTHODES DU NOUVEAU SYSTÈME ===================
    
    /**
     * Méthode pour créer un cours avec gestion des erreurs pour l'interface admin
     */
    public function createCourse($data, $instructeurId = null) {
        try {
            // Validation des champs requis
            $requiredFields = ['titre', 'description', 'type_permis'];
            foreach ($requiredFields as $field) {
                if (empty($data[$field])) {
                    return [
                        'success' => false,
                        'message' => "Le champ {$field} est requis"
                    ];
                }
            }

            // Préparer les données avec l'instructeur ID
            if ($instructeurId) {
                $data['instructeur_id'] = $instructeurId;
            }

            // Créer le cours
            $coursId = $this->createCours($data);

            return [
                'success' => true,
                'message' => 'Cours créé avec succès',
                'cours_id' => $coursId
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Créer un nouveau cours
     */
    public function createCours($data) {
        // Créons dans la table 'cours' pour la compatibilité avec les chapitres et leçons
        $sql = "INSERT INTO " . self::TABLE_OLD_COURS . " (titre, description, type_permis, niveau, duree_estimee, image_url, actif) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            $data['titre'],
            $data['description'] ?? '',
            $data['categorie'] ?? 'B', // Mapping categorie vers type_permis
            $data['niveau'] ?? 'debutant',
            $data['duree_heures'] ?? 60,
            $data['image_url'] ?? null,
            1 // actif
        ]);
        
        $coursId = $this->conn->lastInsertId();
        
        // Créer aussi dans cours_formations si elle existe pour les nouvelles fonctionnalités
        try {
            $sql2 = "INSERT INTO " . self::TABLE_COURS . " (titre, description, categorie, niveau, duree_heures, prix, 
                    image_url, video_intro_url, instructeur_id, statut, langue, objectifs, prerequis, public_cible) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt2 = $this->conn->prepare($sql2);
            $stmt2->execute([
                $data['titre'],
                $data['description'] ?? '',
                $data['categorie'] ?? 'general',
                $data['niveau'] ?? 'debutant',
                $data['duree_heures'] ?? 0,
                $data['prix'] ?? 0,
                $data['image_url'] ?? null,
                $data['video_intro_url'] ?? null,
                $data['instructeur_id'] ?? $_SESSION['user_id'] ?? 1,
                $data['statut'] ?? 'brouillon',
                $data['langue'] ?? 'fr',
                $data['objectifs'] ?? null,
                $data['prerequis'] ?? null,
                $data['public_cible'] ?? null
            ]);
        } catch (Exception $e) {
            // Si la table cours_formations n'existe pas, on continue
        }
        
        return $coursId;
    }
    
    /**
     * Récupérer un cours complet avec statistiques
     */
    public function getCours($coursId) {
        $sql = "SELECT c.*, u.nom as instructeur_nom, u.prenom as instructeur_prenom,
                (SELECT COUNT(*) FROM " . self::TABLE_INSCRIPTIONS . " WHERE cours_id = c.id) as nb_inscrits,
                (SELECT AVG(note) FROM " . self::TABLE_EVALUATIONS . " WHERE cours_id = c.id) as note_moyenne,
                (SELECT COUNT(*) FROM " . self::TABLE_CHAPITRES . " WHERE cours_id = c.id) as nb_chapitres,
                (SELECT SUM(duree_minutes) FROM " . self::TABLE_LECONS . " l 
                 INNER JOIN " . self::TABLE_CHAPITRES . " ch ON l.chapitre_id = ch.id 
                 WHERE ch.cours_id = c.id) as duree_totale_minutes
                FROM " . self::TABLE_COURS . " c
                LEFT JOIN users u ON c.instructeur_id = u.id
                WHERE c.id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$coursId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Mettre à jour un cours
     */
    public function updateCours($coursId, $data) {
        $sql = "UPDATE " . self::TABLE_COURS . " SET
                titre = ?, description = ?, categorie = ?, niveau = ?, 
                duree_heures = ?, prix = ?, image_url = ?, video_intro_url = ?,
                statut = ?, langue = ?, objectifs = ?, prerequis = ?, public_cible = ?
                WHERE id = ?";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            $data['titre'],
            $data['description'],
            $data['categorie'],
            $data['niveau'],
            $data['duree_heures'],
            $data['prix'],
            $data['image_url'] ?? null,
            $data['video_intro_url'] ?? null,
            $data['statut'],
            $data['langue'],
            $data['objectifs'] ?? null,
            $data['prerequis'] ?? null,
            $data['public_cible'] ?? null,
            $coursId
        ]);
    }
    
    /**
     * Récupérer tous les cours avec filtres
     */
    public function getAllCours($filters = []) {
        $sql = "SELECT c.*, u.nom as instructeur_nom, u.prenom as instructeur_prenom,
                (SELECT COUNT(*) FROM " . self::TABLE_INSCRIPTIONS . " WHERE cours_id = c.id) as nb_inscrits,
                (SELECT AVG(note) FROM " . self::TABLE_EVALUATIONS . " WHERE cours_id = c.id) as note_moyenne
                FROM " . self::TABLE_COURS . " c
                LEFT JOIN users u ON c.instructeur_id = u.id
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['categorie'])) {
            $sql .= " AND c.categorie = ?";
            $params[] = $filters['categorie'];
        }
        
        if (!empty($filters['niveau'])) {
            $sql .= " AND c.niveau = ?";
            $params[] = $filters['niveau'];
        }
        
        if (!empty($filters['statut'])) {
            $sql .= " AND c.statut = ?";
            $params[] = $filters['statut'];
        }
        
        if (!empty($filters['instructeur_id'])) {
            $sql .= " AND c.instructeur_id = ?";
            $params[] = $filters['instructeur_id'];
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (c.titre LIKE ? OR c.description LIKE ?)";
            $params[] = '%' . $filters['search'] . '%';
            $params[] = '%' . $filters['search'] . '%';
        }
        
        $sql .= " ORDER BY c.created_at DESC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // =================== GESTION DES CHAPITRES ===================
    
    /**
     * Récupérer les chapitres d'un cours (ancien système)
     */
    public function getChapitres($coursId, $oldSystem = false) {
        if ($oldSystem) {
            $sql = "SELECT * FROM " . self::TABLE_OLD_CHAPITRES . " WHERE cours_id = ? AND actif = 1 ORDER BY ordre";
            $stmt = $this->db->query($sql, [$coursId]);
            return $stmt->fetchAll();
        }
        
        $sql = "SELECT ch.*, 
                (SELECT COUNT(*) FROM " . self::TABLE_LECONS . " WHERE chapitre_id = ch.id) as nb_lecons,
                (SELECT SUM(duree_minutes) FROM " . self::TABLE_LECONS . " WHERE chapitre_id = ch.id) as duree_totale
                FROM " . self::TABLE_CHAPITRES . " ch
                WHERE ch.cours_id = ?
                ORDER BY ch.ordre ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$coursId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Ajouter un chapitre
     */
    public function addChapitre($data) {
        $sql = "INSERT INTO " . self::TABLE_CHAPITRES . " (cours_id, titre, description, ordre) 
                VALUES (?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            $data['cours_id'],
            $data['titre'],
            $data['description'] ?? '',
            $data['ordre'] ?? 0
        ]);
        
        return $this->conn->lastInsertId();
    }
    
    /**
     * Supprimer un chapitre
     */
    public function deleteChapter($chapitreId) {
        $sql = "DELETE FROM " . self::TABLE_CHAPITRES . " WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$chapitreId]);
    }
    
    // =================== GESTION DES LEÇONS ===================
    
    /**
     * Récupérer les leçons d'un chapitre
     */
    public function getLecons($chapitreId) {
        $sql = "SELECT * FROM " . self::TABLE_LECONS . " 
                WHERE chapitre_id = ?
                ORDER BY ordre ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$chapitreId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Récupérer les leçons par chapitre (pour l'ancien système)
     */
    public function getLessonsByChapter($chapitreId) {
        return $this->getLecons($chapitreId);
    }
    
    /**
     * Ajouter une leçon
     */
    public function addLesson($data) {
        $sql = "INSERT INTO " . self::TABLE_LECONS . " (chapitre_id, titre, type_contenu, contenu, 
                duree_minutes, ordre, est_gratuit, points_completion) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            $data['chapitre_id'],
            $data['titre'],
            $data['type_contenu'] ?? 'texte',
            $data['contenu'] ?? '',
            $data['duree_minutes'] ?? 10,
            $data['ordre'] ?? 0,
            isset($data['est_gratuit']) ? ($data['est_gratuit'] ? 1 : 0) : 0,
            $data['points_completion'] ?? 10
        ]);
        
        return $this->conn->lastInsertId();
    }
    
    /**
     * Alias pour compatibilité
     */
    public function addLecon($data) {
        return $this->addLesson($data);
    }
    
    /**
     * Supprimer une leçon
     */
    public function deleteLesson($leconId) {
        $sql = "DELETE FROM " . self::TABLE_LECONS . " WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$leconId]);
    }
    
    // =================== GESTION DES INSCRIPTIONS ET PROGRESSION ===================
    
    /**
     * Inscrire un utilisateur à un cours
     */
    public function inscrireUtilisateur($userId, $coursId) {
        $sql = "INSERT INTO " . self::TABLE_INSCRIPTIONS . " (user_id, cours_id, date_inscription, statut) 
                VALUES (?, ?, NOW(), 'en_cours')";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$userId, $coursId]);
    }
    
    /**
     * Vérifier si un utilisateur est inscrit
     */
    public function estInscrit($userId, $coursId) {
        $sql = "SELECT COUNT(*) FROM " . self::TABLE_INSCRIPTIONS . " 
                WHERE user_id = ? AND cours_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$userId, $coursId]);
        return $stmt->fetchColumn() > 0;
    }
    
    /**
     * Marquer une leçon comme complétée
     */
    public function marquerLeconComplete($userId, $leconId, $pourcentage = 100) {
        // Vérifier si une entrée existe déjà
        $sql = "SELECT id FROM " . self::TABLE_PROGRESSION . " 
                WHERE user_id = ? AND lecon_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$userId, $leconId]);
        
        if ($stmt->fetchColumn()) {
            // Mettre à jour
            $sql = "UPDATE " . self::TABLE_PROGRESSION . " 
                    SET progression = ?, statut = ?, updated_at = NOW()
                    WHERE user_id = ? AND lecon_id = ?";
            
            $statut = $pourcentage >= 100 ? 'complete' : 'en_cours';
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([$pourcentage, $statut, $userId, $leconId]);
        } else {
            // Insérer
            $sql = "INSERT INTO " . self::TABLE_PROGRESSION . " (user_id, lecon_id, progression, statut, temps_passe)
                    VALUES (?, ?, ?, ?, ?)";
            
            $statut = $pourcentage >= 100 ? 'complete' : 'en_cours';
            
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([$userId, $leconId, $pourcentage, $statut, 0]);
        }
    }
    
    /**
     * Obtenir la progression de tous les cours pour un utilisateur
     */
    public function getProgres($userId) {
        $sql = "SELECT 
                    c.id,
                    c.titre,
                    COUNT(DISTINCT l.id) as total_lecons,
                    COUNT(DISTINCT CASE WHEN p.statut = 'complete' THEN l.id END) as lecons_completes,
                    CASE 
                        WHEN COUNT(DISTINCT l.id) > 0 
                        THEN (COUNT(DISTINCT CASE WHEN p.statut = 'complete' THEN l.id END) * 100.0 / COUNT(DISTINCT l.id))
                        ELSE 0 
                    END as progression
                FROM " . self::TABLE_INSCRIPTIONS . " ci
                INNER JOIN " . self::TABLE_OLD_COURS . " c ON ci.cours_id = c.id
                LEFT JOIN " . self::TABLE_OLD_CHAPITRES . " ch ON c.id = ch.formation_id
                LEFT JOIN " . self::TABLE_OLD_LECONS . " l ON ch.id = l.chapitre_id
                LEFT JOIN " . self::TABLE_PROGRESSION . " p ON l.id = p.lecon_id AND p.user_id = ci.user_id
                WHERE ci.user_id = ?
                GROUP BY c.id, c.titre";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Obtenir la progression d'un cours pour un utilisateur
     */
    public function getProgressionCours($userId, $coursId) {
        $sql = "SELECT 
                COUNT(DISTINCT l.id) as total_lecons,
                COUNT(DISTINCT CASE WHEN p.progression >= 100 THEN l.id END) as lecons_completes,
                COALESCE(AVG(p.progression), 0) as pourcentage_moyen,
                COALESCE(SUM(p.temps_passe), 0) as temps_total_minutes
                FROM " . self::TABLE_CHAPITRES . " ch
                INNER JOIN " . self::TABLE_LECONS . " l ON ch.id = l.chapitre_id
                LEFT JOIN " . self::TABLE_PROGRESSION . " p ON l.id = p.lecon_id AND p.user_id = ?
                WHERE ch.cours_id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$userId, $coursId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Récupérer les cours auxquels un utilisateur est inscrit
     */
    public function getCoursInscrits($userId) {
        $sql = "SELECT c.*, ci.date_inscription, ci.date_completion,
                u.nom as instructeur_nom, u.prenom as instructeur_prenom,
                (SELECT COUNT(DISTINCT l.id) FROM " . self::TABLE_CHAPITRES . " ch 
                 INNER JOIN " . self::TABLE_LECONS . " l ON ch.id = l.chapitre_id 
                 WHERE ch.cours_id = c.id) as total_lecons,
                (SELECT COUNT(DISTINCT l.id) FROM " . self::TABLE_CHAPITRES . " ch 
                 INNER JOIN " . self::TABLE_LECONS . " l ON ch.id = l.chapitre_id 
                 INNER JOIN " . self::TABLE_PROGRESSION . " p ON l.id = p.lecon_id 
                 WHERE ch.cours_id = c.id AND p.user_id = ? AND p.statut = 'complete') as lecons_completes
                FROM " . self::TABLE_COURS . " c
                INNER JOIN " . self::TABLE_INSCRIPTIONS . " ci ON c.id = ci.cours_id
                LEFT JOIN users u ON c.instructeur_id = u.id
                WHERE ci.user_id = ? AND ci.statut = 'en_cours'
                ORDER BY ci.date_inscription DESC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // =================== GESTION DES QUIZ ===================
    
    /**
     * Ajouter une question de quiz
     */
    public function addQuizQuestion($data) {
        $sql = "INSERT INTO " . self::TABLE_QUIZ_QUESTIONS . " (lecon_id, question, type, options, reponse_correcte, explication, points) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            $data['lecon_id'],
            $data['question'],
            $data['type'] ?? 'choix_unique',
            json_encode($data['options'] ?? []),
            json_encode($data['reponse_correcte']), // Encoder en JSON pour éviter les problèmes
            $data['explication'] ?? '',
            $data['points'] ?? 1
        ]);
        
        return $this->conn->lastInsertId();
    }
    
    /**
     * Récupérer les questions d'un quiz
     */
    public function getQuizQuestions($leconId) {
        $sql = "SELECT * FROM " . self::TABLE_QUIZ_QUESTIONS . " 
                WHERE lecon_id = ?
                ORDER BY ordre ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$leconId]);
        $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Décoder les options et réponses JSON
        foreach ($questions as &$question) {
            $question['options'] = json_decode($question['options'], true);
            $question['reponse_correcte'] = json_decode($question['reponse_correcte'], true);
        }
        
        return $questions;
    }
    
    /**
     * Sauvegarder une réponse de quiz
     */
    public function saveQuizReponse($userId, $questionId, $reponse, $estCorrect) {
        $sql = "INSERT INTO " . self::TABLE_QUIZ_REPONSES . " (user_id, question_id, reponse, est_correct, repondu_at) 
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                reponse = VALUES(reponse), 
                est_correct = VALUES(est_correct),
                repondu_at = NOW()";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$userId, $questionId, json_encode($reponse), $estCorrect ? 1 : 0]);
    }
    
    // =================== STATISTIQUES INSTRUCTEUR ===================
    
    /**
     * Obtenir le nombre d'étudiants inscrits
     */
    public function getEnrolledCount($coursId) {
        $sql = "SELECT COUNT(*) FROM " . self::TABLE_INSCRIPTIONS . " WHERE cours_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$coursId]);
        return $stmt->fetchColumn();
    }
    
    /**
     * Obtenir le taux de complétion moyen
     */
    public function getCompletionRate($coursId) {
        $sql = "SELECT AVG(progression) as taux FROM (
                    SELECT ci.user_id,
                        (SELECT COUNT(DISTINCT l.id) FROM " . self::TABLE_CHAPITRES . " ch 
                         INNER JOIN " . self::TABLE_LECONS . " l ON ch.id = l.chapitre_id 
                         INNER JOIN " . self::TABLE_PROGRESSION . " p ON l.id = p.lecon_id 
                         WHERE ch.cours_id = ? AND p.user_id = ci.user_id AND p.statut = 'complete') * 100.0 /
                        NULLIF((SELECT COUNT(DISTINCT l.id) FROM " . self::TABLE_CHAPITRES . " ch 
                         INNER JOIN " . self::TABLE_LECONS . " l ON ch.id = l.chapitre_id 
                         WHERE ch.cours_id = ?), 0) as progression
                    FROM " . self::TABLE_INSCRIPTIONS . " ci
                    WHERE ci.cours_id = ?
                ) as prog";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$coursId, $coursId, $coursId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['taux'] ?? 0;
    }
    
    /**
     * Obtenir la note moyenne
     */
    public function getAverageRating($coursId) {
        $sql = "SELECT AVG(note) as moyenne FROM " . self::TABLE_EVALUATIONS . " WHERE cours_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$coursId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['moyenne'] ?? 0;
    }
    
    /**
     * Obtenir la liste des étudiants avec leur progression
     */
    public function getEnrolledStudents($coursId) {
        $sql = "SELECT 
                    u.id, u.nom, u.prenom, u.email,
                    ci.date_inscription,
                    (SELECT COUNT(DISTINCT l.id) FROM " . self::TABLE_CHAPITRES . " ch 
                     INNER JOIN " . self::TABLE_LECONS . " l ON ch.id = l.chapitre_id 
                     INNER JOIN " . self::TABLE_PROGRESSION . " p ON l.id = p.lecon_id 
                     WHERE ch.cours_id = ? AND p.user_id = u.id AND p.statut = 'complete') as lecons_completes,
                    (SELECT COUNT(DISTINCT l.id) FROM " . self::TABLE_CHAPITRES . " ch 
                     INNER JOIN " . self::TABLE_LECONS . " l ON ch.id = l.chapitre_id 
                     WHERE ch.cours_id = ?) as total_lecons
                FROM utilisateurs u
                INNER JOIN " . self::TABLE_INSCRIPTIONS . " ci ON u.id = ci.user_id
                WHERE ci.cours_id = ?
                ORDER BY ci.date_inscription DESC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$coursId, $coursId, $coursId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // =================== MÉTHODES POUR COMPATIBILITÉ AVEC FORMATIONS ===================
    
    /**
     * Créer une formation (utilise le système de cours)
     * Pour compatibilité avec l'ancien système
     */
    public function create($data) {
        // Adapter les données pour le nouveau système
        $newData = [
            'titre' => $data['titre'] ?? $data['nom'] ?? '',
            'description' => $data['description'] ?? '',
            'categorie' => $data['categorie'] ?? 'general',
            'niveau' => $data['niveau'] ?? 'debutant',
            'duree_heures' => $data['duree_heures'] ?? $data['duree_estimee'] ?? 30,
            'prix' => $data['prix'] ?? 0,
            'instructeur_id' => $data['instructeur_id'] ?? $_SESSION['user_id'] ?? 1,
            'statut' => 'publie'
        ];
        
        return $this->createCours($newData);
    }
    
    /**
     * Mettre à jour une formation
     */
    public function update($id, $data) {
        // Adapter les données
        $newData = [
            'titre' => $data['titre'] ?? $data['nom'] ?? '',
            'description' => $data['description'] ?? '',
            'categorie' => $data['categorie'] ?? 'general',
            'niveau' => $data['niveau'] ?? 'debutant',
            'duree_heures' => $data['duree_heures'] ?? $data['duree_estimee'] ?? 30,
            'prix' => $data['prix'] ?? 0,
            'statut' => $data['statut'] ?? 'publie',
            'langue' => $data['langue'] ?? 'fr',
            'objectifs' => $data['objectifs'] ?? null,
            'prerequis' => $data['prerequis'] ?? null,
            'public_cible' => $data['public_cible'] ?? null
        ];
        
        return $this->updateCours($id, $newData);
    }
}
?>
