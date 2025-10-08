// Gestion des paramètres du quiz
document.getElementById('quiz-settings-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const quizId = document.getElementById('quiz-id').value;
    const data = {
        title: document.getElementById('quiz-title').value,
        passing_score: document.getElementById('passing-score').value,
        time_limit: document.getElementById('time-limit').value,
        max_attempts: document.getElementById('max-attempts').value,
        randomize_questions: document.getElementById('randomize-questions').checked ? 1 : 0,
        show_answers_after: document.getElementById('show-answers').checked ? 1 : 0
    };
    
    try {
        const response = await fetch(`/api/quiz/update-settings.php?quiz_id=${quizId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        if (result.success) {
            showNotification('Paramètres enregistrés avec succès', 'success');
        } else {
            showNotification(result.message || 'Erreur lors de l\'enregistrement', 'error');
        }
    } catch (error) {
        showNotification('Erreur réseau', 'error');
    }
});

// Gestion du type de question
document.getElementById('question-type').addEventListener('change', function() {
    const type = this.value;
    const optionsContainer = document.getElementById('options-container');
    const answerContainer = document.getElementById('answer-container');
    
    switch(type) {
        case 'true_false':
            optionsContainer.style.display = 'none';
            answerContainer.innerHTML = `
                <label class="block text-sm font-medium text-gray-700 mb-1">Réponse correcte</label>
                <select id="correct-answer" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="true">Vrai</option>
                    <option value="false">Faux</option>
                </select>
            `;
            break;
            
        case 'short_answer':
            optionsContainer.style.display = 'none';
            answerContainer.innerHTML = `
                <label class="block text-sm font-medium text-gray-700 mb-1">Réponse correcte</label>
                <input type="text" id="correct-answer" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" 
                       placeholder="Entrez la réponse correcte...">
            `;
            break;
            
        case 'multiple_answers':
            optionsContainer.style.display = 'block';
            updateAnswerSelect('checkbox');
            break;
            
        default: // multiple_choice
            optionsContainer.style.display = 'block';
            updateAnswerSelect('radio');
            break;
    }
});

// Ajouter une option
document.getElementById('add-option').addEventListener('click', function() {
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
    updateAnswerSelect();
});

// Supprimer une option
function removeOption(button) {
    button.closest('.option-item').remove();
    updateAnswerSelect();
}

// Mettre à jour la sélection de réponse
function updateAnswerSelect(type = 'radio') {
    const questionType = document.getElementById('question-type').value;
    const options = document.querySelectorAll('.option-input');
    const answerContainer = document.getElementById('answer-container');
    
    if (questionType === 'multiple_answers') {
        let html = '<label class="block text-sm font-medium text-gray-700 mb-1">Réponses correctes</label>';
        html += '<div class="space-y-2">';
        options.forEach((option, index) => {
            html += `
                <label class="flex items-center">
                    <input type="checkbox" value="${index}" class="correct-answer-checkbox mr-2">
                    <span>Option ${index + 1}</span>
                </label>
            `;
        });
        html += '</div>';
        answerContainer.innerHTML = html;
    } else if (questionType === 'multiple_choice') {
        let html = '<label class="block text-sm font-medium text-gray-700 mb-1">Réponse correcte</label>';
        html += '<select id="correct-answer" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">';
        options.forEach((option, index) => {
            html += `<option value="${index}">Option ${index + 1}</option>`;
        });
        html += '</select>';
        answerContainer.innerHTML = html;
    }
}

// Ajouter une question
document.getElementById('add-question-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const quizId = document.getElementById('questions-list').dataset.quizId;
    const type = document.getElementById('question-type').value;
    const questionText = document.getElementById('question-text').value;
    const points = document.getElementById('question-points').value;
    const explanation = document.getElementById('question-explanation').value;
    
    let options = [];
    let correctAnswer = null;
    
    switch(type) {
        case 'multiple_choice':
            options = Array.from(document.querySelectorAll('.option-input')).map(input => input.value);
            correctAnswer = document.getElementById('correct-answer').value;
            break;
            
        case 'multiple_answers':
            options = Array.from(document.querySelectorAll('.option-input')).map(input => input.value);
            correctAnswer = Array.from(document.querySelectorAll('.correct-answer-checkbox:checked')).map(cb => parseInt(cb.value));
            break;
            
        case 'true_false':
            correctAnswer = document.getElementById('correct-answer').value;
            break;
            
        case 'short_answer':
            correctAnswer = document.getElementById('correct-answer').value;
            break;
    }
    
    const data = {
        quiz_id: quizId,
        type: type,
        question: questionText,
        options: options,
        correct_answer: correctAnswer,
        points: points,
        explanation: explanation
    };
    
    try {
        const response = await fetch('/api/quiz/add-question.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        if (result.success) {
            showNotification('Question ajoutée avec succès', 'success');
            // Recharger la page pour afficher la nouvelle question
            setTimeout(() => location.reload(), 1500);
        } else {
            showNotification(result.message || 'Erreur lors de l\'ajout', 'error');
        }
    } catch (error) {
        showNotification('Erreur réseau', 'error');
    }
});

// Supprimer une question
async function deleteQuestion(questionId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cette question ?')) {
        return;
    }
    
    try {
        const response = await fetch(`/api/quiz/delete-question.php?question_id=${questionId}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        if (result.success) {
            document.querySelector(`[data-question-id="${questionId}"]`).remove();
            showNotification('Question supprimée', 'success');
            updateQuestionNumbers();
        } else {
            showNotification(result.message || 'Erreur lors de la suppression', 'error');
        }
    } catch (error) {
        showNotification('Erreur réseau', 'error');
    }
}

// Éditer une question
function editQuestion(questionId) {
    // Rediriger vers une page d'édition ou ouvrir un modal
    window.location.href = `edit-question.php?id=${questionId}`;
}

// Mettre à jour les numéros de questions
function updateQuestionNumbers() {
    const questions = document.querySelectorAll('.question-item');
    questions.forEach((question, index) => {
        const numberBadge = question.querySelector('.bg-blue-100');
        if (numberBadge) {
            numberBadge.textContent = index + 1;
        }
    });
}

// Afficher une notification
function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white z-50 ${
        type === 'success' ? 'bg-green-500' : 'bg-red-500'
    }`;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Initialiser Sortable pour réorganiser les questions
if (document.getElementById('questions-list')) {
    const questionsList = document.getElementById('questions-list');
    new Sortable(questionsList, {
        animation: 150,
        handle: '.fa-grip-vertical',
        onEnd: async function(evt) {
            const questionIds = Array.from(questionsList.querySelectorAll('.question-item'))
                .map(item => item.dataset.questionId);
            
            try {
                const response = await fetch('/api/quiz/reorder-questions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        quiz_id: questionsList.dataset.quizId,
                        question_ids: questionIds
                    })
                });
                
                const result = await response.json();
                if (result.success) {
                    updateQuestionNumbers();
                    showNotification('Ordre des questions mis à jour', 'success');
                } else {
                    showNotification('Erreur lors de la réorganisation', 'error');
                }
            } catch (error) {
                showNotification('Erreur réseau', 'error');
            }
        }
    });
}

// Initialisation au chargement
document.addEventListener('DOMContentLoaded', function() {
    // Déclencher le changement de type pour initialiser le formulaire
    document.getElementById('question-type').dispatchEvent(new Event('change'));
});
