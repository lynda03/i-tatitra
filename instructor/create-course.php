<?php
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../controllers/InstructorController.php';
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

$instructorController = new InstructorController();
$error = '';
$success = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_course') {

    // Vérification CSRF
    if (!Security::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token de sécurité invalide';
    } else {
        $result = $instructorController->createCourse($_POST, $_FILES);

        if ($result['success']) {
            $success = $result['message'];
            // Rediriger vers l'édition du cours
            $_SESSION['flash_message'] = $result['message'];
            $_SESSION['flash_type'] = 'success';
            header('Location: edit-course.php?id=' . $result['course_id']);
            exit();
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'Créer une formation - I-Tatitra';
$showNavigation = true;

// Inclure le header principal
include '../views/layouts/header.php';
?>

<style>
    .preview-image {
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
    }
    .file-upload-zone {
        border: 2px dashed #cbd5e1;
        transition: all 0.3s ease;
    }
    .file-upload-zone:hover,
    .file-upload-zone.dragover {
        border-color: #4f46e5;
        background-color: #f8fafc;
    }
</style>

<main class="bg-slate-50 py-8">
    <div class="max-w-4xl mx-auto px-4">
        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Créer une nouvelle formation</h1>
                    <p class="text-slate-600 mt-2">Définissez les informations de base de votre formation</p>
                </div>
                <a href="../instructor-dashboard.php" class="btn-outline">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Retour
                </a>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center space-x-3 mb-6">
            <i class="fas fa-exclamation-triangle"></i>
            <span><?php echo Security::escapeOutput($error); ?></span>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg flex items-center space-x-3 mb-6">
            <i class="fas fa-check-circle"></i>
            <span><?php echo Security::escapeOutput($success); ?></span>
        </div>
        <?php endif; ?>

        <!-- Formulaire -->
        <form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="action" value="create_course">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">

            <!-- Carte principale -->
            <div class="card">
                <h2 class="text-xl font-bold text-slate-900 mb-6">Informations générales</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Titre -->
                    <div class="md:col-span-2">
                        <label for="titre" class="label">
                            Titre de la formation <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               id="titre"
                               name="titre"
                               required
                               maxlength="255"
                               class="input-field"
                               placeholder="Ex: Code de la route - Préparation complète"
                               value="<?php echo Security::escapeOutput($_POST['titre'] ?? ''); ?>">
                        <p class="text-sm text-slate-500 mt-1">Maximum 255 caractères</p>
                    </div>

                    <!-- Description -->
                    <div class="md:col-span-2">
                        <label for="description" class="label">
                            Description <span class="text-red-500">*</span>
                        </label>
                        <textarea id="description"
                                  name="description"
                                  required
                                  rows="5"
                                  class="input-field"
                                  placeholder="Décrivez le contenu et les objectifs de votre formation..."><?php echo Security::escapeOutput($_POST['description'] ?? ''); ?></textarea>
                        <p class="text-sm text-slate-500 mt-1">Décrivez clairement ce que les apprenants vont apprendre</p>
                    </div>

                    <!-- Type de permis -->
                    <div>
                        <label for="type_permis" class="label">
                            Type de permis <span class="text-red-500">*</span>
                        </label>
                        <select id="type_permis"
                                name="type_permis"
                                required
                                class="input-field">
                            <option value="">Sélectionnez un type</option>
                            <?php foreach (PERMIS_TYPES as $type => $description): ?>
                            <option value="<?php echo $type; ?>" <?php echo ($_POST['type_permis'] ?? '') === $type ? 'selected' : ''; ?>>
                                <?php echo Security::escapeOutput($description); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Niveau -->
                    <div>
                        <label for="niveau" class="label">
                            Niveau de difficulté
                        </label>
                        <select id="niveau" name="niveau" class="input-field">
                            <option value="debutant" <?php echo ($_POST['niveau'] ?? 'debutant') === 'debutant' ? 'selected' : ''; ?>>Débutant</option>
                            <option value="intermediaire" <?php echo ($_POST['niveau'] ?? '') === 'intermediaire' ? 'selected' : ''; ?>>Intermédiaire</option>
                            <option value="avance" <?php echo ($_POST['niveau'] ?? '') === 'avance' ? 'selected' : ''; ?>>Avancé</option>
                        </select>
                    </div>

                    <!-- Durée estimée -->
                    <div>
                        <label for="duree_estimee" class="label">
                            Durée estimée (minutes)
                        </label>
                        <input type="number"
                               id="duree_estimee"
                               name="duree_estimee"
                               min="15"
                               max="600"
                               class="input-field"
                               placeholder="60"
                               value="<?php echo Security::escapeOutput($_POST['duree_estimee'] ?? '60'); ?>">
                    </div>
                </div>
            </div>

            <!-- Image du cours -->
            <div class="card">
                <h2 class="text-xl font-bold text-slate-900 mb-4">Image du cours</h2>

                <div class="file-upload-zone p-6 rounded-lg text-center" id="imageUploadZone">
                    <div id="uploadPrompt">
                        <i class="fas fa-image text-4xl text-slate-400 mb-4"></i>
                        <p class="text-slate-600 mb-2">Glissez votre image ici ou cliquez pour sélectionner</p>
                        <p class="text-sm text-slate-500">PNG, JPG, GIF jusqu'à 5MB</p>
                        <input type="file"
                               id="image"
                               name="image"
                               accept="image/*"
                               class="hidden">
                    </div>
                    <div id="imagePreview" class="hidden">
                        <img id="previewImg" src="" alt="Aperçu" class="max-h-48 mx-auto rounded-lg shadow-md">
                        <p class="mt-2 text-sm text-slate-600" id="fileName"></p>
                        <button type="button" onclick="clearImage()" class="mt-2 text-red-600 hover:text-red-700">
                            <i class="fas fa-trash mr-1"></i>Supprimer
                        </button>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="card">
                <div class="flex flex-col sm:flex-row gap-4 sm:justify-between">
                    <div class="flex gap-4">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-plus mr-2"></i>
                            Créer la formation
                        </button>
                        <button type="button" onclick="saveDraft()" class="btn-secondary">
                            <i class="fas fa-save mr-2"></i>
                            Sauvegarder brouillon
                        </button>
                    </div>
                    <a href="../instructor-dashboard.php" class="btn-outline">
                        Annuler
                    </a>
                </div>
            </div>
        </form>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const imageUploadZone = document.getElementById('imageUploadZone');
    const imageInput = document.getElementById('image');
    const uploadPrompt = document.getElementById('uploadPrompt');
    const imagePreview = document.getElementById('imagePreview');
    const previewImg = document.getElementById('previewImg');
    const fileName = document.getElementById('fileName');

    // Click sur la zone d'upload
    imageUploadZone.addEventListener('click', function(e) {
        if (e.target !== imageInput) {
            imageInput.click();
        }
    });

    // Changement de fichier
    imageInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            handleImageFile(file);
        }
    });

    // Drag and drop
    imageUploadZone.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('dragover');
    });

    imageUploadZone.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
    });

    imageUploadZone.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');

        const file = e.dataTransfer.files[0];
        if (file && file.type.startsWith('image/')) {
            imageInput.files = e.dataTransfer.files;
            handleImageFile(file);
        }
    });

    function handleImageFile(file) {
        // Validation
        if (!file.type.startsWith('image/')) {
            alert('Veuillez sélectionner une image');
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert('L\'image ne doit pas dépasser 5MB');
            return;
        }

        // Prévisualisation
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            fileName.textContent = file.name;
            uploadPrompt.classList.add('hidden');
            imagePreview.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }
});

function clearImage() {
    document.getElementById('image').value = '';
    document.getElementById('uploadPrompt').classList.remove('hidden');
    document.getElementById('imagePreview').classList.add('hidden');
}

function saveDraft() {
    // Implémentation future pour sauvegarder un brouillon
    alert('Fonctionnalité de brouillon en cours de développement');
}
</script>

<?php include '../views/layouts/footer.php'; ?>