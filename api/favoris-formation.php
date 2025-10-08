<?php
/**
 * API REST pour gérer les favoris des formations
 */
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    $db = getDBConnection();
    
    switch ($method) {
        case 'GET':
            // Récupérer tous les favoris de formations de l'utilisateur
            $stmt = $db->prepare("
                SELECT 
                    ff.*,
                    f.nom AS formation_nom,
                    f.code,
                    f.description,
                    f.duree_estimee,
                    f.niveau,
                    f.image_url,
                    COUNT(DISTINCT c.id) AS nombre_chapitres,
                    COUNT(DISTINCT l.id) AS nombre_lecons
                FROM favoris_formations ff
                JOIN formations f ON ff.formation_id = f.id
                LEFT JOIN chapitres c ON f.id = c.formation_id
                LEFT JOIN lecons l ON c.id = l.chapitre_id
                WHERE ff.utilisateur_id = ?
                GROUP BY ff.id, f.id
                ORDER BY ff.created_at DESC
            ");
            $stmt->execute([$userId]);
            $favoris = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'favoris' => $favoris
            ]);
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['formation_id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'formation_id requis']);
                exit;
            }
            
            $formationId = $data['formation_id'];
            
            // Vérifier si le favori existe déjà
            $stmt = $db->prepare("
                SELECT id FROM favoris_formations 
                WHERE utilisateur_id = ? AND formation_id = ?
            ");
            $stmt->execute([$userId, $formationId]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                // Si existe, supprimer (toggle)
                $stmt = $db->prepare("
                    DELETE FROM favoris_formations 
                    WHERE utilisateur_id = ? AND formation_id = ?
                ");
                $stmt->execute([$userId, $formationId]);
                
                echo json_encode([
                    'success' => true,
                    'is_favorite' => false,
                    'message' => 'Formation retirée des favoris'
                ]);
            } else {
                // Sinon, ajouter
                $stmt = $db->prepare("
                    INSERT INTO favoris_formations (utilisateur_id, formation_id, created_at) 
                    VALUES (?, ?, NOW())
                ");
                $stmt->execute([$userId, $formationId]);
                
                echo json_encode([
                    'success' => true,
                    'is_favorite' => true,
                    'message' => 'Formation ajoutée aux favoris'
                ]);
            }
            break;
            
        case 'DELETE':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['formation_id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'formation_id requis']);
                exit;
            }
            
            $formationId = $data['formation_id'];
            
            // Supprimer le favori
            $stmt = $db->prepare("
                DELETE FROM favoris_formations 
                WHERE utilisateur_id = ? AND formation_id = ?
            ");
            $stmt->execute([$userId, $formationId]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Formation retirée des favoris'
            ]);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Méthode non autorisée']);
            break;
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Erreur serveur',
        'message' => $e->getMessage()
    ]);
}
