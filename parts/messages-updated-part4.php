    
    <!-- Modal pour nouvelle conversation -->
    <div id="newConversationModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="bg-white rounded-lg max-w-md w-full p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-semibold">Nouvelle conversation</h3>
                    <button onclick="closeNewConversationModal()" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <div class="mb-4">
                    <input type="text" 
                           id="searchUsersInput" 
                           placeholder="Rechercher un utilisateur..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>
                
                <div id="usersList" class="max-h-64 overflow-y-auto">
                    <!-- Users list will be loaded here -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal pour upload de fichier -->
    <div id="fileUploadModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="bg-white rounded-lg max-w-lg w-full p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-semibold">Envoyer un fichier</h3>
                    <button onclick="closeFileUploadModal()" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Sélectionner un fichier</label>
                    <input type="file" 
                           id="fileInput"
                           accept="image/*,.pdf,.doc,.docx,.txt,.zip"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                    <p class="text-xs text-gray-500 mt-1">Max 10MB. Formats: Images, PDF, Word, TXT, ZIP</p>
                </div>
                
                <div id="filePreview" class="mb-4">
                    <!-- File preview will be shown here -->
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Légende (optionnel)</label>
                    <input type="text" 
                           id="fileCaption"
                           placeholder="Ajouter une description..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button onclick="closeFileUploadModal()" 
                            class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        Annuler
                    </button>
                    <button id="sendFileButton" 
                            onclick="sendFile()"
                            class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700">
                        <i class="fas fa-paper-plane mr-2"></i>Envoyer
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Include JavaScript -->
    <script>
        // Set current user ID from PHP session
        const currentUserId = <?php echo $_SESSION['user_id']; ?>;
    </script>
    <script src="assets/js/messages-enhanced.js"></script>
</body>
</html>
