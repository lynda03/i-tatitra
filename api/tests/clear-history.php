<?php
/**
 * API pour vider l'historique des tests
 */
session_start();
require_once '../../config/database.php';
require_once '../../config/session.php';

header("Content-Type: application/json");

// Vérifier l'authentification et les permissions admin
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Non authentifié"]);
    exit();
}

$userRole = $_SESSION['role'] ?? $_SESSION['user_role'] ?? '';
if ($userRole !== 'admin') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Permissions insuffisantes"]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Méthode non autorisée"]);
    exit();
}

try {
    $db = Database::getInstance();

    // Vérifier si les tables existent avant de les vider
    $tablesToClear = ['test_results', 'test_runs'];

    foreach ($tablesToClear as $table) {
        try {
            // Vérifier si la table existe
            $checkSql = "SHOW TABLES LIKE ?";
            $checkStmt = $db->query($checkSql, [$table]);

            if ($checkStmt->rowCount() > 0) {
                // La table existe, la vider
                $sql = "DELETE FROM {$table}";
                $db->query($sql);
                error_log("Table {$table} cleared successfully");
            } else {
                error_log("Table {$table} does not exist, skipping");
            }
        } catch (Exception $e) {
            error_log("Error clearing table {$table}: " . $e->getMessage());
            // Continue avec les autres tables
        }
    }

    // Réinitialiser les auto-increment si possible
    try {
        foreach ($tablesToClear as $table) {
            $resetSql = "ALTER TABLE {$table} AUTO_INCREMENT = 1";
            $db->query($resetSql);
        }
    } catch (Exception $e) {
        // Ignorer si ça échoue, pas critique
        error_log("Auto-increment reset failed: " . $e->getMessage());
    }

    echo json_encode([
        "success" => true,
        "message" => "Historique des tests vidé avec succès"
    ]);

} catch (Exception $e) {
    error_log("Clear history error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Erreur lors de la suppression de l'historique"
    ]);
}
?>
