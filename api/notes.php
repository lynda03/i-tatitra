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
        // Récupérer les notes d'une leçon ou toutes les notes
        try {
            if (isset($_GET['lecon_id'])) {
                // Notes d'une leçon spécifique
                $leconId = $_GET['lecon_id'];
                $stmt = $db->prepare("
                    SELECT n.*, l.titre as lecon_titre
                    FROM notes_cours n
                    JOIN lecons l ON n.lecon_id = l.id
                    WHERE n.user_id = ? AND n.lecon_id = ?
                ");
                $stmt->execute([$userId, $leconId]);
                $note = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'note' => $note ?: null
                ]);
            } else {
                // Toutes les notes de l'utilisateur
                $stmt = $db->prepare("
                    SELECT n.*, l.titre as lecon_titre, c.titre as chapitre_titre,
                           f.nom as formation_nom
                    FROM notes_cours n
                    JOIN lecons l ON n.lecon_id = l.id
                    JOIN chapitres c ON l.chapitre_id = c.id
                    JOIN formations f ON c.formation_id = f.id
                    WHERE n.user_id = ?
                    ORDER BY n.updated_at DESC
                ");
                $stmt->execute([$userId]);
                $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'notes' => $notes
                ]);
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
        }
        break;
        
    case 'POST':
        // Créer ou mettre à jour une note
        if (!isset($data['lecon_id']) || !isset($data['contenu'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de leçon et contenu requis']);
            exit;
        }
        
        $leconId = $data['lecon_id'];
        $contenu = $data['contenu'];
        
        try {
            // Vérifier si une note existe déjà
            $stmt = $db->prepare("SELECT id FROM notes_cours WHERE user_id = ? AND lecon_id = ?");
            $stmt->execute([$userId, $leconId]);
            $exists = $stmt->fetch();
            
            if ($exists) {
                // Mettre à jour la note existante
                $stmt = $db->prepare("
                    UPDATE notes_cours 
                    SET contenu = ?, updated_at = NOW()
                    WHERE user_id = ? AND lecon_id = ?
                ");
                $stmt->execute([$contenu, $userId, $leconId]);
                $message = "Note mise à jour";
            } else {
                // Créer une nouvelle note
                $stmt = $db->prepare("
                    INSERT INTO notes_cours (user_id, lecon_id, contenu, created_at, updated_at)
                    VALUES (?, ?, ?, NOW(), NOW())
                ");
                $stmt->execute([$userId, $leconId, $contenu]);
                $message = "Note créée";
            }
            
            echo json_encode([
                'success' => true,
                'message' => $message
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        // Mettre à jour une note existante
        if (!isset($data['lecon_id']) || !isset($data['contenu'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de leçon et contenu requis']);
            exit;
        }
        
        $leconId = $data['lecon_id'];
        $contenu = $data['contenu'];
        
        try {
            $stmt = $db->prepare("
                UPDATE notes_cours 
                SET contenu = ?, updated_at = NOW()
                WHERE user_id = ? AND lecon_id = ?
            ");
            $result = $stmt->execute([$contenu, $userId, $leconId]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Note mise à jour'
                ]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Note non trouvée']);
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
        }
        break;
        
    case 'DELETE':
        // Supprimer une note
        if (!isset($_GET['lecon_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de leçon requis']);
            exit;
        }
        
        $leconId = $_GET['lecon_id'];
        
        try {
            $stmt = $db->prepare("DELETE FROM notes_cours WHERE user_id = ? AND lecon_id = ?");
            $stmt->execute([$userId, $leconId]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Note supprimée'
                ]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Note non trouvée']);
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
