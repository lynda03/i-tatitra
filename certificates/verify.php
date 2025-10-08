<?php
// Page de vérification publique des certificats
// Accessible sans authentification
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérifier un Certificat - I-Tatitra</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .verification-animation {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                transform: scale(1);
                opacity: 1;
            }
            50% {
                transform: scale(1.05);
                opacity: 0.8;
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }
        
        .success-checkmark {
            animation: checkmark 0.5s ease-in-out;
        }
        
        @keyframes checkmark {
            0% {
                transform: scale(0);
            }
            50% {
                transform: scale(1.2);
            }
            100% {
                transform: scale(1);
            }
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .certificate-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Header -->
    <div class="gradient-bg text-white py-8">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold flex items-center">
                        <i class="fas fa-certificate mr-3"></i>
                        Vérification de Certificat
                    </h1>
                    <p class="mt-2 opacity-90">Vérifiez l'authenticité d'un certificat I-Tatitra</p>
                </div>
                <a href="/" class="bg-white bg-opacity-20 hover:bg-opacity-30 px-4 py-2 rounded-lg transition">
                    <i class="fas fa-home mr-2"></i>Accueil
                </a>
            </div>
        </div>
    </div>

    <div class="container mx-auto px-4 py-12">
        <!-- Formulaire de vérification -->
        <div class="max-w-2xl mx-auto mb-12">
            <div class="certificate-card p-8">
                <h2 class="text-2xl font-bold mb-6 text-center">
                    <i class="fas fa-search text-indigo-600 mr-3"></i>
                    Entrez le code de vérification
                </h2>
                
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Code de vérification
                        </label>
                        <div class="relative">
                            <input 
                                type="text" 
                                id="verificationCode" 
                                placeholder="Ex: ABC123DEF456"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent uppercase"
                                maxlength="20"
                            >
                            <div class="absolute right-3 top-3">
                                <i class="fas fa-qrcode text-gray-400 text-xl"></i>
                            </div>
                        </div>
                        <p class="mt-2 text-sm text-gray-500">
                            Le code se trouve sur le certificat ou peut être scanné via le QR code
                        </p>
                    </div>
                    
                    <button 
                        onclick="verifyCertificate()" 
                        class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 text-white py-3 rounded-lg font-semibold hover:from-indigo-700 hover:to-purple-700 transition verification-animation"
                    >
                        <i class="fas fa-check-circle mr-2"></i>
                        Vérifier le certificat
                    </button>
                </div>
            </div>
        </div>

        <!-- Zone de résultats -->
        <div id="verificationResult" class="hidden">
            <!-- Le contenu sera injecté ici -->
        </div>

        <!-- Instructions -->
        <div class="max-w-4xl mx-auto mt-12">
            <div class="grid md:grid-cols-3 gap-6">
                <div class="text-center">
                    <div class="bg-indigo-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-shield-alt text-indigo-600 text-2xl"></i>
                    </div>
                    <h3 class="font-semibold mb-2">Sécurisé</h3>
                    <p class="text-sm text-gray-600">
                        Vérification cryptographique garantissant l'authenticité
                    </p>
                </div>
                
                <div class="text-center">
                    <div class="bg-green-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-bolt text-green-600 text-2xl"></i>
                    </div>
                    <h3 class="font-semibold mb-2">Instantané</h3>
                    <p class="text-sm text-gray-600">
                        Résultats de vérification en temps réel
                    </p>
                </div>
                
                <div class="text-center">
                    <div class="bg-purple-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-globe text-purple-600 text-2xl"></i>
                    </div>
                    <h3 class="font-semibold mb-2">Public</h3>
                    <p class="text-sm text-gray-600">
                        Accessible à tous pour vérifier l'authenticité
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        async function verifyCertificate() {
            const code = document.getElementById('verificationCode').value.trim();
            const resultDiv = document.getElementById('verificationResult');
            
            if (!code) {
                showError('Veuillez entrer un code de vérification');
                return;
            }
            
            // Afficher un loader
            resultDiv.innerHTML = `
                <div class="max-w-2xl mx-auto">
                    <div class="certificate-card p-8 text-center">
                        <i class="fas fa-spinner fa-spin text-4xl text-indigo-600 mb-4"></i>
                        <p class="text-gray-600">Vérification en cours...</p>
                    </div>
                </div>
            `;
            resultDiv.classList.remove('hidden');
            
            try {
                const response = await fetch(`/api/certificates/verify.php?code=${encodeURIComponent(code)}`);
                const data = await response.json();
                
                if (data.success) {
                    displayCertificate(data.data);
                } else {
                    displayError(data.message || 'Certificat introuvable');
                }
            } catch (error) {
                console.error('Erreur:', error);
                displayError('Une erreur est survenue lors de la vérification');
            }
        }
        
        function displayCertificate(certificate) {
            const resultDiv = document.getElementById('verificationResult');
            
            // Déterminer le statut
            let statusBadge = '';
            let statusMessage = '';
            let statusColor = '';
            
            if (certificate.is_revoked) {
                statusBadge = '<span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-sm font-semibold">RÉVOQUÉ</span>';
                statusMessage = '<div class="bg-red-50 border border-red-200 p-4 rounded-lg mt-4"><i class="fas fa-exclamation-triangle text-red-600 mr-2"></i>Ce certificat a été révoqué et n\'est plus valide.</div>';
                statusColor = 'border-red-500';
            } else if (certificate.is_expired) {
                statusBadge = '<span class="bg-orange-100 text-orange-800 px-3 py-1 rounded-full text-sm font-semibold">EXPIRÉ</span>';
                statusMessage = '<div class="bg-orange-50 border border-orange-200 p-4 rounded-lg mt-4"><i class="fas fa-clock text-orange-600 mr-2"></i>Ce certificat a expiré le ' + formatDate(certificate.expiry_date) + '.</div>';
                statusColor = 'border-orange-500';
            } else {
                statusBadge = '<span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-semibold">VALIDE</span>';
                statusMessage = '<div class="bg-green-50 border border-green-200 p-4 rounded-lg mt-4"><i class="fas fa-check-circle text-green-600 mr-2"></i>Ce certificat est authentique et valide.</div>';
                statusColor = 'border-green-500';
            }
            
            // Formater les compétences
            let skillsHtml = '';
            if (certificate.skills && certificate.skills.length > 0) {
                skillsHtml = `
                    <div class="mt-6">
                        <h4 class="font-semibold text-gray-700 mb-2">Compétences validées:</h4>
                        <div class="flex flex-wrap gap-2">
                            ${certificate.skills.map(skill => 
                                `<span class="bg-indigo-100 text-indigo-700 px-3 py-1 rounded-full text-sm">${skill}</span>`
                            ).join('')}
                        </div>
                    </div>
                `;
            }
            
            resultDiv.innerHTML = `
                <div class="max-w-3xl mx-auto">
                    <div class="certificate-card border-t-4 ${statusColor} success-checkmark">
                        <div class="p-8">
                            <div class="flex justify-between items-start mb-6">
                                <h2 class="text-2xl font-bold text-gray-800">
                                    <i class="fas fa-certificate text-indigo-600 mr-3"></i>
                                    Résultat de la vérification
                                </h2>
                                ${statusBadge}
                            </div>
                            
                            ${statusMessage}
                            
                            <div class="grid md:grid-cols-2 gap-6 mt-6">
                                <div>
                                    <label class="text-sm text-gray-500">Titulaire</label>
                                    <p class="font-semibold text-lg">${certificate.recipient_name}</p>
                                </div>
                                
                                <div>
                                    <label class="text-sm text-gray-500">Formation</label>
                                    <p class="font-semibold">${certificate.course_title || certificate.title}</p>
                                </div>
                                
                                <div>
                                    <label class="text-sm text-gray-500">Date d'émission</label>
                                    <p class="font-semibold">${formatDate(certificate.issue_date)}</p>
                                </div>
                                
                                <div>
                                    <label class="text-sm text-gray-500">Numéro de certificat</label>
                                    <p class="font-mono text-sm">${certificate.certificate_number}</p>
                                </div>
                                
                                ${certificate.score ? `
                                <div>
                                    <label class="text-sm text-gray-500">Score obtenu</label>
                                    <p class="font-semibold">${Math.round(certificate.score)}%</p>
                                </div>
                                ` : ''}
                                
                                ${certificate.grade ? `
                                <div>
                                    <label class="text-sm text-gray-500">Grade</label>
                                    <p class="font-semibold">${certificate.grade}</p>
                                </div>
                                ` : ''}
                            </div>
                            
                            ${skillsHtml}
                            
                            <div class="mt-6 pt-6 border-t border-gray-200">
                                <div class="flex justify-between items-center">
                                    <p class="text-sm text-gray-500">
                                        <i class="fas fa-fingerprint mr-2"></i>
                                        Code de vérification: <span class="font-mono">${certificate.verification_code}</span>
                                    </p>
                                    <button 
                                        onclick="window.open('/certificates/view.php?id=${certificate.id}', '_blank')"
                                        class="text-indigo-600 hover:text-indigo-700 text-sm font-semibold"
                                    >
                                        <i class="fas fa-external-link-alt mr-1"></i>
                                        Voir le certificat complet
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }
        
        function displayError(message) {
            const resultDiv = document.getElementById('verificationResult');
            resultDiv.innerHTML = `
                <div class="max-w-2xl mx-auto">
                    <div class="certificate-card border-t-4 border-red-500 p-8">
                        <div class="text-center">
                            <i class="fas fa-times-circle text-red-500 text-5xl mb-4"></i>
                            <h3 class="text-xl font-semibold text-gray-800 mb-2">Certificat introuvable</h3>
                            <p class="text-gray-600">${message}</p>
                            <p class="text-sm text-gray-500 mt-4">
                                Vérifiez que le code est correct ou contactez le support si le problème persiste.
                            </p>
                        </div>
                    </div>
                </div>
            `;
        }
        
        function showError(message) {
            alert(message);
        }
        
        function formatDate(dateString) {
            const date = new Date(dateString);
            const options = { year: 'numeric', month: 'long', day: 'numeric' };
            return date.toLocaleDateString('fr-FR', options);
        }
        
        // Permettre la vérification avec Enter
        document.getElementById('verificationCode').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                verifyCertificate();
            }
        });
        
        // Vérifier si un code est passé dans l'URL
        const urlParams = new URLSearchParams(window.location.search);
        const codeFromUrl = urlParams.get('code');
        if (codeFromUrl) {
            document.getElementById('verificationCode').value = codeFromUrl;
            verifyCertificate();
        }
    </script>
</body>
</html>
