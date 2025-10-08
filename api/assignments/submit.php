<?php
header('Content-Type: application/json');
session_start();
require_once '../../config/database.php';

// Vérifier que l'utilisateur est connecté et est un étudiant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'APPRENANT') {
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

$student_id = $_SESSION['user_id'];
$assignment_id = $_POST['assignment_id'] ?? null;
$content = trim($_POST['content'] ?? '');

// Validation des données
if (!$assignment_id || !$content) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Vérifier que le devoir existe et est publié
    $stmt = $pdo->prepare("
        SELECT id, due_date, max_score 
        FROM assignments 
        WHERE id = ? AND is_published = 1
    ");
    $stmt->execute([$assignment_id]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$assignment) {
        echo json_encode(['success' => false, 'message' => 'Devoir introuvable']);
        exit();
    }
    
    // Vérifier si une soumission existe déjà
    $stmt = $pdo->prepare("
        SELECT id FROM assignment_submissions 
        WHERE assignment_id = ? AND student_id = ?
    ");
    $stmt->execute([$assignment_id, $student_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        echo json_encode(['success' => false, 'message' => 'Vous avez déjà soumis ce devoir']);
        exit();
    }
    
    // Gérer l'upload de fichier
    $file_path = null;
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../uploads/assignments/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = time() . '_' . $student_id . '_' . basename($_FILES['file']['name']);
        $file_path = $upload_dir . $file_name;
        
        // Vérifier la taille du fichier (max 10MB)
        if ($_FILES['file']['size'] > 10 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'Le fichier est trop volumineux (max 10MB)']);
            exit();
        }
        
        // Vérifier l'extension
        $allowed_extensions = ['pdf', 'doc', 'docx', 'txt', 'zip', 'rar'];
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        if (!in_array($file_extension, $allowed_extensions)) {
            echo json_encode(['success' => false, 'message' => 'Type de fichier non autorisé']);
            exit();
        }
        
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $file_path)) {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'upload du fichier']);
            exit();
        }
        
        // Stocker le chemin relatif pour la base de données
        $file_path = 'uploads/assignments/' . $file_name;
    }
    
    // Insérer la soumission
    $stmt = $pdo->prepare("
        INSERT INTO assignment_submissions 
        (assignment_id, student_id, content, file_path, status, submitted_at) 
        VALUES (?, ?, ?, ?, 'submitted', NOW())
    ");
    
    $stmt->execute([$assignment_id, $student_id, $content, $file_path]);
    
    // Ajouter des points XP pour la soumission
    $xp_points = 10; // Points pour avoir soumis un devoir
    $stmt = $pdo->prepare("
        UPDATE utilisateurs 
        SET points_xp = points_xp + ? 
        WHERE id = ?
    ");
    $stmt->execute([$xp_points, $student_id]);
    
    // Enregistrer l'historique des points
    $stmt = $pdo->prepare("
        INSERT INTO points_history 
        (user_id, points, type, description, created_at) 
        VALUES (?, ?, 'assignment_submission', ?, NOW())
    ");
    $description = "Soumission de devoir";
    $stmt->execute([$student_id, $xp_points, $description]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Devoir soumis avec succès!',
        'xp_earned' => $xp_points
    ]);
    
} catch (PDOException $e) {
    error_log('Erreur de soumission de devoir: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la soumission']);
}
?>
