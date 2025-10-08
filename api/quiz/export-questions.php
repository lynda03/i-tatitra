<?php
session_start();
require_once '../../config/database.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Vérifier le rôle
if ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit;
}

// Récupérer les paramètres
$format = $_GET['format'] ?? 'csv';
$examId = $_GET['exam_id'] ?? '';
$category = $_GET['category'] ?? '';
$type = $_GET['type'] ?? '';
$difficulty = $_GET['difficulty'] ?? '';
$includeAnswers = $_GET['include_answers'] ?? true;
$includeExplanations = $_GET['include_explanations'] ?? true;
$includeStats = $_GET['include_stats'] ?? false;
$includeMedia = $_GET['include_media'] ?? false;

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Construction de la requête
    $query = "SELECT q.*, e.titre as exam_title 
              FROM quiz_questions q
              LEFT JOIN exams e ON q.exam_id = e.id
              WHERE 1=1";
    $params = [];
    
    // Filtres pour instructeur
    if ($_SESSION['role'] === 'instructor') {
        $query .= " AND (q.created_by = :user_id OR e.instructor_id = :user_id2)";
        $params[':user_id'] = $_SESSION['user_id'];
        $params[':user_id2'] = $_SESSION['user_id'];
    }
    
    // Appliquer les filtres
    if (!empty($examId)) {
        $query .= " AND q.exam_id = :exam_id";
        $params[':exam_id'] = $examId;
    }
    
    if (!empty($category)) {
        $query .= " AND q.category = :category";
        $params[':category'] = $category;
    }
    
    if (!empty($type)) {
        $query .= " AND q.type = :type";
        $params[':type'] = $type;
    }
    
    if (!empty($difficulty)) {
        $query .= " AND q.difficulty = :difficulty";
        $params[':difficulty'] = $difficulty;
    }
    
    $query .= " ORDER BY q.exam_id, q.category, q.id";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Préparer les données pour l'export
    $exportData = [];
    foreach ($questions as $question) {
        $row = [
            'id' => $question['id'],
            'exam' => $question['exam_title'],
            'question' => $question['question'],
            'type' => $question['type'],
            'difficulty' => $question['difficulty'],
            'points' => $question['points'],
            'category' => $question['category']
        ];
        
        if ($question['type'] === 'qcm' && !empty($question['options'])) {
            $options = json_decode($question['options'], true);
            $row['options'] = is_array($options) ? implode('|', $options) : $question['options'];
        }
        
        if ($includeAnswers) {
            $row['correct_answer'] = $question['correct_answer'];
        }
        
        if ($includeExplanations) {
            $row['explanation'] = $question['explanation'];
        }
        
        if ($includeMedia) {
            $row['media_url'] = $question['media_url'];
        }
        
        if ($includeStats) {
            // Ajouter des statistiques si disponibles
            $statsQuery = "SELECT 
                COUNT(*) as attempts,
                AVG(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) * 100 as success_rate
                FROM quiz_answers 
                WHERE question_id = :question_id";
            
            $statsStmt = $pdo->prepare($statsQuery);
            $statsStmt->execute([':question_id' => $question['id']]);
            $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
            
            $row['attempts'] = $stats['attempts'];
            $row['success_rate'] = round($stats['success_rate'], 2) . '%';
        }
        
        $exportData[] = $row;
    }
    
    // Générer le fichier selon le format
    switch ($format) {
        case 'csv':
            exportAsCSV($exportData);
            break;
            
        case 'json':
            exportAsJSON($exportData);
            break;
            
        case 'xml':
            exportAsXML($exportData);
            break;
            
        case 'xlsx':
            exportAsExcel($exportData);
            break;
            
        default:
            throw new Exception('Format non supporté');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'export: ' . $e->getMessage()
    ]);
}

/**
 * Export au format CSV
 */
function exportAsCSV($data) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="questions_' . date('Y-m-d_H-i-s') . '.csv"');
    
    // BOM pour UTF-8
    echo "\xEF\xBB\xBF";
    
    $output = fopen('php://output', 'w');
    
    // En-têtes
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]), ';');
    }
    
    // Données
    foreach ($data as $row) {
        fputcsv($output, $row, ';');
    }
    
    fclose($output);
}

/**
 * Export au format JSON
 */
function exportAsJSON($data) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Content-Disposition: attachment; filename="questions_' . date('Y-m-d_H-i-s') . '.json"');
    
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

/**
 * Export au format XML
 */
function exportAsXML($data) {
    header('Content-Type: text/xml; charset=UTF-8');
    header('Content-Disposition: attachment; filename="questions_' . date('Y-m-d_H-i-s') . '.xml"');
    
    $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><questions></questions>');
    
    foreach ($data as $question) {
        $questionNode = $xml->addChild('question');
        foreach ($question as $key => $value) {
            if ($key === 'options' && strpos($value, '|') !== false) {
                $optionsNode = $questionNode->addChild('options');
                $options = explode('|', $value);
                foreach ($options as $option) {
                    $optionsNode->addChild('option', htmlspecialchars($option));
                }
            } else {
                $questionNode->addChild($key, htmlspecialchars($value ?? ''));
            }
        }
    }
    
    echo $xml->asXML();
}

/**
 * Export au format Excel (simple HTML table)
 */
function exportAsExcel($data) {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="questions_' . date('Y-m-d_H-i-s') . '.xls"');
    
    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head><meta charset="UTF-8"></head>';
    echo '<body>';
    echo '<table border="1">';
    
    // En-têtes
    if (!empty($data)) {
        echo '<tr>';
        foreach (array_keys($data[0]) as $header) {
            echo '<th>' . htmlspecialchars($header) . '</th>';
        }
        echo '</tr>';
    }
    
    // Données
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $value) {
            echo '<td>' . htmlspecialchars($value ?? '') . '</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
    echo '</body>';
    echo '</html>';
}
