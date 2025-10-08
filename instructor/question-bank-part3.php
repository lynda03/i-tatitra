    <!-- Modal Export -->
    <div id="exportModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg max-w-2xl w-full">
                <div class="p-6 border-b">
                    <h3 class="text-xl font-bold">Exporter des Questions</h3>
                </div>
                
                <div class="p-6">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Format d'export</label>
                        <select id="exportFormat" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="csv">CSV</option>
                            <option value="json">JSON</option>
                            <option value="xml">XML</option>
                            <option value="excel">Excel (XLSX)</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Questions à exporter</label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input type="radio" name="exportScope" value="all" checked class="mr-2">
                                <span>Toutes les questions (<?php echo $stats['total']; ?>)</span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="exportScope" value="filtered" class="mr-2">
                                <span>Questions filtrées (<span id="filteredCount">0</span>)</span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="exportScope" value="selected" class="mr-2">
                                <span>Questions sélectionnées (<span id="selectedCountExport">0</span>)</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Options d'export</label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input type="checkbox" id="includeAnswers" checked class="mr-2">
                                <span>Inclure les réponses</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" id="includeExplanations" checked class="mr-2">
                                <span>Inclure les explications</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" id="includeStats" class="mr-2">
                                <span>Inclure les statistiques d'utilisation</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" id="includeMedia" class="mr-2">
                                <span>Inclure les liens média</span>
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="p-6 border-t flex justify-end gap-3">
                    <button onclick="closeModal('exportModal')" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                        Annuler
                    </button>
                    <button onclick="exportQuestions()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-download mr-2"></i>Exporter
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Créer/Modifier Question -->
    <div id="questionModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b sticky top-0 bg-white">
                    <h3 class="text-xl font-bold" id="modalTitle">Nouvelle Question</h3>
                </div>
                
                <form id="questionForm" class="p-6">
                    <input type="hidden" id="questionId" value="">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Colonne gauche -->
                        <div>
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Catégorie <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="category" list="categoryList" required
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <datalist id="categoryList">
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat); ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Type de question <span class="text-red-500">*</span>
                                </label>
                                <select id="questionType" required onchange="updateQuestionFields()"
                                        class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="multiple_choice">Choix Multiple</option>
                                    <option value="true_false">Vrai/Faux</option>
                                    <option value="multiple_answers">Réponses Multiples</option>
                                    <option value="short_answer">Réponse Courte</option>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Difficulté <span class="text-red-500">*</span>
                                </label>
                                <select id="difficulty" required
                                        class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="easy">Facile (1-3 points)</option>
                                    <option value="medium">Moyen (4-6 points)</option>
                                    <option value="hard">Difficile (7-10 points)</option>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Points
                                </label>
                                <input type="number" id="points" min="1" max="10" value="5"
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <!-- Colonne droite -->
                        <div>
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Examen (optionnel)
                                </label>
                                <select id="examId"
                                        class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Aucun examen sélectionné</option>
                                    <?php foreach ($exams as $exam): ?>
                                        <option value="<?php echo $exam['id']; ?>">
                                            <?php echo htmlspecialchars($exam['titre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Tags (séparés par des virgules)
                                </label>
                                <input type="text" id="tags" placeholder="Ex: mathématiques, algèbre, équations"
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Média (optionnel)
                                </label>
                                <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center">
                                    <input type="file" id="mediaFile" accept="image/*,video/*,audio/*" class="hidden">
                                    <button type="button" onclick="document.getElementById('mediaFile').click()"
                                            class="px-4 py-2 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200">
                                        <i class="fas fa-upload mr-2"></i>Choisir un fichier
                                    </button>
                                    <div id="mediaPreview" class="mt-4 hidden">
                                        <!-- Aperçu du média -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Question <span class="text-red-500">*</span>
                        </label>
                        <textarea id="questionText" rows="3" required
                                  class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                  placeholder="Entrez votre question ici..."></textarea>
                    </div>
                    
                    <!-- Options de réponse (dynamique selon le type) -->
                    <div id="answerOptions" class="mb-6">
                        <!-- Les options seront générées dynamiquement -->
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Explication (optionnelle)
                        </label>
                        <textarea id="explanation" rows="3"
                                  class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                  placeholder="Expliquez pourquoi cette réponse est correcte..."></textarea>
                    </div>
                </form>
                
                <div class="p-6 border-t sticky bottom-0 bg-white flex justify-end gap-3">
                    <button onclick="closeModal('questionModal')" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                        Annuler
                    </button>
                    <button onclick="saveQuestion()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Enregistrer
                    </button>
                </div>
            </div>
        </div>
    </div>
