<?php 
// Protection contre l'accès direct
if (!isset($formation)) {
    header('Location: /');
    exit;
}

$pageTitle = htmlspecialchars($formation['nom']) . " - I-Tatitra";
$description = htmlspecialchars($formation['description'] ?? '');

// Définir les couleurs par type
$colors = [
    'code' => ['from' => 'from-blue-500', 'to' => 'to-cyan-500', 'bg' => 'bg-blue-100', 'text' => 'text-blue-700'],
    'conduite' => ['from' => 'from-green-500', 'to' => 'to-emerald-500', 'bg' => 'bg-green-100', 'text' => 'text-green-700'],
    'securite' => ['from' => 'from-orange-500', 'to' => 'to-red-500', 'bg' => 'bg-orange-100', 'text' => 'text-orange-700'],
    'mecanique' => ['from' => 'from-purple-500', 'to' => 'to-pink-500', 'bg' => 'bg-purple-100', 'text' => 'text-purple-700'],
    'default' => ['from' => 'from-gray-500', 'to' => 'to-gray-700', 'bg' => 'bg-gray-100', 'text' => 'text-gray-700']
];

$type = strtolower($formation['code'] ?? 'default');
$colorSet = $colors[$type] ?? $colors['default'];
$progress = $formation['progress']['percentage'] ?? 0;

include __DIR__ . '/../layouts/header.php';
?>

<div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100">
    <!-- Hero Section avec informations de la formation -->
    <div class="bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> text-white">
        <div class="container mx-auto px-4 py-12">
            <!-- Breadcrumb -->
            <nav class="text-sm mb-6 text-white/80">
                <a href="/I-Tatitra" class="hover:text-white">Accueil</a>
                <span class="mx-2">/</span>
                <a href="/I-Tatitra/formations" class="hover:text-white">Formations</a>
                <span class="mx-2">/</span>
                <span class="text-white"><?php echo htmlspecialchars($formation['nom']); ?></span>
            </nav>

            <div class="grid md:grid-cols-3 gap-8">
                <!-- Informations principales -->
                <div class="md:col-span-2">
                    <h1 class="text-4xl md:text-5xl font-bold mb-4">
                        <?php echo htmlspecialchars($formation['nom']); ?>
                    </h1>
                    <p class="text-xl text-white/90 mb-6">
                        <?php echo htmlspecialchars($formation['description'] ?? ''); ?>
                    </p>
                    
                    <!-- Badges -->
                    <div class="flex flex-wrap gap-2 mb-6">
                        <span class="px-3 py-1 bg-white/20 backdrop-blur rounded-full text-sm">
                            <i class="fas fa-book mr-1"></i>
                            <?php echo $formation['stats']['total_chapitres'] ?? 0; ?> chapitres
                        </span>
                        <span class="px-3 py-1 bg-white/20 backdrop-blur rounded-full text-sm">
                            <i class="fas fa-video mr-1"></i>
                            <?php echo $formation['stats']['total_lecons'] ?? 0; ?> leçons
                        </span>
                        <span class="px-3 py-1 bg-white/20 backdrop-blur rounded-full text-sm">
                            <i class="fas fa-clock mr-1"></i>
                            <?php echo $formation['duree'] ?? 0; ?> heures
                        </span>
                        <span class="px-3 py-1 bg-white/20 backdrop-blur rounded-full text-sm">
                            <i class="fas fa-users mr-1"></i>
                            <?php echo $formation['stats']['apprenants'] ?? 0; ?> apprenants
                        </span>
                    </div>

                    <!-- Barre de progression globale -->
                    <?php if (isset($formation['progress'])): ?>
                    <div class="bg-white/10 backdrop-blur rounded-lg p-4">
                        <div class="flex justify-between text-sm mb-2">
                            <span>Progression globale</span>
                            <span class="font-bold"><?php echo $progress; ?>%</span>
                        </div>
                        <div class="w-full bg-white/20 rounded-full h-3">
                            <div class="bg-white h-3 rounded-full transition-all duration-500"
                                 style="width: <?php echo $progress; ?>%"></div>
                        </div>
                        <div class="mt-2 text-sm text-white/80">
                            <?php echo $formation['progress']['completed_lessons'] ?? 0; ?> / 
                            <?php echo $formation['stats']['total_lecons'] ?? 0; ?> leçons complétées
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Card statistiques -->
                <div class="bg-white/10 backdrop-blur rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4">Statistiques</h3>
                    <div class="space-y-4">
                        <div>
                            <div class="text-3xl font-bold"><?php echo $formation['stats']['moyenne_note'] ?? 0; ?>/5</div>
                            <div class="text-sm text-white/80">Note moyenne</div>
                            <div class="flex mt-1">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star text-yellow-400 <?php echo $i <= ($formation['stats']['moyenne_note'] ?? 0) ? '' : 'opacity-30'; ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div>
                            <div class="text-3xl font-bold"><?php echo $formation['stats']['taux_completion'] ?? 0; ?>%</div>
                            <div class="text-sm text-white/80">Taux de complétion moyen</div>
                        </div>
                        <div>
                            <div class="text-3xl font-bold"><?php echo $formation['stats']['temps_moyen'] ?? 0; ?>h</div>
                            <div class="text-sm text-white/80">Temps moyen passé</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contenu principal -->
    <div class="container mx-auto px-4 py-8">
        <!-- Chapitres -->
        <div class="mb-8">
            <h2 class="text-2xl font-bold mb-6 text-gray-800">Programme de la formation</h2>
            
            <div class="space-y-4">
                <?php foreach ($formation['chapitres'] as $index => $chapitre): 
                    $chapitreProgress = $chapitre['progress']['percentage'] ?? 0;
                    $isAccessible = $chapitre['accessible'] ?? true;
                    $isCompleted = $chapitreProgress >= 100;
                ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden <?php echo !$isAccessible ? 'opacity-60' : ''; ?>">
                    <div class="p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <!-- En-tête du chapitre -->
                                <div class="flex items-center gap-4 mb-3">
                                    <div class="w-12 h-12 rounded-full <?php echo $isCompleted ? 'bg-green-500' : ($chapitreProgress > 0 ? 'bg-blue-500' : 'bg-gray-300'); ?> flex items-center justify-center text-white font-bold">
                                        <?php if ($isCompleted): ?>
                                            <i class="fas fa-check"></i>
                                        <?php else: ?>
                                            <?php echo $index + 1; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-1">
                                        <h3 class="text-xl font-semibold text-gray-800">
                                            <?php echo htmlspecialchars($chapitre['titre']); ?>
                                        </h3>
                                        <div class="flex items-center gap-4 mt-1 text-sm text-gray-600">
                                            <span>
                                                <i class="fas fa-video mr-1"></i>
                                                <?php echo count($chapitre['lecons'] ?? []); ?> leçons
                                            </span>
                                            <span>
                                                <i class="fas fa-clock mr-1"></i>
                                                <?php echo $chapitre['duree'] ?? 0; ?>h
                                            </span>
                                            <?php if (!$isAccessible): ?>
                                            <span class="text-orange-600">
                                                <i class="fas fa-lock mr-1"></i>
                                                Verrouillé
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Description -->
                                <?php if (!empty($chapitre['description'])): ?>
                                <p class="text-gray-600 mb-4 ml-16">
                                    <?php echo htmlspecialchars($chapitre['description']); ?>
                                </p>
                                <?php endif; ?>

                                <!-- Barre de progression du chapitre -->
                                <?php if ($chapitreProgress > 0): ?>
                                <div class="ml-16 mb-4">
                                    <div class="flex justify-between text-sm mb-1">
                                        <span class="text-gray-600">Progression</span>
                                        <span class="font-medium <?php echo $colorSet['text']; ?>"><?php echo $chapitreProgress; ?>%</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> h-2 rounded-full transition-all duration-500"
                                             style="width: <?php echo $chapitreProgress; ?>%"></div>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <!-- Liste des leçons (masquée par défaut) -->
                                <div class="ml-16 mt-4 hidden" id="lessons-<?php echo $chapitre['id']; ?>">
                                    <div class="border-l-2 border-gray-200 pl-4 space-y-3">
                                        <?php foreach ($chapitre['lecons'] ?? [] as $lecon): 
                                            $leconCompleted = $lecon['completed'] ?? false;
                                        ?>
                                        <a href="/I-Tatitra/lecon.php?id=<?php echo $lecon['id']; ?>" 
                                           class="block p-3 rounded-lg hover:bg-gray-50 transition-colors <?php echo !$isAccessible ? 'pointer-events-none' : ''; ?>">
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center gap-3">
                                                    <i class="fas <?php echo $leconCompleted ? 'fa-check-circle text-green-500' : 'fa-play-circle text-gray-400'; ?>"></i>
                                                    <span class="<?php echo $leconCompleted ? 'text-gray-600' : 'text-gray-800'; ?>">
                                                        <?php echo htmlspecialchars($lecon['titre']); ?>
                                                    </span>
                                                </div>
                                                <span class="text-sm text-gray-500">
                                                    <?php echo $lecon['duree'] ?? 0; ?> min
                                                </span>
                                            </div>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex items-center gap-2 ml-4">
                                <button onclick="toggleLessons(<?php echo $chapitre['id']; ?>)"
                                        class="px-3 py-1 text-sm <?php echo $colorSet['bg'] . ' ' . $colorSet['text']; ?> rounded-lg hover:opacity-80 transition-opacity">
                                    <i class="fas fa-chevron-down" id="chevron-<?php echo $chapitre['id']; ?>"></i>
                                </button>
                                <?php if ($isAccessible): ?>
                                <a href="/I-Tatitra/chapitre.php?id=<?php echo $chapitre['id']; ?>" 
                                   class="px-4 py-2 bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> text-white rounded-lg hover:opacity-90 transition-opacity">
                                    <?php echo $chapitreProgress > 0 ? 'Continuer' : 'Commencer'; ?>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Objectifs de la formation -->
        <?php if (!empty($formation['objectifs'])): ?>
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-2xl font-bold mb-4 text-gray-800">Objectifs de la formation</h2>
            <div class="grid md:grid-cols-2 gap-4">
                <?php 
                $objectifs = explode("\n", $formation['objectifs']);
                foreach ($objectifs as $objectif): 
                    if (trim($objectif)):
                ?>
                <div class="flex items-start gap-3">
                    <i class="fas fa-check-circle <?php echo $colorSet['text']; ?> mt-1"></i>
                    <span class="text-gray-700"><?php echo htmlspecialchars(trim($objectif)); ?></span>
                </div>
                <?php 
                    endif;
                endforeach; 
                ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Prérequis -->
        <?php if (!empty($formation['prerequis'])): ?>
        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-6 mb-8">
            <h2 class="text-xl font-bold mb-3 text-yellow-800">
                <i class="fas fa-info-circle mr-2"></i>Prérequis
            </h2>
            <p class="text-yellow-700"><?php echo htmlspecialchars($formation['prerequis']); ?></p>
        </div>
        <?php endif; ?>

        <!-- Actions globales -->
        <div class="flex justify-center gap-4 mt-8">
            <?php if ($progress > 0 && $progress < 100): ?>
            <a href="/I-Tatitra/reprendre-formation.php?id=<?php echo $formation['id']; ?>" 
               class="px-6 py-3 bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> text-white rounded-lg font-medium hover:opacity-90 transition-opacity">
                <i class="fas fa-play mr-2"></i>
                Reprendre où j'en étais
            </a>
            <?php elseif ($progress >= 100): ?>
            <button onclick="downloadCertificate(<?php echo $formation['id']; ?>)"
                    class="px-6 py-3 bg-gradient-to-r from-green-500 to-emerald-500 text-white rounded-lg font-medium hover:opacity-90 transition-opacity">
                <i class="fas fa-certificate mr-2"></i>
                Télécharger le certificat
            </button>
            <?php else: ?>
            <a href="/I-Tatitra/chapitre.php?id=<?php echo $formation['chapitres'][0]['id'] ?? ''; ?>" 
               class="px-6 py-3 bg-gradient-to-r <?php echo $colorSet['from'] . ' ' . $colorSet['to']; ?> text-white rounded-lg font-medium hover:opacity-90 transition-opacity">
                <i class="fas fa-play mr-2"></i>
                Commencer la formation
            </a>
            <?php endif; ?>
            
            <button onclick="toggleFavorite(<?php echo $formation['id']; ?>)"
                    class="px-6 py-3 <?php echo $colorSet['bg'] . ' ' . $colorSet['text']; ?> rounded-lg font-medium hover:opacity-80 transition-opacity">
                <i class="fas fa-heart mr-2"></i>
                Ajouter aux favoris
            </button>
        </div>
    </div>
</div>

<script>
// Toggle affichage des leçons
function toggleLessons(chapitreId) {
    const lessonsDiv = document.getElementById(`lessons-${chapitreId}`);
    const chevron = document.getElementById(`chevron-${chapitreId}`);
    
    lessonsDiv.classList.toggle('hidden');
    chevron.classList.toggle('fa-chevron-down');
    chevron.classList.toggle('fa-chevron-up');
}

// Toggle favori formation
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
            const btn = event.target.closest('button');
            const icon = btn.querySelector('i');
            icon.classList.toggle('fas');
            icon.classList.toggle('far');
            
            // Notification
            alert(data.action === 'added' ? 'Formation ajoutée aux favoris' : 'Formation retirée des favoris');
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

// Télécharger certificat
async function downloadCertificate(formationId) {
    window.location.href = `/I-Tatitra/certificat.php?formation_id=${formationId}`;
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
