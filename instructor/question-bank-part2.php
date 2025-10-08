        
        <!-- Filtres et recherche -->
        <div class="bg-white rounded-lg shadow mb-6">
            <div class="p-4 border-b">
                <div class="flex flex-wrap gap-4">
                    <div class="flex-1 min-w-[300px]">
                        <div class="relative">
                            <input type="text" id="searchInput" placeholder="Rechercher une question..." 
                                   class="w-full pl-10 pr-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        </div>
                    </div>
                    
                    <select id="categoryFilter" class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>">
                                <?php echo htmlspecialchars($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select id="typeFilter" class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous les types</option>
                        <option value="multiple_choice">Choix Multiple</option>
                        <option value="true_false">Vrai/Faux</option>
                        <option value="multiple_answers">Réponses Multiples</option>
                        <option value="short_answer">Réponse Courte</option>
                    </select>
                    
                    <select id="difficultyFilter" class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Toutes difficultés</option>
                        <option value="easy">Facile</option>
                        <option value="medium">Moyen</option>
                        <option value="hard">Difficile</option>
                    </select>
                    
                    <button onclick="resetFilters()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                        <i class="fas fa-redo mr-2"></i>Réinitialiser
                    </button>
                </div>
            </div>
            
            <!-- Actions en masse -->
            <div class="p-4 border-b bg-gray-50" id="bulkActions" style="display:none;">
                <div class="flex items-center gap-4">
                    <span class="text-sm text-gray-600">
                        <span id="selectedCount">0</span> questions sélectionnées
                    </span>
                    <button onclick="bulkAddToExam()" class="px-3 py-1 bg-blue-500 text-white rounded hover:bg-blue-600">
                        <i class="fas fa-plus-circle mr-1"></i>Ajouter à un examen
                    </button>
                    <button onclick="bulkExport()" class="px-3 py-1 bg-green-500 text-white rounded hover:bg-green-600">
                        <i class="fas fa-download mr-1"></i>Exporter
                    </button>
                    <button onclick="bulkDuplicate()" class="px-3 py-1 bg-purple-500 text-white rounded hover:bg-purple-600">
                        <i class="fas fa-copy mr-1"></i>Dupliquer
                    </button>
                    <button onclick="bulkDelete()" class="px-3 py-1 bg-red-500 text-white rounded hover:bg-red-600">
                        <i class="fas fa-trash mr-1"></i>Supprimer
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Vue des questions -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-4">
                <div class="flex items-center justify-between mb-4">
                    <label class="flex items-center">
                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll()" 
                               class="mr-2 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span class="text-sm text-gray-600">Tout sélectionner</span>
                    </label>
                    
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-gray-600">Affichage:</span>
                        <button onclick="setView('grid')" id="gridView" class="p-2 rounded hover:bg-gray-100">
                            <i class="fas fa-th"></i>
                        </button>
                        <button onclick="setView('list')" id="listView" class="p-2 rounded hover:bg-gray-100 bg-gray-100">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Container des questions -->
                <div id="questionsContainer" class="space-y-4">
                    <!-- Les questions seront chargées ici via JavaScript -->
                </div>
                
                <!-- Pagination -->
                <div id="pagination" class="flex justify-center mt-6">
                    <!-- La pagination sera générée ici -->
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Import -->
    <div id="importModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg max-w-2xl w-full">
                <div class="p-6 border-b">
                    <h3 class="text-xl font-bold">Importer des Questions</h3>
                </div>
                
                <div class="p-6">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Format d'import</label>
                        <select id="importFormat" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="csv">CSV</option>
                            <option value="json">JSON</option>
                            <option value="xml">XML</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Fichier à importer</label>
                        <div id="dropZone" class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center cursor-pointer hover:border-blue-400">
                            <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-4"></i>
                            <p class="text-gray-600">Glissez-déposez votre fichier ici ou cliquez pour parcourir</p>
                            <input type="file" id="importFile" class="hidden" accept=".csv,.json,.xml">
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Ajouter à l'examen (optionnel)</label>
                        <select id="importExamId" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Ne pas ajouter à un examen</option>
                            <?php foreach ($exams as $exam): ?>
                                <option value="<?php echo $exam['id']; ?>">
                                    <?php echo htmlspecialchars($exam['titre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div id="importPreview" class="hidden">
                        <h4 class="font-medium mb-2">Aperçu des questions à importer:</h4>
                        <div id="previewContent" class="max-h-64 overflow-y-auto border rounded p-4 bg-gray-50">
                            <!-- L'aperçu sera affiché ici -->
                        </div>
                    </div>
                </div>
                
                <div class="p-6 border-t flex justify-end gap-3">
                    <button onclick="closeModal('importModal')" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                        Annuler
                    </button>
                    <button onclick="importQuestions()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                        <i class="fas fa-upload mr-2"></i>Importer
                    </button>
                </div>
            </div>
        </div>
    </div>
