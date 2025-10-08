<?php 
// Protection contre l'accès direct
if (!isset($formations)) {
    header('Location: /');
    exit;
}

$pageTitle = "Formations - I-Tatitra";
$description = "Découvrez nos formations complètes pour apprendre le code de la route";

// Définir les couleurs par type de formation
$colors = [
    'code' => ['from' => 'from-blue-500', 'to' => 'to-cyan-500', 'bg' => 'bg-blue-100', 'text' => 'text-blue-700'],
    'conduite' => ['from' => 'from-green-500', 'to' => 'to-emerald-500', 'bg' => 'bg-green-100', 'text' => 'text-green-700'],
    'securite' => ['from' => 'from-orange-500', 'to' => 'to-red-500', 'bg' => 'bg-orange-100', 'text' => 'text-orange-700'],
    'mecanique' => ['from' => 'from-purple-500', 'to' => 'to-pink-500', 'bg' => 'bg-purple-100', 'text' => 'text-purple-700'],
    'default' => ['from' => 'from-gray-500', 'to' => 'to-gray-700', 'bg' => 'bg-gray-100', 'text' => 'text-gray-700']
];

include __DIR__ . '/../layouts/header.php';
?>

<div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100">
    <!-- Hero Section -->
    <div class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white py-16">
        <div class="container mx-auto px-4">
            <div class="max-w-4xl mx-auto text-center">
                <h1 class="text-4xl md:text-5xl font-bold mb-4">
                    Nos Formations
                </h1>
                <p class="text-xl md:text-2xl text-blue-100">
                    Apprenez le code de la route à votre rythme avec nos formations complètes et interactives
                </p>
                
                <!-- Statistiques globales -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-8">
                    <div class="bg-white/10 rounded-lg p-4 backdrop-blur">
                        <div class="text-3xl font-bold"><?php echo count($formations); ?></div>
                        <div class="text-sm text-blue-100">Formations</div>
                    </div>
                    <div class="bg-white/10 rounded-lg p-4 backdrop-blur">
                        <div class="text-3xl font-bold">
                            <?php 
                            $totalChapters = 0;
                            foreach($formations as $f) {
                                $totalChapters += $f['stats']['total_chapitres'] ?? 0;
                            }
                            echo $totalChapters;
                            ?>
                        </div>
                        <div class="text-sm text-blue-100">Chapitres</div>
                    </div>
                    <div class="bg-white/10 rounded-lg p-4 backdrop-blur">
                        <div class="text-3xl font-bold">
                            <?php 
                            $totalLessons = 0;
                            foreach($formations as $f) {
                                $totalLessons += $f['stats']['total_lecons'] ?? 0;
                            }
                            echo $totalLessons;
                            ?>
                        </div>
                        <div class="text-sm text-blue-100">Leçons</div>
                    </div>
                    <div class="bg-white/10 rounded-lg p-4 backdrop-blur">
                        <div class="text-3xl font-bold">
                            <?php 
                            $totalHours = 0;
                            foreach($formations as $f) {
                                $totalHours += ($f['duree'] ?? 0);
                            }
                            echo $totalHours;
                            ?>h
                        </div>
                        <div class="text-sm text-blue-100">de contenu</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtres -->
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <div class="flex flex-wrap gap-4 items-center">
                <button onclick="filterFormations('all')" 
                        class="filter-btn px-4 py-2 rounded-lg font-medium transition-colors bg-blue-500 text-white">
                    Toutes
                </button>
                <button onclick="filterFormations('code')" 
                        class="filter-btn px-4 py-2 rounded-lg font-medium transition-colors bg-gray-200 text-gray-700 hover:bg-gray-300">
                    Code de la route
                </button>
                <button onclick="filterFormations('conduite')" 
                        class="filter-btn px-4 py-2 rounded-lg font-medium transition-colors bg-gray-200 text-gray-700 hover:bg-gray-300">
                    Conduite
                </button>
                <button onclick="filterFormations('securite')" 
                        class="filter-btn px-4 py-2 rounded-lg font-medium transition-colors bg-gray-200 text-gray-700 hover:bg-gray-300">
                    Sécurité
                </button>
                <button onclick="filterFormations('mecanique')" 
                        class="filter-btn px-4 py-2 rounded-lg font-medium transition-colors bg-gray-200 text-gray-700 hover:bg-gray-300">
                    Mécanique
                </button>
                
                <!-- Recherche -->
                <div class="ml-auto">
                    <input type="text" 
                           id="searchInput"
                           placeholder="Rechercher une formation..." 
                           class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           onkeyup="searchFormations()">
                </div>
            </div>
        </div>

        <!-- Grille des formations -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="formationsGrid">
            <?php foreach ($formations as $formation): 
                $type = strtolower($formation['code'] ?? 'default');
                $colorSet = $colors[$type] ?? $colors['default'];
                $progress = $formation['progress']['percentage'] ?? 0;
                $isEnrolled = isset($formation['progress']);
            ?>
            <div class="formation-card bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1"
                 data-type="<?php echo $type; ?>"
                 data-name="<?php echo strtolower($formation['nom']); ?>">
                
                <!-- Image d'en-tête avec gradient -->
                <div class="h-48 bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> relative">
                    <div class="absolute inset-0 bg-black/20"></div>
                    <div class="absolute bottom-4 left-4 right-4">
                        <h3 class="text-2xl font-bold text-white mb-2">
                            <?php echo htmlspecialchars($formation['nom']); ?>
                        </h3>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-1 bg-white/20 backdrop-blur rounded text-xs text-white">
                                <?php echo $formation['stats']['total_chapitres'] ?? 0; ?> chapitres
                            </span>
                            <span class="px-2 py-1 bg-white/20 backdrop-blur rounded text-xs text-white">
                                <?php echo $formation['stats']['total_lecons'] ?? 0; ?> leçons
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Contenu de la carte -->
                <div class="p-6">
                    <!-- Description -->
                    <p class="text-gray-600 mb-4 line-clamp-3">
                        <?php echo htmlspecialchars($formation['description'] ?? 'Formation complète et interactive'); ?>
                    </p>
                    
                    <!-- Statistiques -->
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div class="text-center">
                            <div class="text-2xl font-bold <?php echo $colorSet['text']; ?>">
                                <?php echo $formation['duree'] ?? 0; ?>h
                            </div>
                            <div class="text-xs text-gray-500">Durée totale</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold <?php echo $colorSet['text']; ?>">
                                <?php echo $formation['stats']['apprenants'] ?? 0; ?>
                            </div>
                            <div class="text-xs text-gray-500">Apprenants</div>
                        </div>
                    </div>
                    
                    <?php if ($isEnrolled): ?>
                    <!-- Barre de progression -->
                    <div class="mb-4">
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-gray-600">Progression</span>
                            <span class="font-medium <?php echo $colorSet['text']; ?>"><?php echo $progress; ?>%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> h-2 rounded-full transition-all duration-500"
                                 style="width: <?php echo $progress; ?>%"></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Actions -->
                    <div class="flex gap-2">
                        <?php if ($isEnrolled): ?>
                        <a href="/I-Tatitra/formation.php?id=<?php echo $formation['id']; ?>" 
                           class="flex-1 text-center px-4 py-3 bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> text-white rounded-lg font-medium hover:opacity-90 transition-opacity">
                            Continuer
                        </a>
                        <?php else: ?>
                        <a href="/I-Tatitra/formation.php?id=<?php echo $formation['id']; ?>" 
                           class="flex-1 text-center px-4 py-3 bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> text-white rounded-lg font-medium hover:opacity-90 transition-opacity">
                            Commencer
                        </a>
                        <?php endif; ?>
                        <button onclick="toggleFavorite(<?php echo $formation['id']; ?>)"
                                class="px-4 py-3 <?php echo $colorSet['bg'] . ' ' . $colorSet['text']; ?> rounded-lg hover:opacity-80 transition-opacity">
                            <i class="fas fa-heart"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($formations)): ?>
        <div class="text-center py-12">
            <i class="fas fa-graduation-cap text-6xl text-gray-300 mb-4"></i>
            <p class="text-xl text-gray-500">Aucune formation disponible pour le moment</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Filtrage des formations
function filterFormations(type) {
    const cards = document.querySelectorAll('.formation-card');
    const buttons = document.querySelectorAll('.filter-btn');
    
    // Mise à jour des boutons
    buttons.forEach(btn => {
        btn.classList.remove('bg-blue-500', 'text-white');
        btn.classList.add('bg-gray-200', 'text-gray-700');
    });
    event.target.classList.remove('bg-gray-200', 'text-gray-700');
    event.target.classList.add('bg-blue-500', 'text-white');
    
    // Filtrage des cartes
    cards.forEach(card => {
        if (type === 'all' || card.dataset.type === type) {
            card.style.display = 'block';
            setTimeout(() => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 10);
        } else {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            setTimeout(() => {
                card.style.display = 'none';
            }, 300);
        }
    });
}

// Recherche de formations
function searchFormations() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const cards = document.querySelectorAll('.formation-card');
    
    cards.forEach(card => {
        const name = card.dataset.name;
        if (name.includes(searchTerm)) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

// Toggle favori
async function toggleFavorite(formationId) {
    try {
        const response = await fetch('/I-Tatitra/api/favoris-formation.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ formation_id: formationId })
        });
        
        const data = await response.json();
        if (data.success) {
            // Mettre à jour l'interface
            event.target.classList.toggle('text-red-500');
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
