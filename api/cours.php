<?php
require_once '../config/constants.php';
require_once '../config/session.php';
require_once '../controllers/CoursController.php';
require_once '../utils/Security.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

SessionManager::start();
SessionManager::requireAuth();

try {
    $coursController = new CoursController();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'cours':
                    $typePermis = $_GET['type_permis'] ?? null;
                    $result = $coursController->getCours($typePermis);
                    break;
                    
                case 'chapitre':
                    $chapitreId = $_GET['id'] ?? null;
                    if (!$chapitreId) {
                        throw new Exception('ID de chapitre requis');
                    }
                    $result = $coursController->getChapitre($chapitreId);
                    break;
                    
                case 'lecon':
                    $leconId = $_GET['id'] ?? null;
                    if (!$leconId) {
                        throw new Exception('ID de leçon requis');
                    }
                    $result = $coursController->getLecon($leconId);
                    break;
                    
                case 'questions_revision':
                    $limit = $_GET['limit'] ?? 20;
                    $result = $coursController->getQuestionsRevision($limit);
                    break;
                    
                case 'statistiques':
                    $result = $coursController->getStatistiques();
                    break;
                    
                default:
                    throw new Exception('Action non reconnue');
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            switch ($action) {
                case 'repondre_question':
                    $result = $coursController->repondreQuestion(
                        $input['question_id'] ?? null,
                        $input['reponse'] ?? null,
                        $input['temps_reponse'] ?? null,
                        $input['_token'] ?? ''
                    );
                    break;
                    
                case 'update_progression':
                    $result = $coursController->updateProgression(
                        $input['chapitre_id'] ?? null,
                        $input['progression'] ?? null,
                        $input['_token'] ?? ''
                    );
                    break;
                    
                default:
                    throw new Exception('Action non reconnue');
            }
            break;
            
        default:
            throw new Exception('Méthode HTTP non supportée');
    }
    
    echo json_encode($result);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>