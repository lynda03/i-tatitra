<?php
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../utils/Security.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Vérifier le rôle instructeur
if ($_SESSION['role'] !== 'instructeur' && $_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin') {
    header('Location: ../student-dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$prenom = $_SESSION['prenom'] ?? 'Instructeur';

$pageTitle = 'Gestion Instructeur - I-Tatitra';
$showNavigation = true;

include '../views/layouts/header.php';
?>

<!-- Include 3D Animation Styles and Scripts -->
<link href="<?php echo ASSETS_URL; ?>/css/instructor-3d.css" rel="stylesheet">
<script src="<?php echo ASSETS_URL; ?>/js/instructor-3d-animations.js" defer></script>

<!-- Page de gestion instructeur -->
<div class="flex-1 relative overflow-hidden">
    <!-- Animated Background with Gradient Mesh -->
    <div class="absolute inset-0 bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 gradient-mesh-animated"></div>

    <!-- Floating Background Elements -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="floating-element absolute top-20 left-10 w-72 h-72 bg-gradient-to-br from-blue-400/20 to-purple-400/20 rounded-full blur-3xl"></div>
        <div class="floating-element absolute top-40 right-20 w-96 h-96 bg-gradient-to-br from-indigo-400/20 to-pink-400/20 rounded-full blur-3xl" style="animation-delay: 2s;"></div>
        <div class="floating-element absolute bottom-20 left-1/3 w-80 h-80 bg-gradient-to-br from-cyan-400/20 to-blue-400/20 rounded-full blur-3xl" style="animation-delay: 4s;"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

        <!-- Hero Section with Parallax -->
        <div class="hero-parallax mb-16 scroll-animate">
            <div class="text-center max-w-4xl mx-auto" data-parallax-speed="0.3">
                <div class="inline-block mb-4">
                    <span class="px-4 py-2 rounded-full bg-white/80 backdrop-blur-sm border border-indigo-200 text-indigo-600 text-sm font-semibold shadow-glass">
                        <i class="fas fa-sparkles mr-2"></i>Espace Instructeur
                    </span>
                </div>
                <h1 class="text-5xl md:text-6xl font-bold mb-6 bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 bg-clip-text text-transparent">
                    Bonjour, <?php echo Security::escapeOutput($prenom); ?>
                </h1>
                <p class="text-xl text-gray-600 mb-8 max-w-2xl mx-auto leading-relaxed">
                    Gérez vos cours, suivez vos étudiants et créez des expériences d'apprentissage exceptionnelles
                </p>

                <!-- Quick Stats with Glass Effect -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-3xl mx-auto mb-8">
                    <div class="glass-card rounded-2xl p-6 stat-card scroll-animate hover-lift" style="animation-delay: 0.1s;">
                        <div class="flex items-center justify-center mb-2">
                            <div class="p-3 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg">
                                <i class="fas fa-book text-white text-2xl"></i>
                            </div>
                        </div>
                        <div class="text-3xl font-bold text-gray-900 stat-counter" data-target="12">0</div>
                        <div class="text-sm text-gray-600 mt-1">Cours actifs</div>
                    </div>

                    <div class="glass-card rounded-2xl p-6 stat-card scroll-animate hover-lift" style="animation-delay: 0.2s;">
                        <div class="flex items-center justify-center mb-2">
                            <div class="p-3 bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg">
                                <i class="fas fa-users text-white text-2xl"></i>
                            </div>
                        </div>
                        <div class="text-3xl font-bold text-gray-900 stat-counter" data-target="247">0</div>
                        <div class="text-sm text-gray-600 mt-1">Étudiants inscrits</div>
                    </div>

                    <div class="glass-card rounded-2xl p-6 stat-card scroll-animate hover-lift" style="animation-delay: 0.3s;">
                        <div class="flex items-center justify-center mb-2">
                            <div class="p-3 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg">
                                <i class="fas fa-chart-line text-white text-2xl"></i>
                            </div>
                        </div>
                        <div class="text-3xl font-bold text-gray-900 stat-counter" data-target="89">0</div>
                        <div class="text-sm text-gray-600 mt-1">Taux de réussite %</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Title -->
        <div class="mb-10 scroll-animate text-center">
            <h2 class="text-3xl font-bold text-gray-900 mb-2">Outils de gestion</h2>
            <p class="text-gray-600">Accédez rapidement à vos fonctionnalités principales</p>
        </div>

        <!-- Grid des actions de gestion avec 3D Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">

            <!-- Gestion des cours -->
            <div class="card-3d glass-card rounded-2xl p-8 scroll-animate stagger-item border-2 border-white/50 hover-lift">
                <div class="card-3d-inner">
                    <div class="flex items-center mb-6">
                        <div class="icon-3d p-4 bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl shadow-lg transform transition-transform">
                            <i class="fas fa-book text-white text-2xl"></i>
                        </div>
                        <h3 class="ml-4 text-xl font-bold text-gray-900">Mes Cours</h3>
                    </div>
                    <p class="text-gray-600 mb-6 leading-relaxed">Créez, modifiez et gérez vos formations complètes</p>
                    <div class="space-y-3">
                        <a href="create-course.php" class="btn-3d block w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white text-center py-3 px-4 rounded-xl font-medium shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-plus mr-2"></i>Nouveau cours
                        </a>
                        <a href="edit-course.php" class="btn-3d block w-full bg-gradient-to-r from-gray-600 to-gray-700 text-white text-center py-3 px-4 rounded-xl font-medium shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-edit mr-2"></i>Modifier cours
                        </a>
                    </div>
                </div>
            </div>

            <!-- Gestion des leçons -->
            <div class="card-3d glass-card rounded-2xl p-8 scroll-animate stagger-item border-2 border-white/50 hover-lift">
                <div class="card-3d-inner">
                    <div class="flex items-center mb-6">
                        <div class="icon-3d p-4 bg-gradient-to-br from-green-500 to-green-600 rounded-2xl shadow-lg transform transition-transform">
                            <i class="fas fa-chalkboard-teacher text-white text-2xl"></i>
                        </div>
                        <h3 class="ml-4 text-xl font-bold text-gray-900">Leçons</h3>
                    </div>
                    <p class="text-gray-600 mb-6 leading-relaxed">Créez et organisez vos contenus pédagogiques</p>
                    <div class="space-y-3">
                        <a href="create-lesson.php" class="btn-3d block w-full bg-gradient-to-r from-green-600 to-green-700 text-white text-center py-3 px-4 rounded-xl font-medium shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-plus mr-2"></i>Nouvelle leçon
                        </a>
                    </div>
                </div>
            </div>

            <!-- Gestion des quiz -->
            <div class="card-3d glass-card rounded-2xl p-8 scroll-animate stagger-item border-2 border-white/50 hover-lift">
                <div class="card-3d-inner">
                    <div class="flex items-center mb-6">
                        <div class="icon-3d p-4 bg-gradient-to-br from-purple-500 to-purple-600 rounded-2xl shadow-lg transform transition-transform">
                            <i class="fas fa-question-circle text-white text-2xl"></i>
                        </div>
                        <h3 class="ml-4 text-xl font-bold text-gray-900">Quiz & Examens</h3>
                    </div>
                    <p class="text-gray-600 mb-6 leading-relaxed">Évaluez les compétences de vos étudiants</p>
                    <div class="space-y-3">
                        <a href="create-quiz.php" class="btn-3d block w-full bg-gradient-to-r from-purple-600 to-purple-700 text-white text-center py-3 px-4 rounded-xl font-medium shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-plus mr-2"></i>Nouveau quiz
                        </a>
                        <a href="manage-exams.php" class="btn-3d block w-full bg-gradient-to-r from-indigo-600 to-indigo-700 text-white text-center py-3 px-4 rounded-xl font-medium shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-clipboard-list mr-2"></i>Gérer examens
                        </a>
                    </div>
                </div>
            </div>

            <!-- Banque de questions -->
            <div class="card-3d glass-card rounded-2xl p-8 scroll-animate stagger-item border-2 border-white/50 hover-lift">
                <div class="card-3d-inner">
                    <div class="flex items-center mb-6">
                        <div class="icon-3d p-4 bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-2xl shadow-lg transform transition-transform">
                            <i class="fas fa-database text-white text-2xl"></i>
                        </div>
                        <h3 class="ml-4 text-xl font-bold text-gray-900">Questions</h3>
                    </div>
                    <p class="text-gray-600 mb-6 leading-relaxed">Gérez votre bibliothèque de questions</p>
                    <div class="space-y-3">
                        <a href="question-bank.php" class="btn-3d block w-full bg-gradient-to-r from-yellow-600 to-yellow-700 text-white text-center py-3 px-4 rounded-xl font-medium shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-list mr-2"></i>Voir questions
                        </a>
                        <a href="questions-bank.php" class="btn-3d block w-full bg-gradient-to-r from-orange-600 to-orange-700 text-white text-center py-3 px-4 rounded-xl font-medium shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-plus mr-2"></i>Ajouter question
                        </a>
                    </div>
                </div>
            </div>

            <!-- Gestion des étudiants -->
            <div class="card-3d glass-card rounded-2xl p-8 scroll-animate stagger-item border-2 border-white/50 hover-lift">
                <div class="card-3d-inner">
                    <div class="flex items-center mb-6">
                        <div class="icon-3d p-4 bg-gradient-to-br from-red-500 to-red-600 rounded-2xl shadow-lg transform transition-transform">
                            <i class="fas fa-users text-white text-2xl"></i>
                        </div>
                        <h3 class="ml-4 text-xl font-bold text-gray-900">Étudiants</h3>
                    </div>
                    <p class="text-gray-600 mb-6 leading-relaxed">Suivez la progression de vos apprenants</p>
                    <div class="space-y-3">
                        <a href="manage-students.php" class="btn-3d block w-full bg-gradient-to-r from-red-600 to-red-700 text-white text-center py-3 px-4 rounded-xl font-medium shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-users mr-2"></i>Gérer étudiants
                        </a>
                    </div>
                </div>
            </div>

            <!-- Ressources -->
            <div class="card-3d glass-card rounded-2xl p-8 scroll-animate stagger-item border-2 border-white/50 hover-lift">
                <div class="card-3d-inner">
                    <div class="flex items-center mb-6">
                        <div class="icon-3d p-4 bg-gradient-to-br from-teal-500 to-teal-600 rounded-2xl shadow-lg transform transition-transform">
                            <i class="fas fa-folder text-white text-2xl"></i>
                        </div>
                        <h3 class="ml-4 text-xl font-bold text-gray-900">Ressources</h3>
                    </div>
                    <p class="text-gray-600 mb-6 leading-relaxed">Centralisez vos supports pédagogiques</p>
                    <div class="space-y-3">
                        <a href="resources.php" class="btn-3d block w-full bg-gradient-to-r from-teal-600 to-teal-700 text-white text-center py-3 px-4 rounded-xl font-medium shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-folder-open mr-2"></i>Mes ressources
                        </a>
                    </div>
                </div>
            </div>

            <!-- Réunions -->
            <div class="card-3d glass-card rounded-2xl p-8 scroll-animate stagger-item border-2 border-white/50 hover-lift">
                <div class="card-3d-inner">
                    <div class="flex items-center mb-6">
                        <div class="icon-3d p-4 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-2xl shadow-lg transform transition-transform">
                            <i class="fas fa-video text-white text-2xl"></i>
                        </div>
                        <h3 class="ml-4 text-xl font-bold text-gray-900">Réunions</h3>
                    </div>
                    <p class="text-gray-600 mb-6 leading-relaxed">Organisez vos sessions virtuelles</p>
                    <div class="space-y-3">
                        <a href="manage-meetings.php" class="btn-3d block w-full bg-gradient-to-r from-indigo-600 to-indigo-700 text-white text-center py-3 px-4 rounded-xl font-medium shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-calendar mr-2"></i>Gérer réunions
                        </a>
                    </div>
                </div>
            </div>

            <!-- Analytics -->
            <div class="card-3d glass-card rounded-2xl p-8 scroll-animate stagger-item border-2 border-white/50 hover-lift">
                <div class="card-3d-inner">
                    <div class="flex items-center mb-6">
                        <div class="icon-3d p-4 bg-gradient-to-br from-pink-500 to-pink-600 rounded-2xl shadow-lg transform transition-transform">
                            <i class="fas fa-chart-bar text-white text-2xl"></i>
                        </div>
                        <h3 class="ml-4 text-xl font-bold text-gray-900">Analytics</h3>
                    </div>
                    <p class="text-gray-600 mb-6 leading-relaxed">Analysez les performances et tendances</p>
                    <div class="space-y-3">
                        <a href="analytics.php" class="btn-3d block w-full bg-gradient-to-r from-pink-600 to-pink-700 text-white text-center py-3 px-4 rounded-xl font-medium shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-chart-line mr-2"></i>Voir analytics
                        </a>
                    </div>
                </div>
            </div>

            <!-- Sécurité des examens -->
            <div class="card-3d glass-card rounded-2xl p-8 scroll-animate stagger-item border-2 border-white/50 hover-lift">
                <div class="card-3d-inner">
                    <div class="flex items-center mb-6">
                        <div class="icon-3d p-4 bg-gradient-to-br from-slate-500 to-slate-600 rounded-2xl shadow-lg transform transition-transform">
                            <i class="fas fa-shield-alt text-white text-2xl"></i>
                        </div>
                        <h3 class="ml-4 text-xl font-bold text-gray-900">Sécurité</h3>
                    </div>
                    <p class="text-gray-600 mb-6 leading-relaxed">Contrôlez l'intégrité des examens</p>
                    <div class="space-y-3">
                        <a href="exam-security-report.php" class="btn-3d block w-full bg-gradient-to-r from-slate-600 to-slate-700 text-white text-center py-3 px-4 rounded-xl font-medium shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-file-alt mr-2"></i>Rapports sécurité
                        </a>
                    </div>
                </div>
            </div>

        </div>

        <!-- Actions rapides avec effet moderne -->
        <div class="mt-16 scroll-animate">
            <div class="glass-card rounded-3xl p-8 border-2 border-white/50">
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900 mb-1">Actions Rapides</h2>
                        <p class="text-gray-600">Accédez rapidement à vos fonctionnalités favorites</p>
                    </div>
                    <div class="hidden md:block">
                        <div class="p-3 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-2xl">
                            <i class="fas fa-bolt text-indigo-600 text-2xl"></i>
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap gap-4">
                    <a href="../messages.php" class="btn-3d group bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-4 rounded-2xl font-medium shadow-lg hover:shadow-xl transition-all flex items-center gap-3">
                        <div class="p-2 bg-white/20 rounded-xl">
                            <i class="fas fa-envelope text-white"></i>
                        </div>
                        <span>Messages</span>
                    </a>
                    <a href="../conference.php" class="btn-3d group bg-gradient-to-r from-green-600 to-green-700 text-white px-6 py-4 rounded-2xl font-medium shadow-lg hover:shadow-xl transition-all flex items-center gap-3">
                        <div class="p-2 bg-white/20 rounded-xl">
                            <i class="fas fa-users text-white"></i>
                        </div>
                        <span>Conférence</span>
                    </a>
                    <a href="../instructor-dashboard.php" class="btn-3d group bg-gradient-to-r from-indigo-600 to-indigo-700 text-white px-6 py-4 rounded-2xl font-medium shadow-lg hover:shadow-xl transition-all flex items-center gap-3">
                        <div class="p-2 bg-white/20 rounded-xl">
                            <i class="fas fa-home text-white"></i>
                        </div>
                        <span>Dashboard Principal</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Footer Spacing -->
        <div class="h-16"></div>

    </div>
</div>

<?php include '../views/layouts/footer.php'; ?>