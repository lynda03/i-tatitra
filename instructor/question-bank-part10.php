    <!-- JavaScript Partie 7: Fonctions utilitaires finales -->
    <script>
        // Récupérer les options de réponse
        function getAnswerOptions() {
            const type = document.getElementById('questionType').value;
            
            if (type === 'true_false') {
                return null; // Pas d'options pour vrai/faux
            }
            
            if (type === 'short_answer') {
                const answers = document.getElementById('acceptedAnswers').value;
                return answers.split('\n').map(a => a.trim()).filter(a => a);
            }
            
            // Pour multiple_choice et multiple_answers
            const container = document.getElementById('optionsList');
            if (!container) return [];
            
            const options = [];
            container.querySelectorAll('[data-option]').forEach(input => {
                if (input.value.trim()) {
                    options.push(input.value.trim());
                }
            });
            
            return options;
        }
        
        // Récupérer la réponse correcte
        function getCorrectAnswer() {
            const type = document.getElementById('questionType').value;
            
            if (type === 'true_false') {
                const checked = document.querySelector('input[name="correct"]:checked');
                return checked ? checked.value : null;
            }
            
            if (type === 'short_answer') {
                const answers = document.getElementById('acceptedAnswers').value;
                return answers.split('\n').map(a => a.trim()).filter(a => a);
            }
            
            if (type === 'multiple_choice') {
                const checked = document.querySelector('input[name="correct"]:checked');
                return checked ? parseInt(checked.value) : null;
            }
            
            if (type === 'multiple_answers') {
                const checked = document.querySelectorAll('input[name="correct"]:checked');
                return Array.from(checked).map(c => parseInt(c.value));
            }
            
            return null;
        }
        
        // Charger les options de réponse pour l'édition
        function loadAnswerOptions(question) {
            const type = question.type;
            
            if (type === 'true_false' && question.correct_answer) {
                const radio = document.querySelector(`input[name="correct"][value="${question.correct_answer}"]`);
                if (radio) radio.checked = true;
            }
            
            if (type === 'short_answer' && question.correct_answer) {
                const answers = Array.isArray(question.correct_answer) 
                    ? question.correct_answer 
                    : [question.correct_answer];
                document.getElementById('acceptedAnswers').value = answers.join('\n');
            }
            
            if ((type === 'multiple_choice' || type === 'multiple_answers') && question.options) {
                const container = document.getElementById('optionsList');
                container.innerHTML = '';
                
                question.options.forEach((option, index) => {
                    const inputType = type === 'multiple_answers' ? 'checkbox' : 'radio';
                    const isCorrect = type === 'multiple_answers' 
                        ? question.correct_answer && question.correct_answer.includes(index)
                        : question.correct_answer === index;
                    
                    const optionDiv = document.createElement('div');
                    optionDiv.className = 'flex gap-2';
                    optionDiv.innerHTML = `
                        <input type="${inputType}" name="correct" value="${index}" ${isCorrect ? 'checked' : ''}>
                        <input type="text" class="flex-1 px-3 py-2 border rounded-lg" 
                               value="${escapeHtml(option)}" data-option="${index}">
                        <button type="button" onclick="removeOption(this)" class="text-red-600">
                            <i class="fas fa-times"></i>
                        </button>
                    `;
                    
                    container.appendChild(optionDiv);
                });
            }
        }
        
        // Fermer les modaux avec Echap
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modals = ['importModal', 'exportModal', 'questionModal'];
                modals.forEach(modalId => {
                    const modal = document.getElementById(modalId);
                    if (modal && modal.style.display === 'block') {
                        closeModal(modalId);
                    }
                });
            }
        });
        
        // Fermer les modaux en cliquant en dehors
        window.onclick = function(event) {
            const modals = ['importModal', 'exportModal', 'questionModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target === modal) {
                    closeModal(modalId);
                }
            });
        };
        
        // Gestion du glisser-déposer pour l'import
        const dropZone = document.getElementById('dropZone');
        if (dropZone) {
            dropZone.addEventListener('dragover', function(e) {
                e.preventDefault();
                this.classList.add('border-blue-500', 'bg-blue-50');
            });
            
            dropZone.addEventListener('dragleave', function(e) {
                e.preventDefault();
                this.classList.remove('border-blue-500', 'bg-blue-50');
            });
            
            dropZone.addEventListener('drop', function(e) {
                e.preventDefault();
                this.classList.remove('border-blue-500', 'bg-blue-50');
                
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    document.getElementById('importFile').files = files;
                    const fileName = files[0].name;
                    this.querySelector('p').textContent = `Fichier sélectionné: ${fileName}`;
                    
                    // Détecter automatiquement le format
                    const extension = fileName.split('.').pop().toLowerCase();
                    const formatMap = {
                        'csv': 'csv',
                        'json': 'json',
                        'xml': 'xml',
                        'xlsx': 'excel',
                        'xls': 'excel'
                    };
                    
                    if (formatMap[extension]) {
                        selectImportFormat(formatMap[extension]);
                        const formatOption = document.querySelector(`.format-option[onclick*="${formatMap[extension]}"]`);
                        if (formatOption) {
                            formatOption.classList.add('ring-2', 'ring-blue-500');
                        }
                    }
                }
            });
        }
        
        // Raccourcis clavier
        document.addEventListener('keydown', function(e) {
            // Ctrl+N pour nouvelle question
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                createQuestion();
            }
            
            // Ctrl+E pour export
            if (e.ctrlKey && e.key === 'e') {
                e.preventDefault();
                openExportModal();
            }
            
            // Ctrl+I pour import
            if (e.ctrlKey && e.key === 'i') {
                e.preventDefault();
                openImportModal();
            }
            
            // Ctrl+A pour tout sélectionner
            if (e.ctrlKey && e.key === 'a' && !e.target.matches('input, textarea')) {
                e.preventDefault();
                const selectAll = document.getElementById('selectAll');
                selectAll.checked = true;
                toggleSelectAll();
            }
        });
        
        // Ajuster la hauteur des textareas automatiquement
        document.querySelectorAll('textarea').forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });
        });
        
        // Validation en temps réel
        document.getElementById('points').addEventListener('input', function() {
            const value = parseInt(this.value);
            if (value < 1) this.value = 1;
            if (value > 100) this.value = 100;
        });
        
        // Sauvegarde automatique (optionnel)
        let autoSaveTimer;
        function enableAutoSave() {
            const form = document.getElementById('questionForm');
            form.addEventListener('input', function() {
                clearTimeout(autoSaveTimer);
                autoSaveTimer = setTimeout(() => {
                    // Sauvegarder en brouillon
                    const draft = {
                        category: document.getElementById('category').value,
                        type: document.getElementById('questionType').value,
                        difficulty: document.getElementById('difficulty').value,
                        points: document.getElementById('points').value,
                        question: document.getElementById('questionText').value,
                        timestamp: Date.now()
                    };
                    localStorage.setItem('questionDraft', JSON.stringify(draft));
                    console.log('Brouillon sauvegardé');
                }, 2000);
            });
        }
        
        // Restaurer le brouillon si existant
        function restoreDraft() {
            const draft = localStorage.getItem('questionDraft');
            if (draft) {
                const data = JSON.parse(draft);
                // Vérifier si le brouillon a moins de 24h
                if (Date.now() - data.timestamp < 86400000) {
                    if (confirm('Un brouillon a été trouvé. Voulez-vous le restaurer ?')) {
                        document.getElementById('category').value = data.category || '';
                        document.getElementById('questionType').value = data.type || 'multiple_choice';
                        document.getElementById('difficulty').value = data.difficulty || 'medium';
                        document.getElementById('points').value = data.points || 5;
                        document.getElementById('questionText').value = data.question || '';
                        updateQuestionFields();
                    }
                } else {
                    localStorage.removeItem('questionDraft');
                }
            }
        }
    </script>
