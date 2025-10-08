<?php 
// Protection contre l'accès direct
if (!isset($results)) {
    header('Location: /');
    exit;
}

$pageTitle = "Recherche - I-Tatitra";
$searchQuery = $_GET['q'] ?? '';

// Définir les couleurs par type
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
    <!-- En-tête de recherche -->
    <div class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white py-12">
        <div class="container mx-auto px-4">
            <h1 class="text-3xl font-bold mb-6 text-center">Recherche de leçons</h1>
            
            <!-- Formulaire de recherche -->
            <form method="GET" action="/I-Tatitra/formations/search" class="max-w-4xl mx-auto">
                <div class="bg-white/10 backdrop-blur rounded-lg p-6">
                    <div class="flex gap-4 mb-4">
                        <input type="text" 
                               name="q" 
                               value="<?php echo htmlspecialchars($searchQuery); ?>"
                               placeholder="Rechercher une leçon, un chapitre, une formation..." 
                               class="flex-1 px-4 py-3 rounded-lg text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit" 
                                class="px-6 py-3 bg-white text-blue-600 rounded-lg font-medium hover:bg-blue-50 transition-colors">
                            <i class="fas fa-search mr-2"></i>
                            Rechercher
                        </button>
                    </div>
                    
                    <!-- Filtres avancés -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <select name="formation" class="px-4 py-2 rounded-lg text-gray-800 bg-white/90">
                            <option value="">Toutes les formations</option>
                            <option value="1" <?php echo ($_GET['formation'] ?? '') == '1' ? 'selected' : ''; ?>>Code de la route</option>
                            <option value="2" <?php echo ($_GET['formation'] ?? '') == '2' ? 'selected' : ''; ?>>Conduite pratique</option>
                            <option value="3" <?php echo ($_GET['formation'] ?? '') == '3' ? 'selected' : ''; ?>>Sécurité routière</option>
                        </select>
                        
                        <select name="type" class="px-4 py-2 rounded-lg text-gray-800 bg-white/90">
                            <option value="">Tous les types</option>
                            <option value="video" <?php echo ($_GET['type'] ?? '') == 'video' ? 'selected' : ''; ?>>Vidéo</option>
                            <option value="texte" <?php echo ($_GET['type'] ?? '') == 'texte' ? 'selected' : ''; ?>>Texte</option>
                            <option value="quiz" <?php echo ($_GET['type'] ?? '') == 'quiz' ? 'selected' : ''; ?>>Quiz</option>
                        </select>
                        
                        <select name="niveau" class="px-4 py-2 rounded-lg text-gray-800 bg-white/90">
                            <option value="">Tous les niveaux</option>
                            <option value="debutant" <?php echo ($_GET['niveau'] ?? '') == 'debutant' ? 'selected' : ''; ?>>Débutant</option>
                            <option value="intermediaire" <?php echo ($_GET['niveau'] ?? '') == 'intermediaire' ? 'selected' : ''; ?>>Intermédiaire</option>
                            <option value="avance" <?php echo ($_GET['niveau'] ?? '') == 'avance' ? 'selected' : ''; ?>>Avancé</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Résultats de recherche -->
    <div class="container mx-auto px-4 py-8">
        <?php if (!empty($searchQuery)): ?>
        <div class="mb-6">
            <p class="text-gray-600">
                <?php echo count($results); ?> résultat(s) trouvé(s) pour 
                <span class="font-semibold">"<?php echo htmlspecialchars($searchQuery); ?>"</span>
            </p>
        </div>
        <?php endif; ?>

        <?php if (empty($results) && !empty($searchQuery)): ?>
        <!-- Aucun résultat -->
        <div class="bg-white rounded-lg shadow-md p-12 text-center">
            <i class="fas fa-search text-6xl text-gray-300 mb-4"></i>
            <h2 class="text-2xl font-semibold text-gray-700 mb-2">Aucun résultat trouvé</h2>
            <p class="text-gray-500 mb-6">
                Essayez avec d'autres mots-clés ou modifiez vos filtres
            </p>
            <a href="/I-Tatitra/formations" 
               class="inline-block px-6 py-3 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                Voir toutes les formations
            </a>
        </div>
        <?php else: ?>
        <!-- Liste des résultats -->
        <div class="space-y-4">
            <?php foreach ($results as $result): 
                $type = strtolower($result['formation_code'] ?? 'default');
                $colorSet = $colors[$type] ?? $colors['default'];
            ?>
            <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition-shadow">
                <div class="p-6">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <!-- Breadcrumb -->
                            <div class="text-sm text-gray-500 mb-2">
                                <span class="<?php echo $colorSet['text']; ?> font-medium">
                                    <?php echo htmlspecialchars($result['formation_nom'] ?? ''); ?>
                                </span>
                                <span class="mx-2">›</span>
                                <span><?php echo htmlspecialchars($result['chapitre_titre'] ?? ''); ?></span>
                            </div>
                            
                            <!-- Titre de la leçon -->
                            <h3 class="text-xl font-semibold text-gray-800 mb-2">
                                <a href="/I-Tatitra/lecon.php?id=<?php echo $result['id']; ?>" 
                                   class="hover:text-blue-600 transition-colors">
                                    <?php echo htmlspecialchars($result['titre']); ?>
                                </a>
                            </h3>
                            
                            <!-- Description avec mise en évidence -->
                            <p class="text-gray-600 mb-4">
                                <?php 
                                $description = $result['description'] ?? '';
                                if (!empty($searchQuery)) {
                                    // Mise en évidence du terme recherché
                                    $highlighted = preg_replace(
                                        '/(' . preg_quote($searchQuery, '/') . ')/i',
                                        '<mark class="bg-yellow-200">$1</mark>',
                                        htmlspecialchars($description)
                                    );
                                    echo $highlighted;
                                } else {
                                    echo htmlspecialchars($description);
                                }
                                ?>
                            </p>
                            
                            <!-- Métadonnées -->
                            <div class="flex items-center gap-4 text-sm text-gray-500">
                                <span>
                                    <i class="fas fa-clock mr-1"></i>
                                    <?php echo $result['duree'] ?? 0; ?> min
                                </span>
                                <?php if (!empty($result['type'])): ?>
                                <span>
                                    <i class="fas fa-tag mr-1"></i>
                                    <?php echo ucfirst($result['type']); ?>
                                </span>
                                <?php endif; ?>
                                <?php if (!empty($result['niveau'])): ?>
                                <span>
                                    <i class="fas fa-signal mr-1"></i>
                                    <?php echo ucfirst($result['niveau']); ?>
                                </span>
                                <?php endif; ?>
                                <?php if (isset($result['completed']) && $result['completed']): ?>
                                <span class="text-green-600">
                                    <i class="fas fa-check-circle mr-1"></i>
                                    Complété
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Action -->
                        <div class="ml-6">
                            <a href="/I-Tatitra/lecon.php?id=<?php echo $result['id']; ?>" 
                               class="inline-block px-4 py-2 bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> text-white rounded-lg hover:opacity-90 transition-opacity">
                                <?php echo isset($result['progression']) && $result['progression'] > 0 ? 'Continuer' : 'Commencer'; ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Suggestions si peu de résultats -->
        <?php if (count($results) < 3 && !empty($searchQuery)): ?>
        <div class="mt-8 p-6 bg-blue-50 rounded-lg">
            <h3 class="font-semibold text-blue-900 mb-2">
                <i class="fas fa-lightbulb mr-2"></i>
                Suggestions
            </h3>
            <p class="text-blue-700 mb-3">
                Vous pourriez également être intéressé par :
            </p>
            <div class="flex flex-wrap gap-2">
                <a href="/I-Tatitra/formations/search?q=signalisation" 
                   class="px-3 py-1 bg-white text-blue-600 rounded-full text-sm hover:bg-blue-100 transition-colors">
                    Signalisation
                </a>
                <a href="/I-Tatitra/formations/search?q=priorité" 
                   class="px-3 py-1 bg-white text-blue-600 rounded-full text-sm hover:bg-blue-100 transition-colors">
                    Règles de priorité
                </a>
                <a href="/I-Tatitra/formations/search?q=stationnement" 
                   class="px-3 py-1 bg-white text-blue-600 rounded-full text-sm hover:bg-blue-100 transition-colors">
                    Stationnement
                </a>
                <a href="/I-Tatitra/formations/search?q=conduite" 
                   class="px-3 py-1 bg-white text-blue-600 rounded-full text-sm hover:bg-blue-100 transition-colors">
                    Conduite pratique
                </a>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script>
// Auto-submit lors du changement de filtres
document.querySelectorAll('select').forEach(select => {
    select.addEventListener('change', function() {
        this.form.submit();
    });
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
