/**
 * ENERCA — timeline.js
 * Page "Histoire" : timeline interactive verticale.
 * Les données viennent du PHP (window.ENERCA_TIMELINE, généré depuis
 * la table `evenements_histoire`) afin d'éviter toute duplication.
 */
document.addEventListener('DOMContentLoaded', () => {
    const data = window.ENERCA_TIMELINE || [];
    const modal = document.querySelector('#timeline-modal');
    if (!modal) return;

    const modalYear   = modal.querySelector('.modal-year');
    const modalTitle  = modal.querySelector('.modal-title');
    const modalDesc   = modal.querySelector('.modal-desc');
    const modalFacts  = modal.querySelector('.modal-facts');
    const closeBtn    = modal.querySelector('.modal-close');

    function factRow(label, value) {
        if (!value) return '';
        return `<div><div class="modal-fact-label">${label}</div><div class="modal-fact-value">${value}</div></div>`;
    }

    function openModal(id) {
        const item = data.find(d => String(d.id) === String(id));
        if (!item) return;

        modalYear.textContent = item.date_evenement;
        modalTitle.textContent = item.titre;
        modalDesc.textContent = item.description || '';

        modalFacts.innerHTML = [
            factRow('Localisation', item.localisation),
            factRow('Puissance', item.puissance),
            factRow('Partenaire', item.partenaire),
            factRow('Financement', item.financement),
        ].join('');

        if (item.a_confirmer == 1) {
            modalFacts.innerHTML += `<div style="grid-column:1/-1"><span class="badge badge-confirm">Information à confirmer auprès de l'ENERCA</span></div>`;
        }

        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
        closeBtn.focus();
    }

    function closeModal() {
        modal.classList.remove('open');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.timeline-card').forEach(card => {
        card.addEventListener('click', () => openModal(card.dataset.eventId));
        card.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' || e.key === ' ') openModal(card.dataset.eventId);
        });
    });

    closeBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });

    /* ---------- Filtre de la timeline par période ---------- */
    const filterButtons = document.querySelectorAll('[data-timeline-filter]');
    const items = document.querySelectorAll('.timeline-item');
    const FILTER_DURATION = 260; // ms — doit rester cohérent avec la transition posée ci-dessous

    // Transition posée une seule fois par élément (évite de la redéfinir à chaque clic)
    items.forEach(item => {
        item.style.transition = `opacity ${FILTER_DURATION}ms ease, transform ${FILTER_DURATION}ms ease`;
    });

    filterButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            filterButtons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const range = btn.dataset.timelineFilter; // ex: "1940-1999", "2000-2026", "all"

            const toShow = [];
            const toHide = [];
            items.forEach(item => {
                const match = range === 'all' || (() => {
                    const [min, max] = range.split('-').map(Number);
                    const year = Number(item.dataset.year);
                    return year >= min && year <= max;
                })();
                (match ? toShow : toHide).push(item);
            });

            // 1) Fondu de sortie des éléments qui disparaissent
            toHide.forEach(item => {
                if (item.style.display === 'none') return;
                item.style.opacity = '0';
                item.style.transform = 'translateY(-8px)';
            });

            window.setTimeout(() => {
                toHide.forEach(item => { item.style.display = 'none'; });

                // 2) Les éléments qui réapparaissent partent d'un état invisible…
                toShow.forEach(item => {
                    const wasHidden = item.style.display === 'none';
                    item.style.display = '';
                    if (wasHidden) {
                        item.style.opacity = '0';
                        item.style.transform = 'translateY(10px)';
                    }
                });

                // …puis on les fait apparaître en cascade au frame suivant
                requestAnimationFrame(() => {
                    toShow.forEach((item, i) => {
                        window.setTimeout(() => {
                            item.style.opacity = '1';
                            item.style.transform = 'translateY(0)';
                        }, Math.min(i, 6) * 45);
                    });
                });
            }, toHide.length ? FILTER_DURATION : 0);
        });
    });
});
