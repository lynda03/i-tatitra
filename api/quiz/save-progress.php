<?php
session_start();
require_once '../../config/database.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$attempt_id = $_POST['attempt_id'] ?? null;
$quiz_id = $_POST['quiz_id'] ?? null;
$answers = $_POST['answers'] ?? [];

if (!$attempt_id || !$quiz_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

// Vérifier que la tentative existe et appartient à l'utilisateur
$stmt = $pdo->prepare("
    SELECT * FROM quiz_attempts 
    WHERE id = ? AND user_id = ? AND status = 'in_progress'
");
$stmt->execute([$attempt_id, $_SESSION['user_id']]);
$attempt = $stmt->fetch();

if (!$attempt) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Tentative non trouvée ou terminée']);
    exit();
}

try {
    // Commencer une transaction
    $pdo->beginTransaction();
    
    // Supprimer les anciennes réponses sauvegardées
    $stmt = $pdo->prepare("DELETE FROM quiz_user_answers WHERE attempt_id = ?");
    $stmt->execute([$attempt_id]);
    
    // Sauvegarder les nouvelles réponses
    if (!empty($answers)) {
        $stmt = $pdo->prepare("
            INSERT INTO quiz_user_answers (attempt_id, question_id, user_answer, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        
        foreach ($answers as $question_id => $answer) {
            // Gérer les réponses multiples (checkboxes)
            if (is_array($answer)) {
                $answer = json_encode(array_values($answer));
            }
            
            if ($answer !== '' && $answer !== null) {
                $stmt->execute([$attempt_id, $question_id, $answer]);
            }
        }
    }
    
    // Mettre à jour l'heure de dernière modification
    $stmt = $pdo->prepare("
        UPDATE quiz_attempts 
        SET updated_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$attempt_id]);
    
    // Valider la transaction
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Progression sauvegardée',
        'saved_count' => count($answers)
    ]);
    
} catch (PDOException $e) {
    // Annuler la transaction en cas d'erreur
    $pdo->rollBack();
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la sauvegarde'
    ]);
}
?>
