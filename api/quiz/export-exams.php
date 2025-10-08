<?php
session_start();

require_once '../../config/database.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Vérification du rôle
if ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Récupérer les IDs des examens à exporter
    $examIds = $_GET['exam_ids'] ?? '';
    $examIds = array_filter(explode(',', $examIds), 'is_numeric');
    
    if (empty($examIds)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Aucun examen sélectionné']);
        exit;
    }
    
    // Préparer la requête
    $placeholders = str_repeat('?,', count($examIds) - 1) . '?';
    
    $query = "
        SELECT 
            e.*,
            c.titre as course_name,
            COUNT(DISTINCT eq.question_id) as question_count,
            COUNT(DISTINCT qa.user_id) as participant_count,
            AVG(qa.score) as avg_score
        FROM quiz_exams e
        LEFT JOIN cours c ON e.course_id = c.id
        LEFT JOIN quiz_exam_questions eq ON e.id = eq.exam_id
        LEFT JOIN quiz_attempts qa ON e.id = qa.exam_id
        WHERE e.id IN ($placeholders)
    ";
    
    // Vérifier les permissions
    if ($_SESSION['role'] === 'instructor') {
        $query .= " AND c.instructor_id = ?";
        $examIds[] = $_SESSION['user_id'];
    }
    
    $query .= " GROUP BY e.id";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($examIds);
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($exams)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Aucun examen accessible']);
        exit;
    }
    
    // Créer le fichier CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="examens_export_' . date('Y-m-d_H-i-s') . '.csv"');
    
    // BOM pour Excel
    echo "\xEF\xBB\xBF";
    
    $output = fopen('php://output', 'w');
    
    // En-têtes
    fputcsv($output, [
        'ID',
        'Titre',
        'Cours',
        'Type',
        'Statut',
        'Description',
        'Durée (min)',
        'Score de passage (%)',
        'Tentatives max',
        'Date début',
        'Date fin',
        'Questions',
        'Participants',
        'Score moyen',
        'Créé le',
        'Mis à jour le'
    ], ';');
    
    // Données
    foreach ($exams as $exam) {
        fputcsv($output, [
            $exam['id'],
            $exam['title'],
            $exam['course_name'],
            $exam['type'],
            $exam['status'],
            $exam['description'],
            $exam['duration'],
            $exam['passing_score'],
            $exam['max_attempts'],
            $exam['start_date'] ?? '-',
            $exam['end_date'] ?? '-',
            $exam['question_count'],
            $exam['participant_count'],
            round($exam['avg_score'] ?? 0, 1),
            $exam['created_at'],
            $exam['updated_at'] ?? '-'
        ], ';');
    }
    
    fclose($output);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    error_log("Erreur dans export-exams.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'exportation des examens'
    ]);
}
?>
