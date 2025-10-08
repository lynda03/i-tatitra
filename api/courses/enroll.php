<?php
require_once '../../config/constants.php';
require_once '../../config/session.php';
require_once '../../config/database.php';
require_once '../../models/Gamification.php';
require_once '../../utils/Security.php';

SessionManager::start();
SessionManager::requireAuth();

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    // Récupérer les données JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    $userId = SessionManager::getUserId();
    $courseId = intval($input['course_id'] ?? 0);
    
    if (!$courseId) {
        throw new Exception('ID de cours manquant');
    }
    
    $db = Database::getInstance()->getConnection();
    
    // Vérifier si l'utilisateur est déjà inscrit
    $checkSql = "SELECT id FROM inscriptions WHERE user_id = ? AND formation_id = ?";
    $stmt = $db->prepare($checkSql);
    $stmt->execute([$userId, $courseId]);
    
    if ($stmt->fetch()) {
        throw new Exception('Vous êtes déjà inscrit à cette formation');
    }
    
    // Vérifier que le cours existe et est publié
    $courseSql = "SELECT id, titre, statut FROM formations WHERE id = ? AND statut = 'publie'";
    $stmt = $db->prepare($courseSql);
    $stmt->execute([$courseId]);
    $course = $stmt->fetch();
    
    if (!$course) {
        throw new Exception('Formation non disponible');
    }
    
    // Inscrire l'utilisateur
    $enrollSql = "INSERT INTO inscriptions (user_id, formation_id, date_inscription, statut) 
                  VALUES (?, ?, NOW(), 'en_cours')";
    $stmt = $db->prepare($enrollSql);
    $stmt->execute([$userId, $courseId]);
    
    // Attribuer des points pour l'inscription
    $gamification = new Gamification();
    $gamification->addPoints($userId, 5, 'course_enrolled', $courseId);
    
    // Créer une notification
    $notifSql = "INSERT INTO notifications (user_id, type, title, message, data, created_at) 
                 VALUES (?, 'course', 'Nouvelle inscription', ?, ?, NOW())";
    $message = "Vous êtes maintenant inscrit à la formation : " . $course['titre'];
    $data = json_encode(['course_id' => $courseId]);
    $stmt = $db->prepare($notifSql);
    $stmt->execute([$userId, $message, $data]);
    
    $response['success'] = true;
    $response['message'] = 'Inscription réussie';
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
