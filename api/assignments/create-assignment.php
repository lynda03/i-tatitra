<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Vérifier l'authentification et le rôle instructeur
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

// Récupérer les données POST
$data = json_decode(file_get_contents('php://input'), true);

// Validation des données requises
$required = ['lesson_id', 'title', 'instructions', 'due_date', 'max_score', 'pass_score'];
foreach ($required as $field) {
    if (!isset($data[$field]) || empty($data[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Le champ $field est requis"]);
        exit;
    }
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Vérifier que la leçon existe et appartient à l'instructeur
    $stmt = $pdo->prepare("
        SELECT l.id 
        FROM lecons l
        JOIN cours c ON l.cours_id = c.id
        WHERE l.id = ? AND (c.instructeur_id = ? OR ? IN (SELECT id FROM utilisateurs WHERE role = 'admin'))
    ");
    $stmt->execute([$data['lesson_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
    
    if (!$stmt->fetch()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Leçon non trouvée ou non autorisée']);
        exit;
    }
    
    // Préparer les données pour l'insertion
    $rubric = isset($data['rubric']) ? json_encode($data['rubric']) : null;
    $allowedFileTypes = isset($data['allowed_file_types']) ? json_encode($data['allowed_file_types']) : '["pdf", "docx"]';
    $maxFileSize = isset($data['max_file_size']) ? $data['max_file_size'] * 1048576 : 10485760; // Convertir MB en bytes
    
    // Insérer le devoir
    $sql = "INSERT INTO assignments (
        lesson_id, instructor_id, title, description, instructions,
        due_date, max_score, pass_score, allow_late_submission,
        late_penalty_percent, max_file_size, allowed_file_types,
        max_attempts, rubric, is_published
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $data['lesson_id'],
        $_SESSION['user_id'],
        $data['title'],
        $data['description'] ?? '',
        $data['instructions'],
        $data['due_date'],
        $data['max_score'],
        $data['pass_score'],
        $data['allow_late_submission'] ?? false,
        $data['late_penalty_percent'] ?? 10,
        $maxFileSize,
        $allowedFileTypes,
        $data['max_attempts'] ?? 1,
        $rubric,
        $data['is_published'] ?? false
    ]);
    
    $assignmentId = $pdo->lastInsertId();
    
    // Créer des rappels si demandé
    if (isset($data['reminders']) && is_array($data['reminders'])) {
        $reminderStmt = $pdo->prepare("
            INSERT INTO assignment_reminders (assignment_id, reminder_date, message)
            VALUES (?, ?, ?)
        ");
        
        foreach ($data['reminders'] as $reminder) {
            $reminderStmt->execute([
                $assignmentId,
                $reminder['date'],
                $reminder['message'] ?? 'Rappel: N\'oubliez pas de soumettre votre devoir'
            ]);
        }
    }
    
    // Si publié, notifier les étudiants
    if ($data['is_published'] ?? false) {
        // Récupérer les étudiants inscrits au cours
        $stmt = $pdo->prepare("
            SELECT DISTINCT ci.user_id, u.email, u.nom
            FROM cours_inscriptions ci
            JOIN users u ON ci.user_id = u.id
            JOIN lecons l ON l.cours_id = ci.cours_id
            WHERE l.id = ? AND u.role = 'student'
        ");
        $stmt->execute([$data['lesson_id']]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Créer des notifications pour chaque étudiant
        $notifStmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, link)
            VALUES (?, 'assignment', ?, ?, ?)
        ");
        
        $notifTitle = "Nouveau devoir: " . $data['title'];
        $notifMessage = "Un nouveau devoir a été publié. Date limite: " . date('d/m/Y H:i', strtotime($data['due_date']));
        $notifLink = "/assignment-details.php?id=" . $assignmentId;
        
        foreach ($students as $student) {
            $notifStmt->execute([
                $student['user_id'],
                $notifTitle,
                $notifMessage,
                $notifLink
            ]);
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Devoir créé avec succès',
        'assignment_id' => $assignmentId
    ]);
    
} catch (Exception $e) {
    error_log("Erreur création devoir: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la création du devoir'
    ]);
}
?>
