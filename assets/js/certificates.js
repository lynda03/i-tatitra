/**
 * Gestionnaire de certificats pour I-Tatitra
 */

let currentFilter = 'all';
let currentPage = 1;
let currentCertificateId = null;

// Charger les certificats
async function loadCertificates(page = 1) {
    try {
        const response = await fetch(`/api/certificates/list.php?filter=${currentFilter}&page=${page}&limit=9`);
        const data = await response.json();
        
        if (data.success) {
            renderCertificates(data.certificates);
            renderPagination(data.pagination);
            updateSharesCount(data.certificates);
        } else {
            console.error('Erreur:', data.message);
            showNotification('Erreur lors du chargement des certificats', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur réseau', 'error');
    }
}

// Afficher les certificats
function renderCertificates(certificates) {
    const container = document.getElementById('certificates-container');
    
    if (certificates.length === 0) {
        container.innerHTML = `
            <div class="col-span-full bg-white rounded-lg shadow-md p-12 text-center">
                <i class="fas fa-certificate text-gray-300 text-6xl mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-700 mb-2">Aucun certificat trouvé</h3>
                <p class="text-gray-500">Complétez vos cours pour obtenir des certificats de réussite</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = certificates.map(cert => `
        <div class="certificate-card text-white rounded-lg shadow-lg p-6 relative">
            <div class="certificate-badge">
                <i class="fas fa-award text-yellow-700 text-3xl"></i>
            </div>
            
            <div class="relative z-10">
                <h3 class="text-xl font-bold mb-2">${cert.title || 'Certificat de Réussite'}</h3>
                <p class="text-sm opacity-90 mb-4">${cert.course_title || 'Formation complétée'}</p>
                
                <div class="space-y-2 mb-4">
                    <div class="flex justify-between text-sm">
                        <span>N° Certificat:</span>
                        <span class="font-mono">${cert.certificate_number}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span>Date d'émission:</span>
                        <span>${formatDate(cert.issue_date)}</span>
                    </div>
                    ${cert.score ? `
                    <div class="flex justify-between text-sm">
                        <span>Score:</span>
                        <span>${Math.round(cert.score)}%</span>
                    </div>
                    ` : ''}
                    ${cert.grade ? `
                    <div class="flex justify-between text-sm">
                        <span>Grade:</span>
                        <span>${cert.grade}</span>
                    </div>
                    ` : ''}
                </div>
                
                <div class="flex gap-2">
                    <button onclick="viewCertificate(${cert.id})" 
                            class="flex-1 bg-white bg-opacity-20 text-white py-2 rounded hover:bg-opacity-30 transition">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button onclick="downloadCertificate(${cert.id})" 
                            class="flex-1 bg-white bg-opacity-20 text-white py-2 rounded hover:bg-opacity-30 transition">
                        <i class="fas fa-download"></i>
                    </button>
                    <button onclick="openShareModal(${cert.id})" 
                            class="flex-1 bg-white bg-opacity-20 text-white py-2 rounded hover:bg-opacity-30 transition">
                        <i class="fas fa-share"></i>
                    </button>
                </div>
            </div>
        </div>
    `).join('');
}

// Filtrer les certificats
function filterCertificates(filter) {
    currentFilter = filter;
    currentPage = 1;
    
    // Mettre à jour les boutons de filtre
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('bg-indigo-600', 'text-white');
        btn.classList.add('bg-gray-200', 'text-gray-700');
    });
    
    event.target.classList.remove('bg-gray-200', 'text-gray-700');
    event.target.classList.add('bg-indigo-600', 'text-white');
    
    loadCertificates(1);
}

// Rechercher des certificats
document.getElementById('search-input')?.addEventListener('input', debounce(function(e) {
    const searchTerm = e.target.value;
    searchCertificates(searchTerm);
}, 300));

function searchCertificates(term) {
    const cards = document.querySelectorAll('.certificate-card');
    cards.forEach(card => {
        const text = card.textContent.toLowerCase();
        if (text.includes(term.toLowerCase())) {
            card.parentElement.style.display = 'block';
        } else {
            card.parentElement.style.display = 'none';
        }
    });
}

// Générer un certificat
async function generateCertificate(courseId) {
    if (!confirm('Voulez-vous générer votre certificat pour ce cours ?')) {
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('course_id', courseId);
        
        const response = await fetch('/api/certificates/generate.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Certificat généré avec succès !', 'success');
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showNotification(data.message || 'Erreur lors de la génération', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur de connexion', 'error');
    }
}

// Voir un certificat
function viewCertificate(certificateId) {
    window.open(`/certificates/view.php?id=${certificateId}`, '_blank');
}

// Télécharger un certificat
function downloadCertificate(certificateId) {
    window.location.href = `/api/certificates/download.php?id=${certificateId}`;
}

// Ouvrir le modal de partage
function openShareModal(certificateId) {
    currentCertificateId = certificateId;
    document.getElementById('share-modal').classList.remove('hidden');
}

// Fermer le modal de partage
function closeShareModal() {
    document.getElementById('share-modal').classList.add('hidden');
    currentCertificateId = null;
}

// Partager le certificat
function shareCertificate(platform) {
    if (!currentCertificateId) return;
    
    const shareUrl = `https://i-tatitra.mg/certificates/view.php?id=${currentCertificateId}`;
    const shareText = 'Je viens d\'obtenir mon certificat sur I-Tatitra !';
    
    let url = '';
    switch(platform) {
        case 'linkedin':
            url = `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(shareUrl)}`;
            break;
        case 'facebook':
            url = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl)}`;
            break;
        case 'twitter':
            url = `https://twitter.com/intent/tweet?url=${encodeURIComponent(shareUrl)}&text=${encodeURIComponent(shareText)}`;
            break;
    }
    
    if (url) {
        window.open(url, '_blank', 'width=600,height=400');
        
        // Enregistrer le partage
        fetch('/api/certificates/share.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                certificate_id: currentCertificateId,
                platform: platform
            })
        });
    }
}

// Copier le lien
function copyLink() {
    if (!currentCertificateId) return;
    
    const shareUrl = `https://i-tatitra.mg/certificates/view.php?id=${currentCertificateId}`;
    
    navigator.clipboard.writeText(shareUrl).then(() => {
        showNotification('Lien copié dans le presse-papier !', 'success');
    }).catch(() => {
        showNotification('Erreur lors de la copie', 'error');
    });
}

// Afficher la pagination
function renderPagination(pagination) {
    if (!pagination) return;
    
    const container = document.getElementById('pagination-container');
    let html = '';
    
    if (pagination.total_pages > 1) {
        html = '<div class="flex gap-2">';
        
        // Bouton précédent
        if (pagination.current_page > 1) {
            html += `<button onclick="loadCertificates(${pagination.current_page - 1})" 
                            class="px-4 py-2 bg-white rounded hover:bg-gray-100">
                        <i class="fas fa-chevron-left"></i>
                    </button>`;
        }
        
        // Pages
        for (let i = 1; i <= pagination.total_pages; i++) {
            if (i === pagination.current_page) {
                html += `<button class="px-4 py-2 bg-indigo-600 text-white rounded">${i}</button>`;
            } else {
                html += `<button onclick="loadCertificates(${i})" 
                                class="px-4 py-2 bg-white rounded hover:bg-gray-100">${i}</button>`;
            }
        }
        
        // Bouton suivant
        if (pagination.current_page < pagination.total_pages) {
            html += `<button onclick="loadCertificates(${pagination.current_page + 1})" 
                            class="px-4 py-2 bg-white rounded hover:bg-gray-100">
                        <i class="fas fa-chevron-right"></i>
                    </button>`;
        }
        
        html += '</div>';
    }
    
    container.innerHTML = html;
}

// Mettre à jour le compteur de partages
function updateSharesCount(certificates) {
    const totalShares = certificates.reduce((sum, cert) => sum + (cert.share_count || 0), 0);
    document.getElementById('total-shares').textContent = totalShares;
}

// Utilitaires
function formatDate(dateString) {
    const date = new Date(dateString);
    const options = { day: 'numeric', month: 'long', year: 'numeric' };
    return date.toLocaleDateString('fr-FR', options);
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function showNotification(message, type = 'info') {
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        warning: 'bg-yellow-500',
        info: 'bg-blue-500'
    };
    
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 ${colors[type]} text-white px-6 py-3 rounded-lg shadow-lg z-50`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}
