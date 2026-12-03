(() => {
    const slides = Array.from(document.querySelectorAll('[data-home-slide]'));
    const dots = Array.from(document.querySelectorAll('[data-home-dot]'));
    const controls = document.querySelector('[data-home-slider-controls]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (slides.length > 1 && controls) {
        let currentSlide = 0;
        let timer;
        const showSlide = (index) => {
            currentSlide = (index + slides.length) % slides.length;
            slides.forEach((slide, slideIndex) => {
                slide.classList.toggle('is-active', slideIndex === currentSlide);
            });
            dots.forEach((dot, dotIndex) => {
                dot.setAttribute('aria-pressed', String(dotIndex === currentSlide));
            });
        };
        const startTimer = () => {
            window.clearInterval(timer);
            if (!reducedMotion) {
                timer = window.setInterval(() => showSlide(currentSlide + 1), 5000);
            }
        };

        controls.hidden = false;
        controls.querySelector('[data-home-prev]')?.addEventListener('click', () => {
            showSlide(currentSlide - 1);
            startTimer();
        });
        controls.querySelector('[data-home-next]')?.addEventListener('click', () => {
            showSlide(currentSlide + 1);
            startTimer();
        });
        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                showSlide(Number(dot.dataset.homeDot));
                startTimer();
            });
        });
        startTimer();
    }

    const revealItems = document.querySelectorAll('.home-reveal');
    if (revealItems.length && !reducedMotion && 'IntersectionObserver' in window) {
        document.documentElement.classList.add('home-reveal-enabled');
        const observer = new IntersectionObserver((entries, currentObserver) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    currentObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });

        revealItems.forEach((item) => observer.observe(item));
    }
})();
