# ⚡ ENERCA 2.0 — Site Web Officiel

<div align="center">

![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Apache](https://img.shields.io/badge/Apache-2.4-D22128?style=flat-square&logo=apache&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6+-F7DF1E?style=flat-square&logo=javascript&logoColor=black)
![Leaflet](https://img.shields.io/badge/Leaflet-1.9-199900?style=flat-square&logo=leaflet&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-4-FF6384?style=flat-square&logo=chartdotjs&logoColor=white)
![Licence](https://img.shields.io/badge/Licence-Propriétaire-red?style=flat-square)

**Plateforme institutionnelle, éditoriale et technique de l'Énergie Centrafricaine**

[Fonctionnalités](#-fonctionnalités) · [Installation](#-installation) · [Architecture](#-architecture) · [Back-office](#-back-office-administration) · [Sécurité](#-sécurité) · [Roadmap](#-roadmap)

</div>

---

## 📋 Présentation

**ENERCA 2.0** est le site web officiel de l'[Énergie Centrafricaine (ENERCA)](https://fr.wikipedia.org/wiki/%C3%89nergie_centrafricaine), l'entreprise nationale chargée de la production, du transport, de la distribution et de la commercialisation de l'électricité en République Centrafricaine depuis le **25 octobre 1967**.

Ce projet remplace l'ancienne présence web par une plateforme moderne, dynamique et sécurisée, entièrement pilotée par base de données et administrable sans compétence technique.

> **Mix énergétique couvert :** 105,77 MW installés — Hydroélectricité (Boali I/II/II Bis) · Solaire (Sakaï 1 — 15 MWc, Danzi — 25 MWc + 30 MWh stockage) · Thermique (Bangui — 10 MW) · Projet Sakaï 2 (objectif 60 MW)

---

## ✨ Fonctionnalités

### 🌐 Site public (22 pages)

| Page | Description |
|------|-------------|
| **Accueil** | Hero animé avec carte RCA, chiffres clés dynamiques, dernières actualités, 4 métiers, infrastructures phares |
| **L'ENERCA** | Présentation institutionnelle, missions, vision, valeurs, chiffres clés — 100% éditable via back-office |
| **Histoire** | Timeline interactive 1940–2026, filtres par période, modale de détail avec localisation/puissance/partenaire |
| **Gouvernance** | Carousel des membres de la direction, bande défilante animée, photos ou initiales générées |
| **Infrastructures** | Carte Leaflet interactive, filtres par type (7 catégories), fiches techniques avec galerie photos, réseau de transport HT |
| **Nos Métiers** | 4 pôles (Production · Transport · Distribution · Commercialisation) avec pages détaillées par métier |
| **Projets** | 3 catégories : En service · En développement · Futurs |
| **Partenaires** | 6 partenaires internationaux (Chine, Banque mondiale, BAD, AFD, Fonds saoudien, Émirats) avec impact togglable |
| **Actualités** | Article phare, grille 3 colonnes, filtres catégorie + recherche, pagination, vue article |
| **Documentation** | Bibliothèque numérique (8 catégories), filtres, téléchargement PDF |
| **Branchement** | Types de raccordement (prépayé, postpayé, MT, BT), statistiques abonnés par localité |
| **Contact** | Formulaire sécurisé CSRF + upload photo avec drag & drop et prévisualisation |
| **Tableau de bord** | Données de production par filière (Chart.js), historique 30 points, tableau évolution 2021–2026 |
| **Média** | Albums photos (lightbox), vidéos YouTube/Vimeo/local, interviews Q/R |

### 🔐 Back-office administration (24 fichiers)

- Tableau de bord avec KPIs, messages non lus, activité récente
- CRUD complet pour 15 modules : actualités, infrastructures, histoire, gouvernance, projets, partenaires, médias, documents, branchements, statistiques, métiers, contenus texte, clients, signalements
- Système de rôles à 3 niveaux : **Super Admin** · **Administrateur** · **Rédacteur**
- Gestion des messages de contact avec filtres et réponse par e-mail
- Journal d'activité complet (purge automatique, filtrable)
- Gestion des clients/abonnés avec suivi facturation

---

## 🚀 Installation

### Prérequis

- **PHP 8.1+** avec les extensions `pdo_mysql`, `fileinfo`, `mbstring`
- **MySQL 8.0+** ou **MariaDB 10.6+**
- **Apache 2.4+** avec `mod_rewrite` et `mod_headers`

### 1. Cloner le dépôt

```bash
git clone https://github.com/votre-compte/enerca2.0.git
cd enerca2.0
```

### 2. Créer la base de données

```bash
mysql -u root -p --default-character-set=utf8mb4 < database/enerca.sql
```

> ⚠️ Le flag `--default-character-set=utf8mb4` est **obligatoire** pour ne pas corrompre les caractères accentués français.

### 3. Configurer les credentials

Créez le fichier `config_local.php` à la racine (**ne jamais versionner ce fichier**) :

```php
<?php
// Développement local
define('ENERCA_LOCAL_DB_HOST', 'localhost');
define('ENERCA_LOCAL_DB_NAME', 'enerca');
define('ENERCA_LOCAL_DB_USER', 'root');
define('ENERCA_LOCAL_DB_PASS', '');

// Production (InfinityFree ou autre hébergeur)
define('ENERCA_PROD_DB_HOST', 'votre-hote-prod');
define('ENERCA_PROD_DB_NAME', 'votre-bdd-prod');
define('ENERCA_PROD_DB_USER', 'votre-user-prod');
define('ENERCA_PROD_DB_PASS', 'votre-mdp-prod');
define('ENERCA_PROD_BASE_URL', ''); // vide si site à la racine du domaine

// Détection automatique local/prod selon HTTP_HOST
$_isLocal = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true);
define('ENERCA_DB_HOST', $_isLocal ? ENERCA_LOCAL_DB_HOST : ENERCA_PROD_DB_HOST);
define('ENERCA_DB_NAME', $_isLocal ? ENERCA_LOCAL_DB_NAME : ENERCA_PROD_DB_NAME);
define('ENERCA_DB_USER', $_isLocal ? ENERCA_LOCAL_DB_USER : ENERCA_PROD_DB_USER);
define('ENERCA_DB_PASS', $_isLocal ? ENERCA_LOCAL_DB_PASS : ENERCA_PROD_DB_PASS);
define('ENERCA_BASE_URL', $_isLocal ? '' : ENERCA_PROD_BASE_URL);
unset($_isLocal);
```

Alternativement, via **variables d'environnement** (méthode recommandée en production) :

```
ENERCA_DB_HOST=localhost
ENERCA_DB_NAME=enerca
ENERCA_DB_USER=enerca_user
ENERCA_DB_PASS=votre_mot_de_passe_fort
```

### 4. Créer le premier compte administrateur

```bash
php database/creer_premier_admin.php "Votre Nom" "vous@enerca.cf" "MotDePasseMin10Car!"
```

> 🔒 Supprimez ou déplacez ce script hors du serveur web après usage.

### 5. Permissions des dossiers d'upload

```bash
chmod 755 assets/uploads/actualites/
chmod 755 assets/uploads/gouvernance/
chmod 755 assets/uploads/infrastructures/
chmod 755 assets/uploads/medias/
chmod 755 assets/uploads/documents/
chmod 755 assets/uploads/pannes/
chmod 755 assets/uploads/contact/
chmod 755 assets/uploads/partenaires/
chmod 755 assets/uploads/projets/
```

### 6. Accéder à l'administration

```
https://votre-domaine.cf/admin/auth.php
```

---

## 🏗️ Architecture

```
enerca2.0/
│
├── index.php                      # Page d'accueil
├── config_local.php               # ⚠️ Credentials (non versionné)
├── .htaccess                      # Réécriture URL, sécurité, HTTPS
├── robots.txt                     # Directives robots (admin/ exclu)
├── sitemap.xml                    # Plan du site pour les moteurs
│
├── config/
│   ├── bootstrap.php              # Point d'entrée universel (session, sécurité, BD)
│   ├── database.php               # PDO singleton — fonction db()
│   └── securite.php               # CSRF, rate-limit, sessions, upload, XSS
│
├── includes/
│   ├── header.php                 # En-tête HTML partagé (nav, meta, CSS)
│   └── footer.php                 # Pied de page partagé (liens, JS)
│
├── pages/                         # 22 pages publiques
│   ├── enerca.php                 # Présentation institutionnelle
│   ├── histoire.php               # Timeline interactive
│   ├── gouvernance.php            # Carousel dirigeants
│   ├── infrastructures.php        # Carte Leaflet + fiches techniques
│   ├── metiers.php                # 4 pôles métier
│   ├── production.php             # Détail pôle production
│   ├── transport.php              # Détail pôle transport
│   ├── distribution.php           # Détail pôle distribution
│   ├── commercialisation.php      # Détail pôle commercialisation
│   ├── projets.php                # Projets en service/dev/futurs
│   ├── partenaires.php            # Partenaires internationaux
│   ├── actualites.php             # Liste + article + filtres + pagination
│   ├── documentation.php          # Bibliothèque numérique PDF
│   ├── branchement.php            # Types de raccordement + stats abonnés
│   ├── contact.php                # Formulaire + upload photo
│   ├── tableau-de-bord.php        # Données production + Chart.js
│   ├── media.php                  # Albums + vidéos + interviews
│   ├── activites.php              # Activités ENERCA
│   ├── mentions-legales.php       # Mentions légales
│   ├── confidentialite.php        # Politique de confidentialité
│   ├── 403.php                    # Page erreur accès refusé
│   └── 404.php                    # Page erreur non trouvé
│
├── admin/                         # 24 fichiers back-office
│   ├── auth.php                   # Authentification (login + verrouillage)
│   ├── deconnexion.php            # Déconnexion sécurisée
│   ├── inc_auth_admin.php         # Garde d'authentification (inclus par toutes les pages admin)
│   ├── inc_layout_top.php         # Gabarit haut de page (sidebar dynamique par rôle)
│   ├── inc_layout_bottom.php      # Fermeture HTML
│   ├── dashboard.php              # Tableau de bord principal
│   ├── actualites.php             # CRUD actualités + upload image
│   ├── infrastructures.php        # CRUD infrastructures + galerie photos
│   ├── histoire.php               # CRUD timeline historique
│   ├── gouvernance.php            # CRUD membres de direction
│   ├── projets.php                # CRUD projets énergétiques
│   ├── partenaires.php            # CRUD partenaires
│   ├── medias.php                 # CRUD médiathèque
│   ├── documents.php              # CRUD bibliothèque + upload PDF
│   ├── branchements.php           # Gestion types + statistiques abonnés
│   ├── statistiques.php           # CRUD chiffres clés homepage
│   ├── contenu_enerca.php         # Éditeur textes page L'ENERCA
│   ├── contenu_metiers.php        # Éditeur textes pages métiers
│   ├── metiers.php                # CRUD pôles métier
│   ├── messages.php               # Gestion messages contact
│   ├── clients.php                # CRUD abonnés + suivi facturation
│   ├── signalements.php           # Gestion tickets de panne
│   ├── historique.php             # Journal actions back-office (super_admin)
│   └── utilisateurs.php           # CRUD comptes back-office
│
├── assets/
│   ├── css/
│   │   ├── style.css              # Design system (tokens, composants, layout)
│   │   ├── admin.css              # Interface d'administration
│   │   ├── animations.css         # Animations (reveal, circuit SVG, count-up)
│   │   └── responsive.css         # Media queries (320px → 1440px)
│   ├── js/
│   │   ├── main.js                # Global (menu, dropdowns, scroll-reveal, compteurs, ripple)
│   │   ├── timeline.js            # Timeline interactive + filtres + modale
│   │   ├── map.js                 # Carte Leaflet + marqueurs + modal détail + galerie
│   │   ├── dashboard.js           # Chart.js (barres + courbes historique)
│   │   └── slider.js              # Carousel générique
│   ├── images/
│   │   ├── logo-enerca.svg        # Logo couleurs (header public)
│   │   ├── logo-enerca-white.svg  # Logo blanc (footer + sidebar admin)
│   │   ├── favicon.svg            # Favicon SVG
│   │   └── carte-rca.png          # Carte RCA (fond hero animé)
│   └── uploads/                   # Médias uploadés (gitignore sauf .gitkeep)
│       ├── actualites/
│       ├── gouvernance/
│       ├── infrastructures/
│       ├── medias/
│       ├── documents/
│       ├── pannes/
│       ├── contact/
│       ├── partenaires/
│       └── projets/
│
└── database/
    ├── enerca.sql                     # Schéma complet + données de référence
    ├── creer_premier_admin.php        # Script CLI création premier admin
    ├── inserer_donnees_test.php       # Données de démonstration
    ├── migration_*.sql                # 15 migrations incrémentales
    └── ...
```

---

## 🗄️ Base de données

**30+ tables** organisées en 4 domaines :

| Domaine | Tables clés |
|---------|-------------|
| **Institutionnel** | `infrastructures`, `centrales`, `evenements_histoire`, `gouvernance`, `projets`, `projets_partenaires`, `partenaires` |
| **Éditorial** | `actualites`, `documents`, `medias`, `contenu_site`, `metiers`, `statistiques` |
| **Commercial** | `clients`, `factures`, `paiements`, `consommations`, `branchements_types`, `branchements_abonnes` |
| **Opérationnel** | `tickets_panne`, `tickets_panne_historique`, `messages_contact`, `donnees_production`, `notifications` |
| **Technique** | `users`, `historique_actions`, `rate_limit`, `infra_transport`, `infrastructure_photos` |

---

## 🔐 Sécurité

| Mécanisme | Implémentation |
|-----------|----------------|
| **Injections SQL** | 100% requêtes préparées PDO (`EMULATE_PREPARES = false`) |
| **XSS** | Fonction `e()` = `htmlspecialchars(ENT_QUOTES)` sur toutes les sorties |
| **CSRF** | Token 32 octets sur chaque formulaire POST (`hash_equals` pour la vérification) |
| **Mots de passe** | `password_hash()` bcrypt — jamais stockés en clair |
| **Sessions** | `httponly`, `SameSite=Lax`, `secure` si HTTPS, expiration 30 min d'inactivité |
| **Brute-force** | Verrouillage compte après 5 tentatives (15 min) + rate-limiting par IP en BD |
| **Upload** | Validation MIME réelle (`finfo` + `getimagesize`), noms de fichiers aléatoires |
| **En-têtes HTTP** | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` |
| **Configuration** | `config_local.php` non versionné, accès `/admin/` et `/config/` bloqués par `.htaccess` |

---

## 🎨 Design System

L'identité visuelle est construite autour des couleurs du logo ENERCA :

```css
--blue-900: #001a4d;   /* Bleu marine institutionnel */
--gold-500: #F5A623;   /* Jaune-or éclair */
--red-500:  #E8001C;   /* Rouge accent */
```

**Typographie** : Space Grotesk (titres) · Inter (corps) · JetBrains Mono (données/chiffres)

**Approche CSS** : Design tokens + `clamp()` fluid pour toutes les tailles de texte — zéro dépendance framework CSS.

---

## 👤 Système de rôles

| Rôle | Création | Modification | Suppression | Historique |
|------|----------|--------------|-------------|------------|
| **Super Admin** | Tout (y compris super_admin) | Tout le monde | Tout sauf soi-même | ✅ Accès complet |
| **Administrateur** | Admin + Rédacteur | Son profil uniquement | ❌ | ❌ |
| **Rédacteur** | ❌ | Contenu éditorial | ❌ | ❌ |

Le rédacteur a accès à tous les modules éditoriaux (actualités, médias, documents, etc.) mais ne peut que **lire** les messages (pas de suppression) et n'a pas accès à la gestion des comptes.

---

## 🔄 Migrations

Le projet évolue par migrations SQL incrémentales dans `/database/` :

```
migration_branchements_types.sql      → Types de branchement + stats abonnés
migration_centre_province.sql         → Infrastructure "Centre de province"
migration_complete_production.sql     → Puissance installée/disponible/groupes
migration_gouvernance.sql             → Table gouvernance (carousel)
migration_historique_actions.sql      → Journal back-office
migration_infrastructure_photos.sql   → Galerie multi-photos
migration_infra_technique.sql         → Détails techniques + barrage
migration_infra_types.sql             → Types hybrides d'infrastructure
migration_interviews.sql              → Type "interview" médiathèque
migration_medias.sql                  → Contexte/résumé/échange Q/R
migration_messages_contact_photo.sql  → Photo jointe aux messages
migration_nouvelles_fonctionnalites.sql → Statistiques, contenu_site, métiers
migration_partenaires.sql             → Impact + drapeau partenaires
migration_supprimer_espace_client.sql → Suppression section espace client
migration_type_barrage.sql            → Type barrage + détails
```

---

## 🗺️ Roadmap

### ✅ Version 2.0 (actuelle)
- [x] Site public complet (22 pages)
- [x] Back-office complet (24 modules)
- [x] Carte interactive Leaflet
- [x] Timeline historique interactive
- [x] Tableau de bord énergétique Chart.js
- [x] Médiathèque (photos + vidéos + interviews)
- [x] Système de rôles (3 niveaux)
- [x] Sécurité complète (CSRF, rate-limit, bcrypt, PDO)
- [x] Design system responsive (320px → 1440px)

### 🔜 Version 2.1 (court terme)
- [ ] Formulaire de signalement de panne public
- [ ] Notifications e-mail automatiques (nouveaux messages, nouveaux tickets)
- [ ] Certificat SSL + HTTPS obligatoire
- [ ] Alimentation de `donnees_production` avec données réelles SCADA

### 🔮 Version 3.0 (moyen terme)
- [ ] Espace client (connexion, tableau de bord, factures, consommation)
- [ ] Intégration paiement Mobile Money (Orange Money, Airtel Money)
- [ ] API REST publique (productions, actualités, infrastructures)
- [ ] Version bilingue (Français + Sango)

---

## ⚙️ Notes techniques

- Le site est prévu pour être déployé **à la racine du domaine** (`BASE_URL = ''`). Pour un sous-dossier, déclarez `define('ENERCA_PROD_BASE_URL', '/sous-dossier')` dans `config_local.php`.
- La fonction `db()` retourne un singleton PDO. Si la connexion échoue, une exception est levée (jamais une erreur brute visible). Chaque page affiche un état gracieux plutôt qu'une erreur 500.
- Toutes les pages fonctionnent avec le site **en contenu statique** si la base de données est vide : fallbacks statiques prêts pour chaque section.
- Les données historiques marquées `a_confirmer = 1` sont affichées avec un badge visible. Elles constituent une **base de travail à valider** par l'ENERCA avant toute publication officielle.
- `debug_infra.php` et `setup_admin.php` doivent être **supprimés du serveur de production** après la mise en route initiale.

---

## 📌 À compléter avant mise en production

> Ces éléments nécessitent une validation par les services de l'ENERCA :

- [ ] Puissances réelles des centrales Boali I, II, II Bis (actuellement marquées « à confirmer »)
- [ ] Composition exacte et photos de la direction générale actuelle
- [ ] Coordonnées GPS précises de chaque infrastructure
- [ ] Coordonnées de contact officielles (téléphone, e-mail `contact@enerca.cf`)
- [ ] Mentions légales et politique de confidentialité complètes
- [ ] Alimentation de `donnees_production` avec de vraies mesures (`est_donnee_demo = 0`)
- [ ] Configuration des réseaux sociaux (X/Twitter, LinkedIn, YouTube)

---

## 👨‍💻 Auteur

**MONY-BEYA Ben Mobebi Junior** — Ingénieur Génie Logiciel

---

## 📄 Licence

Ce projet est développé pour l'usage exclusif de l'**ENERCA — Énergie Centrafricaine**.  
Tous droits réservés. Toute reproduction ou redistribution sans autorisation écrite de l'ENERCA est interdite.

---

<div align="center">
  <sub>⚡ ENERCA — Énergie Centrafricaine · Avenue de l'Indépendance, Bangui, République Centrafricaine · Depuis 1967</sub>
</div>
