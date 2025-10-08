    <!-- JavaScript Partie 5: Actions individuelles sur les questions -->
    <script>
        // Créer une nouvelle question
        function createQuestion() {
            document.getElementById('modalTitle').textContent = 'Nouvelle Question';
            document.getElementById('questionForm').reset();
            document.getElementById('questionId').value = '';
            updateQuestionFields();
            openModal('questionModal');
        }
        
        // Éditer une question
        async function editQuestion(id) {
            const question = allQuestions.find(q => q.id === id);
            if (!question) {
                showNotification('Question introuvable', 'error');
                return;
            }
            
            document.getElementById('modalTitle').textContent = 'Modifier la Question';
            document.getElementById('questionId').value = question.id;
            document.getElementById('category').value = question.category || '';
            document.getElementById('questionType').value = question.type || 'multiple_choice';
            document.getElementById('difficulty').value = question.difficulty || 'medium';
            document.getElementById('points').value = question.points || 5;
            document.getElementById('examId').value = question.exam_id || '';
            document.getElementById('tags').value = question.tags || '';
            document.getElementById('questionText').value = question.question || '';
            document.getElementById('explanation').value = question.explanation || '';
            
            updateQuestionFields();
            
            // Charger les options de réponse si elles existent
            if (question.options) {
                loadAnswerOptions(question);
            }
            
            openModal('questionModal');
        }
        
        // Dupliquer une question
        async function duplicateQuestion(id) {
            try {
                const response = await fetch('/api/quiz/duplicate-question.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ question_id: id })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('Question dupliquée avec succès', 'success');
                    loadQuestions();
                } else {
                    showNotification(data.message || 'Erreur lors de la duplication', 'error');
                }
            } catch (error) {
                showNotification('Erreur de connexion', 'error');
            }
        }
        
        // Supprimer une question
        async function deleteQuestion(id) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer cette question ?')) {
                return;
            }
            
            try {
                const response = await fetch(`/api/quiz/delete-question.php?id=${id}`, {
                    method: 'DELETE'
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('Question supprimée avec succès', 'success');
                    selectedQuestions.delete(id);
                    loadQuestions();
                } else {
                    showNotification(data.message || 'Erreur lors de la suppression', 'error');
                }
            } catch (error) {
                showNotification('Erreur de connexion', 'error');
            }
        }
        
        // Sauvegarder une question
        async function saveQuestion() {
            const form = document.getElementById('questionForm');
            const questionId = document.getElementById('questionId').value;
            
            // Récupérer les données du formulaire
            const formData = {
                category: document.getElementById('category').value,
                type: document.getElementById('questionType').value,
                difficulty: document.getElementById('difficulty').value,
                points: document.getElementById('points').value,
                exam_id: document.getElementById('examId').value || null,
                tags: document.getElementById('tags').value,
                question: document.getElementById('questionText').value,
                explanation: document.getElementById('explanation').value,
                options: getAnswerOptions(),
                correct_answer: getCorrectAnswer()
            };
            
            // Validation
            if (!formData.question.trim()) {
                showNotification('La question est requise', 'error');
                return;
            }
            
            if (!formData.category.trim()) {
                showNotification('La catégorie est requise', 'error');
                return;
            }
            
            try {
                const url = questionId 
                    ? `/api/quiz/update-question.php?id=${questionId}`
                    : '/api/quiz/add-question.php';
                    
                const method = questionId ? 'PUT' : 'POST';
                
                const response = await fetch(url, {
                    method: method,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification(
                        questionId ? 'Question modifiée avec succès' : 'Question créée avec succès',
                        'success'
                    );
                    closeModal('questionModal');
                    loadQuestions();
                } else {
                    showNotification(data.message || 'Erreur lors de la sauvegarde', 'error');
                }
            } catch (error) {
                showNotification('Erreur de connexion', 'error');
            }
        }
        
        // Mettre à jour les champs selon le type de question
        function updateQuestionFields() {
            const type = document.getElementById('questionType').value;
            const container = document.getElementById('answerOptions');
            
            let html = '';
            
            switch(type) {
                case 'multiple_choice':
                    html = `
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Options de réponse <span class="text-red-500">*</span>
                        </label>
                        <div class="space-y-2" id="optionsList">
                            <div class="flex gap-2">
                                <input type="radio" name="correct" value="0" checked>
                                <input type="text" class="flex-1 px-3 py-2 border rounded-lg" 
                                       placeholder="Option 1" data-option="0">
                                <button type="button" onclick="removeOption(this)" class="text-red-600">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="flex gap-2">
                                <input type="radio" name="correct" value="1">
                                <input type="text" class="flex-1 px-3 py-2 border rounded-lg" 
                                       placeholder="Option 2" data-option="1">
                                <button type="button" onclick="removeOption(this)" class="text-red-600">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="flex gap-2">
                                <input type="radio" name="correct" value="2">
                                <input type="text" class="flex-1 px-3 py-2 border rounded-lg" 
                                       placeholder="Option 3" data-option="2">
                                <button type="button" onclick="removeOption(this)" class="text-red-600">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="flex gap-2">
                                <input type="radio" name="correct" value="3">
                                <input type="text" class="flex-1 px-3 py-2 border rounded-lg" 
                                       placeholder="Option 4" data-option="3">
                                <button type="button" onclick="removeOption(this)" class="text-red-600">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        <button type="button" onclick="addOption()" class="mt-2 text-blue-600 hover:text-blue-800">
                            <i class="fas fa-plus mr-1"></i>Ajouter une option
                        </button>
                    `;
                    break;
                    
                case 'true_false':
                    html = `
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Réponse correcte <span class="text-red-500">*</span>
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input type="radio" name="correct" value="true" checked class="mr-2">
                                <span>Vrai</span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="correct" value="false" class="mr-2">
                                <span>Faux</span>
                            </label>
                        </div>
                    `;
                    break;
                    
                case 'multiple_answers':
                    html = `
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Options de réponse (cochez les bonnes réponses) <span class="text-red-500">*</span>
                        </label>
                        <div class="space-y-2" id="optionsList">
                            <div class="flex gap-2">
                                <input type="checkbox" name="correct" value="0">
                                <input type="text" class="flex-1 px-3 py-2 border rounded-lg" 
                                       placeholder="Option 1" data-option="0">
                                <button type="button" onclick="removeOption(this)" class="text-red-600">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="flex gap-2">
                                <input type="checkbox" name="correct" value="1">
                                <input type="text" class="flex-1 px-3 py-2 border rounded-lg" 
                                       placeholder="Option 2" data-option="1">
                                <button type="button" onclick="removeOption(this)" class="text-red-600">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="flex gap-2">
                                <input type="checkbox" name="correct" value="2">
                                <input type="text" class="flex-1 px-3 py-2 border rounded-lg" 
                                       placeholder="Option 3" data-option="2">
                                <button type="button" onclick="removeOption(this)" class="text-red-600">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="flex gap-2">
                                <input type="checkbox" name="correct" value="3">
                                <input type="text" class="flex-1 px-3 py-2 border rounded-lg" 
                                       placeholder="Option 4" data-option="3">
                                <button type="button" onclick="removeOption(this)" class="text-red-600">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        <button type="button" onclick="addOption()" class="mt-2 text-blue-600 hover:text-blue-800">
                            <i class="fas fa-plus mr-1"></i>Ajouter une option
                        </button>
                    `;
                    break;
                    
                case 'short_answer':
                    html = `
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Réponse(s) acceptée(s) <span class="text-red-500">*</span>
                        </label>
                        <textarea id="acceptedAnswers" rows="3" 
                                  class="w-full px-3 py-2 border rounded-lg" 
                                  placeholder="Entrez les réponses acceptées (une par ligne)"></textarea>
                    `;
                    break;
            }
            
            container.innerHTML = html;
        }
    </script>
