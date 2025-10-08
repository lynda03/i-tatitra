    <!-- JavaScript Partie 2: Affichage des questions -->
    <script>
        // Affichage principal des questions
        function displayQuestions() {
            const container = document.getElementById('questionsContainer');
            const start = (currentPage - 1) * 20;
            const end = start + 20;
            const pageQuestions = filteredQuestions.slice(start, end);
            
            if (pageQuestions.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-12">
                        <i class="fas fa-question-circle text-6xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">Aucune question trouvée</p>
                    </div>
                `;
                return;
            }
            
            if (currentView === 'list') {
                displayListView(container, pageQuestions);
            } else {
                displayGridView(container, pageQuestions);
            }
            
            displayPagination();
        }
        
        // Vue liste
        function displayListView(container, questions) {
            let html = '';
            
            questions.forEach(q => {
                const isSelected = selectedQuestions.has(q.id);
                
                html += `
                    <div class="border rounded-lg p-4 hover:shadow-md transition-shadow ${isSelected ? 'bg-blue-50 border-blue-300' : ''}">
                        <div class="flex items-start gap-4">
                            <input type="checkbox" 
                                   class="mt-1 rounded border-gray-300"
                                   ${isSelected ? 'checked' : ''}
                                   onchange="toggleSelection(${q.id})">
                            
                            <div class="flex-1">
                                <h4 class="font-medium text-gray-900 mb-2">
                                    ${escapeHtml(q.question)}
                                </h4>
                                
                                <div class="flex flex-wrap gap-2 mb-2">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded">
                                        ${q.category}
                                    </span>
                                    <span class="px-2 py-1 bg-gray-100 text-gray-700 text-xs rounded">
                                        ${getTypeLabel(q.type)}
                                    </span>
                                    <span class="px-2 py-1 ${getDifficultyClass(q.difficulty)} text-xs rounded">
                                        ${getDifficultyLabel(q.difficulty)}
                                    </span>
                                    <span class="px-2 py-1 bg-purple-100 text-purple-700 text-xs rounded">
                                        ${q.points} pts
                                    </span>
                                </div>
                            </div>
                            
                            <div class="flex gap-2">
                                <button onclick="editQuestion(${q.id})" 
                                        class="p-2 text-blue-600 hover:bg-blue-100 rounded">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="duplicateQuestion(${q.id})" 
                                        class="p-2 text-purple-600 hover:bg-purple-100 rounded">
                                    <i class="fas fa-copy"></i>
                                </button>
                                <button onclick="deleteQuestion(${q.id})" 
                                        class="p-2 text-red-600 hover:bg-red-100 rounded">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        }
        
        // Vue grille
        function displayGridView(container, questions) {
            let html = '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">';
            
            questions.forEach(q => {
                const isSelected = selectedQuestions.has(q.id);
                
                html += `
                    <div class="border rounded-lg p-4 hover:shadow-lg transition-shadow ${isSelected ? 'bg-blue-50 border-blue-300' : ''}">
                        <div class="flex items-start justify-between mb-3">
                            <input type="checkbox" 
                                   class="rounded border-gray-300"
                                   ${isSelected ? 'checked' : ''}
                                   onchange="toggleSelection(${q.id})">
                            
                            <div class="flex gap-1">
                                <button onclick="editQuestion(${q.id})" 
                                        class="p-1 text-blue-600 hover:bg-blue-100 rounded">
                                    <i class="fas fa-edit text-sm"></i>
                                </button>
                                <button onclick="deleteQuestion(${q.id})" 
                                        class="p-1 text-red-600 hover:bg-red-100 rounded">
                                    <i class="fas fa-trash text-sm"></i>
                                </button>
                            </div>
                        </div>
                        
                        <h4 class="font-medium text-gray-900 mb-2">
                            ${escapeHtml(q.question.substring(0, 100))}...
                        </h4>
                        
                        <div class="flex flex-wrap gap-1 text-xs">
                            <span class="px-2 py-1 bg-gray-100 rounded">
                                ${getTypeLabel(q.type)}
                            </span>
                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded">
                                ${q.points} pts
                            </span>
                        </div>
                    </div>
                `;
            });
            
            html += '</div>';
            container.innerHTML = html;
        }
    </script>
