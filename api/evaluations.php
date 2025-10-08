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
        // Récupérer les évaluations
        try {
            if (isset($_GET['lecon_id'])) {
                // Évaluations d'une leçon spécifique
                $leconId = $_GET['lecon_id'];
                
                // Évaluation de l'utilisateur actuel
                $stmt = $db->prepare("
                    SELECT * FROM evaluations_cours 
                    WHERE user_id = ? AND lecon_id = ?
                ");
                $stmt->execute([$userId, $leconId]);
                $userEvaluation = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Toutes les évaluations de la leçon
                $stmt = $db->prepare("
                    SELECT e.*, u.nom, u.prenom
                    FROM evaluations_cours e
                    JOIN users u ON e.user_id = u.id
                    WHERE e.lecon_id = ?
                    ORDER BY e.created_at DESC
                ");
                $stmt->execute([$leconId]);
                $evaluations = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Statistiques
                $stmt = $db->prepare("
                    SELECT 
                        AVG(note) as note_moyenne,
                        COUNT(*) as nombre_evaluations,
                        SUM(CASE WHEN note = 5 THEN 1 ELSE 0 END) as cinq_etoiles,
                        SUM(CASE WHEN note = 4 THEN 1 ELSE 0 END) as quatre_etoiles,
                        SUM(CASE WHEN note = 3 THEN 1 ELSE 0 END) as trois_etoiles,
                        SUM(CASE WHEN note = 2 THEN 1 ELSE 0 END) as deux_etoiles,
                        SUM(CASE WHEN note = 1 THEN 1 ELSE 0 END) as une_etoile
                    FROM evaluations_cours
                    WHERE lecon_id = ?
                ");
                $stmt->execute([$leconId]);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'user_evaluation' => $userEvaluation,
                    'evaluations' => $evaluations,
                    'stats' => $stats
                ]);
            } else {
                // Toutes les évaluations de l'utilisateur
                $stmt = $db->prepare("
                    SELECT e.*, l.titre as lecon_titre, c.titre as chapitre_titre,
                           f.nom as formation_nom
                    FROM evaluations_cours e
                    JOIN lecons l ON e.lecon_id = l.id
                    JOIN chapitres c ON l.chapitre_id = c.id
                    JOIN formations f ON c.formation_id = f.id
                    WHERE e.user_id = ?
                    ORDER BY e.created_at DESC
                ");
                $stmt->execute([$userId]);
                $evaluations = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'evaluations' => $evaluations
                ]);
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
        }
        break;
        
    case 'POST':
        // Créer une nouvelle évaluation
        if (!isset($data['lecon_id']) || !isset($data['note'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de leçon et note requis']);
            exit;
        }
        
        $leconId = $data['lecon_id'];
        $note = intval($data['note']);
        $commentaire = $data['commentaire'] ?? '';
        
        // Valider la note
        if ($note < 1 || $note > 5) {
            http_response_code(400);
            echo json_encode(['error' => 'La note doit être entre 1 et 5']);
            exit;
        }
        
        try {
            // Vérifier si l'utilisateur a déjà évalué cette leçon
            $stmt = $db->prepare("SELECT id FROM evaluations_cours WHERE user_id = ? AND lecon_id = ?");
            $stmt->execute([$userId, $leconId]);
            $exists = $stmt->fetch();
            
            if ($exists) {
                // Mettre à jour l'évaluation existante
                $stmt = $db->prepare("
                    UPDATE evaluations_cours 
                    SET note = ?, commentaire = ?, updated_at = NOW()
                    WHERE user_id = ? AND lecon_id = ?
                ");
                $stmt->execute([$note, $commentaire, $userId, $leconId]);
                $message = "Évaluation mise à jour";
            } else {
                // Créer une nouvelle évaluation
                $stmt = $db->prepare("
                    INSERT INTO evaluations_cours (user_id, lecon_id, note, commentaire, created_at, updated_at)
                    VALUES (?, ?, ?, ?, NOW(), NOW())
                ");
                $stmt->execute([$userId, $leconId, $note, $commentaire]);
                $message = "Évaluation créée";
                
                // Attribuer des points de gamification pour la première évaluation
                $stmt = $db->prepare("
                    INSERT INTO user_points (user_id, points, reason, created_at)
                    VALUES (?, ?, ?, NOW())
                ");
                $stmt->execute([$userId, 5, "Évaluation d'une leçon"]);
                
                // Mettre à jour les points totaux
                $stmt = $db->prepare("
                    UPDATE user_gamification 
                    SET points = points + 5
                    WHERE user_id = ?
                ");
                $stmt->execute([$userId]);
            }
            
            // Récupérer la note moyenne mise à jour
            $stmt = $db->prepare("SELECT AVG(note) as note_moyenne FROM evaluations_cours WHERE lecon_id = ?");
            $stmt->execute([$leconId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'message' => $message,
                'note_moyenne' => round($result['note_moyenne'], 1)
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        // Modifier une évaluation existante
        if (!isset($data['lecon_id']) || !isset($data['note'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de leçon et note requis']);
            exit;
        }
        
        $leconId = $data['lecon_id'];
        $note = intval($data['note']);
        $commentaire = $data['commentaire'] ?? '';
        
        // Valider la note
        if ($note < 1 || $note > 5) {
            http_response_code(400);
            echo json_encode(['error' => 'La note doit être entre 1 et 5']);
            exit;
        }
        
        try {
            $stmt = $db->prepare("
                UPDATE evaluations_cours 
                SET note = ?, commentaire = ?, updated_at = NOW()
                WHERE user_id = ? AND lecon_id = ?
            ");
            $result = $stmt->execute([$note, $commentaire, $userId, $leconId]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Évaluation mise à jour'
                ]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Évaluation non trouvée']);
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
        }
        break;
        
    case 'DELETE':
        // Supprimer une évaluation
        if (!isset($_GET['lecon_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de leçon requis']);
            exit;
        }
        
        $leconId = $_GET['lecon_id'];
        
        try {
            $stmt = $db->prepare("DELETE FROM evaluations_cours WHERE user_id = ? AND lecon_id = ?");
            $stmt->execute([$userId, $leconId]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Évaluation supprimée'
                ]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Évaluation non trouvée']);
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
