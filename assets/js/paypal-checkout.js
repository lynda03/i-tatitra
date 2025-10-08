/**
 * PayPal Checkout Integration pour I-Tatitra
 * Gestion complète des paiements PayPal
 */
class PayPalCheckout {
    constructor(options = {}) {
        this.planId = options.planId;
        this.billingType = options.billingType || 'monthly';
        this.finalPrice = options.finalPrice || 0;
        this.couponCode = options.couponCode || '';
        this.onSuccess = options.onSuccess || this.defaultSuccessHandler;
        this.onError = options.onError || this.defaultErrorHandler;
        this.onCancel = options.onCancel || this.defaultCancelHandler;
        
        this.isProcessing = false;
        this.paymentButton = null;
        
        this.init();
    }
    
    /**
     * Initialiser PayPal
     */
    init() {
        if (typeof paypal === 'undefined') {
            console.error('PayPal SDK non chargé');
            return;
        }
        
        this.renderPayPalButton();
    }
    
    /**
     * Rendre le bouton PayPal
     */
    renderPayPalButton() {
        const container = document.getElementById('paypal-button-container');
        if (!container) {
            console.error('Container PayPal non trouvé');
            return;
        }
        
        // Vider le container
        container.innerHTML = '';
        
        paypal.Buttons({
            style: {
                layout: 'vertical',
                color: 'blue',
                shape: 'rect',
                label: 'paypal',
                height: 45
            },
            
            createOrder: (data, actions) => {
                return this.createPayPalOrder();
            },
            
            onApprove: (data, actions) => {
                return this.capturePayPalOrder(data.orderID);
            },
            
            onCancel: (data) => {
                this.onCancel(data);
            },
            
            onError: (err) => {
                this.onError(err);
            }
        }).render('#paypal-button-container');
    }
    
    /**
     * Créer une commande PayPal
     */
    async createPayPalOrder() {
        if (this.isProcessing) {
            throw new Error('Paiement en cours de traitement');
        }
        
        this.isProcessing = true;
        this.showProcessing(true);
        
        try {
            const response = await fetch('/api/paypal/create-payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    plan_id: this.planId,
                    billing_type: this.billingType,
                    coupon_code: this.couponCode
                })
            });
            
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Erreur lors de la création du paiement');
            }
            
            return data.paypal_order_id;
            
        } catch (error) {
            this.isProcessing = false;
            this.showProcessing(false);
            throw error;
        }
    }
    
    /**
     * Capturer le paiement PayPal
     */
    async capturePayPalOrder(orderID) {
        try {
            const response = await fetch('/api/paypal/capture-payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_id: orderID
                })
            });
            
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Erreur lors de la finalisation du paiement');
            }
            
            this.onSuccess(data);
            
        } catch (error) {
            this.onError(error);
        } finally {
            this.isProcessing = false;
            this.showProcessing(false);
        }
    }
    
    /**
     * Afficher l'état de traitement
     */
    showProcessing(show) {
        const container = document.getElementById('paypal-button-container');
        const submitButton = document.getElementById('submit-payment');
        
        if (show) {
            if (container) {
                container.style.opacity = '0.5';
                container.style.pointerEvents = 'none';
            }
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Traitement PayPal en cours...';
            }
        } else {
            if (container) {
                container.style.opacity = '1';
                container.style.pointerEvents = 'auto';
            }
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.innerHTML = '<i class="fas fa-lock mr-2"></i>Payer ' + this.formatPrice(this.finalPrice) + '€';
            }
        }
    }
    
    /**
     * Gestionnaire de succès par défaut
     */
    defaultSuccessHandler(data) {
        // Afficher un message de succès
        this.showNotification('Paiement confirmé avec succès!', 'success');
        
        // Rediriger vers la page de succès
        setTimeout(() => {
            window.location.href = '/payment-success.php?payment_id=' + data.payment_id;
        }, 2000);
    }
    
    /**
     * Gestionnaire d'erreur par défaut
     */
    defaultErrorHandler(error) {
        console.error('Erreur PayPal:', error);
        
        let message = 'Une erreur est survenue lors du paiement';
        if (error.message) {
            message = error.message;
        }
        
        this.showNotification(message, 'error');
    }
    
    /**
     * Gestionnaire d'annulation par défaut
     */
    defaultCancelHandler(data) {
        this.showNotification('Paiement annulé', 'info');
    }
    
    /**
     * Afficher une notification
     */
    showNotification(message, type = 'info') {
        // Créer l'élément de notification
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg max-w-sm transform transition-all duration-300 translate-x-full`;
        
        // Styles selon le type
        const styles = {
            success: 'bg-green-500 text-white',
            error: 'bg-red-500 text-white',
            info: 'bg-blue-500 text-white',
            warning: 'bg-yellow-500 text-black'
        };
        
        notification.className += ' ' + (styles[type] || styles.info);
        
        // Icônes selon le type
        const icons = {
            success: 'fa-check-circle',
            error: 'fa-exclamation-circle',
            info: 'fa-info-circle',
            warning: 'fa-exclamation-triangle'
        };
        
        const icon = icons[type] || icons.info;
        
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas ${icon} mr-3"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-white hover:text-gray-200">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        // Ajouter au DOM
        document.body.appendChild(notification);
        
        // Animation d'entrée
        setTimeout(() => {
            notification.classList.remove('translate-x-full');
        }, 100);
        
        // Auto-suppression
        setTimeout(() => {
            notification.classList.add('translate-x-full');
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 300);
        }, 5000);
    }
    
    /**
     * Formater le prix
     */
    formatPrice(price) {
        return parseFloat(price).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    
    /**
     * Mettre à jour les options
     */
    updateOptions(options) {
        Object.assign(this, options);
        this.renderPayPalButton();
    }
    
    /**
     * Détruire l'instance
     */
    destroy() {
        const container = document.getElementById('paypal-button-container');
        if (container) {
            container.innerHTML = '';
        }
    }
}

/**
 * Gestionnaire global pour l'intégration checkout
 */
class CheckoutManager {
    constructor() {
        this.paypalCheckout = null;
        this.selectedPaymentMethod = 'card';
        this.planData = null;
        this.couponCode = '';
        
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.loadPlanData();
    }
    
    /**
     * Lier les événements
     */
    bindEvents() {
        // Changement de méthode de paiement
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-payment-method]')) {
                this.selectPaymentMethod(e.target.dataset.paymentMethod);
            }
        });
        
        // Application de coupon
        const applyCouponBtn = document.getElementById('apply-coupon-btn');
        if (applyCouponBtn) {
            applyCouponBtn.addEventListener('click', () => this.applyCoupon());
        }
        
        // Validation du formulaire
        const checkoutForm = document.getElementById('checkout-form');
        if (checkoutForm) {
            checkoutForm.addEventListener('submit', (e) => this.handleFormSubmit(e));
        }
    }
    
    /**
     * Charger les données du plan
     */
    loadPlanData() {
        // Récupérer depuis les éléments de la page ou variables globales
        const planIdElement = document.querySelector('[data-plan-id]');
        const billingTypeElement = document.querySelector('[data-billing-type]');
        const finalPriceElement = document.querySelector('[data-final-price]');
        
        if (planIdElement) {
            this.planData = {
                planId: planIdElement.dataset.planId,
                billingType: billingTypeElement?.dataset.billingType || 'monthly',
                finalPrice: parseFloat(finalPriceElement?.dataset.finalPrice || 0)
            };
        }
    }
    
    /**
     * Sélectionner une méthode de paiement
     */
    selectPaymentMethod(method) {
        this.selectedPaymentMethod = method;
        
        // Mettre à jour l'interface
        document.querySelectorAll('[data-payment-method]').forEach(btn => {
            btn.classList.remove('bg-indigo-600', 'text-white');
            btn.classList.add('bg-gray-200', 'text-gray-700');
        });
        
        const activeBtn = document.querySelector(`[data-payment-method="${method}"]`);
        if (activeBtn) {
            activeBtn.classList.remove('bg-gray-200', 'text-gray-700');
            activeBtn.classList.add('bg-indigo-600', 'text-white');
        }
        
        // Afficher/cacher les formulaires
        document.querySelectorAll('.payment-form').forEach(form => {
            form.classList.add('hidden');
        });
        
        const activeForm = document.getElementById(`${method}-form`);
        if (activeForm) {
            activeForm.classList.remove('hidden');
        }
        
        // Initialiser PayPal si sélectionné
        if (method === 'paypal' && this.planData) {
            this.initPayPal();
        }
    }
    
    /**
     * Initialiser PayPal
     */
    initPayPal() {
        if (this.paypalCheckout) {
            this.paypalCheckout.destroy();
        }
        
        this.paypalCheckout = new PayPalCheckout({
            planId: this.planData.planId,
            billingType: this.planData.billingType,
            finalPrice: this.planData.finalPrice,
            couponCode: this.couponCode,
            onSuccess: (data) => {
                window.location.href = '/payment-success.php?payment_id=' + data.payment_id;
            }
        });
    }
    
    /**
     * Appliquer un coupon
     */
    async applyCoupon() {
        const couponInput = document.getElementById('coupon-input');
        const messageDiv = document.getElementById('coupon-message');
        
        if (!couponInput || !messageDiv) return;
        
        const couponCode = couponInput.value.trim();
        
        if (!couponCode) {
            messageDiv.innerHTML = '<span class="text-red-600">Veuillez entrer un code promo</span>';
            return;
        }
        
        messageDiv.innerHTML = '<span class="text-gray-600"><i class="fas fa-spinner fa-spin mr-2"></i>Vérification...</span>';
        
        try {
            const response = await fetch('/api/validate-coupon.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    coupon_code: couponCode,
                    plan_id: this.planData.planId,
                    billing_type: this.planData.billingType,
                    original_price: this.planData.finalPrice
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.couponCode = couponCode;
                this.planData.finalPrice = data.final_price;
                
                messageDiv.innerHTML = '<span class="text-green-600"><i class="fas fa-check mr-2"></i>' + data.message + '</span>';
                
                // Mettre à jour l'affichage des prix
                this.updatePriceDisplay(data);
                
                // Réinitialiser PayPal si actif
                if (this.selectedPaymentMethod === 'paypal') {
                    this.initPayPal();
                }
                
            } else {
                messageDiv.innerHTML = '<span class="text-red-600"><i class="fas fa-times mr-2"></i>' + data.message + '</span>';
            }
        } catch (error) {
            messageDiv.innerHTML = '<span class="text-red-600">Erreur lors de la vérification du code promo</span>';
        }
    }
    
    /**
     * Mettre à jour l'affichage des prix
     */
    updatePriceDisplay(data) {
        const totalPriceElement = document.getElementById('total-price');
        const paymentButtonText = document.getElementById('payment-button-text');
        
        if (totalPriceElement) {
            totalPriceElement.textContent = this.formatPrice(data.final_price) + '€';
        }
        
        if (paymentButtonText) {
            paymentButtonText.innerHTML = `<i class="fas fa-lock mr-2"></i>Payer ${this.formatPrice(data.final_price)}€`;
        }
        
        // Afficher la ligne de réduction
        const couponApplied = document.getElementById('coupon-applied');
        const couponDiscountAmount = document.getElementById('coupon-discount-amount');
        
        if (couponApplied && couponDiscountAmount) {
            couponApplied.classList.remove('hidden');
            couponDiscountAmount.textContent = '-' + this.formatPrice(data.discount) + '€';
        }
    }
    
    /**
     * Gérer la soumission du formulaire
     */
    handleFormSubmit(e) {
        e.preventDefault();
        
        // Vérifier les conditions
        const termsCheckbox = document.getElementById('terms-checkbox');
        if (termsCheckbox && !termsCheckbox.checked) {
            alert('Veuillez accepter les conditions générales de vente');
            return;
        }
        
        // Le traitement dépend de la méthode sélectionnée
        if (this.selectedPaymentMethod === 'paypal') {
            // PayPal gère son propre flux
            return;
        }
        
        // Autres méthodes de paiement (Stripe, etc.)
        // À implémenter selon les besoins
    }
    
    /**
     * Formater le prix
     */
    formatPrice(price) {
        return parseFloat(price).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
}

// Initialiser automatiquement si on est sur la page checkout
document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('paypal-button-container')) {
        window.checkoutManager = new CheckoutManager();
    }
});
