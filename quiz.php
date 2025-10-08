<?php
session_start();
require_once 'config/database.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Récupérer l'ID de la leçon depuis l'URL
$lessonId = isset($_GET['lesson_id']) ? intval($_GET['lesson_id']) : 0;

if (!$lessonId) {
    header('Location: dashboard.php');
    exit;
}

// Récupérer les informations de la leçon
$pdo = getConnection();
$stmt = $pdo->prepare("
    SELECT 
        l.id,
        l.titre,
        l.type,
        l.duree_minutes,
        c.titre as chapitre_titre,
        f.titre as formation_titre,
        f.couleur_dominante
    FROM lecons l
    JOIN chapitres c ON l.chapitre_id = c.id
    JOIN formations f ON c.formation_id = f.id
    WHERE l.id = ? AND l.type = 'quiz'
");
$stmt->execute([$lessonId]);
$lesson = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lesson) {
    header('Location: dashboard.php');
    exit;
}

// Vérifier le nombre de tentatives de l'utilisateur
$stmt = $pdo->prepare("
    SELECT COUNT(*) as attempt_count
    FROM quiz_attempts
    WHERE user_id = ? AND lecon_id = ? AND statut = 'termine'
");
$stmt->execute([$_SESSION['user_id'], $lessonId]);
$attemptData = $stmt->fetch(PDO::FETCH_ASSOC);
$attemptCount = intval($attemptData['attempt_count']);

// Récupérer les paramètres du quiz
$stmt = $pdo->prepare("
    SELECT * FROM quiz_settings WHERE lecon_id = ?
");
$stmt->execute([$lessonId]);
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$settings) {
    // Paramètres par défaut
    $settings = [
        'score_min_reussite' => 70,
        'tentatives_max' => 3,
        'temps_limite_minutes' => $lesson['duree_minutes'] ?: 30,
        'melanger_questions' => 1,
        'afficher_resultats' => 1
    ];
}

$maxAttempts = intval($settings['tentatives_max']);
$canTakeQuiz = ($maxAttempts == 0 || $attemptCount < $maxAttempts);

// Obtenir la couleur dominante ou utiliser une couleur par défaut
$couleur = $lesson['couleur_dominante'] ?? '#3B82F6';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($lesson['titre']); ?> - Quiz</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .progress-ring {
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
        }
        .quiz-option {
            transition: all 0.3s ease;
        }
        .quiz-option:hover {
            transform: translateX(5px);
        }
        .quiz-option.selected {
            background: <?php echo $couleur; ?>20;
            border-color: <?php echo $couleur; ?>;
        }
        .quiz-option.correct {
            background: #10b98120;
            border-color: #10b981;
        }
        .quiz-option.incorrect {
            background: #ef444420;
            border-color: #ef4444;
        }
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .pulse {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- En-tête -->
    <header class="bg-white shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <a href="dashboard.php" class="text-gray-500 hover:text-gray-700 mr-4">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div>
                        <h1 class="text-xl font-bold text-gray-900">
                            <?php echo htmlspecialchars($lesson['titre']); ?>
                        </h1>
                        <p class="text-sm text-gray-500">
                            <?php echo htmlspecialchars($lesson['formation_titre']); ?> • 
                            <?php echo htmlspecialchars($lesson['chapitre_titre']); ?>
                        </p>
                    </div>
                </div>
                
                <!-- Timer -->
                <div id="timer" class="hidden">
                    <div class="flex items-center space-x-2 text-lg">
                        <i class="fas fa-clock text-gray-400"></i>
                        <span id="timerDisplay" class="font-mono font-semibold">00:00</span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Contenu principal -->
    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <?php if (!$canTakeQuiz): ?>
        <!-- Message si nombre max de tentatives atteint -->
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6 text-center">
            <i class="fas fa-exclamation-triangle text-yellow-500 text-4xl mb-4"></i>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">
                Nombre maximum de tentatives atteint
            </h2>
            <p class="text-gray-600 mb-4">
                Vous avez déjà effectué <?php echo $attemptCount; ?> tentative(s) sur <?php echo $maxAttempts; ?> autorisée(s).
            </p>
            <a href="dashboard.php" class="inline-flex items-center px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>
                Retour au tableau de bord
            </a>
        </div>
        <?php else: ?>
        
        <!-- État initial : Instructions du quiz -->
        <div id="quizIntro" class="bg-white rounded-lg shadow-sm p-8">
            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 rounded-full flex items-center justify-center" style="background: <?php echo $couleur; ?>20;">
                    <i class="fas fa-clipboard-question text-3xl" style="color: <?php echo $couleur; ?>;"></i>
                </div>
                
                <h2 class="text-2xl font-bold text-gray-900 mb-4">
                    Prêt à commencer le quiz ?
                </h2>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8 max-w-2xl mx-auto">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <i class="fas fa-question-circle text-2xl mb-2" style="color: <?php echo $couleur; ?>;"></i>
                        <p class="text-sm text-gray-600">Questions</p>
                        <p class="text-xl font-semibold" id="questionCount">-</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <i class="fas fa-clock text-2xl mb-2" style="color: <?php echo $couleur; ?>;"></i>
                        <p class="text-sm text-gray-600">Durée</p>
                        <p class="text-xl font-semibold"><?php echo $settings['temps_limite_minutes']; ?> min</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <i class="fas fa-trophy text-2xl mb-2" style="color: <?php echo $couleur; ?>;"></i>
                        <p class="text-sm text-gray-600">Score minimum</p>
                        <p class="text-xl font-semibold"><?php echo $settings['score_min_reussite']; ?>%</p>
                    </div>
                </div>
                
                <?php if ($attemptCount > 0): ?>
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6 max-w-2xl mx-auto">
                    <p class="text-sm text-blue-800">
                        <i class="fas fa-info-circle mr-2"></i>
                        Tentative <?php echo $attemptCount + 1; ?> sur <?php echo $maxAttempts ?: '∞'; ?>
                    </p>
                </div>
                <?php endif; ?>
                
                <div class="flex justify-center space-x-4">
                    <button onclick="startQuiz()" class="px-6 py-3 text-white font-semibold rounded-lg hover:opacity-90 transition" style="background: <?php echo $couleur; ?>;">
                        <i class="fas fa-play mr-2"></i>
                        Commencer le quiz
                    </button>
                    <a href="dashboard.php" class="px-6 py-3 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition">
                        <i class="fas fa-times mr-2"></i>
                        Annuler
                    </a>
                </div>
            </div>
        </div>
        
        <!-- État quiz : Questions -->
        <div id="quizContent" class="hidden">
            <!-- Barre de progression -->
            <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm text-gray-600">Progression</span>
                    <span class="text-sm font-semibold text-gray-900">
                        Question <span id="currentQuestion">1</span> sur <span id="totalQuestions">10</span>
                    </span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div id="progressBar" class="h-2 rounded-full transition-all duration-300" style="background: <?php echo $couleur; ?>; width: 0%;"></div>
                </div>
            </div>
            
            <!-- Question -->
            <div class="bg-white rounded-lg shadow-sm p-8">
                <div class="mb-6">
                    <div class="flex items-start justify-between mb-4">
                        <h3 id="questionText" class="text-xl font-semibold text-gray-900">
                            <!-- Question sera chargée ici -->
                        </h3>
                        <span id="questionPoints" class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-800">
                            <!-- Points seront affichés ici -->
                        </span>
                    </div>
                </div>
                
                <!-- Options de réponse -->
                <div id="answerOptions" class="space-y-3">
                    <!-- Les options seront chargées dynamiquement -->
                </div>
                
                <!-- Navigation -->
                <div class="flex justify-between items-center mt-8 pt-6 border-t">
                    <button id="prevBtn" onclick="previousQuestion()" class="px-4 py-2 text-gray-600 hover:text-gray-900 disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                        <i class="fas fa-chevron-left mr-2"></i>
                        Précédent
                    </button>
                    
                    <div class="flex space-x-2">
                        <button id="skipBtn" onclick="skipQuestion()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                            Passer
                        </button>
                        <button id="nextBtn" onclick="nextQuestion()" class="px-4 py-2 text-white rounded-lg hover:opacity-90 transition" style="background: <?php echo $couleur; ?>;">
                            Suivant
                            <i class="fas fa-chevron-right ml-2"></i>
                        </button>
                        <button id="submitBtn" onclick="submitQuiz()" class="hidden px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-check mr-2"></i>
                            Terminer le quiz
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Indicateur de questions répondues -->
            <div class="mt-6 bg-white rounded-lg shadow-sm p-4">
                <p class="text-sm text-gray-600 mb-3">Questions répondues :</p>
                <div id="questionIndicators" class="flex flex-wrap gap-2">
                    <!-- Indicateurs seront générés dynamiquement -->
                </div>
            </div>
        </div>
        
        <!-- État résultats -->
        <div id="quizResults" class="hidden">
            <!-- Les résultats seront affichés ici après soumission -->
        </div>
        
        <?php endif; ?>
    </main>

    <!-- JavaScript dans un fichier séparé -->
    <script src="/assets/js/quiz.js"></script>
</body>
</html>
