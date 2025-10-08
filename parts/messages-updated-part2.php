    
    <div class="container mx-auto px-4 py-6">
        <div class="bg-white rounded-lg shadow-lg overflow-hidden" style="height: calc(100vh - 200px);">
            <div class="flex h-full">
                <!-- Sidebar des conversations -->
                <div class="w-1/3 border-r border-gray-200 flex flex-col">
                    <!-- Header de la sidebar -->
                    <div class="p-4 border-b border-gray-200">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-xl font-semibold">Messages</h2>
                            <button onclick="openNewConversationModal()" 
                                    class="bg-purple-600 text-white px-3 py-1 rounded-lg hover:bg-purple-700 transition">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        
                        <!-- Barre de recherche -->
                        <div class="relative">
                            <input type="text" 
                                   id="searchConversations" 
                                   placeholder="Rechercher une conversation..."
                                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        </div>
                    </div>
                    
                    <!-- Liste des conversations -->
                    <div id="conversationsList" class="flex-1 overflow-y-auto custom-scrollbar">
                        <div class="p-4 text-center text-gray-500">
                            <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                            <p>Chargement des conversations...</p>
                        </div>
                    </div>
                </div>
                
                <!-- Zone principale de chat -->
                <div class="flex-1 flex flex-col">
                    <!-- Empty state -->
                    <div id="emptyState" class="flex items-center justify-center h-full text-gray-400">
                        <div class="text-center">
                            <i class="fas fa-comments text-6xl mb-4"></i>
                            <p class="text-xl">Aucune conversation sélectionnée</p>
                            <p class="mt-2">Choisissez une conversation ou démarrez-en une nouvelle</p>
                        </div>
                    </div>
                    
                    <!-- Chat container (hidden by default) -->
                    <div id="chatContainer" class="hidden flex flex-col h-full">
                        <!-- Header du chat -->
                        <div class="p-4 border-b border-gray-200 bg-gradient-to-r from-purple-50 to-indigo-50">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <img id="chatUserAvatar" src="/assets/images/default-avatar.png" 
                                         alt="Avatar" 
                                         class="w-10 h-10 rounded-full mr-3">
                                    <div>
                                        <h3 id="chatUserName" class="font-semibold text-gray-900">Nom de l'utilisateur</h3>
                                        <p class="text-sm text-gray-600">En ligne</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <button class="text-gray-600 hover:text-gray-800">
                                        <i class="fas fa-phone"></i>
                                    </button>
                                    <button class="text-gray-600 hover:text-gray-800">
                                        <i class="fas fa-video"></i>
                                    </button>
                                    <button class="text-gray-600 hover:text-gray-800">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
