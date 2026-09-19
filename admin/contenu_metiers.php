<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';



$activeMenu = 'contenu_metiers';

/* ------------------------------------------------------------------ */
/* Définition des blocs éditables par pôle                             */
/* ------------------------------------------------------------------ */
$blocs = [

    /* -------- PRODUCTION -------- */
    'prod_hero_titre'       => ['label' => 'Hero — Titre',                      'type' => 'text',     'section' => 'production'],
    'prod_hero_lead'        => ['label' => 'Hero — Phrase d\'accroche',         'type' => 'textarea', 'section' => 'production'],
    'prod_intro_eyebrow'    => ['label' => 'Intro — Eyebrow (sous-titre)',       'type' => 'text',     'section' => 'production'],
    'prod_intro_h2'         => ['label' => 'Intro — Titre de section',           'type' => 'text',     'section' => 'production'],
    'prod_intro_p1'         => ['label' => 'Intro — Paragraphe 1',              'type' => 'textarea', 'section' => 'production'],
    'prod_intro_p2'         => ['label' => 'Intro — Paragraphe 2',              'type' => 'textarea', 'section' => 'production'],
    'prod_chiffres_titre'   => ['label' => 'Encart chiffres — Titre',            'type' => 'text',     'section' => 'production'],
    'prod_chiffre_1'        => ['label' => 'Chiffre 1 (ligne complète)',          'type' => 'text',     'section' => 'production'],
    'prod_chiffre_2'        => ['label' => 'Chiffre 2',                          'type' => 'text',     'section' => 'production'],
    'prod_chiffre_3'        => ['label' => 'Chiffre 3',                          'type' => 'text',     'section' => 'production'],
    'prod_chiffre_4'        => ['label' => 'Chiffre 4',                          'type' => 'text',     'section' => 'production'],
    'prod_chiffre_5'        => ['label' => 'Chiffre 5',                          'type' => 'text',     'section' => 'production'],
    /* Blocs sites (6 blocs × titre+texte) */
    'prod_bloc1_titre'      => ['label' => 'Site 1 — Titre',                    'type' => 'text',     'section' => 'production'],
    'prod_bloc1_texte'      => ['label' => 'Site 1 — Texte',                    'type' => 'textarea', 'section' => 'production'],
    'prod_bloc2_titre'      => ['label' => 'Site 2 — Titre',                    'type' => 'text',     'section' => 'production'],
    'prod_bloc2_texte'      => ['label' => 'Site 2 — Texte',                    'type' => 'textarea', 'section' => 'production'],
    'prod_bloc3_titre'      => ['label' => 'Site 3 — Titre',                    'type' => 'text',     'section' => 'production'],
    'prod_bloc3_texte'      => ['label' => 'Site 3 — Texte',                    'type' => 'textarea', 'section' => 'production'],
    'prod_bloc4_titre'      => ['label' => 'Site 4 — Titre',                    'type' => 'text',     'section' => 'production'],
    'prod_bloc4_texte'      => ['label' => 'Site 4 — Texte',                    'type' => 'textarea', 'section' => 'production'],
    'prod_bloc5_titre'      => ['label' => 'Site 5 — Titre',                    'type' => 'text',     'section' => 'production'],
    'prod_bloc5_texte'      => ['label' => 'Site 5 — Texte',                    'type' => 'textarea', 'section' => 'production'],
    'prod_bloc6_titre'      => ['label' => 'Site 6 — Titre',                    'type' => 'text',     'section' => 'production'],
    'prod_bloc6_texte'      => ['label' => 'Site 6 — Texte',                    'type' => 'textarea', 'section' => 'production'],
    /* Métiers */
    'prod_metier1_titre'    => ['label' => 'Métier 1 — Titre',                  'type' => 'text',     'section' => 'production'],
    'prod_metier1_texte'    => ['label' => 'Métier 1 — Texte',                  'type' => 'textarea', 'section' => 'production'],
    'prod_metier2_titre'    => ['label' => 'Métier 2 — Titre',                  'type' => 'text',     'section' => 'production'],
    'prod_metier2_texte'    => ['label' => 'Métier 2 — Texte',                  'type' => 'textarea', 'section' => 'production'],
    'prod_metier3_titre'    => ['label' => 'Métier 3 — Titre',                  'type' => 'text',     'section' => 'production'],
    'prod_metier3_texte'    => ['label' => 'Métier 3 — Texte',                  'type' => 'textarea', 'section' => 'production'],
    'prod_metier4_titre'    => ['label' => 'Métier 4 — Titre',                  'type' => 'text',     'section' => 'production'],
    'prod_metier4_texte'    => ['label' => 'Métier 4 — Texte',                  'type' => 'textarea', 'section' => 'production'],
    'prod_cta_h2'           => ['label' => 'CTA — Titre',                       'type' => 'text',     'section' => 'production'],
    'prod_cta_texte'        => ['label' => 'CTA — Texte',                       'type' => 'textarea', 'section' => 'production'],

    /* -------- TRANSPORT -------- */
    'trans_hero_titre'      => ['label' => 'Hero — Titre',                      'type' => 'text',     'section' => 'transport'],
    'trans_hero_lead'       => ['label' => 'Hero — Phrase d\'accroche',         'type' => 'textarea', 'section' => 'transport'],
    'trans_intro_eyebrow'   => ['label' => 'Intro — Eyebrow',                   'type' => 'text',     'section' => 'transport'],
    'trans_intro_h2'        => ['label' => 'Intro — Titre de section',           'type' => 'text',     'section' => 'transport'],
    'trans_intro_p1'        => ['label' => 'Intro — Paragraphe 1',              'type' => 'textarea', 'section' => 'transport'],
    'trans_intro_p2'        => ['label' => 'Intro — Paragraphe 2',              'type' => 'textarea', 'section' => 'transport'],
    'trans_bloc1_titre'     => ['label' => 'Bloc 1 — Titre',                    'type' => 'text',     'section' => 'transport'],
    'trans_bloc1_texte'     => ['label' => 'Bloc 1 — Texte',                    'type' => 'textarea', 'section' => 'transport'],
    'trans_bloc2_titre'     => ['label' => 'Bloc 2 — Titre',                    'type' => 'text',     'section' => 'transport'],
    'trans_bloc2_texte'     => ['label' => 'Bloc 2 — Texte',                    'type' => 'textarea', 'section' => 'transport'],
    'trans_bloc3_titre'     => ['label' => 'Bloc 3 — Titre',                    'type' => 'text',     'section' => 'transport'],
    'trans_bloc3_texte'     => ['label' => 'Bloc 3 — Texte',                    'type' => 'textarea', 'section' => 'transport'],
    'trans_bloc4_titre'     => ['label' => 'Bloc 4 — Titre',                    'type' => 'text',     'section' => 'transport'],
    'trans_bloc4_texte'     => ['label' => 'Bloc 4 — Texte',                    'type' => 'textarea', 'section' => 'transport'],
    'trans_bloc5_titre'     => ['label' => 'Bloc 5 — Titre',                    'type' => 'text',     'section' => 'transport'],
    'trans_bloc5_texte'     => ['label' => 'Bloc 5 — Texte',                    'type' => 'textarea', 'section' => 'transport'],
    'trans_bloc6_titre'     => ['label' => 'Bloc 6 — Titre',                    'type' => 'text',     'section' => 'transport'],
    'trans_bloc6_texte'     => ['label' => 'Bloc 6 — Texte',                    'type' => 'textarea', 'section' => 'transport'],
    'trans_metier1_titre'   => ['label' => 'Métier 1 — Titre',                  'type' => 'text',     'section' => 'transport'],
    'trans_metier1_texte'   => ['label' => 'Métier 1 — Texte',                  'type' => 'textarea', 'section' => 'transport'],
    'trans_metier2_titre'   => ['label' => 'Métier 2 — Titre',                  'type' => 'text',     'section' => 'transport'],
    'trans_metier2_texte'   => ['label' => 'Métier 2 — Texte',                  'type' => 'textarea', 'section' => 'transport'],
    'trans_metier3_titre'   => ['label' => 'Métier 3 — Titre',                  'type' => 'text',     'section' => 'transport'],
    'trans_metier3_texte'   => ['label' => 'Métier 3 — Texte',                  'type' => 'textarea', 'section' => 'transport'],
    'trans_metier4_titre'   => ['label' => 'Métier 4 — Titre',                  'type' => 'text',     'section' => 'transport'],
    'trans_metier4_texte'   => ['label' => 'Métier 4 — Texte',                  'type' => 'textarea', 'section' => 'transport'],
    'trans_cta_h2'          => ['label' => 'CTA — Titre',                       'type' => 'text',     'section' => 'transport'],
    'trans_cta_texte'       => ['label' => 'CTA — Texte',                       'type' => 'textarea', 'section' => 'transport'],

    /* -------- DISTRIBUTION -------- */
    'dist_hero_titre'       => ['label' => 'Hero — Titre',                      'type' => 'text',     'section' => 'distribution'],
    'dist_hero_lead'        => ['label' => 'Hero — Phrase d\'accroche',         'type' => 'textarea', 'section' => 'distribution'],
    'dist_intro_eyebrow'    => ['label' => 'Intro — Eyebrow',                   'type' => 'text',     'section' => 'distribution'],
    'dist_intro_h2'         => ['label' => 'Intro — Titre de section',           'type' => 'text',     'section' => 'distribution'],
    'dist_intro_p1'         => ['label' => 'Intro — Paragraphe 1',              'type' => 'textarea', 'section' => 'distribution'],
    'dist_intro_p2'         => ['label' => 'Intro — Paragraphe 2',              'type' => 'textarea', 'section' => 'distribution'],
    'dist_bloc1_titre'      => ['label' => 'Bloc 1 — Titre',                    'type' => 'text',     'section' => 'distribution'],
    'dist_bloc1_texte'      => ['label' => 'Bloc 1 — Texte',                    'type' => 'textarea', 'section' => 'distribution'],
    'dist_bloc2_titre'      => ['label' => 'Bloc 2 — Titre',                    'type' => 'text',     'section' => 'distribution'],
    'dist_bloc2_texte'      => ['label' => 'Bloc 2 — Texte',                    'type' => 'textarea', 'section' => 'distribution'],
    'dist_bloc3_titre'      => ['label' => 'Bloc 3 — Titre',                    'type' => 'text',     'section' => 'distribution'],
    'dist_bloc3_texte'      => ['label' => 'Bloc 3 — Texte',                    'type' => 'textarea', 'section' => 'distribution'],
    'dist_bloc4_titre'      => ['label' => 'Bloc 4 — Titre',                    'type' => 'text',     'section' => 'distribution'],
    'dist_bloc4_texte'      => ['label' => 'Bloc 4 — Texte',                    'type' => 'textarea', 'section' => 'distribution'],
    'dist_bloc5_titre'      => ['label' => 'Bloc 5 — Titre',                    'type' => 'text',     'section' => 'distribution'],
    'dist_bloc5_texte'      => ['label' => 'Bloc 5 — Texte',                    'type' => 'textarea', 'section' => 'distribution'],
    'dist_bloc6_titre'      => ['label' => 'Bloc 6 — Titre',                    'type' => 'text',     'section' => 'distribution'],
    'dist_bloc6_texte'      => ['label' => 'Bloc 6 — Texte',                    'type' => 'textarea', 'section' => 'distribution'],
    'dist_metier1_titre'    => ['label' => 'Métier 1 — Titre',                  'type' => 'text',     'section' => 'distribution'],
    'dist_metier1_texte'    => ['label' => 'Métier 1 — Texte',                  'type' => 'textarea', 'section' => 'distribution'],
    'dist_metier2_titre'    => ['label' => 'Métier 2 — Titre',                  'type' => 'text',     'section' => 'distribution'],
    'dist_metier2_texte'    => ['label' => 'Métier 2 — Texte',                  'type' => 'textarea', 'section' => 'distribution'],
    'dist_metier3_titre'    => ['label' => 'Métier 3 — Titre',                  'type' => 'text',     'section' => 'distribution'],
    'dist_metier3_texte'    => ['label' => 'Métier 3 — Texte',                  'type' => 'textarea', 'section' => 'distribution'],
    'dist_metier4_titre'    => ['label' => 'Métier 4 — Titre',                  'type' => 'text',     'section' => 'distribution'],
    'dist_metier4_texte'    => ['label' => 'Métier 4 — Texte',                  'type' => 'textarea', 'section' => 'distribution'],
    'dist_cta_h2'           => ['label' => 'CTA — Titre',                       'type' => 'text',     'section' => 'distribution'],
    'dist_cta_texte'        => ['label' => 'CTA — Texte',                       'type' => 'textarea', 'section' => 'distribution'],

    /* -------- COMMERCIALISATION -------- */
    'com_hero_titre'        => ['label' => 'Hero — Titre',                      'type' => 'text',     'section' => 'commercialisation'],
    'com_hero_lead'         => ['label' => 'Hero — Phrase d\'accroche',         'type' => 'textarea', 'section' => 'commercialisation'],
    'com_intro_eyebrow'     => ['label' => 'Intro — Eyebrow',                   'type' => 'text',     'section' => 'commercialisation'],
    'com_intro_h2'          => ['label' => 'Intro — Titre de section',           'type' => 'text',     'section' => 'commercialisation'],
    'com_intro_p1'          => ['label' => 'Intro — Paragraphe 1',              'type' => 'textarea', 'section' => 'commercialisation'],
    'com_intro_p2'          => ['label' => 'Intro — Paragraphe 2',              'type' => 'textarea', 'section' => 'commercialisation'],
    'com_bloc1_titre'       => ['label' => 'Bloc 1 — Titre',                    'type' => 'text',     'section' => 'commercialisation'],
    'com_bloc1_texte'       => ['label' => 'Bloc 1 — Texte',                    'type' => 'textarea', 'section' => 'commercialisation'],
    'com_bloc2_titre'       => ['label' => 'Bloc 2 — Titre',                    'type' => 'text',     'section' => 'commercialisation'],
    'com_bloc2_texte'       => ['label' => 'Bloc 2 — Texte',                    'type' => 'textarea', 'section' => 'commercialisation'],
    'com_bloc3_titre'       => ['label' => 'Bloc 3 — Titre',                    'type' => 'text',     'section' => 'commercialisation'],
    'com_bloc3_texte'       => ['label' => 'Bloc 3 — Texte',                    'type' => 'textarea', 'section' => 'commercialisation'],
    'com_bloc4_titre'       => ['label' => 'Bloc 4 — Titre',                    'type' => 'text',     'section' => 'commercialisation'],
    'com_bloc4_texte'       => ['label' => 'Bloc 4 — Texte',                    'type' => 'textarea', 'section' => 'commercialisation'],
    'com_bloc5_titre'       => ['label' => 'Bloc 5 — Titre',                    'type' => 'text',     'section' => 'commercialisation'],
    'com_bloc5_texte'       => ['label' => 'Bloc 5 — Texte',                    'type' => 'textarea', 'section' => 'commercialisation'],
    'com_bloc6_titre'       => ['label' => 'Bloc 6 — Titre',                    'type' => 'text',     'section' => 'commercialisation'],
    'com_bloc6_texte'       => ['label' => 'Bloc 6 — Texte',                    'type' => 'textarea', 'section' => 'commercialisation'],
    'com_tarif1_titre'      => ['label' => 'Tarif 1 — Titre',                   'type' => 'text',     'section' => 'commercialisation'],
    'com_tarif1_texte'      => ['label' => 'Tarif 1 — Texte',                   'type' => 'textarea', 'section' => 'commercialisation'],
    'com_tarif2_titre'      => ['label' => 'Tarif 2 — Titre',                   'type' => 'text',     'section' => 'commercialisation'],
    'com_tarif2_texte'      => ['label' => 'Tarif 2 — Texte',                   'type' => 'textarea', 'section' => 'commercialisation'],
    'com_tarif3_titre'      => ['label' => 'Tarif 3 — Titre',                   'type' => 'text',     'section' => 'commercialisation'],
    'com_tarif3_texte'      => ['label' => 'Tarif 3 — Texte',                   'type' => 'textarea', 'section' => 'commercialisation'],
    'com_metier1_titre'     => ['label' => 'Métier 1 — Titre',                  'type' => 'text',     'section' => 'commercialisation'],
    'com_metier1_texte'     => ['label' => 'Métier 1 — Texte',                  'type' => 'textarea', 'section' => 'commercialisation'],
    'com_metier2_titre'     => ['label' => 'Métier 2 — Titre',                  'type' => 'text',     'section' => 'commercialisation'],
    'com_metier2_texte'     => ['label' => 'Métier 2 — Texte',                  'type' => 'textarea', 'section' => 'commercialisation'],
    'com_metier3_titre'     => ['label' => 'Métier 3 — Titre',                  'type' => 'text',     'section' => 'commercialisation'],
    'com_metier3_texte'     => ['label' => 'Métier 3 — Texte',                  'type' => 'textarea', 'section' => 'commercialisation'],
    'com_metier4_titre'     => ['label' => 'Métier 4 — Titre',                  'type' => 'text',     'section' => 'commercialisation'],
    'com_metier4_texte'     => ['label' => 'Métier 4 — Texte',                  'type' => 'textarea', 'section' => 'commercialisation'],
    'com_cta_h2'            => ['label' => 'CTA — Titre',                       'type' => 'text',     'section' => 'commercialisation'],
    'com_cta_texte'         => ['label' => 'CTA — Texte',                       'type' => 'textarea', 'section' => 'commercialisation'],
];

/* ------------------------------------------------------------------ */
/* Valeurs par défaut (textes initiaux des pages statiques)            */
/* ------------------------------------------------------------------ */
$defaults = [
    /* Production */
    'prod_hero_titre'     => "Production d'électricité",
    'prod_hero_lead'      => "L'ENERCA exploite un parc de production diversifié — hydroélectrique, solaire et thermique — pour alimenter la République centrafricaine en électricité.",
    'prod_intro_eyebrow'  => "Hydroélectricité, solaire & thermique",
    'prod_intro_h2'       => "Un parc de production diversifié",
    'prod_intro_p1'       => "L'ENERCA assure la production d'électricité à partir de trois sources complémentaires : l'hydroélectricité qui constitue la colonne vertébrale de l'offre, le solaire photovoltaïque en forte croissance, et la thermique pour garantir la continuité de service.",
    'prod_intro_p2'       => "Les équipes de production veillent 24h/24 à l'exploitation et à la maintenance des installations afin d'assurer une fourniture stable et fiable.",
    'prod_chiffres_titre' => "Chiffres clés — Production",
    'prod_chiffre_1'      => "💧 Boali I & II : principal complexe hydroélectrique du pays",
    'prod_chiffre_2'      => "☀️ Sakaï 1 : 15 MWc de capacité solaire installée",
    'prod_chiffre_3'      => "🔋 Danzi : 25 MWc avec stockage par batteries",
    'prod_chiffre_4'      => "🏭 Thermique Bangui : 10 MW de puissance installée",
    'prod_chiffre_5'      => "🎯 Sakaï 2 : objectif 60 MW à venir",
    'prod_bloc1_titre'    => "Complexe de Boali",
    'prod_bloc1_texte'    => "Le complexe hydroélectrique de Boali (Boali I, Boali II et Boali II bis) est la principale source d'électricité de la RCA. Il exploite les chutes de la rivière Mbali à environ 80 km de Bangui.",
    'prod_bloc2_titre'    => "Centrale solaire de Sakaï",
    'prod_bloc2_texte'    => "La centrale solaire de Sakaï (15 MWc) représente un tournant dans la diversification du mix énergétique centrafricain. Elle produit de l'énergie propre en journée et contribue à la réduction de la dépendance aux combustibles fossiles.",
    'prod_bloc3_titre'    => "Centrale solaire de Danzi",
    'prod_bloc3_texte'    => "La centrale de Danzi (25 MWc) se distingue par son système de stockage par batteries (BESS), permettant de restituer l'énergie solaire en soirée et de stabiliser le réseau.",
    'prod_bloc4_titre'    => "Centrale thermique de Bangui",
    'prod_bloc4_texte'    => "La centrale thermique de Bangui assure la fourniture d'appoint lors des périodes de faible hydraulicité ou d'entretien des centrales renouvelables. Ses groupes électrogènes garantissent la continuité de service.",
    'prod_bloc5_titre'    => "Ingénierie & maintenance",
    'prod_bloc5_texte'    => "Les équipes d'ingénierie de production assurent la maintenance préventive et curative de l'ensemble des installations, en collaboration avec les constructeurs et partenaires techniques internationaux.",
    'prod_bloc6_titre'    => "Dispatching & supervision",
    'prod_bloc6_texte'    => "Le centre de dispatching supervise en temps réel l'ensemble du parc de production, coordonne l'injection sur le réseau de transport et optimise la répartition des sources selon la demande.",
    'prod_metier1_titre'  => "Ingénieur en énergie",
    'prod_metier1_texte'  => "Conception, optimisation et supervision des installations de production d'électricité.",
    'prod_metier2_titre'  => "Technicien d'exploitation",
    'prod_metier2_texte'  => "Conduite des groupes de production, relevé des paramètres et maintenance de premier niveau.",
    'prod_metier3_titre'  => "Électromécanicien",
    'prod_metier3_texte'  => "Maintenance des turbines, alternateurs, transformateurs et équipements électromécaniques.",
    'prod_metier4_titre'  => "Hydrologue",
    'prod_metier4_texte'  => "Suivi des débits, prévision des apports en eau et optimisation de la production hydroélectrique.",
    'prod_cta_h2'         => "Intégrer le pôle production",
    'prod_cta_texte'      => "Vous êtes ingénieur, technicien ou électromécanicien ? L'ENERCA recrute régulièrement des profils techniques pour ses sites de production.",

    /* Transport */
    'trans_hero_titre'    => "Transport de l'électricité",
    'trans_hero_lead'     => "L'ENERCA achemine l'énergie électrique produite vers les zones de consommation grâce à un réseau de lignes haute tension et de postes de transformation.",
    'trans_intro_eyebrow' => "Des centrales aux zones de consommation",
    'trans_intro_h2'      => "Le réseau de transport haute tension",
    'trans_intro_p1'      => "Le transport de l'électricité est le maillon qui relie les sites de production aux réseaux de distribution locaux. L'ENERCA exploite et maintient les lignes haute tension ainsi que les postes de transformation qui jalonnent le territoire centrafricain.",
    'trans_intro_p2'      => "Les équipes réseau veillent en permanence à l'intégrité des ouvrages, à la fiabilité des liaisons et à la continuité de l'acheminement de l'énergie.",
    'trans_bloc1_titre'   => "Lignes haute tension",
    'trans_bloc1_texte'   => "Conception, construction et exploitation des lignes aériennes et souterraines qui transportent l'électricité depuis les centrales vers les postes sources.",
    'trans_bloc2_titre'   => "Postes de transformation",
    'trans_bloc2_texte'   => "Les postes de transformation abaissent la tension pour la rendre compatible avec les réseaux de distribution. Ils sont équipés de systèmes de protection et de télécontrôle.",
    'trans_bloc3_titre'   => "Dispatching & téléconduite",
    'trans_bloc3_texte'   => "Le centre de dispatching assure la supervision en temps réel du réseau de transport, la gestion des flux d'énergie et la coordination des manœuvres d'exploitation.",
    'trans_bloc4_titre'   => "Maintenance des ouvrages",
    'trans_bloc4_texte'   => "L'entretien préventif et curatif des lignes et postes garantit la fiabilité du réseau. Les équipes terrain interviennent sur les incidents et procèdent aux révisions périodiques.",
    'trans_bloc5_titre'   => "Études & développement réseau",
    'trans_bloc5_texte'   => "Les ingénieurs réseau planifient les extensions et renforcements du réseau de transport pour accompagner la croissance de la demande et l'intégration de nouvelles sources d'énergie.",
    'trans_bloc6_titre'   => "Protection & sécurité électrique",
    'trans_bloc6_texte'   => "Les relais de protection détectent et isolent automatiquement les défauts sur le réseau, limitant l'impact des incidents sur la fourniture d'électricité.",
    'trans_metier1_titre' => "Ingénieur réseau HT",
    'trans_metier1_texte' => "Conception, études et supervision des ouvrages de transport haute tension.",
    'trans_metier2_titre' => "Technicien de ligne",
    'trans_metier2_texte' => "Maintenance et dépannage des lignes aériennes et souterraines sur le terrain.",
    'trans_metier3_titre' => "Agent de dispatching",
    'trans_metier3_texte' => "Surveillance en temps réel du réseau et coordination des manœuvres d'exploitation.",
    'trans_metier4_titre' => "Ingénieur protection",
    'trans_metier4_texte' => "Réglage, test et maintenance des systèmes de protection du réseau électrique.",
    'trans_cta_h2'        => "Intégrer le pôle transport",
    'trans_cta_texte'     => "Ingénieurs réseaux, techniciens de ligne, agents de dispatching : l'ENERCA recrute des profils qualifiés pour renforcer ses équipes transport.",

    /* Distribution */
    'dist_hero_titre'     => "Distribution de l'électricité",
    'dist_hero_lead'      => "L'ENERCA livre l'électricité jusqu'aux foyers, commerces, entreprises et administrations à travers son réseau de distribution moyenne et basse tension.",
    'dist_intro_eyebrow'  => "L'électricité jusqu'aux foyers et entreprises",
    'dist_intro_h2'       => "Le réseau de distribution",
    'dist_intro_p1'       => "La distribution est le dernier maillon de la chaîne électrique avant le compteur du client. L'ENERCA exploite et développe les réseaux moyenne tension (MT) et basse tension (BT) qui desservent les principales zones urbaines et périurbaines du pays.",
    'dist_intro_p2'       => "Les équipes de distribution interviennent sur les raccordements, la maintenance du réseau et le dépannage rapide en cas d'incident pour garantir la continuité de la fourniture.",
    'dist_bloc1_titre'    => "Réseau moyenne tension",
    'dist_bloc1_texte'    => "Le réseau MT constitue l'ossature de la distribution. Il relie les postes sources aux postes de transformation MT/BT répartis dans les quartiers et zones desservies.",
    'dist_bloc2_titre'    => "Réseau basse tension",
    'dist_bloc2_texte'    => "Le réseau BT assure la desserte finale des clients. Il part des postes MT/BT pour alimenter directement les logements, commerces et petites entreprises.",
    'dist_bloc3_titre'    => "Postes MT/BT",
    'dist_bloc3_texte'    => "Les postes de distribution abaissent la tension pour la livraison aux clients finaux. Leur maintenance régulière est essentielle pour la qualité de la fourniture.",
    'dist_bloc4_titre'    => "Raccordements & branchements",
    'dist_bloc4_texte'    => "L'ENERCA réalise les branchements des nouveaux abonnés et gère les extensions de réseau nécessaires pour alimenter les zones en développement.",
    'dist_bloc5_titre'    => "Gestion des pannes",
    'dist_bloc5_texte'    => "Les équipes d'intervention rapide diagnostiquent et réparent les coupures sur le réseau de distribution dans les meilleurs délais pour minimiser la durée des interruptions.",
    'dist_bloc6_titre'    => "Métrologie & comptage",
    'dist_bloc6_texte'    => "La division métrologie assure la gestion du parc de compteurs, leur vérification, leur remplacement et le déploiement des compteurs à prépaiement.",
    'dist_metier1_titre'  => "Ingénieur distribution",
    'dist_metier1_texte'  => "Études, planification et supervision du réseau de distribution MT/BT.",
    'dist_metier2_titre'  => "Technicien réseau",
    'dist_metier2_texte'  => "Exploitation, maintenance et dépannage des ouvrages de distribution sur le terrain.",
    'dist_metier3_titre'  => "Monteur électricien",
    'dist_metier3_texte'  => "Réalisation des travaux de raccordement, pose de câbles et entretien du réseau BT.",
    'dist_metier4_titre'  => "Agent métrologie",
    'dist_metier4_texte'  => "Vérification, pose et maintenance des compteurs d'énergie chez les abonnés.",
    'dist_cta_h2'         => "Intégrer le pôle distribution",
    'dist_cta_texte'      => "Vous êtes technicien réseau, monteur ou ingénieur en génie électrique ? L'ENERCA cherche des profils de terrain et d'études pour développer son réseau de distribution.",

    /* Commercialisation */
    'com_hero_titre'      => "Commercialisation",
    'com_hero_lead'       => "L'ENERCA gère l'ensemble de la relation commerciale avec ses abonnés : souscription, facturation, prépaiement, recouvrement et traitement des réclamations.",
    'com_intro_eyebrow'   => "Abonnements, facturation et relation client",
    'com_intro_h2'        => "Au service des abonnés",
    'com_intro_p1'        => "Le pôle commercialisation est l'interface entre l'ENERCA et ses clients. Il couvre l'ensemble du cycle de vie d'un abonné : de la demande de branchement jusqu'au recouvrement des créances, en passant par la facturation mensuelle et la gestion des réclamations.",
    'com_intro_p2'        => "L'ENERCA modernise progressivement ses services avec le déploiement des compteurs à prépaiement et la digitalisation des procédures pour offrir une expérience client améliorée.",
    'com_bloc1_titre'     => "Gestion des abonnements",
    'com_bloc1_texte'     => "L'ENERCA gère les souscriptions de nouveaux abonnés, les modifications de contrat (changement de puissance, de tarif) et les résiliations.",
    'com_bloc2_titre'     => "Facturation",
    'com_bloc2_texte'     => "La division facturation assure le relevé des compteurs, le calcul de la consommation, l'application des tarifs en vigueur et l'édition des factures.",
    'com_bloc3_titre'     => "Recouvrement",
    'com_bloc3_texte'     => "Le recouvrement des créances est essentiel à l'équilibre financier de l'entreprise. Les agents de recouvrement gèrent les relances, les plans d'apurement et, si nécessaire, les coupures pour impayés.",
    'com_bloc4_titre'     => "Compteurs prépayés & digital",
    'com_bloc4_texte'     => "L'ENERCA déploie des compteurs à prépaiement (standard STS) permettant aux clients de recharger leur crédit d'énergie via mobile money ou points de vente agréés.",
    'com_bloc5_titre'     => "Agences clientèle",
    'com_bloc5_texte'     => "Les agences de l'ENERCA accueillent les clients pour toutes leurs démarches : souscription, réclamation, paiement de factures et renseignements tarifaires.",
    'com_bloc6_titre'     => "Études commerciales & statistiques",
    'com_bloc6_texte'     => "La division études commerciales analyse les données de consommation, suit les indicateurs clés (taux de recouvrement, taux de couverture) et produit les rapports de gestion.",
    'com_tarif1_titre'    => "Tarif domestique",
    'com_tarif1_texte'    => "Destiné aux ménages et aux petits consommateurs résidentiels. Ce tarif est progressif et tient compte du niveau de consommation mensuelle.",
    'com_tarif2_titre'    => "Tarif commercial & BT",
    'com_tarif2_texte'    => "Pour les commerces, artisans et entreprises raccordés en basse tension. Inclut une prime fixe et une part variable selon la consommation.",
    'com_tarif3_titre'    => "Tarif industriel MT",
    'com_tarif3_texte'    => "Réservé aux grands consommateurs raccordés en moyenne tension (industries, hôtels, administrations). Soumis à des contrats spécifiques.",
    'com_metier1_titre'   => "Chargé de clientèle",
    'com_metier1_texte'   => "Accueil, traitement des demandes et fidélisation des abonnés en agence.",
    'com_metier2_titre'   => "Agent de facturation",
    'com_metier2_texte'   => "Relevé des compteurs, calcul de la consommation et édition des factures.",
    'com_metier3_titre'   => "Agent de recouvrement",
    'com_metier3_texte'   => "Suivi des impayés, relances clients et gestion des plans d'apurement.",
    'com_metier4_titre'   => "Analyste commercial",
    'com_metier4_texte'   => "Analyse des données de vente, suivi des KPI et élaboration des rapports de gestion.",
    'com_cta_h2'          => "Gérez votre compte en ligne",
    'com_cta_texte'       => "Consultez vos factures, suivez votre consommation et signalez une panne depuis votre espace client personnel.",
];

$sections = [
    'production'       => ['label' => '⚡ Production',        'url' => '/pages/production.php'],
    'transport'        => ['label' => '🔌 Transport',         'url' => '/pages/transport.php'],
    'distribution'     => ['label' => '🏘️ Distribution',      'url' => '/pages/distribution.php'],
    'commercialisation'=> ['label' => '💳 Commercialisation', 'url' => '/pages/commercialisation.php'],
];

$succes = false;
$erreur = null;

/* ------------------------------------------------------------------ */
/* S'assurer que la table contenu_site existe                           */
/* ------------------------------------------------------------------ */
try {
    db()->exec("CREATE TABLE IF NOT EXISTS contenu_site (
        cle        VARCHAR(100) PRIMARY KEY,
        valeur     TEXT NOT NULL,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Throwable $e) {}

/* ------------------------------------------------------------------ */
/* SAUVEGARDE                                                            */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'sauvegarder') {
    csrf_verify();
    $sectionPost = $_POST['section_active'] ?? 'production';
    try {
        $stmt = db()->prepare(
            "INSERT INTO contenu_site (cle, valeur) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), updated_at = NOW()"
        );
        foreach ($blocs as $cle => $meta) {
            if ($meta['section'] === $sectionPost) {
                $stmt->execute([$cle, trim($_POST[$cle] ?? '')]);
            }
        }
        journaliser('contenu_metiers_modifie_' . $sectionPost, $adminCourant['id']);
        $succes = true;
    } catch (Throwable $e) {
        $erreur = "Enregistrement impossible : " . $e->getMessage();
    }
}

/* ------------------------------------------------------------------ */
/* Chargement des valeurs depuis la BDD                                 */
/* ------------------------------------------------------------------ */
$valeurs = $defaults;
try {
    $rows = db()->query("SELECT cle, valeur FROM contenu_site")->fetchAll();
    foreach ($rows as $r) {
        if (array_key_exists($r['cle'], $valeurs)) {
            $valeurs[$r['cle']] = $r['valeur'];
        }
    }
} catch (Throwable $e) {}

/* Après POST : afficher les valeurs saisies pour la section active */
$sectionActive = $_POST['section_active'] ?? ($_GET['section'] ?? 'production');
if (!isset($sections[$sectionActive])) $sectionActive = 'production';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($blocs as $cle => $meta) {
        if ($meta['section'] === $sectionActive) {
            $valeurs[$cle] = trim($_POST[$cle] ?? $valeurs[$cle]);
        }
    }
}

$pageTitle = "Contenu des pages métiers";
require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if ($succes): ?>
    <div class="alert alert-success">
        ✅ Contenu enregistré.
        <a href="<?= BASE_URL . e($sections[$sectionActive]['url']) ?>" target="_blank">Voir la page →</a>
    </div>
<?php endif; ?>
<?php if ($erreur): ?>
    <div class="alert alert-error">❌ <?= e($erreur) ?></div>
<?php endif; ?>

<div style="display:flex;gap:24px;align-items:flex-start;">

    <!-- ---- Onglets latéraux ---- -->
    <nav style="min-width:210px;display:flex;flex-direction:column;gap:4px;flex-shrink:0;">
        <?php foreach ($sections as $sk => $sl): ?>
            <a href="?section=<?= $sk ?>"
               style="padding:10px 14px;border-radius:var(--radius-sm);font-size:.88rem;
                      font-weight:<?= $sectionActive===$sk?'600':'400' ?>;
                      background:<?= $sectionActive===$sk?'var(--blue-700)':'var(--white)' ?>;
                      color:<?= $sectionActive===$sk?'#fff':'var(--text-main)' ?>;
                      border:1px solid <?= $sectionActive===$sk?'var(--blue-700)':'var(--border)' ?>;
                      text-decoration:none;display:flex;align-items:center;gap:8px;">
                <?= $sl['label'] ?>
            </a>
        <?php endforeach; ?>
        <hr style="margin:8px 0;border:none;border-top:1px solid var(--border);">
        <a href="<?= BASE_URL . e($sections[$sectionActive]['url']) ?>" target="_blank"
           style="padding:9px 14px;border-radius:var(--radius-sm);font-size:.82rem;
                  color:var(--blue-600);border:1px solid var(--border);
                  background:var(--white);text-decoration:none;">
            🌐 Voir la page
        </a>
        <a href="<?= BASE_URL ?>/pages/metiers.php" target="_blank"
           style="padding:9px 14px;border-radius:var(--radius-sm);font-size:.82rem;
                  color:var(--gray-500);border:1px solid var(--border);
                  background:var(--white);text-decoration:none;">
            ← Page nos métiers
        </a>
    </nav>

    <!-- ---- Formulaire ---- -->
    <div class="admin-panel" style="flex:1;min-width:0;">
        <div class="admin-panel-head">
            <h3 style="margin:0;"><?= $sections[$sectionActive]['label'] ?></h3>
            <span style="font-size:.8rem;color:var(--text-muted);">
                Section <code><?= e($sectionActive) ?></code>
            </span>
        </div>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="form_action"    value="sauvegarder">
            <input type="hidden" name="section_active" value="<?= e($sectionActive) ?>">

            <?php
            /* Regrouper les blocs de la section active par groupe visuel */
            $groupes = [];
            foreach ($blocs as $cle => $meta) {
                if ($meta['section'] !== $sectionActive) continue;
                // Extraire le groupe à partir du label (avant " — ")
                $groupe = explode(' — ', $meta['label'])[0];
                $groupes[$groupe][] = ['cle' => $cle, 'meta' => $meta];
            }
            ?>

            <?php foreach ($groupes as $nomGroupe => $champs): ?>
                <fieldset style="border:1px solid var(--border);border-radius:var(--radius-md);padding:16px 20px;margin-bottom:20px;">
                    <legend style="font-size:.82rem;font-weight:600;color:var(--blue-700);
                                   padding:0 6px;letter-spacing:.04em;text-transform:uppercase;">
                        <?= e($nomGroupe) ?>
                    </legend>

                    <?php foreach ($champs as $ch):
                        $cle  = $ch['cle'];
                        $meta = $ch['meta'];
                        $val  = $valeurs[$cle] ?? '';
                    ?>
                        <div class="form-group">
                            <label style="font-size:.88rem;font-weight:500;color:var(--text-main);">
                                <?= e($meta['label']) ?>
                            </label>
                            <?php if ($meta['type'] === 'textarea'): ?>
                                <textarea name="<?= e($cle) ?>" class="form-control"
                                          rows="4"><?= e($val) ?></textarea>
                            <?php else: ?>
                                <input type="text" name="<?= e($cle) ?>" class="form-control"
                                       value="<?= e($val) ?>">
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>

            <div class="flex gap-8" style="margin-top:4px;position:sticky;bottom:16px;">
                <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
                <a href="<?= BASE_URL . e($sections[$sectionActive]['url']) ?>"
                   target="_blank" class="btn btn-ghost">👁 Aperçu</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
