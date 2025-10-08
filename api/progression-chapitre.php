<?php
/**
 * API REST pour gérer la progression des chapitres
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
            // Récupérer la progression d'un chapitre ou tous les chapitres
            $chapitreId = $_GET['chapitre_id'] ?? null;
            
            if ($chapitreId) {
                // Progression d'un chapitre spécifique
                $stmt = $db->prepare("
                    SELECT 
                        c.id,
                        c.titre,
                        COUNT(DISTINCT l.id) AS total_lecons,
                        COUNT(DISTINCT CASE WHEN p.statut = 'complete' THEN p.lecon_id END) AS lecons_completees,
                        ROUND(
                            COUNT(DISTINCT CASE WHEN p.statut = 'complete' THEN p.lecon_id END) * 100.0 / 
                            NULLIF(COUNT(DISTINCT l.id), 0)
                        , 2) AS pourcentage
                    FROM chapitres c
                    LEFT JOIN lecons l ON c.id = l.chapitre_id
                    LEFT JOIN progressions p ON l.id = p.lecon_id AND p.utilisateur_id = ?
                    WHERE c.id = ?
                    GROUP BY c.id
                ");
                $stmt->execute([$userId, $chapitreId]);
                $progression = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'progression' => $progression
                ]);
            } else {
                // Progression de tous les chapitres
                $stmt = $db->prepare("
                    SELECT 
                        c.id,
                        c.titre,
                        c.formation_id,
                        COUNT(DISTINCT l.id) AS total_lecons,
                        COUNT(DISTINCT CASE WHEN p.statut = 'complete' THEN p.lecon_id END) AS lecons_completees,
                        ROUND(
                            COUNT(DISTINCT CASE WHEN p.statut = 'complete' THEN p.lecon_id END) * 100.0 / 
                            NULLIF(COUNT(DISTINCT l.id), 0)
                        , 2) AS pourcentage
                    FROM chapitres c
                    LEFT JOIN lecons l ON c.id = l.chapitre_id
                    LEFT JOIN progressions p ON l.id = p.lecon_id AND p.utilisateur_id = ?
                    GROUP BY c.id
                    ORDER BY c.formation_id, c.ordre
                ");
                $stmt->execute([$userId]);
                $progressions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'progressions' => $progressions
                ]);
            }
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['chapitre_id']) || !isset($data['action'])) {
                http_response_code(400);
                echo json_encode(['error' => 'chapitre_id et action requis']);
                exit;
            }
            
            $chapitreId = $data['chapitre_id'];
            $action = $data['action'];
            
            if ($action === 'complete') {
                // Marquer toutes les leçons du chapitre comme complétées
                $stmt = $db->prepare("
                    INSERT INTO progressions (utilisateur_id, lecon_id, statut, progression, date_derniere_activite)
                    SELECT 
                        ?, 
                        l.id, 
                        'complete', 
                        100,
                        NOW()
                    FROM lecons l
                    WHERE l.chapitre_id = ?
                    ON DUPLICATE KEY UPDATE 
                        statut = 'complete',
                        progression = 100,
                        date_derniere_activite = NOW()
                ");
                $stmt->execute([$userId, $chapitreId]);
                
                // Attribuer des points de gamification
                $stmt = $db->prepare("
                    UPDATE utilisateurs 
                    SET points_gamification = points_gamification + 20
                    WHERE id = ?
                ");
                $stmt->execute([$userId]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Chapitre marqué comme terminé',
                    'points_earned' => 20
                ]);
                
            } elseif ($action === 'reset') {
                // Réinitialiser la progression de toutes les leçons du chapitre
                $stmt = $db->prepare("
                    DELETE p FROM progressions p
                    JOIN lecons l ON p.lecon_id = l.id
                    WHERE p.utilisateur_id = ? AND l.chapitre_id = ?
                ");
                $stmt->execute([$userId, $chapitreId]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Progression du chapitre réinitialisée'
                ]);
                
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Action non valide']);
            }
            break;
            
        case 'DELETE':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['chapitre_id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'chapitre_id requis']);
                exit;
            }
            
            $chapitreId = $data['chapitre_id'];
            
            // Supprimer toute la progression du chapitre
            $stmt = $db->prepare("
                DELETE p FROM progressions p
                JOIN lecons l ON p.lecon_id = l.id
                WHERE p.utilisateur_id = ? AND l.chapitre_id = ?
            ");
            $stmt->execute([$userId, $chapitreId]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Progression supprimée'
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
