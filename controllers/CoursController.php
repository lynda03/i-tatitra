<?php
require_once 'config/session.php';
require_once 'models/Cours.php';
require_once 'models/User.php';
require_once 'utils/Security.php';

class CoursController {
    private $coursModel;
    private $userModel;
    
    public function __construct() {
        $this->coursModel = new Cours();
        $this->userModel = new User();
        SessionManager::start();
        SessionManager::requireAuth();
    }
    
    public function getCours($typePermis = null) {
        try {
            $typePermis = $typePermis ?: SessionManager::get('user_type_permis', 'B');
            $cours = $this->coursModel->getAll($typePermis);
            $userId = SessionManager::getUserId();
            
            // Ajouter les informations de progression
            foreach ($cours as &$cour) {
                $chapitres = $this->coursModel->getChapitres($cour['id']);
                $progres = $this->coursModel->getProgres($userId, $cour['id']);
                
                $totalChapitres = count($chapitres);
                $chapitresCompletes = 0;
                $progressionTotale = 0;
                
                foreach ($progres as $p) {
                    $progressionTotale += $p['progression'];
                    if ($p['completed_at']) {
                        $chapitresCompletes++;
                    }
                }
                
                $cour['progression'] = $totalChapitres > 0 ? round($progressionTotale / $totalChapitres) : 0;
                $cour['chapitres_completes'] = $chapitresCompletes;
                $cour['total_chapitres'] = $totalChapitres;
            }
            
            return [
                'success' => true,
                'data' => $cours
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getChapitre($chapitreId) {
        try {
            $chapitre = $this->coursModel->getChapitre($chapitreId);
            
            if (!$chapitre) {
                throw new Exception("Chapitre introuvable");
            }
            
            $lecons = $this->coursModel->getLecons($chapitreId);
            $userId = SessionManager::getUserId();
            $progres = $this->coursModel->getProgres($userId);
            
            // Trouver la progression du chapitre
            $progressionChapitre = 0;
            foreach ($progres as $p) {
                if ($p['chapitre_id'] == $chapitreId) {
                    $progressionChapitre = $p['progression'];
                    break;
                }
            }
            
            return [
                'success' => true,
                'data' => [
                    'chapitre' => $chapitre,
                    'lecons' => $lecons,
                    'progression' => $progressionChapitre
                ]
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getLecon($leconId) {
        try {
            $lecon = $this->coursModel->getLecon($leconId);
            
            if (!$lecon) {
                throw new Exception("Leçon introuvable");
            }
            
            $questions = $this->coursModel->getQuestions($leconId);
            
            return [
                'success' => true,
                'data' => [
                    'lecon' => $lecon,
                    'questions' => $questions
                ]
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function repondreQuestion($questionId, $reponse, $tempsReponse, $csrfToken) {
        try {
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            $question = $this->coursModel->getQuestion($questionId);
            if (!$question) {
                throw new Exception("Question introuvable");
            }
            
            $estCorrecte = ($reponse === $question['reponse_correcte']);
            $userId = SessionManager::getUserId();
            
            // Sauvegarder la réponse
            $this->coursModel->saveReponse($userId, $questionId, $reponse, $estCorrecte, $tempsReponse);
            
            // Vérifier si c'est une nouvelle bonne réponse pour l'attribution de badges
            $this->verifierBadges($userId);
            
            return [
                'success' => true,
                'data' => [
                    'correcte' => $estCorrecte,
                    'explication' => $question['explication'],
                    'reponse_correcte' => $question['reponse_correcte']
                ]
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function updateProgression($chapitreId, $progression, $csrfToken) {
        try {
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            $progression = max(0, min(100, (int)$progression));
            $userId = SessionManager::getUserId();
            
            $this->coursModel->updateProgres($userId, $chapitreId, $progression);
            
            // Vérifier les badges
            $this->verifierBadges($userId);
            
            return [
                'success' => true,
                'message' => 'Progression mise à jour'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getQuestionsRevision($limit = 20) {
        try {
            $userId = SessionManager::getUserId();
            $questions = $this->coursModel->getQuestionsRevision($userId, $limit);
            
            return [
                'success' => true,
                'data' => $questions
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
            $stats = $this->coursModel->getStatistiquesQuestions($userId);
            $progres = $this->coursModel->getProgres($userId);
            
            // Calculer les statistiques globales
            $chapitresTermines = 0;
            $progressionMoyenne = 0;
            
            if ($progres) {
                foreach ($progres as $p) {
                    if ($p['completed_at']) {
                        $chapitresTermines++;
                    }
                    $progressionMoyenne += $p['progression'];
                }
                $progressionMoyenne = round($progressionMoyenne / count($progres));
            }
            
            return [
                'success' => true,
                'data' => array_merge($stats ?: [], [
                    'chapitres_termines' => $chapitresTermines,
                    'progression_moyenne' => $progressionMoyenne
                ])
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    private function verifierBadges($userId) {
        $stats = $this->userModel->getStats($userId);
        
        // Badge premier cours
        if ($stats['chapitres_vus'] >= 1) {
            $this->userModel->awardBadge($userId, 'PREMIER_COURS');
        }
        
        // Badge série parfaite (10 bonnes réponses consécutives)
        // TODO: Implémenter la logique des séries consécutives
        
        // Badge expert (95% de réussite sur 100 questions)
        if ($stats['questions_repondues'] >= 100) {
            $tauxReussite = ($stats['bonnes_reponses'] / $stats['questions_repondues']) * 100;
            if ($tauxReussite >= 95) {
                $this->userModel->awardBadge($userId, 'EXPERT');
            }
        }
        
        // Badge assidu (connexion 7 jours consécutifs)
        // TODO: Implémenter la logique des connexions consécutives
    }
}
?>