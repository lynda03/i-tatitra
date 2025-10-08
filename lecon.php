<?php
session_start();

// Redirection si non connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Vous devez être connecté pour accéder aux leçons.";
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';
require_once 'models/Lecon.php';
require_once 'models/Formation.php';
require_once 'models/Chapitre.php';

$leconId = $_GET['id'] ?? null;

if (!$leconId) {
    header('Location: formations.php');
    exit;
}

$leconModel = new Lecon();
$formationModel = new Formation();
$chapitreModel = new Chapitre();

// Récupérer la leçon
$lecon = $leconModel->getById($leconId);

if (!$lecon) {
    header('Location: formations.php');
    exit;
}

// Récupérer le chapitre et la formation
$chapitre = $chapitreModel->getById($lecon['chapitre_id']);
$formation = $formationModel->getFormationById($chapitre['formation_id']);

// Récupérer la progression de l'utilisateur
$progress = $formationModel->getUserLeconProgress($_SESSION['user_id'], $leconId);

// Si première visite, créer une entrée
if (!$progress) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("
        INSERT INTO progression_cours (user_id, lecon_id, statut, progression, temps_passe, derniere_position, points_gagnes)
        VALUES (?, ?, 'en_cours', 0, 0, 0, 0)
    ");
    $stmt->execute([$_SESSION['user_id'], $leconId]);
    $progress = [
        'statut' => 'en_cours',
        'progression' => 0,
        'temps_passe' => 0,
        'derniere_position' => 0,
        'points_gagnes' => 0
    ];
}

// Récupérer les ressources
$ressources = $leconModel->getRessources($leconId);

// Récupérer les notes de l'utilisateur
$notes = $formationModel->getUserNotes($_SESSION['user_id'], $leconId);

// Récupérer les leçons précédente et suivante
$previousLecon = $leconModel->getPrevious($leconId);
$nextLecon = $leconModel->getNext($leconId);

// Vérifier si la leçon est dans les favoris
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT id FROM favoris WHERE user_id = ? AND lecon_id = ?");
$stmt->execute([$_SESSION['user_id'], $leconId]);
$isFavorite = $stmt->fetch() !== false;

// Récupérer l'évaluation de l'utilisateur si elle existe
$stmt = $db->prepare("SELECT note, commentaire FROM evaluations_cours WHERE user_id = ? AND lecon_id = ?");
$stmt->execute([$_SESSION['user_id'], $leconId]);
$userRating = $stmt->fetch(PDO::FETCH_ASSOC);

// Définir les couleurs
$colors = [
    'B' => 'indigo',
    'A' => 'emerald',
    'AM' => 'amber',
    'C' => 'red',
    'D' => 'purple',
    'BATEAU' => 'cyan'
];
$color = $colors[$formation['code']] ?? 'gray';

// Récupérer les statistiques de la leçon
$stats = $leconModel->getStats($leconId);

require_once 'views/layouts/header.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4">
        <!-- Breadcrumb -->
        <nav class="mb-6">
            <ol class="flex items-center space-x-2 text-sm">
                <li><a href="formations.php" class="text-gray-500 hover:text-gray-700">Formations</a></li>
                <li class="text-gray-400">/</li>
                <li><a href="formation.php?id=<?= $formation['id'] ?>" class="text-gray-500 hover:text-gray-700"><?= htmlspecialchars($formation['nom']) ?></a></li>
                <li class="text-gray-400">/</li>
                <li class="text-gray-900 font-medium"><?= htmlspecialchars($lecon['titre']) ?></li>
            </ol>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Contenu principal -->
            <div class="lg:col-span-2">
                <!-- En-tête de la leçon -->
                <div class="bg-white rounded-lg shadow-sm mb-6 p-6">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900 mb-2"><?= htmlspecialchars($lecon['titre']) ?></h1>
                            <div class="flex items-center text-sm text-gray-500 space-x-4">
                                <span>
                                    <svg class="inline w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                    </svg>
                                    <?= htmlspecialchars($chapitre['titre']) ?>
                                </span>
                                <span>
                                    <svg class="inline w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <?= $lecon['duree'] ?? 'N/A' ?> min
                                </span>
                                <?php if ($lecon['note_moyenne'] > 0): ?>
                                <span class="flex items-center">
                                    <svg class="w-4 h-4 text-yellow-400 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                                    </svg>
                                    <?= number_format($lecon['note_moyenne'], 1) ?> (<?= $lecon['nombre_evaluations'] ?> avis)
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <button onclick="toggleFavorite(<?= $leconId ?>)" 
                                id="favorite-btn"
                                class="p-2 rounded-lg hover:bg-gray-100 transition">
                            <svg class="w-6 h-6 <?= $isFavorite ? 'text-red-500' : 'text-gray-400' ?>" 
                                 fill="<?= $isFavorite ? 'currentColor' : 'none' ?>" 
                                 stroke="currentColor" 
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Barre de progression -->
                    <div class="mt-4">
                        <div class="flex justify-between text-sm text-gray-600 mb-1">
                            <span>Progression</span>
                            <span id="progress-text"><?= round($progress['progression']) ?>%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div id="progress-bar" 
                                 class="bg-<?= $color ?>-600 h-2 rounded-full transition-all duration-300" 
                                 style="width: <?= $progress['progression'] ?>%"></div>
                        </div>
                    </div>
                </div>

                <!-- Contenu vidéo ou média -->
                <?php if ($lecon['video_url']): ?>
                <div class="bg-white rounded-lg shadow-sm mb-6 p-6">
                    <?php if (strpos($lecon['video_url'], 'youtube') !== false): ?>
                        <!-- YouTube embed -->
                        <?php 
                        preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\n?#]+)/', $lecon['video_url'], $matches);
                        $videoId = $matches[1] ?? '';
                        ?>
                        <div class="aspect-w-16 aspect-h-9">
                            <iframe src="https://www.youtube.com/embed/<?= $videoId ?>" 
                                    class="w-full h-96 rounded-lg"
                                    allowfullscreen></iframe>
                        </div>
                    <?php else: ?>
                        <!-- Vidéo directe -->
                        <video id="lesson-video" 
                               class="w-full rounded-lg" 
                               controls>
                            <source src="<?= htmlspecialchars($lecon['video_url']) ?>" type="video/mp4">
                            Votre navigateur ne supporte pas la lecture vidéo.
                        </video>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Tabs de contenu -->
                <div class="bg-white rounded-lg shadow-sm mb-6">
                    <!-- En-tête des tabs -->
                    <div class="border-b border-gray-200">
                        <nav class="-mb-px flex space-x-8 px-6" aria-label="Tabs">
                            <button onclick="switchTab('description')" 
                                    data-tab="description" 
                                    class="tab-btn active-tab py-4 px-1 border-b-2 font-medium text-sm border-<?= $color ?>-500 text-<?= $color ?>-600">
                                Description
                            </button>
                            <button onclick="switchTab('objectifs')" 
                                    data-tab="objectifs" 
                                    class="tab-btn py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">
                                Objectifs
                            </button>
                            <button onclick="switchTab('ressources')" 
                                    data-tab="ressources" 
                                    class="tab-btn py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">
                                Ressources
                            </button>
                            <button onclick="switchTab('notes')" 
                                    data-tab="notes" 
                                    class="tab-btn py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">
                                Mes notes
                            </button>
                        </nav>
                    </div>

                    <!-- Contenu des tabs -->
                    <div class="p-6">
                        <!-- Tab Description -->
                        <div id="tab-description" class="tab-content">
                            <div class="prose max-w-none">
                                <?= $lecon['description'] ?? '<p class="text-gray-500">Aucune description disponible.</p>' ?>
                            </div>
                        </div>

                        <!-- Tab Objectifs -->
                        <div id="tab-objectifs" class="tab-content hidden">
                            <div class="prose max-w-none">
                                <?= $lecon['objectifs'] ?? '<p class="text-gray-500">Aucun objectif défini.</p>' ?>
                            </div>
                        </div>

                        <!-- Tab Ressources -->
                        <div id="tab-ressources" class="tab-content hidden">
                            <?php if (count($ressources) > 0): ?>
                                <div class="space-y-3">
                                    <?php foreach ($ressources as $ressource): ?>
                                    <div class="flex items-center justify-between p-3 border rounded-lg hover:bg-gray-50">
                                        <div class="flex items-center">
                                            <svg class="w-5 h-5 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                            <div>
                                                <p class="font-medium text-gray-900"><?= htmlspecialchars($ressource['titre']) ?></p>
                                                <?php if ($ressource['description']): ?>
                                                <p class="text-sm text-gray-500"><?= htmlspecialchars($ressource['description']) ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <a href="<?= htmlspecialchars($ressource['url']) ?>" 
                                           target="_blank" 
                                           class="text-<?= $color ?>-600 hover:text-<?= $color ?>-800">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"></path>
                                            </svg>
                                        </a>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-gray-500">Aucune ressource disponible pour cette leçon.</p>
                            <?php endif; ?>
                        </div>

                        <!-- Tab Notes -->
                        <div id="tab-notes" class="tab-content hidden">
                            <form onsubmit="saveNotes(event)" class="space-y-4">
                                <textarea id="user-notes" 
                                          class="w-full p-3 border rounded-lg focus:ring-<?= $color ?>-500 focus:border-<?= $color ?>-500" 
                                          rows="6" 
                                          placeholder="Ajoutez vos notes personnelles ici..."><?= htmlspecialchars($notes['contenu'] ?? '') ?></textarea>
                                <button type="submit" 
                                        class="px-4 py-2 bg-<?= $color ?>-600 text-white rounded-lg hover:bg-<?= $color ?>-700">
                                    Sauvegarder mes notes
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Navigation -->
                <div class="flex justify-between">
                    <?php if ($previousLecon): ?>
                    <a href="lecon.php?id=<?= $previousLecon['id'] ?>" 
                       class="flex items-center px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                        Leçon précédente
                    </a>
                    <?php else: ?>
                    <div></div>
                    <?php endif; ?>
                    
                    <?php if ($nextLecon): ?>
                    <a href="lecon.php?id=<?= $nextLecon['id'] ?>" 
                       class="flex items-center px-4 py-2 bg-<?= $color ?>-600 text-white rounded-lg hover:bg-<?= $color ?>-700">
                        Leçon suivante
                        <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </a>
                    <?php else: ?>
                    <button onclick="markChapterComplete()" 
                            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                        Terminer le chapitre
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-1">
                <!-- Actions rapides -->
                <div class="bg-white rounded-lg shadow-sm mb-6 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Actions</h3>
                    <div class="space-y-3">
                        <button onclick="markComplete()" 
                                class="w-full px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 flex items-center justify-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            Marquer comme terminé
                        </button>
                        
                        <button onclick="resetProgress()" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 flex items-center justify-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            Réinitialiser
                        </button>
                    </div>
                </div>

                <!-- Informations du chapitre -->
                <div class="bg-white rounded-lg shadow-sm mb-6 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Chapitre</h3>
                    <p class="text-gray-600 mb-2"><?= htmlspecialchars($chapitre['titre']) ?></p>
                    <div class="text-sm text-gray-500">
                        <p>Leçon <?= $lecon['ordre'] ?? 1 ?> sur <?= $chapitre['nombre_lecons'] ?? 'N/A' ?></p>
                    </div>
                </div>

                <!-- Quiz -->
                <?php 
                // Vérifier si cette leçon a un quiz
                $stmtQuiz = $pdo->prepare("SELECT id FROM quiz WHERE lesson_id = ? LIMIT 1");
                $stmtQuiz->execute([$leconId]);
                $hasQuiz = $stmtQuiz->fetch();
                if ($hasQuiz): 
                ?>
                <div class="bg-white rounded-lg shadow-sm mb-6 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">
                        <i class="fas fa-question-circle mr-2 text-<?= $color ?>-600"></i>
                        Quiz de la leçon
                    </h3>
                    <div class="space-y-3">
                        <a href="quiz.php?lesson_id=<?= $leconId ?>" 
                           class="w-full block text-center px-4 py-2 bg-<?= $color ?>-600 text-white rounded-lg hover:bg-<?= $color ?>-700 transition">
                            <i class="fas fa-play mr-2"></i>
                            Faire le quiz
                        </a>
                        <a href="quiz-analytics.php?lesson_id=<?= $leconId ?>" 
                           class="w-full block text-center px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                            <i class="fas fa-chart-line mr-2"></i>
                            Voir mes statistiques
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Statistiques -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Statistiques</h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Apprenants</span>
                            <span class="font-medium"><?= $stats['nombre_apprenants'] ?? 0 ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Complétée</span>
                            <span class="font-medium"><?= $stats['nombre_completions'] ?? 0 ?> fois</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Temps moyen</span>
                            <span class="font-medium"><?= round(($stats['temps_moyen'] ?? 0) / 60) ?> min</span>
                        </div>
                        <?php if ($stats['note_moyenne'] > 0): ?>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Note moyenne</span>
                            <span class="font-medium">
                                <span class="text-yellow-500">★</span> <?= number_format($stats['note_moyenne'], 1) ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
let currentRating = 0;
let timeSpent = 0;
let videoProgress = 0;
let lastPosition = <?= $progress['derniere_position'] ?? 0 ?>;
const leconId = <?= $leconId ?>;
const color = '<?= $color ?>';

// Compteur de temps passé
setInterval(() => {
    timeSpent++;
    if (timeSpent % 30 === 0) { // Sauvegarder toutes les 30 secondes
        updateProgress();
    }
}, 1000);

// Gestion des tabs
function switchTab(tabName) {
    // Masquer tous les contenus
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.add('hidden');
    });
    
    // Retirer les classes actives des boutons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active-tab', `border-${color}-500`, `text-${color}-600`);
        btn.classList.add('border-transparent', 'text-gray-500');
    });
    
    // Afficher le contenu sélectionné
    document.getElementById(`tab-${tabName}`).classList.remove('hidden');
    
    // Activer le bouton sélectionné
    const activeBtn = document.querySelector(`[data-tab="${tabName}"]`);
    activeBtn.classList.remove('border-transparent', 'text-gray-500');
    activeBtn.classList.add('active-tab', `border-${color}-500`, `text-${color}-600`);
}

// Gestion des favoris
function toggleFavorite(leconId) {
    fetch('/api/favoris.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ lecon_id: leconId })
    })
    .then(response => response.json())
    .then(data => {
        const btn = document.getElementById('favorite-btn');
        const svg = btn.querySelector('svg');
        
        if (data.is_favorite) {
            svg.classList.add('text-red-500');
            svg.classList.remove('text-gray-400');
            svg.setAttribute('fill', 'currentColor');
        } else {
            svg.classList.remove('text-red-500');
            svg.classList.add('text-gray-400');
            svg.setAttribute('fill', 'none');
        }
    });
}

// Sauvegarde des notes
function saveNotes(event) {
    event.preventDefault();
    const content = document.getElementById('user-notes').value;
    
    fetch('/api/notes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            lecon_id: leconId,
            contenu: content 
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Notes sauvegardées avec succès!');
        }
    });
}

// Gestion de l'évaluation
function setRating(rating) {
    currentRating = rating;
    document.getElementById('rating-value').value = rating;
    
    // Mettre à jour l'affichage des étoiles
    document.querySelectorAll('.rating-star svg').forEach((star, index) => {
        if (index < rating) {
            star.classList.add('text-yellow-400');
            star.classList.remove('text-gray-300');
        } else {
            star.classList.remove('text-yellow-400');
            star.classList.add('text-gray-300');
        }
    });
}

function submitRating(event) {
    event.preventDefault();
    
    if (currentRating === 0) {
        alert('Veuillez sélectionner une note');
        return;
    }
    
    const comment = document.getElementById('rating-comment').value;
    
    fetch('/api/evaluations.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            lecon_id: leconId,
            note: currentRating,
            commentaire: comment
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Évaluation soumise avec succès!');
            location.reload();
        }
    });
}

// Marquer comme terminé
function markComplete() {
    fetch('/api/progression.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            lecon_id: leconId,
            statut: 'complete',
            progression: 100
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('progress-bar').style.width = '100%';
            document.getElementById('progress-text').textContent = '100%';
            alert('Leçon marquée comme terminée!');
            location.reload();
        }
    });
}

// Réinitialiser la progression
function resetProgress() {
    if (!confirm('Êtes-vous sûr de vouloir réinitialiser votre progression?')) {
        return;
    }
    
    fetch('/api/progression.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            lecon_id: leconId,
            statut: 'en_cours',
            progression: 0,
            reset: true
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('progress-bar').style.width = '0%';
            document.getElementById('progress-text').textContent = '0%';
            alert('Progression réinitialisée!');
        }
    });
}

// Mise à jour automatique de la progression
function updateProgress() {
    let progression = 0;
    
    // Si c'est une vidéo, calculer selon la progression vidéo
    const video = document.getElementById('lesson-video');
    if (video) {
        progression = (video.currentTime / video.duration) * 100;
        lastPosition = video.currentTime;
    } else {
        // Sinon, progression basée sur le temps passé (max 10 min)
        progression = Math.min(100, (timeSpent / 600) * 100);
    }
    
    fetch('/api/progression.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            lecon_id: leconId,
            progression: Math.round(progression),
            temps_passe: timeSpent,
            derniere_position: lastPosition
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('progress-bar').style.width = `${Math.round(progression)}%`;
            document.getElementById('progress-text').textContent = `${Math.round(progression)}%`;
        }
    });
}

// Gestion de la vidéo
const video = document.getElementById('lesson-video');
if (video) {
    // Reprendre à la dernière position
    if (lastPosition > 0) {
        video.currentTime = lastPosition;
    }
    
    // Écouter les changements de progression
    video.addEventListener('timeupdate', () => {
        if (video.duration) {
            videoProgress = (video.currentTime / video.duration) * 100;
        }
    });
    
    // Sauvegarder la position quand la vidéo est mise en pause
    video.addEventListener('pause', updateProgress);
    
    // Marquer comme terminé si la vidéo est regardée jusqu'à la fin
    video.addEventListener('ended', () => {
        markComplete();
    });
}

// Sauvegarder avant de quitter la page
window.addEventListener('beforeunload', () => {
    updateProgress();
});
</script>

<?php require_once 'views/layouts/footer.php'; ?>
