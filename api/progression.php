<?php
session_start();
header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

require_once '../config/database.php';

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$db = Database::getInstance()->getConnection();

// Récupérer les données JSON
$data = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'GET':
        // Récupérer la progression
        try {
            if (isset($_GET['lecon_id'])) {
                // Progression d'une leçon spécifique
                $leconId = $_GET['lecon_id'];
                $stmt = $db->prepare("
                    SELECT * FROM progression_cours 
                    WHERE user_id = ? AND lecon_id = ?
                ");
                $stmt->execute([$userId, $leconId]);
                $progression = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'progression' => $progression ?: null
                ]);
            } elseif (isset($_GET['formation_id'])) {
                // Progression d'une formation complète
                $formationId = $_GET['formation_id'];
                $stmt = $db->prepare("
                    SELECT 
                        COUNT(DISTINCT l.id) as total_lecons,
                        COUNT(DISTINCT CASE WHEN p.progression = 100 THEN l.id END) as lecons_completees,
                        AVG(COALESCE(p.progression, 0)) as progression_moyenne,
                        SUM(p.temps_passe) as temps_total
                    FROM lecons l
                    JOIN chapitres c ON l.chapitre_id = c.id
                    LEFT JOIN progression_cours p ON l.id = p.lecon_id AND p.user_id = ?
                    WHERE c.formation_id = ?
                ");
                $stmt->execute([$userId, $formationId]);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Détail par chapitre
                $stmt = $db->prepare("
                    SELECT 
                        c.id, c.titre,
                        COUNT(l.id) as total_lecons,
                        COUNT(CASE WHEN p.progression = 100 THEN 1 END) as lecons_completees,
                        AVG(COALESCE(p.progression, 0)) as progression_moyenne
                    FROM chapitres c
                    LEFT JOIN lecons l ON c.id = l.chapitre_id
                    LEFT JOIN progression_cours p ON l.id = p.lecon_id AND p.user_id = ?
                    WHERE c.formation_id = ?
                    GROUP BY c.id
                    ORDER BY c.ordre
                ");
                $stmt->execute([$userId, $formationId]);
                $chapitres = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'stats' => $stats,
                    'chapitres' => $chapitres
                ]);
            } else {
                // Toute la progression de l'utilisateur
                $stmt = $db->prepare("
                    SELECT p.*, l.titre as lecon_titre, c.titre as chapitre_titre,
                           f.nom as formation_nom
                    FROM progression_cours p
                    JOIN lecons l ON p.lecon_id = l.id
                    JOIN chapitres c ON l.chapitre_id = c.id
                    JOIN formations f ON c.formation_id = f.id
                    WHERE p.user_id = ?
                    ORDER BY p.updated_at DESC
                ");
                $stmt->execute([$userId]);
                $progressions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'progressions' => $progressions
                ]);
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
        }
        break;
        
    case 'POST':
        // Créer ou mettre à jour la progression
        if (!isset($data['lecon_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de leçon requis']);
            exit;
        }
        
        $leconId = $data['lecon_id'];
        $action = $data['action'] ?? 'update';
        
        try {
            // Vérifier si une progression existe
            $stmt = $db->prepare("SELECT * FROM progression_cours WHERE user_id = ? AND lecon_id = ?");
            $stmt->execute([$userId, $leconId]);
            $exists = $stmt->fetch(PDO::FETCH_ASSOC);
            
            switch ($action) {
                case 'complete':
                    // Marquer comme terminé
                    if ($exists) {
                        $stmt = $db->prepare("
                            UPDATE progression_cours 
                            SET progression = 100, 
                                completed_at = NOW(),
                                updated_at = NOW()
                            WHERE user_id = ? AND lecon_id = ?
                        ");
                        $stmt->execute([$userId, $leconId]);
                    } else {
                        $stmt = $db->prepare("
                            INSERT INTO progression_cours (user_id, lecon_id, progression, temps_passe, completed_at, created_at, updated_at)
                            VALUES (?, ?, 100, 0, NOW(), NOW(), NOW())
                        ");
                        $stmt->execute([$userId, $leconId]);
                    }
                    
                    // Attribuer des points de gamification
                    $stmt = $db->prepare("
                        INSERT INTO user_points (user_id, points, reason, created_at)
                        VALUES (?, ?, ?, NOW())
                    ");
                    $stmt->execute([$userId, 10, "Leçon complétée"]);
                    
                    // Mettre à jour les points totaux et le nombre de leçons complétées
                    $stmt = $db->prepare("
                        UPDATE user_gamification 
                        SET points = points + 10,
                            lessons_completed = lessons_completed + 1
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$userId]);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Leçon marquée comme terminée',
                        'progression' => 100,
                        'points_earned' => 10
                    ]);
                    break;
                    
                case 'reset':
                    // Réinitialiser la progression
                    if ($exists) {
                        $stmt = $db->prepare("
                            UPDATE progression_cours 
                            SET progression = 0, 
                                temps_passe = 0,
                                video_position = 0,
                                completed_at = NULL,
                                updated_at = NOW()
                            WHERE user_id = ? AND lecon_id = ?
                        ");
                        $stmt->execute([$userId, $leconId]);
                        
                        echo json_encode([
                            'success' => true,
                            'message' => 'Progression réinitialisée',
                            'progression' => 0
                        ]);
                    } else {
                        echo json_encode([
                            'success' => false,
                            'message' => 'Aucune progression à réinitialiser'
                        ]);
                    }
                    break;
                    
                case 'update':
                default:
                    // Mise à jour normale de la progression
                    $progression = $data['progression'] ?? 0;
                    $tempsPasse = $data['temps_passe'] ?? 0;
                    $videoPosition = $data['video_position'] ?? 0;
                    
                    if ($exists) {
                        // Additionner le temps passé
                        $tempsPasse += $exists['temps_passe'];
                        
                        // Ne mettre à jour la progression que si elle augmente
                        $progression = max($exists['progression'], $progression);
                        
                        $stmt = $db->prepare("
                            UPDATE progression_cours 
                            SET progression = ?, 
                                temps_passe = ?,
                                video_position = ?,
                                updated_at = NOW()
                            WHERE user_id = ? AND lecon_id = ?
                        ");
                        $stmt->execute([$progression, $tempsPasse, $videoPosition, $userId, $leconId]);
                        
                        // Si la leçon vient d'être complétée
                        if ($progression == 100 && $exists['progression'] < 100) {
                            $stmt = $db->prepare("
                                UPDATE progression_cours 
                                SET completed_at = NOW()
                                WHERE user_id = ? AND lecon_id = ?
                            ");
                            $stmt->execute([$userId, $leconId]);
                            
                            // Attribuer des points
                            $stmt = $db->prepare("
                                INSERT INTO user_points (user_id, points, reason, created_at)
                                VALUES (?, ?, ?, NOW())
                            ");
                            $stmt->execute([$userId, 10, "Leçon complétée"]);
                            
                            $stmt = $db->prepare("
                                UPDATE user_gamification 
                                SET points = points + 10,
                                    lessons_completed = lessons_completed + 1
                                WHERE user_id = ?
                            ");
                            $stmt->execute([$userId]);
                            
                            $points_earned = 10;
                        } else {
                            $points_earned = 0;
                        }
                    } else {
                        // Créer une nouvelle progression
                        $stmt = $db->prepare("
                            INSERT INTO progression_cours (user_id, lecon_id, progression, temps_passe, video_position, created_at, updated_at)
                            VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                        ");
                        $stmt->execute([$userId, $leconId, $progression, $tempsPasse, $videoPosition]);
                        $points_earned = 0;
                    }
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Progression mise à jour',
                        'progression' => $progression,
                        'points_earned' => $points_earned ?? 0
                    ]);
                    break;
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
        }
        break;
        
    case 'DELETE':
        // Supprimer une progression (réinitialiser)
        if (!isset($_GET['lecon_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de leçon requis']);
            exit;
        }
        
        $leconId = $_GET['lecon_id'];
        
        try {
            $stmt = $db->prepare("DELETE FROM progression_cours WHERE user_id = ? AND lecon_id = ?");
            $stmt->execute([$userId, $leconId]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Progression supprimée'
                ]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Progression non trouvée']);
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Méthode non autorisée']);
}
?>
