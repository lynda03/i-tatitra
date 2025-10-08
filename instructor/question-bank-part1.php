<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

// Vérifier que l'utilisateur est connecté et est instructeur
requireLogin();
if ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin') {
    header('Location: /dashboard.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();

// Récupérer les statistiques
$stats = [];
try {
    // Total des questions
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM quiz_questions q
        LEFT JOIN exams e ON q.exam_id = e.id
        WHERE q.created_by = :user_id OR e.instructor_id = :user_id2
    ");
    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':user_id2' => $_SESSION['user_id']
    ]);
    $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Par type
    $stmt = $pdo->prepare("
        SELECT type, COUNT(*) as count 
        FROM quiz_questions q
        LEFT JOIN exams e ON q.exam_id = e.id
        WHERE q.created_by = :user_id OR e.instructor_id = :user_id2
        GROUP BY type
    ");
    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':user_id2' => $_SESSION['user_id']
    ]);
    $stats['byType'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Par difficulté
    $stmt = $pdo->prepare("
        SELECT difficulty, COUNT(*) as count 
        FROM quiz_questions q
        LEFT JOIN exams e ON q.exam_id = e.id
        WHERE q.created_by = :user_id OR e.instructor_id = :user_id2
        GROUP BY difficulty
    ");
    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':user_id2' => $_SESSION['user_id']
    ]);
    $stats['byDifficulty'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Catégories distinctes
    $stmt = $pdo->prepare("
        SELECT DISTINCT category 
        FROM quiz_questions q
        LEFT JOIN exams e ON q.exam_id = e.id
        WHERE (q.created_by = :user_id OR e.instructor_id = :user_id2)
        AND category IS NOT NULL AND category != ''
        ORDER BY category
    ");
    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':user_id2' => $_SESSION['user_id']
    ]);
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Examens de l'instructeur
    $stmt = $pdo->prepare("
        SELECT id, titre 
        FROM exams 
        WHERE instructor_id = :user_id
        ORDER BY created_at DESC
    ");
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $stats = ['total' => 0, 'byType' => [], 'byDifficulty' => []];
    $categories = [];
    $exams = [];
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banque de Questions - I-Tatitra</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        .question-card {
            transition: all 0.3s ease;
        }
        .question-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .tag {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .difficulty-easy { background-color: #10b981; color: white; }
        .difficulty-medium { background-color: #f59e0b; color: white; }
        .difficulty-hard { background-color: #ef4444; color: white; }
        .type-multiple_choice { background-color: #3b82f6; color: white; }
        .type-true_false { background-color: #8b5cf6; color: white; }
        .type-multiple_answers { background-color: #ec4899; color: white; }
        .type-short_answer { background-color: #14b8a6; color: white; }
        .media-preview {
            max-height: 200px;
            object-fit: contain;
        }
        .drag-over {
            background-color: #dbeafe;
            border: 2px dashed #3b82f6;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../views/layouts/header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- En-tête avec titre et actions -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">
                    <i class="fas fa-database mr-2"></i>Banque de Questions
                </h1>
                <p class="text-gray-600 mt-2">Gérez votre collection de questions réutilisables</p>
            </div>
            <div class="flex gap-2">
                <button onclick="openCreateModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-plus mr-2"></i>Nouvelle Question
                </button>
                <button onclick="openImportModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                    <i class="fas fa-upload mr-2"></i>Importer
                </button>
                <button onclick="exportQuestions()" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition">
                    <i class="fas fa-download mr-2"></i>Exporter
                </button>
            </div>
        </div>
        
        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Total Questions</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total'] ?? 0; ?></p>
                    </div>
                    <i class="fas fa-question-circle text-3xl text-blue-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">QCM</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['byType']['multiple_choice'] ?? 0; ?></p>
                    </div>
                    <i class="fas fa-check-circle text-3xl text-green-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Vrai/Faux</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['byType']['true_false'] ?? 0; ?></p>
                    </div>
                    <i class="fas fa-toggle-on text-3xl text-purple-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Difficile</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['byDifficulty']['hard'] ?? 0; ?></p>
                    </div>
                    <i class="fas fa-fire text-3xl text-red-500"></i>
                </div>
            </div>
        </div>
