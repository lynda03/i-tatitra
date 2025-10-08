<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Vérifier la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    $pdo->beginTransaction();
    
    $assignmentId = $_POST['assignment_id'] ?? null;
    $submissionText = $_POST['submission_text'] ?? '';
    $action = $_POST['action'] ?? 'save'; // 'save' ou 'submit'
    
    if (!$assignmentId) {
        throw new Exception('ID du devoir manquant');
    }
    
    // Récupérer les informations du devoir
    $stmt = $pdo->prepare("
        SELECT a.*, 
               (SELECT COUNT(*) FROM assignment_submissions 
                WHERE assignment_id = a.id AND student_id = ? AND status != 'draft') as previous_attempts
        FROM assignments a
        WHERE a.id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $assignmentId]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$assignment) {
        throw new Exception('Devoir non trouvé');
    }
    
    // Vérifier le nombre de tentatives
    if ($action === 'submit' && $assignment['previous_attempts'] >= $assignment['max_attempts']) {
        throw new Exception('Nombre maximum de tentatives atteint');
    }
    
    // Vérifier la date limite
    $now = new DateTime();
    $dueDate = new DateTime($assignment['due_date']);
    $isLate = $now > $dueDate;
    
    if ($isLate && !$assignment['allow_late_submission'] && $action === 'submit') {
        throw new Exception('La date limite est dépassée et les soumissions en retard ne sont pas autorisées');
    }
    
    // Vérifier si une soumission existe déjà
    $stmt = $pdo->prepare("
        SELECT id FROM assignment_submissions 
        WHERE assignment_id = ? AND student_id = ? AND status = 'draft'
    ");
    $stmt->execute([$assignmentId, $_SESSION['user_id']]);
    $existingSubmission = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existingSubmission) {
        // Mettre à jour la soumission existante
        $submissionId = $existingSubmission['id'];
        
        $sql = "UPDATE assignment_submissions 
                SET submission_text = ?, 
                    status = ?,
                    is_late = ?,
                    submitted_at = CASE WHEN ? = 'submit' THEN NOW() ELSE submitted_at END
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $submissionText,
            $action === 'submit' ? 'submitted' : 'draft',
            $isLate ? 1 : 0,
            $action,
            $submissionId
        ]);
    } else {
        // Créer une nouvelle soumission
        $attemptNumber = $assignment['previous_attempts'] + 1;
        
        $sql = "INSERT INTO assignment_submissions (
            assignment_id, student_id, attempt_number, submission_text,
            status, is_late, submitted_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $assignmentId,
            $_SESSION['user_id'],
            $attemptNumber,
            $submissionText,
            $action === 'submit' ? 'submitted' : 'draft',
            $isLate ? 1 : 0,
            $action === 'submit' ? date('Y-m-d H:i:s') : null
        ]);
        
        $submissionId = $pdo->lastInsertId();
    }
    
    // Gérer les fichiers uploadés
    $uploadedFiles = [];
    if (isset($_FILES['files'])) {
        $uploadDir = '../../uploads/assignments/' . $assignmentId . '/' . $_SESSION['user_id'] . '/';
        
        // Créer le répertoire s'il n'existe pas
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $allowedTypes = json_decode($assignment['allowed_file_types'], true) ?? ['pdf', 'docx'];
        $maxFileSize = $assignment['max_file_size'];
        
        // Supprimer les anciens fichiers si c'est une nouvelle soumission
        if ($action === 'submit') {
            $stmt = $pdo->prepare("DELETE FROM submission_files WHERE submission_id = ?");
            $stmt->execute([$submissionId]);
        }
        
        foreach ($_FILES['files']['tmp_name'] as $key => $tmpName) {
            if ($_FILES['files']['error'][$key] === UPLOAD_ERR_OK) {
                $fileName = $_FILES['files']['name'][$key];
                $fileSize = $_FILES['files']['size'][$key];
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                
                // Vérifier le type de fichier
                if (!in_array($fileExt, $allowedTypes)) {
                    throw new Exception("Type de fichier non autorisé: $fileExt");
                }
                
                // Vérifier la taille
                if ($fileSize > $maxFileSize) {
                    throw new Exception("Fichier trop volumineux: $fileName");
                }
                
                // Générer un nom unique
                $uniqueName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $fileName);
                $filePath = $uploadDir . $uniqueName;
                
                // Déplacer le fichier
                if (move_uploaded_file($tmpName, $filePath)) {
                    // Enregistrer dans la base de données
                    $stmt = $pdo->prepare("
                        INSERT INTO submission_files (submission_id, file_name, file_path, file_size, file_type)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $submissionId,
                        $fileName,
                        $filePath,
                        $fileSize,
                        $fileExt
                    ]);
                    
                    $uploadedFiles[] = [
                        'name' => $fileName,
                        'size' => $fileSize,
                        'type' => $fileExt
                    ];
                }
            }
        }
    }
    
    // Si c'est une soumission finale, créer une notification pour l'instructeur
    if ($action === 'submit') {
        $stmt = $pdo->prepare("
            SELECT u.nom as student_name, a.title as assignment_title, a.instructor_id
            FROM utilisateurs u, assignments a
            WHERE u.id = ? AND a.id = ?
        ");
        $stmt->execute([$_SESSION['user_id'], $assignmentId]);
        $info = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, link)
            VALUES (?, 'submission', ?, ?, ?)
        ");
        
        $notifTitle = "Nouvelle soumission de devoir";
        $notifMessage = $info['student_name'] . " a soumis le devoir: " . $info['assignment_title'];
        $notifLink = "/grade-submission.php?id=" . $submissionId;
        
        $stmt->execute([
            $info['instructor_id'],
            $notifTitle,
            $notifMessage,
            $notifLink
        ]);
        
        // Attribuer des points de gamification
        if (!$isLate) {
            $points = 5; // Points pour soumission à temps
            $stmt = $pdo->prepare("
                UPDATE user_gamification 
                SET points = points + ?, total_points = total_points + ?
                WHERE user_id = ?
            ");
            $stmt->execute([$points, $points, $_SESSION['user_id']]);
        }
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => $action === 'submit' ? 'Devoir soumis avec succès' : 'Brouillon sauvegardé',
        'submission_id' => $submissionId,
        'uploaded_files' => $uploadedFiles,
        'is_late' => $isLate
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Erreur soumission devoir: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
