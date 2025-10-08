<?php
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';

// Vérifier si l'utilisateur est connecté, sinon simuler une connexion pour le développement
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Jean Instructeur';
    $_SESSION['role'] = 'instructeur';
}

$userId = $_SESSION['user_id'];
$pageTitle = 'Créer un Quiz - I-Tatitra';
$showNavigation = true;

// Fonction helper pour échapper les sorties HTML
function escapeOutput($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$db = Database::getInstance();

// Récupérer les cours de l'instructeur
try {
    $sql = "SELECT id, titre FROM cours WHERE instructeur_id = ? ORDER BY titre";
    $stmt = $db->query($sql, [$userId]);
    $courses = $stmt->fetchAll();
} catch (Exception $e) {
    $courses = [];
    error_log("Erreur récupération cours: " . $e->getMessage());
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create_quiz') {
        $courseId = intval($_POST['course_id']);
        $title = htmlspecialchars($_POST['title'], ENT_QUOTES, 'UTF-8');
        $description = htmlspecialchars($_POST['description'], ENT_QUOTES, 'UTF-8');
        $duration = intval($_POST['duration']);
        $passingScore = intval($_POST['passing_score']);
        $maxAttempts = intval($_POST['max_attempts']);
        $shuffleQuestions = isset($_POST['shuffle_questions']) ? 1 : 0;
        $showResults = isset($_POST['show_results']) ? 1 : 0;
        
        try {
            // Créer le quiz
            $sql = "INSERT INTO quizzes (cours_id, titre, description, duree_minutes, note_passage, 
                    tentatives_max, melanger_questions, afficher_resultats, cree_par, date_creation) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $db->query($sql, [$courseId, $title, $description, $duration, $passingScore, 
                                     $maxAttempts, $shuffleQuestions, $showResults, $userId]);
            
            $quizId = $db->lastInsertId();
            
            // Ajouter les questions
            $questions = json_decode($_POST['questions'], true);
            foreach ($questions as $index => $question) {
                $sql = "INSERT INTO quiz_questions (quiz_id, question, type, points, ordre) 
                        VALUES (?, ?, ?, ?, ?)";
                $stmt = $db->query($sql, [$quizId, $question['text'], $question['type'], 
                                         $question['points'], $index + 1]);
                
                $questionId = $db->lastInsertId();
                
                // Ajouter les options de réponse
                foreach ($question['options'] as $optIndex => $option) {
                    $sql = "INSERT INTO quiz_options (question_id, option_text, is_correct, ordre) 
                            VALUES (?, ?, ?, ?)";
                    $isCorrect = in_array($optIndex, $question['correct']) ? 1 : 0;
                    $stmt = $db->query($sql, [$questionId, $option, $isCorrect, $optIndex + 1]);
                }
            }
            
            $_SESSION['success'] = "Quiz créé avec succès!";
            header("Location: manage-exams.php");
            exit();
            
        } catch (Exception $e) {
            $_SESSION['error'] = "Erreur lors de la création du quiz.";
            error_log("Erreur création quiz: " . $e->getMessage());
        }
    }
}

include '../views/layouts/header.php';
?>

<style>
    .question-card {
        transition: all 0.3s ease;
    }
    .question-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    .drag-handle {
        cursor: move;
    }
    .dragging {
        opacity: 0.5;
    }
    .option-input {
        transition: all 0.2s;
    }
    .option-input.correct {
        background-color: #d1fae5;
        border-color: #10b981;
    }
</style>

<main class="bg-gradient-to-b from-indigo-50 to-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- En-tête -->
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Créer un Quiz</h1>
                    <p class="text-gray-600 mt-2">Créez des quiz interactifs pour évaluer vos étudiants</p>
                </div>
                <a href="manage-exams.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Retour
                </a>
            </div>
        </div>

        <form id="quizForm" method="POST" onsubmit="return validateQuizForm()">
            <input type="hidden" name="action" value="create_quiz">
            <input type="hidden" name="questions" id="questionsData">
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Panneau de configuration -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-xl shadow-sm p-6 sticky top-4">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">Configuration du Quiz</h2>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Cours</label>
                                <select name="course_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="">Sélectionner un cours</option>
                                    <?php foreach ($courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>">
                                        <?php echo htmlspecialchars($course['titre'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Titre du quiz</label>
                                <input type="text" name="title" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                                <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Durée (min)</label>
                                    <input type="number" name="duration" value="30" min="5" max="180" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Note de passage</label>
                                    <div class="relative">
                                        <input type="number" name="passing_score" value="50" min="0" max="100" required class="w-full px-3 py-2 pr-8 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        <span class="absolute right-3 top-2.5 text-gray-500">%</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Tentatives maximum</label>
                                <input type="number" name="max_attempts" value="3" min="1" max="10" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>
                            
                            <div class="space-y-2">
                                <label class="flex items-center">
                                    <input type="checkbox" name="shuffle_questions" class="mr-2 rounded text-indigo-600">
                                    <span class="text-sm text-gray-700">Mélanger les questions</span>
                                </label>
                                
                                <label class="flex items-center">
                                    <input type="checkbox" name="show_results" checked class="mr-2 rounded text-indigo-600">
                                    <span class="text-sm text-gray-700">Afficher les résultats</span>
                                </label>
                            </div>
                            
                            <!-- Statistiques -->
                            <div class="pt-4 border-t border-gray-200">
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Questions</span>
                                    <span id="totalQuestions" class="font-semibold">0</span>
                                </div>
                                <div class="flex justify-between text-sm mt-2">
                                    <span class="text-gray-600">Points total</span>
                                    <span id="totalPoints" class="font-semibold">0</span>
                                </div>
                            </div>
                            
                            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition">
                                <i class="fas fa-save mr-2"></i>Enregistrer le Quiz
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Zone des questions -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-xl shadow-sm p-6 mb-4">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-lg font-semibold text-gray-900">Questions</h2>
                            <button type="button" onclick="addQuestion()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                                <i class="fas fa-plus mr-2"></i>Ajouter une question
                            </button>
                        </div>
                        
                        <div id="questionsContainer" class="space-y-4">
                            <!-- Les questions seront ajoutées ici dynamiquement -->
                        </div>
                        
                        <div id="emptyState" class="text-center py-12">
                            <i class="fas fa-question-circle text-6xl text-gray-300 mb-4"></i>
                            <p class="text-gray-500">Aucune question ajoutée</p>
                            <p class="text-sm text-gray-400 mt-2">Cliquez sur "Ajouter une question" pour commencer</p>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</main>

<!-- Template de question -->
<template id="questionTemplate">
    <div class="question-card bg-gray-50 rounded-lg p-4 border border-gray-200" data-question-index="">
        <div class="flex items-start justify-between mb-3">
            <div class="flex items-center">
                <span class="drag-handle text-gray-400 mr-3 cursor-move">
                    <i class="fas fa-grip-vertical"></i>
                </span>
                <span class="question-number font-semibold text-gray-700">Question 1</span>
            </div>
            <div class="flex items-center space-x-2">
                <select class="question-type px-2 py-1 text-sm border border-gray-300 rounded" onchange="changeQuestionType(this)">
                    <option value="single">Choix unique</option>
                    <option value="multiple">Choix multiple</option>
                    <option value="true_false">Vrai/Faux</option>
                </select>
                <input type="number" class="question-points w-16 px-2 py-1 text-sm border border-gray-300 rounded" value="1" min="1" max="10" placeholder="Points">
                <button type="button" onclick="removeQuestion(this)" class="text-red-600 hover:text-red-800">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
        
        <div class="mb-3">
            <input type="text" class="question-text w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Entrez votre question...">
        </div>
        
        <div class="options-container space-y-2">
            <!-- Les options seront ajoutées ici -->
        </div>
        
        <button type="button" onclick="addOption(this)" class="add-option-btn mt-3 text-sm text-indigo-600 hover:text-indigo-800">
            <i class="fas fa-plus mr-1"></i>Ajouter une option
        </button>
    </div>
</template>

<script>
let questions = [];
let questionIdCounter = 0;

function addQuestion() {
    const container = document.getElementById('questionsContainer');
    const template = document.getElementById('questionTemplate');
    const questionCard = template.content.cloneNode(true);
    
    const questionDiv = questionCard.querySelector('.question-card');
    questionDiv.dataset.questionIndex = questionIdCounter;
    
    // Mettre à jour le numéro de question
    updateQuestionNumbers();
    
    // Ajouter les options par défaut
    container.appendChild(questionCard);
    const newQuestion = container.lastElementChild;
    
    // Ajouter 4 options par défaut pour choix unique/multiple
    for (let i = 0; i < 4; i++) {
        addOption(newQuestion.querySelector('.add-option-btn'), false);
    }
    
    questionIdCounter++;
    updateEmptyState();
    updateStatistics();
}

function addOption(button, animate = true) {
    const questionCard = button.closest('.question-card');
    const container = questionCard.querySelector('.options-container');
    const type = questionCard.querySelector('.question-type').value;
    
    if (type === 'true_false') {
        // Pour Vrai/Faux, on a seulement 2 options
        container.innerHTML = `
            <div class="flex items-center space-x-2">
                <input type="radio" name="q${questionCard.dataset.questionIndex}" class="option-checkbox">
                <input type="text" class="option-input flex-1 px-3 py-1 border border-gray-300 rounded" value="Vrai" readonly>
            </div>
            <div class="flex items-center space-x-2">
                <input type="radio" name="q${questionCard.dataset.questionIndex}" class="option-checkbox">
                <input type="text" class="option-input flex-1 px-3 py-1 border border-gray-300 rounded" value="Faux" readonly>
            </div>
        `;
        button.style.display = 'none';
    } else {
        const optionDiv = document.createElement('div');
        optionDiv.className = 'flex items-center space-x-2';
        if (animate) optionDiv.style.animation = 'slideIn 0.3s ease';
        
        const inputType = type === 'single' ? 'radio' : 'checkbox';
        const inputName = type === 'single' ? `q${questionCard.dataset.questionIndex}` : '';
        
        optionDiv.innerHTML = `
            <input type="${inputType}" name="${inputName}" class="option-checkbox" onchange="markCorrect(this)">
            <input type="text" class="option-input flex-1 px-3 py-1 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Option de réponse...">
            <button type="button" onclick="removeOption(this)" class="text-red-600 hover:text-red-800">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        container.appendChild(optionDiv);
    }
}

function removeOption(button) {
    button.closest('div').remove();
    updateStatistics();
}

function removeQuestion(button) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette question?')) {
        button.closest('.question-card').remove();
        updateQuestionNumbers();
        updateEmptyState();
        updateStatistics();
    }
}

function changeQuestionType(select) {
    const questionCard = select.closest('.question-card');
    const container = questionCard.querySelector('.options-container');
    const addBtn = questionCard.querySelector('.add-option-btn');
    
    if (select.value === 'true_false') {
        // Remplacer par options Vrai/Faux
        container.innerHTML = '';
        addOption(addBtn, false);
    } else {
        // Réinitialiser avec 4 options
        container.innerHTML = '';
        addBtn.style.display = 'block';
        for (let i = 0; i < 4; i++) {
            addOption(addBtn, false);
        }
    }
}

function markCorrect(checkbox) {
    const optionDiv = checkbox.closest('div');
    const input = optionDiv.querySelector('.option-input');
    
    if (checkbox.checked) {
        input.classList.add('correct');
    } else {
        input.classList.remove('correct');
    }
}

function updateQuestionNumbers() {
    const questions = document.querySelectorAll('.question-card');
    questions.forEach((q, index) => {
        q.querySelector('.question-number').textContent = `Question ${index + 1}`;
    });
}

function updateEmptyState() {
    const container = document.getElementById('questionsContainer');
    const emptyState = document.getElementById('emptyState');
    
    if (container.children.length === 0) {
        emptyState.style.display = 'block';
    } else {
        emptyState.style.display = 'none';
    }
}

function updateStatistics() {
    const questions = document.querySelectorAll('.question-card');
    let totalPoints = 0;
    
    questions.forEach(q => {
        const points = parseInt(q.querySelector('.question-points').value) || 0;
        totalPoints += points;
    });
    
    document.getElementById('totalQuestions').textContent = questions.length;
    document.getElementById('totalPoints').textContent = totalPoints;
}

function validateQuizForm() {
    const questions = document.querySelectorAll('.question-card');
    
    if (questions.length === 0) {
        alert('Veuillez ajouter au moins une question');
        return false;
    }
    
    let questionsData = [];
    let isValid = true;
    
    questions.forEach((q, index) => {
        const text = q.querySelector('.question-text').value.trim();
        const type = q.querySelector('.question-type').value;
        const points = parseInt(q.querySelector('.question-points').value) || 1;
        
        if (!text) {
            alert(`Veuillez entrer le texte pour la question ${index + 1}`);
            isValid = false;
            return;
        }
        
        const options = [];
        const correct = [];
        
        q.querySelectorAll('.options-container > div').forEach((opt, optIndex) => {
            const optionText = opt.querySelector('.option-input').value.trim();
            const isCorrect = opt.querySelector('.option-checkbox').checked;
            
            if (optionText) {
                options.push(optionText);
                if (isCorrect) {
                    correct.push(optIndex);
                }
            }
        });
        
        if (options.length < 2) {
            alert(`La question ${index + 1} doit avoir au moins 2 options`);
            isValid = false;
            return;
        }
        
        if (correct.length === 0) {
            alert(`Veuillez marquer au moins une réponse correcte pour la question ${index + 1}`);
            isValid = false;
            return;
        }
        
        questionsData.push({
            text: text,
            type: type,
            points: points,
            options: options,
            correct: correct
        });
    });
    
    if (isValid) {
        document.getElementById('questionsData').value = JSON.stringify(questionsData);
        return true;
    }
    
    return false;
}

// Animation CSS
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(style);

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    // Ajouter une question par défaut
    addQuestion();
});
</script>

<?php include '../views/layouts/footer.php'; ?>