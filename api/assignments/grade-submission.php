<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Vérifier l'authentification et le rôle instructeur
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

// Récupérer les données
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['submission_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de soumission manquant']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    $pdo->beginTransaction();
    
    // Vérifier que la soumission existe et que l'instructeur a le droit de la noter
    $stmt = $pdo->prepare("
        SELECT s.*, a.max_score, a.pass_score, a.late_penalty_percent, a.rubric,
               a.instructor_id, a.lesson_id
        FROM assignment_submissions s
        JOIN assignments a ON s.assignment_id = a.id
        WHERE s.id = ? AND (a.instructor_id = ? OR ? IN (SELECT id FROM utilisateurs WHERE role = 'admin'))
    ");
    $stmt->execute([$data['submission_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
    $submission = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$submission) {
        throw new Exception('Soumission non trouvée ou non autorisée');
    }
    
    // Calculer le score total
    $totalScore = 0;
    $rubricScores = [];
    
    if (isset($data['rubric_scores']) && is_array($data['rubric_scores'])) {
        foreach ($data['rubric_scores'] as $criterionId => $score) {
            $totalScore += $score;
            $rubricScores[] = [
                'criterion_id' => $criterionId,
                'score' => $score
            ];
        }
    } else if (isset($data['score'])) {
        $totalScore = $data['score'];
    }
    
    // Appliquer la pénalité de retard si nécessaire
    $finalScore = $totalScore;
    if ($submission['is_late'] && $submission['late_penalty_percent'] > 0) {
        $penalty = ($totalScore * $submission['late_penalty_percent']) / 100;
        $finalScore = max(0, $totalScore - $penalty);
    }
    
    // Déterminer le statut (passé/échoué)
    $status = $finalScore >= $submission['pass_score'] ? 'passed' : 'failed';
    
    // Mettre à jour la soumission
    $stmt = $pdo->prepare("
        UPDATE assignment_submissions 
        SET score = ?, 
            graded_score = ?,
            feedback = ?,
            status = 'graded',
            graded_at = NOW(),
            graded_by = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $totalScore,
        $finalScore,
        $data['feedback'] ?? '',
        $_SESSION['user_id'],
        $data['submission_id']
    ]);
    
    // Enregistrer les scores de la rubrique
    if (!empty($rubricScores)) {
        // Supprimer les anciens scores
        $stmt = $pdo->prepare("DELETE FROM rubric_scores WHERE submission_id = ?");
        $stmt->execute([$data['submission_id']]);
        
        // Insérer les nouveaux scores
        $stmt = $pdo->prepare("
            INSERT INTO rubric_scores (submission_id, criterion_name, score, max_score, comments)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $rubric = json_decode($submission['rubric'], true) ?? [];
        foreach ($rubricScores as $rs) {
            $criterionName = '';
            $maxScore = 0;
            
            // Trouver le nom et le max score du critère
            foreach ($rubric as $criterion) {
                if ($criterion['id'] == $rs['criterion_id']) {
                    $criterionName = $criterion['name'];
                    $maxScore = $criterion['points'];
                    break;
                }
            }
            
            $stmt->execute([
                $data['submission_id'],
                $criterionName,
                $rs['score'],
                $maxScore,
                $data['rubric_comments'][$rs['criterion_id']] ?? ''
            ]);
        }
    }
    
    // Ajouter un commentaire si fourni
    if (!empty($data['comment'])) {
        $stmt = $pdo->prepare("
            INSERT INTO submission_comments (submission_id, user_id, comment)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([
            $data['submission_id'],
            $_SESSION['user_id'],
            $data['comment']
        ]);
    }
    
    // Créer une notification pour l'étudiant
    $stmt = $pdo->prepare("
        SELECT u.nom as instructor_name, a.title as assignment_title, s.student_id
        FROM utilisateurs u, assignments a, assignment_submissions s
        WHERE u.id = ? AND a.id = s.assignment_id AND s.id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $data['submission_id']]);
    $info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, type, title, message, link)
        VALUES (?, 'grade', ?, ?, ?)
    ");
    
    $notifTitle = "Devoir noté";
    $notifMessage = "Votre devoir \"" . $info['assignment_title'] . "\" a été noté. Score: " . round($finalScore, 2) . "/" . $submission['max_score'];
    $notifLink = "/view-submission.php?id=" . $data['submission_id'];
    
    $stmt->execute([
        $info['student_id'],
        $notifTitle,
        $notifMessage,
        $notifLink
    ]);
    
    // Mettre à jour les points de gamification si réussi
    if ($status === 'passed') {
        $points = 10; // Points pour avoir réussi un devoir
        if ($finalScore >= $submission['max_score'] * 0.9) {
            $points += 5; // Bonus pour excellence
        }
        
        $stmt = $pdo->prepare("
            UPDATE user_gamification 
            SET points = points + ?, total_points = total_points + ?
            WHERE user_id = ?
        ");
        $stmt->execute([$points, $points, $info['student_id']]);
        
        // Vérifier et attribuer des badges
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as assignment_count 
            FROM assignment_submissions 
            WHERE student_id = ? AND status = 'graded' AND graded_score >= 
                (SELECT pass_score FROM assignments WHERE id = assignment_id)
        ");
        $stmt->execute([$info['student_id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Badge pour le premier devoir réussi
        if ($result['assignment_count'] == 1) {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO user_badges (user_id, badge_id, earned_at)
                SELECT ?, id, NOW() FROM badges WHERE name = 'First Assignment'
            ");
            $stmt->execute([$info['student_id']]);
        }
        
        // Badge pour 10 devoirs réussis
        if ($result['assignment_count'] == 10) {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO user_badges (user_id, badge_id, earned_at)
                SELECT ?, id, NOW() FROM badges WHERE name = 'Assignment Master'
            ");
            $stmt->execute([$info['student_id']]);
        }
    }
    
    // Mettre à jour la progression de la leçon si nécessaire
    $stmt = $pdo->prepare("
        UPDATE user_progress 
        SET assignments_completed = assignments_completed + 1,
            last_activity = NOW()
        WHERE user_id = ? AND lesson_id = ?
    ");
    $stmt->execute([$info['student_id'], $submission['lesson_id']]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Devoir noté avec succès',
        'final_score' => $finalScore,
        'status' => $status
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Erreur notation devoir: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
