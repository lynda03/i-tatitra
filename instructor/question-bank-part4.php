    <!-- JavaScript Partie 1: Variables et initialisation -->
    <script>
        // Variables globales
        let currentPage = 1;
        let currentView = 'list';
        let selectedQuestions = new Set();
        let allQuestions = [];
        let filteredQuestions = [];
        
        // Initialisation au chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            loadQuestions();
            setupEventListeners();
        });
        
        // Configuration des écouteurs d'événements
        function setupEventListeners() {
            // Recherche avec délai
            let searchTimeout;
            document.getElementById('searchInput').addEventListener('input', function(e) {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    filterQuestions();
                }, 300);
            });
            
            // Filtres
            document.getElementById('categoryFilter').addEventListener('change', filterQuestions);
            document.getElementById('typeFilter').addEventListener('change', filterQuestions);
            document.getElementById('difficultyFilter').addEventListener('change', filterQuestions);
        }
        
        // Chargement des questions depuis l'API
        async function loadQuestions() {
            try {
                const response = await fetch('/api/quiz/questions.php');
                const data = await response.json();
                
                if (data.success) {
                    allQuestions = data.questions || [];
                    filterQuestions();
                }
            } catch (error) {
                console.error('Erreur:', error);
                showNotification('Erreur lors du chargement', 'error');
            }
        }
        
        // Filtrage des questions
        function filterQuestions() {
            const search = document.getElementById('searchInput').value.toLowerCase();
            const category = document.getElementById('categoryFilter').value;
            const type = document.getElementById('typeFilter').value;
            const difficulty = document.getElementById('difficultyFilter').value;
            
            filteredQuestions = allQuestions.filter(q => {
                let match = true;
                
                if (search) {
                    match = match && (
                        q.question.toLowerCase().includes(search) ||
                        q.category.toLowerCase().includes(search)
                    );
                }
                
                if (category) {
                    match = match && q.category === category;
                }
                
                if (type) {
                    match = match && q.type === type;
                }
                
                if (difficulty) {
                    match = match && q.difficulty === difficulty;
                }
                
                return match;
            });
            
            document.getElementById('filteredCount').textContent = filteredQuestions.length;
            currentPage = 1;
            displayQuestions();
        }
    </script>
