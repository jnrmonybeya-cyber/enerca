/**
 * ENERCA — map.js
 * Carte interactive Leaflet + modal de détail infrastructure.
 *
 * Prérequis : Leaflet CSS + JS chargés AVANT ce fichier (via $extraHead).
 * Ce fichier est chargé en defer — il s'exécute après le parsing HTML.
 * Toute la logique est dans DOMContentLoaded pour garantir que le DOM
 * est prêt et que Leaflet est disponible.
 */
document.addEventListener('DOMContentLoaded', function () {

    /* ================================================================
       CARTE LEAFLET
    ================================================================ */
    var mapEl = document.getElementById('infra-map');

    if (mapEl && typeof L !== 'undefined') {

        /* Garantir une hauteur visible */
        if (mapEl.offsetHeight < 10) {
            mapEl.style.height = '520px';
        }

        var map = L.map('infra-map', { scrollWheelZoom: false })
                   .setView([5.5, 19.0], 6);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        /* Activer/désactiver zoom molette selon focus */
        map.on('focus', function () { map.scrollWheelZoom.enable(); });
        map.on('blur',  function () { map.scrollWheelZoom.disable(); });

        /* Recalcul de taille : corrige les tuiles manquantes au premier rendu */
        setTimeout(function () { map.invalidateSize(); }, 300);

        /* Couleurs par type */
        var typeColors = {
            hydroelectrique:  '#1553a3',
            solaire:          '#F5A623',
            solaire_stockage: '#d99a00',
            thermique:        '#E8001C',
            reseau:           '#55677c',
            centre_province:  '#6b21a8',
            barrage:          '#0369a1'
        };

        function makeIcon(type) {
            var color = typeColors[type] || '#003087';
            return L.divIcon({
                className: '',
                html: '<span style="display:block;width:18px;height:18px;border-radius:50%;'
                    + 'background:' + color + ';border:3px solid #fff;'
                    + 'box-shadow:0 2px 8px rgba(0,0,0,.45);"></span>',
                iconSize:   [18, 18],
                iconAnchor: [9, 9]
            });
        }

        var markers = [];
        var infrastructures = window.ENERCA_INFRASTRUCTURES || [];
        var uploadBase      = window.ENERCA_UPLOAD_BASE     || '';
        var statusLabels    = window.ENERCA_STATUS_LABELS   || {};
        var typeLabels      = window.ENERCA_TYPE_LABELS     || {};

        /* Placer les markers */
        infrastructures.forEach(function (infra) {
            if (!infra.latitude || !infra.longitude) return;

            var marker = L.marker([infra.latitude, infra.longitude], {
                icon: makeIcon(infra.type)
            }).addTo(map);

            var statusLabel = statusLabels[infra.statut] || '';
            var typeLabel   = typeLabels[infra.type]     || infra.type;
            var puissance   = infra.puissance_libelle    || 'Puissance à confirmer';

            var photoHtml = infra.photo_principale
                ? '<img src="' + uploadBase + infra.photo_principale + '"'
                + ' alt="' + infra.nom + '" loading="lazy"'
                + ' style="width:100%;height:110px;object-fit:cover;border-radius:6px;margin-bottom:8px;">'
                : '';

            marker.bindPopup(
                '<div style="min-width:180px;">'
                + photoHtml
                + '<strong style="font-size:.95rem;">' + infra.nom + '</strong>'
                + '<p style="margin:3px 0 4px;font-size:.8rem;color:#55677c;">' + typeLabel + '</p>'
                + '<p style="margin:0 0 10px;font-size:.82rem;">' + puissance + ' &middot; ' + statusLabel + '</p>'
                + '<button type="button"'
                + ' style="width:100%;padding:7px;background:#1553a3;color:#fff;border:none;'
                + 'border-radius:6px;cursor:pointer;font-size:.82rem;font-weight:600;"'
                + ' onclick="window._ouvrirModal(' + infra.id + ')">Voir la fiche →</button>'
                + '</div>',
                { maxWidth: 240 }
            );

            marker.infraType = infra.type;
            marker.infraId   = infra.id;
            markers.push(marker);
        });

        /* ---- Filtres par type ---- */
        document.querySelectorAll('[data-map-filter]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                /* Retirer la classe active de tous les chips */
                document.querySelectorAll('[data-map-filter]').forEach(function (c) {
                    c.classList.remove('active');
                });
                chip.classList.add('active');

                var type = chip.dataset.mapFilter;
                markers.forEach(function (m) {
                    var visible = (type === 'all' || m.infraType === type);
                    if (visible) {
                        if (!map.hasLayer(m)) map.addLayer(m);
                    } else {
                        if (map.hasLayer(m)) map.removeLayer(m);
                    }
                });
            });
        });

    } /* fin if mapEl */

    /* ================================================================
       MODAL DE DÉTAIL INFRASTRUCTURE
    ================================================================ */
    var modal      = document.getElementById('infraModal');
    var modalClose = document.getElementById('modalClose');

    if (!modal || !modalClose) return;

    var infrastructures = window.ENERCA_INFRASTRUCTURES || [];
    var uploadBase      = window.ENERCA_UPLOAD_BASE     || '';
    var statusLabels    = window.ENERCA_STATUS_LABELS   || {};
    var statusClasses   = window.ENERCA_STATUS_CLASSES  || {};
    var typeLabels      = window.ENERCA_TYPE_LABELS     || {};

    /* ---- Ouvrir le modal ---- */
    function ouvrirModal(id) {
        var infra = null;
        for (var i = 0; i < infrastructures.length; i++) {
            if (parseInt(infrastructures[i].id) === parseInt(id)) {
                infra = infrastructures[i];
                break;
            }
        }
        if (!infra) return;

        /* Zone média */
        var mediaZone = document.getElementById('modalMedia');
        if (infra.photo_principale) {
            mediaZone.innerHTML =
                '<img src="' + uploadBase + infra.photo_principale + '"'
                + ' alt="' + infra.nom + '" class="infra-modal-main-photo">';
        } else {
            mediaZone.innerHTML =
                '<div class="infra-modal-no-photo">'
                + '<span style="font-size:3rem;">' + getEmoji(infra.type) + '</span>'
                + '<p>Aucune photo disponible</p></div>';
        }

        /* Badge + titres */
        var badgeEl = document.getElementById('modalBadge');
        badgeEl.textContent = statusLabels[infra.statut] || '';
        badgeEl.className   = 'badge ' + (statusClasses[infra.statut] || 'badge-confirm');

        document.getElementById('modalTitle').textContent = infra.nom;

        var tousTypes = (infra.tous_types || [infra.type]).map(function (t) {
            return typeLabels[t] || t;
        }).join(' · ');
        document.getElementById('modalType').textContent = tousTypes;

        /* Puissances */
        var pwZone = document.getElementById('modalPuissances');
        if (infra.puissance_disponible_mw || infra.puissance_installee_mw || infra.nb_groupes) {
            var pwHtml = '<div class="modal-pw-row">';
            if (infra.puissance_disponible_mw)
                pwHtml += '<div class="modal-pw-box dispo">'
                    + '<span class="val">' + infra.puissance_disponible_mw.toFixed(2).replace('.', ',')
                    + ' <small>MW</small></span>'
                    + '<span class="lbl">Puissance disponible</span></div>';
            if (infra.puissance_installee_mw)
                pwHtml += '<div class="modal-pw-box inst">'
                    + '<span class="val">' + infra.puissance_installee_mw.toFixed(2).replace('.', ',')
                    + ' <small>MW</small></span>'
                    + '<span class="lbl">Puissance installée</span></div>';
            if (infra.nb_groupes)
                pwHtml += '<div class="modal-pw-box groupes">'
                    + '<span class="val">' + infra.nb_groupes + '</span>'
                    + '<span class="lbl">Groupe' + (infra.nb_groupes > 1 ? 's' : '') + '</span></div>';
            pwHtml += '</div>';
            pwZone.innerHTML     = pwHtml;
            pwZone.style.display = '';
        } else {
            pwZone.style.display = 'none';
        }

        /* Métadonnées */
        var meta = [];
        if (infra.puissance_libelle && !infra.puissance_disponible_mw)
            meta.push(['Puissance', infra.puissance_libelle]);
        if (infra.localisation)
            meta.push(['Localisation', '📍 ' + infra.localisation]);
        if (infra.date_mise_en_service)
            meta.push(['Mise en service', formatDate(infra.date_mise_en_service)]);
        if (infra.latitude && infra.longitude)
            meta.push(['Coordonnées GPS', infra.latitude + ', ' + infra.longitude]);

        document.getElementById('modalMeta').innerHTML = meta.map(function (row) {
            return '<div class="meta-row"><dt>' + row[0] + '</dt><dd>' + row[1] + '</dd></div>';
        }).join('');

        /* Description */
        document.getElementById('modalDesc').innerHTML = infra.description
            ? '<p>' + infra.description.replace(/\n/g, '<br>') + '</p>' : '';

        /* Détails techniques */
        var techZone = document.getElementById('modalTechnique');
        if (infra.details_techniques) {
            techZone.innerHTML = '<div class="modal-technique-box">'
                + '<h5>⚙️ Détails techniques</h5>'
                + '<p>' + infra.details_techniques.replace(/\n/g, '<br>') + '</p></div>';
            techZone.style.display = '';
        } else {
            techZone.style.display = 'none';
        }

        /* Barrage */
        var barrageZone = document.getElementById('modalBarrage');
        if (infra.details_barrage) {
            barrageZone.innerHTML = '<div class="modal-barrage-box">'
                + '<div class="modal-barrage-icon">🌊</div>'
                + '<div><h5>Barrage / Retenue d\'eau</h5>'
                + '<p>' + infra.details_barrage.replace(/\n/g, '<br>') + '</p></div></div>';
            barrageZone.style.display = '';
        } else {
            barrageZone.style.display = 'none';
        }

        /* Galerie */
        var galEl  = document.getElementById('modalGallery');
        var photos = infra.galerie || [];
        if (photos.length > 0) {
            var thumbs = photos.map(function (p, idx) {
                var src = uploadBase + p.fichier;
                var alt = p.legende || ('Photo ' + (idx + 1));
                var leg = (p.legende || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
                return '<button type="button" class="infra-thumb-btn"'
                    + ' onclick="window._changerPhotoModal(\'' + src.replace(/'/g, "\\'") + '\',\'' + leg + '\')">'
                    + '<img src="' + src + '" alt="' + alt + '" loading="lazy"></button>';
            }).join('');
            galEl.innerHTML =
                '<h4 style="margin:20px 0 12px;font-size:.9rem;color:var(--gray-600);'
                + 'text-transform:uppercase;letter-spacing:.05em;">'
                + 'Galerie (' + photos.length + ' photo' + (photos.length > 1 ? 's' : '') + ')</h4>'
                + '<div class="infra-modal-thumbs">' + thumbs + '</div>';
        } else {
            galEl.innerHTML = '';
        }

        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        modalClose.focus();
    }

    function changerPhotoModal(src, legende) {
        document.getElementById('modalMedia').innerHTML =
            '<img src="' + src + '" alt="' + legende + '" class="infra-modal-main-photo">'
            + (legende ? '<p class="infra-modal-photo-leg">' + legende + '</p>' : '');
    }

    function fermerModal() {
        modal.hidden = true;
        document.body.style.overflow = '';
    }

    /* Exposer sur window pour les boutons onclick inline (popup carte, galerie) */
    window._ouvrirModal       = ouvrirModal;
    window._changerPhotoModal = changerPhotoModal;

    /* Fermeture modal */
    modalClose.addEventListener('click', fermerModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) fermerModal();
    });
    var modalBox = document.querySelector('.infra-modal-box');
    if (modalBox) {
        modalBox.addEventListener('click', function (e) { e.stopPropagation(); });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) fermerModal();
    });

    /* Délégation pour cards cliquables + bouton "Voir la fiche" */
    document.addEventListener('click', function (e) {
        /* Bouton "Voir la fiche" */
        var btn = e.target.closest('.infra-voir-fiche');
        if (btn) {
            e.stopPropagation();
            ouvrirModal(parseInt(btn.dataset.infraId, 10));
            return;
        }
        /* Clic sur la card entière */
        var card = e.target.closest('.infra-card');
        if (card) {
            ouvrirModal(parseInt(card.dataset.infraId, 10));
        }
    });

    /* Accessibilité : Enter/Space sur les cards */
    document.querySelectorAll('.infra-card').forEach(function (card) {
        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                ouvrirModal(parseInt(card.dataset.infraId, 10));
            }
        });
    });

    /* ---- Helpers ---- */
    function getEmoji(type) {
        var map = {
            hydroelectrique: '💧',
            solaire:         '☀️',
            solaire_stockage:'🔋',
            thermique:       '🔥',
            reseau:          '🔌',
            centre_province: '🏙️',
            barrage:         '🌊'
        };
        return map[type] || '🏗️';
    }

    function formatDate(str) {
        if (!str) return '';
        var d = new Date(str);
        return isNaN(d.getTime())
            ? str
            : d.toLocaleDateString('fr-FR', { day: '2-digit', month: 'long', year: 'numeric' });
    }

}); /* fin DOMContentLoaded */
