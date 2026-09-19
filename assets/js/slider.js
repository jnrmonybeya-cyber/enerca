/**
 * ENERCA — slider.js
 * Carrousel léger (galerie média, actualités à la une) sans dépendance
 * externe : boutons précédent/suivant + défilement au doigt (mobile).
 * Transition pilotée en JS avec courbe cubic-bezier "professionnelle"
 * (accélération franche, arrivée amortie) + verrou anti-rebond pour
 * éviter les glissements saccadés en cas de clics rapides.
 */
document.addEventListener('DOMContentLoaded', () => {
    const EASE = 'cubic-bezier(0.22, 1, 0.36, 1)'; // même signature que les boutons du site
    const DURATION = 550; // ms

    document.querySelectorAll('[data-slider]').forEach(slider => {
        const track = slider.querySelector('[data-slider-track]');
        const slides = Array.from(track.children);
        const prevBtn = slider.querySelector('[data-slider-prev]');
        const nextBtn = slider.querySelector('[data-slider-next]');
        const dotsWrap = slider.querySelector('[data-slider-dots]');
        let index = 0;
        let isAnimating = false;
        let autoTimer = null;

        track.style.transition = `transform ${DURATION}ms ${EASE}`;
        track.style.willChange = 'transform';

        if (dotsWrap) {
            slides.forEach((_, i) => {
                const dot = document.createElement('button');
                dot.setAttribute('aria-label', `Aller à l'élément ${i + 1}`);
                if (i === 0) dot.classList.add('active');
                dot.addEventListener('click', () => goTo(i));
                dotsWrap.appendChild(dot);
            });
        }

        function update() {
            track.style.transform = `translateX(-${index * 100}%)`;
            dotsWrap?.querySelectorAll('button').forEach((d, i) => d.classList.toggle('active', i === index));
        }

        function goTo(i) {
            if (isAnimating) return; // évite les sauts si l'utilisateur clique très vite
            const next = (i + slides.length) % slides.length;
            if (next === index) return;
            index = next;
            isAnimating = true;
            update();
            window.clearTimeout(goTo._lock);
            goTo._lock = window.setTimeout(() => { isAnimating = false; }, DURATION);
        }

        prevBtn?.addEventListener('click', () => { restartAuto(); goTo(index - 1); });
        nextBtn?.addEventListener('click', () => { restartAuto(); goTo(index + 1); });

        // Défilement tactile basique, avec un léger "rubber-band" pendant le geste
        let startX = 0;
        track.addEventListener('touchstart', (e) => {
            startX = e.touches[0].clientX;
            track.style.transition = 'none'; // suivi direct du doigt, sans latence
        }, { passive: true });
        track.addEventListener('touchmove', (e) => {
            const delta = e.touches[0].clientX - startX;
            const damped = delta * 0.35; // résistance : le slide ne suit pas 1:1
            track.style.transform = `translateX(calc(-${index * 100}% + ${damped}px))`;
        }, { passive: true });
        track.addEventListener('touchend', (e) => {
            track.style.transition = `transform ${DURATION}ms ${EASE}`;
            const delta = e.changedTouches[0].clientX - startX;
            if (Math.abs(delta) > 40) {
                restartAuto();
                goTo(delta > 0 ? index - 1 : index + 1);
            } else {
                update(); // retour élastique à la position courante
            }
        }, { passive: true });

        // Défilement automatique doux (peut être désactivé via data-slider-auto="false")
        function startAuto() {
            if (slider.dataset.sliderAuto === 'false' || slides.length <= 1) return;
            autoTimer = setInterval(() => goTo(index + 1), 6000);
        }
        function restartAuto() {
            if (!autoTimer) return;
            clearInterval(autoTimer);
            startAuto();
        }
        slider.addEventListener('mouseenter', () => autoTimer && clearInterval(autoTimer));
        slider.addEventListener('mouseleave', startAuto);
        // Pause quand l'onglet n'est pas visible : évite un "rattrapage" brutal au retour
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) { clearInterval(autoTimer); }
            else { restartAuto(); }
        });

        update();
        startAuto();
    });
});
