<?php
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'utils/Security.php';

// Démarrer la session et vérifier l'authentification
SessionManager::start();
SessionManager::requireAuth();

$userId = SessionManager::getUserId();

// Récupérer les données utilisateur depuis la base
try {
    $db = Database::getInstance();
    $sql = "SELECT * FROM utilisateurs WHERE id = ?";
    $stmt = $db->query($sql, [$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Si l'utilisateur n'existe pas en base, utiliser les données de session
    if (!$user) {
        $user = [
            'id' => $userId,
            'prenom' => $_SESSION['prenom'],
            'nom' => $_SESSION['nom'],
            'email' => $_SESSION['email'],
            'telephone' => '0123456789',
            'date_naissance' => '1990-01-01',
            'type_permis' => 'B',
            'photo_profil' => '',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
    }
} catch (Exception $e) {
    // En cas d'erreur, utiliser des données par défaut
    $user = [
        'id' => $userId,
        'prenom' => $_SESSION['prenom'],
        'nom' => $_SESSION['nom'],
        'email' => $_SESSION['email'],
        'telephone' => '0123456789',
        'date_naissance' => '1990-01-01',
        'type_permis' => 'B',
        'photo_profil' => '',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];
}

// Données par défaut pour éviter les erreurs
$userGamification = [
    'level' => 3,
    'total_points' => 1250,
    'points' => 1250,
    'current_streak' => 5
];

$recentBadges = [
    [
        'name' => 'Premier cours',
        'icon' => 'fa-award',
        'color_class' => 'from-blue-400 to-blue-600',
        'earned_at' => date('Y-m-d H:i:s', strtotime('-5 days'))
    ],
    [
        'name' => 'Studieux',
        'icon' => 'fa-book',
        'color_class' => 'from-green-400 to-green-600',
        'earned_at' => date('Y-m-d H:i:s', strtotime('-3 days'))
    ],
    [
        'name' => 'Persévérant',
        'icon' => 'fa-trophy',
        'color_class' => 'from-yellow-400 to-yellow-600',
        'earned_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
    ]
];

$revisionStats = [
    'total_cards' => 45,
    'mastery_percentage' => 72,
    'retention_rate' => 85,
    'average_interval' => 5
];

$todayCards = []; // Aucune carte à réviser aujourd'hui

$settings = [
    'daily_goal' => 20,
    'new_cards_per_day' => 10,
    'review_time_limit' => 30
];

$error = '';
$success = '';

// Gestion des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_photo') {
        // Traitement de l'upload de photo
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/profile_photos/';

            // Créer le dossier s'il n'existe pas
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $file = $_FILES['profile_photo'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $maxSize = 5 * 1024 * 1024; // 5MB

            if (!in_array($file['type'], $allowedTypes)) {
                $error = 'Type de fichier non autorisé. Utilisez JPG, PNG, GIF ou WebP.';
            } elseif ($file['size'] > $maxSize) {
                $error = 'Le fichier doit faire moins de 5MB.';
            } else {
                // Générer un nom unique
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $fileName = $userId . '_' . time() . '.' . $extension;
                $filePath = $uploadDir . $fileName;

                if (move_uploaded_file($file['tmp_name'], $filePath)) {
                    // Supprimer l'ancienne photo s'il y en a une
                    if (!empty($user['photo_profil']) && file_exists($uploadDir . $user['photo_profil'])) {
                        unlink($uploadDir . $user['photo_profil']);
                    }

                    // Mettre à jour la base de données
                    try {
                        $sql = "UPDATE utilisateurs SET photo_profil = ? WHERE id = ?";
                        $db->query($sql, [$fileName, $userId]);
                        $success = 'Photo de profil mise à jour avec succès.';
                        $user['photo_profil'] = $fileName;
                    } catch (Exception $e) {
                        $error = 'Erreur lors de la mise à jour : ' . $e->getMessage();
                        unlink($filePath);
                    }
                } else {
                    $error = 'Erreur lors de l\'upload du fichier.';
                }
            }
        } else {
            $error = 'Aucun fichier sélectionné ou erreur d\'upload.';
        }
    } elseif ($action === 'update_profile') {
        // Traitement de la modification des informations personnelles
        try {
            // Validation des champs requis
            if (empty($_POST['prenom']) || empty($_POST['nom']) || empty($_POST['email'])) {
                throw new Exception('Les champs prénom, nom et email sont obligatoires.');
            }

            // Validation de l'email
            if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Format d\'email invalide.');
            }

            // Préparer les données à mettre à jour
            $updateData = [
                'prenom' => trim($_POST['prenom']),
                'nom' => trim($_POST['nom']),
                'email' => trim($_POST['email']),
                'telephone' => trim($_POST['telephone'] ?? ''),
                'date_naissance' => $_POST['date_naissance'] ?? null,
                'type_permis' => $_POST['type_permis'] ?? 'B'
            ];

            // Mettre à jour en base de données
            $sql = "UPDATE utilisateurs SET prenom = ?, nom = ?, email = ?, telephone = ?, date_naissance = ?, type_permis = ?, updated_at = NOW() WHERE id = ?";
            $db->query($sql, [
                $updateData['prenom'],
                $updateData['nom'],
                $updateData['email'],
                $updateData['telephone'],
                $updateData['date_naissance'],
                $updateData['type_permis'],
                $userId
            ]);

            // Mettre à jour les données de session
            $_SESSION['prenom'] = $updateData['prenom'];
            $_SESSION['nom'] = $updateData['nom'];
            $_SESSION['email'] = $updateData['email'];

            // Mettre à jour les données locales
            $user = array_merge($user, $updateData);

            $success = 'Profil mis à jour avec succès.';

        } catch (Exception $e) {
            $error = 'Erreur lors de la mise à jour du profil : ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Mon profil - I-Tatitra';
$showNavigation = true;
?>

<?php include 'views/layouts/header.php'; ?>

<main class="bg-slate-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Mon profil</h1>
                    <p class="text-slate-600 mt-2">Gérez vos informations personnelles et paramètres</p>
                </div>

                <a href="dashboard.php" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-50 transition">
                    <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Retour au tableau de bord
                </a>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center space-x-3 mb-6">
            <svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg flex items-center space-x-3 mb-6">
            <svg class="w-5 h-5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span><?php echo htmlspecialchars($success); ?></span>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Photo de profil -->
                <div class="bg-white rounded-lg shadow-sm border p-6 text-center">
                    <div class="relative inline-block">
                        <?php if (!empty($user['photo_profil']) && file_exists('uploads/profile_photos/' . $user['photo_profil'])): ?>
                            <img src="uploads/profile_photos/<?php echo htmlspecialchars($user['photo_profil']); ?>"
                                 alt="Photo de profil"
                                 class="w-24 h-24 rounded-full object-cover mx-auto border-4 border-blue-100">
                        <?php else: ?>
                            <div class="w-24 h-24 bg-blue-500 rounded-full flex items-center justify-center mx-auto border-4 border-blue-100">
                                <span class="text-white text-3xl font-bold">
                                    <?php echo strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)); ?>
                                </span>
                            </div>
                        <?php endif; ?>

                        <!-- Bouton pour changer la photo -->
                        <button onclick="document.getElementById('photoInput').click()"
                                class="absolute bottom-0 right-0 bg-blue-500 text-white rounded-full p-2 shadow-lg hover:bg-blue-600 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Input file caché -->
                    <form id="photoForm" method="post" enctype="multipart/form-data" style="display: none;">
                        <input type="file" id="photoInput" name="profile_photo" accept="image/*">
                        <input type="hidden" name="action" value="update_photo">
                    </form>

                    <h3 class="text-lg font-semibold text-slate-900 mt-4">
                        <?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?>
                    </h3>
                    <p class="text-slate-600 text-sm"><?php echo htmlspecialchars($user['email']); ?></p>
                    <p class="text-slate-500 text-xs mt-2">
                        Membre depuis <?php echo date('F Y', strtotime($user['created_at'])); ?>
                    </p>
                </div>

                <!-- Statistiques rapides -->
                <div class="bg-white rounded-lg shadow-sm border p-6">
                    <h3 class="font-semibold text-slate-900 mb-4">Mes statistiques</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Niveau</span>
                            <span class="font-medium text-blue-600">Niveau <?php echo $userGamification['level']; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Points totaux</span>
                            <span class="font-medium"><?php echo number_format($userGamification['total_points']); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Badges obtenus</span>
                            <span class="font-medium"><?php echo count($recentBadges); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Séquence actuelle</span>
                            <span class="font-medium"><?php echo $userGamification['current_streak']; ?> jours</span>
                        </div>
                        <hr class="my-3">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Cartes à réviser</span>
                            <span class="font-medium text-orange-600"><?php echo count($todayCards); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Total cartes</span>
                            <span class="font-medium"><?php echo $revisionStats['total_cards']; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Taux de maîtrise</span>
                            <span class="font-medium"><?php echo $revisionStats['mastery_percentage']; ?>%</span>
                        </div>
                    </div>
                </div>

                <!-- Actions rapides -->
                <div class="bg-white rounded-lg shadow-sm border p-6">
                    <h3 class="font-semibold text-slate-900 mb-4">Actions rapides</h3>
                    <div class="space-y-3">
                        <a href="cours.php" class="block w-full bg-gray-600 text-white text-center py-2 px-4 rounded hover:bg-gray-700 transition">
                            <i class="fas fa-book mr-2"></i>
                            Mes cours
                        </a>
                        <a href="revision-cards.php" class="block w-full bg-orange-500 text-white text-center py-2 px-4 rounded hover:bg-orange-600 transition">
                            <i class="fas fa-brain mr-2"></i>
                            Révisions
                        </a>
                        <a href="examens.php" class="block w-full bg-white border border-gray-300 text-gray-700 text-center py-2 px-4 rounded hover:bg-gray-50 transition">
                            <i class="fas fa-clipboard-check mr-2"></i>
                            Examens
                        </a>
                        <a href="messages.php" class="block w-full bg-white border border-gray-300 text-gray-700 text-center py-2 px-4 rounded hover:bg-gray-50 transition">
                            <i class="fas fa-envelope mr-2"></i>
                            Messages
                        </a>
                    </div>
                </div>
            </div>

            <!-- Contenu principal -->
            <div class="lg:col-span-2 space-y-6">

                <!-- Badges récents -->
                <?php if (!empty($recentBadges)): ?>
                <div class="bg-white rounded-lg shadow-sm border p-6">
                    <h2 class="text-xl font-bold text-slate-900 mb-6">Mes Badges Récents</h2>
                    <div class="grid grid-cols-3 md:grid-cols-5 gap-4">
                        <?php foreach ($recentBadges as $badge): ?>
                        <div class="text-center">
                            <div class="w-16 h-16 mx-auto mb-2 rounded-full bg-gradient-to-br <?php echo $badge['color_class']; ?> flex items-center justify-center shadow-lg">
                                <i class="fas <?php echo $badge['icon']; ?> text-white text-xl"></i>
                            </div>
                            <p class="text-xs font-medium text-slate-700"><?php echo htmlspecialchars($badge['name']); ?></p>
                            <p class="text-xs text-slate-500"><?php echo date('d/m', strtotime($badge['earned_at'])); ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Informations personnelles -->
                <div class="bg-white rounded-lg shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-slate-900">Informations personnelles</h2>
                        <button id="editProfileBtn" onclick="toggleEditMode()" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 transition">
                            <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Modifier
                        </button>
                    </div>

                    <!-- Mode lecture -->
                    <div id="viewMode" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Prénom</label>
                            <div class="bg-gray-50 p-3 rounded border">
                                <?php echo htmlspecialchars($user['prenom']); ?>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nom</label>
                            <div class="bg-gray-50 p-3 rounded border">
                                <?php echo htmlspecialchars($user['nom']); ?>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                            <div class="bg-gray-50 p-3 rounded border">
                                <?php echo htmlspecialchars($user['email']); ?>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Téléphone</label>
                            <div class="bg-gray-50 p-3 rounded border">
                                <?php echo htmlspecialchars($user['telephone'] ?: 'Non renseigné'); ?>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date de naissance</label>
                            <div class="bg-gray-50 p-3 rounded border">
                                <?php echo $user['date_naissance'] ? date('d/m/Y', strtotime($user['date_naissance'])) : 'Non renseignée'; ?>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Type de permis</label>
                            <div class="bg-gray-50 p-3 rounded border">
                                Permis <?php echo htmlspecialchars($user['type_permis']); ?> - Voiture
                            </div>
                        </div>
                    </div>

                    <!-- Mode édition -->
                    <div id="editMode" style="display: none;">
                        <form method="post">
                            <input type="hidden" name="action" value="update_profile">

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Prénom *</label>
                                    <input type="text" name="prenom" value="<?php echo htmlspecialchars($user['prenom']); ?>"
                                           class="w-full p-3 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500" required>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nom *</label>
                                    <input type="text" name="nom" value="<?php echo htmlspecialchars($user['nom']); ?>"
                                           class="w-full p-3 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500" required>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>"
                                           class="w-full p-3 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500" required>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Téléphone</label>
                                    <input type="tel" name="telephone" value="<?php echo htmlspecialchars($user['telephone']); ?>"
                                           class="w-full p-3 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Date de naissance</label>
                                    <input type="date" name="date_naissance" value="<?php echo $user['date_naissance']; ?>"
                                           class="w-full p-3 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Type de permis</label>
                                    <select name="type_permis" class="w-full p-3 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500">
                                        <option value="A" <?php echo $user['type_permis'] === 'A' ? 'selected' : ''; ?>>Permis A - Moto</option>
                                        <option value="A1" <?php echo $user['type_permis'] === 'A1' ? 'selected' : ''; ?>>Permis A1 - Moto légère</option>
                                        <option value="A2" <?php echo $user['type_permis'] === 'A2' ? 'selected' : ''; ?>>Permis A2 - Moto intermédiaire</option>
                                        <option value="B" <?php echo $user['type_permis'] === 'B' ? 'selected' : ''; ?>>Permis B - Voiture</option>
                                        <option value="C" <?php echo $user['type_permis'] === 'C' ? 'selected' : ''; ?>>Permis C - Poids lourd</option>
                                        <option value="D" <?php echo $user['type_permis'] === 'D' ? 'selected' : ''; ?>>Permis D - Transport en commun</option>
                                    </select>
                                </div>
                            </div>

                            <div class="flex justify-end space-x-4 mt-6">
                                <button type="button" onclick="toggleEditMode()" class="px-4 py-2 border border-gray-300 rounded text-gray-700 hover:bg-gray-50 transition">
                                    Annuler
                                </button>
                                <button type="submit" class="px-6 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 transition">
                                    Sauvegarder
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Préférences -->
                <div class="bg-white rounded-lg shadow-sm border p-6">
                    <h2 class="text-xl font-bold text-slate-900 mb-6">Liens rapides</h2>

                    <div class="grid grid-cols-2 gap-4">
                        <a href="settings.php" class="bg-blue-500 text-white p-4 rounded-lg text-center hover:bg-blue-600 transition">
                            <i class="fas fa-cog mb-2 text-2xl block"></i>
                            <span>Paramètres</span>
                        </a>
                        <a href="profile.php" class="bg-gray-500 text-white p-4 rounded-lg text-center hover:bg-gray-600 transition">
                            <i class="fas fa-user mb-2 text-2xl block"></i>
                            <span>Profil complet</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Upload de photo
document.getElementById('photoInput').addEventListener('change', function() {
    if (this.files && this.files[0]) {
        const file = this.files[0];

        // Vérifications
        if (!file.type.startsWith('image/')) {
            alert('Veuillez sélectionner une image.');
            return;
        }

        if (file.size > 5000000) {
            alert('Le fichier est trop volumineux (max 5MB).');
            return;
        }

        // Soumettre le formulaire
        document.getElementById('photoForm').submit();
    }
});

// Mode édition du profil
function toggleEditMode() {
    const viewMode = document.getElementById('viewMode');
    const editMode = document.getElementById('editMode');
    const editBtn = document.getElementById('editProfileBtn');

    if (viewMode.style.display === 'none') {
        // Passer en mode lecture
        viewMode.style.display = 'block';
        editMode.style.display = 'none';
        editBtn.innerHTML = '<svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>Modifier';
    } else {
        // Passer en mode édition
        viewMode.style.display = 'none';
        editMode.style.display = 'block';
        editBtn.innerHTML = '<svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>Annuler';
    }
}

console.log('✅ Profile page loaded successfully!');
</script>

<?php include 'views/layouts/footer.php'; ?>