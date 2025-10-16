/**
 * Instructor Dashboard 3D Animations
 * Modern 3D card effects and interactive animations for instructor interface
 */

class InstructorAnimations {
    constructor() {
        this.cards = [];
        this.isReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.init();
    }

    init() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setup());
        } else {
            this.setup();
        }
    }

    setup() {
        this.setupCards3D();
        this.setupParallaxHero();
        this.setupFloatingElements();
        this.setupScrollAnimations();
        this.setupStatsCounter();
    }

    /**
     * 3D Card Tilt Effect with Mouse Tracking
     */
    setupCards3D() {
        const cards = document.querySelectorAll('.card-3d');

        cards.forEach(card => {
            // Skip animations if user prefers reduced motion
            if (this.isReducedMotion) {
                card.style.transform = 'none';
                return;
            }

            // Add perspective container if not exists
            if (!card.parentElement.classList.contains('perspective-container')) {
                const wrapper = document.createElement('div');
                wrapper.className = 'perspective-container';
                card.parentNode.insertBefore(wrapper, card);
                wrapper.appendChild(card);
            }

            card.addEventListener('mouseenter', (e) => {
                card.style.transition = 'transform 0.1s ease-out';
            });

            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const cardCenterX = rect.left + rect.width / 2;
                const cardCenterY = rect.top + rect.height / 2;

                const mouseX = e.clientX - cardCenterX;
                const mouseY = e.clientY - cardCenterY;

                const rotateX = -(mouseY / rect.height) * 15; // Max 15deg rotation
                const rotateY = (mouseX / rect.width) * 15;

                // Apply 3D transform
                card.style.transform = `
                    perspective(1000px)
                    rotateX(${rotateX}deg)
                    rotateY(${rotateY}deg)
                    scale3d(1.02, 1.02, 1.02)
                    translateZ(10px)
                `;

                // Update glow effect position
                const glowX = ((mouseX / rect.width) + 0.5) * 100;
                const glowY = ((mouseY / rect.height) + 0.5) * 100;
                card.style.setProperty('--glow-x', `${glowX}%`);
                card.style.setProperty('--glow-y', `${glowY}%`);
            });

            card.addEventListener('mouseleave', () => {
                card.style.transition = 'transform 0.5s cubic-bezier(0.23, 1, 0.32, 1)';
                card.style.transform = `
                    perspective(1000px)
                    rotateX(0deg)
                    rotateY(0deg)
                    scale3d(1, 1, 1)
                    translateZ(0px)
                `;
            });

            this.cards.push(card);
        });
    }

    /**
     * Parallax Effect for Hero Section
     */
    setupParallaxHero() {
        const hero = document.querySelector('.hero-parallax');
        if (!hero || this.isReducedMotion) return;

        let ticking = false;

        window.addEventListener('scroll', () => {
            if (!ticking) {
                window.requestAnimationFrame(() => {
                    const scrolled = window.pageYOffset;
                    const parallaxElements = hero.querySelectorAll('[data-parallax-speed]');

                    parallaxElements.forEach(el => {
                        const speed = parseFloat(el.dataset.parallaxSpeed) || 0.5;
                        const yPos = -(scrolled * speed);
                        el.style.transform = `translate3d(0, ${yPos}px, 0)`;
                    });

                    ticking = false;
                });
                ticking = true;
            }
        });
    }

    /**
     * Floating Animation for Background Elements
     */
    setupFloatingElements() {
        if (this.isReducedMotion) return;

        const floatingElements = document.querySelectorAll('.floating-element');

        floatingElements.forEach((element, index) => {
            // Randomize animation timing
            const delay = Math.random() * 2;
            const duration = 3 + Math.random() * 2;

            element.style.animation = `float ${duration}s ease-in-out ${delay}s infinite`;
            element.style.animationDelay = `${delay}s`;
        });
    }

    /**
     * Scroll-triggered Animations with Intersection Observer
     */
    setupScrollAnimations() {
        if (this.isReducedMotion) return;

        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -100px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-in');

                    // Add stagger effect for children
                    const children = entry.target.querySelectorAll('.stagger-item');
                    children.forEach((child, index) => {
                        setTimeout(() => {
                            child.classList.add('animate-in');
                        }, index * 100);
                    });
                }
            });
        }, observerOptions);

        document.querySelectorAll('.scroll-animate').forEach(el => {
            observer.observe(el);
        });
    }

    /**
     * Animated Counter for Statistics
     */
    setupStatsCounter() {
        const counters = document.querySelectorAll('.stat-counter');

        const animateCounter = (counter) => {
            const target = parseInt(counter.dataset.target);
            const duration = 2000; // 2 seconds
            const start = 0;
            const increment = target / (duration / 16); // 60fps
            let current = start;

            const updateCounter = () => {
                current += increment;
                if (current < target) {
                    counter.textContent = Math.floor(current);
                    requestAnimationFrame(updateCounter);
                } else {
                    counter.textContent = target;
                }
            };

            updateCounter();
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
     * Morphing Background Gradient Animation
     */
    static createMorphingGradient(element) {
        if (!element) return;

        const colors = [
            ['#667eea', '#764ba2', '#f093fb'],
            ['#4facfe', '#00f2fe', '#43e97b'],
            ['#fa709a', '#fee140', '#30cfd0'],
            ['#a8edea', '#fed6e3', '#fbc2eb']
        ];

        let colorIndex = 0;
        let gradientStep = 0;

        const animateGradient = () => {
            gradientStep += 0.005;

            if (gradientStep >= 1) {
                gradientStep = 0;
                colorIndex = (colorIndex + 1) % colors.length;
            }

            const currentColors = colors[colorIndex];
            const nextColors = colors[(colorIndex + 1) % colors.length];

            const interpolatedColors = currentColors.map((color, i) => {
                return InstructorAnimations.interpolateColor(color, nextColors[i], gradientStep);
            });

            element.style.background = `
                linear-gradient(135deg,
                    ${interpolatedColors[0]} 0%,
                    ${interpolatedColors[1]} 50%,
                    ${interpolatedColors[2]} 100%)
            `;

            requestAnimationFrame(animateGradient);
        };

        animateGradient();
    }

    /**
     * Color Interpolation Helper
     */
    static interpolateColor(color1, color2, factor) {
        const c1 = InstructorAnimations.hexToRgb(color1);
        const c2 = InstructorAnimations.hexToRgb(color2);

        const r = Math.round(c1.r + factor * (c2.r - c1.r));
        const g = Math.round(c1.g + factor * (c2.g - c1.g));
        const b = Math.round(c1.b + factor * (c2.b - c1.b));

        return `rgb(${r}, ${g}, ${b})`;
    }

    static hexToRgb(hex) {
        const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
        return result ? {
            r: parseInt(result[1], 16),
            g: parseInt(result[2], 16),
            b: parseInt(result[3], 16)
        } : null;
    }

    /**
     * Particle System for Background
     */
    static createParticleSystem(container) {
        if (!container) return;

        const particleCount = 50;
        const particles = [];

        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            particle.style.cssText = `
                position: absolute;
                width: ${Math.random() * 4 + 2}px;
                height: ${Math.random() * 4 + 2}px;
                background: rgba(99, 102, 241, ${Math.random() * 0.5 + 0.1});
                border-radius: 50%;
                left: ${Math.random() * 100}%;
                top: ${Math.random() * 100}%;
                animation: particleFloat ${Math.random() * 10 + 10}s linear infinite;
                animation-delay: ${Math.random() * 5}s;
            `;

            container.appendChild(particle);
            particles.push(particle);
        }

        return particles;
    }
}

// Initialize animations when DOM is ready
const instructorAnimations = new InstructorAnimations();

// Export for potential external usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = InstructorAnimations;
}
