<?php
/**
 * Script Sécurisé de Création de Compte Administrateur
 *
 * IMPORTANT:
 * 1. Utilisez ce script UNIQUEMENT en local ou via phpMyAdmin
 * 2. SUPPRIMEZ ce fichier immédiatement après utilisation
 * 3. Ne JAMAIS upload ce fichier sur un serveur de production
 *
 * Accès: http://localhost/I-Tatitra/create-admin-secure.php
 */

// Sécurité: N'exécuter QUE depuis localhost
$allowed_ips = ['127.0.0.1', '::1'];
if (!in_array($_SERVER['REMOTE_ADDR'], $allowed_ips)) {
    die('❌ Accès refusé. Ce script ne peut être exécuté que depuis localhost.');
}

require_once 'config/database.php';
require_once 'utils/Security.php';

$success = false;
$message = '';
$adminCreated = false;

// Vérifier si un admin existe déjà
try {
    $db = Database::getInstance();
    $sql = "SELECT COUNT(*) as count FROM utilisateurs WHERE role = 'admin'";
    $stmt = $db->query($sql);
    $result = $stmt->fetch();
    $adminExists = $result['count'] > 0;
} catch (Exception $e) {
    $message = "❌ Erreur de connexion à la base de données: " . $e->getMessage();
    $adminExists = null;
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_admin'])) {
    try {
        // Récupérer les données
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        $prenom = trim($_POST['prenom'] ?? '');
        $nom = trim($_POST['nom'] ?? '');

        // Validations
        if (empty($email) || empty($password) || empty($prenom) || empty($nom)) {
            throw new Exception("Tous les champs sont obligatoires");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Email invalide");
        }

        if ($password !== $password_confirm) {
            throw new Exception("Les mots de passe ne correspondent pas");
        }

        if (strlen($password) < 8) {
            throw new Exception("Le mot de passe doit contenir au moins 8 caractères");
        }

        // Vérifier si l'email existe déjà
        $sql = "SELECT id FROM utilisateurs WHERE email = ?";
        $stmt = $db->query($sql, [$email]);
        if ($stmt->fetch()) {
            throw new Exception("Cet email existe déjà");
        }

        // Hasher le mot de passe
        $hashedPassword = Security::hashPassword($password);

        // Insérer l'admin
        $sql = "INSERT INTO utilisateurs (email, password, prenom, nom, role, actif, created_at, updated_at)
                VALUES (?, ?, ?, ?, 'admin', 1, NOW(), NOW())";

        $db->query($sql, [$email, $hashedPassword, $prenom, $nom]);

        $success = true;
        $adminCreated = true;
        $message = "✅ Compte administrateur créé avec succès!";

    } catch (Exception $e) {
        $message = "❌ Erreur: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte Admin - I-Tatitra</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center py-12 px-4">
        <div class="max-w-md w-full">
            <!-- Warning Box -->
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                <p class="font-bold">⚠️ ATTENTION SÉCURITÉ</p>
                <p class="text-sm">Ce script doit être <strong>SUPPRIMÉ</strong> immédiatement après utilisation!</p>
            </div>

            <!-- Main Card -->
            <div class="bg-white shadow-md rounded-lg p-8">
                <h1 class="text-2xl font-bold text-center text-gray-800 mb-6">
                    🔐 Créer un Compte Administrateur
                </h1>

                <?php if ($adminExists === true && !$adminCreated): ?>
                    <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-4">
                        <p class="font-bold">⚠️ Un compte admin existe déjà</p>
                        <p class="text-sm">Vous pouvez créer un autre admin si nécessaire, ou supprimer ce script.</p>
                    </div>
                <?php endif; ?>

                <?php if ($message): ?>
                    <div class="<?php echo $success ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?> border px-4 py-3 rounded mb-4">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($adminCreated): ?>
                    <div class="space-y-4">
                        <div class="bg-blue-50 border border-blue-200 rounded p-4">
                            <h3 class="font-bold text-blue-800 mb-2">✅ Compte créé avec succès!</h3>
                            <p class="text-sm text-blue-700 mb-2">Vous pouvez maintenant vous connecter:</p>
                            <a href="login.php" class="inline-block bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                                → Aller à la page de connexion
                            </a>
                        </div>

                        <div class="bg-red-50 border border-red-200 rounded p-4">
                            <h3 class="font-bold text-red-800 mb-2">🗑️ SUPPRIMEZ CE FICHIER MAINTENANT!</h3>
                            <p class="text-sm text-red-700 mb-2">Supprimez le fichier:</p>
                            <code class="bg-red-200 text-red-900 px-2 py-1 rounded text-xs block">
                                C:\wamp64\www\I-Tatitra\create-admin-secure.php
                            </code>
                        </div>
                    </div>
                <?php else: ?>
                    <form method="POST" class="space-y-4">
                        <!-- Prénom -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="prenom">
                                Prénom *
                            </label>
                            <input
                                type="text"
                                id="prenom"
                                name="prenom"
                                required
                                class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:border-blue-500"
                                placeholder="Jean"
                                value="<?php echo htmlspecialchars($_POST['prenom'] ?? ''); ?>"
                            >
                        </div>

                        <!-- Nom -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="nom">
                                Nom *
                            </label>
                            <input
                                type="text"
                                id="nom"
                                name="nom"
                                required
                                class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:border-blue-500"
                                placeholder="Dupont"
                                value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>"
                            >
                        </div>

                        <!-- Email -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="email">
                                Email *
                            </label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                required
                                class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:border-blue-500"
                                placeholder="admin@i-tatitra.com"
                                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                            >
                        </div>

                        <!-- Mot de passe -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="password">
                                Mot de passe * <span class="text-xs text-gray-600">(min 8 caractères)</span>
                            </label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                required
                                minlength="8"
                                class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:border-blue-500"
                                placeholder="••••••••"
                            >
                        </div>

                        <!-- Confirmation mot de passe -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="password_confirm">
                                Confirmer le mot de passe *
                            </label>
                            <input
                                type="password"
                                id="password_confirm"
                                name="password_confirm"
                                required
                                minlength="8"
                                class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:border-blue-500"
                                placeholder="••••••••"
                            >
                        </div>

                        <!-- Submit Button -->
                        <button
                            type="submit"
                            name="create_admin"
                            class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded hover:bg-blue-700 focus:outline-none"
                        >
                            Créer le compte administrateur
                        </button>
                    </form>

                    <!-- Info Box -->
                    <div class="mt-6 bg-gray-50 border border-gray-200 rounded p-4">
                        <h3 class="font-bold text-gray-700 text-sm mb-2">📝 Recommandations</h3>
                        <ul class="text-xs text-gray-600 space-y-1">
                            <li>✓ Utilisez un mot de passe fort (majuscules, minuscules, chiffres, symboles)</li>
                            <li>✓ Utilisez une vraie adresse email</li>
                            <li>✓ Supprimez ce script après création du compte</li>
                            <li>✓ Ne partagez jamais les identifiants admin</li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Footer -->
            <div class="text-center mt-6">
                <p class="text-sm text-gray-600">
                    <a href="index.php" class="text-blue-600 hover:underline">← Retour à l'accueil</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
