<?php
session_start();
require_once 'config/database.php';

// Vérifier si l'utilisateur est connecté et est instructeur ou admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

$lesson_id = $_GET['lesson_id'] ?? null;
if (!$lesson_id) {
    header("Location: dashboard.php");
    exit();
}

// Récupérer les détails de la leçon
$stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ?");
$stmt->execute([$lesson_id]);
$lesson = $stmt->fetch();

if (!$lesson) {
    header("Location: dashboard.php");
    exit();
}

// Vérifier ou créer le quiz pour cette leçon
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE lesson_id = ?");
$stmt->execute([$lesson_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    // Créer automatiquement un quiz pour cette leçon
    $stmt = $pdo->prepare("
        INSERT INTO quizzes (lesson_id, title, passing_score, time_limit, max_attempts, randomize_questions, show_answers_after, created_at)
        VALUES (?, ?, 70, 30, 3, 0, 1, NOW())
    ");
    $stmt->execute([$lesson_id, "Quiz - " . $lesson['title']]);
    $quiz_id = $pdo->lastInsertId();
    
    // Récupérer le quiz créé
    $stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
    $stmt->execute([$quiz_id]);
    $quiz = $stmt->fetch();
} else {
    $quiz_id = $quiz['id'];
}

// Récupérer les questions du quiz
$stmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY ordre ASC");
$stmt->execute([$quiz_id]);
$questions = $stmt->fetchAll();

// Décoder les options JSON pour chaque question
foreach ($questions as &$question) {
    $question['options'] = json_decode($question['options'], true) ?? [];
    if ($question['type'] === 'multiple_answers') {
        $question['correct_answer'] = json_decode($question['correct_answer'], true) ?? [];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer le Quiz - <?php echo htmlspecialchars($lesson['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8">
        <!-- En-tête -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex justify-between items-center mb-4">
                <h1 class="text-3xl font-bold text-gray-800">
                    <i class="fas fa-clipboard-question mr-2"></i>
                    Gérer le Quiz
                </h1>
                <a href="lecon.php?id=<?php echo $lesson_id; ?>" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                    <i class="fas fa-arrow-left mr-2"></i>Retour à la leçon
                </a>
            </div>
            <p class="text-gray-600">
                <i class="fas fa-book mr-2"></i>
                Leçon: <strong><?php echo htmlspecialchars($lesson['title']); ?></strong>
            </p>
        </div>

        <!-- Paramètres du quiz -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">
                <i class="fas fa-cog mr-2"></i>Paramètres du Quiz
            </h2>
            <form id="quiz-settings-form" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <input type="hidden" id="quiz-id" value="<?php echo $quiz_id; ?>">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Titre du quiz</label>
                    <input type="text" id="quiz-title" value="<?php echo htmlspecialchars($quiz['title']); ?>" 
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Score de passage (%)</label>
                    <input type="number" id="passing-score" value="<?php echo $quiz['passing_score']; ?>" 
                           min="0" max="100" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Temps limite (minutes)</label>
                    <input type="number" id="time-limit" value="<?php echo $quiz['time_limit']; ?>" 
                           min="0" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tentatives maximales</label>
                    <input type="number" id="max-attempts" value="<?php echo $quiz['max_attempts']; ?>" 
                           min="0" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="flex items-center">
                    <input type="checkbox" id="randomize-questions" <?php echo $quiz['randomize_questions'] ? 'checked' : ''; ?> 
                           class="mr-2 h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <label for="randomize-questions" class="text-sm font-medium text-gray-700">
                        Ordre aléatoire des questions
                    </label>
                </div>
                
                <div class="flex items-center">
                    <input type="checkbox" id="show-answers" <?php echo $quiz['show_answers_after'] ? 'checked' : ''; ?> 
                           class="mr-2 h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <label for="show-answers" class="text-sm font-medium text-gray-700">
                        Afficher les réponses après
                    </label>
                </div>
                
                <div class="md:col-span-2">
                    <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                        <i class="fas fa-save mr-2"></i>Enregistrer les paramètres
                    </button>
                </div>
            </form>
        </div>

        <!-- Ajouter une question -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">
                <i class="fas fa-plus-circle mr-2"></i>Ajouter une Question
            </h2>
            <form id="add-question-form">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Type de question</label>
                    <select id="question-type" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="multiple_choice">Choix multiple</option>
                        <option value="true_false">Vrai/Faux</option>
                        <option value="multiple_answers">Réponses multiples</option>
                        <option value="short_answer">Réponse courte</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Question</label>
                    <textarea id="question-text" rows="3" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" 
                              placeholder="Entrez votre question..."></textarea>
                </div>
                
                <div id="options-container" class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Options</label>
                    <div id="options-list">
                        <div class="option-item mb-2">
                            <input type="text" class="option-input w-full px-3 py-2 border rounded-lg" placeholder="Option 1">
                        </div>
                        <div class="option-item mb-2">
                            <input type="text" class="option-input w-full px-3 py-2 border rounded-lg" placeholder="Option 2">
                        </div>
                    </div>
                    <button type="button" id="add-option" class="text-blue-500 hover:text-blue-700">
                        <i class="fas fa-plus mr-1"></i>Ajouter une option
                    </button>
                </div>
                
                <div id="answer-container" class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Réponse correcte</label>
                    <select id="correct-answer" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="0">Option 1</option>
                        <option value="1">Option 2</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Points</label>
                    <input type="number" id="question-points" value="1" min="1" 
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Explication (optionnelle)</label>
                    <textarea id="question-explanation" rows="2" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" 
                              placeholder="Explication de la réponse correcte..."></textarea>
                </div>
                
                <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600">
                    <i class="fas fa-plus mr-2"></i>Ajouter la question
                </button>
            </form>
        </div>

        <!-- Liste des questions -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold mb-4">
                <i class="fas fa-list mr-2"></i>Questions du Quiz (<?php echo count($questions); ?>)
            </h2>
            
            <?php if (empty($questions)): ?>
                <p class="text-gray-500 text-center py-8">
                    <i class="fas fa-info-circle mr-2"></i>
                    Aucune question n'a encore été ajoutée à ce quiz.
                </p>
            <?php else: ?>
                <div id="questions-list" data-quiz-id="<?php echo $quiz_id; ?>">
                    <?php foreach ($questions as $index => $question): ?>
                        <div class="question-item border rounded-lg p-4 mb-4 hover:shadow-md transition" data-question-id="<?php echo $question['id']; ?>">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <div class="flex items-center mb-2">
                                        <span class="bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded mr-2">
                                            <?php echo $index + 1; ?>
                                        </span>
                                        <span class="bg-gray-100 text-gray-800 text-xs font-medium px-2.5 py-0.5 rounded mr-2">
                                            <?php 
                                            $types = [
                                                'multiple_choice' => 'Choix multiple',
                                                'true_false' => 'Vrai/Faux',
                                                'multiple_answers' => 'Réponses multiples',
                                                'short_answer' => 'Réponse courte'
                                            ];
                                            echo $types[$question['type']] ?? $question['type'];
                                            ?>
                                        </span>
                                        <span class="text-sm text-gray-500"><?php echo $question['points']; ?> point(s)</span>
                                    </div>
                                    
                                    <p class="font-medium mb-2"><?php echo htmlspecialchars($question['question']); ?></p>
                                    
                                    <?php if (!empty($question['options'])): ?>
                                        <ul class="ml-4 mb-2">
                                            <?php foreach ($question['options'] as $i => $option): ?>
                                                <li class="text-sm <?php 
                                                    if ($question['type'] === 'multiple_answers') {
                                                        echo is_array($question['correct_answer']) && in_array($i, $question['correct_answer']) ? 'text-green-600 font-medium' : 'text-gray-600';
                                                    } else {
                                                        echo $i == $question['correct_answer'] ? 'text-green-600 font-medium' : 'text-gray-600';
                                                    }
                                                ?>">
                                                    <?php echo ($i + 1) . '. ' . htmlspecialchars($option); ?>
                                                    <?php 
                                                    if ($question['type'] === 'multiple_answers') {
                                                        if (is_array($question['correct_answer']) && in_array($i, $question['correct_answer'])) {
                                                            echo ' <i class="fas fa-check text-green-600"></i>';
                                                        }
                                                    } else {
                                                        if ($i == $question['correct_answer']) {
                                                            echo ' <i class="fas fa-check text-green-600"></i>';
                                                        }
                                                    }
                                                    ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php elseif ($question['type'] === 'short_answer'): ?>
                                        <p class="text-sm text-green-600 ml-4">
                                            <i class="fas fa-check mr-1"></i>
                                            Réponse: <?php echo htmlspecialchars($question['correct_answer']); ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($question['explanation'])): ?>
                                        <p class="text-sm text-gray-500 italic ml-4">
                                            <i class="fas fa-info-circle mr-1"></i>
                                            <?php echo htmlspecialchars($question['explanation']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="flex items-center space-x-2 ml-4">
                                    <button onclick="editQuestion(<?php echo $question['id']; ?>)" 
                                            class="text-blue-500 hover:text-blue-700" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="deleteQuestion(<?php echo $question['id']; ?>)" 
                                            class="text-red-500 hover:text-red-700" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <span class="cursor-move text-gray-400 hover:text-gray-600" title="Réorganiser">
                                        <i class="fas fa-grip-vertical"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="js/instructor-quiz.js"></script>
</body>
</html>
