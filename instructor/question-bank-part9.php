    <!-- JavaScript Partie 6: Gestion des modaux et import/export -->
    <script>
        // Gestion des modaux
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // Import de questions
        function openImportModal() {
            openModal('importModal');
        }
        
        function selectImportFormat(format) {
            document.querySelectorAll('.format-option').forEach(option => {
                option.classList.remove('ring-2', 'ring-blue-500');
            });
            event.currentTarget.classList.add('ring-2', 'ring-blue-500');
            document.getElementById('selectedFormat').value = format;
        }
        
        async function processImport() {
            const fileInput = document.getElementById('importFile');
            const format = document.getElementById('selectedFormat').value;
            const examId = document.getElementById('importExamId').value;
            
            if (!fileInput.files[0]) {
                showNotification('Veuillez sélectionner un fichier', 'error');
                return;
            }
            
            if (!format) {
                showNotification('Veuillez sélectionner un format', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('file', fileInput.files[0]);
            formData.append('format', format);
            if (examId) {
                formData.append('exam_id', examId);
            }
            
            try {
                const response = await fetch('/api/quiz/import-questions.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification(`${data.imported_count} questions importées avec succès`, 'success');
                    closeModal('importModal');
                    loadQuestions();
                } else {
                    showNotification(data.message || 'Erreur lors de l\'import', 'error');
                }
            } catch (error) {
                showNotification('Erreur lors de l\'import', 'error');
            }
        }
        
        // Export de questions
        function openExportModal() {
            const count = selectedQuestions.size;
            
            if (count > 0) {
                document.getElementById('selectedCountExport').textContent = count;
                document.getElementById('exportSelectedOnly').style.display = 'block';
            } else {
                document.getElementById('exportSelectedOnly').style.display = 'none';
            }
            
            openModal('exportModal');
        }
        
        function selectExportFormat(format) {
            document.querySelectorAll('.export-format-option').forEach(option => {
                option.classList.remove('ring-2', 'ring-blue-500');
            });
            event.currentTarget.classList.add('ring-2', 'ring-blue-500');
            document.getElementById('selectedExportFormat').value = format;
        }
        
        async function processExport() {
            const format = document.getElementById('selectedExportFormat').value;
            const includeAnswers = document.getElementById('includeAnswers').checked;
            const includeExplanations = document.getElementById('includeExplanations').checked;
            const includeStats = document.getElementById('includeStats').checked;
            const selectedOnly = document.getElementById('exportSelectedOnly').checked;
            
            if (!format) {
                showNotification('Veuillez sélectionner un format', 'error');
                return;
            }
            
            let url = `/api/quiz/export-questions.php?format=${format}`;
            url += `&include_answers=${includeAnswers}`;
            url += `&include_explanations=${includeExplanations}`;
            url += `&include_stats=${includeStats}`;
            
            if (selectedOnly && selectedQuestions.size > 0) {
                url += `&question_ids=${Array.from(selectedQuestions).join(',')}`;
            }
            
            try {
                const response = await fetch(url);
                
                if (response.ok) {
                    const blob = await response.blob();
                    const contentDisposition = response.headers.get('content-disposition');
                    const filename = contentDisposition 
                        ? contentDisposition.split('filename=')[1].replace(/"/g, '')
                        : `questions_export.${format}`;
                    
                    // Télécharger le fichier
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    
                    showNotification('Export réussi', 'success');
                    closeModal('exportModal');
                } else {
                    const data = await response.json();
                    showNotification(data.message || 'Erreur lors de l\'export', 'error');
                }
            } catch (error) {
                showNotification('Erreur lors de l\'export', 'error');
            }
        }
        
        // Gestion des médias
        function openMediaUpload() {
            document.getElementById('mediaFile').click();
        }
        
        function handleMediaSelect(event) {
            const file = event.target.files[0];
            if (!file) return;
            
            const preview = document.getElementById('mediaPreview');
            const reader = new FileReader();
            
            reader.onload = function(e) {
                let content = '';
                
                if (file.type.startsWith('image/')) {
                    content = `<img src="${e.target.result}" class="max-h-32 rounded">`;
                } else if (file.type.startsWith('video/')) {
                    content = `<video src="${e.target.result}" class="max-h-32 rounded" controls></video>`;
                } else if (file.type.startsWith('audio/')) {
                    content = `<audio src="${e.target.result}" controls></audio>`;
                } else {
                    content = `<div class="p-4 bg-gray-100 rounded">
                                   <i class="fas fa-file text-2xl text-gray-400"></i>
                                   <p class="text-sm text-gray-600 mt-2">${file.name}</p>
                               </div>`;
                }
                
                preview.innerHTML = content;
                preview.style.display = 'block';
            };
            
            reader.readAsDataURL(file);
        }
        
        function removeMedia() {
            document.getElementById('mediaFile').value = '';
            document.getElementById('mediaPreview').innerHTML = '';
            document.getElementById('mediaPreview').style.display = 'none';
        }
        
        // Gestion des options de réponse
        function addOption() {
            const container = document.getElementById('optionsList');
            const type = document.getElementById('questionType').value;
            const optionCount = container.children.length;
            
            const inputType = type === 'multiple_answers' ? 'checkbox' : 'radio';
            
            const optionDiv = document.createElement('div');
            optionDiv.className = 'flex gap-2';
            optionDiv.innerHTML = `
                <input type="${inputType}" name="correct" value="${optionCount}">
                <input type="text" class="flex-1 px-3 py-2 border rounded-lg" 
                       placeholder="Option ${optionCount + 1}" data-option="${optionCount}">
                <button type="button" onclick="removeOption(this)" class="text-red-600">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            container.appendChild(optionDiv);
        }
        
        function removeOption(button) {
            const container = document.getElementById('optionsList');
            if (container.children.length > 2) {
                button.parentElement.remove();
                // Réindexer les options
                Array.from(container.children).forEach((div, index) => {
                    const input = div.querySelector('[data-option]');
                    if (input) {
                        input.setAttribute('data-option', index);
                        input.placeholder = `Option ${index + 1}`;
                    }
                    const radio = div.querySelector('input[type="radio"], input[type="checkbox"]');
                    if (radio) {
                        radio.value = index;
                    }
                });
            } else {
                showNotification('Au moins 2 options sont requises', 'error');
            }
        }
    </script>
