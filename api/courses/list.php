<?php
/**
 * API des cours - Liste des cours
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

require_once dirname(__DIR__, 2) . '/config/database.php';

try {
    $db = Database::getInstance();

    // Récupérer la liste des formations/cours avec leurs informations de base
    $sql = "SELECT
                f.id,
                f.nom as titre,
                f.titre,
                f.description,
                f.prix,
                f.difficulty as niveau,
                f.status as statut,
                f.created_at as date_creation,
                COUNT(DISTINCT c.id) as nb_chapitres,
                COUNT(DISTINCT l.id) as nb_lecons
            FROM formations f
            LEFT JOIN chapitres c ON f.id = c.formation_id
            LEFT JOIN lecons l ON c.id = l.chapitre_id
            WHERE f.status = 'active'
            GROUP BY f.id
            ORDER BY f.created_at DESC";

    $stmt = $db->query($sql);
    $formations = $stmt->fetchAll();

    // Formater les résultats
    $courses = [];
    foreach ($formations as $formation) {
        $courses[] = [
            'id' => (int)$formation['id'],
            'titre' => $formation['titre'],
            'description' => $formation['description'],
            'prix' => (float)$formation['prix'],
            'niveau' => $formation['niveau'],
            'nb_chapitres' => (int)$formation['nb_chapitres'],
            'nb_lecons' => (int)$formation['nb_lecons'],
            'date_creation' => $formation['date_creation']
        ];
    }

    echo json_encode($courses, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Erreur lors de la récupération des cours',
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>