<?php
// Debug - À commenter en production
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'utils/Security.php';

SessionManager::start();
SessionManager::requireAuth();

$userId = SessionManager::getUserId();
$db = Database::getInstance();

$pageTitle = 'Mes badges - I-Tatitra';
$showNavigation = true;

// Récupérer tous les badges (sans JOIN pour éviter les problèmes de collation)
try {
    $stmt = $db->query("SELECT * FROM badges WHERE active = 1 ORDER BY category, name");
    $allBadges = $stmt->fetchAll();

    // Récupérer les badges de l'utilisateur
    $stmt = $db->query("SELECT badge_type FROM user_badges WHERE user_id = ?", [$userId]);
    $userBadgeTypes = array_column($stmt->fetchAll(), 'badge_type');

    // Combiner les données
    $badges = [];
    foreach ($allBadges as $badge) {
        $badge['earned'] = in_array($badge['key'], $userBadgeTypes) ? 1 : 0;
        $badges[] = $badge;
    }
} catch (Exception $e) {
    $badges = [];
    echo "Erreur récupération badges: " . $e->getMessage();
}

// Grouper par catégorie
$badgesByCategory = [];
$stats = [
    'total' => count($badges),
    'unlocked' => 0,
    'points_earned' => 0,
    'points_possible' => 0
];

foreach ($badges as $badge) {
    $category = $badge['category'] ?? 'Général';
    if (!isset($badgesByCategory[$category])) {
        $badgesByCategory[$category] = [];
    }
    $badgesByCategory[$category][] = $badge;

    $stats['points_possible'] += $badge['points'];
    if ($badge['earned']) {
        $stats['unlocked']++;
        $stats['points_earned'] += $badge['points'];
    }
}

$stats['completion_rate'] = $stats['total'] > 0 ? 
    round(($stats['unlocked'] / $stats['total']) * 100, 1) : 0;

// Définir les couleurs et icônes par rareté
$rarityConfig = [
    'common' => [
        'color' => 'gray',
        'gradient' => 'from-gray-400 to-gray-600',
        'stars' => 1,
        'label' => 'Commun'
    ],
    'uncommon' => [
        'color' => 'green',
        'gradient' => 'from-green-400 to-green-600',
        'stars' => 2,
        'label' => 'Peu commun'
    ],
    'rare' => [
        'color' => 'blue',
        'gradient' => 'from-blue-400 to-blue-600',
        'stars' => 3,
        'label' => 'Rare'
    ],
    'epic' => [
        'color' => 'purple',
        'gradient' => 'from-purple-400 to-purple-600',
        'stars' => 4,
        'label' => 'Épique'
    ],
    'legendary' => [
        'color' => 'yellow',
        'gradient' => 'from-yellow-400 via-orange-400 to-red-500',
        'stars' => 5,
        'label' => 'Légendaire'
    ]
];

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Collection de Badges - I-Tatitra</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="icon" type="image/jpeg" href="<?php echo ASSETS_URL; ?>/images/logo.jpg">
    <style>
        .badge-card {
            transition: all 0.3s ease;
        }
        .badge-card:hover {
            transform: translateY(-5px);
        }
        .badge-locked {
            filter: grayscale(100%);
            opacity: 0.5;
        }
        .badge-unlocked {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }
        .star-rating {
            display: inline-flex;
            gap: 2px;
        }
        .progress-ring {
            transform: rotate(-90deg);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <?php include 'views/layouts/header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- En-tête avec statistiques -->
        <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
            <div class="flex flex-col lg:flex-row justify-between items-center gap-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">
                        <i class="fas fa-trophy text-yellow-500 mr-3"></i>
                        Collection de Badges
                    </h1>
                    <p class="text-gray-600">Débloquez des badges en accomplissant des défis et en progressant dans votre apprentissage.</p>
                </div>
                
                <!-- Statistiques circulaires -->
                <div class="flex gap-6">
                    <!-- Progression -->
                    <div class="relative">
                        <svg class="w-32 h-32">
                            <circle cx="64" cy="64" r="56" stroke="#e5e7eb" stroke-width="12" fill="none"/>
                            <circle 
                                class="progress-ring"
                                cx="64" 
                                cy="64" 
                                r="56" 
                                stroke="url(#gradient)"
                                stroke-width="12" 
                                fill="none"
                                stroke-dasharray="<?php echo 351.86 * ($stats['completion_rate'] / 100); ?> 351.86"
                                stroke-linecap="round"
                            />
                            <defs>
                                <linearGradient id="gradient">
                                    <stop offset="0%" stop-color="#3b82f6"/>
                                    <stop offset="100%" stop-color="#8b5cf6"/>
                                </linearGradient>
                            </defs>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-2xl font-bold text-gray-800"><?php echo $stats['completion_rate']; ?>%</span>
                            <span class="text-xs text-gray-500">Complété</span>
                        </div>
                    </div>
                    
                    <!-- Stats -->
                    <div class="flex flex-col justify-center">
                        <div class="mb-2">
                            <span class="text-3xl font-bold text-gray-800"><?php echo $stats['unlocked']; ?></span>
                            <span class="text-gray-500">/ <?php echo $stats['total']; ?></span>
                            <p class="text-sm text-gray-600">Badges débloqués</p>
                        </div>
                        <div>
                            <span class="text-2xl font-bold text-indigo-600"><?php echo $stats['points_earned']; ?></span>
                            <span class="text-gray-500 text-sm">points gagnés</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
            <div class="flex flex-wrap gap-3">
                <button onclick="filterBadges('all')" class="filter-btn px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition-colors">
                    <i class="fas fa-th mr-2"></i>Tous
                </button>
                <button onclick="filterBadges('unlocked')" class="filter-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 transition-colors">
                    <i class="fas fa-lock-open mr-2"></i>Débloqués
                </button>
                <button onclick="filterBadges('locked')" class="filter-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 transition-colors">
                    <i class="fas fa-lock mr-2"></i>Verrouillés
                </button>
                <?php foreach ($rarityConfig as $rarity => $config): ?>
                <button onclick="filterBadges('<?php echo $rarity; ?>')" class="filter-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 transition-colors">
                    <span class="text-<?php echo $config['color']; ?>-500"><?php echo $config['label']; ?></span>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Badges par catégorie -->
        <?php foreach ($badgesByCategory as $category => $categoryBadges): ?>
        <div class="mb-8 category-section">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">
                <i class="fas fa-folder-open text-indigo-500 mr-2"></i>
                <?php echo htmlspecialchars($category); ?>
            </h2>
            
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                <?php foreach ($categoryBadges as $badge): 
                    $isUnlocked = !empty($badge['unlocked_at']);
                    $rarity = $badge['rarity'] ?? 'common';
                    $config = $rarityConfig[$rarity];
                ?>
                <div class="badge-card <?php echo $isUnlocked ? '' : 'badge-locked'; ?>" 
                     data-status="<?php echo $isUnlocked ? 'unlocked' : 'locked'; ?>"
                     data-rarity="<?php echo $rarity; ?>"
                     onclick="showBadgeDetails(<?php echo htmlspecialchars(json_encode($badge)); ?>)">
                    <div class="bg-white rounded-xl shadow-lg hover:shadow-xl cursor-pointer relative overflow-hidden">
                        <?php if ($isUnlocked): ?>
                        <!-- Badge débloqué -->
                        <div class="absolute top-2 right-2 bg-green-500 rounded-full p-1 z-10">
                            <i class="fas fa-check text-white text-xs"></i>
                        </div>
                        <div class="absolute inset-0 bg-gradient-to-br <?php echo $config['gradient']; ?> opacity-10"></div>
                        <?php endif; ?>
                        
                        <div class="p-6 text-center relative">
                            <!-- Icône du badge -->
                            <div class="mb-3 relative">
                                <?php if (!$isUnlocked): ?>
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <i class="fas fa-lock text-3xl text-gray-400"></i>
                                </div>
                                <?php endif; ?>
                                <i class="<?php echo $badge['icon']; ?> text-5xl <?php echo $isUnlocked ? 'text-' . $config['color'] . '-500' : 'text-gray-300'; ?>"></i>
                            </div>
                            
                            <!-- Nom du badge -->
                            <h3 class="font-semibold <?php echo $isUnlocked ? 'text-gray-800' : 'text-gray-500'; ?> mb-1">
                                <?php echo htmlspecialchars($badge['name']); ?>
                            </h3>
                            
                            <!-- Étoiles de rareté -->
                            <div class="star-rating justify-center mb-2">
                                <?php for ($i = 0; $i < $config['stars']; $i++): ?>
                                <i class="fas fa-star text-xs <?php echo $isUnlocked ? 'text-yellow-400' : 'text-gray-300'; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            
                            <!-- Points -->
                            <div class="text-sm <?php echo $isUnlocked ? 'text-indigo-600' : 'text-gray-400'; ?> font-medium">
                                +<?php echo $badge['points']; ?> pts
                            </div>
                            
                            <?php if ($isUnlocked): ?>
                            <!-- Date de déblocage -->
                            <div class="text-xs text-gray-500 mt-2">
                                <i class="fas fa-calendar-check mr-1"></i>
                                <?php echo date('d/m/Y', strtotime($badge['unlocked_at'])); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Modal de détails du badge -->
    <div id="badgeModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-2xl max-w-md w-full mx-4 transform transition-all duration-300 scale-95 opacity-0" id="badgeModalContent">
            <div class="p-6">
                <div class="flex justify-between items-start mb-4">
                    <h3 class="text-xl font-bold text-gray-800" id="modalBadgeName"></h3>
                    <button onclick="closeBadgeModal()" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <div class="text-center mb-4">
                    <div class="inline-block relative mb-3">
                        <div id="modalBadgeGlow" class="absolute inset-0 rounded-full blur-xl opacity-50"></div>
                        <i id="modalBadgeIcon" class="text-6xl relative"></i>
                    </div>
                    <div id="modalBadgeStars" class="star-rating justify-center mb-3"></div>
                    <p id="modalBadgeDescription" class="text-gray-600 mb-3"></p>
                    <div id="modalBadgeRequirement" class="bg-gray-50 rounded-lg p-3 text-sm text-gray-600"></div>
                    <div id="modalBadgeStatus" class="mt-4"></div>
                </div>
                
                <div class="flex justify-center gap-3">
                    <button onclick="shareBadge()" id="shareButton" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors hidden">
                        <i class="fas fa-share-alt mr-2"></i>Partager
                    </button>
                    <button onclick="closeBadgeModal()" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
                        Fermer
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Inclure le système de badges -->
    <script src="<?php echo ASSETS_URL; ?>/js/badges-system.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.5.1/dist/confetti.browser.min.js"></script>
    
    <script>
    const rarityConfig = <?php echo json_encode($rarityConfig); ?>;
    let currentBadge = null;
    let currentFilter = 'all';

    function showBadgeDetails(badge) {
        currentBadge = badge;
        const modal = document.getElementById('badgeModal');
        const content = document.getElementById('badgeModalContent');
        const rarity = badge.rarity || 'common';
        const config = rarityConfig[rarity];
        const isUnlocked = badge.unlocked_at != null;
        
        // Remplir le contenu
        document.getElementById('modalBadgeName').textContent = badge.name;
        document.getElementById('modalBadgeDescription').textContent = badge.description;
        
        // Icône avec effet
        const iconEl = document.getElementById('modalBadgeIcon');
        iconEl.className = badge.icon + ' text-6xl relative ' + 
            (isUnlocked ? 'text-' + config.color + '-500' : 'text-gray-400');
        
        // Effet de lueur
        const glowEl = document.getElementById('modalBadgeGlow');
        glowEl.className = 'absolute inset-0 rounded-full blur-xl opacity-50 ' +
            (isUnlocked ? 'bg-gradient-to-r ' + config.gradient : '');
        
        // Étoiles
        const starsEl = document.getElementById('modalBadgeStars');
        starsEl.innerHTML = '';
        for (let i = 0; i < config.stars; i++) {
            starsEl.innerHTML += `<i class="fas fa-star text-sm ${isUnlocked ? 'text-yellow-400' : 'text-gray-300'}"></i>`;
        }
        
        // Condition requise
        const reqEl = document.getElementById('modalBadgeRequirement');
        if (isUnlocked) {
            reqEl.innerHTML = `<i class="fas fa-check-circle text-green-500 mr-2"></i>Badge débloqué!`;
            reqEl.className = 'bg-green-50 rounded-lg p-3 text-sm text-green-700';
        } else {
            reqEl.innerHTML = `<i class="fas fa-lock mr-2"></i>${badge.requirement || 'Continuez vos efforts pour débloquer ce badge!'}`;
            reqEl.className = 'bg-gray-50 rounded-lg p-3 text-sm text-gray-600';
        }
        
        // Statut
        const statusEl = document.getElementById('modalBadgeStatus');
        if (isUnlocked) {
            statusEl.innerHTML = `
                <div class="bg-indigo-50 rounded-lg p-3">
                    <p class="text-sm text-indigo-700">
                        <i class="fas fa-calendar-check mr-2"></i>
                        Débloqué le ${new Date(badge.unlocked_at).toLocaleDateString('fr-FR')}
                    </p>
                    <p class="text-sm text-indigo-600 font-semibold mt-1">
                        <i class="fas fa-star mr-2"></i>
                        +${badge.points} points gagnés
                    </p>
                </div>
            `;
            document.getElementById('shareButton').classList.remove('hidden');
        } else {
            statusEl.innerHTML = `
                <div class="text-center">
                    <p class="text-sm text-gray-500">Points à gagner: <span class="font-semibold text-indigo-600">${badge.points}</span></p>
                </div>
            `;
            document.getElementById('shareButton').classList.add('hidden');
        }
        
        // Afficher le modal
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
        
        // Animation spéciale pour les badges légendaires
        if (isUnlocked && rarity === 'legendary') {
            confetti({
                particleCount: 50,
                spread: 70,
                origin: { y: 0.6 }
            });
        }
    }

    function closeBadgeModal() {
        const modal = document.getElementById('badgeModal');
        const content = document.getElementById('badgeModalContent');
        
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }, 300);
    }

    function shareBadge() {
        if (!currentBadge) return;
        
        const message = `J'ai débloqué le badge "${currentBadge.name}" sur I-Tatitra! 🏆`;
        
        if (navigator.share) {
            navigator.share({
                title: 'Badge Débloqué!',
                text: message,
                url: window.location.href
            }).catch(err => console.log('Erreur de partage:', err));
        } else {
            navigator.clipboard.writeText(message).then(() => {
                showToast('Message copié!');
            });
        }
    }

    function filterBadges(filter) {
        currentFilter = filter;
        const badges = document.querySelectorAll('.badge-card');
        const buttons = document.querySelectorAll('.filter-btn');
        
        // Mettre à jour les boutons
        buttons.forEach(btn => {
            if (btn.getAttribute('onclick').includes(filter)) {
                btn.className = 'filter-btn px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition-colors';
            } else {
                btn.className = 'filter-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 transition-colors';
            }
        });
        
        // Filtrer les badges
        badges.forEach(badge => {
            let show = false;
            
            switch(filter) {
                case 'all':
                    show = true;
                    break;
                case 'unlocked':
                    show = badge.dataset.status === 'unlocked';
                    break;
                case 'locked':
                    show = badge.dataset.status === 'locked';
                    break;
                default:
                    show = badge.dataset.rarity === filter;
            }
            
            badge.style.display = show ? 'block' : 'none';
        });
        
        // Masquer les catégories vides
        document.querySelectorAll('.category-section').forEach(section => {
            const visibleBadges = section.querySelectorAll('.badge-card:not([style*="display: none"])');
            section.style.display = visibleBadges.length > 0 ? 'block' : 'none';
        });
    }

    function showToast(message) {
        const toast = document.createElement('div');
        toast.className = 'fixed bottom-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 transform translate-y-full transition-transform duration-300';
        toast.textContent = message;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.transform = 'translateY(0)';
        }, 10);
        
        setTimeout(() => {
            toast.style.transform = 'translateY(100%)';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    // Fermer le modal avec Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeBadgeModal();
        }
    });
    </script>

    <?php include 'views/layouts/footer.php'; ?>
</body>
</html>
