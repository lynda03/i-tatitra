<?php
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'controllers/CoursController.php';
require_once 'utils/Security.php';

SessionManager::start();
SessionManager::requireAuth();

$coursController = new CoursController();
$userId = SessionManager::getUserId();

// Récupérer les questions de révision
$questionsResult = $coursController->getQuestionsRevision(20);
$questions = $questionsResult['success'] ? $questionsResult['data'] : [];

$pageTitle = 'Révisions ciblées - I-Tatitra';
?>

<?php include 'views/layouts/header.php'; ?>

<main class="flex-1 bg-slate-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Révisions ciblées</h1>
                    <p class="text-slate-600 mt-2">Révisez vos points faibles et consolidez vos acquis</p>
                </div>
                
                <a href="dashboard.php" class="btn-outline">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Retour au tableau de bord
                </a>
            </div>
            
            <!-- Types de révision -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="card hover:shadow-xl transition-all duration-300 hover:-translate-y-1 cursor-pointer" onclick="startRevision('erreurs')">
                    <div class="text-center">
                        <div class="w-16 h-16 bg-gradient-to-br from-red-500 to-red-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-2">Questions ratées</h3>
                        <p class="text-slate-600 text-sm mb-4">Révisez les questions où vous avez fait des erreurs</p>
                        <div class="text-2xl font-bold text-red-600">12</div>
                        <div class="text-sm text-slate-500">questions à revoir</div>
                    </div>
                </div>
                
                <div class="card hover:shadow-xl transition-all duration-300 hover:-translate-y-1 cursor-pointer" onclick="startRevision('difficiles')">
                    <div class="text-center">
                        <div class="w-16 h-16 bg-gradient-to-br from-accent-500 to-accent-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-2">Questions difficiles</h3>
                        <p class="text-slate-600 text-sm mb-4">Entraînez-vous sur les questions les plus complexes</p>
                        <div class="text-2xl font-bold text-accent-600">25</div>
                        <div class="text-sm text-slate-500">questions difficiles</div>
                    </div>
                </div>
                
                <div class="card hover:shadow-xl transition-all duration-300 hover:-translate-y-1 cursor-pointer" onclick="startRevision('aleatoire')">
                    <div class="text-center">
                        <div class="w-16 h-16 bg-gradient-to-br from-secondary-500 to-secondary-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-2">Révision générale</h3>
                        <p class="text-slate-600 text-sm mb-4">Questions aléatoires pour un entraînement complet</p>
                        <div class="text-2xl font-bold text-secondary-600">∞</div>
                        <div class="text-sm text-slate-500">questions variées</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Interface de révision -->
        <div id="revision-interface" class="hidden">
            <!-- Progression -->
            <div class="bg-white border-b border-slate-200 sticky top-16 z-40 px-6 py-4 mb-6 rounded-xl shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Révision en cours</h2>
                        <p class="text-sm text-slate-600">Question <span id="current-q">1</span> sur <span id="total-q">20</span></p>
                    </div>
                    
                    <div class="flex items-center space-x-4">
                        <div class="text-sm text-slate-600">
                            Score : <span id="score" class="font-bold text-secondary-600">0/0</span>
                        </div>
                        <div class="w-32">
                            <div class="progress-bar">
                                <div id="revision-progress" class="progress-fill" style="width: 5%"></div>
                            </div>
                        </div>
                        <button onclick="stopRevision()" class="btn-outline text-sm">
                            Arrêter
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Question -->
            <div class="card mb-6">
                <div class="mb-6">
                    <div class="flex items-center justify-between mb-4">
                        <span id="question-badge" class="badge badge-primary">Question 1</span>
                        <span id="question-theme" class="text-sm text-slate-500">Signalisation</span>
                    </div>
                    
                    <h3 id="question-text" class="text-xl font-semibold text-slate-900 mb-4">
                        Chargement de la question...
                    </h3>
                    
                    <!-- Zone d'image (si nécessaire) -->
                    <div id="question-image" class="bg-slate-100 rounded-lg p-8 mb-6 text-center hidden">
                        <div class="w-32 h-32 bg-white rounded-lg shadow-md mx-auto flex items-center justify-center">
                            <span class="text-slate-400">Image</span>
                        </div>
                    </div>
                </div>
                
                <!-- Réponses -->
                <div id="answers-container" class="space-y-3">
                    <!-- Les réponses seront générées dynamiquement -->
                </div>
                
                <!-- Explication (cachée initialement) -->
                <div id="explanation" class="hidden mt-6 p-4 bg-slate-50 rounded-lg border-l-4 border-primary-500">
                    <h4 class="font-semibold text-slate-900 mb-2">Explication</h4>
                    <p id="explanation-text" class="text-slate-700"></p>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="flex items-center justify-between">
                <button id="prev-btn" onclick="previousQuestion()" class="btn-outline" disabled>
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Précédent
                </button>
                
                <div class="flex space-x-3">
                    <button id="validate-btn" onclick="validateAnswer()" class="btn-secondary" disabled>
                        Valider
                    </button>
                    <button id="next-btn" onclick="nextQuestion()" class="btn-primary hidden">
                        Suivant
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Résultats de révision -->
        <div id="revision-results" class="hidden">
            <div class="text-center mb-8">
                <div class="w-24 h-24 bg-gradient-to-br from-secondary-500 to-secondary-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h2 class="text-2xl font-bold text-slate-900 mb-2">Révision terminée !</h2>
                <p class="text-slate-600">Voici vos résultats</p>
            </div>
            
            <!-- Statistiques -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="card text-center">
                    <div class="text-3xl font-bold text-secondary-600 mb-2" id="final-score">0/0</div>
                    <div class="text-slate-600">Score final</div>
                </div>
                
                <div class="card text-center">
                    <div class="text-3xl font-bold text-primary-600 mb-2" id="success-rate">0%</div>
                    <div class="text-slate-600">Taux de réussite</div>
                </div>
                
                <div class="card text-center">
                    <div class="text-3xl font-bold text-accent-600 mb-2" id="time-spent">0 min</div>
                    <div class="text-slate-600">Temps passé</div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="flex justify-center space-x-4">
                <button onclick="restartRevision()" class="btn-secondary">
                    Recommencer
                </button>
                <a href="dashboard.php" class="btn-primary">
                    Retour au tableau de bord
                </a>
            </div>
        </div>
    </div>
</main>

<script>
// Variables globales pour la révision
let currentQuestionIndex = 0;
let questions = [];
let userAnswers = [];
let score = 0;
let startTime = Date.now();

// Questions d'exemple (en réalité, elles viendraient du serveur)
const sampleQuestions = [
    {
        id: 1,
        question: "Le code de la route s'applique à :",
        reponse_a: "Uniquement aux automobilistes",
        reponse_b: "Tous les usagers de la route",
        reponse_c: "Seulement aux véhicules motorisés",
        reponse_correcte: "B",
        explication: "Le code de la route concerne tous les usagers : piétons, cyclistes, automobilistes, motocyclistes, etc.",
        theme: "Règles générales"
    },
    {
        id: 2,
        question: "À une intersection sans signalisation, la priorité revient :",
        reponse_a: "Au véhicule de droite",
        reponse_b: "Au véhicule le plus rapide",
        reponse_c: "Au véhicule le plus gros",
        reponse_correcte: "A",
        explication: "C'est la règle de la priorité à droite qui s'applique en l'absence de signalisation.",
        theme: "Priorités"
    },
    {
        id: 3,
        question: "Dans un rond-point, la priorité appartient :",
        reponse_a: "Aux véhicules entrants",
        reponse_b: "Aux véhicules déjà engagés",
        reponse_c: "Au plus gros véhicule",
        reponse_correcte: "B",
        explication: "Dans un rond-point, les véhicules déjà engagés dans l'anneau ont toujours la priorité.",
        theme: "Priorités"
    }
];

function startRevision(type) {
    // Masquer la sélection et afficher l'interface
    document.querySelector('.grid').style.display = 'none';
    document.getElementById('revision-interface').classList.remove('hidden');
    
    // Initialiser les questions selon le type
    questions = [...sampleQuestions]; // En réalité, on ferait un appel AJAX
    currentQuestionIndex = 0;
    userAnswers = [];
    score = 0;
    startTime = Date.now();
    
    // Afficher la première question
    displayQuestion();
}

function displayQuestion() {
    const question = questions[currentQuestionIndex];
    if (!question) return;
    
    // Mettre à jour les informations
    document.getElementById('current-q').textContent = currentQuestionIndex + 1;
    document.getElementById('total-q').textContent = questions.length;
    document.getElementById('question-badge').textContent = `Question ${currentQuestionIndex + 1}`;
    document.getElementById('question-theme').textContent = question.theme;
    document.getElementById('question-text').textContent = question.question;
    
    // Mettre à jour la progression
    const progress = ((currentQuestionIndex + 1) / questions.length) * 100;
    document.getElementById('revision-progress').style.width = progress + '%';
    
    // Générer les réponses
    const answersContainer = document.getElementById('answers-container');
    answersContainer.innerHTML = '';
    
    ['A', 'B', 'C'].forEach(letter => {
        const reponseKey = `reponse_${letter.toLowerCase()}`;
        if (question[reponseKey]) {
            const label = document.createElement('label');
            label.className = 'flex items-start space-x-3 cursor-pointer p-4 border border-slate-200 rounded-lg hover:border-primary-300 hover:bg-primary-50 transition-colors';
            label.innerHTML = `
                <input type="radio" name="current-answer" value="${letter}" class="mt-1 text-primary-600">
                <div>
                    <div class="font-medium text-slate-900">${letter}. ${question[reponseKey]}</div>
                </div>
            `;
            answersContainer.appendChild(label);
        }
    });
    
    // Réinitialiser les boutons
    document.getElementById('validate-btn').disabled = true;
    document.getElementById('validate-btn').classList.remove('hidden');
    document.getElementById('next-btn').classList.add('hidden');
    document.getElementById('explanation').classList.add('hidden');
    
    // Activer/désactiver le bouton précédent
    document.getElementById('prev-btn').disabled = currentQuestionIndex === 0;
    
    // Écouter les changements de réponse
    document.querySelectorAll('input[name="current-answer"]').forEach(input => {
        input.addEventListener('change', () => {
            document.getElementById('validate-btn').disabled = false;
        });
    });
}

function validateAnswer() {
    const selectedAnswer = document.querySelector('input[name="current-answer"]:checked');
    if (!selectedAnswer) return;
    
    const question = questions[currentQuestionIndex];
    const isCorrect = selectedAnswer.value === question.reponse_correcte;
    
    // Sauvegarder la réponse
    userAnswers[currentQuestionIndex] = {
        selected: selectedAnswer.value,
        correct: question.reponse_correcte,
        isCorrect: isCorrect
    };
    
    if (isCorrect) {
        score++;
    }
    
    // Mettre à jour le score affiché
    document.getElementById('score').textContent = `${score}/${currentQuestionIndex + 1}`;
    
    // Colorer les réponses
    document.querySelectorAll('input[name="current-answer"]').forEach(input => {
        const label = input.closest('label');
        if (input.value === question.reponse_correcte) {
            label.classList.add('border-secondary-500', 'bg-secondary-50');
        } else if (input.checked && !isCorrect) {
            label.classList.add('border-red-500', 'bg-red-50');
        }
        input.disabled = true;
    });
    
    // Afficher l'explication
    document.getElementById('explanation-text').textContent = question.explication;
    document.getElementById('explanation').classList.remove('hidden');
    
    // Changer les boutons
    document.getElementById('validate-btn').classList.add('hidden');
    document.getElementById('next-btn').classList.remove('hidden');
}

function nextQuestion() {
    if (currentQuestionIndex < questions.length - 1) {
        currentQuestionIndex++;
        displayQuestion();
    } else {
        showResults();
    }
}

function previousQuestion() {
    if (currentQuestionIndex > 0) {
        currentQuestionIndex--;
        displayQuestion();
        
        // Si la question précédente a déjà été répondue, afficher la réponse
        if (userAnswers[currentQuestionIndex]) {
            const answer = userAnswers[currentQuestionIndex];
            document.querySelector(`input[value="${answer.selected}"]`).checked = true;
            validateAnswer();
        }
    }
}

function showResults() {
    // Masquer l'interface de révision
    document.getElementById('revision-interface').classList.add('hidden');
    
    // Afficher les résultats
    document.getElementById('revision-results').classList.remove('hidden');
    
    // Calculer les statistiques
    const successRate = Math.round((score / questions.length) * 100);
    const timeSpent = Math.round((Date.now() - startTime) / 60000); // en minutes
    
    // Afficher les résultats
    document.getElementById('final-score').textContent = `${score}/${questions.length}`;
    document.getElementById('success-rate').textContent = `${successRate}%`;
    document.getElementById('time-spent').textContent = `${timeSpent} min`;
}

function stopRevision() {
    if (confirm('Êtes-vous sûr de vouloir arrêter la révision ?')) {
        showResults();
    }
}

function restartRevision() {
    // Réinitialiser et recommencer
    document.getElementById('revision-results').classList.add('hidden');
    document.querySelector('.grid').style.display = 'grid';
    
    // Réinitialiser les variables
    currentQuestionIndex = 0;
    userAnswers = [];
    score = 0;
}
</script>

<?php include 'views/layouts/footer.php'; ?>