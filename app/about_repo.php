<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/bootstrap.php';

function default_about_data(): array
{
    return [
        'page_title' => 'À propos',
        'intro' => "Développeur diplômé BTS SIO option SLAM, accepté en Bac+4 Concepteur Développeur d'Applications (Expernet), à la recherche d'une alternance.",
        'bio' => "Passionné par le développement web (PHP, Symfony, CakePHP) et la conception d'applications métier adossées à des bases de données relationnelles.\n\nJ'héberge et j'administre également mes projets sur mon serveur personnel Debian avec Docker et Tailscale.",
        'journey' => "Titulaire du BTS SIO option SLAM et accepté en Bac+4 Concepteur Développeur d'Applications (Expernet), je souhaite mettre mes compétences techniques au service d'une entreprise en alternance.\n\nLors de mon stage au Groupe Mauvilac, j'ai conçu une solution d'automatisation pour le traitement des licences Microsoft 365 concernant 1 394 utilisateurs répartis sur 12 sociétés du groupe.\n\nJ'ai également effectué un stage Erasmus+ aux Pays-Bas (telecombinatie wassenaar), qui m'a permis de pratiquer l'anglais en contexte professionnel (niveau B2) et de renforcer mon autonomie technique.",
        'values_text' => implode("\n", [
            'Rigueur dans la conception et la sécurisation du code',
            'Documentation claire et maintenance facilitée',
            'Approche pragmatique orientée besoin métier',
            'Travail collaboratif et amélioration continue',
        ]),
        'interests' => implode("\n", [
            'Développement web back-end (PHP, Symfony, CakePHP)',
            'Bases de données relationnelles (PostgreSQL, MariaDB, MySQL)',
            'Déploiement Linux, conteneurisation Docker et auto-hébergement Debian',
            'Automatisation et qualité logicielle',
        ]),
        'photo_path' => null,
    ];
}

function ensure_about_table(): void
{
    $pdo = get_pdo();
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS about_profile (
            id SMALLINT PRIMARY KEY DEFAULT 1 CHECK (id = 1),
            page_title VARCHAR(180) NOT NULL,
            intro TEXT NOT NULL DEFAULT \'\',
            bio TEXT NOT NULL DEFAULT \'\',
            journey TEXT NOT NULL DEFAULT \'\',
            values_text TEXT NOT NULL DEFAULT \'\',
            interests TEXT NOT NULL DEFAULT \'\',
            photo_path VARCHAR(255) DEFAULT NULL,
            updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
        )'
    );

    $check = $pdo->query('SELECT COUNT(*) FROM about_profile WHERE id = 1');
    if ((int) $check->fetchColumn() === 0) {
        $defaults = default_about_data();
        $stmt = $pdo->prepare(
            'INSERT INTO about_profile (
                id, page_title, intro, bio, journey, values_text, interests, photo_path
            ) VALUES (
                1, :page_title, :intro, :bio, :journey, :values_text, :interests, :photo_path
            )
            ON CONFLICT (id) DO NOTHING'
        );
        $stmt->execute([
            ':page_title' => $defaults['page_title'],
            ':intro' => $defaults['intro'],
            ':bio' => $defaults['bio'],
            ':journey' => $defaults['journey'],
            ':values_text' => $defaults['values_text'],
            ':interests' => $defaults['interests'],
            ':photo_path' => $defaults['photo_path'],
        ]);
    }
}

function get_about_profile(): array
{
    ensure_about_table();
    $stmt = get_pdo()->prepare(
        'SELECT page_title, intro, bio, journey, values_text, interests, photo_path, updated_at
         FROM about_profile
         WHERE id = 1'
    );
    $stmt->execute();
    $row = $stmt->fetch();
    return $row !== false ? $row : default_about_data();
}

function update_about_profile(array $data): void
{
    ensure_about_table();
    $stmt = get_pdo()->prepare(
        'UPDATE about_profile
         SET page_title = :page_title,
             intro = :intro,
             bio = :bio,
             journey = :journey,
             values_text = :values_text,
             interests = :interests,
             photo_path = :photo_path,
             updated_at = NOW()
         WHERE id = 1'
    );
    $stmt->execute([
        ':page_title' => $data['page_title'],
        ':intro' => $data['intro'],
        ':bio' => $data['bio'],
        ':journey' => $data['journey'],
        ':values_text' => $data['values_text'],
        ':interests' => $data['interests'],
        ':photo_path' => $data['photo_path'],
    ]);
}

function valid_profile_photo_url(?string $path): ?string
{
    $safe = sanitize_url($path, true);
    if ($safe === null || !str_starts_with($safe, 'uploads/profile/')) {
        return null;
    }
    $fullPath = __DIR__ . '/../' . $safe;
    if (!is_file($fullPath)) {
        return null;
    }
    return $safe;
}
