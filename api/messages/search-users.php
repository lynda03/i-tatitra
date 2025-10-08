<?php
header('Content-Type: application/json');
session_start();
require_once '../../config/database.php';

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$user_id = $_SESSION['user_id'];
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode(['success' => false, 'message' => 'Recherche trop courte (min 2 caractères)']);
    exit();
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Rechercher les utilisateurs
    $sql = "
        SELECT 
            u.id,
            u.nom,
            u.prenom,
            u.email,
            u.avatar,
            u.role,
            u.is_online,
            (
                SELECT COUNT(*) 
                FROM messages 
                WHERE (sender_id = u.id AND receiver_id = ?) 
                   OR (sender_id = ? AND receiver_id = u.id)
            ) as message_count
        FROM utilisateurs u
        WHERE u.id != ?
          AND (
              u.nom LIKE ? 
              OR u.prenom LIKE ? 
              OR u.email LIKE ?
              OR CONCAT(u.prenom, ' ', u.nom) LIKE ?
          )
        ORDER BY 
            CASE 
                WHEN u.role = 'INSTRUCTEUR' THEN 1
                WHEN u.role = 'ADMIN' THEN 2
                ELSE 3
            END,
            message_count DESC,
            u.prenom, u.nom
        LIMIT 20
    ";
    
    $search_term = '%' . $query . '%';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $user_id, 
        $user_id, 
        $user_id, 
        $search_term, 
        $search_term, 
        $search_term, 
        $search_term
    ]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les résultats
    foreach ($users as &$user) {
        $user['display_name'] = $user['prenom'] . ' ' . $user['nom'];
        $user['avatar'] = $user['avatar'] ?: '/assets/images/default-avatar.png';
        $user['has_conversation'] = $user['message_count'] > 0;
        $user['role_badge'] = getRoleBadge($user['role']);
    }
    
    echo json_encode([
        'success' => true,
        'users' => $users
    ]);
    
} catch (PDOException $e) {
    error_log('Erreur lors de la recherche d\'utilisateurs: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la recherche']);
}

// Fonction pour obtenir le badge du rôle
function getRoleBadge($role) {
    $badges = [
        'ADMIN' => ['text' => 'Admin', 'color' => 'red'],
        'INSTRUCTEUR' => ['text' => 'Instructeur', 'color' => 'blue'],
        'APPRENANT' => ['text' => 'Apprenant', 'color' => 'green']
    ];
    
    return $badges[$role] ?? ['text' => $role, 'color' => 'gray'];
}
?>
