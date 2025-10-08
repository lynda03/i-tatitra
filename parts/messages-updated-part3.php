                        
                        <!-- Zone des messages -->
                        <div id="messagesList" class="flex-1 overflow-y-auto custom-scrollbar p-4 bg-gray-50">
                            <!-- Messages will be displayed here -->
                        </div>
                        
                        <!-- Typing indicator -->
                        <div id="typingIndicator" class="hidden px-4 py-2">
                            <!-- Typing animation will be shown here -->
                        </div>
                        
                        <!-- Zone de saisie -->
                        <div class="p-4 border-t border-gray-200 bg-white">
                            <div class="flex items-center space-x-2">
                                <button id="attachButton" class="text-gray-600 hover:text-purple-600 transition">
                                    <i class="fas fa-paperclip text-xl"></i>
                                </button>
                                <button class="text-gray-600 hover:text-purple-600 transition">
                                    <i class="fas fa-smile text-xl"></i>
                                </button>
                                <input type="text" 
                                       id="messageInput"
                                       placeholder="Tapez votre message..."
                                       class="flex-1 px-4 py-2 border border-gray-300 rounded-full focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <button id="sendButton" 
                                        class="bg-purple-600 text-white px-4 py-2 rounded-full hover:bg-purple-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
