CREATE TABLE IF NOT EXISTS projects (
    id SERIAL PRIMARY KEY,
    slug VARCHAR(120) UNIQUE NOT NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    problem TEXT NOT NULL DEFAULT '',
    solution TEXT NOT NULL DEFAULT '',
    stack VARCHAR(255) NOT NULL DEFAULT '',
    screenshot_path VARCHAR(255) DEFAULT NULL,
    demo_url VARCHAR(500) DEFAULT NULL,
    demo_notice VARCHAR(255) DEFAULT NULL,
    github_url VARCHAR(500) DEFAULT NULL,
    doc_url VARCHAR(500) DEFAULT NULL,
    is_featured BOOLEAN NOT NULL DEFAULT FALSE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    sort_order INTEGER NOT NULL DEFAULT 100,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

INSERT INTO projects (
    slug, title, description, problem, solution, stack,
    demo_url, demo_notice, github_url, doc_url,
    is_featured, is_active, sort_order
) VALUES
(
    'snack-traiteur-ptit-payet',
    'Snack Traiteur (« P''tit Payet »)',
    'Application web complète de gestion et de commande pour un snack traiteur.',
    'Centraliser la présentation de la carte et la gestion des commandes dans une application web claire et maintenable.',
    'Développement d''une application web sous CakePHP adossée à une base de données PostgreSQL, hébergée sur mon serveur personnel Debian avec Docker et Tailscale.',
    'CakePHP, PostgreSQL, Docker, Debian, Tailscale',
    'https://serverpc.tail8b1aa1.ts.net',
    'Projet de démonstration, pas un commerce réel.',
    NULL,
    NULL,
    TRUE,
    TRUE,
    1
),
(
    'waouf-co',
    'WAOUF-CO',
    'Application web développée avec Symfony et MariaDB.',
    'Concevoir une application web structurée et évolutive respectant une architecture MVC moderne.',
    'Mise en place d''une application Symfony connectée à MariaDB, déployée et accessible via mon serveur personnel Debian avec Docker et Tailscale.',
    'Symfony, MariaDB, Docker, Debian, Tailscale',
    'https://serverpc.tail8b1aa1.ts.net:8443',
    NULL,
    NULL,
    NULL,
    TRUE,
    TRUE,
    2
),
(
    'blog-app',
    'Blog App',
    'Application de blog avec gestion des articles, des utilisateurs et des commentaires.',
    'Mettre en pratique la création d''une application web dynamique complète côté front-end et back-end.',
    'Développement d''un CRUD complet avec gestion des utilisateurs, commentaires, authentification et interface responsive.',
    'PHP, HTML/CSS, JavaScript',
    NULL,
    NULL,
    NULL,
    'assets/documents/blog.pdf',
    FALSE,
    TRUE,
    10
),
(
    'projet-m2l',
    'Projet M2L',
    'Installation et configuration de PostgreSQL et pgAdmin 4 pour un projet de gestion.',
    'Disposer d''une base de données relationnelle fiable et administrable pour répondre aux besoins du projet M2L.',
    'Installation de PostgreSQL, configuration de pgAdmin 4 et structuration du schéma relationnel.',
    'PostgreSQL, pgAdmin 4, SQL',
    NULL,
    NULL,
    NULL,
    NULL,
    FALSE,
    TRUE,
    20
),
(
    'vm-windows-11',
    'Machine virtuelle Windows 11',
    'Création d''un environnement virtuel Windows 11 prêt à l''emploi pour les travaux pratiques.',
    'Disposer d''un environnement de test Windows 11 isolé et réutilisable rapidement.',
    'Configuration du matériel virtuel, installation complète de Windows 11 et préparation d''un modèle de machine virtuelle.',
    'Virtualisation, Windows 11',
    NULL,
    NULL,
    NULL,
    'assets/documents/w11.pdf',
    FALSE,
    TRUE,
    30
),
(
    'installation-linux-debian',
    'Installation Linux Debian',
    'Installation et paramétrage de Debian Linux sur machine virtuelle.',
    'Préparer un environnement serveur Linux stable pour le développement et les tests.',
    'Configuration de la VM à partir de l''ISO Debian, installation du système et paramétrage initial.',
    'Debian, Linux, Virtualisation',
    NULL,
    NULL,
    NULL,
    'assets/documents/Debian.pdf',
    FALSE,
    TRUE,
    40
),
(
    'microprojet',
    'microProjet',
    'Projet réalisé dans le cadre de la formation avec documentation technique détaillée.',
    'Structurer la démarche de conception, de réalisation et de documentation d''un livrable informatique.',
    'Analyse du besoin, mise en œuvre technique et rédaction de la documentation associée.',
    'Développement, Documentation technique',
    NULL,
    NULL,
    NULL,
    'assets/documents/APs5.pdf',
    FALSE,
    TRUE,
    50
)
ON CONFLICT (slug) DO NOTHING;

CREATE TABLE IF NOT EXISTS resume_profile (
    id SMALLINT PRIMARY KEY DEFAULT 1 CHECK (id = 1),
    target_title VARCHAR(255) NOT NULL,
    summary TEXT NOT NULL DEFAULT '',
    location_zone VARCHAR(180) NOT NULL DEFAULT '',
    mobility VARCHAR(180) NOT NULL DEFAULT '',
    english_level VARCHAR(120) NOT NULL DEFAULT '',
    public_email VARCHAR(180) DEFAULT NULL,
    public_phone VARCHAR(60) DEFAULT NULL,
    skills TEXT NOT NULL DEFAULT '',
    education TEXT NOT NULL DEFAULT '',
    experiences TEXT NOT NULL DEFAULT '',
    certifications TEXT NOT NULL DEFAULT '',
    cv_pdf_path VARCHAR(255) DEFAULT NULL,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

INSERT INTO resume_profile (
    id, target_title, summary, location_zone, mobility, english_level,
    public_email, public_phone, skills, education, experiences, certifications
) VALUES (
    1,
    'Recherche d''entreprise pour une alternance Concepteur Développeur d''Applications (Bac+4, Expernet)',
    'Diplômé BTS SIO option SLAM, accepté en Bac+4 Concepteur Développeur d''Applications (Expernet). Je recherche une alternance pour approfondir la conception logicielle, l''architecture applicative et le déploiement de solutions fiables.',
    'Sainte-Anne à Saint-Paul, La Réunion',
    'Permis B et véhiculé',
    'Anglais B2 (stage Erasmus+ aux Pays-Bas)',
    NULL,
    NULL,
    'PHP, CakePHP, Symfony, PostgreSQL, MariaDB, MySQL, JavaScript, HTML / CSS, Python, PowerShell, Git, Docker, Debian, Tailscale',
    E'Bac+4 Concepteur Développeur d''Applications (CDA) | 2026 | Expernet — Accepté en formation (recherche d''alternance) | \nBTS SIO – SLAM (BAC +2) | 2024 – 2026 | Lycée Nelson Mandela | Services Informatiques aux Organisations, spécialité Solutions Logicielles et Applications Métier.\nLicence Informatique (L1) | 2023 – 2024 | Université de La Réunion | \nBAC Général | 2020 – 2023 | Lycée Marie Curie, Sainte-Anne | \nDiplôme National du Brevet | 2016 – 2020 | Collège Bassin Bleu, Sainte-Anne | Mention très bien.',
    E'Stage BTS SIO – Deuxième Année (Erasmus+) | 2026 | telecombinatie wassenaar — Wassenaar, Pays-Bas | Réparation de téléphones en suivant des tutoriels vidéo et des guides techniques pour diagnostiquer et résoudre des pannes matérielles et logicielles.\nStage BTS SIO – Première Année | 2025 | Équipe Helpdesk – Groupe Mauvilac, Le Port | Développement d''une solution d''automatisation pour le traitement des licences Microsoft 365 (1 394 utilisateurs répartis sur 12 sociétés du groupe).\nStage d''observation | 2019 | Équipe Informatique – Groupe Mauvilac, Le Port | Observation des pratiques informatiques en environnement professionnel.',
    E'Cisco : Les bases du matériel informatique\nCisco : Introduction à la cybersécurité\nCisco : IT Essentials 8\nCisco : Support et sécurité des réseaux'
)
ON CONFLICT (id) DO NOTHING;

CREATE TABLE IF NOT EXISTS contact_messages (
    id SERIAL PRIMARY KEY,
    sender_name VARCHAR(120) NOT NULL,
    company VARCHAR(160) DEFAULT NULL,
    sender_email VARCHAR(180) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    ip_address VARCHAR(45) NOT NULL DEFAULT '',
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id SERIAL PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL DEFAULT '',
    username VARCHAR(120) NOT NULL DEFAULT '',
    succeeded BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_login_attempts_ip_created ON login_attempts (ip_address, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_login_attempts_user_created ON login_attempts (username, created_at DESC);

CREATE TABLE IF NOT EXISTS about_profile (
    id SMALLINT PRIMARY KEY DEFAULT 1 CHECK (id = 1),
    page_title VARCHAR(180) NOT NULL,
    intro TEXT NOT NULL DEFAULT '',
    bio TEXT NOT NULL DEFAULT '',
    journey TEXT NOT NULL DEFAULT '',
    values_text TEXT NOT NULL DEFAULT '',
    interests TEXT NOT NULL DEFAULT '',
    photo_path VARCHAR(255) DEFAULT NULL,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

INSERT INTO about_profile (
    id, page_title, intro, bio, journey, values_text, interests, photo_path
) VALUES (
    1,
    'À propos',
    'Développeur diplômé BTS SIO option SLAM, accepté en Bac+4 Concepteur Développeur d''Applications (Expernet), à la recherche d''une alternance.',
    E'Passionné par le développement web (PHP, Symfony, CakePHP) et la conception d''applications métier adossées à des bases de données relationnelles.\n\nJ''héberge et j''administre également mes projets sur mon serveur personnel Debian avec Docker et Tailscale.',
    E'Titulaire du BTS SIO option SLAM et accepté en Bac+4 Concepteur Développeur d''Applications (Expernet), je souhaite mettre mes compétences techniques au service d''une entreprise en alternance.\n\nLors de mon stage au Groupe Mauvilac, j''ai conçu une solution d''automatisation pour le traitement des licences Microsoft 365 concernant 1 394 utilisateurs répartis sur 12 sociétés du groupe.\n\nJ''ai également effectué un stage Erasmus+ aux Pays-Bas (telecombinatie wassenaar), qui m''a permis de pratiquer l''anglais en contexte professionnel (niveau B2) et de renforcer mon autonomie technique.',
    E'Rigueur dans la conception et la sécurisation du code\nDocumentation claire et maintenance facilitée\nApproche pragmatique orientée besoin métier\nTravail collaboratif et amélioration continue',
    E'Développement web back-end (PHP, Symfony, CakePHP)\nBases de données relationnelles (PostgreSQL, MariaDB, MySQL)\nDéploiement Linux, conteneurisation Docker et auto-hébergement Debian\nAutomatisation et qualité logicielle',
    NULL
)
ON CONFLICT (id) DO NOTHING;
