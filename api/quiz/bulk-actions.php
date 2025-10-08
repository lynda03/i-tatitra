<?php
session_start();
header('Content-Type: application/json');

// Vérifier l'authentification et le rôle
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

require_once '../../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';

if (empty($action)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Action non spécifiée']);
    exit;
}

if (empty($data['question_ids']) || !is_array($data['question_ids'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Aucune question sélectionnée']);
    exit;
}

$instructor_id = $_SESSION['user_id'];
$question_ids = array_map('intval', $data['question_ids']);

try {
    $pdo->beginTransaction();
    
    switch ($action) {
        case 'add-to-exam':
            // Ajouter les questions à un examen
            if (empty($data['exam_id'])) {
                throw new Exception('ID de l\'examen requis');
            }
            
            $exam_id = intval($data['exam_id']);
            
            // Vérifier que l'examen appartient à l'instructeur
            $checkStmt = $pdo->prepare("
                SELECT id FROM exams 
                WHERE id = :exam_id AND instructor_id = :instructor_id
            ");
            $checkStmt->execute([
                ':exam_id' => $exam_id,
                ':instructor_id' => $instructor_id
            ]);
            
            if (!$checkStmt->fetch()) {
                throw new Exception('Examen non trouvé ou accès refusé');
            }
            
            // Obtenir l'ordre maximum actuel
            $orderStmt = $pdo->prepare("
                SELECT COALESCE(MAX(display_order), 0) as max_order 
                FROM quiz_questions 
                WHERE exam_id = :exam_id
            ");
            $orderStmt->execute([':exam_id' => $exam_id]);
            $max_order = $orderStmt->fetch()['max_order'];
            
            // Ajouter chaque question
            $insertStmt = $pdo->prepare("
                INSERT INTO quiz_questions (
                    exam_id, question, type, options, correct_answer, 
                    points, explanation, display_order, created_by
                ) 
                SELECT 
                    :exam_id, question, type, options, correct_answer, 
                    points, explanation, :display_order, :created_by
                FROM quiz_questions 
                WHERE id = :question_id AND created_by = :instructor_id
            ");
            
            $added = 0;
            foreach ($question_ids as $index => $question_id) {
                $result = $insertStmt->execute([
                    ':exam_id' => $exam_id,
                    ':display_order' => $max_order + $index + 1,
                    ':created_by' => $instructor_id,
                    ':question_id' => $question_id,
                    ':instructor_id' => $instructor_id
                ]);
                
                if ($result && $insertStmt->rowCount() > 0) {
                    $added++;
                }
            }
            
            $pdo->commit();
            echo json_encode([
                'success' => true,
                'message' => "$added question(s) ajoutée(s) à l'examen",
                'added_count' => $added
            ]);
            break;
            
        case 'duplicate':
            // Dupliquer les questions
            $duplicateStmt = $pdo->prepare("
                INSERT INTO quiz_questions (
                    exam_id, question, type, options, correct_answer, 
                    points, explanation, display_order, created_by, category, 
                    difficulty, tags, media_url
                ) 
                SELECT 
                    exam_id, CONCAT(question, ' (Copie)'), type, options, correct_answer, 
                    points, explanation, display_order, :created_by, category, 
                    difficulty, tags, media_url
                FROM quiz_questions 
                WHERE id = :question_id AND created_by = :instructor_id
            ");
            
            $duplicated = 0;
            foreach ($question_ids as $question_id) {
                $result = $duplicateStmt->execute([
                    ':created_by' => $instructor_id,
                    ':question_id' => $question_id,
                    ':instructor_id' => $instructor_id
                ]);
                
                if ($result && $duplicateStmt->rowCount() > 0) {
                    $duplicated++;
                }
            }
            
            $pdo->commit();
            echo json_encode([
                'success' => true,
                'message' => "$duplicated question(s) dupliquée(s)",
                'duplicated_count' => $duplicated
            ]);
            break;
            
        case 'delete':
            // Supprimer les questions
            $placeholders = str_repeat('?,', count($question_ids) - 1) . '?';
            
            // Vérifier que toutes les questions appartiennent à l'instructeur
            $checkStmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM quiz_questions 
                WHERE id IN ($placeholders) AND created_by = ?
            ");
            $params = array_merge($question_ids, [$instructor_id]);
            $checkStmt->execute($params);
            $owned_count = $checkStmt->fetch()['count'];
            
            if ($owned_count !== count($question_ids)) {
                throw new Exception('Certaines questions ne vous appartiennent pas');
            }
            
            // Supprimer les réponses des utilisateurs associées
            $deleteAnswersStmt = $pdo->prepare("
                DELETE FROM quiz_user_answers 
                WHERE question_id IN ($placeholders)
            ");
            $deleteAnswersStmt->execute($question_ids);
            
            // Supprimer les questions
            $deleteStmt = $pdo->prepare("
                DELETE FROM quiz_questions 
                WHERE id IN ($placeholders) AND created_by = ?
            ");
            $deleteStmt->execute($params);
            $deleted_count = $deleteStmt->rowCount();
            
            $pdo->commit();
            echo json_encode([
                'success' => true,
                'message' => "$deleted_count question(s) supprimée(s)",
                'deleted_count' => $deleted_count
            ]);
            break;
            
        case 'change-category':
            // Changer la catégorie de plusieurs questions
            if (empty($data['category'])) {
                throw new Exception('Catégorie requise');
            }
            
            $category = $data['category'];
            $placeholders = str_repeat('?,', count($question_ids) - 1) . '?';
            
            $updateStmt = $pdo->prepare("
                UPDATE quiz_questions 
                SET category = ?
                WHERE id IN ($placeholders) AND created_by = ?
            ");
            
            $params = array_merge([$category], $question_ids, [$instructor_id]);
            $updateStmt->execute($params);
            $updated_count = $updateStmt->rowCount();
            
            $pdo->commit();
            echo json_encode([
                'success' => true,
                'message' => "$updated_count question(s) mise(s) à jour",
                'updated_count' => $updated_count
            ]);
            break;
            
        case 'change-difficulty':
            // Changer la difficulté de plusieurs questions
            if (empty($data['difficulty'])) {
                throw new Exception('Difficulté requise');
            }
            
            $difficulty = $data['difficulty'];
            if (!in_array($difficulty, ['easy', 'medium', 'hard'])) {
                throw new Exception('Difficulté invalide');
            }
            
            $placeholders = str_repeat('?,', count($question_ids) - 1) . '?';
            
            $updateStmt = $pdo->prepare("
                UPDATE quiz_questions 
                SET difficulty = ?
                WHERE id IN ($placeholders) AND created_by = ?
            ");
            
            $params = array_merge([$difficulty], $question_ids, [$instructor_id]);
            $updateStmt->execute($params);
            $updated_count = $updateStmt->rowCount();
            
            $pdo->commit();
            echo json_encode([
                'success' => true,
                'message' => "$updated_count question(s) mise(s) à jour",
                'updated_count' => $updated_count
            ]);
            break;
            
        case 'change-points':
            // Changer les points de plusieurs questions
            if (!isset($data['points']) || $data['points'] < 1) {
                throw new Exception('Points requis (minimum 1)');
            }
            
            $points = intval($data['points']);
            $placeholders = str_repeat('?,', count($question_ids) - 1) . '?';
            
            $updateStmt = $pdo->prepare("
                UPDATE quiz_questions 
                SET points = ?
                WHERE id IN ($placeholders) AND created_by = ?
            ");
            
            $params = array_merge([$points], $question_ids, [$instructor_id]);
            $updateStmt->execute($params);
            $updated_count = $updateStmt->rowCount();
            
            $pdo->commit();
            echo json_encode([
                'success' => true,
                'message' => "$updated_count question(s) mise(s) à jour",
                'updated_count' => $updated_count
            ]);
            break;
            
        default:
            throw new Exception('Action non reconnue');
    }
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
