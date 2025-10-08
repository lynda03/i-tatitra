<?php
/**
 * Script d'installation et configuration I-Tatitra
 * À exécuter UNE SEULE FOIS lors de l'installation
 *
 * IMPORTANT: Supprimer ce fichier après utilisation!
 */

session_start();

// Vérifier si déjà installé
$installLockFile = __DIR__ . '/.installed';
if (file_exists($installLockFile)) {
    die('⚠️ Installation déjà effectuée. Supprimer le fichier .installed pour réinstaller.');
}

$step = $_GET['step'] ?? 1;
$errors = [];
$success = [];

// ===========================================
// TRAITEMENT DES ÉTAPES
// ===========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step == 1) {
        // Étape 1: Vérification système
        $step = 2;
    } elseif ($step == 2) {
        // Étape 2: Configuration BDD
        $dbHost = $_POST['db_host'] ?? '';
        $dbName = $_POST['db_name'] ?? '';
        $dbUser = $_POST['db_user'] ?? '';
        $dbPass = $_POST['db_password'] ?? '';

        // Tester la connexion
        try {
            $dsn = "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4";
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);

            // Sauvegarder dans le fichier de config
            $configContent = <<<PHP
<?php
class Database {
    private static \$instance = null;
    private \$connection;

    private \$host = '$dbHost';
    private \$database = '$dbName';
    private \$username = '$dbUser';
    private \$password = '$dbPass';

    private function __construct() {
        try {
            \$dsn = "mysql:host={\$this->host};dbname={\$this->database};charset=utf8mb4";
            \$this->connection = new PDO(\$dsn, \$this->username, \$this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ]);
        } catch (PDOException \$e) {
            die("Erreur de connexion à la base de données : " . \$e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::\$instance === null) {
            self::\$instance = new self();
        }
        return self::\$instance;
    }

    public function getConnection() {
        return \$this->connection;
    }

    public function query(\$sql, \$params = []) {
        try {
            \$stmt = \$this->connection->prepare(\$sql);
            \$stmt->execute(\$params);
            return \$stmt;
        } catch (PDOException \$e) {
            error_log("Erreur SQL : " . \$e->getMessage() . " | Query: " . \$sql);
            throw new Exception("Erreur lors de l'exécution de la requête");
        }
    }

    public function lastInsertId() {
        return \$this->connection->lastInsertId();
    }

    public function beginTransaction() {
        return \$this->connection->beginTransaction();
    }

    public function commit() {
        return \$this->connection->commit();
    }

    public function rollback() {
        return \$this->connection->rollback();
    }
}

function getDBConnection() {
    return Database::getInstance()->getConnection();
}
?>
PHP;

            file_put_contents(__DIR__ . '/config/database.php', $configContent);
            chmod(__DIR__ . '/config/database.php', 0640);

            $success[] = "Configuration BDD sauvegardée avec succès";
            $_SESSION['db_configured'] = true;
            $step = 3;
        } catch (PDOException $e) {
            $errors[] = "Erreur de connexion: " . $e->getMessage();
        }
    } elseif ($step == 3) {
        // Étape 3: Import SQL
        if (isset($_POST['skip_import'])) {
            $step = 4;
        } else {
            // Importer le fichier SQL
            require_once 'config/database.php';
            try {
                $db = Database::getInstance();
                $sqlFile = __DIR__ . '/i_tatitra.sql';

                if (file_exists($sqlFile)) {
                    $sql = file_get_contents($sqlFile);
                    $db->getConnection()->exec($sql);
                    $success[] = "Base de données importée avec succès";
                    $step = 4;
                } else {
                    $errors[] = "Fichier i_tatitra.sql introuvable";
                }
            } catch (Exception $e) {
                $errors[] = "Erreur lors de l'import: " . $e->getMessage();
            }
        }
    } elseif ($step == 4) {
        // Étape 4: Création admin
        $email = $_POST['admin_email'] ?? '';
        $password = $_POST['admin_password'] ?? '';
        $prenom = $_POST['admin_prenom'] ?? '';
        $nom = $_POST['admin_nom'] ?? '';

        if (empty($email) || empty($password) || empty($prenom) || empty($nom)) {
            $errors[] = "Tous les champs sont obligatoires";
        } else {
            require_once 'config/database.php';
            require_once 'utils/Security.php';

            try {
                $db = Database::getInstance();
                $hashedPassword = Security::hashPassword($password);

                // Vérifier si un admin existe déjà
                $check = $db->query("SELECT COUNT(*) as count FROM utilisateurs WHERE role = 'admin'");
                $result = $check->fetch();

                if ($result['count'] > 0) {
                    $warnings[] = "Un compte admin existe déjà. Création ignorée.";
                    $step = 5;
                } else {
                    $sql = "INSERT INTO utilisateurs (email, password, prenom, nom, role, actif, created_at)
                            VALUES (?, ?, ?, ?, 'admin', 1, NOW())";
                    $db->query($sql, [$email, $hashedPassword, $prenom, $nom]);
                    $success[] = "Compte administrateur créé avec succès";
                    $step = 5;
                }
            } catch (Exception $e) {
                $errors[] = "Erreur lors de la création: " . $e->getMessage();
            }
        }
    } elseif ($step == 5) {
        // Étape 5: Permissions
        $step = 6;
    } elseif ($step == 6) {
        // Finalisation
        // Créer le fichier .installed
        file_put_contents($installLockFile, date('Y-m-d H:i:s'));
        chmod($installLockFile, 0644);

        $success[] = "Installation terminée avec succès!";
        $step = 'complete';
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation I-Tatitra</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 2rem; }
        .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); overflow: hidden; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem; text-align: center; }
        .header h1 { font-size: 2rem; margin-bottom: 0.5rem; }
        .content { padding: 2rem; }
        .steps { display: flex; justify-content: space-between; margin-bottom: 2rem; }
        .step { flex: 1; text-align: center; padding: 0.5rem; border-bottom: 3px solid #e2e8f0; color: #94a3b8; }
        .step.active { border-color: #667eea; color: #667eea; font-weight: 600; }
        .step.completed { border-color: #10b981; color: #10b981; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: #334155; }
        .form-group input { width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
        .form-group input:focus { outline: none; border-color: #667eea; }
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .alert.error { background: #fee; color: #c00; border-left: 4px solid #c00; }
        .alert.success { background: #efe; color: #060; border-left: 4px solid #060; }
        .alert.warning { background: #ffc; color: #960; border-left: 4px solid #960; }
        .btn { display: block; width: 100%; padding: 1rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; }
        .btn:hover { opacity: 0.9; }
        .btn-secondary { background: #64748b; }
        .info-box { background: #f8fafc; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.875rem; color: #475569; }
        .check-list { list-style: none; }
        .check-list li { padding: 0.5rem 0; }
        .check-list li:before { content: "✓ "; color: #10b981; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚗 I-Tatitra</h1>
            <p>Assistant d'installation et configuration</p>
        </div>

        <div class="content">
            <?php if (!empty($errors)): ?>
                <?php foreach ($errors as $error): ?>
                    <div class="alert error">❌ <?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <?php foreach ($success as $msg): ?>
                    <div class="alert success">✅ <?php echo htmlspecialchars($msg); ?></div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($step == 1): ?>
                <!-- Étape 1: Bienvenue -->
                <h2>Bienvenue dans l'installation d'I-Tatitra</h2>
                <p style="margin: 1rem 0;">Cet assistant va vous guider à travers les étapes nécessaires pour configurer votre plateforme.</p>

                <div class="info-box">
                    <strong>Avant de commencer, assurez-vous d'avoir:</strong>
                    <ul class="check-list">
                        <li>PHP 8.2+ installé</li>
                        <li>MySQL ou MariaDB configuré</li>
                        <li>Une base de données créée</li>
                        <li>Les informations de connexion BDD</li>
                    </ul>
                </div>

                <form method="POST">
                    <input type="hidden" name="step" value="1">
                    <button type="submit" class="btn">Commencer l'installation →</button>
                </form>

            <?php elseif ($step == 2): ?>
                <!-- Étape 2: Configuration BDD -->
                <h2>Configuration de la Base de Données</h2>
                <p style="margin: 1rem 0;">Entrez les informations de connexion à votre base de données.</p>

                <form method="POST">
                    <div class="form-group">
                        <label>Hôte:</label>
                        <input type="text" name="db_host" value="127.0.0.1" required>
                    </div>
                    <div class="form-group">
                        <label>Nom de la base:</label>
                        <input type="text" name="db_name" value="i_tatitra" required>
                    </div>
                    <div class="form-group">
                        <label>Utilisateur:</label>
                        <input type="text" name="db_user" value="root" required>
                    </div>
                    <div class="form-group">
                        <label>Mot de passe:</label>
                        <input type="password" name="db_password">
                        <small style="color: #64748b;">⚠️ Utilisez un mot de passe fort en production!</small>
                    </div>
                    <button type="submit" class="btn">Tester et enregistrer →</button>
                </form>

            <?php elseif ($step == 3): ?>
                <!-- Étape 3: Import SQL -->
                <h2>Import de la Base de Données</h2>
                <p style="margin: 1rem 0;">Voulez-vous importer la structure de la base de données maintenant?</p>

                <div class="info-box">
                    Le fichier <strong>i_tatitra.sql</strong> sera importé. Si vous avez déjà importé la base manuellement, vous pouvez ignorer cette étape.
                </div>

                <form method="POST">
                    <button type="submit" class="btn">Importer maintenant →</button>
                    <button type="submit" name="skip_import" value="1" class="btn btn-secondary" style="margin-top: 1rem;">Ignorer (déjà importé)</button>
                </form>

            <?php elseif ($step == 4): ?>
                <!-- Étape 4: Compte admin -->
                <h2>Création du Compte Administrateur</h2>
                <p style="margin: 1rem 0;">Créez votre compte administrateur principal.</p>

                <form method="POST">
                    <div class="form-group">
                        <label>Prénom:</label>
                        <input type="text" name="admin_prenom" required>
                    </div>
                    <div class="form-group">
                        <label>Nom:</label>
                        <input type="text" name="admin_nom" required>
                    </div>
                    <div class="form-group">
                        <label>Email:</label>
                        <input type="email" name="admin_email" required>
                    </div>
                    <div class="form-group">
                        <label>Mot de passe:</label>
                        <input type="password" name="admin_password" minlength="8" required>
                        <small style="color: #64748b;">Minimum 8 caractères</small>
                    </div>
                    <button type="submit" class="btn">Créer le compte →</button>
                </form>

            <?php elseif ($step == 5): ?>
                <!-- Étape 5: Permissions -->
                <h2>Vérification des Permissions</h2>
                <p style="margin: 1rem 0;">Configuration des permissions des fichiers et dossiers.</p>

                <div class="info-box">
                    <strong>Permissions recommandées:</strong>
                    <ul style="margin-top: 0.5rem; margin-left: 1.5rem;">
                        <li>Fichiers: 644</li>
                        <li>Dossiers: 755</li>
                        <li>config/: 750</li>
                        <li>uploads/, logs/, cache/: 775</li>
                    </ul>
                </div>

                <form method="POST">
                    <button type="submit" class="btn">Continuer →</button>
                </form>

            <?php elseif ($step == 'complete'): ?>
                <!-- Installation terminée -->
                <h2>✅ Installation Terminée!</h2>
                <p style="margin: 1rem 0;">Votre plateforme I-Tatitra est maintenant configurée.</p>

                <div class="alert success">
                    <strong>Prochaines étapes:</strong>
                    <ol style="margin-top: 0.5rem; margin-left: 1.5rem;">
                        <li>🔴 <strong>SUPPRIMER ce fichier setup.php</strong></li>
                        <li>Lancer check-config.php pour vérifier la configuration</li>
                        <li>Consulter SECURITE_PRODUCTION.md</li>
                        <li>Configurer HTTPS en production</li>
                        <li>Tester toutes les fonctionnalités</li>
                    </ol>
                </div>

                <a href="login.php" class="btn" style="text-decoration: none; text-align: center; line-height: 1rem;">Accéder à la plateforme →</a>
                <a href="check-config.php" class="btn btn-secondary" style="text-decoration: none; text-align: center; line-height: 1rem; margin-top: 1rem;">Vérifier la configuration</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
