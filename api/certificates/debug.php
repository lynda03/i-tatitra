<?php
// Debug API pour tester la génération de certificats

error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once '../../config/constants.php';
    echo "✅ Constants loaded<br>";

    require_once '../../config/database.php';
    echo "✅ Database config loaded<br>";

    require_once '../../config/session.php';
    echo "✅ Session config loaded<br>";

    require_once '../../utils/SimpleCertificateGenerator.php';
    echo "✅ Certificate generator loaded<br>";

    SessionManager::start();
    echo "✅ Session started<br>";

    if (!SessionManager::isLoggedIn()) {
        echo "❌ User not logged in<br>";
        echo "Session data: <pre>";
        print_r($_SESSION);
        echo "</pre>";

        // Simuler une connexion pour le test
        $_SESSION['user'] = [
            'id' => 1,
            'email' => 'test@example.com',
            'name' => 'Test User'
        ];
        echo "✅ Simulated login<br>";
    } else {
        echo "✅ User is logged in: " . SessionManager::getUserId() . "<br>";
    }

    $db = Database::getInstance();
    echo "✅ Database connected<br>";

    // Tester la génération
    $userInfo = [
        'id' => 1,
        'name' => 'Jean Dupont',
        'email' => 'jean.dupont@example.com'
    ];

    $courseInfo = [
        'id' => 1,
        'title' => 'Test Course',
        'description' => 'Test Description'
    ];

    $generator = new SimpleCertificateGenerator();
    echo "✅ Generator instantiated<br>";

    $certificatePath = $generator->generateCertificate($userInfo, $courseInfo);
    echo "✅ Certificate generated: " . $certificatePath . "<br>";

    if (file_exists($certificatePath)) {
        echo "✅ Certificate file exists<br>";
        echo "File size: " . filesize($certificatePath) . " bytes<br>";
    } else {
        echo "❌ Certificate file not found<br>";
    }

    echo "<h3>Test de génération via API</h3>";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}
?>