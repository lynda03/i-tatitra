/**
 * Universal Dashboard 3D Animations
 * Works for Admin, Student, and Instructor dashboards
 */

class DashboardAnimations {
    constructor() {
        this.cards = [];
        this.isReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.init();
    }

    init() {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setup());
        } else {
            this.setup();
        }
    }

    setup() {
        this.setupDashboardCards();
        this.setupStatCards();
        this.setupScrollReveal();
        this.setupHoverEffects();
        this.setupCounters();
        this.setupProgressBars();
    }

    /**
     * 3D Dashboard Cards with Tilt
     */
    setupDashboardCards() {
        const cards = document.querySelectorAll('.dashboard-card-3d');

        cards.forEach(card => {
            if (this.isReducedMotion) return;

            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;

                const centerX = rect.width / 2;
                const centerY = rect.height / 2;

                const rotateX = ((y - centerY) / centerY) * -10;
                const rotateY = ((x - centerX) / centerX) * 10;

                card.style.transform = `
                    perspective(1000px)
                    rotateX(${rotateX}deg)
                    rotateY(${rotateY}deg)
                    scale3d(1.02, 1.02, 1.02)
                `;
            });

            card.addEventListener('mouseleave', () => {
                card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
            });
        });
    }

    /**
     * Stat Cards with Count Animation
     */
    setupStatCards() {
        const statCards = document.querySelectorAll('.stat-card-3d');

        statCards.forEach((card, index) => {
            if (this.isReducedMotion) {
                card.style.opacity = '1';
                card.style.transform = 'none';
                return;
            }

            // Initial state
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = `all 0.6s cubic-bezier(0.23, 1, 0.32, 1) ${index * 0.1}s`;

            // Animate in
            setTimeout(() => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 100);

            // Hover effect
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-8px) scale(1.02)';
                card.style.boxShadow = '0 20px 40px -15px rgba(0, 0, 0, 0.2)';
            });

            card.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(0) scale(1)';
                card.style.boxShadow = '';
            });
        });
    }

    /**
     * Scroll Reveal Animations
     */
    setupScrollReveal() {
        if (this.isReducedMotion) return;

        const elements = document.querySelectorAll('.reveal-on-scroll');

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        elements.forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            observer.observe(el);
        });
    }

    /**
     * Hover Effects for Action Cards
     */
    setupHoverEffects() {
        const actionCards = document.querySelectorAll('.action-card-hover');

        actionCards.forEach(card => {
            if (this.isReducedMotion) return;

            card.addEventListener('mouseenter', (e) => {
                const icon = card.querySelector('.action-icon');
                if (icon) {
                    icon.style.transform = 'scale(1.2) rotate(5deg)';
                }
            });

            card.addEventListener('mouseleave', () => {
                const icon = card.querySelector('.action-icon');
                if (icon) {
                    icon.style.transform = 'scale(1) rotate(0deg)';
                }
            });
        });
    }

    /**
     * Animated Counters
     */
    setupCounters() {
        const counters = document.querySelectorAll('[data-counter]');

        const animateCounter = (element) => {
            const target = parseFloat(element.dataset.counter);
            const duration = 2000;
            const increment = target / (duration / 16);
            let current = 0;

            const formatNumber = (num) => {
                if (element.dataset.counterFormat === 'currency') {
                    return new Intl.NumberFormat('fr-FR', {
                        style: 'currency',
                        currency: 'EUR'
                    }).format(num);
                } else if (element.dataset.counterFormat === 'percent') {
                    return num.toFixed(1) + '%';
                } else {
                    return Math.floor(num).toLocaleString('fr-FR');
                }
            };

            const update = () => {
                current += increment;
                if (current < target) {
                    element.textContent = formatNumber(current);
                    requestAnimationFrame(update);
                } else {
                    element.textContent = formatNumber(target);
                }
            };

            update();
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting && !entry.target.classList.contains('counted')) {
                    animateCounter(entry.target);
                    entry.target.classList.add('counted');
                }
            });
        }, { threshold: 0.5 });

        counters.forEach(counter => observer.observe(counter));
    }

    /**
     * Progress Bar Animations
     */
    setupProgressBars() {
        const progressBars = document.querySelectorAll('.progress-bar-animated');

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const fill = entry.target.querySelector('.progress-fill');
                    if (fill && !fill.classList.contains('animated')) {
                        const targetWidth = fill.dataset.progress || fill.style.width;
                        fill.style.width = '0%';

                        setTimeout(() => {
                            fill.style.transition = 'width 1.5s cubic-bezier(0.23, 1, 0.32, 1)';
                            fill.style.width = targetWidth;
                            fill.classList.add('animated');
                        }, 100);
                    }
                }
            });
        }, { threshold: 0.5 });

        progressBars.forEach(bar => observer.observe(bar));
    }

    /**
     * Floating Background Particles
     */
    static createParticles(container, count = 30) {
        if (!container) return;

        for (let i = 0; i < count; i++) {
            const particle = document.createElement('div');
            particle.className = 'dashboard-particle';

            const size = Math.random() * 3 + 1;
            const duration = Math.random() * 20 + 15;
            const delay = Math.random() * 10;

            particle.style.cssText = `
                position: absolute;
                width: ${size}px;
                height: ${size}px;
                background: rgba(99, 102, 241, ${Math.random() * 0.3 + 0.1});
                border-radius: 50%;
                left: ${Math.random() * 100}%;
                top: ${Math.random() * 100}%;
                animation: particleFloat ${duration}s ease-in-out ${delay}s infinite;
                pointer-events: none;
            `;

            container.appendChild(particle);
        }
    }

    /**
     * Gradient Animation for Headers
     */
    static animateGradient(element) {
        if (!element) return;

        let hue = 0;
        const animate = () => {
            hue = (hue + 0.5) % 360;
            element.style.backgroundImage = `
                linear-gradient(135deg,
                    hsl(${hue}, 70%, 60%),
                    hsl(${(hue + 60) % 360}, 70%, 60%),
                    hsl(${(hue + 120) % 360}, 70%, 60%))
            `;
            requestAnimationFrame(animate);
        };

        animate();
    }
}

// CSS Animation Definitions
const style = document.createElement('style');
style.textContent = `
    @keyframes particleFloat {
        0% {
            transform: translateY(0) translateX(0);
            opacity: 0;
        }
        10% {
            opacity: 1;
        }
        90% {
            opacity: 1;
        }
        100% {
            transform: translateY(-100vh) translateX(50px);
            opacity: 0;
        }
    }

    .revealed {
        opacity: 1 !important;
        transform: translateY(0) !important;
        transition: all 0.8s cubic-bezier(0.23, 1, 0.32, 1);
    }

    .action-icon {
        transition: transform 0.3s cubic-bezier(0.23, 1, 0.32, 1);
    }

    .dashboard-card-3d {
        transition: transform 0.3s cubic-bezier(0.23, 1, 0.32, 1);
        will-change: transform;
    }

    @media (prefers-reduced-motion: reduce) {
        .dashboard-card-3d,
        .stat-card-3d,
        .reveal-on-scroll,
        .action-icon {
            transition: none !important;
            animation: none !important;
        }
    }
`;
document.head.appendChild(style);

// Initialize animations
const dashboardAnimations = new DashboardAnimations();

// Export for external use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = DashboardAnimations;
}
