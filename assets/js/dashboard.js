/**
 * ENERCA — dashboard.js
 * "L'électricité en chiffres" : graphiques Chart.js.
 * IMPORTANT : n'affiche jamais de données simulées comme si elles
 * étaient réelles. window.ENERCA_PRODUCTION.est_donnee_demo indique
 * la nature de la donnée (voir table `donnees_production`).
 */
document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.querySelector('#chart-production');
    if (!canvas || typeof Chart === 'undefined') return;

    const production = window.ENERCA_PRODUCTION || null;
    if (!production) return;

    // Easing "professionnel" partagé par les deux graphiques : montée franche,
    // amortissement en fin de course — cohérent avec les transitions CSS du site.
    const CHART_EASING = 'easeOutQuart';

    const labels = ['Hydraulique', 'Solaire', 'Thermique'];
    const values = [
        production.production_hydraulique_mw ?? 0,
        production.production_solaire_mw ?? 0,
        production.production_thermique_mw ?? 0
    ];

    // Les graphiques ne se construisent qu'au moment où ils entrent dans l'écran :
    // l'animation d'apparition (barres qui montent, courbes qui se tracent) devient
    // un vrai moment de défilement plutôt qu'un rendu instantané hors champ.
    function renderOnView(el, buildFn) {
        if (!('IntersectionObserver' in window)) { buildFn(); return; }
        const obs = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    buildFn();
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.35 });
        obs.observe(el);
    }

    renderOnView(canvas, () => {
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Puissance (MW)',
                    data: values,
                    backgroundColor: ['#1553a3', '#f2a900', '#c23a3a'],
                    borderRadius: 6,
                    maxBarThickness: 56
                }]
            },
            options: {
                responsive: true,
                animation: {
                    duration: 900,
                    easing: CHART_EASING,
                    // Chaque barre démarre avec un léger décalage : effet de cascade
                    delay: (ctx) => ctx.type === 'data' ? ctx.dataIndex * 120 : 0
                },
                plugins: {
                    legend: { display: false },
                    title: {
                        display: true,
                        text: production.est_donnee_demo
                            ? 'Répartition de la production — DONNÉES DE DÉMONSTRATION'
                            : 'Répartition de la production par filière',
                        color: production.est_donnee_demo ? '#c96f00' : '#0a2c52'
                    }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { callback: v => v + ' MW' } }
                }
            }
        });
    });

    /* Historique (si disponible) */
    const historyCanvas = document.querySelector('#chart-history');
    const history = window.ENERCA_PRODUCTION_HISTORY || [];
    if (historyCanvas && history.length && typeof Chart !== 'undefined') {
        renderOnView(historyCanvas, () => {
            new Chart(historyCanvas, {
                type: 'line',
                data: {
                    labels: history.map(h => h.date_mesure),
                    datasets: [
                        { label: 'Hydraulique', data: history.map(h => h.production_hydraulique_mw), borderColor: '#1553a3', tension: 0.35 },
                        { label: 'Solaire', data: history.map(h => h.production_solaire_mw), borderColor: '#f2a900', tension: 0.35 },
                        { label: 'Thermique', data: history.map(h => h.production_thermique_mw), borderColor: '#c23a3a', tension: 0.35 }
                    ]
                },
                options: {
                    responsive: true,
                    animation: { duration: 1100, easing: CHART_EASING },
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        });
    }
});
