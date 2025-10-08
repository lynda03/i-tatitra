    <!-- JavaScript Partie 4: Gestion des sélections et actions groupées -->
    <script>
        // Toggle sélection d'une question
        function toggleSelection(id) {
            if (selectedQuestions.has(id)) {
                selectedQuestions.delete(id);
            } else {
                selectedQuestions.add(id);
            }
            updateBulkActions();
            displayQuestions(); // Rafraîchir l'affichage
        }
        
        // Toggle sélectionner tout
        function toggleSelectAll() {
            const checkbox = document.getElementById('selectAll');
            
            if (checkbox.checked) {
                // Sélectionner toutes les questions de la page actuelle
                const start = (currentPage - 1) * 20;
                const end = start + 20;
                const pageQuestions = filteredQuestions.slice(start, end);
                
                pageQuestions.forEach(q => {
                    selectedQuestions.add(q.id);
                });
            } else {
                // Désélectionner toutes les questions de la page actuelle
                const start = (currentPage - 1) * 20;
                const end = start + 20;
                const pageQuestions = filteredQuestions.slice(start, end);
                
                pageQuestions.forEach(q => {
                    selectedQuestions.delete(q.id);
                });
            }
            
            updateBulkActions();
            displayQuestions();
        }
        
        // Mettre à jour l'affichage des actions groupées
        function updateBulkActions() {
            const bulkActions = document.getElementById('bulkActions');
            const selectedCount = document.getElementById('selectedCount');
            const selectedCountExport = document.getElementById('selectedCountExport');
            
            const count = selectedQuestions.size;
            
            if (count > 0) {
                bulkActions.style.display = 'block';
                selectedCount.textContent = count;
                if (selectedCountExport) {
                    selectedCountExport.textContent = count;
                }
            } else {
                bulkActions.style.display = 'none';
            }
            
            // Mettre à jour l'état de la checkbox "Tout sélectionner"
            const selectAll = document.getElementById('selectAll');
            const start = (currentPage - 1) * 20;
            const end = start + 20;
            const pageQuestions = filteredQuestions.slice(start, end);
            const pageIds = pageQuestions.map(q => q.id);
            const allSelected = pageIds.length > 0 && pageIds.every(id => selectedQuestions.has(id));
            
            selectAll.checked = allSelected;
        }
        
        // Actions groupées
        async function bulkAddToExam() {
            if (selectedQuestions.size === 0) {
                showNotification('Veuillez sélectionner au moins une question', 'error');
                return;
            }
            
            // Ouvrir un modal pour sélectionner l'examen
            const examId = prompt('Entrez l\'ID de l\'examen:');
            if (!examId) return;
            
            try {
                const response = await fetch('/api/quiz/bulk-add-to-exam.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        exam_id: examId,
                        question_ids: Array.from(selectedQuestions)
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('Questions ajoutées à l\'examen', 'success');
                    selectedQuestions.clear();
                    updateBulkActions();
                    displayQuestions();
                } else {
                    showNotification(data.message || 'Erreur lors de l\'ajout', 'error');
                }
            } catch (error) {
                showNotification('Erreur de connexion', 'error');
            }
        }
        
        function bulkExport() {
            if (selectedQuestions.size === 0) {
                showNotification('Veuillez sélectionner au moins une question', 'error');
                return;
            }
            
            // Ouvrir le modal d'export avec les questions sélectionnées
            openModal('exportModal');
        }
        
        async function bulkDuplicate() {
            if (selectedQuestions.size === 0) {
                showNotification('Veuillez sélectionner au moins une question', 'error');
                return;
            }
            
            if (!confirm(`Dupliquer ${selectedQuestions.size} question(s) ?`)) {
                return;
            }
            
            try {
                const response = await fetch('/api/quiz/bulk-duplicate.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        question_ids: Array.from(selectedQuestions)
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('Questions dupliquées avec succès', 'success');
                    selectedQuestions.clear();
                    loadQuestions();
                } else {
                    showNotification(data.message || 'Erreur lors de la duplication', 'error');
                }
            } catch (error) {
                showNotification('Erreur de connexion', 'error');
            }
        }
        
        async function bulkDelete() {
            if (selectedQuestions.size === 0) {
                showNotification('Veuillez sélectionner au moins une question', 'error');
                return;
            }
            
            if (!confirm(`Supprimer ${selectedQuestions.size} question(s) ? Cette action est irréversible.`)) {
                return;
            }
            
            try {
                const response = await fetch('/api/quiz/bulk-delete.php', {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        question_ids: Array.from(selectedQuestions)
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('Questions supprimées avec succès', 'success');
                    selectedQuestions.clear();
                    loadQuestions();
                } else {
                    showNotification(data.message || 'Erreur lors de la suppression', 'error');
                }
            } catch (error) {
                showNotification('Erreur de connexion', 'error');
            }
        }
    </script>
