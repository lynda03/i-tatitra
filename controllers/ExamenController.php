<?php
require_once 'config/session.php';
require_once 'models/Examen.php';
require_once 'models/User.php';
require_once 'utils/Security.php';

class ExamenController {
    private $examenModel;
    private $userModel;
    
    public function __construct() {
        $this->examenModel = new Examen();
        $this->userModel = new User();
        SessionManager::start();
        SessionManager::requireAuth();
    }
    
    public function creerExamen($typePermis, $mode = 'complet', $csrfToken = null) {
        try {
            if ($csrfToken && !Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            $userId = SessionManager::getUserId();
            
            // Vérifier qu'il n'y a pas déjà un examen en cours
            $sql = "SELECT id FROM examens_resultats WHERE user_id = ? AND statut = ?";
            $db = Database::getInstance();
            $stmt = $db->query($sql, [$userId, EXAM_STATUS['EN_COURS']]);
            
            if ($stmt->fetch()) {
                throw new Exception("Vous avez déjà un examen en cours");
            }
            
            $examenId = $this->examenModel->creerExamen($userId, $typePermis, $mode);
            
            return [
                'success' => true,
                'data' => ['examen_id' => $examenId],
                'message' => 'Examen créé avec succès'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getExamen($examenId) {
        try {
            $userId = SessionManager::getUserId();
            $examen = $this->examenModel->getExamen($examenId, $userId);
            
            if (!$examen) {
                throw new Exception("Examen introuvable");
            }
            
            $questions = $this->examenModel->getQuestionsExamen($examenId);
            
            // Calculer le temps restant
            $tempsEcoule = time() - strtotime($examen['created_at']);
            $tempsRestant = max(0, ($examen['duree_limite'] * 60) - $tempsEcoule);
            
            return [
                'success' => true,
                'data' => [
                    'examen' => $examen,
                    'questions' => $questions,
                    'temps_restant' => $tempsRestant,
                    'temps_ecoule' => $tempsEcoule
                ]
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function repondreQuestion($examenId, $questionId, $reponse, $tempsReponse, $csrfToken) {
        try {
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            $this->examenModel->saveReponseExamen($examenId, $questionId, $reponse, $tempsReponse);
            
            return [
                'success' => true,
                'message' => 'Réponse enregistrée'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function terminerExamen($examenId, $csrfToken, $raison = 'termine') {
        try {
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            $score = $this->examenModel->terminerExamen($examenId, $raison);
            $resultat = $this->examenModel->getResultatExamen($examenId);
            
            // Vérifier les badges
            $this->verifierBadgesExamen(SessionManager::getUserId(), $resultat);
            
            return [
                'success' => true,
                'data' => [
                    'score' => $score,
                    'resultat' => $resultat,
                    'reussi' => $score >= EXAM_CONFIG['PASSING_SCORE']
                ],
                'message' => SUCCESS_MESSAGES['EXAM_COMPLETED']
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getResultat($examenId) {
        try {
            $resultat = $this->examenModel->getResultatExamen($examenId);
            
            if (!$resultat || $resultat['user_id'] !== SessionManager::getUserId()) {
                throw new Exception("Résultat introuvable");
            }
            
            return [
                'success' => true,
                'data' => $resultat
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getHistorique($limit = 10) {
        try {
            $userId = SessionManager::getUserId();
            $historique = $this->examenModel->getHistoriqueExamens($userId, $limit);
            
            return [
                'success' => true,
                'data' => $historique
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getStatistiques() {
        try {
            $userId = SessionManager::getUserId();
            $stats = $this->examenModel->getStatistiquesExamens($userId);
            
            // Calculer des métriques supplémentaires
            if ($stats) {
                $stats['taux_reussite'] = $stats['examens_termines'] > 0 ? 
                    round(($stats['examens_reussis'] / $stats['examens_termines']) * 100, 1) : 0;
                
                $stats['progression'] = $stats['meilleur_score'] >= EXAM_CONFIG['PASSING_SCORE'] ? 100 : 
                    round(($stats['meilleur_score'] / EXAM_CONFIG['PASSING_SCORE']) * 100, 1);
            }
            
            return [
                'success' => true,
                'data' => $stats ?: []
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    private function verifierBadgesExamen($userId, $resultat) {
        // Badge premier examen terminé
        if ($resultat['score'] >= EXAM_CONFIG['PASSING_SCORE']) {
            $this->userModel->awardBadge($userId, 'PREMIER_EXAMEN_REUSSI');
        }
        
        // Badge score parfait
        if ($resultat['score'] == 40) {
            $this->userModel->awardBadge($userId, 'SCORE_PARFAIT');
        }
        
        // Badge rapidité (moins de 20 minutes)
        if ($resultat['duree_reelle'] <= 20) {
            $this->userModel->awardBadge($userId, 'RAPIDE');
        }
    }
    
    public function verifierTemps($examenId) {
        try {
            $userId = SessionManager::getUserId();
            $examen = $this->examenModel->getExamen($examenId, $userId);
            
            if (!$examen || $examen['statut'] !== EXAM_STATUS['EN_COURS']) {
                return [
                    'success' => false,
                    'expired' => true,
                    'message' => 'Examen non valide'
                ];
            }
            
            $tempsEcoule = time() - strtotime($examen['created_at']);
            $tempsLimite = $examen['duree_limite'] * 60;
            
            if ($tempsEcoule >= $tempsLimite) {
                // Terminer automatiquement l'examen
                $this->examenModel->terminerExamen($examenId, 'timeout');
                
                return [
                    'success' => false,
                    'expired' => true,
                    'message' => 'Temps limite dépassé'
                ];
            }
            
            return [
                'success' => true,
                'temps_restant' => $tempsLimite - $tempsEcoule,
                'expired' => false
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'expired' => true
            ];
        }
    }
}
?>