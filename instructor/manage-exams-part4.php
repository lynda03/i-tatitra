// Mettre à jour les statistiques
function updateStats(stats) {
    document.getElementById('totalExams').textContent = stats.total || 0;
    document.getElementById('activeExams').textContent = stats.active || 0;
    document.getElementById('totalParticipants').textContent = stats.participants || 0;
    document.getElementById('avgScore').textContent = (stats.avg_score || 0) + '%';
}

// Ouvrir le modal d'examen
function openExamModal(examId = null) {
    editingExamId = examId;
    const modal = document.getElementById('examModal');
    const modalTitle = document.getElementById('modalTitle');
    
    if (examId) {
        modalTitle.textContent = 'Modifier l\'examen';
        loadExamData(examId);
    } else {
        modalTitle.textContent = 'Nouvel Examen';
        document.getElementById('examForm').reset();
        selectedExamQuestions = [];
        updateSelectedQuestionsDisplay();
    }
    
    modal.classList.remove('hidden');
}

// Fermer le modal d'examen
function closeExamModal() {
    document.getElementById('examModal').classList.add('hidden');
    document.getElementById('examForm').reset();
    selectedExamQuestions = [];
    editingExamId = null;
}

// Charger les données d'un examen
async function loadExamData(examId) {
    try {
        const response = await fetch(`/api/quiz/exam-details.php?id=${examId}`);
        const data = await response.json();
        
        if (data.success) {
            const exam = data.exam;
            
            // Remplir le formulaire
            document.getElementById('examId').value = exam.id;
            document.getElementById('examTitle').value = exam.title;
            document.getElementById('examCourse').value = exam.course_id;
            document.getElementById('examType').value = exam.type;
            document.getElementById('examStatus').value = exam.status;
            document.getElementById('examDescription').value = exam.description || '';
            document.getElementById('examDuration').value = exam.duration;
            document.getElementById('passingScore').value = exam.passing_score || 60;
            document.getElementById('maxAttempts').value = exam.max_attempts || 3;
            document.getElementById('startDate').value = exam.start_date || '';
            document.getElementById('endDate').value = exam.end_date || '';
            document.getElementById('shuffleQuestions').checked = exam.shuffle_questions;
            document.getElementById('shuffleAnswers').checked = exam.shuffle_answers;
            document.getElementById('showResults').checked = exam.show_results;
            document.getElementById('showCorrectAnswers').checked = exam.show_correct_answers;
            
            // Charger les questions
            selectedExamQuestions = exam.questions || [];
            updateSelectedQuestionsDisplay();
        } else {
            showToast('Erreur lors du chargement de l\'examen', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors du chargement de l\'examen', 'error');
    }
}

// Sauvegarder l'examen
async function saveExam(publish = false) {
    const formData = new FormData(document.getElementById('examForm'));
    
    // Ajouter les questions sélectionnées
    formData.append('questions', JSON.stringify(selectedExamQuestions.map(q => q.id)));
    
    // Si publier, changer le statut
    if (publish) {
        formData.set('status', 'active');
    }
    
    try {
        const response = await fetch('/api/quiz/save-exam.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(editingExamId ? 'Examen mis à jour' : 'Examen créé', 'success');
            closeExamModal();
            loadExams();
        } else {
            showToast(data.message || 'Erreur lors de la sauvegarde', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de la sauvegarde', 'error');
    }
}

// Ouvrir la banque de questions
function openQuestionBank() {
    document.getElementById('questionBankModal').classList.remove('hidden');
    loadQuestionBank();
}

// Fermer la banque de questions
function closeQuestionBank() {
    document.getElementById('questionBankModal').classList.add('hidden');
    tempSelectedQuestions = [];
}

// Charger la banque de questions
async function loadQuestionBank() {
    const filters = {
        search: document.getElementById('questionSearch').value,
        category: document.getElementById('questionCategory').value,
        type: document.getElementById('questionType').value,
        difficulty: document.getElementById('questionDifficulty').value
    };
    
    try {
        const params = new URLSearchParams(filters);
        const response = await fetch(`/api/quiz/questions.php?${params}`);
        const data = await response.json();
        
        if (data.success) {
            renderQuestionBank(data.questions);
        } else {
            showToast('Erreur lors du chargement des questions', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors du chargement des questions', 'error');
    }
}

// Afficher la banque de questions
function renderQuestionBank(questions) {
    const list = document.getElementById('questionBankList');
    
    if (questions.length === 0) {
        list.innerHTML = `
            <div class="p-8 text-center text-gray-500">
                <i class="fas fa-question-circle text-4xl mb-2"></i>
                <p>Aucune question trouvée</p>
            </div>
        `;
        return;
    }
    
    list.innerHTML = questions.map(question => {
        const isSelected = selectedExamQuestions.some(q => q.id === question.id) || 
                          tempSelectedQuestions.some(q => q.id === question.id);
        
        return `
            <div class="p-4 hover:bg-gray-50">
                <label class="flex items-start cursor-pointer">
                    <input type="checkbox" value="${question.id}" 
                           ${isSelected ? 'checked' : ''}
                           onchange="toggleQuestionSelection(${JSON.stringify(question).replace(/"/g, '&quot;')})"
                           class="mt-1 mr-3 rounded">
                    <div class="flex-1">
                        <div class="font-medium text-gray-900">
                            ${escapeHtml(question.question_text)}
                        </div>
                        <div class="mt-1 flex items-center space-x-4 text-sm text-gray-500">
                            <span class="flex items-center">
                                <i class="fas fa-tag mr-1"></i>
                                ${question.type}
                            </span>
                            <span class="flex items-center">
                                <i class="fas fa-layer-group mr-1"></i>
                                ${question.category || 'Non catégorisé'}
                            </span>
                            <span class="flex items-center">
                                <i class="fas fa-tachometer-alt mr-1"></i>
                                ${question.difficulty || 'Moyen'}
                            </span>
                            <span class="flex items-center">
                                <i class="fas fa-coins mr-1"></i>
                                ${question.points} pts
                            </span>
                        </div>
                    </div>
                </label>
            </div>
        `;
    }).join('');
    
    updateSelectedQuestionsCount();
}

// Basculer la sélection d'une question
function toggleQuestionSelection(question) {
    const index = tempSelectedQuestions.findIndex(q => q.id === question.id);
    
    if (index === -1) {
        tempSelectedQuestions.push(question);
    } else {
        tempSelectedQuestions.splice(index, 1);
    }
    
    updateSelectedQuestionsCount();
}

// Sélectionner toutes les questions
function selectAllQuestions() {
    const checkboxes = document.querySelectorAll('#questionBankList input[type="checkbox"]');
    checkboxes.forEach(cb => {
        cb.checked = true;
        // Récupérer les données de la question depuis le checkbox
        const questionDiv = cb.closest('label');
        if (questionDiv) {
            // Simuler le changement pour ajouter à tempSelectedQuestions
            cb.dispatchEvent(new Event('change'));
        }
    });
}

// Désélectionner toutes les questions
function deselectAllQuestions() {
    const checkboxes = document.querySelectorAll('#questionBankList input[type="checkbox"]');
    checkboxes.forEach(cb => cb.checked = false);
    tempSelectedQuestions = [];
    updateSelectedQuestionsCount();
}

// Mettre à jour le compteur de questions sélectionnées
function updateSelectedQuestionsCount() {
    const count = tempSelectedQuestions.length;
    document.getElementById('selectedQuestionsCount').textContent = count;
}

// Ajouter les questions sélectionnées à l'examen
function addSelectedQuestionsToExam() {
    // Ajouter les nouvelles questions en évitant les doublons
    tempSelectedQuestions.forEach(question => {
        if (!selectedExamQuestions.some(q => q.id === question.id)) {
            selectedExamQuestions.push(question);
        }
    });
    
    updateSelectedQuestionsDisplay();
    closeQuestionBank();
    showToast(`${tempSelectedQuestions.length} questions ajoutées`, 'success');
}

// Mettre à jour l'affichage des questions sélectionnées
function updateSelectedQuestionsDisplay() {
    const container = document.getElementById('selectedQuestions');
    const count = selectedExamQuestions.length;
    const totalPoints = selectedExamQuestions.reduce((sum, q) => sum + (q.points || 1), 0);
    
    document.getElementById('questionCount').textContent = count;
    document.getElementById('totalPoints').textContent = totalPoints;
    
    if (count === 0) {
        container.innerHTML = `
            <div class="text-center text-gray-500 py-4">
                <i class="fas fa-inbox text-3xl mb-2"></i>
                <p>Aucune question sélectionnée</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = selectedExamQuestions.map((question, index) => `
        <div class="flex items-center justify-between p-3 bg-white border rounded hover:bg-gray-50">
            <div class="flex items-start">
                <span class="mr-3 text-gray-500">${index + 1}.</span>
                <div>
                    <div class="text-sm font-medium text-gray-900">
                        ${escapeHtml(question.question_text.substring(0, 100))}${question.question_text.length > 100 ? '...' : ''}
                    </div>
                    <div class="mt-1 flex items-center space-x-3 text-xs text-gray-500">
                        <span>${question.type}</span>
                        <span>${question.difficulty || 'Moyen'}</span>
                        <span>${question.points} pts</span>
                    </div>
                </div>
            </div>
            <button onclick="removeQuestionFromExam(${question.id})" 
                    class="text-red-600 hover:text-red-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `).join('');
}

// Retirer une question de l'examen
function removeQuestionFromExam(questionId) {
    selectedExamQuestions = selectedExamQuestions.filter(q => q.id !== questionId);
    updateSelectedQuestionsDisplay();
}

// Configuration de la sélection aléatoire
function setupRandomSelection() {
    document.getElementById('randomSelectionModal').classList.remove('hidden');
}

// Fermer la sélection aléatoire
function closeRandomSelection() {
    document.getElementById('randomSelectionModal').classList.add('hidden');
}

// Appliquer la sélection aléatoire
async function applyRandomSelection() {
    const count = document.getElementById('randomCount').value;
    const category = document.getElementById('randomCategory').value;
    const difficulty = document.getElementById('randomDifficulty').value;
    
    try {
        const params = new URLSearchParams({
            random: count,
            category: category,
            difficulty: difficulty
        });
        
        const response = await fetch(`/api/quiz/questions.php?${params}`);
        const data = await response.json();
        
        if (data.success) {
            selectedExamQuestions = data.questions;
            updateSelectedQuestionsDisplay();
            closeRandomSelection();
            showToast(`${data.questions.length} questions sélectionnées aléatoirement`, 'success');
        } else {
            showToast('Erreur lors de la sélection aléatoire', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de la sélection aléatoire', 'error');
    }
}
