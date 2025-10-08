<?php
session_start();
require_once 'config/database.php';
require_once 'models/User.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Récupérer les paramètres de la requête
$quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : null;
$lesson_id = isset($_GET['lesson_id']) ? intval($_GET['lesson_id']) : null;

// Si lesson_id est fourni, récupérer le quiz associé
if ($lesson_id && !$quiz_id) {
    $stmt = $pdo->prepare("SELECT id FROM quiz WHERE lesson_id = ?");
    $stmt->execute([$lesson_id]);
    $quiz = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($quiz) {
        $quiz_id = $quiz['id'];
    }
}

// Vérifier que nous avons un quiz_id valide
if (!$quiz_id) {
    header('Location: dashboard.php');
    exit;
}

// Récupérer les informations du quiz et de la leçon
$stmt = $pdo->prepare("
    SELECT q.*, l.titre as lesson_title, l.id as lesson_id,
           c.titre as chapter_title, cf.titre as formation_title
    FROM quiz q
    JOIN lecons l ON q.lesson_id = l.id
    JOIN chapitres c ON l.chapitre_id = c.id
    JOIN cours_formations cf ON c.formation_id = cf.id
    WHERE q.id = ?
");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$quiz) {
    header('Location: dashboard.php');
    exit;
}

// Vérifier les permissions (utilisateur ou instructeur/admin)
$is_instructor = false;
if ($_SESSION['role'] === 'instructeur' || $_SESSION['role'] === 'admin') {
    $is_instructor = true;
} else {
    // Vérifier que l'utilisateur est inscrit au cours
    $stmt = $pdo->prepare("
        SELECT 1 FROM cours_inscriptions 
        WHERE user_id = ? AND cours_id = (
            SELECT cf.id FROM cours_formations cf
            JOIN chapitres c ON c.formation_id = cf.id
            JOIN lecons l ON l.chapitre_id = c.id
            WHERE l.id = ?
        )
    ");
    $stmt->execute([$user_id, $quiz['lesson_id']]);
    if (!$stmt->fetch() && $_SESSION['role'] !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}

// Récupérer les statistiques globales du quiz
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT user_id) as total_participants,
        AVG(score) as average_score,
        MAX(score) as best_score,
        MIN(score) as lowest_score,
        AVG(time_spent) as average_time,
        COUNT(CASE WHEN passed = 1 THEN 1 END) as total_passed,
        COUNT(CASE WHEN passed = 0 THEN 1 END) as total_failed,
        COUNT(*) as total_attempts
    FROM quiz_attempts
    WHERE quiz_id = ? AND status = 'completed'
");
$stmt->execute([$quiz_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les statistiques de l'utilisateur
$user_stats = null;
if (!$is_instructor) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as my_attempts,
            MAX(score) as my_best_score,
            AVG(score) as my_average_score,
            MIN(time_spent) as my_best_time,
            MAX(passed) as has_passed
        FROM quiz_attempts
        WHERE quiz_id = ? AND user_id = ? AND status = 'completed'
    ");
    $stmt->execute([$quiz_id, $user_id]);
    $user_stats = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Récupérer l'historique des tentatives
$history_query = "
    SELECT qa.*, u.name as user_name
    FROM quiz_attempts qa
    JOIN users u ON qa.user_id = u.id
    WHERE qa.quiz_id = ? AND qa.status = 'completed'
";
$params = [$quiz_id];

if (!$is_instructor) {
    $history_query .= " AND qa.user_id = ?";
    $params[] = $user_id;
}

$history_query .= " ORDER BY qa.completed_at DESC LIMIT 10";

$stmt = $pdo->prepare($history_query);
$stmt->execute($params);
$attempts_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les statistiques par question
$stmt = $pdo->prepare("
    SELECT 
        qq.id,
        qq.question,
        qq.type,
        COUNT(qa.id) as total_attempts,
        COUNT(CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(qa.answers, CONCAT('$.', qq.id))) IS NOT NULL THEN 1 END) as answered_count,
        COUNT(CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(qa.answers, CONCAT('$.', qq.id))) = qq.correct_answer THEN 1 END) as correct_count
    FROM quiz_questions qq
    LEFT JOIN quiz_attempts qa ON qa.quiz_id = qq.quiz_id AND qa.status = 'completed'
    WHERE qq.quiz_id = ?
    GROUP BY qq.id
    ORDER BY qq.ordre
");
$stmt->execute([$quiz_id]);
$questions_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculer le taux de réussite par question
foreach ($questions_stats as &$q_stat) {
    $q_stat['success_rate'] = $q_stat['answered_count'] > 0 
        ? round(($q_stat['correct_count'] / $q_stat['answered_count']) * 100, 1) 
        : 0;
}

// Récupérer la distribution des scores
$stmt = $pdo->prepare("
    SELECT 
        CASE 
            WHEN score < 20 THEN '0-19'
            WHEN score < 40 THEN '20-39'
            WHEN score < 60 THEN '40-59'
            WHEN score < 80 THEN '60-79'
            ELSE '80-100'
        END as score_range,
        COUNT(*) as count
    FROM quiz_attempts
    WHERE quiz_id = ? AND status = 'completed'
    GROUP BY score_range
    ORDER BY MIN(score)
");
$stmt->execute([$quiz_id]);
$score_distribution = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques Quiz - <?= htmlspecialchars($quiz['lesson_title']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50">
    <?php include 'includes/header.php'; ?>

    <div class="min-h-screen py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Breadcrumb -->
            <nav class="mb-6">
                <ol class="flex items-center space-x-2 text-sm">
                    <li><a href="dashboard.php" class="text-gray-500 hover:text-gray-700">Dashboard</a></li>
                    <li><span class="text-gray-400">/</span></li>
                    <li><a href="formations.php" class="text-gray-500 hover:text-gray-700">Formations</a></li>
                    <li><span class="text-gray-400">/</span></li>
                    <li><a href="lecon.php?id=<?= $quiz['lesson_id'] ?>" class="text-gray-500 hover:text-gray-700"><?= htmlspecialchars($quiz['lesson_title']) ?></a></li>
                    <li><span class="text-gray-400">/</span></li>
                    <li class="text-gray-900">Statistiques Quiz</li>
                </ol>
            </nav>

            <!-- En-tête -->
            <div class="bg-white rounded-lg shadow-sm mb-6 p-6">
                <div class="flex justify-between items-start">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 mb-2">
                            <i class="fas fa-chart-line mr-3 text-blue-600"></i>
                            Statistiques du Quiz
                        </h1>
                        <p class="text-gray-600">
                            <span class="font-medium"><?= htmlspecialchars($quiz['formation_title']) ?></span> 
                            <i class="fas fa-chevron-right mx-2 text-xs"></i>
                            <span class="font-medium"><?= htmlspecialchars($quiz['chapter_title']) ?></span>
                            <i class="fas fa-chevron-right mx-2 text-xs"></i>
                            <span class="font-medium"><?= htmlspecialchars($quiz['lesson_title']) ?></span>
                        </p>
                    </div>
                    <div class="flex space-x-3">
                        <a href="quiz.php?lesson_id=<?= $quiz['lesson_id'] ?>" 
                           class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-play mr-2"></i>
                            <?= $user_stats && $user_stats['my_attempts'] > 0 ? 'Refaire le quiz' : 'Faire le quiz' ?>
                        </a>
                        <a href="lecon.php?id=<?= $quiz['lesson_id'] ?>" 
                           class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                            <i class="fas fa-book mr-2"></i>
                            Retour à la leçon
                        </a>
                    </div>
                </div>
            </div>

            <!-- Statistiques globales -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow-sm p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Participants</p>
                            <p class="text-2xl font-bold text-gray-900"><?= $stats['total_participants'] ?? 0 ?></p>
                        </div>
                        <div class="p-3 bg-blue-100 rounded-lg">
                            <i class="fas fa-users text-blue-600"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Score moyen</p>
                            <p class="text-2xl font-bold text-gray-900"><?= round($stats['average_score'] ?? 0, 1) ?>%</p>
                        </div>
                        <div class="p-3 bg-green-100 rounded-lg">
                            <i class="fas fa-chart-bar text-green-600"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Taux de réussite</p>
                            <p class="text-2xl font-bold text-gray-900">
                                <?= $stats['total_attempts'] > 0 
                                    ? round(($stats['total_passed'] / $stats['total_attempts']) * 100, 1) 
                                    : 0 ?>%
                            </p>
                        </div>
                        <div class="p-3 bg-purple-100 rounded-lg">
                            <i class="fas fa-trophy text-purple-600"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Temps moyen</p>
                            <p class="text-2xl font-bold text-gray-900">
                                <?= gmdate("i:s", $stats['average_time'] ?? 0) ?>
                            </p>
                        </div>
                        <div class="p-3 bg-yellow-100 rounded-lg">
                            <i class="fas fa-clock text-yellow-600"></i>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($user_stats && !$is_instructor): ?>
            <!-- Mes statistiques personnelles -->
            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg shadow-sm mb-6 p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-user-chart mr-2"></i>
                    Mes Statistiques Personnelles
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4">
                    <div class="bg-white rounded-lg p-3">
                        <p class="text-sm text-gray-600">Tentatives</p>
                        <p class="text-xl font-bold text-gray-900"><?= $user_stats['my_attempts'] ?? 0 ?></p>
                    </div>
                    <div class="bg-white rounded-lg p-3">
                        <p class="text-sm text-gray-600">Meilleur score</p>
                        <p class="text-xl font-bold text-gray-900"><?= round($user_stats['my_best_score'] ?? 0, 1) ?>%</p>
                    </div>
                    <div class="bg-white rounded-lg p-3">
                        <p class="text-sm text-gray-600">Score moyen</p>
                        <p class="text-xl font-bold text-gray-900"><?= round($user_stats['my_average_score'] ?? 0, 1) ?>%</p>
                    </div>
                    <div class="bg-white rounded-lg p-3">
                        <p class="text-sm text-gray-600">Meilleur temps</p>
                        <p class="text-xl font-bold text-gray-900"><?= gmdate("i:s", $user_stats['my_best_time'] ?? 0) ?></p>
                    </div>
                    <div class="bg-white rounded-lg p-3">
                        <p class="text-sm text-gray-600">Statut</p>
                        <p class="text-xl font-bold <?= $user_stats['has_passed'] ? 'text-green-600' : 'text-orange-600' ?>">
                            <?= $user_stats['has_passed'] ? 'Réussi' : 'En cours' ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Graphique de distribution des scores -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">
                        <i class="fas fa-chart-column mr-2"></i>
                        Distribution des Scores
                    </h2>
                    <canvas id="scoreDistributionChart" width="400" height="200"></canvas>
                </div>

                <!-- Graphique de performance par question -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">
                        <i class="fas fa-chart-pie mr-2"></i>
                        Performance par Question
                    </h2>
                    <canvas id="questionPerformanceChart" width="400" height="200"></canvas>
                </div>
            </div>
            <!-- Analyse par question -->
            <div class="bg-white rounded-lg shadow-sm mt-6 p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-list-check mr-2"></i>
                    Analyse Détaillée par Question
                </h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Question</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Réponses</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Taux de réussite</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Difficulté</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($questions_stats as $index => $q_stat): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?= $index + 1 ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <div class="max-w-xs truncate" title="<?= htmlspecialchars($q_stat['question']) ?>">
                                        <?= htmlspecialchars(substr($q_stat['question'], 0, 50)) ?>...
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php
                                    $type_labels = [
                                        'multiple_choice' => 'Choix multiple',
                                        'true_false' => 'Vrai/Faux',
                                        'short_answer' => 'Réponse courte',
                                        'multiple_answers' => 'Réponses multiples'
                                    ];
                                    echo $type_labels[$q_stat['type']] ?? $q_stat['type'];
                                    ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?= $q_stat['answered_count'] ?> / <?= $q_stat['total_attempts'] ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-16 bg-gray-200 rounded-full h-2 mr-2">
                                            <div class="bg-green-600 h-2 rounded-full" style="width: <?= $q_stat['success_rate'] ?>%"></div>
                                        </div>
                                        <span class="text-sm font-medium text-gray-900"><?= $q_stat['success_rate'] ?>%</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    if ($q_stat['success_rate'] >= 70) {
                                        echo '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Facile</span>';
                                    } elseif ($q_stat['success_rate'] >= 40) {
                                        echo '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Moyen</span>';
                                    } else {
                                        echo '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Difficile</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Historique des tentatives -->
            <div class="bg-white rounded-lg shadow-sm mt-6 p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-history mr-2"></i>
                    Historique des Tentatives <?= !$is_instructor ? '(Mes tentatives)' : '(Toutes)' ?>
                </h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <?php if ($is_instructor): ?>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Utilisateur</th>
                                <?php endif; ?>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Score</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Temps</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($attempts_history as $attempt): ?>
                            <tr class="hover:bg-gray-50">
                                <?php if ($is_instructor): ?>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?= htmlspecialchars($attempt['user_name']) ?>
                                </td>
                                <?php endif; ?>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?= date('d/m/Y H:i', strtotime($attempt['completed_at'])) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-lg font-bold <?= $attempt['score'] >= 70 ? 'text-green-600' : ($attempt['score'] >= 50 ? 'text-yellow-600' : 'text-red-600') ?>">
                                        <?= round($attempt['score'], 1) ?>%
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?= gmdate("i:s", $attempt['time_spent']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($attempt['passed']): ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                            <i class="fas fa-check mr-1"></i> Réussi
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                            <i class="fas fa-times mr-1"></i> Échoué
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script>
    // Graphique de distribution des scores
    const scoreDistributionCtx = document.getElementById('scoreDistributionChart').getContext('2d');
    const scoreDistributionData = {
        labels: ['0-19%', '20-39%', '40-59%', '60-79%', '80-100%'],
        datasets: [{
            label: 'Nombre de tentatives',
            data: [
                <?php 
                $ranges = ['0-19', '20-39', '40-59', '60-79', '80-100'];
                $values = [];
                foreach ($ranges as $range) {
                    $found = false;
                    foreach ($score_distribution as $dist) {
                        if ($dist['score_range'] === $range) {
                            $values[] = $dist['count'];
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) $values[] = 0;
                }
                echo implode(',', $values);
                ?>
            ],
            backgroundColor: [
                'rgba(239, 68, 68, 0.5)',
                'rgba(245, 158, 11, 0.5)',
                'rgba(251, 191, 36, 0.5)',
                'rgba(34, 197, 94, 0.5)',
                'rgba(16, 185, 129, 0.5)'
            ],
            borderColor: [
                'rgb(239, 68, 68)',
                'rgb(245, 158, 11)',
                'rgb(251, 191, 36)',
                'rgb(34, 197, 94)',
                'rgb(16, 185, 129)'
            ],
            borderWidth: 1
        }]
    };
    
    new Chart(scoreDistributionCtx, {
        type: 'bar',
        data: scoreDistributionData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                title: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Graphique de performance par question
    const questionPerformanceCtx = document.getElementById('questionPerformanceChart').getContext('2d');
    const questionPerformanceData = {
        labels: [
            <?php
            $labels = [];
            foreach ($questions_stats as $index => $q_stat) {
                $labels[] = "'Question " . ($index + 1) . "'";
            }
            echo implode(',', $labels);
            ?>
        ],
        datasets: [{
            label: 'Taux de réussite (%)',
            data: [
                <?php
                $rates = [];
                foreach ($questions_stats as $q_stat) {
                    $rates[] = $q_stat['success_rate'];
                }
                echo implode(',', $rates);
                ?>
            ],
            backgroundColor: 'rgba(59, 130, 246, 0.5)',
            borderColor: 'rgb(59, 130, 246)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
        }]
    };
    
    new Chart(questionPerformanceCtx, {
        type: 'line',
        data: questionPerformanceData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        callback: function(value) {
                            return value + '%';
                        }
                    }
                }
            }
        }
    });
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
