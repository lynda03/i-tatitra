<?php
session_start();
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'utils/Security.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$db = Database::getInstance();

// Données simulées pour les statistiques
$stats = [
    'total_certificates' => 0,
    'active_certificates' => 0,
    'course_certificates' => 0,
    'achievement_certificates' => 0
];

// Récupérer les statistiques réelles
try {
    $stmt = $db->query(
        "SELECT COUNT(*) as total, COUNT(CASE WHEN is_revoked = 0 THEN 1 END) as active FROM certificates WHERE user_id = ?",
        [$userId]
    );
    $realStats = $stmt->fetch();
    if ($realStats) {
        $stats['total_certificates'] = $realStats['total'];
        $stats['active_certificates'] = $realStats['active'];
        $stats['course_certificates'] = $realStats['active']; // Simplification
        $stats['achievement_certificates'] = 0; // Simplification
    }
} catch (Exception $e) {
    error_log("Erreur stats certificats: " . $e->getMessage());
}

// Cours éligibles simulés
$eligible_courses = [
    [
        'id' => 1,
        'titre' => 'Code de la route - Théorie complète',
        'image_url' => null,
        'has_certificate' => null
    ],
    [
        'id' => 2,
        'titre' => 'Conduite défensive avancée',
        'image_url' => null,
        'has_certificate' => null
    ]
];

$pageTitle = 'Mes certificats - I-Tatitra';
$showNavigation = true;
?>

<?php include 'views/layouts/header.php'; ?>

<style>
    .certificate-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        position: relative;
        overflow: hidden;
    }

    .certificate-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: repeating-linear-gradient(
            45deg,
            transparent,
            transparent 10px,
            rgba(255, 255, 255, 0.05) 10px,
            rgba(255, 255, 255, 0.05) 20px
        );
        transform: rotate(45deg);
    }

    .certificate-badge {
        position: absolute;
        top: 20px;
        right: 20px;
        width: 80px;
        height: 80px;
        background: gold;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 15px rgba(255, 215, 0, 0.5);
    }

    .eligible-course {
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .eligible-course:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }

    .glow-button {
        animation: glow 2s ease-in-out infinite;
    }

    @keyframes glow {
        0%, 100% {
            box-shadow: 0 0 20px rgba(102, 126, 234, 0.5);
        }
        50% {
            box-shadow: 0 0 30px rgba(102, 126, 234, 0.8);
        }
    }

    .toast {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        max-width: 400px;
        padding: 16px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        transform: translateX(100%);
        opacity: 0;
        transition: all 0.3s ease-in-out;
    }

    .toast.show {
        transform: translateX(0);
        opacity: 1;
    }

    .toast.success {
        background-color: #d1fae5;
        border-left: 4px solid #10b981;
        color: #047857;
    }

    .toast.error {
        background-color: #fee2e2;
        border-left: 4px solid #ef4444;
        color: #dc2626;
    }
</style>

<main class="bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900 mb-2">
                        <svg class="w-8 h-8 text-indigo-600 inline mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                        </svg>
                        Mes Certificats
                    </h1>
                    <p class="text-slate-600">Gérez et téléchargez vos certificats de réussite</p>
                </div>
                <div class="text-center">
                    <div class="text-3xl font-bold text-indigo-600" id="total-certificates"><?php echo $stats['total_certificates']; ?></div>
                    <div class="text-sm text-slate-500">Certificats obtenus</div>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-2xl font-semibold text-slate-900"><?php echo $stats['active_certificates']; ?></p>
                        <p class="text-slate-500 text-sm">Actifs</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-2xl font-semibold text-slate-900"><?php echo $stats['course_certificates']; ?></p>
                        <p class="text-slate-500 text-sm">Cours</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-yellow-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-2xl font-semibold text-slate-900"><?php echo $stats['achievement_certificates']; ?></p>
                        <p class="text-slate-500 text-sm">Achievements</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.367 2.684 3 3 0 00-5.367-2.684z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-2xl font-semibold text-slate-900" id="total-shares">0</p>
                        <p class="text-slate-500 text-sm">Partages</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cours éligibles pour certificat -->
        <?php if (count($eligible_courses) > 0): ?>
        <div class="mb-8">
            <h2 class="text-2xl font-bold mb-4 text-slate-900">
                <svg class="w-6 h-6 text-yellow-500 inline mr-2" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>
                Cours éligibles pour certificat
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php foreach ($eligible_courses as $course): ?>
                    <?php if (!$course['has_certificate']): ?>
                    <div class="eligible-course bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                        <div class="flex items-center mb-4">
                            <?php if ($course['image_url']): ?>
                                <img src="<?php echo Security::escapeOutput($course['image_url']); ?>"
                                     alt="<?php echo Security::escapeOutput($course['titre']); ?>"
                                     class="w-16 h-16 rounded-lg object-cover mr-4">
                            <?php else: ?>
                                <div class="w-16 h-16 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-lg mr-4 flex items-center justify-center">
                                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                    </svg>
                                </div>
                            <?php endif; ?>
                            <div>
                                <h3 class="font-semibold text-slate-900"><?php echo Security::escapeOutput($course['titre']); ?></h3>
                                <p class="text-sm text-slate-500">100% complété</p>
                            </div>
                        </div>
                        <button onclick="generateCertificate(<?php echo $course['id']; ?>)"
                                class="glow-button w-full bg-gradient-to-r from-indigo-500 to-purple-600 text-white py-2 px-4 rounded-lg hover:from-indigo-600 hover:to-purple-700 transition-all duration-200">
                            <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                            </svg>
                            Obtenir le certificat
                        </button>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filtres -->
        <div class="bg-white rounded-xl shadow-lg p-4 mb-6 border border-slate-200">
            <div class="flex flex-wrap gap-4 items-center">
                <div class="flex gap-2">
                    <button onclick="filterCertificates('all')"
                            class="filter-btn px-4 py-2 rounded-lg bg-indigo-600 text-white">
                        Tous
                    </button>
                    <button onclick="filterCertificates('active')"
                            class="filter-btn px-4 py-2 rounded-lg bg-slate-200 text-slate-700 hover:bg-slate-300">
                        Actifs
                    </button>
                    <button onclick="filterCertificates('revoked')"
                            class="filter-btn px-4 py-2 rounded-lg bg-slate-200 text-slate-700 hover:bg-slate-300">
                        Révoqués
                    </button>
                </div>

                <div class="ml-auto">
                    <input type="text"
                           id="search-input"
                           placeholder="Rechercher un certificat..."
                           class="px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>
        </div>

        <!-- Liste des certificats -->
        <div id="certificates-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Les certificats seront chargés ici via JavaScript -->
        </div>

        <!-- Message si aucun certificat -->
        <div id="no-certificates" class="hidden text-center py-12">
            <svg class="w-16 h-16 text-slate-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <h3 class="text-xl font-semibold text-slate-700 mb-2">Aucun certificat trouvé</h3>
            <p class="text-slate-500 mb-6">Vous n'avez pas encore de certificat. Terminez un cours pour en obtenir un !</p>
        </div>

    </div>
</main>

<!-- Modal de partage -->
<div id="share-modal" class="hidden fixed inset-0 bg-slate-600 bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-xl font-bold mb-4 text-slate-900">Partager le certificat</h3>
        <div class="space-y-3">
            <button onclick="shareCertificate('linkedin')"
                    class="w-full flex items-center justify-center gap-3 bg-blue-700 text-white py-3 rounded-lg hover:bg-blue-800">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>
                </svg>
                Partager sur LinkedIn
            </button>
            <button onclick="shareCertificate('facebook')"
                    class="w-full flex items-center justify-center gap-3 bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                </svg>
                Partager sur Facebook
            </button>
            <button onclick="shareCertificate('twitter')"
                    class="w-full flex items-center justify-center gap-3 bg-sky-500 text-white py-3 rounded-lg hover:bg-sky-600">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/>
                </svg>
                Partager sur Twitter
            </button>
            <button onclick="copyLink()"
                    class="w-full flex items-center justify-center gap-3 bg-slate-600 text-white py-3 rounded-lg hover:bg-slate-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                </svg>
                Copier le lien
            </button>
        </div>
        <button onclick="closeShareModal()"
                class="mt-4 w-full py-2 bg-slate-200 rounded-lg hover:bg-slate-300">
            Fermer
        </button>
    </div>
</div>

<script>
// Variables globales
let currentCertificates = [];

// Fonction pour générer un certificat
function generateCertificate(courseId) {
    const button = event.target;
    const originalText = button.innerHTML;

    // Désactiver le bouton et afficher un loader
    button.disabled = true;
    button.innerHTML = '<svg class="w-4 h-4 mr-2 inline animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>Génération...';

    fetch('./api/certificates/generate.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        credentials: 'same-origin',
        body: JSON.stringify({
            courseId: courseId,
            type: 'course'
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Réponse:', data); // Debug
        if (data.success) {
            // Succès - proposer le téléchargement
            showToast('Certificat généré avec succès!', 'success');

            // Remplacer le bouton par un bouton de téléchargement
            button.outerHTML = `
                <button onclick="downloadCertificate(${data.certificate.id})"
                        class="w-full bg-green-600 text-white py-2 px-4 rounded-lg hover:bg-green-700 transition-all duration-200">
                    <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                    </svg>
                    Télécharger le certificat
                </button>
            `;

            // Mettre à jour les statistiques et la liste
            updateStats();
            loadCertificates();
        } else {
            // Erreur
            showToast(data.message || 'Erreur lors de la génération du certificat', 'error');
            button.disabled = false;
            button.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showToast('Erreur de connexion', 'error');
        button.disabled = false;
        button.innerHTML = originalText;
    });
}

// Fonction de filtrage des certificats
function filterCertificates(type) {
    // Mise à jour des boutons actifs
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('bg-indigo-600', 'text-white');
        btn.classList.add('bg-slate-200', 'text-slate-700');
    });

    event.target.classList.remove('bg-slate-200', 'text-slate-700');
    event.target.classList.add('bg-indigo-600', 'text-white');

    // Simuler le filtrage
    loadCertificates(type);
}

// Fonction pour charger les certificats
function loadCertificates(filter = 'all') {
    fetch('./api/certificates/list.php', {
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(data => {
        console.log('Certificats chargés:', data); // Debug
        if (data.success) {
            currentCertificates = data.certificates;
            displayCertificates(data.certificates, filter);
        } else {
            console.error('Erreur lors du chargement des certificats:', data.message);
            showNoCertificates();
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNoCertificates();
    });
}

// Fonction pour afficher les certificats
function displayCertificates(certificates, filter = 'all') {
    const container = document.getElementById('certificates-container');
    const noCertificatesDiv = document.getElementById('no-certificates');

    // Filtrer les certificats
    let filteredCertificates = certificates;
    if (filter !== 'all') {
        filteredCertificates = certificates.filter(cert => cert.status === filter);
    }

    if (filteredCertificates.length === 0) {
        container.innerHTML = '';
        noCertificatesDiv.classList.remove('hidden');
        return;
    }

    noCertificatesDiv.classList.add('hidden');

    let html = '';
    filteredCertificates.forEach(cert => {
        html += `
            <div class="certificate-card text-white rounded-xl p-6 relative overflow-hidden">
                <div class="certificate-badge">
                    <svg class="w-8 h-8 text-yellow-800" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                    </svg>
                </div>
                <div class="relative z-10">
                    <h3 class="text-xl font-bold mb-2">${cert.title}</h3>
                    <p class="text-sm opacity-80 mb-4">Délivré le ${formatDate(cert.issue_date)}</p>
                    <div class="flex space-x-2">
                        <button onclick="downloadCertificate(${cert.id})" class="flex items-center px-3 py-2 bg-white bg-opacity-20 rounded-lg hover:bg-opacity-30 transition-colors duration-200">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                            </svg>
                            Télécharger
                        </button>
                        <button onclick="openShareModal(${cert.id})" class="flex items-center px-3 py-2 bg-white bg-opacity-20 rounded-lg hover:bg-opacity-30 transition-colors duration-200">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.367 2.684 3 3 0 00-5.367-2.684z"/>
                            </svg>
                            Partager
                        </button>
                    </div>
                </div>
                <div class="absolute bottom-4 right-4 text-right text-sm">
                    <div class="opacity-80">N° ${cert.number}</div>
                    <div class="font-bold">Grade ${cert.grade} - ${cert.score}%</div>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
}

// Fonction pour afficher le message "aucun certificat"
function showNoCertificates() {
    const container = document.getElementById('certificates-container');
    const noCertificatesDiv = document.getElementById('no-certificates');

    container.innerHTML = '';
    noCertificatesDiv.classList.remove('hidden');
}

// Fonctions utilitaires
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR');
}

function downloadCertificate(id) {
    // Télécharger directement le fichier
    window.location.href = './api/certificates/download.php?id=' + id;
}

function openShareModal(id) {
    document.getElementById('share-modal').classList.remove('hidden');
}

function closeShareModal() {
    document.getElementById('share-modal').classList.add('hidden');
}

function shareCertificate(platform) {
    showToast('Partage sur ' + platform + ' - Fonctionnalité à implémenter', 'success');
    closeShareModal();
}

function copyLink() {
    showToast('Lien copié - Fonctionnalité à implémenter', 'success');
    closeShareModal();
}

// Fonction pour mettre à jour les statistiques
function updateStats() {
    // Recharger les statistiques depuis le serveur ou calculer localement
    if (currentCertificates.length > 0) {
        document.getElementById('total-certificates').textContent = currentCertificates.length;
    }
}

// Fonction pour afficher les toasts
function showToast(message, type) {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;

    toast.innerHTML = `
        <div class="flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                ${type === 'success'
                    ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>'
                    : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>'
                }
            </svg>
            <span class="font-medium">${message}</span>
        </div>
    `;

    document.body.appendChild(toast);

    // Animer l'entrée
    setTimeout(() => toast.classList.add('show'), 100);

    // Supprimer après 5 secondes
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

// Initialiser la page
document.addEventListener('DOMContentLoaded', function() {
    // Vérifier la session d'abord
    fetch('./api/certificates/session-check.php', {
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(data => {
        console.log('Session check:', data);
        if (!data.is_logged_in) {
            showToast('Vous devez être connecté pour voir les certificats', 'error');
            return;
        }
        loadCertificates();
    })
    .catch(error => {
        console.error('Erreur session check:', error);
        loadCertificates(); // Essayer quand même
    });
});
</script>

<?php include 'views/layouts/footer.php'; ?>