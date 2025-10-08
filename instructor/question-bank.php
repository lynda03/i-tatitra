<?php
session_start();
require_once '../config/database.php';

// Vérifier l'authentification et le rôle
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header('Location: /login.php');
    exit();
}

$instructor_id = $_SESSION['user_id'];
$instructor_name = $_SESSION['username'] ?? 'Instructeur';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banque de Questions - I-Tatitra</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <a href="/instructor/dashboard.php" class="text-2xl font-bold text-blue-600">I-Tatitra</a>
                    <span class="text-gray-500">|</span>
                    <span class="text-gray-700">Banque de Questions</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="/instructor/exams.php" class="text-gray-600 hover:text-blue-600">
                        <i class="fas fa-file-alt mr-2"></i>Examens
                    </a>
                    <a href="/instructor/students.php" class="text-gray-600 hover:text-blue-600">
                        <i class="fas fa-users mr-2"></i>Étudiants
                    </a>
                    <div class="relative">
                        <button class="flex items-center space-x-2 text-gray-700">
                            <i class="fas fa-user-circle text-2xl"></i>
                            <span><?php echo htmlspecialchars($instructor_name); ?></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Contenu principal -->
    <div class="container mx-auto px-4 py-8">
        <!-- En-tête avec titre et actions -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">Banque de Questions</h1>
                <p class="text-gray-600 mt-2">Gérez vos questions partagées</p>
            </div>
            
            <div class="flex gap-3">
                <button onclick="openImportModal()" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                    <i class="fas fa-upload mr-2"></i>Importer
                </button>
                <button onclick="openExportModal()" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700">
                    <i class="fas fa-download mr-2"></i>Exporter
                </button>
                <button onclick="createQuestion()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i>Nouvelle Question
                </button>
            </div>
        </div>

        <!-- Partie 2: Filtres et conteneur de questions -->
        <?php include 'question-bank-part2.php'; ?>
        
        <!-- Partie 3: Modals -->
        <?php include 'question-bank-part3.php'; ?>
    </div>

    <!-- JavaScript compilé -->
    <?php include 'question-bank-part4.php'; ?>
    <?php include 'question-bank-part5.php'; ?>
    <?php include 'question-bank-part6.php'; ?>
    <?php include 'question-bank-part7.php'; ?>
    <?php include 'question-bank-part8.php'; ?>
    <?php include 'question-bank-part9.php'; ?>
    <?php include 'question-bank-part10.php'; ?>

</body>
</html>
