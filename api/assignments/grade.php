<?php
header('Content-Type: application/json');
session_start();
require_once '../../config/database.php';

// Vérifier que l'utilisateur est connecté et est un instructeur ou admin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['INSTRUCTEUR', 'ADMIN'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

// Vérifier la méthode HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

$instructor_id = $_SESSION['user_id'];
$submission_id = $_POST['submission_id'] ?? null;
$score = $_POST['score'] ?? null;
$feedback = trim($_POST['feedback'] ?? '');

// Validation des données
if (!$submission_id || $score === null) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Vérifier que la soumission existe et appartient à un devoir de l'instructeur
    $stmt = $pdo->prepare("
        SELECT 
            s.id, 
            s.student_id,
            a.max_score,
            a.pass_score,
            a.title as assignment_title
        FROM assignment_submissions s
        JOIN assignments a ON s.assignment_id = a.id
        WHERE s.id = ? AND a.instructor_id = ?
    ");
    $stmt->execute([$submission_id, $instructor_id]);
    $submission = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$submission) {
        echo json_encode(['success' => false, 'message' => 'Soumission introuvable ou non autorisée']);
        exit();
    }
    
    // Valider le score
    if ($score < 0 || $score > $submission['max_score']) {
        echo json_encode(['success' => false, 'message' => 'Score invalide']);
        exit();
    }
    
    // Mettre à jour la soumission
    $stmt = $pdo->prepare("
        UPDATE assignment_submissions 
        SET score = ?, 
            feedback = ?, 
            status = 'graded',
            graded_at = NOW(),
            graded_by = ?
        WHERE id = ?
    ");
    $stmt->execute([$score, $feedback, $instructor_id, $submission_id]);
    
    // Attribuer des points XP si l'étudiant a réussi
    if ($score >= $submission['pass_score']) {
        $xp_points = 50; // Points pour avoir réussi un devoir
        
        $stmt = $pdo->prepare("
            UPDATE utilisateurs 
            SET points_xp = points_xp + ? 
            WHERE id = ?
        ");
        $stmt->execute([$xp_points, $submission['student_id']]);
        
        // Enregistrer l'historique des points
        $stmt = $pdo->prepare("
            INSERT INTO points_history 
            (user_id, points, type, description, created_at) 
            VALUES (?, ?, 'assignment_passed', ?, NOW())
        ");
        $description = "Réussite du devoir: " . $submission['assignment_title'];
        $stmt->execute([$submission['student_id'], $xp_points, $description]);
    }
    
    // Créer une notification pour l'étudiant
    $stmt = $pdo->prepare("
        INSERT INTO notifications 
        (user_id, type, title, message, is_read, created_at) 
        VALUES (?, 'grade', ?, ?, 0, NOW())
    ");
    $title = "Devoir noté";
    $message = "Votre devoir '{$submission['assignment_title']}' a été noté: {$score}/{$submission['max_score']}";
    $stmt->execute([$submission['student_id'], $title, $message]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Note enregistrée avec succès'
    ]);
    
} catch (PDOException $e) {
    error_log('Erreur de notation: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'enregistrement de la note']);
}
?>
