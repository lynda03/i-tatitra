<?php
session_start();
require_once 'config/database.php';

// Vérifier l'authentification et l'autorisation
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: login.php");
    exit();
}

$instructor_id = $_SESSION['user_id'];

// Récupérer les statistiques globales des quiz de l'instructeur
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT q.id) as total_quizzes,
        COUNT(DISTINCT qa.user_id) as total_students,
        COUNT(qa.id) as total_attempts,
        AVG(qa.score) as average_score,
        COUNT(CASE WHEN qa.score >= q.passing_score THEN 1 END) as passed_attempts
    FROM quizzes q
    JOIN lessons l ON q.lesson_id = l.id
    JOIN courses c ON l.course_id = c.id
    LEFT JOIN quiz_attempts qa ON q.id = qa.quiz_id AND qa.status = 'completed'
    WHERE c.instructor_id = ?
");
$stmt->execute([$instructor_id]);
$global_stats = $stmt->fetch();

// Récupérer les quiz avec leurs statistiques
$stmt = $pdo->prepare("
    SELECT 
        q.*,
        l.title as lesson_title,
        c.title as course_title,
        COUNT(DISTINCT qa.user_id) as unique_students,
        COUNT(qa.id) as total_attempts,
        AVG(qa.score) as avg_score,
        MAX(qa.score) as max_score,
        MIN(qa.score) as min_score,
        COUNT(CASE WHEN qa.score >= q.passing_score THEN 1 END) as passed_count,
        (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) as question_count
    FROM quizzes q
    JOIN lessons l ON q.lesson_id = l.id
    JOIN courses c ON l.course_id = c.id
    LEFT JOIN quiz_attempts qa ON q.id = qa.quiz_id AND qa.status = 'completed'
    WHERE c.instructor_id = ?
    GROUP BY q.id
    ORDER BY c.title, l.ordre
");
$stmt->execute([$instructor_id]);
$quizzes = $stmt->fetchAll();

// Récupérer les questions les plus difficiles
$stmt = $pdo->prepare("
    SELECT 
        qq.question,
        qq.type,
        q.title as quiz_title,
        COUNT(qua.id) as total_answers,
        SUM(CASE 
            WHEN qq.type IN ('multiple_choice', 'true_false') AND qua.user_answer = qq.correct_answer THEN 1
            WHEN qq.type = 'multiple_answers' AND qua.user_answer = qq.correct_answer THEN 1
            WHEN qq.type = 'short_answer' AND LOWER(TRIM(qua.user_answer)) = LOWER(TRIM(qq.correct_answer)) THEN 1
            ELSE 0
        END) as correct_answers
    FROM quiz_questions qq
    JOIN quizzes q ON qq.quiz_id = q.id
    JOIN lessons l ON q.lesson_id = l.id
    JOIN courses c ON l.course_id = c.id
    LEFT JOIN quiz_attempts qa ON q.id = qa.quiz_id
    LEFT JOIN quiz_user_answers qua ON qa.id = qua.attempt_id AND qq.id = qua.question_id
    WHERE c.instructor_id = ? AND qa.status = 'completed'
    GROUP BY qq.id
    HAVING total_answers > 0
    ORDER BY (correct_answers * 100.0 / total_answers) ASC
    LIMIT 10
");
$stmt->execute([$instructor_id]);
$difficult_questions = $stmt->fetchAll();

// Récupérer les tentatives récentes
$stmt = $pdo->prepare("
    SELECT 
        qa.*,
        u.name as student_name,
        u.email as student_email,
        q.title as quiz_title,
        l.title as lesson_title,
        c.title as course_title,
        q.passing_score
    FROM quiz_attempts qa
    JOIN users u ON qa.user_id = u.id
    JOIN quizzes q ON qa.quiz_id = q.id
    JOIN lessons l ON q.lesson_id = l.id
    JOIN courses c ON l.course_id = c.id
    WHERE c.instructor_id = ? AND qa.status = 'completed'
    ORDER BY qa.completed_at DESC
    LIMIT 20
");
$stmt->execute([$instructor_id]);
$recent_attempts = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques des Quiz - Instructeur</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8">
        <!-- En-tête -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex justify-between items-center">
                <h1 class="text-3xl font-bold text-gray-800">
                    <i class="fas fa-chart-bar mr-2"></i>
                    Statistiques des Quiz
                </h1>
                <a href="dashboard.php" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                    <i class="fas fa-arrow-left mr-2"></i>Tableau de bord
                </a>
            </div>
        </div>

        <!-- Statistiques globales -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
            <div class="bg-white p-4 rounded-lg shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Total Quiz</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $global_stats['total_quizzes'] ?? 0; ?></p>
                    </div>
                    <i class="fas fa-clipboard-question text-blue-500 text-2xl"></i>
                </div>
            </div>
            
            <div class="bg-white p-4 rounded-lg shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Étudiants actifs</p>
                        <p class="text-2xl font-bold text-purple-600"><?php echo $global_stats['total_students'] ?? 0; ?></p>
                    </div>
                    <i class="fas fa-users text-purple-500 text-2xl"></i>
                </div>
            </div>
            
            <div class="bg-white p-4 rounded-lg shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Tentatives totales</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $global_stats['total_attempts'] ?? 0; ?></p>
                    </div>
                    <i class="fas fa-redo text-indigo-500 text-2xl"></i>
                </div>
            </div>
            
            <div class="bg-white p-4 rounded-lg shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Score moyen</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo round($global_stats['average_score'] ?? 0, 1); ?>%</p>
                    </div>
                    <i class="fas fa-chart-line text-orange-500 text-2xl"></i>
                </div>
            </div>
            
            <div class="bg-white p-4 rounded-lg shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Taux de réussite</p>
                        <p class="text-2xl font-bold text-green-600">
                            <?php 
                            $pass_rate = $global_stats['total_attempts'] > 0 ? 
                                ($global_stats['passed_attempts'] / $global_stats['total_attempts']) * 100 : 0;
                            echo round($pass_rate, 1); 
                            ?>%
                        </p>
                    </div>
                    <i class="fas fa-trophy text-green-500 text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Graphiques -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold mb-4">
                    <i class="fas fa-chart-pie mr-2"></i>Distribution des scores
                </h2>
                <canvas id="scoreDistribution"></canvas>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold mb-4">
                    <i class="fas fa-chart-bar mr-2"></i>Performance par quiz
                </h2>
                <canvas id="quizPerformance"></canvas>
            </div>
        </div>

        <!-- Liste des quiz -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
            <div class="p-6 border-b">
                <h2 class="text-xl font-bold">
                    <i class="fas fa-list mr-2"></i>Détails des Quiz
                </h2>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quiz</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cours / Leçon</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Questions</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Étudiants</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Tentatives</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Score moy.</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Taux réussite</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($quizzes as $quiz): ?>
                            <?php 
                            $pass_rate = $quiz['total_attempts'] > 0 ? 
                                ($quiz['passed_count'] / $quiz['total_attempts']) * 100 : 0;
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($quiz['title']); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900">
                                        <?php echo htmlspecialchars($quiz['course_title']); ?>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        <?php echo htmlspecialchars($quiz['lesson_title']); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center text-sm">
                                    <?php echo $quiz['question_count']; ?>
                                </td>
                                <td class="px-6 py-4 text-center text-sm">
                                    <?php echo $quiz['unique_students'] ?? 0; ?>
                                </td>
                                <td class="px-6 py-4 text-center text-sm">
                                    <?php echo $quiz['total_attempts'] ?? 0; ?>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="text-sm font-medium">
                                        <?php echo round($quiz['avg_score'] ?? 0, 1); ?>%
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full 
                                        <?php echo $pass_rate >= 70 ? 'bg-green-100 text-green-800' : 
                                            ($pass_rate >= 50 ? 'bg-yellow-100 text-yellow-800' : 
                                            'bg-red-100 text-red-800'); ?>">
                                        <?php echo round($pass_rate, 1); ?>%
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex justify-center space-x-2">
                                        <a href="instructor-quiz.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                           class="text-blue-600 hover:text-blue-800" title="Gérer">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="quiz-details-stats.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                           class="text-green-600 hover:text-green-800" title="Statistiques">
                                            <i class="fas fa-chart-line"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Questions difficiles -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold mb-4">
                    <i class="fas fa-exclamation-triangle mr-2 text-yellow-500"></i>
                    Questions les plus difficiles
                </h2>
                <?php if (empty($difficult_questions)): ?>
                    <p class="text-gray-500">Pas encore de données disponibles</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($difficult_questions as $question): ?>
                            <?php 
                            $success_rate = $question['total_answers'] > 0 ? 
                                ($question['correct_answers'] / $question['total_answers']) * 100 : 0;
                            ?>
                            <div class="border rounded-lg p-3">
                                <div class="flex justify-between items-start mb-1">
                                    <p class="text-sm font-medium text-gray-900 flex-1">
                                        <?php echo htmlspecialchars(substr($question['question'], 0, 100)); ?>...
                                    </p>
                                    <span class="ml-2 px-2 py-1 text-xs font-medium rounded 
                                        <?php echo $success_rate < 40 ? 'bg-red-100 text-red-800' : 
                                            ($success_rate < 60 ? 'bg-yellow-100 text-yellow-800' : 
                                            'bg-green-100 text-green-800'); ?>">
                                        <?php echo round($success_rate, 1); ?>%
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500">
                                    <?php echo htmlspecialchars($question['quiz_title']); ?> • 
                                    <?php echo ucfirst($question['type']); ?> • 
                                    <?php echo $question['correct_answers']; ?>/<?php echo $question['total_answers']; ?> corrects
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Tentatives récentes -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold mb-4">
                    <i class="fas fa-clock mr-2"></i>Tentatives récentes
                </h2>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach ($recent_attempts as $attempt): ?>
                        <?php $passed = $attempt['score'] >= $attempt['passing_score']; ?>
                        <div class="border rounded-lg p-3 hover:bg-gray-50">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($attempt['student_name']); ?>
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        <?php echo htmlspecialchars($attempt['quiz_title']); ?>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <span class="text-lg font-bold <?php echo $passed ? 'text-green-600' : 'text-red-600'; ?>">
                                        <?php echo round($attempt['score'], 1); ?>%
                                    </span>
                                    <p class="text-xs text-gray-500">
                                        <?php echo date('d/m H:i', strtotime($attempt['completed_at'])); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Graphique de distribution des scores
        const scoreCtx = document.getElementById('scoreDistribution').getContext('2d');
        <?php
        // Calculer la distribution des scores
        $score_ranges = [
            '0-20' => 0,
            '21-40' => 0,
            '41-60' => 0,
            '61-80' => 0,
            '81-100' => 0
        ];
        
        foreach ($recent_attempts as $attempt) {
            $score = $attempt['score'];
            if ($score <= 20) $score_ranges['0-20']++;
            elseif ($score <= 40) $score_ranges['21-40']++;
            elseif ($score <= 60) $score_ranges['41-60']++;
            elseif ($score <= 80) $score_ranges['61-80']++;
            else $score_ranges['81-100']++;
        }
        ?>
        
        new Chart(scoreCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_keys($score_ranges)); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_values($score_ranges)); ?>,
                    backgroundColor: [
                        'rgba(239, 68, 68, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(251, 191, 36, 0.8)',
                        'rgba(34, 197, 94, 0.8)',
                        'rgba(16, 185, 129, 0.8)'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Graphique de performance par quiz
        const perfCtx = document.getElementById('quizPerformance').getContext('2d');
        const quizData = <?php echo json_encode(array_slice($quizzes, 0, 5)); ?>;
        
        new Chart(perfCtx, {
            type: 'bar',
            data: {
                labels: quizData.map(q => q.title.substring(0, 20) + '...'),
                datasets: [{
                    label: 'Score moyen',
                    data: quizData.map(q => parseFloat(q.avg_score) || 0),
                    backgroundColor: 'rgba(59, 130, 246, 0.8)'
                }, {
                    label: 'Score de passage',
                    data: quizData.map(q => parseFloat(q.passing_score)),
                    backgroundColor: 'rgba(34, 197, 94, 0.3)',
                    type: 'line',
                    borderColor: 'rgba(34, 197, 94, 1)',
                    borderDash: [5, 5]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html>
