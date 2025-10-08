/**
 * I-Tatitra - Gestion des examens JavaScript
 * Fonctionnalités spécifiques aux examens
 */

class ExamManager {
    constructor(examenId) {
        this.examenId = examenId;
        this.currentQuestion = 1;
        this.totalQuestions = 40;
        this.timeLeft = 40 * 60; // 40 minutes en secondes
        this.answers = {};
        this.markedQuestions = new Set();
        this.startTime = Date.now();
        
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.startTimer();
        this.loadQuestion(1);
        this.setupAutoSave();
        this.setupWarnings();
    }
    
    setupEventListeners() {
        // Navigation entre questions
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-question-nav]')) {
                const questionNum = parseInt(e.target.getAttribute('data-question-nav'));
                this.goToQuestion(questionNum);
            }
            
            if (e.target.matches('#prev-question')) {
                this.previousQuestion();
            }
            
            if (e.target.matches('#next-question')) {
                this.nextQuestion();
            }
            
            if (e.target.matches('#mark-question')) {
                this.toggleMarkQuestion();
            }
            
            if (e.target.matches('#finish-exam')) {
                this.finishExam();
            }
        });
        
        // Sauvegarde des réponses
        document.addEventListener('change', (e) => {
            if (e.target.name === 'answer') {
                this.saveAnswer(e.target.value);
            }
        });
        
        // Raccourcis clavier
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey || e.metaKey) return;
            
            switch (e.key) {
                case 'ArrowLeft':
                    e.preventDefault();
                    this.previousQuestion();
                    break;
                case 'ArrowRight':
                    e.preventDefault();
                    this.nextQuestion();
                    break;
                case '1':
                case '2':
                case '3':
                case '4':
                    if (!e.target.matches('input')) {
                        e.preventDefault();
                        this.selectAnswer(e.key);
                    }
                    break;
                case 'm':
                case 'M':
                    if (!e.target.matches('input, textarea')) {
                        e.preventDefault();
                        this.toggleMarkQuestion();
                    }
                    break;
            }
        });
    }
    
    startTimer() {
        this.timerInterval = setInterval(() => {
            this.updateTimer();
        }, 1000);
    }
    
    updateTimer() {
        const timerElement = document.getElementById('timer');
        if (!timerElement) return;
        
        const minutes = Math.floor(this.timeLeft / 60);
        const seconds = this.timeLeft % 60;
        
        timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        
        // Changer la couleur selon le temps restant
        if (this.timeLeft < 300) { // 5 minutes
            timerElement.className = 'font-mono text-lg font-bold text-red-600';
        } else if (this.timeLeft < 600) { // 10 minutes
            timerElement.className = 'font-mono text-lg font-bold text-amber-600';
        }
        
        if (this.timeLeft <= 0) {
            this.timeExpired();
            return;
        }
        
        this.timeLeft--;
    }
    
    timeExpired() {
        clearInterval(this.timerInterval);
        ITatitra.notifications.show('Temps écoulé ! L\'examen va être soumis automatiquement.', 'warning');
        
        setTimeout(() => {
            this.finishExam('timeout');
        }, 3000);
    }
    
    async loadQuestion(questionNum) {
        try {
            const response = await ITatitra.api.get(`/api/examens.php?action=question&examen_id=${this.examenId}&question=${questionNum}`);
            
            if (response.success) {
                this.displayQuestion(response.data, questionNum);
                this.updateNavigation(questionNum);
            }
        } catch (error) {
            ITatitra.notifications.show('Erreur lors du chargement de la question', 'error');
        }
    }
    
    displayQuestion(questionData, questionNum) {
        this.currentQuestion = questionNum;
        
        // Mettre à jour le contenu
        document.getElementById('question-number').textContent = questionNum;
        document.getElementById('question-text').textContent = questionData.question;
        document.getElementById('question-theme').textContent = questionData.theme || 'Code de la route';
        
        // Image si présente
        const imageContainer = document.getElementById('question-image');
        if (questionData.image_url) {
            imageContainer.innerHTML = `<img src="${questionData.image_url}" alt="Question ${questionNum}" class="max-w-full h-auto rounded-lg">`;
            imageContainer.classList.remove('hidden');
        } else {
            imageContainer.classList.add('hidden');
        }
        
        // Réponses
        const answersContainer = document.getElementById('answers-container');
        answersContainer.innerHTML = '';
        
        ['A', 'B', 'C', 'D'].forEach(letter => {
            const reponseKey = `reponse_${letter.toLowerCase()}`;
            if (questionData[reponseKey]) {
                const label = document.createElement('label');
                label.className = 'flex items-start space-x-3 cursor-pointer p-4 border border-slate-200 rounded-lg hover:border-indigo-300 hover:bg-indigo-50 transition-colors';
                
                const isSelected = this.answers[questionNum] === letter;
                if (isSelected) {
                    label.classList.add('border-indigo-500', 'bg-indigo-50');
                }
                
                label.innerHTML = `
                    <input type="radio" name="answer" value="${letter}" class="mt-1 text-indigo-600" ${isSelected ? 'checked' : ''}>
                    <div>
                        <div class="font-medium text-slate-900">${letter}. ${questionData[reponseKey]}</div>
                    </div>
                `;
                answersContainer.appendChild(label);
            }
        });
        
        // Mettre à jour l'état marqué
        const markButton = document.getElementById('mark-question');
        if (this.markedQuestions.has(questionNum)) {
            markButton.classList.add('bg-amber-100', 'text-amber-700');
            markButton.classList.remove('bg-slate-100', 'text-slate-600');
        } else {
            markButton.classList.remove('bg-amber-100', 'text-amber-700');
            markButton.classList.add('bg-slate-100', 'text-slate-600');
        }
    }
    
    updateNavigation(questionNum) {
        // Mettre à jour la progression
        const progress = (questionNum / this.totalQuestions) * 100;
        document.getElementById('progress-bar').style.width = `${progress}%`;
        
        // Boutons précédent/suivant
        document.getElementById('prev-question').disabled = questionNum === 1;
        document.getElementById('next-question').textContent = questionNum === this.totalQuestions ? 'Terminer' : 'Suivant';
        
        // Navigation rapide
        document.querySelectorAll('[data-question-nav]').forEach(btn => {
            const num = parseInt(btn.getAttribute('data-question-nav'));
            btn.className = 'w-8 h-8 text-xs rounded transition-colors ';
            
            if (num === questionNum) {
                btn.className += 'bg-indigo-500 text-white';
            } else if (this.answers[num]) {
                btn.className += 'bg-emerald-100 text-emerald-700';
            } else if (this.markedQuestions.has(num)) {
                btn.className += 'bg-amber-100 text-amber-700';
            } else {
                btn.className += 'bg-slate-100 text-slate-600 hover:bg-slate-200';
            }
        });
        
        // Mettre à jour les compteurs
        const answeredCount = Object.keys(this.answers).length;
        document.getElementById('answered-count').textContent = answeredCount;
        document.getElementById('marked-count').textContent = this.markedQuestions.size;
    }
    
    saveAnswer(answer) {
        this.answers[this.currentQuestion] = answer;
        
        // Sauvegarder sur le serveur
        this.autoSaveAnswer(answer);
        
        // Mettre à jour la navigation
        this.updateNavigation(this.currentQuestion);
    }
    
    async autoSaveAnswer(answer) {
        try {
            await ITatitra.api.post('/api/examens.php?action=repondre', {
                examen_id: this.examenId,
                question_id: this.currentQuestion,
                reponse: answer,
                temps_reponse: Math.floor((Date.now() - this.startTime) / 1000),
                _token: ITatitra.csrfToken
            });
        } catch (error) {
            console.error('Erreur lors de la sauvegarde:', error);
        }
    }
    
    toggleMarkQuestion() {
        if (this.markedQuestions.has(this.currentQuestion)) {
            this.markedQuestions.delete(this.currentQuestion);
        } else {
            this.markedQuestions.add(this.currentQuestion);
        }
        
        this.updateNavigation(this.currentQuestion);
    }
    
    selectAnswer(answerKey) {
        const input = document.querySelector(`input[value="${answerKey.toUpperCase()}"]`);
        if (input) {
            input.checked = true;
            input.dispatchEvent(new Event('change'));
        }
    }
    
    goToQuestion(questionNum) {
        if (questionNum >= 1 && questionNum <= this.totalQuestions) {
            this.loadQuestion(questionNum);
        }
    }
    
    previousQuestion() {
        if (this.currentQuestion > 1) {
            this.goToQuestion(this.currentQuestion - 1);
        }
    }
    
    nextQuestion() {
        if (this.currentQuestion < this.totalQuestions) {
            this.goToQuestion(this.currentQuestion + 1);
        } else {
            this.finishExam();
        }
    }
    
    async finishExam(reason = 'termine') {
        const unansweredCount = this.totalQuestions - Object.keys(this.answers).length;
        
        if (unansweredCount > 0 && reason === 'termine') {
            if (!confirm(`Il vous reste ${unansweredCount} question(s) sans réponse. Voulez-vous vraiment terminer l'examen ?`)) {
                return;
            }
        }
        
        try {
            const response = await ITatitra.api.post('/api/examens.php?action=terminer', {
                examen_id: this.examenId,
                raison: reason,
                _token: ITatitra.csrfToken
            });
            
            if (response.success) {
                clearInterval(this.timerInterval);
                window.location.href = `examens.php?action=resultat&id=${this.examenId}`;
            } else {
                ITatitra.notifications.show(response.message, 'error');
            }
        } catch (error) {
            ITatitra.notifications.show('Erreur lors de la finalisation', 'error');
        }
    }
    
    setupAutoSave() {
        // Sauvegarder l'état toutes les 30 secondes
        setInterval(() => {
            ITatitra.storage.set(`exam_${this.examenId}`, {
                answers: this.answers,
                markedQuestions: Array.from(this.markedQuestions),
                currentQuestion: this.currentQuestion,
                timeLeft: this.timeLeft
            });
        }, 30000);
    }
    
    setupWarnings() {
        // Avertissement avant de quitter la page
        window.addEventListener('beforeunload', (e) => {
            e.preventDefault();
            e.returnValue = 'Êtes-vous sûr de vouloir quitter l\'examen ?';
        });
        
        // Vérification périodique du temps côté serveur
        setInterval(async () => {
            try {
                const response = await ITatitra.api.get(`/api/examens.php?action=verifier_temps&id=${this.examenId}`);
                if (response.expired) {
                    this.timeExpired();
                }
            } catch (error) {
                console.error('Erreur lors de la vérification du temps:', error);
            }
        }, 60000); // Vérifier chaque minute
    }
    
    // Méthodes utilitaires
    getProgress() {
        return {
            answered: Object.keys(this.answers).length,
            marked: this.markedQuestions.size,
            current: this.currentQuestion,
            total: this.totalQuestions,
            timeLeft: this.timeLeft
        };
    }
    
    getTimeSpent() {
        return Math.floor((Date.now() - this.startTime) / 1000);
    }
}

// Initialisation automatique si on est sur une page d'examen
document.addEventListener('DOMContentLoaded', () => {
    const examContainer = document.getElementById('exam-container');
    if (examContainer) {
        const examenId = examContainer.getAttribute('data-examen-id');
        if (examenId) {
            window.examManager = new ExamManager(examenId);
        }
    }
});

// Export global
window.ExamManager = ExamManager;