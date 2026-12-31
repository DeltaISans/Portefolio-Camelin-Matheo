<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/bootstrap.php';

function default_resume_data(): array
{
    return [
        'target_title' => "Recherche d'entreprise pour une alternance Concepteur Développeur d'Applications (Bac+4, Expernet)",
        'summary' => "Diplômé BTS SIO option SLAM, accepté en Bac+4 Concepteur Développeur d'Applications (Expernet). Je recherche une alternance pour approfondir la conception logicielle, l'architecture applicative et le déploiement de solutions fiables.",
        'location_zone' => 'Sainte-Anne à Saint-Paul, La Réunion',
        'mobility' => 'Permis B et véhiculé',
        'english_level' => 'Anglais B2 (stage Erasmus+ aux Pays-Bas)',
        'public_email' => null,
        'public_phone' => null,
        'skills' => 'PHP, CakePHP, Symfony, PostgreSQL, MariaDB, MySQL, JavaScript, HTML / CSS, Python, PowerShell, Git, Docker, Debian, Tailscale',
        'education' => implode("\n", [
            "Bac+4 Concepteur Développeur d'Applications (CDA) | 2026 | Expernet — Accepté en formation (recherche d'alternance) | ",
            'BTS SIO – SLAM (BAC +2) | 2024 – 2026 | Lycée Nelson Mandela | Services Informatiques aux Organisations, spécialité Solutions Logicielles et Applications Métier.',
            'Licence Informatique (L1) | 2023 – 2024 | Université de La Réunion | ',
            'BAC Général | 2020 – 2023 | Lycée Marie Curie, Sainte-Anne | ',
            'Diplôme National du Brevet | 2016 – 2020 | Collège Bassin Bleu, Sainte-Anne | Mention très bien.',
        ]),
        'experiences' => implode("\n", [
            'Stage BTS SIO – Deuxième Année (Erasmus+) | 2026 | telecombinatie wassenaar — Wassenaar, Pays-Bas | Réparation de téléphones en suivant des tutoriels vidéo et des guides techniques pour diagnostiquer et résoudre des pannes matérielles et logicielles.',
            "Stage BTS SIO – Première Année | 2025 | Équipe Helpdesk – Groupe Mauvilac, Le Port | Développement d'une solution d'automatisation pour le traitement des licences Microsoft 365 (1 394 utilisateurs répartis sur 12 sociétés du groupe).",
            "Stage d'observation | 2019 | Équipe Informatique – Groupe Mauvilac, Le Port | Observation des pratiques informatiques en environnement professionnel.",
        ]),
        'certifications' => implode("\n", [
            'Cisco : Les bases du matériel informatique',
            'Cisco : Introduction à la cybersécurité',
            'Cisco : IT Essentials 8',
            'Cisco : Support et sécurité des réseaux',
        ]),
        'cv_pdf_path' => null,
    ];
}

function ensure_resume_table(): void
{
    $pdo = get_pdo();
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS resume_profile (
            id SMALLINT PRIMARY KEY DEFAULT 1 CHECK (id = 1),
            target_title VARCHAR(255) NOT NULL,
            summary TEXT NOT NULL DEFAULT \'\',
            location_zone VARCHAR(180) NOT NULL DEFAULT \'\',
            mobility VARCHAR(180) NOT NULL DEFAULT \'\',
            english_level VARCHAR(120) NOT NULL DEFAULT \'\',
            public_email VARCHAR(180) DEFAULT NULL,
            public_phone VARCHAR(60) DEFAULT NULL,
            skills TEXT NOT NULL DEFAULT \'\',
            education TEXT NOT NULL DEFAULT \'\',
            experiences TEXT NOT NULL DEFAULT \'\',
            certifications TEXT NOT NULL DEFAULT \'\',
            cv_pdf_path VARCHAR(255) DEFAULT NULL,
            updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
        )'
    );

    $check = $pdo->query('SELECT COUNT(*) FROM resume_profile WHERE id = 1');
    if ((int) $check->fetchColumn() === 0) {
        $defaults = default_resume_data();
        $stmt = $pdo->prepare(
            'INSERT INTO resume_profile (
                id, target_title, summary, location_zone, mobility, english_level,
                public_email, public_phone, skills, education, experiences, certifications, cv_pdf_path
            ) VALUES (
                1, :target_title, :summary, :location_zone, :mobility, :english_level,
                :public_email, :public_phone, :skills, :education, :experiences, :certifications, :cv_pdf_path
            )
            ON CONFLICT (id) DO NOTHING'
        );
        $stmt->execute([
            ':target_title' => $defaults['target_title'],
            ':summary' => $defaults['summary'],
            ':location_zone' => $defaults['location_zone'],
            ':mobility' => $defaults['mobility'],
            ':english_level' => $defaults['english_level'],
            ':public_email' => $defaults['public_email'],
            ':public_phone' => $defaults['public_phone'],
            ':skills' => $defaults['skills'],
            ':education' => $defaults['education'],
            ':experiences' => $defaults['experiences'],
            ':certifications' => $defaults['certifications'],
            ':cv_pdf_path' => $defaults['cv_pdf_path'],
        ]);
    }
}

function get_resume_profile(): array
{
    ensure_resume_table();
    $stmt = get_pdo()->prepare(
        'SELECT target_title, summary, location_zone, mobility, english_level,
                public_email, public_phone, skills, education, experiences,
                certifications, cv_pdf_path, updated_at
         FROM resume_profile
         WHERE id = 1'
    );
    $stmt->execute();
    $row = $stmt->fetch();
    return $row !== false ? $row : default_resume_data();
}

function update_resume_profile(array $data): void
{
    ensure_resume_table();
    $stmt = get_pdo()->prepare(
        'UPDATE resume_profile
         SET target_title = :target_title,
             summary = :summary,
             location_zone = :location_zone,
             mobility = :mobility,
             english_level = :english_level,
             public_email = :public_email,
             public_phone = :public_phone,
             skills = :skills,
             education = :education,
             experiences = :experiences,
             certifications = :certifications,
             cv_pdf_path = :cv_pdf_path,
             updated_at = NOW()
         WHERE id = 1'
    );
    $stmt->execute([
        ':target_title' => $data['target_title'],
        ':summary' => $data['summary'],
        ':location_zone' => $data['location_zone'],
        ':mobility' => $data['mobility'],
        ':english_level' => $data['english_level'],
        ':public_email' => $data['public_email'],
        ':public_phone' => $data['public_phone'],
        ':skills' => $data['skills'],
        ':education' => $data['education'],
        ':experiences' => $data['experiences'],
        ':certifications' => $data['certifications'],
        ':cv_pdf_path' => $data['cv_pdf_path'],
    ]);
}

function parse_timeline_lines(string $text): array
{
    $items = [];
    $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $parts = array_map('trim', explode('|', $line, 4));
        $items[] = [
            'title' => $parts[0] ?? '',
            'date' => $parts[1] ?? '',
            'subtitle' => $parts[2] ?? '',
            'description' => $parts[3] ?? '',
        ];
    }
    return $items;
}

function parse_simple_lines(string $text): array
{
    $items = [];
    $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line !== '') {
            $items[] = $line;
        }
    }
    return $items;
}

function valid_cv_pdf_url(?string $path): ?string
{
    $safe = sanitize_url($path, true);
    if ($safe === null || !str_starts_with($safe, 'uploads/cv/')) {
        return null;
    }
    $fullPath = __DIR__ . '/../' . $safe;
    if (!is_file($fullPath)) {
        return null;
    }
    return $safe;
}
