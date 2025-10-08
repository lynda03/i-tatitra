<?php
/**
 * API d'authentification - Connexion
 */
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

session_start();

require_once dirname(__DIR__, 2) . '/config/database.php';

try {
    // Récupérer les données JSON
    $rawInput = file_get_contents('php://input');
    $input = json_decode($rawInput, true);

    if (!$input || !isset($input['email']) || !isset($input['password'])) {
        throw new Exception('Email et mot de passe requis - input: ' . $rawInput);
    }

    $email = trim($input['email']);
    $password = $input['password'];

    if (empty($email) || empty($password)) {
        throw new Exception('Email et mot de passe ne peuvent pas être vides');
    }

    // Validation de l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Format d\'email invalide');
    }

    // Connexion à la base de données
    $db = Database::getInstance();

    // Récupérer l'utilisateur (adapter aux vraies colonnes)
    $sql = "SELECT id, CONCAT(prenom, ' ', nom) as nom_prenom, email, password, role FROM utilisateurs WHERE email = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        throw new Exception('Email ou mot de passe incorrect');
    }

    // Créer la session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['nom_prenom'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    // Optionnel : Mettre à jour la dernière connexion si la colonne existe
    $checkColumn = $db->query("SHOW COLUMNS FROM utilisateurs LIKE 'derniere_connexion'");
    if ($checkColumn->rowCount() > 0) {
        $updateSql = "UPDATE utilisateurs SET derniere_connexion = CURRENT_TIMESTAMP WHERE id = ?";
        $updateStmt = $db->prepare($updateSql);
        $updateStmt->execute([$user['id']]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Connexion réussie',
        'user' => [
            'id' => $user['id'],
            'name' => $user['nom_prenom'],
            'email' => $user['email'],
            'role' => $user['role']
        ]
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>