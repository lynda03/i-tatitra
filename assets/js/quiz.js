/**
 * Quiz Manager - Gestionnaire de quiz pour I-Tatitra
 * @author I-Tatitra Team  
 * @version 2.0.0
 */

class QuizManager {
    constructor(config = {}) {
        // Configuration
        this.lessonId = config.lessonId || null;
        this.apiEndpoint = config.apiEndpoint || '/api/quiz';
        this.useTestApi = config.useTestApi || false;
        this.couleur = config.couleur || '#3B82F6';
        
        // État du quiz
        this.quizData = null;
        this.currentQuestionIndex = 0;
        this.userAnswers = {};
        this.startTime = null;
        this.endTime = null;
        this.timerInterval = null;
        this.timeLimit = config.timeLimit || 1800; // 30 min par défaut
        this.timeRemaining = this.timeLimit;
        this.attemptId = null;
        
        // Éléments DOM
        this.elements = {};
        this.initElements();
        
        // Événements
        this.bindEvents();
        
        // Mode de quiz
        this.mode = config.mode || 'normal'; // normal, practice, exam
        this.allowReview = config.allowReview !== false;
        this.shuffleQuestions = config.shuffleQuestions || false;
        this.showCorrectAnswers = config.showCorrectAnswers !== false;
    }
    
    initElements() {
        this.elements = {
            quizIntro: document.getElementById('quizIntro'),
            quizContent: document.getElementById('quizContent'),
            quizResults: document.getElementById('quizResults'),
            timer: document.getElementById('timer'),
            timerDisplay: document.getElementById('timerDisplay'),
            questionContainer: document.getElementById('questionContainer'),
            questionIndicators: document.getElementById('questionIndicators'),
            questionCount: document.getElementById('questionCount'),
            totalQuestions: document.getElementById('totalQuestions'),
            currentQuestionNum: document.getElementById('currentQuestionNum'),
            progressBar: document.getElementById('progressBar'),
            prevBtn: document.getElementById('prevBtn'),
            nextBtn: document.getElementById('nextBtn'),
            skipBtn: document.getElementById('skipBtn'),
            submitBtn: document.getElementById('submitBtn'),
            startBtn: document.getElementById('startQuizBtn'),
            reviewBtn: document.getElementById('reviewBtn'),
            retryBtn: document.getElementById('retryBtn')
        };
    }
    
    bindEvents() {
        // Boutons de navigation
        if (this.elements.prevBtn) {
            this.elements.prevBtn.addEventListener('click', () => this.previousQuestion());
        }
        if (this.elements.nextBtn) {
            this.elements.nextBtn.addEventListener('click', () => this.nextQuestion());
        }
        if (this.elements.skipBtn) {
            this.elements.skipBtn.addEventListener('click', () => this.skipQuestion());
        }
        if (this.elements.submitBtn) {
            this.elements.submitBtn.addEventListener('click', () => this.submitQuiz());
        }
        if (this.elements.startBtn) {
            this.elements.startBtn.addEventListener('click', () => this.startQuiz());
        }
        if (this.elements.reviewBtn) {
            this.elements.reviewBtn.addEventListener('click', () => this.reviewQuiz());
        }
        if (this.elements.retryBtn) {
            this.elements.retryBtn.addEventListener('click', () => this.retryQuiz());
        }
        
        // Raccourcis clavier
        document.addEventListener('keydown', (e) => this.handleKeyPress(e));
        
        // Prévenir la fermeture accidentelle
        window.addEventListener('beforeunload', (e) => this.handleBeforeUnload(e));
    }

    // Charger les questions du quiz
    async loadQuizData() {
        try {
            // Utiliser l'API de test si configurée
            const endpoint = this.useTestApi 
                ? `/api/quiz/test-get-questions.php`
                : `${this.apiEndpoint}/get-questions.php`;
                
            const response = await fetch(`${endpoint}?lesson_id=${this.lessonId}`);
            const data = await response.json();
            
            if (data.success) {
                this.quizData = data;
                
                // Mélanger les questions si nécessaire
                if (this.shuffleQuestions && data.questions) {
                    this.shuffleArray(data.questions);
                }
                
                // Mettre à jour l'interface
                if (this.elements.questionCount) {
                    this.elements.questionCount.textContent = data.questions.length;
                }
                if (this.elements.totalQuestions) {
                    this.elements.totalQuestions.textContent = data.questions.length;
                }
                
                // Afficher les informations du quiz
                this.displayQuizInfo();
                
                return true;
            } else {
                this.showError('Erreur lors du chargement du quiz : ' + data.message);
                return false;
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showError('Erreur de connexion au serveur');
            return false;
        }
    }
    
    // Afficher les informations du quiz
    displayQuizInfo() {
        if (!this.quizData) return;
        
        const infoContainer = document.getElementById('quizInfo');
        if (infoContainer && this.quizData.settings) {
            const settings = this.quizData.settings;
            let infoHTML = `
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div class="bg-white p-3 rounded-lg shadow">
                        <div class="text-sm text-gray-600">Questions</div>
                        <div class="text-xl font-bold text-blue-600">
                            ${this.quizData.questions.length}
                        </div>
                    </div>
            `;
            
            if (settings.time_limit > 0) {
                infoHTML += `
                    <div class="bg-white p-3 rounded-lg shadow">
                        <div class="text-sm text-gray-600">Temps limite</div>
                        <div class="text-xl font-bold text-blue-600">
                            ${settings.time_limit} min
                        </div>
                    </div>
                `;
            }
            
            infoHTML += `
                <div class="bg-white p-3 rounded-lg shadow">
                    <div class="text-sm text-gray-600">Score minimum</div>
                    <div class="text-xl font-bold text-blue-600">
                        ${settings.passing_score}%
                    </div>
                </div>
            `;
            
            if (this.quizData.user_attempts !== undefined && settings.max_attempts > 0) {
                const remaining = settings.max_attempts - this.quizData.user_attempts;
                infoHTML += `
                    <div class="bg-white p-3 rounded-lg shadow">
                        <div class="text-sm text-gray-600">Tentatives</div>
                        <div class="text-xl font-bold ${remaining > 0 ? 'text-green-600' : 'text-red-600'}">
                            ${remaining}/${settings.max_attempts}
                        </div>
                    </div>
                `;
            }
            
            infoHTML += '</div>';
            infoContainer.innerHTML = infoHTML;
        }
    }
}

// Instance globale du gestionnaire de quiz
let quizManager = null;

// Variables globales pour compatibilité
let quizData = null;
let currentQuestionIndex = 0;
let userAnswers = {};
let startTime = null;
let timerInterval = null;
let timeLimit = 1800;
let attemptId = null;

// Fonctions globales pour compatibilité avec l'ancien code
// Initialiser le quiz manager
function initQuizManager(lessonId) {
    quizManager = new QuizManager({
        lessonId: lessonId,
        apiEndpoint: '/api/quiz',
        timeLimit: timeLimit
    });
}

// Charger les données du quiz
async function loadQuizData() {
    if (!quizManager) {
        console.error('QuizManager non initialisé');
        return false;
    }
    
    const loaded = await quizManager.loadQuizData();
    if (loaded) {
        quizData = quizManager.quizData;
        if (quizData.settings && quizData.settings.time_limit) {
            timeLimit = quizData.settings.time_limit * 60;
        }
    }
    return loaded;
}

// Démarrer le quiz
async function startQuiz() {
    const loaded = await loadQuizData();
    if (!loaded) return;
    
    // Masquer l'intro et afficher le contenu
    document.getElementById('quizIntro').classList.add('hidden');
    document.getElementById('quizContent').classList.remove('hidden');
    
    // Démarrer le timer
    startTime = new Date();
    document.getElementById('timer').classList.remove('hidden');
    startTimer();
    
    // Générer les indicateurs de questions
    generateQuestionIndicators();
    
    // Afficher la première question
    showQuestion(0);
}

// Démarrer le chronomètre
function startTimer() {
    let elapsed = 0;
    
    timerInterval = setInterval(() => {
        elapsed++;
        const remaining = timeLimit - elapsed;
        
        if (remaining <= 0) {
            clearInterval(timerInterval);
            submitQuiz(true); // Auto-submit when time is up
            return;
        }
        
        const minutes = Math.floor(remaining / 60);
        const seconds = remaining % 60;
        document.getElementById('timerDisplay').textContent = 
            `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        
        // Avertissement si moins de 5 minutes
        if (remaining <= 300 && remaining > 295) {
            document.getElementById('timerDisplay').classList.add('text-orange-500');
        }
        // Alerte si moins d'1 minute
        if (remaining <= 60 && remaining > 55) {
            document.getElementById('timerDisplay').classList.add('text-red-500', 'pulse');
        }
    }, 1000);
}

// Générer les indicateurs de questions
function generateQuestionIndicators() {
    const container = document.getElementById('questionIndicators');
    container.innerHTML = '';
    
    quizData.questions.forEach((_, index) => {
        const indicator = document.createElement('button');
        indicator.className = 'w-10 h-10 rounded-lg border-2 border-gray-300 bg-white text-gray-600 font-semibold hover:border-gray-400 transition';
        indicator.textContent = index + 1;
        indicator.onclick = () => showQuestion(index);
        indicator.id = `indicator-${index}`;
        container.appendChild(indicator);
    });
}

// Afficher une question
function showQuestion(index) {
    if (!quizData || index < 0 || index >= quizData.questions.length) return;
    
    currentQuestionIndex = index;
    const question = quizData.questions[index];
    
    // Mettre à jour la progression
    document.getElementById('currentQuestion').textContent = index + 1;
    const progress = ((index + 1) / quizData.questions.length) * 100;
    document.getElementById('progressBar').style.width = `${progress}%`;
    
    // Afficher la question
    document.getElementById('questionText').textContent = question.question;
    document.getElementById('questionPoints').innerHTML = 
        `<i class="fas fa-star mr-1"></i> ${question.points} point${question.points > 1 ? 's' : ''}`;
    
    // Afficher les options
    const optionsContainer = document.getElementById('answerOptions');
    optionsContainer.innerHTML = '';
    optionsContainer.className = 'space-y-3 fade-in';
    
    if (question.type === 'true_false') {
        // Question Vrai/Faux
        ['Vrai', 'Faux'].forEach(option => {
            const optionDiv = createOption(option, question.id, 'radio');
            optionsContainer.appendChild(optionDiv);
        });
    } else if (question.type === 'multiple_choice' || question.type === 'multiple_answers') {
        // Questions à choix multiples
        const inputType = question.type === 'multiple_answers' ? 'checkbox' : 'radio';
        question.options.forEach((option, optIndex) => {
            const optionDiv = createOption(option, question.id, inputType, optIndex);
            optionsContainer.appendChild(optionDiv);
        });
    } else if (question.type === 'short_answer') {
        // Réponse courte
        const input = document.createElement('input');
        input.type = 'text';
        input.id = `answer-${question.id}`;
        input.className = 'w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:border-blue-500 focus:outline-none';
        input.placeholder = 'Tapez votre réponse ici...';
        input.value = userAnswers[question.id] || '';
        input.oninput = (e) => {
            userAnswers[question.id] = e.target.value;
            updateQuestionIndicator(index);
        };
        optionsContainer.appendChild(input);
    }
    
    // Restaurer la réponse si elle existe
    if (userAnswers[question.id]) {
        restoreAnswer(question.id, question.type);
    }
    
    // Mettre à jour les boutons de navigation
    document.getElementById('prevBtn').disabled = index === 0;
    document.getElementById('nextBtn').classList.toggle('hidden', index === quizData.questions.length - 1);
    document.getElementById('submitBtn').classList.toggle('hidden', index !== quizData.questions.length - 1);
    
    // Mettre à jour les indicateurs
    updateAllIndicators();
}

// Créer une option de réponse
function createOption(text, questionId, inputType, value = null) {
    const div = document.createElement('div');
    div.className = 'quiz-option flex items-center p-4 border-2 border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50';
    
    const input = document.createElement('input');
    input.type = inputType;
    input.name = `question-${questionId}`;
    input.id = `option-${questionId}-${value || text}`;
    input.value = value !== null ? value : text;
    input.className = 'mr-3';
    
    const label = document.createElement('label');
    label.htmlFor = input.id;
    label.className = 'flex-1 cursor-pointer';
    label.textContent = text;
    
    input.onchange = () => {
        if (inputType === 'radio') {
            userAnswers[questionId] = input.value;
            // Mettre à jour le style des options
            document.querySelectorAll(`[name="question-${questionId}"]`).forEach(opt => {
                opt.parentElement.classList.remove('selected');
            });
            div.classList.add('selected');
        } else {
            // Checkbox pour réponses multiples
            const checked = document.querySelectorAll(`[name="question-${questionId}"]:checked`);
            userAnswers[questionId] = Array.from(checked).map(cb => cb.value);
            div.classList.toggle('selected', input.checked);
        }
        updateQuestionIndicator(currentQuestionIndex);
    };
    
    div.appendChild(input);
    div.appendChild(label);
    
    // Clic sur toute la div sélectionne l'option
    div.onclick = (e) => {
        if (e.target !== input) {
            input.click();
        }
    };
    
    return div;
}

// Restaurer une réponse sauvegardée
function restoreAnswer(questionId, type) {
    const answer = userAnswers[questionId];
    if (!answer) return;
    
    if (type === 'short_answer') {
        const input = document.getElementById(`answer-${questionId}`);
        if (input) input.value = answer;
    } else if (type === 'multiple_answers' && Array.isArray(answer)) {
        answer.forEach(val => {
            const input = document.getElementById(`option-${questionId}-${val}`);
            if (input) {
                input.checked = true;
                input.parentElement.classList.add('selected');
            }
        });
    } else {
        const input = document.getElementById(`option-${questionId}-${answer}`);
        if (input) {
            input.checked = true;
            input.parentElement.classList.add('selected');
        }
    }
}

// Mettre à jour l'indicateur d'une question
function updateQuestionIndicator(index) {
    const indicator = document.getElementById(`indicator-${index}`);
    if (!indicator) return;
    
    const questionId = quizData.questions[index].id;
    const hasAnswer = userAnswers[questionId] !== undefined && userAnswers[questionId] !== '';
    
    if (hasAnswer) {
        indicator.classList.remove('border-gray-300', 'bg-white', 'text-gray-600');
        indicator.classList.add('border-green-500', 'bg-green-500', 'text-white');
    }
}

// Mettre à jour tous les indicateurs
function updateAllIndicators() {
    quizData.questions.forEach((question, index) => {
        const indicator = document.getElementById(`indicator-${index}`);
        if (!indicator) return;
        
        // Réinitialiser les styles
        indicator.classList.remove('border-blue-500', 'bg-blue-500', 'text-white');
        
        // Marquer la question actuelle
        if (index === currentQuestionIndex) {
            indicator.classList.add('border-blue-500');
            if (!userAnswers[question.id]) {
                indicator.classList.add('bg-blue-50');
            }
        }
        
        // Mettre à jour si répondu
        updateQuestionIndicator(index);
    });
}

// Navigation
function previousQuestion() {
    if (currentQuestionIndex > 0) {
        showQuestion(currentQuestionIndex - 1);
    }
}

function nextQuestion() {
    if (currentQuestionIndex < quizData.questions.length - 1) {
        showQuestion(currentQuestionIndex + 1);
    }
}

function skipQuestion() {
    nextQuestion();
}

// Soumettre le quiz
async function submitQuiz(autoSubmit = false) {
    if (!autoSubmit) {
        // Vérifier si toutes les questions ont une réponse
        const unanswered = quizData.questions.filter(q => !userAnswers[q.id]);
        if (unanswered.length > 0) {
            const confirm = window.confirm(
                `Vous n'avez pas répondu à ${unanswered.length} question(s). Voulez-vous vraiment soumettre le quiz ?`
            );
            if (!confirm) return;
        }
    }
    
    // Arrêter le timer
    if (timerInterval) {
        clearInterval(timerInterval);
    }
    
    // Calculer le temps écoulé
    const endTime = new Date();
    const timeTaken = Math.floor((endTime - startTime) / 1000); // En secondes
    
    // Préparer les données
    const submitData = {
        lesson_id: lessonId,
        answers: userAnswers,
        time_taken: timeTaken,
        attempt_id: attemptId
    };
    
    try {
        // Afficher un loader
        document.getElementById('quizContent').innerHTML = `
            <div class="text-center py-12">
                <i class="fas fa-spinner fa-spin text-4xl mb-4" style="color: ${couleur};"></i>
                <p class="text-lg text-gray-600">Soumission en cours...</p>
            </div>
        `;
        
        // Soumettre les réponses
        const response = await fetch('/api/quiz/submit-answers.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(submitData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showResults(result);
        } else {
            alert('Erreur lors de la soumission : ' + result.message);
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion au serveur');
    }
}

// Afficher les résultats
function showResults(data) {
    document.getElementById('quizContent').classList.add('hidden');
    document.getElementById('timer').classList.add('hidden');
    
    const resultsDiv = document.getElementById('quizResults');
    resultsDiv.classList.remove('hidden');
    
    const isPassed = data.is_passed;
    const score = Math.round(data.score);
    
    // Créer l'affichage des résultats
    resultsDiv.innerHTML = `
        <div class="bg-white rounded-lg shadow-sm p-8 text-center fade-in">
            ${isPassed ? `
            <div class="mb-6">
                <i class="fas fa-trophy text-6xl text-yellow-500 mb-4"></i>
                <h2 class="text-3xl font-bold text-gray-900 mb-2">Félicitations !</h2>
                <p class="text-lg text-gray-600">Vous avez réussi le quiz</p>
            </div>
            ` : `
            <div class="mb-6">
                <i class="fas fa-times-circle text-6xl text-red-500 mb-4"></i>
                <h2 class="text-3xl font-bold text-gray-900 mb-2">Dommage...</h2>
                <p class="text-lg text-gray-600">Vous n'avez pas atteint le score minimum</p>
            </div>
            `}
            
            <!-- Score circulaire -->
            <div class="relative inline-block mb-8">
                <svg class="w-32 h-32">
                    <circle cx="64" cy="64" r="56" stroke="#e5e7eb" stroke-width="8" fill="none"/>
                    <circle cx="64" cy="64" r="56" 
                            stroke="${isPassed ? '#10b981' : '#ef4444'}" 
                            stroke-width="8" 
                            fill="none"
                            stroke-dasharray="${score * 3.52} ${352 - score * 3.52}"
                            class="progress-ring"/>
                </svg>
                <div class="absolute inset-0 flex items-center justify-center">
                    <span class="text-3xl font-bold">${score}%</span>
                </div>
            </div>
            
            <!-- Statistiques -->
            <div class="grid grid-cols-3 gap-4 mb-8 max-w-lg mx-auto">
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600">Réponses correctes</p>
                    <p class="text-xl font-semibold text-green-600">
                        ${data.correct_answers}/${data.total_questions}
                    </p>
                </div>
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600">Points obtenus</p>
                    <p class="text-xl font-semibold text-blue-600">
                        ${data.points_earned}/${data.total_points}
                    </p>
                </div>
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600">Temps</p>
                    <p class="text-xl font-semibold text-gray-700">
                        ${Math.floor(data.time_taken / 60)}:${(data.time_taken % 60).toString().padStart(2, '0')}
                    </p>
                </div>
            </div>
            
            ${data.gamification && data.gamification.points_earned > 0 ? `
            <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6 max-w-lg mx-auto">
                <p class="text-green-800">
                    <i class="fas fa-star mr-2"></i>
                    Vous avez gagné <strong>${data.gamification.points_earned} points</strong> !
                </p>
            </div>
            ` : ''}
            
            <!-- Détail des réponses (si activé) -->
            ${data.results && quizData.settings.afficher_resultats ? `
            <div class="mt-8 text-left max-w-3xl mx-auto">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-list-check mr-2"></i>
                    Détail des réponses
                </h3>
                <div class="space-y-4">
                    ${data.results.map((result, index) => {
                        const question = quizData.questions.find(q => q.id == result.question_id);
                        return `
                        <div class="bg-gray-50 rounded-lg p-4 border-l-4 ${result.is_correct ? 'border-green-500' : 'border-red-500'}">
                            <div class="flex items-start justify-between mb-2">
                                <p class="font-medium text-gray-900">
                                    ${index + 1}. ${question.question}
                                </p>
                                <span class="text-sm ${result.is_correct ? 'text-green-600' : 'text-red-600'}">
                                    ${result.is_correct ? '✓ Correct' : '✗ Incorrect'}
                                </span>
                            </div>
                            <p class="text-sm text-gray-600 mb-1">
                                Votre réponse : <span class="font-medium">${
                                    Array.isArray(result.user_answer) ? 
                                    result.user_answer.join(', ') : 
                                    result.user_answer || 'Pas de réponse'
                                }</span>
                            </p>
                            ${!result.is_correct ? `
                            <p class="text-sm text-gray-600">
                                Réponse correcte : <span class="font-medium text-green-600">${
                                    result.correct_answer
                                }</span>
                            </p>
                            ` : ''}
                            ${result.explication ? `
                            <div class="mt-2 pt-2 border-t border-gray-200">
                                <p class="text-sm text-gray-700">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    ${result.explication}
                                </p>
                            </div>
                            ` : ''}
                        </div>
                        `;
                    }).join('')}
                </div>
            </div>
            ` : ''}
            
            <!-- Actions -->
            <div class="flex justify-center space-x-4 mt-8">
                <a href="dashboard.php" class="px-6 py-3 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition">
                    <i class="fas fa-home mr-2"></i>
                    Tableau de bord
                </a>
                ${data.is_passed ? `
                <a href="lesson.php?id=${lessonId}" class="px-6 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-arrow-right mr-2"></i>
                    Continuer le cours
                </a>
                ` : `
                <button onclick="location.reload()" class="px-6 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-redo mr-2"></i>
                    Réessayer
                </button>
                `}
            </div>
        </div>
    `;
    
    // Afficher des confettis si réussi
    if (isPassed && typeof confetti !== 'undefined') {
        confetti({
            particleCount: 100,
            spread: 70,
            origin: { y: 0.6 }
        });
    }
}

// Initialiser au chargement de la page
document.addEventListener('DOMContentLoaded', () => {
    // Récupérer le lessonId depuis l'URL ou les variables globales
    const urlParams = new URLSearchParams(window.location.search);
    const lessonIdFromUrl = urlParams.get('lesson_id');
    
    // Utiliser le lessonId de l'URL ou celui défini globalement
    const lessonId = lessonIdFromUrl || window.lessonId;
    
    if (lessonId) {
        // Initialiser le QuizManager
        initQuizManager(lessonId);
        
        // Charger automatiquement les données si sur la page quiz
        if (document.getElementById('quizIntro')) {
            loadQuizData().then(loaded => {
                if (loaded) {
                    console.log('Quiz prêt à démarrer');
                }
            });
        }
    } else {
        console.warn('Aucun lesson_id trouvé');
    }
});
