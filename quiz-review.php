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
$attempt_id = isset($_GET['attempt_id']) ? intval($_GET['attempt_id']) : null;

if (!$attempt_id) {
    header('Location: dashboard.php');
    exit;
}

// Récupérer les informations de la tentative
$stmt = $pdo->prepare("
    SELECT qa.*, q.id as quiz_id, q.lesson_id, l.titre as lesson_title,
           c.titre as chapter_title, cf.titre as formation_title,
           u.name as user_name
    FROM quiz_attempts qa
    JOIN quiz q ON qa.quiz_id = q.id
    JOIN lecons l ON q.lesson_id = l.id
    JOIN chapitres c ON l.chapitre_id = c.id
    JOIN cours_formations cf ON c.formation_id = cf.id
    JOIN users u ON qa.user_id = u.id
    WHERE qa.id = ? AND qa.status = 'completed'
");
$stmt->execute([$attempt_id]);
$attempt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$attempt) {
    header('Location: dashboard.php');
    exit;
}

// Vérifier les permissions (seul l'utilisateur ou un instructeur/admin peut voir)
if ($attempt['user_id'] != $user_id && $_SESSION['role'] !== 'instructeur' && $_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// Récupérer les questions et réponses
$stmt = $pdo->prepare("
    SELECT * FROM quiz_questions 
    WHERE quiz_id = ? 
    ORDER BY ordre
");
$stmt->execute([$attempt['quiz_id']]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Décoder les réponses de l'utilisateur
$user_answers = json_decode($attempt['answers'], true) ?? [];

// Calculer les statistiques
$total_questions = count($questions);
$correct_answers = 0;
$incorrect_answers = 0;
$unanswered = 0;

foreach ($questions as &$question) {
    $question['options'] = json_decode($question['options'], true) ?? [];
    $question['user_answer'] = $user_answers[$question['id']] ?? null;
    
    // Vérifier si la réponse est correcte
    $question['is_correct'] = false;
    
    if ($question['user_answer'] === null) {
        $unanswered++;
    } else {
        switch ($question['type']) {
            case 'multiple_choice':
            case 'true_false':
                $question['is_correct'] = ($question['user_answer'] == $question['correct_answer']);
                break;
            case 'multiple_answers':
                $correct = json_decode($question['correct_answer'], true) ?? [];
                $user = is_array($question['user_answer']) ? $question['user_answer'] : [];
                sort($correct);
                sort($user);
                $question['is_correct'] = ($correct == $user);
                break;
            case 'short_answer':
                $cleanUser = strtolower(trim($question['user_answer']));
                $cleanCorrect = strtolower(trim($question['correct_answer']));
                $question['is_correct'] = ($cleanUser == $cleanCorrect);
                break;
        }
        
        if ($question['is_correct']) {
            $correct_answers++;
        } else {
            $incorrect_answers++;
        }
    }
}

// Déterminer la couleur selon la formation
$colors = ['blue', 'green', 'purple', 'red', 'yellow', 'indigo'];
$color = $colors[($attempt['quiz_id'] % count($colors))];

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Révision Quiz - <?= htmlspecialchars($attempt['lesson_title']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .correct-answer {
            background-color: #10b981 !important;
            color: white !important;
        }
        .incorrect-answer {
            background-color: #ef4444 !important;
            color: white !important;
        }
        .correct-border {
            border: 2px solid #10b981 !important;
        }
        .incorrect-border {
            border: 2px solid #ef4444 !important;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/header.php'; ?>

    <div class="min-h-screen py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Breadcrumb -->
            <nav class="mb-6">
                <ol class="flex items-center space-x-2 text-sm">
                    <li><a href="dashboard.php" class="text-gray-500 hover:text-gray-700">Dashboard</a></li>
                    <li><span class="text-gray-400">/</span></li>
                    <li><a href="formations.php" class="text-gray-500 hover:text-gray-700">Formations</a></li>
                    <li><span class="text-gray-400">/</span></li>
                    <li><a href="lecon.php?id=<?= $attempt['lesson_id'] ?>" class="text-gray-500 hover:text-gray-700"><?= htmlspecialchars($attempt['lesson_title']) ?></a></li>
                    <li><span class="text-gray-400">/</span></li>
                    <li class="text-gray-900">Révision du Quiz</li>
                </ol>
            </nav>

            <!-- En-tête des résultats -->
            <div class="bg-white rounded-lg shadow-sm mb-6 p-6">
                <div class="text-center">
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">
                        <?php if ($attempt['passed']): ?>
                            <i class="fas fa-trophy text-yellow-500 mr-2"></i>
                            Quiz Réussi !
                        <?php else: ?>
                            <i class="fas fa-redo text-blue-500 mr-2"></i>
                            Quiz Terminé
                        <?php endif; ?>
                    </h1>
                    <p class="text-gray-600 mb-4">
                        <?= htmlspecialchars($attempt['formation_title']) ?> • 
                        <?= htmlspecialchars($attempt['chapter_title']) ?> • 
                        <?= htmlspecialchars($attempt['lesson_title']) ?>
                    </p>
                    
                    <!-- Score principal -->
                    <div class="mb-6">
                        <div class="text-6xl font-bold <?= $attempt['score'] >= 70 ? 'text-green-600' : ($attempt['score'] >= 50 ? 'text-yellow-600' : 'text-red-600') ?>">
                            <?= round($attempt['score'], 1) ?>%
                        </div>
                        <p class="text-gray-600 mt-2">Score obtenu</p>
                    </div>

                    <!-- Statistiques détaillées -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <div class="bg-green-50 rounded-lg p-3">
                            <div class="text-2xl font-bold text-green-600"><?= $correct_answers ?></div>
                            <div class="text-sm text-green-700">Réponses correctes</div>
                        </div>
                        <div class="bg-red-50 rounded-lg p-3">
                            <div class="text-2xl font-bold text-red-600"><?= $incorrect_answers ?></div>
                            <div class="text-sm text-red-700">Réponses incorrectes</div>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <div class="text-2xl font-bold text-gray-600"><?= $unanswered ?></div>
                            <div class="text-sm text-gray-700">Sans réponse</div>
                        </div>
                        <div class="bg-blue-50 rounded-lg p-3">
                            <div class="text-2xl font-bold text-blue-600"><?= gmdate("i:s", $attempt['time_spent']) ?></div>
                            <div class="text-sm text-blue-700">Temps passé</div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-center space-x-4">
                        <a href="quiz.php?lesson_id=<?= $attempt['lesson_id'] ?>" 
                           class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-redo mr-2"></i>
                            Refaire le quiz
                        </a>
                        <a href="quiz-analytics.php?quiz_id=<?= $attempt['quiz_id'] ?>" 
                           class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                            <i class="fas fa-chart-line mr-2"></i>
                            Voir les statistiques
                        </a>
                        <a href="lecon.php?id=<?= $attempt['lesson_id'] ?>" 
                           class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                            <i class="fas fa-book mr-2"></i>
                            Retour à la leçon
                        </a>
                    </div>
                </div>
            </div>

            <!-- Détail des questions et réponses -->
            <div class="space-y-6">
                <?php foreach ($questions as $index => $question): ?>
                <div class="bg-white rounded-lg shadow-sm p-6 <?= $question['is_correct'] ? 'correct-border' : ($question['user_answer'] !== null ? 'incorrect-border' : 'border-2 border-gray-200') ?>">
                    <div class="flex justify-between items-start mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">
                            Question <?= $index + 1 ?>
                        </h3>
                        <div class="flex items-center">
                            <?php if ($question['is_correct']): ?>
                                <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-medium">
                                    <i class="fas fa-check mr-1"></i> Correct
                                </span>
                            <?php elseif ($question['user_answer'] !== null): ?>
                                <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-medium">
                                    <i class="fas fa-times mr-1"></i> Incorrect
                                </span>
                            <?php else: ?>
                                <span class="px-3 py-1 bg-gray-100 text-gray-800 rounded-full text-sm font-medium">
                                    <i class="fas fa-minus mr-1"></i> Non répondu
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <p class="text-gray-700 mb-4"><?= htmlspecialchars($question['question']) ?></p>

                    <?php if ($question['type'] == 'multiple_choice'): ?>
                        <div class="space-y-2">
                            <?php foreach ($question['options'] as $optIndex => $option): ?>
                                <?php
                                $isUserAnswer = ($question['user_answer'] == $optIndex);
                                $isCorrectAnswer = ($question['correct_answer'] == $optIndex);
                                $classes = "p-3 rounded-lg flex items-center ";
                                
                                if ($isCorrectAnswer) {
                                    $classes .= "correct-answer";
                                } elseif ($isUserAnswer && !$isCorrectAnswer) {
                                    $classes .= "incorrect-answer";
                                } else {
                                    $classes .= "bg-gray-50";
                                }
                                ?>
                                <div class="<?= $classes ?>">
                                    <?php if ($isCorrectAnswer): ?>
                                        <i class="fas fa-check-circle mr-2"></i>
                                    <?php elseif ($isUserAnswer && !$isCorrectAnswer): ?>
                                        <i class="fas fa-times-circle mr-2"></i>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($option) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                    <?php elseif ($question['type'] == 'true_false'): ?>
                        <div class="space-y-2">
                            <?php foreach (['true' => 'Vrai', 'false' => 'Faux'] as $value => $label): ?>
                                <?php
                                $isUserAnswer = ($question['user_answer'] == $value);
                                $isCorrectAnswer = ($question['correct_answer'] == $value);
                                $classes = "p-3 rounded-lg flex items-center ";
                                
                                if ($isCorrectAnswer) {
                                    $classes .= "correct-answer";
                                } elseif ($isUserAnswer && !$isCorrectAnswer) {
                                    $classes .= "incorrect-answer";
                                } else {
                                    $classes .= "bg-gray-50";
                                }
                                ?>
                                <div class="<?= $classes ?>">
                                    <?php if ($isCorrectAnswer): ?>
                                        <i class="fas fa-check-circle mr-2"></i>
                                    <?php elseif ($isUserAnswer && !$isCorrectAnswer): ?>
                                        <i class="fas fa-times-circle mr-2"></i>
                                    <?php endif; ?>
                                    <?= $label ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                    <?php elseif ($question['type'] == 'multiple_answers'): ?>
                        <div class="space-y-2">
                            <?php 
                            $correctAnswers = json_decode($question['correct_answer'], true) ?? [];
                            $userAnswers = is_array($question['user_answer']) ? $question['user_answer'] : [];
                            ?>
                            <?php foreach ($question['options'] as $optIndex => $option): ?>
                                <?php
                                $isUserAnswer = in_array($optIndex, $userAnswers);
                                $isCorrectAnswer = in_array($optIndex, $correctAnswers);
                                $classes = "p-3 rounded-lg flex items-center ";
                                
                                if ($isCorrectAnswer && $isUserAnswer) {
                                    $classes .= "correct-answer";
                                } elseif ($isCorrectAnswer && !$isUserAnswer) {
                                    $classes .= "bg-green-100 text-green-800";
                                } elseif ($isUserAnswer && !$isCorrectAnswer) {
                                    $classes .= "incorrect-answer";
                                } else {
                                    $classes .= "bg-gray-50";
                                }
                                ?>
                                <div class="<?= $classes ?>">
                                    <?php if ($isCorrectAnswer): ?>
                                        <i class="fas fa-check-square mr-2"></i>
                                    <?php elseif ($isUserAnswer && !$isCorrectAnswer): ?>
                                        <i class="fas fa-times-circle mr-2"></i>
                                    <?php else: ?>
                                        <i class="far fa-square mr-2"></i>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($option) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                    <?php elseif ($question['type'] == 'short_answer'): ?>
                        <div class="space-y-3">
                            <div class="p-3 rounded-lg <?= $question['is_correct'] ? 'correct-answer' : ($question['user_answer'] !== null ? 'incorrect-answer' : 'bg-gray-50') ?>">
                                <span class="font-medium">Votre réponse :</span>
                                <?= htmlspecialchars($question['user_answer'] ?? 'Pas de réponse') ?>
                            </div>
                            <?php if (!$question['is_correct']): ?>
                            <div class="p-3 rounded-lg correct-answer">
                                <span class="font-medium">Réponse correcte :</span>
                                <?= htmlspecialchars($question['correct_answer']) ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($question['explanation']): ?>
                    <div class="mt-4 p-4 bg-blue-50 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-600 mr-2 mt-1"></i>
                            <div>
                                <div class="font-medium text-blue-900 mb-1">Explication :</div>
                                <div class="text-blue-800"><?= htmlspecialchars($question['explanation']) ?></div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Actions finales -->
            <div class="mt-8 bg-white rounded-lg shadow-sm p-6">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Prochaines étapes</h3>
                        <p class="text-gray-600">
                            <?php if ($attempt['passed']): ?>
                                Félicitations ! Vous pouvez continuer vers la leçon suivante.
                            <?php else: ?>
                                Révisez la leçon et essayez à nouveau pour améliorer votre score.
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="flex space-x-3">
                        <a href="quiz.php?lesson_id=<?= $attempt['lesson_id'] ?>" 
                           class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-redo mr-2"></i>
                            Refaire le quiz
                        </a>
                        <?php if ($attempt['passed']): ?>
                        <a href="formations.php" 
                           class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-arrow-right mr-2"></i>
                            Continuer
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
