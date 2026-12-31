<?php

declare(strict_types=1);

const PROJECT_UPLOAD_DIR = __DIR__ . '/../uploads/projects';
const PROJECT_UPLOAD_MAX_BYTES = 4 * 1024 * 1024; // 4 Mo
const PROJECT_ALLOWED_MIMES = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

function handle_screenshot_upload(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Erreur lors du transfert de l’image.'];
    }

    if (!isset($file['size']) || (int) $file['size'] <= 0 || (int) $file['size'] > PROJECT_UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'path' => null, 'error' => 'L’image dépasse la taille maximale autorisée (4 Mo).'];
    }

    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'path' => null, 'error' => 'Fichier uploadé invalide.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!is_string($mime) || !array_key_exists($mime, PROJECT_ALLOWED_MIMES)) {
        return ['ok' => false, 'path' => null, 'error' => 'Format non autorisé. Seules les images JPG, PNG et WebP sont acceptées.'];
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false || $imageInfo[0] <= 0 || $imageInfo[1] <= 0) {
        return ['ok' => false, 'path' => null, 'error' => 'Le fichier ne correspond pas à une image valide.'];
    }

    if (!is_dir(PROJECT_UPLOAD_DIR) && !mkdir(PROJECT_UPLOAD_DIR, 0755, true)) {
        return ['ok' => false, 'path' => null, 'error' => 'Impossible de créer le dossier de destination.'];
    }

    $ext = PROJECT_ALLOWED_MIMES[$mime];
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = PROJECT_UPLOAD_DIR . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'path' => null, 'error' => 'Impossible d’enregistrer la capture d’écran.'];
    }

    return ['ok' => true, 'path' => 'uploads/projects/' . $filename, 'error' => null];
}

function delete_screenshot_file(?string $relativePath): void
{
    if ($relativePath === null || !str_starts_with($relativePath, 'uploads/projects/')) {
        return;
    }

    $filename = basename($relativePath);
    $realDir = realpath(PROJECT_UPLOAD_DIR);
    if ($realDir === false) {
        return;
    }

    $target = realpath($realDir . DIRECTORY_SEPARATOR . $filename);
    if ($target !== false && str_starts_with($target, $realDir . DIRECTORY_SEPARATOR) && is_file($target)) {
        @unlink($target);
    }
}

const CV_UPLOAD_DIR = __DIR__ . '/../uploads/cv';
const CV_UPLOAD_MAX_BYTES = 8 * 1024 * 1024; // 8 Mo

function handle_cv_pdf_upload(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Erreur lors du transfert du CV PDF.'];
    }

    if (!isset($file['size']) || (int) $file['size'] <= 0 || (int) $file['size'] > CV_UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'path' => null, 'error' => 'Le CV PDF dépasse la taille maximale autorisée (8 Mo).'];
    }

    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'path' => null, 'error' => 'Fichier uploadé invalide.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if ($mime !== 'application/pdf') {
        return ['ok' => false, 'path' => null, 'error' => 'Format non autorisé. Seuls les fichiers PDF réels sont acceptés.'];
    }

    $fh = @fopen($file['tmp_name'], 'rb');
    if ($fh === false) {
        return ['ok' => false, 'path' => null, 'error' => 'Impossible de lire le fichier téléversé.'];
    }
    $header = fread($fh, 5);
    fclose($fh);
    if ($header !== '%PDF-') {
        return ['ok' => false, 'path' => null, 'error' => 'Le fichier ne correspond pas à un document PDF valide.'];
    }

    if (!is_dir(CV_UPLOAD_DIR) && !mkdir(CV_UPLOAD_DIR, 0755, true)) {
        return ['ok' => false, 'path' => null, 'error' => 'Impossible de créer le dossier de destination du CV.'];
    }

    $filename = 'cv-' . bin2hex(random_bytes(16)) . '.pdf';
    $destination = CV_UPLOAD_DIR . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'path' => null, 'error' => 'Impossible d’enregistrer le CV PDF.'];
    }

    return ['ok' => true, 'path' => 'uploads/cv/' . $filename, 'error' => null];
}

function delete_cv_pdf_file(?string $relativePath): void
{
    if ($relativePath === null || !str_starts_with($relativePath, 'uploads/cv/')) {
        return;
    }

    $filename = basename($relativePath);
    $realDir = realpath(CV_UPLOAD_DIR);
    if ($realDir === false) {
        return;
    }

    $target = realpath($realDir . DIRECTORY_SEPARATOR . $filename);
    if ($target !== false && str_starts_with($target, $realDir . DIRECTORY_SEPARATOR) && is_file($target)) {
        @unlink($target);
    }
}

const PROFILE_UPLOAD_DIR = __DIR__ . '/../uploads/profile';
const PROFILE_UPLOAD_MAX_BYTES = 4 * 1024 * 1024; // 4 Mo

function handle_profile_photo_upload(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Erreur lors du transfert de la photo de profil.'];
    }

    if (!isset($file['size']) || (int) $file['size'] <= 0 || (int) $file['size'] > PROFILE_UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'path' => null, 'error' => 'La photo dépasse la taille maximale autorisée (4 Mo).'];
    }

    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'path' => null, 'error' => 'Fichier uploadé invalide.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!is_string($mime) || !array_key_exists($mime, PROJECT_ALLOWED_MIMES)) {
        return ['ok' => false, 'path' => null, 'error' => 'Format non autorisé. Seules les images JPG, PNG et WebP sont acceptées.'];
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false || $imageInfo[0] <= 0 || $imageInfo[1] <= 0) {
        return ['ok' => false, 'path' => null, 'error' => 'Le fichier ne correspond pas à une image valide.'];
    }

    if (!is_dir(PROFILE_UPLOAD_DIR) && !mkdir(PROFILE_UPLOAD_DIR, 0755, true)) {
        return ['ok' => false, 'path' => null, 'error' => 'Impossible de créer le dossier de destination.'];
    }

    $ext = PROJECT_ALLOWED_MIMES[$mime];
    $filename = 'profile-' . bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = PROFILE_UPLOAD_DIR . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'path' => null, 'error' => 'Impossible d’enregistrer la photo de profil.'];
    }

    return ['ok' => true, 'path' => 'uploads/profile/' . $filename, 'error' => null];
}

function delete_profile_photo_file(?string $relativePath): void
{
    if ($relativePath === null || !str_starts_with($relativePath, 'uploads/profile/')) {
        return;
    }

    $filename = basename($relativePath);
    $realDir = realpath(PROFILE_UPLOAD_DIR);
    if ($realDir === false) {
        return;
    }

    $target = realpath($realDir . DIRECTORY_SEPARATOR . $filename);
    if ($target !== false && str_starts_with($target, $realDir . DIRECTORY_SEPARATOR) && is_file($target)) {
        @unlink($target);
    }
}
