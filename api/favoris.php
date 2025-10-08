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
        // Récupérer tous les favoris de l'utilisateur
        try {
            $stmt = $db->prepare("
                SELECT f.*, l.titre as lecon_titre, l.description, 
                       c.titre as chapitre_titre, fo.nom as formation_nom
                FROM favoris f
                JOIN lecons l ON f.lecon_id = l.id
                JOIN chapitres c ON l.chapitre_id = c.id
                JOIN formations fo ON c.formation_id = fo.id
                WHERE f.user_id = ?
                ORDER BY f.created_at DESC
            ");
            $stmt->execute([$userId]);
            $favoris = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'favoris' => $favoris
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
        }
        break;
        
    case 'POST':
        // Ajouter ou retirer un favori
        if (!isset($data['lecon_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de leçon requis']);
            exit;
        }
        
        $leconId = $data['lecon_id'];
        
        try {
            // Vérifier si le favori existe déjà
            $stmt = $db->prepare("SELECT id FROM favoris WHERE user_id = ? AND lecon_id = ?");
            $stmt->execute([$userId, $leconId]);
            $exists = $stmt->fetch();
            
            if ($exists) {
                // Supprimer le favori
                $stmt = $db->prepare("DELETE FROM favoris WHERE user_id = ? AND lecon_id = ?");
                $stmt->execute([$userId, $leconId]);
                $isFavorite = false;
                $message = "Retiré des favoris";
            } else {
                // Ajouter le favori
                $stmt = $db->prepare("INSERT INTO favoris (user_id, lecon_id) VALUES (?, ?)");
                $stmt->execute([$userId, $leconId]);
                $isFavorite = true;
                $message = "Ajouté aux favoris";
            }
            
            echo json_encode([
                'success' => true,
                'is_favorite' => $isFavorite,
                'message' => $message
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
        }
        break;
        
    case 'DELETE':
        // Supprimer un favori spécifique
        if (!isset($_GET['lecon_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de leçon requis']);
            exit;
        }
        
        $leconId = $_GET['lecon_id'];
        
        try {
            $stmt = $db->prepare("DELETE FROM favoris WHERE user_id = ? AND lecon_id = ?");
            $stmt->execute([$userId, $leconId]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Favori supprimé'
            ]);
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
