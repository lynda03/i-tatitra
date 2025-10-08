<?php
require_once 'config/database.php';

class Examen {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function creerExamen($userId, $typePermis, $mode = 'complet') {
        try {
            $this->db->beginTransaction();
            
            // Créer l'examen
            $sql = "INSERT INTO exam_sessions (user_id, exam_type, status, score, questions_count, correct_answers, created_at, started_at)
                    VALUES (?, ?, ?, 0, 40, 0, NOW(), NOW())";

            $stmt = $this->db->query($sql, [
                $userId,
                $typePermis,
                'en_cours'
            ]);
            
            $examenId = $this->db->lastInsertId();
            
            // Sélectionner les questions
            $questions = $this->selectionnerQuestions($typePermis, EXAM_CONFIG['QUESTIONS_COUNT']);
            
            // Ajouter les questions à l'examen
            foreach ($questions as $index => $question) {
                $sql = "INSERT INTO examen_questions (examen_id, question_id, ordre) VALUES (?, ?, ?)";
                $this->db->query($sql, [$examenId, $question['id'], $index + 1]);
            }
            
            $this->db->commit();
            return $examenId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    private function selectionnerQuestions($typePermis, $nombreQuestions) {
        // Sélection équilibrée par chapitre
        $sql = "SELECT q.*, l.chapitre_id 
                FROM questions q
                JOIN lecons l ON q.lecon_id = l.id
                JOIN chapitres ch ON l.chapitre_id = ch.id
                JOIN cours c ON ch.cours_id = c.id
                WHERE c.type_permis = ? AND q.actif = 1
                ORDER BY RAND()";
        
        $stmt = $this->db->query($sql, [$typePermis]);
        $toutesQuestions = $stmt->fetchAll();
        
        if (count($toutesQuestions) < $nombreQuestions) {
            throw new Exception("Pas assez de questions disponibles pour ce type de permis");
        }
        
        // Regrouper par chapitre pour une sélection équilibrée
        $questionsParChapitre = [];
        foreach ($toutesQuestions as $question) {
            $questionsParChapitre[$question['chapitre_id']][] = $question;
        }
        
        $questionsSelectionnees = [];
        $chapitres = array_keys($questionsParChapitre);
        $questionsParChapitreNb = floor($nombreQuestions / count($chapitres));
        $reste = $nombreQuestions % count($chapitres);
        
        foreach ($chapitres as $chapitreId) {
            $nb = $questionsParChapitreNb + ($reste > 0 ? 1 : 0);
            $reste--;
            
            $questionsChap = array_slice($questionsParChapitre[$chapitreId], 0, $nb);
            $questionsSelectionnees = array_merge($questionsSelectionnees, $questionsChap);
        }
        
        // Compléter si nécessaire
        while (count($questionsSelectionnees) < $nombreQuestions) {
            foreach ($questionsParChapitre as $questions) {
                foreach ($questions as $question) {
                    if (!in_array($question, $questionsSelectionnees)) {
                        $questionsSelectionnees[] = $question;
                        if (count($questionsSelectionnees) >= $nombreQuestions) break 2;
                    }
                }
            }
        }
        
        return array_slice($questionsSelectionnees, 0, $nombreQuestions);
    }
    
    public function getExamen($examenId, $userId = null) {
        $sql = "SELECT * FROM examens_resultats WHERE id = ?";
        $params = [$examenId];
        
        if ($userId) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        }
        
        $stmt = $this->db->query($sql, $params);
        return $stmt->fetch();
    }
    
    public function getQuestionsExamen($examenId) {
        $sql = "SELECT q.*, eq.ordre, eq.reponse_donnee, eq.temps_reponse
                FROM examen_questions eq
                JOIN questions q ON eq.question_id = q.id
                WHERE eq.examen_id = ?
                ORDER BY eq.ordre";
        
        $stmt = $this->db->query($sql, [$examenId]);
        return $stmt->fetchAll();
    }
    
    public function saveReponseExamen($examenId, $questionId, $reponse, $tempsReponse = null) {
        // Vérifier que l'examen est encore en cours
        $examen = $this->getExamen($examenId);
        if (!$examen || $examen['statut'] !== EXAM_STATUS['EN_COURS']) {
            throw new Exception("Examen non valide ou terminé");
        }
        
        // Vérifier le temps limite
        $tempsEcoule = time() - strtotime($examen['created_at']);
        if ($tempsEcoule > ($examen['duree_limite'] * 60)) {
            $this->terminerExamen($examenId, 'timeout');
            throw new Exception("Temps limite dépassé");
        }
        
        $sql = "UPDATE examen_questions 
                SET reponse_donnee = ?, temps_reponse = ?, repondu_at = NOW()
                WHERE examen_id = ? AND question_id = ?";
        
        return $this->db->query($sql, [$reponse, $tempsReponse, $examenId, $questionId]);
    }
    
    public function terminerExamen($examenId, $raison = 'termine') {
        try {
            $this->db->beginTransaction();
            
            // Calculer le score
            $score = $this->calculerScore($examenId);
            
            $statut = ($raison === 'timeout') ? EXAM_STATUS['TERMINE'] : 
                     (($raison === 'abandon') ? EXAM_STATUS['ABANDONNE'] : EXAM_STATUS['TERMINE']);
            
            // Mettre à jour l'examen
            $sql = "UPDATE examens_resultats 
                    SET statut = ?, score = ?, fini_at = NOW(), 
                        duree_reelle = TIMESTAMPDIFF(MINUTE, created_at, NOW())
                    WHERE id = ?";
            
            $this->db->query($sql, [$statut, $score, $examenId]);
            
            // Sauvegarder les détails des réponses
            $this->sauvegarderDetailsReponses($examenId);
            
            $this->db->commit();
            return $score;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    private function calculerScore($examenId) {
        $sql = "SELECT 
                    COUNT(*) as total_questions,
                    COUNT(CASE WHEN eq.reponse_donnee = q.reponse_correcte THEN 1 END) as bonnes_reponses
                FROM examen_questions eq
                JOIN questions q ON eq.question_id = q.id
                WHERE eq.examen_id = ? AND eq.reponse_donnee IS NOT NULL";
        
        $stmt = $this->db->query($sql, [$examenId]);
        $result = $stmt->fetch();
        
        return $result['total_questions'] > 0 ? 
               round(($result['bonnes_reponses'] / $result['total_questions']) * 40) : 0;
    }
    
    private function sauvegarderDetailsReponses($examenId) {
        $sql = "INSERT INTO reponses_questions (user_id, question_id, reponse_donnee, est_correcte, temps_reponse, created_at)
                SELECT 
                    er.user_id,
                    eq.question_id,
                    eq.reponse_donnee,
                    CASE WHEN eq.reponse_donnee = q.reponse_correcte THEN 1 ELSE 0 END,
                    eq.temps_reponse,
                    NOW()
                FROM examen_questions eq
                JOIN examens_resultats er ON eq.examen_id = er.id
                JOIN questions q ON eq.question_id = q.id
                WHERE eq.examen_id = ? AND eq.reponse_donnee IS NOT NULL";
        
        return $this->db->query($sql, [$examenId]);
    }
    
    public function getResultatExamen($examenId) {
        $sql = "SELECT 
                    er.*,
                    u.prenom,
                    u.nom,
                    COUNT(eq.question_id) as total_questions,
                    COUNT(eq.reponse_donnee) as questions_repondues,
                    COUNT(CASE WHEN eq.reponse_donnee = q.reponse_correcte THEN 1 END) as bonnes_reponses,
                    COUNT(CASE WHEN eq.reponse_donnee != q.reponse_correcte AND eq.reponse_donnee IS NOT NULL THEN 1 END) as mauvaises_reponses
                FROM examens_resultats er
                JOIN users u ON er.user_id = u.id
                LEFT JOIN examen_questions eq ON er.id = eq.examen_id
                LEFT JOIN questions q ON eq.question_id = q.id
                WHERE er.id = ?
                GROUP BY er.id";
        
        $stmt = $this->db->query($sql, [$examenId]);
        return $stmt->fetch();
    }
    
    public function getHistoriqueExamens($userId, $limit = 10) {
        $sql = "SELECT * FROM examens_resultats 
                WHERE user_id = ? AND statut IN (?, ?)
                ORDER BY created_at DESC 
                LIMIT ?";
        
        $stmt = $this->db->query($sql, [$userId, EXAM_STATUS['TERMINE'], EXAM_STATUS['ABANDONNE'], $limit]);
        return $stmt->fetchAll();
    }
    
    public function getStatistiquesExamens($userId) {
        $sql = "SELECT 
                    COUNT(*) as total_examens,
                    COUNT(CASE WHEN statut = ? THEN 1 END) as examens_termines,
                    COUNT(CASE WHEN statut = ? AND score >= ? THEN 1 END) as examens_reussis,
                    AVG(CASE WHEN statut = ? THEN score END) as score_moyen,
                    MAX(score) as meilleur_score,
                    AVG(CASE WHEN statut = ? THEN duree_reelle END) as duree_moyenne
                FROM examens_resultats 
                WHERE user_id = ?";
        
        $stmt = $this->db->query($sql, [
            EXAM_STATUS['TERMINE'],
            EXAM_STATUS['TERMINE'],
            EXAM_CONFIG['PASSING_SCORE'],
            EXAM_STATUS['TERMINE'],
            EXAM_STATUS['TERMINE'],
            $userId
        ]);
        
        return $stmt->fetch();
    }
}
?>