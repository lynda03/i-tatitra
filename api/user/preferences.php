<?php
/**
 * API pour gérer les préférences utilisateur
 */
session_start();
require_once '../../config/database.php';
require_once '../../models/UserPreferences.php';
require_once '../../utils/Security.php';

header("Content-Type: application/json");

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Non authentifié"]);
    exit();
}

$userId = $_SESSION['user_id'];
$preferencesModel = new UserPreferences();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Récupérer les préférences
        $preferences = $preferencesModel->getAllPreferences($userId);

        echo json_encode([
            "success" => true,
            "preferences" => $preferences
        ]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Mettre à jour les préférences
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Données invalides"]);
            exit();
        }

        // Valider et filtrer les préférences autorisées
        $allowedPreferences = [
            'mode_sombre',
            'notifications_email',
            'notifications_browser',
            'notifications_courses',
            'notifications_messages',
            'rappels_etude',
            'langue',
            'timezone'
        ];

        $validPreferences = [];
        foreach ($input as $key => $value) {
            if (in_array($key, $allowedPreferences)) {
                $validPreferences[$key] = $value;
            }
        }

        if (empty($validPreferences)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Aucune préférence valide fournie"]);
            exit();
        }

        // Sauvegarder les préférences
        $success = $preferencesModel->setMultiplePreferences($userId, $validPreferences);

        if ($success) {
            echo json_encode([
                "success" => true,
                "message" => "Préférences mises à jour avec succès"
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Erreur lors de la sauvegarde"
            ]);
        }

    } else {
        http_response_code(405);
        echo json_encode(["success" => false, "message" => "Méthode non autorisée"]);
    }

} catch (Exception $e) {
    error_log("API preferences error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Erreur interne du serveur"
    ]);
}
?>