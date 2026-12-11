import './bootstrap';
import gsap from 'gsap';
import feather from 'feather-icons';

// Initialize animations when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    feather.replace();
    // Hero Animation
    const heroTitle = document.querySelector('.hero-title');
    const heroSubtitle = document.querySelector('.hero-subtitle');

    // Initial Text Animation
    const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });

    if (heroTitle) {
        tl.from(heroTitle, {
            duration: 1,
            y: 50,
            opacity: 0,
            stagger: 0.2
        });
    }

    if (heroSubtitle) {
        tl.from(heroSubtitle, {
            duration: 1,
            y: 30,
            opacity: 0
        }, "-=0.8");
    }

    // Hero Carousel Animation & Controls
    const heroCarousel = document.querySelector('[data-hero-carousel]');
    if (heroCarousel) {
        const desktopSlides = Array.from(heroCarousel.querySelectorAll('.hero-slide-desktop'));
        const mobileSlides = Array.from(heroCarousel.querySelectorAll('.hero-slide-mobile'));
        const captions = Array.from(heroCarousel.querySelectorAll('[data-hero-caption]'));
        const dots = Array.from(heroCarousel.querySelectorAll('[data-hero-dot]'));
        const prevBtn = heroCarousel.querySelector('[data-hero-prev]');
        const nextBtn = heroCarousel.querySelector('[data-hero-next]');
        const totalSlides = Math.max(desktopSlides.length, mobileSlides.length);

        if (totalSlides > 0) {
            let currentSlide = 0;
            let autoTimer = null;
            const slideDurationMs = 5000;

            // Subtle continuous zoom for the first slides
            [desktopSlides[0], mobileSlides[0]].filter(Boolean).forEach((slide) => {
                gsap.fromTo(slide,
                    { scale: 1.08 },
                    { scale: 1, duration: 10, ease: 'none', repeat: -1, yoyo: true }
                );
            });

            const syncCaptionsAndDots = (targetIndex) => {
                captions.forEach((caption, idx) => {
                    const isActive = idx === targetIndex;
                    caption.classList.toggle('opacity-100', isActive);
                    caption.classList.toggle('pointer-events-auto', isActive);
                    caption.classList.toggle('opacity-0', !isActive);
                    caption.classList.toggle('pointer-events-none', !isActive);
                });

                dots.forEach((dot, idx) => {
                    const isActive = idx === targetIndex;
                    dot.classList.toggle('w-7', isActive);
                    dot.classList.toggle('bg-white', isActive);
                    dot.classList.toggle('w-2', !isActive);
                    dot.classList.toggle('bg-white/50', !isActive);
                });
            };

            const goToSlide = (targetIndex) => {
                const next = ((targetIndex % totalSlides) + totalSlides) % totalSlides;
                if (next === currentSlide) return;

                const transitionPair = (slides) => {
                    if (!slides[currentSlide] || !slides[next]) return;
                    gsap.to(slides[currentSlide], {
                        duration: 1.2,
                        opacity: 0,
                        ease: 'power2.inOut'
                    });
                    gsap.to(slides[next], {
                        duration: 1.2,
                        opacity: 1,
                        ease: 'power2.inOut'
                    });
                };

                transitionPair(desktopSlides);
                transitionPair(mobileSlides);
                syncCaptionsAndDots(next);
                currentSlide = next;
            };

            if (totalSlides > 1) {
                const startAutoRotate = () => {
                    if (autoTimer) clearInterval(autoTimer);
                    autoTimer = setInterval(() => goToSlide(currentSlide + 1), slideDurationMs);
                };

                const stopAutoRotate = () => {
                    if (autoTimer) {
                        clearInterval(autoTimer);
                        autoTimer = null;
                    }
                };

                startAutoRotate();

                heroCarousel.addEventListener('mouseenter', stopAutoRotate);
                heroCarousel.addEventListener('mouseleave', startAutoRotate);

                if (prevBtn) {
                    prevBtn.addEventListener('click', () => {
                        goToSlide(currentSlide - 1);
                        startAutoRotate();
                    });
                }

                if (nextBtn) {
                    nextBtn.addEventListener('click', () => {
                        goToSlide(currentSlide + 1);
                        startAutoRotate();
                    });
                }

                dots.forEach((dot) => {
                    dot.addEventListener('click', () => {
                        const idx = parseInt(dot.getAttribute('data-hero-dot') || '0', 10);
                        goToSlide(idx);
                        startAutoRotate();
                    });
                });
            }
        }
    }

    // Prevent ghost dragging on catalog slider images
    document.querySelectorAll('.slider-scroll img').forEach((img) => {
        img.addEventListener('dragstart', (e) => e.preventDefault());
    });

    // Navbar - Already has solid background, no scroll effects needed
    // This ensures navbar is always visible and not transparent

    // Slider Logic
    const sliders = document.querySelectorAll('.slider-container');
    sliders.forEach(slider => {
        const container = slider.querySelector('.slider-scroll');
        const prevBtn = slider.querySelector('.prev-btn');
        const nextBtn = slider.querySelector('.next-btn');
        // Optional: Pagination dots if we want to implement them dynamically
        // const dotsContainer = slider.querySelector('.pagination-dots'); 

        if (container && prevBtn && nextBtn) {

            // Scroll Amount (width of one item approx + gap)
            // We can calculate this dynamically or just scroll by container width / 2
            const scrollAmount = 300;

            prevBtn.addEventListener('click', () => {
                container.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
            });

            nextBtn.addEventListener('click', () => {
                container.scrollBy({ left: scrollAmount, behavior: 'smooth' });
            });

            // Update button states (opacity) based on scroll position
            const updateButtons = () => {
                prevBtn.style.opacity = container.scrollLeft <= 0 ? '0.5' : '1';
                prevBtn.style.pointerEvents = container.scrollLeft <= 0 ? 'none' : 'auto';

                const maxScroll = container.scrollWidth - container.clientWidth;
                nextBtn.style.opacity = container.scrollLeft >= maxScroll - 10 ? '0.5' : '1';
                nextBtn.style.pointerEvents = container.scrollLeft >= maxScroll - 10 ? 'none' : 'auto';
            };

            container.addEventListener('scroll', updateButtons);
            // Initial check
            updateButtons();
        }
    });
});
