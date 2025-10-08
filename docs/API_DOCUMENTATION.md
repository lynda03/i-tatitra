# Documentation API - I-Tatitra

## Vue d'ensemble des APIs

I-Tatitra expose une API REST complète pour toutes les fonctionnalités de la plateforme. Toutes les APIs utilisent l'authentification par session PHP et retournent des réponses JSON.

## Authentification

### Session-based Authentication
```php
// Toutes les requêtes nécessitent une session active
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit();
}
```

### Vérification des Rôles
- `student`: Accès aux cours et quiz
- `instructor`: Création de contenu
- `admin`: Accès complet au système

## Format des Réponses

### Réponse Standard
```json
{
  "success": true|false,
  "message": "Message descriptif",
  "data": {...},
  "errors": []
}
```

### Codes de Statut HTTP
- `200`: Succès
- `400`: Erreur de validation
- `401`: Non authentifié
- `403`: Accès refusé
- `404`: Ressource non trouvée
- `500`: Erreur serveur

## APIs par Module

### Analytics (`/api/analytics/`)

#### GET `/api/analytics/dashboard.php`
Statistiques du tableau de bord
```json
{
  "success": true,
  "data": {
    "total_users": 150,
    "active_courses": 12,
    "completed_quizzes": 450,
    "avg_score": 85.5
  }
}
```

#### POST `/api/analytics/export.php`
Export des données analytiques
```json
{
  "format": "csv|pdf|excel",
  "period": "7d|30d|90d",
  "metrics": ["users", "courses", "quizzes"]
}
```

### Assignments (`/api/assignments/`)

#### POST `/api/assignments/create-assignment.php`
Créer un nouveau devoir
```json
{
  "title": "Devoir Chapitre 1",
  "description": "Questions sur la signalisation",
  "course_id": 1,
  "due_date": "2025-09-20 23:59:59",
  "max_points": 100
}
```

#### POST `/api/assignments/grade-submission.php`
Noter une soumission
```json
{
  "submission_id": 123,
  "score": 85,
  "feedback": "Bon travail, attention aux détails",
  "graded_by": 1
}
```

### Badges (`/api/badges/`)

#### GET `/api/badges/list.php`
Liste des badges disponibles
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Premier Quiz",
      "description": "Complété votre premier quiz",
      "icon": "fa-trophy",
      "points": 50
    }
  ]
}
```

#### GET `/api/badges/user.php?user_id=123`
Badges d'un utilisateur
```json
{
  "success": true,
  "data": {
    "earned_badges": [...],
    "available_badges": [...],
    "total_points": 1250
  }
}
```

### Certificates (`/api/certificates/`)

#### POST `/api/certificates/generate.php`
Générer un certificat
```json
{
  "user_id": 123,
  "course_id": 1,
  "template": "default",
  "custom_text": "Félicitations pour votre réussite"
}
```

#### GET `/api/certificates/verify.php?code=ABC123`
Vérifier un certificat
```json
{
  "success": true,
  "data": {
    "valid": true,
    "user_name": "Jean Dupont",
    "course_title": "Code de la Route",
    "issue_date": "2025-09-11",
    "certificate_id": "CERT-2025-001"
  }
}
```

### Monitoring (`/api/monitoring/`)

#### GET `/api/monitoring/performance-data.php?hours=24`
Données de performance
```json
{
  "success": true,
  "metrics": [
    {
      "timestamp": "2025-09-11 17:30:00",
      "response_time": 245.5,
      "memory_usage_percent": 65.2,
      "db_query_time": 12.3,
      "error_count": 0
    }
  ]
}
```

#### GET `/api/monitoring/main-metrics.php`
Métriques principales
```json
{
  "success": true,
  "metrics": {
    "health_score": 92.5,
    "active_sessions": 45,
    "critical_alerts": 0,
    "avg_response_time": 180
  }
}
```

#### POST `/api/monitoring/acknowledge-alert.php`
Acquitter une alerte
```json
{
  "alert_id": 123
}
```

### PayPal (`/api/paypal/`)

#### POST `/api/paypal/create-payment.php`
Créer un paiement PayPal
```json
{
  "plan_id": 1,
  "billing_cycle": "monthly",
  "coupon_code": "PROMO20",
  "return_url": "https://site.com/success",
  "cancel_url": "https://site.com/cancel"
}
```

Response:
```json
{
  "success": true,
  "data": {
    "payment_id": "PAY-123456789",
    "approval_url": "https://paypal.com/approve/...",
    "amount": 29.99,
    "currency": "EUR"
  }
}
```

#### POST `/api/paypal/capture-payment.php`
Capturer un paiement
```json
{
  "payment_id": "PAY-123456789",
  "payer_id": "PAYER123"
}
```

#### POST `/api/paypal-webhook.php`
Webhook PayPal (appelé automatiquement)
```json
{
  "event_type": "PAYMENT.CAPTURE.COMPLETED",
  "resource": {...}
}
```

### Tests (`/api/tests/`)

#### POST `/api/tests/create-run.php`
Créer une exécution de test
```json
{
  "suite_name": "Authentication Tests",
  "environment": "production"
}
```

#### POST `/api/tests/save-result.php`
Sauvegarder un résultat de test
```json
{
  "run_id": 123,
  "test_name": "Login with valid credentials",
  "status": "passed",
  "duration": 1.25,
  "error_message": null,
  "metadata": {"browser": "Chrome"}
}
```

#### GET `/api/tests/statistics.php`
Statistiques des tests
```json
{
  "success": true,
  "data": {
    "total_runs": 150,
    "success_rate": 94.5,
    "avg_duration": 45.2,
    "suite_stats": [...]
  }
}
```

## Validation et Sécurité

### Validation des Entrées
```php
// Exemple de validation
function validateInput($data, $rules) {
    $errors = [];
    
    foreach ($rules as $field => $rule) {
        if ($rule['required'] && empty($data[$field])) {
            $errors[] = "Le champ $field est requis";
        }
        
        if (isset($rule['type']) && !validateType($data[$field], $rule['type'])) {
            $errors[] = "Le champ $field doit être de type {$rule['type']}";
        }
    }
    
    return $errors;
}
```

### Protection CSRF
```php
// Vérification token CSRF
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token CSRF invalide']);
    exit();
}
```

### Sanitisation
```php
// Sanitisation des données
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
```

## Gestion des Erreurs

### Logging des Erreurs
```php
function logApiError($error, $context = []) {
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'error' => $error,
        'context' => $context,
        'user_id' => $_SESSION['user_id'] ?? null,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? null
    ];
    
    error_log(json_encode($logEntry), 3, '../logs/api_errors.log');
}
```

### Réponses d'Erreur Standardisées
```php
function sendErrorResponse($message, $code = 400, $errors = []) {
    http_response_code($code);
    echo json_encode([
        'success' => false,
        'message' => $message,
        'errors' => $errors,
        'timestamp' => date('c')
    ]);
    exit();
}
```

## Rate Limiting

### Limitation par IP
```php
function checkRateLimit($ip, $endpoint, $limit = 100, $window = 3600) {
    $key = "rate_limit:{$ip}:{$endpoint}";
    $current = apcu_fetch($key) ?: 0;
    
    if ($current >= $limit) {
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'Limite de requêtes dépassée',
            'retry_after' => $window
        ]);
        exit();
    }
    
    apcu_store($key, $current + 1, $window);
}
```

## Exemples d'Utilisation

### JavaScript (Frontend)
```javascript
// Appel API avec gestion d'erreur
async function callAPI(endpoint, data = null, method = 'GET') {
    try {
        const options = {
            method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': getCsrfToken()
            }
        };
        
        if (data && method !== 'GET') {
            options.body = JSON.stringify(data);
        }
        
        const response = await fetch(`/api/${endpoint}`, options);
        const result = await response.json();
        
        if (!result.success) {
            throw new Error(result.message);
        }
        
        return result.data;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

// Exemple d'utilisation
callAPI('badges/user.php?user_id=123')
    .then(badges => console.log(badges))
    .catch(error => alert('Erreur: ' + error.message));
```

### cURL (Ligne de commande)
```bash
# GET request
curl -X GET "http://localhost/I-Tatitra/api/badges/list.php" \
     -H "Cookie: PHPSESSID=your_session_id"

# POST request
curl -X POST "http://localhost/I-Tatitra/api/assignments/create-assignment.php" \
     -H "Content-Type: application/json" \
     -H "Cookie: PHPSESSID=your_session_id" \
     -d '{"title":"Test Assignment","course_id":1}'
```

## Monitoring des APIs

### Métriques Collectées
- Temps de réponse par endpoint
- Nombre de requêtes par minute
- Taux d'erreur par API
- Utilisation mémoire
- Requêtes les plus lentes

### Alertes Automatiques
- Temps de réponse > 5 secondes
- Taux d'erreur > 5%
- Plus de 1000 requêtes/minute
- Erreurs 500 répétées

---

*Documentation API générée le 11 septembre 2025 - Version 1.0*
