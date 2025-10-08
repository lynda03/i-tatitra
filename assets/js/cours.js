/**
 * I-Tatitra - Gestion des cours JavaScript
 * Fonctionnalités spécifiques aux cours
 */

class CourseManager {
    constructor() {
        this.currentLesson = 1;
        this.progress = {};
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.loadProgress();
        this.setupVideoTracking();
        this.setupQuizzes();
    }
    
    setupEventListeners() {
        // Navigation dans les leçons
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-lesson-nav]')) {
                const lessonId = e.target.getAttribute('data-lesson-nav');
                this.goToLesson(lessonId);
            }
            
            if (e.target.matches('#complete-lesson')) {
                this.completeLesson();
            }
            
            if (e.target.matches('[data-quiz-answer]')) {
                this.handleQuizAnswer(e.target);
            }
        });
        
        // Suivi du scroll pour la progression
        window.addEventListener('scroll', ITatitra.utils.debounce(() => {
            this.updateReadingProgress();
        }, 500));
    }
    
    async loadProgress() {
        try {
            const response = await ITatitra.api.get('/api/cours.php?action=progression');
            if (response.success) {
                this.progress = response.data;
                this.updateProgressDisplay();
            }
        } catch (error) {
            console.error('Erreur lors du chargement de la progression:', error);
        }
    }
    
    updateReadingProgress() {
        const content = document.getElementById('lesson-content');
        if (!content) return;
        
        const scrollTop = window.pageYOffset;
        const scrollHeight = document.documentElement.scrollHeight - window.innerHeight;
        const scrollPercent = (scrollTop / scrollHeight) * 100;
        
        // Mettre à jour la barre de progression de lecture
        const readingProgress = document.getElementById('reading-progress');
        if (readingProgress) {
            readingProgress.style.width = `${Math.min(scrollPercent, 100)}%`;
        }
        
        // Marquer comme lu si on a scrollé plus de 80%
        if (scrollPercent > 80) {
            this.markAsRead();
        }
    }
    
    async markAsRead() {
        const lessonId = document.getElementById('lesson-content')?.getAttribute('data-lesson-id');
        if (!lessonId || this.progress[lessonId]?.read) return;
        
        try {
            await ITatitra.api.post('/api/cours.php?action=mark_read', {
                lesson_id: lessonId,
                _token: ITatitra.csrfToken
            });
            
            this.progress[lessonId] = { ...this.progress[lessonId], read: true };
            this.updateProgressDisplay();
        } catch (error) {
            console.error('Erreur lors du marquage comme lu:', error);
        }
    }
    
    setupVideoTracking() {
        const videos = document.querySelectorAll('video[data-track]');
        
        videos.forEach(video => {
            let watchTime = 0;
            let lastTime = 0;
            
            video.addEventListener('timeupdate', () => {
                if (video.currentTime > lastTime) {
                    watchTime += video.currentTime - lastTime;
                }
                lastTime = video.currentTime;
                
                // Marquer comme vu si 80% de la vidéo a été regardée
                if (watchTime / video.duration > 0.8) {
                    this.markVideoComplete(video.getAttribute('data-track'));
                }
            });
        });
    }
    
    setupQuizzes() {
        const quizzes = document.querySelectorAll('[data-quiz]');
        
        quizzes.forEach(quiz => {
            const questions = quiz.querySelectorAll('[data-quiz-question]');
            
            questions.forEach(question => {
                const answers = question.querySelectorAll('input[type="radio"]');
                
                answers.forEach(answer => {
                    answer.addEventListener('change', () => {
                        this.handleQuizAnswer(question, answer.value);
                    });
                });
            });
        });
    }
    
    async handleQuizAnswer(questionElement, answer) {
        const questionId = questionElement.getAttribute('data-quiz-question');
        const correctAnswer = questionElement.getAttribute('data-correct-answer');
        
        try {
            const response = await ITatitra.api.post('/api/cours.php?action=repondre_question', {
                question_id: questionId,
                reponse: answer,
                temps_reponse: this.getQuestionTime(),
                _token: ITatitra.csrfToken
            });
            
            if (response.success) {
                this.showQuizFeedback(questionElement, response.data);
            }
        } catch (error) {
            console.error('Erreur lors de la sauvegarde de la réponse:', error);
        }
    }
    
    showQuizFeedback(questionElement, data) {
        const feedbackContainer = questionElement.querySelector('.quiz-feedback') || 
                                 this.createFeedbackContainer(questionElement);
        
        const isCorrect = data.correcte;
        
        feedbackContainer.className = `quiz-feedback mt-4 p-4 rounded-lg border-l-4 ${
            isCorrect ? 'bg-emerald-50 border-emerald-500' : 'bg-red-50 border-red-500'
        }`;
        
        feedbackContainer.innerHTML = `
            <div class="flex items-start space-x-3">
                <svg class="w-5 h-5 mt-0.5 ${isCorrect ? 'text-emerald-600' : 'text-red-600'}" fill="currentColor" viewBox="0 0 20 20">
                    ${isCorrect ? 
                        '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>' :
                        '<path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>'
                    }
                </svg>
                <div>
                    <h4 class="font-semibold ${isCorrect ? 'text-emerald-900' : 'text-red-900'}">
                        ${isCorrect ? 'Bonne réponse !' : 'Réponse incorrecte'}
                    </h4>
                    <p class="text-sm ${isCorrect ? 'text-emerald-800' : 'text-red-800'} mt-1">
                        ${data.explication}
                    </p>
                    ${!isCorrect ? `<p class="text-sm text-red-700 mt-2"><strong>Bonne réponse :</strong> ${data.reponse_correcte}</p>` : ''}
                </div>
            </div>
        `;
        
        // Désactiver les réponses
        questionElement.querySelectorAll('input[type="radio"]').forEach(input => {
            input.disabled = true;
        });
    }
    
    createFeedbackContainer(questionElement) {
        const container = document.createElement('div');
        container.className = 'quiz-feedback';
        questionElement.appendChild(container);
        return container;
    }
    
    async completeLesson() {
        const lessonId = document.getElementById('lesson-content')?.getAttribute('data-lesson-id');
        if (!lessonId) return;
        
        try {
            const response = await ITatitra.api.post('/api/cours.php?action=complete_lesson', {
                lesson_id: lessonId,
                _token: ITatitra.csrfToken
            });
            
            if (response.success) {
                ITatitra.notifications.show('Leçon terminée !', 'success');
                
                // Rediriger vers la leçon suivante ou le chapitre
                setTimeout(() => {
                    if (response.data.next_lesson) {
                        window.location.href = `cours.php?action=lecon&id=${response.data.next_lesson}`;
                    } else {
                        window.location.href = 'cours.php';
                    }
                }, 2000);
            }
        } catch (error) {
            ITatitra.notifications.show('Erreur lors de la finalisation', 'error');
        }
    }
    
    updateProgressDisplay() {
        // Mettre à jour les barres de progression
        Object.keys(this.progress).forEach(lessonId => {
            const progressBar = document.querySelector(`[data-progress="${lessonId}"]`);
            if (progressBar) {
                progressBar.style.width = `${this.progress[lessonId].percentage || 0}%`;
            }
        });
    }
    
    getQuestionTime() {
        return Math.floor((Date.now() - this.questionStartTime) / 1000);
    }
}

// Initialisation automatique
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('course-container')) {
        window.courseManager = new CourseManager();
    }
});

// Export global
window.CourseManager = CourseManager;