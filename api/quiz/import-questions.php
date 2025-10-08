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

// Récupérer les données JSON
$data = json_decode(file_get_contents('php://input'), true);

// Validation
if (empty($data['questions']) || !is_array($data['questions'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Aucune question à importer']);
    exit;
}

if (empty($data['exam_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Examen cible non spécifié']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Vérifier que l'utilisateur a accès à cet examen
    if ($_SESSION['role'] === 'instructor') {
        $checkStmt = $pdo->prepare("SELECT id FROM exams WHERE id = :id AND instructor_id = :instructor_id");
        $checkStmt->execute([
            ':id' => $data['exam_id'],
            ':instructor_id' => $_SESSION['user_id']
        ]);
        
        if (!$checkStmt->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Accès refusé à cet examen']);
            exit;
        }
    }
    
    $pdo->beginTransaction();
    
    $imported = 0;
    $skipped = 0;
    $errors = [];
    
    // Préparer la requête d'insertion
    $insertStmt = $pdo->prepare("
        INSERT INTO quiz_questions (
            exam_id, question, type, difficulty, points, 
            category, options, correct_answer, explanation, 
            media_url, created_by, created_at
        ) VALUES (
            :exam_id, :question, :type, :difficulty, :points,
            :category, :options, :correct_answer, :explanation,
            :media_url, :created_by, NOW()
        )
    ");
    
    // Préparer la requête de vérification des doublons
    $duplicateStmt = $pdo->prepare("
        SELECT id FROM quiz_questions 
        WHERE exam_id = :exam_id AND question = :question
    ");
    
    foreach ($data['questions'] as $index => $question) {
        try {
            // Validation basique
            if (empty($question['question']) || empty($question['type']) || empty($question['difficulty'])) {
                $errors[] = "Question #" . ($index + 1) . ": Données manquantes";
                continue;
            }
            
            // Vérifier les doublons si demandé
            if (!empty($data['skip_duplicates'])) {
                $duplicateStmt->execute([
                    ':exam_id' => $data['exam_id'],
                    ':question' => $question['question']
                ]);
                
                if ($duplicateStmt->fetch()) {
                    $skipped++;
                    continue;
                }
            }
            
            // Catégorisation automatique si demandée
            if (!empty($data['auto_categorize']) && empty($question['category'])) {
                // Simple catégorisation basée sur des mots-clés
                $question['category'] = autoDetectCategory($question['question']);
            }
            
            // Insérer la question
            $insertStmt->execute([
                ':exam_id' => $data['exam_id'],
                ':question' => $question['question'],
                ':type' => $question['type'],
                ':difficulty' => $question['difficulty'],
                ':points' => $question['points'] ?? 1,
                ':category' => $question['category'] ?? null,
                ':options' => isset($question['options']) ? 
                    (is_array($question['options']) ? json_encode($question['options']) : $question['options']) 
                    : null,
                ':correct_answer' => $question['correct_answer'] ?? null,
                ':explanation' => $question['explanation'] ?? null,
                ':media_url' => $question['media_url'] ?? null,
                ':created_by' => $_SESSION['user_id']
            ]);
            
            $imported++;
            
        } catch (Exception $e) {
            $errors[] = "Question #" . ($index + 1) . ": " . $e->getMessage();
        }
    }
    
    $pdo->commit();
    
    // Préparer la réponse
    $response = [
        'success' => true,
        'imported' => $imported,
        'skipped' => $skipped,
        'total' => count($data['questions']),
        'message' => "$imported questions importées avec succès"
    ];
    
    if (!empty($errors)) {
        $response['errors'] = $errors;
    }
    
    if ($skipped > 0) {
        $response['message'] .= ", $skipped doublons ignorés";
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'import: ' . $e->getMessage()
    ]);
}

/**
 * Fonction simple de détection automatique de catégorie
 */
function autoDetectCategory($questionText) {
    $questionLower = strtolower($questionText);
    
    $categories = [
        'Mathématiques' => ['calcul', 'nombre', 'equation', 'géométrie', 'algèbre', 'addition', 'soustraction'],
        'Sciences' => ['physique', 'chimie', 'biologie', 'molécule', 'atome', 'cellule', 'gravité'],
        'Histoire' => ['date', 'année', 'siècle', 'guerre', 'roi', 'empereur', 'révolution'],
        'Géographie' => ['pays', 'capitale', 'continent', 'océan', 'montagne', 'fleuve', 'ville'],
        'Langue' => ['grammaire', 'conjugaison', 'orthographe', 'vocabulaire', 'synonyme', 'antonyme'],
        'Informatique' => ['programmation', 'code', 'algorithme', 'base de données', 'réseau', 'système']
    ];
    
    foreach ($categories as $category => $keywords) {
        foreach ($keywords as $keyword) {
            if (strpos($questionLower, $keyword) !== false) {
                return $category;
            }
        }
    }
    
    return 'Général';
}
