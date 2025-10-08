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

<!-- Page de gestion instructeur -->
<div class="flex-1 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- En-tête -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Gestion Instructeur</h1>
            <p class="text-gray-600 mt-2">Gérez vos cours, étudiants et ressources pédagogiques</p>
        </div>

        <!-- Grid des actions de gestion -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

            <!-- Gestion des cours -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center mb-4">
                    <div class="p-3 bg-blue-100 rounded-full">
                        <i class="fas fa-book text-blue-600 text-xl"></i>
                    </div>
                    <h3 class="ml-4 text-lg font-semibold text-gray-900">Mes Cours</h3>
                </div>
                <p class="text-gray-600 mb-4">Créez, modifiez et gérez vos cours</p>
                <div class="space-y-2">
                    <a href="create-course.php" class="block w-full bg-blue-600 text-white text-center py-2 px-4 rounded hover:bg-blue-700 transition">
                        <i class="fas fa-plus mr-2"></i>Nouveau cours
                    </a>
                    <a href="edit-course.php" class="block w-full bg-gray-600 text-white text-center py-2 px-4 rounded hover:bg-gray-700 transition">
                        <i class="fas fa-edit mr-2"></i>Modifier cours
                    </a>
                </div>
            </div>

            <!-- Gestion des leçons -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center mb-4">
                    <div class="p-3 bg-green-100 rounded-full">
                        <i class="fas fa-chalkboard-teacher text-green-600 text-xl"></i>
                    </div>
                    <h3 class="ml-4 text-lg font-semibold text-gray-900">Leçons</h3>
                </div>
                <p class="text-gray-600 mb-4">Créez et organisez vos leçons</p>
                <div class="space-y-2">
                    <a href="create-lesson.php" class="block w-full bg-green-600 text-white text-center py-2 px-4 rounded hover:bg-green-700 transition">
                        <i class="fas fa-plus mr-2"></i>Nouvelle leçon
                    </a>
                </div>
            </div>

            <!-- Gestion des quiz -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center mb-4">
                    <div class="p-3 bg-purple-100 rounded-full">
                        <i class="fas fa-question-circle text-purple-600 text-xl"></i>
                    </div>
                    <h3 class="ml-4 text-lg font-semibold text-gray-900">Quiz & Examens</h3>
                </div>
                <p class="text-gray-600 mb-4">Créez des quiz et examens</p>
                <div class="space-y-2">
                    <a href="create-quiz.php" class="block w-full bg-purple-600 text-white text-center py-2 px-4 rounded hover:bg-purple-700 transition">
                        <i class="fas fa-plus mr-2"></i>Nouveau quiz
                    </a>
                    <a href="manage-exams.php" class="block w-full bg-indigo-600 text-white text-center py-2 px-4 rounded hover:bg-indigo-700 transition">
                        <i class="fas fa-clipboard-list mr-2"></i>Gérer examens
                    </a>
                </div>
            </div>

            <!-- Banque de questions -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center mb-4">
                    <div class="p-3 bg-yellow-100 rounded-full">
                        <i class="fas fa-database text-yellow-600 text-xl"></i>
                    </div>
                    <h3 class="ml-4 text-lg font-semibold text-gray-900">Banque de Questions</h3>
                </div>
                <p class="text-gray-600 mb-4">Gérez votre banque de questions</p>
                <div class="space-y-2">
                    <a href="question-bank.php" class="block w-full bg-yellow-600 text-white text-center py-2 px-4 rounded hover:bg-yellow-700 transition">
                        <i class="fas fa-list mr-2"></i>Voir questions
                    </a>
                    <a href="questions-bank.php" class="block w-full bg-orange-600 text-white text-center py-2 px-4 rounded hover:bg-orange-700 transition">
                        <i class="fas fa-plus mr-2"></i>Ajouter question
                    </a>
                </div>
            </div>

            <!-- Gestion des étudiants -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center mb-4">
                    <div class="p-3 bg-red-100 rounded-full">
                        <i class="fas fa-users text-red-600 text-xl"></i>
                    </div>
                    <h3 class="ml-4 text-lg font-semibold text-gray-900">Étudiants</h3>
                </div>
                <p class="text-gray-600 mb-4">Gérez vos étudiants inscrits</p>
                <div class="space-y-2">
                    <a href="manage-students.php" class="block w-full bg-red-600 text-white text-center py-2 px-4 rounded hover:bg-red-700 transition">
                        <i class="fas fa-users mr-2"></i>Gérer étudiants
                    </a>
                </div>
            </div>

            <!-- Ressources -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center mb-4">
                    <div class="p-3 bg-teal-100 rounded-full">
                        <i class="fas fa-folder text-teal-600 text-xl"></i>
                    </div>
                    <h3 class="ml-4 text-lg font-semibold text-gray-900">Ressources</h3>
                </div>
                <p class="text-gray-600 mb-4">Gérez vos ressources pédagogiques</p>
                <div class="space-y-2">
                    <a href="resources.php" class="block w-full bg-teal-600 text-white text-center py-2 px-4 rounded hover:bg-teal-700 transition">
                        <i class="fas fa-folder-open mr-2"></i>Mes ressources
                    </a>
                </div>
            </div>

            <!-- Réunions -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center mb-4">
                    <div class="p-3 bg-indigo-100 rounded-full">
                        <i class="fas fa-video text-indigo-600 text-xl"></i>
                    </div>
                    <h3 class="ml-4 text-lg font-semibold text-gray-900">Réunions</h3>
                </div>
                <p class="text-gray-600 mb-4">Planifiez et gérez vos réunions</p>
                <div class="space-y-2">
                    <a href="manage-meetings.php" class="block w-full bg-indigo-600 text-white text-center py-2 px-4 rounded hover:bg-indigo-700 transition">
                        <i class="fas fa-calendar mr-2"></i>Gérer réunions
                    </a>
                </div>
            </div>

            <!-- Analytics -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center mb-4">
                    <div class="p-3 bg-pink-100 rounded-full">
                        <i class="fas fa-chart-bar text-pink-600 text-xl"></i>
                    </div>
                    <h3 class="ml-4 text-lg font-semibold text-gray-900">Analytics</h3>
                </div>
                <p class="text-gray-600 mb-4">Visualisez vos statistiques</p>
                <div class="space-y-2">
                    <a href="analytics.php" class="block w-full bg-pink-600 text-white text-center py-2 px-4 rounded hover:bg-pink-700 transition">
                        <i class="fas fa-chart-line mr-2"></i>Voir analytics
                    </a>
                </div>
            </div>

            <!-- Sécurité des examens -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center mb-4">
                    <div class="p-3 bg-gray-100 rounded-full">
                        <i class="fas fa-shield-alt text-gray-600 text-xl"></i>
                    </div>
                    <h3 class="ml-4 text-lg font-semibold text-gray-900">Sécurité</h3>
                </div>
                <p class="text-gray-600 mb-4">Rapports de sécurité des examens</p>
                <div class="space-y-2">
                    <a href="exam-security-report.php" class="block w-full bg-gray-600 text-white text-center py-2 px-4 rounded hover:bg-gray-700 transition">
                        <i class="fas fa-file-alt mr-2"></i>Rapports sécurité
                    </a>
                </div>
            </div>

        </div>

        <!-- Actions rapides -->
        <div class="mt-8 bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-6">Actions Rapides</h2>
            <div class="flex flex-wrap gap-4">
                <a href="../messages.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-envelope mr-2"></i>Messages
                </a>
                <a href="../conference.php" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                    <i class="fas fa-users mr-2"></i>Conférence
                </a>
                <a href="../instructor-dashboard.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                    <i class="fas fa-home mr-2"></i>Retour au dashboard
                </a>
            </div>
        </div>

    </div>
</div>

<?php include '../views/layouts/footer.php'; ?>