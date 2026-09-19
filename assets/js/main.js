/**
 * ENERCA — main.js
 * Comportements globaux : menu mobile, dropdowns, révélation au scroll,
 * compteurs animés (chiffres clés).
 */
document.addEventListener('DOMContentLoaded', () => {

    /* ================================================================
       En-tête réactif au scroll — légère compression + ombre progressive
       header est déclaré en premier, avant tout autre code du scope.
    ================================================================ */
    const siteHeader  = document.querySelector('.site-header');
    const menuToggle  = document.querySelector('.menu-toggle');

    let lastScrollState = false;

    function applyScrollState() {
        if (!siteHeader) return;
        const shouldCompress = window.scrollY > 24;
        if (shouldCompress !== lastScrollState) {
            siteHeader.classList.toggle('is-scrolled', shouldCompress);
            lastScrollState = shouldCompress;
        }
    }

    applyScrollState();
    window.addEventListener('scroll', applyScrollState, { passive: true });

    /* ================================================================
       Menu mobile
    ================================================================ */
    if (menuToggle && siteHeader) {
        menuToggle.addEventListener('click', () => {
            const isOpen = siteHeader.classList.toggle('menu-open');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
        });
        document.addEventListener('click', e => {
            if (siteHeader.classList.contains('menu-open') && !siteHeader.contains(e.target)) {
                siteHeader.classList.remove('menu-open');
                menuToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    /* ================================================================
       Sous-menus dropdown
       — Sur desktop : hover géré en CSS
       — Sur mobile  : toggle au clic sur le lien parent
    ================================================================ */
    const dropdownParents = document.querySelectorAll('.main-nav .has-dropdown');

    dropdownParents.forEach(parent => {
        const trigger = parent.querySelector(':scope > a');
        if (!trigger) return;

        trigger.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleDropdown(parent);
            }
            if (e.key === 'Escape') closeDropdown(parent);
        });

        trigger.addEventListener('click', e => {
            if (header && header.classList.contains('menu-open')) {
                e.preventDefault();
                toggleDropdown(parent);
            }
        });

        document.addEventListener('click', e => {
            if (!parent.contains(e.target)) closeDropdown(parent);
        });

        parent.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                closeDropdown(parent);
                trigger.focus();
            }
        });
    });

    function toggleDropdown(parent) {
        const isOpen = parent.classList.contains('open');
        dropdownParents.forEach(p => { if (p !== parent) closeDropdown(p); });
        isOpen ? closeDropdown(parent) : openDropdown(parent);
    }

    function openDropdown(parent) {
        parent.classList.add('open');
        const a = parent.querySelector(':scope > a');
        if (a) a.setAttribute('aria-expanded', 'true');
    }

    function closeDropdown(parent) {
        parent.classList.remove('open');
        const a = parent.querySelector(':scope > a');
        if (a) a.setAttribute('aria-expanded', 'false');
    }

    /* ================================================================
       Marquer le lien de nav actif
    ================================================================ */
    const currentPath = window.location.pathname.split('/').pop() || 'index.php';
    document.querySelectorAll('.main-nav a').forEach(link => {
        const href = link.getAttribute('href')?.split('/').pop()?.split('#')[0];
        if (href && href === currentPath) {
            link.classList.add('active');
            const parentDropdown = link.closest('.has-dropdown');
            if (parentDropdown) {
                parentDropdown.querySelector(':scope > a')?.classList.add('active');
            }
        }
    });

    /* ================================================================
       Révélation au scroll — .reveal et .timeline-item
       (éléments marqués manuellement dans le HTML)
    ================================================================ */
    const revealEls = document.querySelectorAll('.reveal, .timeline-item');
    if ('IntersectionObserver' in window && revealEls.length) {
        const revealGroups = new Map();
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const parent = entry.target.parentElement;
                    const seen   = revealGroups.get(parent) || 0;
                    // Stagger plafonné à 4 éléments × 60 ms max = 240 ms
                    const delay  = Math.min(seen, 4) * 60;
                    revealGroups.set(parent, seen + 1);
                    entry.target.style.transitionDelay = `${delay}ms`;
                    entry.target.classList.add('in-view');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
        revealEls.forEach(el => observer.observe(el));
    } else {
        // Pas d'IntersectionObserver → tout visible immédiatement
        revealEls.forEach(el => el.classList.add('in-view'));
    }

    /* ================================================================
       Scroll-reveal automatique global — [data-scroll] + sélecteurs cibles
       Stratégie :
        1. On sélectionne les éléments hors viewport
        2. On configure l'observer AVANT d'ajouter .sr-ready
        3. .sr-ready (opacity:0) est appliqué uniquement aux éléments
           que l'observer surveille — jamais avant
    ================================================================ */
    if ('IntersectionObserver' in window) {
        const srSelectors = [
            'section.section > .container > *',
            '.grid > .card',
            '.grid > article',
            '.stat-card',
            '.gouv-card',
            '.infra-card',
            '.actu-card',
            '.actu-phare',
            '.metier-bloc',
            '.section-head',
            '.hero-stats .hero-stat',
            '[data-scroll]',
        ].join(',');

        const srEls      = document.querySelectorAll(srSelectors);
        const viewportH  = window.innerHeight;
        const srQueue    = [];

        srEls.forEach(el => {
            // Ignorer les éléments déjà dans le viewport au chargement
            if (el.getBoundingClientRect().top < viewportH * 0.95) return;
            // Ignorer ce qui est dans la hero (déjà visible)
            if (el.closest('.hero')) return;
            // Ignorer les doublons
            if (el.classList.contains('sr-ready')) return;
            srQueue.push(el);
        });

        if (srQueue.length) {
            // 1. Configurer l'observer en premier
            const srObs = new IntersectionObserver(entries => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('sr-visible');
                        srObs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.06, rootMargin: '0px 0px -30px 0px' });

            // 2. Appliquer .sr-ready + observer dans le même tick
            // Le stagger est limité à 3 éléments par groupe (i % 3) × 70 ms
            srQueue.forEach((el, i) => {
                el.style.setProperty('--sr-delay', `${(i % 3) * 70}ms`);
                srObs.observe(el);        // observer d'abord
                el.classList.add('sr-ready'); // masquer ensuite
            });
        }
    }

    /* ================================================================
       Compteurs animés — [data-count-to]
    ================================================================ */
    const counters = document.querySelectorAll('[data-count-to]');
    if (counters.length) {
        const animateCount = el => {
            const target   = parseFloat(el.dataset.countTo);
            const decimals = el.dataset.countTo.includes('.')
                ? el.dataset.countTo.split('.')[1].length : 0;
            const duration = 1200;
            const start    = performance.now();
            const step = now => {
                const progress = Math.min((now - start) / duration, 1);
                const eased    = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);
                el.textContent = (target * eased).toFixed(decimals);
                if (progress < 1) requestAnimationFrame(step);
                else el.textContent = target.toFixed(decimals);
            };
            requestAnimationFrame(step);
        };

        if ('IntersectionObserver' in window) {
            const counterObs = new IntersectionObserver(entries => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateCount(entry.target);
                        counterObs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.4 });
            counters.forEach(el => counterObs.observe(el));
        } else {
            counters.forEach(animateCount);
        }
    }

    /* ================================================================
       Ripple sur les boutons
    ================================================================ */
    document.addEventListener('click', e => {
        const btn = e.target.closest('.btn');
        if (!btn) return;
        const ripple = document.createElement('span');
        ripple.className = 'btn-ripple';
        const rect = btn.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height) * 1.4;
        ripple.style.cssText = `
            width:${size}px; height:${size}px;
            left:${e.clientX - rect.left - size / 2}px;
            top:${e.clientY - rect.top  - size / 2}px;
        `;
        btn.appendChild(ripple);
        ripple.addEventListener('animationend', () => ripple.remove(), { once: true });
    });

    /* ================================================================
       Focus sur les form-groups
    ================================================================ */
    document.querySelectorAll('.form-group input, .form-group select, .form-group textarea')
        .forEach(input => {
            input.addEventListener('focus',  () => input.closest('.form-group')?.classList.add('focused'));
            input.addEventListener('blur',   () => input.closest('.form-group')?.classList.remove('focused'));
        });

});
