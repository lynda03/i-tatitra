    <!-- Modal de création/édition d'examen -->
    <div id="examModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                <div class="sticky top-0 bg-white border-b px-6 py-4 flex justify-between items-center">
                    <h2 class="text-xl font-bold" id="modalTitle">Nouvel Examen</h2>
                    <button onclick="closeExamModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <form id="examForm" class="p-6">
                    <input type="hidden" id="examId" name="examId">
                    
                    <!-- Informations de base -->
                    <div class="mb-6">
                        <h3 class="text-lg font-semibold mb-4">
                            <i class="fas fa-info-circle mr-2 text-blue-600"></i>
                            Informations de base
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Titre de l'examen <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="examTitle" name="title" required
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Cours associé <span class="text-red-500">*</span>
                                </label>
                                <select id="examCourse" name="course_id" required
                                        class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Sélectionnez un cours</option>
                                    <?php foreach ($courses as $course): ?>
                                        <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['titre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Type d'examen <span class="text-red-500">*</span>
                                </label>
                                <select id="examType" name="type" required
                                        class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="quiz">Quiz</option>
                                    <option value="exam">Examen</option>
                                    <option value="practice">Pratique</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Statut
                                </label>
                                <select id="examStatus" name="status"
                                        class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="draft">Brouillon</option>
                                    <option value="active">Actif</option>
                                    <option value="scheduled">Programmé</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Description
                            </label>
                            <textarea id="examDescription" name="description" rows="3"
                                      class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                      placeholder="Description de l'examen..."></textarea>
                        </div>
                    </div>
                    
                    <!-- Paramètres -->
                    <div class="mb-6">
                        <h3 class="text-lg font-semibold mb-4">
                            <i class="fas fa-cog mr-2 text-blue-600"></i>
                            Paramètres
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Durée (minutes) <span class="text-red-500">*</span>
                                </label>
                                <input type="number" id="examDuration" name="duration" min="1" value="60" required
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Note de passage (%)
                                </label>
                                <input type="number" id="passingScore" name="passing_score" min="0" max="100" value="60"
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Tentatives autorisées
                                </label>
                                <input type="number" id="maxAttempts" name="max_attempts" min="1" value="3"
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Date de début
                                </label>
                                <input type="datetime-local" id="startDate" name="start_date"
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Date de fin
                                </label>
                                <input type="datetime-local" id="endDate" name="end_date"
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <!-- Options -->
                        <div class="mt-4 space-y-2">
                            <label class="flex items-center">
                                <input type="checkbox" id="shuffleQuestions" name="shuffle_questions" class="mr-2 rounded text-blue-600">
                                <span class="text-sm">Mélanger les questions</span>
                            </label>
                            
                            <label class="flex items-center">
                                <input type="checkbox" id="shuffleAnswers" name="shuffle_answers" class="mr-2 rounded text-blue-600">
                                <span class="text-sm">Mélanger les réponses</span>
                            </label>
                            
                            <label class="flex items-center">
                                <input type="checkbox" id="showResults" name="show_results" checked class="mr-2 rounded text-blue-600">
                                <span class="text-sm">Afficher les résultats après soumission</span>
                            </label>
                            
                            <label class="flex items-center">
                                <input type="checkbox" id="showCorrectAnswers" name="show_correct_answers" class="mr-2 rounded text-blue-600">
                                <span class="text-sm">Afficher les bonnes réponses</span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Sélection des questions -->
                    <div class="mb-6">
                        <h3 class="text-lg font-semibold mb-4">
                            <i class="fas fa-question-circle mr-2 text-blue-600"></i>
                            Questions de l'examen
                        </h3>
                        
                        <div class="bg-gray-50 rounded-lg p-4 mb-4">
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center space-x-4">
                                    <button type="button" onclick="openQuestionBank()" 
                                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                        <i class="fas fa-database mr-2"></i>
                                        Ajouter depuis la banque
                                    </button>
                                    
                                    <button type="button" onclick="setupRandomSelection()" 
                                            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                                        <i class="fas fa-random mr-2"></i>
                                        Sélection aléatoire
                                    </button>
                                </div>
                                
                                <div class="text-sm text-gray-600">
                                    <span id="questionCount">0</span> questions | 
                                    <span id="totalPoints">0</span> points
                                </div>
                            </div>
                            
                            <!-- Liste des questions sélectionnées -->
                            <div id="selectedQuestions" class="space-y-2 max-h-64 overflow-y-auto">
                                <div class="text-center text-gray-500 py-4">
                                    <i class="fas fa-inbox text-3xl mb-2"></i>
                                    <p>Aucune question sélectionnée</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Boutons d'action -->
                    <div class="flex justify-end space-x-3 pt-4 border-t">
                        <button type="button" onclick="closeExamModal()" 
                                class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Annuler
                        </button>
                        <button type="button" onclick="saveExam(false)" 
                                class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                            Enregistrer comme brouillon
                        </button>
                        <button type="button" onclick="saveExam(true)" 
                                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Enregistrer et publier
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de sélection de questions -->
    <div id="questionBankModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-6xl w-full max-h-[90vh] overflow-hidden">
                <div class="sticky top-0 bg-white border-b px-6 py-4 flex justify-between items-center">
                    <h2 class="text-xl font-bold">Banque de Questions</h2>
                    <button onclick="closeQuestionBank()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <div class="p-6">
                    <!-- Filtres -->
                    <div class="mb-4 grid grid-cols-1 md:grid-cols-4 gap-3">
                        <input type="text" id="questionSearch" placeholder="Rechercher..." 
                               class="px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        
                        <select id="questionCategory" class="px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Toutes les catégories</option>
                        </select>
                        
                        <select id="questionType" class="px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Tous les types</option>
                            <option value="qcm">QCM</option>
                            <option value="vrai_faux">Vrai/Faux</option>
                            <option value="reponse_courte">Réponse courte</option>
                            <option value="essay">Essay</option>
                        </select>
                        
                        <select id="questionDifficulty" class="px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Toutes les difficultés</option>
                            <option value="facile">Facile</option>
                            <option value="moyen">Moyen</option>
                            <option value="difficile">Difficile</option>
                            <option value="expert">Expert</option>
                        </select>
                    </div>
                    
                    <!-- Actions -->
                    <div class="mb-4 flex justify-between items-center">
                        <div>
                            <button onclick="selectAllQuestions()" class="px-3 py-1 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                                <i class="fas fa-check-square mr-1"></i> Tout sélectionner
                            </button>
                            <button onclick="deselectAllQuestions()" class="ml-2 px-3 py-1 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                                <i class="far fa-square mr-1"></i> Tout désélectionner
                            </button>
                        </div>
                        <div class="text-sm text-gray-600">
                            <span id="selectedQuestionsCount">0</span> questions sélectionnées
                        </div>
                    </div>
                    
                    <!-- Liste des questions -->
                    <div class="overflow-y-auto max-h-96 border rounded-lg">
                        <div id="questionBankList" class="divide-y">
                            <!-- Les questions seront chargées ici -->
                        </div>
                    </div>
                    
                    <!-- Boutons -->
                    <div class="mt-4 flex justify-end space-x-3">
                        <button onclick="closeQuestionBank()" 
                                class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Annuler
                        </button>
                        <button onclick="addSelectedQuestionsToExam()" 
                                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            <i class="fas fa-plus mr-2"></i>
                            Ajouter les questions sélectionnées
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
