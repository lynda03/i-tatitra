<?php
session_start();
require_once 'config/database.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

$question_id = $_GET['id'] ?? null;

if (!$question_id) {
    header("Location: dashboard.php");
    exit();
}

// Récupérer la question avec les informations du quiz et du cours
$stmt = $pdo->prepare("
    SELECT qq.*, q.lesson_id, l.title as lesson_title, l.course_id, c.instructor_id, c.title as course_title
    FROM quiz_questions qq
    JOIN quizzes q ON qq.quiz_id = q.id
    JOIN lessons l ON q.lesson_id = l.id
    JOIN courses c ON l.course_id = c.id
    WHERE qq.id = ?
");
$stmt->execute([$question_id]);
$question = $stmt->fetch();

if (!$question) {
    header("Location: dashboard.php");
    exit();
}

// Vérifier les permissions
if ($_SESSION['role'] !== 'admin' && $question['instructor_id'] != $_SESSION['user_id']) {
    header("Location: dashboard.php");
    exit();
}

// Décoder les données JSON
$question['options'] = json_decode($question['options'], true) ?? [];
if ($question['type'] === 'multiple_answers') {
    $question['correct_answer'] = json_decode($question['correct_answer'], true) ?? [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier la Question</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8 max-w-3xl">
        <!-- En-tête -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex justify-between items-center mb-4">
                <h1 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-edit mr-2"></i>
                    Modifier la Question
                </h1>
                <a href="instructor-quiz.php?lesson_id=<?php echo $question['lesson_id']; ?>" 
                   class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                    <i class="fas fa-arrow-left mr-2"></i>Retour au quiz
                </a>
            </div>
            <p class="text-gray-600">
                <i class="fas fa-book mr-2"></i>
                Cours: <strong><?php echo htmlspecialchars($question['course_title']); ?></strong> | 
                Leçon: <strong><?php echo htmlspecialchars($question['lesson_title']); ?></strong>
            </p>
        </div>

        <!-- Formulaire d'édition -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <form id="edit-question-form">
                <input type="hidden" id="question-id" value="<?php echo $question_id; ?>">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Type de question</label>
                    <select id="question-type" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" disabled>
                        <option value="multiple_choice" <?php echo $question['type'] === 'multiple_choice' ? 'selected' : ''; ?>>Choix multiple</option>
                        <option value="true_false" <?php echo $question['type'] === 'true_false' ? 'selected' : ''; ?>>Vrai/Faux</option>
                        <option value="multiple_answers" <?php echo $question['type'] === 'multiple_answers' ? 'selected' : ''; ?>>Réponses multiples</option>
                        <option value="short_answer" <?php echo $question['type'] === 'short_answer' ? 'selected' : ''; ?>>Réponse courte</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Le type de question ne peut pas être modifié</p>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Question</label>
                    <textarea id="question-text" rows="3" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($question['question']); ?></textarea>
                </div>
                
                <?php if ($question['type'] === 'multiple_choice' || $question['type'] === 'multiple_answers'): ?>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Options</label>
                        <div id="options-list">
                            <?php foreach ($question['options'] as $index => $option): ?>
                                <div class="option-item mb-2">
                                    <div class="flex items-center">
                                        <input type="text" class="option-input w-full px-3 py-2 border rounded-lg" 
                                               value="<?php echo htmlspecialchars($option); ?>" 
                                               placeholder="Option <?php echo $index + 1; ?>">
                                        <?php if (count($question['options']) > 2): ?>
                                            <button type="button" class="ml-2 text-red-500 hover:text-red-700" onclick="removeOption(this)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" id="add-option" class="text-blue-500 hover:text-blue-700">
                            <i class="fas fa-plus mr-1"></i>Ajouter une option
                        </button>
                    </div>
                    
                    <div class="mb-4">
                        <?php if ($question['type'] === 'multiple_answers'): ?>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Réponses correctes</label>
                            <div class="space-y-2" id="correct-answers">
                                <?php foreach ($question['options'] as $index => $option): ?>
                                    <label class="flex items-center">
                                        <input type="checkbox" value="<?php echo $index; ?>" 
                                               class="correct-answer-checkbox mr-2"
                                               <?php echo in_array($index, $question['correct_answer']) ? 'checked' : ''; ?>>
                                        <span>Option <?php echo $index + 1; ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Réponse correcte</label>
                            <select id="correct-answer" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <?php foreach ($question['options'] as $index => $option): ?>
                                    <option value="<?php echo $index; ?>" 
                                            <?php echo $index == $question['correct_answer'] ? 'selected' : ''; ?>>
                                        Option <?php echo $index + 1; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    
                <?php elseif ($question['type'] === 'true_false'): ?>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Réponse correcte</label>
                        <select id="correct-answer" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="true" <?php echo $question['correct_answer'] === 'true' ? 'selected' : ''; ?>>Vrai</option>
                            <option value="false" <?php echo $question['correct_answer'] === 'false' ? 'selected' : ''; ?>>Faux</option>
                        </select>
                    </div>
                    
                <?php elseif ($question['type'] === 'short_answer'): ?>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Réponse correcte</label>
                        <input type="text" id="correct-answer" 
                               value="<?php echo htmlspecialchars($question['correct_answer']); ?>"
                               class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                <?php endif; ?>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Points</label>
                    <input type="number" id="question-points" value="<?php echo $question['points']; ?>" min="1" 
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Explication (optionnelle)</label>
                    <textarea id="question-explanation" rows="3" 
                              class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($question['explanation'] ?? ''); ?></textarea>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <a href="instructor-quiz.php?lesson_id=<?php echo $question['lesson_id']; ?>" 
                       class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                        Annuler
                    </a>
                    <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                        <i class="fas fa-save mr-2"></i>Enregistrer les modifications
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Ajouter une option
        document.getElementById('add-option')?.addEventListener('click', function() {
            const optionsList = document.getElementById('options-list');
            const optionCount = optionsList.querySelectorAll('.option-item').length;
            
            const newOption = document.createElement('div');
            newOption.className = 'option-item mb-2';
            newOption.innerHTML = `
                <div class="flex items-center">
                    <input type="text" class="option-input w-full px-3 py-2 border rounded-lg" placeholder="Option ${optionCount + 1}">
                    <button type="button" class="ml-2 text-red-500 hover:text-red-700" onclick="removeOption(this)">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
            
            optionsList.appendChild(newOption);
            updateCorrectAnswerOptions();
        });

        // Supprimer une option
        function removeOption(button) {
            if (document.querySelectorAll('.option-item').length > 2) {
                button.closest('.option-item').remove();
                updateCorrectAnswerOptions();
            }
        }

        // Mettre à jour les options de réponse correcte
        function updateCorrectAnswerOptions() {
            const type = document.getElementById('question-type').value;
            const options = document.querySelectorAll('.option-input');
            
            if (type === 'multiple_answers') {
                const container = document.getElementById('correct-answers');
                if (container) {
                    container.innerHTML = '';
                    options.forEach((option, index) => {
                        const label = document.createElement('label');
                        label.className = 'flex items-center';
                        label.innerHTML = `
                            <input type="checkbox" value="${index}" class="correct-answer-checkbox mr-2">
                            <span>Option ${index + 1}</span>
                        `;
                        container.appendChild(label);
                    });
                }
            } else if (type === 'multiple_choice') {
                const select = document.getElementById('correct-answer');
                if (select) {
                    const currentValue = select.value;
                    select.innerHTML = '';
                    options.forEach((option, index) => {
                        const optionEl = document.createElement('option');
                        optionEl.value = index;
                        optionEl.textContent = `Option ${index + 1}`;
                        if (index == currentValue) optionEl.selected = true;
                        select.appendChild(optionEl);
                    });
                }
            }
        }

        // Soumission du formulaire
        document.getElementById('edit-question-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const questionId = document.getElementById('question-id').value;
            const type = document.getElementById('question-type').value;
            const questionText = document.getElementById('question-text').value;
            const points = document.getElementById('question-points').value;
            const explanation = document.getElementById('question-explanation').value;
            
            let options = [];
            let correctAnswer = null;
            
            if (type === 'multiple_choice' || type === 'multiple_answers') {
                options = Array.from(document.querySelectorAll('.option-input')).map(input => input.value);
                
                if (type === 'multiple_answers') {
                    correctAnswer = Array.from(document.querySelectorAll('.correct-answer-checkbox:checked'))
                        .map(cb => parseInt(cb.value));
                } else {
                    correctAnswer = document.getElementById('correct-answer').value;
                }
            } else if (type === 'true_false' || type === 'short_answer') {
                correctAnswer = document.getElementById('correct-answer').value;
            }
            
            const data = {
                question: questionText,
                options: options,
                correct_answer: correctAnswer,
                points: points,
                explanation: explanation
            };
            
            try {
                const response = await fetch(`/api/quiz/update-question.php?question_id=${questionId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                if (result.success) {
                    // Afficher une notification de succès
                    const notification = document.createElement('div');
                    notification.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg z-50';
                    notification.textContent = 'Question mise à jour avec succès';
                    document.body.appendChild(notification);
                    
                    setTimeout(() => {
                        window.location.href = `instructor-quiz.php?lesson_id=<?php echo $question['lesson_id']; ?>`;
                    }, 1500);
                } else {
                    alert(result.message || 'Erreur lors de la mise à jour');
                }
            } catch (error) {
                alert('Erreur réseau');
            }
        });
    </script>
</body>
</html>
