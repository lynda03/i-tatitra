<?php
session_start();
header('Content-Type: application/json');

require_once '../../config/database.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Vérification du rôle
if ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Récupérer les données
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? '';
    $examIds = $data['exam_ids'] ?? [];
    
    if (!$action || empty($examIds)) {
        echo json_encode(['success' => false, 'message' => 'Action ou IDs d\'examens manquants']);
        exit;
    }
    
    // Filtrer les examens accessibles
    $placeholders = str_repeat('?,', count($examIds) - 1) . '?';
    
    $checkQuery = "
        SELECT e.id
        FROM quiz_exams e
        JOIN cours c ON e.course_id = c.id
        WHERE e.id IN ($placeholders)
    ";
    
    if ($_SESSION['role'] === 'instructor') {
        $checkQuery .= " AND c.instructor_id = ?";
    }
    
    $checkStmt = $pdo->prepare($checkQuery);
    $params = $examIds;
    if ($_SESSION['role'] === 'instructor') {
        $params[] = $_SESSION['user_id'];
    }
    $checkStmt->execute($params);
    
    $accessibleIds = $checkStmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($accessibleIds)) {
        echo json_encode(['success' => false, 'message' => 'Aucun examen accessible']);
        exit;
    }
    
    $placeholders = str_repeat('?,', count($accessibleIds) - 1) . '?';
    
    switch ($action) {
        case 'activate':
            $query = "UPDATE quiz_exams SET status = 'active', updated_at = NOW() WHERE id IN ($placeholders)";
            $message = 'Examens activés avec succès';
            break;
            
        case 'deactivate':
            $query = "UPDATE quiz_exams SET status = 'draft', updated_at = NOW() WHERE id IN ($placeholders)";
            $message = 'Examens désactivés avec succès';
            break;
            
        case 'delete':
            // Vérifier qu'aucun examen n'a de tentatives
            $checkAttempts = $pdo->prepare("
                SELECT exam_id, COUNT(*) as attempts
                FROM quiz_attempts
                WHERE exam_id IN ($placeholders)
                GROUP BY exam_id
                HAVING attempts > 0
            ");
            $checkAttempts->execute($accessibleIds);
            $examsWithAttempts = $checkAttempts->fetchAll(PDO::FETCH_COLUMN);
            
            if (!empty($examsWithAttempts)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Certains examens ont déjà été passés et ne peuvent pas être supprimés',
                    'exams_with_attempts' => $examsWithAttempts
                ]);
                exit;
            }
            
            $pdo->beginTransaction();
            
            // Supprimer les questions associées
            $deleteQuestions = $pdo->prepare("DELETE FROM quiz_exam_questions WHERE exam_id IN ($placeholders)");
            $deleteQuestions->execute($accessibleIds);
            
            // Supprimer les examens
            $query = "DELETE FROM quiz_exams WHERE id IN ($placeholders)";
            $message = 'Examens supprimés avec succès';
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
            exit;
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($accessibleIds);
    
    if ($action === 'delete' && $pdo->inTransaction()) {
        $pdo->commit();
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'affected_count' => count($accessibleIds),
        'affected_ids' => $accessibleIds
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erreur dans bulk-exam-action.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'exécution de l\'action en masse'
    ]);
}
?>
