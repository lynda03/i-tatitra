// Charger les catégories
async function loadCategories() {
    try {
        const response = await fetch('/api/quiz/categories.php');
        const data = await response.json();
        
        if (data.success) {
            const selects = ['questionCategory', 'randomCategory'];
            
            selects.forEach(selectId => {
                const select = document.getElementById(selectId);
                if (select) {
                    const currentValue = select.value;
                    select.innerHTML = '<option value="">Toutes les catégories</option>';
                    
                    data.categories.forEach(category => {
                        select.innerHTML += `<option value="${category}">${escapeHtml(category)}</option>`;
                    });
                    
                    select.value = currentValue;
                }
            });
        }
    } catch (error) {
        console.error('Erreur lors du chargement des catégories:', error);
    }
}

// Voir un examen
function viewExam(examId) {
    window.location.href = `/instructor/exam-preview.php?id=${examId}`;
}

// Modifier un examen
function editExam(examId) {
    openExamModal(examId);
}

// Dupliquer un examen
async function duplicateExam(examId) {
    if (!confirm('Voulez-vous dupliquer cet examen ?')) {
        return;
    }
    
    try {
        const response = await fetch('/api/quiz/duplicate-exam.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ exam_id: examId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Examen dupliqué avec succès', 'success');
            loadExams();
        } else {
            showToast(data.message || 'Erreur lors de la duplication', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de la duplication', 'error');
    }
}

// Supprimer un examen
async function deleteExam(examId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cet examen ?')) {
        return;
    }
    
    try {
        const response = await fetch('/api/quiz/delete-exam.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ exam_id: examId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Examen supprimé', 'success');
            loadExams();
        } else {
            showToast(data.message || 'Erreur lors de la suppression', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de la suppression', 'error');
    }
}

// Actions groupées
async function bulkAction(action) {
    const selectedIds = [];
    document.querySelectorAll('#examsList input[type="checkbox"]:checked').forEach(cb => {
        selectedIds.push(cb.value);
    });
    
    if (selectedIds.length === 0) {
        showToast('Veuillez sélectionner au moins un examen', 'warning');
        return;
    }
    
    let confirmMessage = '';
    switch(action) {
        case 'delete':
            confirmMessage = `Voulez-vous supprimer ${selectedIds.length} examen(s) ?`;
            break;
        case 'activate':
            confirmMessage = `Voulez-vous activer ${selectedIds.length} examen(s) ?`;
            break;
        case 'deactivate':
            confirmMessage = `Voulez-vous désactiver ${selectedIds.length} examen(s) ?`;
            break;
        case 'export':
            exportExams(selectedIds);
            return;
    }
    
    if (!confirm(confirmMessage)) {
        return;
    }
    
    try {
        const response = await fetch('/api/quiz/bulk-exam-action.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                action: action,
                exam_ids: selectedIds
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message || 'Action effectuée', 'success');
            loadExams();
            document.getElementById('selectAll').checked = false;
        } else {
            showToast(data.message || 'Erreur lors de l\'action', 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de l\'action', 'error');
    }
}

// Exporter les examens
async function exportExams(examIds) {
    try {
        const params = new URLSearchParams({
            exam_ids: examIds.join(','),
            format: 'json'
        });
        
        window.location.href = `/api/quiz/export-exams.php?${params}`;
        showToast('Export en cours...', 'info');
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de l\'export', 'error');
    }
}

// Event listeners pour les filtres de la banque de questions
document.getElementById('questionSearch')?.addEventListener('input', debounce(loadQuestionBank, 500));
document.getElementById('questionCategory')?.addEventListener('change', loadQuestionBank);
document.getElementById('questionType')?.addEventListener('change', loadQuestionBank);
document.getElementById('questionDifficulty')?.addEventListener('change', loadQuestionBank);

// Fonction toast pour les notifications
function showToast(message, type = 'info') {
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        warning: 'bg-yellow-500',
        info: 'bg-blue-500'
    };
    
    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 px-6 py-3 text-white rounded-lg shadow-lg ${colors[type]} z-50 animate-slideIn`;
    toast.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'} mr-2"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('animate-slideOut');
        setTimeout(() => {
            document.body.removeChild(toast);
        }, 300);
    }, 3000);
}

// Animation CSS pour les toasts
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .animate-slideIn {
        animation: slideIn 0.3s ease-out;
    }
    
    .animate-slideOut {
        animation: slideOut 0.3s ease-in;
    }
`;
document.head.appendChild(style);
</script>

</body>
</html>
