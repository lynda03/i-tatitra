    <!-- JavaScript Partie 3: Pagination et utilitaires -->
    <script>
        // Fonction de pagination
        function displayPagination() {
            const totalPages = Math.ceil(filteredQuestions.length / 20);
            const container = document.getElementById('pagination');
            
            if (totalPages <= 1) {
                container.innerHTML = '';
                return;
            }
            
            let html = '<div class="flex gap-2">';
            
            // Bouton précédent
            if (currentPage > 1) {
                html += `
                    <button onclick="changePage(${currentPage - 1})" 
                            class="px-3 py-2 border rounded hover:bg-gray-100">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                `;
            }
            
            // Pages
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
                    const isActive = i === currentPage;
                    html += `
                        <button onclick="changePage(${i})" 
                                class="px-3 py-2 border rounded ${isActive ? 'bg-blue-600 text-white' : 'hover:bg-gray-100'}">
                            ${i}
                        </button>
                    `;
                } else if (i === currentPage - 3 || i === currentPage + 3) {
                    html += '<span class="px-2 py-2">...</span>';
                }
            }
            
            // Bouton suivant
            if (currentPage < totalPages) {
                html += `
                    <button onclick="changePage(${currentPage + 1})" 
                            class="px-3 py-2 border rounded hover:bg-gray-100">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                `;
            }
            
            html += '</div>';
            container.innerHTML = html;
        }
        
        // Changer de page
        function changePage(page) {
            const totalPages = Math.ceil(filteredQuestions.length / 20);
            if (page >= 1 && page <= totalPages) {
                currentPage = page;
                displayQuestions();
            }
        }
        
        // Changer de vue
        function setView(view) {
            currentView = view;
            document.getElementById('gridView').classList.toggle('bg-gray-100', view === 'grid');
            document.getElementById('listView').classList.toggle('bg-gray-100', view === 'list');
            displayQuestions();
        }
        
        // Réinitialiser les filtres
        function resetFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('categoryFilter').value = '';
            document.getElementById('typeFilter').value = '';
            document.getElementById('difficultyFilter').value = '';
            filterQuestions();
        }
        
        // Fonctions utilitaires
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function getTypeLabel(type) {
            const labels = {
                'multiple_choice': 'Choix Multiple',
                'true_false': 'Vrai/Faux',
                'multiple_answers': 'Réponses Multiples',
                'short_answer': 'Réponse Courte'
            };
            return labels[type] || type;
        }
        
        function getDifficultyLabel(difficulty) {
            const labels = {
                'easy': 'Facile',
                'medium': 'Moyen',
                'hard': 'Difficile'
            };
            return labels[difficulty] || difficulty;
        }
        
        function getDifficultyClass(difficulty) {
            const classes = {
                'easy': 'bg-green-100 text-green-700',
                'medium': 'bg-yellow-100 text-yellow-700',
                'hard': 'bg-red-100 text-red-700'
            };
            return classes[difficulty] || 'bg-gray-100 text-gray-700';
        }
        
        function showNotification(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-lg text-white z-50 ${
                type === 'success' ? 'bg-green-500' : 
                type === 'error' ? 'bg-red-500' : 
                'bg-blue-500'
            }`;
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }
    </script>
