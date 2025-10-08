<?php
require_once '../config/constants.php';
require_once '../config/session.php';
require_once '../controllers/ExamenController.php';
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
    $examenController = new ExamenController();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'examen':
                    $examenId = $_GET['id'] ?? null;
                    if (!$examenId) {
                        throw new Exception('ID d\'examen requis');
                    }
                    $result = $examenController->getExamen($examenId);
                    break;
                    
                case 'resultat':
                    $examenId = $_GET['id'] ?? null;
                    if (!$examenId) {
                        throw new Exception('ID d\'examen requis');
                    }
                    $result = $examenController->getResultat($examenId);
                    break;
                    
                case 'historique':
                    $limit = $_GET['limit'] ?? 10;
                    $result = $examenController->getHistorique($limit);
                    break;
                    
                case 'statistiques':
                    $result = $examenController->getStatistiques();
                    break;
                    
                case 'verifier_temps':
                    $examenId = $_GET['id'] ?? null;
                    if (!$examenId) {
                        throw new Exception('ID d\'examen requis');
                    }
                    $result = $examenController->verifierTemps($examenId);
                    break;
                    
                default:
                    throw new Exception('Action non reconnue');
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            switch ($action) {
                case 'creer':
                    $result = $examenController->creerExamen(
                        $input['type_permis'] ?? 'B',
                        $input['mode'] ?? 'complet',
                        $input['_token'] ?? ''
                    );
                    break;
                    
                case 'repondre':
                    $result = $examenController->repondreQuestion(
                        $input['examen_id'] ?? null,
                        $input['question_id'] ?? null,
                        $input['reponse'] ?? null,
                        $input['temps_reponse'] ?? null,
                        $input['_token'] ?? ''
                    );
                    break;
                    
                case 'terminer':
                    $result = $examenController->terminerExamen(
                        $input['examen_id'] ?? null,
                        $input['_token'] ?? '',
                        $input['raison'] ?? 'termine'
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