<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Formation.php';
require_once __DIR__ . '/../models/Chapitre.php';
require_once __DIR__ . '/../models/Lecon.php';
require_once __DIR__ . '/../models/User.php';

class FormationController {
    private $formationModel;
    private $chapitreModel;
    private $leconModel;
    private $userModel;
    
    public function __construct() {
        $this->formationModel = new Formation();
        $this->chapitreModel = new Chapitre();
        $this->leconModel = new Lecon();
        $this->userModel = new User();
    }
    
    /**
     * Affiche la liste des formations
     */
    public function index() {
        session_start();
        
        // Récupérer toutes les formations actives
        $formations = $this->formationModel->getAllFormations();
        
        // Pour chaque formation, récupérer les statistiques
        foreach ($formations as &$formation) {
            $formation['stats'] = $this->formationModel->getFormationStats($formation['id']);
            if (isset($_SESSION['user_id'])) {
                $formation['progress'] = $this->formationModel->getUserFormationProgress(
                    $_SESSION['user_id'], 
                    $formation['id']
                );
            }
        }
        
        // Charger la vue
        require_once __DIR__ . '/../views/formations/index.php';
    }
    
    /**
     * Affiche une formation avec ses chapitres
     */
    public function show($formationId) {
        session_start();
        
        // Récupérer la formation
        $formation = $this->formationModel->getFormationById($formationId);
        
        if (!$formation) {
            header('Location: /formations');
            exit;
        }
        
        // Récupérer les statistiques
        $formation['stats'] = $this->formationModel->getFormationStats($formationId);
        
        // Pour chaque chapitre, récupérer la progression si connecté
        if (isset($_SESSION['user_id'])) {
            $formation['progress'] = $this->formationModel->getUserFormationProgress(
                $_SESSION['user_id'], 
                $formationId
            );
            
            foreach ($formation['chapitres'] as &$chapitre) {
                $chapitre['progress'] = $this->formationModel->getUserChapitreProgress(
                    $_SESSION['user_id'], 
                    $chapitre['id']
                );
                $chapitre['accessible'] = $this->chapitreModel->checkPrerequisites(
                    $_SESSION['user_id'], 
                    $chapitre['id']
                );
            }
        }
        
        // Charger la vue
        require_once __DIR__ . '/../views/formations/show.php';
    }
    
    /**
     * Affiche un chapitre avec ses leçons
     */
    public function showChapitre($chapitreId) {
        session_start();
        
        // Récupérer le chapitre
        $chapitre = $this->chapitreModel->getById($chapitreId);
        
        if (!$chapitre) {
            header('Location: /formations');
            exit;
        }
        
        // Vérifier les prérequis si connecté
        if (isset($_SESSION['user_id'])) {
            $accessible = $this->chapitreModel->checkPrerequisites($_SESSION['user_id'], $chapitreId);
            if (!$accessible) {
                $_SESSION['error'] = "Vous devez d'abord compléter le chapitre précédent.";
                header('Location: /formations/' . $chapitre['formation_id']);
                exit;
            }
            
            // Récupérer la progression
            $chapitre['progress'] = $this->formationModel->getUserChapitreProgress(
                $_SESSION['user_id'], 
                $chapitreId
            );
        }
        
        // Récupérer les leçons
        $chapitre['lecons'] = $this->chapitreModel->getLecons($chapitreId);
        
        // Pour chaque leçon, récupérer la progression si connecté
        if (isset($_SESSION['user_id'])) {
            foreach ($chapitre['lecons'] as &$lecon) {
                $lecon['progress'] = $this->formationModel->getUserLeconProgress(
                    $_SESSION['user_id'], 
                    $lecon['id']
                );
            }
        }
        
        // Charger la vue
        require_once __DIR__ . '/../views/chapitres/show.php';
    }
    
    /**
     * Affiche une leçon
     */
    public function showLecon($leconId) {
        session_start();
        
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['error'] = "Vous devez être connecté pour accéder aux leçons.";
            header('Location: /login');
            exit;
        }
        
        // Récupérer la leçon
        $lecon = $this->leconModel->getById($leconId);
        
        if (!$lecon) {
            header('Location: /formations');
            exit;
        }
        
        // Récupérer la progression
        $progress = $this->formationModel->getUserLeconProgress($_SESSION['user_id'], $leconId);
        
        // Si première visite, créer une entrée de progression
        if (!$progress) {
            $this->formationModel->updateLeconProgress($_SESSION['user_id'], $leconId, [
                'statut' => 'en_cours',
                'progression' => 0,
                'temps_passe' => 0,
                'derniere_position' => 0,
                'points_gagnes' => 0
            ]);
            $progress = $this->formationModel->getUserLeconProgress($_SESSION['user_id'], $leconId);
        }
        
        // Récupérer les ressources
        $lecon['ressources'] = $this->leconModel->getRessources($leconId);
        
        // Récupérer les notes de l'utilisateur
        $lecon['notes'] = $this->formationModel->getUserNotes($_SESSION['user_id'], $leconId);
        
        // Récupérer les leçons précédente et suivante
        $lecon['previous'] = $this->leconModel->getPrevious($leconId);
        $lecon['next'] = $this->leconModel->getNext($leconId);
        
        // Charger la vue
        require_once __DIR__ . '/../views/lecons/show.php';
    }
    
    /**
     * Marque une leçon comme complétée
     */
    public function completeLecon() {
        session_start();
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Non connecté']);
            exit;
        }
        
        $leconId = $_POST['lecon_id'] ?? null;
        
        if (!$leconId) {
            echo json_encode(['success' => false, 'message' => 'Leçon non spécifiée']);
            exit;
        }
        
        // Marquer comme complété
        $result = $this->formationModel->completeLecon($_SESSION['user_id'], $leconId);
        
        if ($result) {
            // Récupérer la prochaine leçon
            $nextLecon = $this->leconModel->getNext($leconId);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Leçon complétée avec succès !',
                'next' => $nextLecon
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la sauvegarde']);
        }
    }
    
    /**
     * Met à jour la progression d'une leçon
     */
    public function updateProgress() {
        session_start();
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false]);
            exit;
        }
        
        $leconId = $_POST['lecon_id'] ?? null;
        $progression = $_POST['progression'] ?? 0;
        $position = $_POST['position'] ?? 0;
        $tempsAjoute = $_POST['temps'] ?? 0;
        
        if (!$leconId) {
            echo json_encode(['success' => false]);
            exit;
        }
        
        $result = $this->formationModel->updateLeconProgress($_SESSION['user_id'], $leconId, [
            'statut' => $progression >= 100 ? 'complete' : 'en_cours',
            'progression' => $progression,
            'temps_passe' => $tempsAjoute,
            'derniere_position' => $position,
            'points_gagnes' => $progression >= 100 ? 10 : 0
        ]);
        
        echo json_encode(['success' => $result]);
    }
    
    /**
     * Ajoute une note à une leçon
     */
    public function addNote() {
        session_start();
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Non connecté']);
            exit;
        }
        
        $leconId = $_POST['lecon_id'] ?? null;
        $contenu = $_POST['contenu'] ?? '';
        $position = $_POST['position'] ?? null;
        
        if (!$leconId || empty($contenu)) {
            echo json_encode(['success' => false, 'message' => 'Données manquantes']);
            exit;
        }
        
        $result = $this->formationModel->addNote($_SESSION['user_id'], $leconId, $contenu, $position);
        
        echo json_encode([
            'success' => $result,
            'message' => $result ? 'Note ajoutée' : 'Erreur'
        ]);
    }
    
    /**
     * Ajoute/retire un favori
     */
    public function toggleFavorite() {
        session_start();
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false]);
            exit;
        }
        
        $leconId = $_POST['lecon_id'] ?? null;
        
        if (!$leconId) {
            echo json_encode(['success' => false]);
            exit;
        }
        
        $action = $this->formationModel->toggleFavorite($_SESSION['user_id'], $leconId);
        
        echo json_encode([
            'success' => true,
            'action' => $action,
            'message' => $action === 'added' ? 'Ajouté aux favoris' : 'Retiré des favoris'
        ]);
    }
    
    /**
     * Évalue une leçon
     */
    public function rateLecon() {
        session_start();
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false]);
            exit;
        }
        
        $leconId = $_POST['lecon_id'] ?? null;
        $note = $_POST['note'] ?? null;
        $commentaire = $_POST['commentaire'] ?? null;
        
        if (!$leconId || !$note) {
            echo json_encode(['success' => false]);
            exit;
        }
        
        $result = $this->formationModel->rateLecon($_SESSION['user_id'], $leconId, $note, $commentaire);
        
        echo json_encode([
            'success' => $result,
            'message' => $result ? 'Évaluation enregistrée' : 'Erreur'
        ]);
    }
    
    /**
     * Recherche de leçons
     */
    public function search() {
        $query = $_GET['q'] ?? '';
        $formationId = $_GET['formation'] ?? null;
        $type = $_GET['type'] ?? null;
        $niveau = $_GET['niveau'] ?? null;
        
        $filters = array_filter([
            'formation_id' => $formationId,
            'type' => $type,
            'niveau' => $niveau,
            'limit' => 20
        ]);
        
        $results = $this->leconModel->search($query, $filters);
        
        // Si requête AJAX
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode($results);
        } else {
            // Charger la vue de recherche
            require_once __DIR__ . '/../views/formations/search.php';
        }
    }
}
