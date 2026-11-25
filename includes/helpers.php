<?php
/**
 * Shared helpers — escaping, flash messages, redirects, formatting.
 */

/**
 * Escape a value for safe HTML output.
 */
function e(mixed $value): string
{
    if ($value === null) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirect to a URL and stop execution.
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Read or write a one-shot flash message.
 */
function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }

    if (!isset($_SESSION['_flash'][$key])) {
        return null;
    }

    $value = $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);
    return $value;
}

/**
 * Indonesian month names.
 */
function nama_bulan(): array
{
    return [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];
}

/**
 * Indonesian day names (index 0 = Sunday).
 */
function nama_hari(): array
{
    return [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];
}

/**
 * Format a YYYY-MM-DD date as an Indonesian long date.
 */
function format_tanggal_id(?string $date, bool $withDay = true): string
{
    if ($date === null || trim($date) === '') {
        return '-';
    }

    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return (string) $date;
    }

    $hari = nama_hari()[(int) date('w', $timestamp)];
    $bulan = nama_bulan()[(int) date('n', $timestamp)];
    $tanggal = (int) date('j', $timestamp);
    $tahun = date('Y', $timestamp);

    return $withDay
        ? "{$hari}, {$tanggal} {$bulan} {$tahun}"
        : "{$tanggal} {$bulan} {$tahun}";
}

/**
 * Format a date as a short Indonesian date (25 Nov 2026).
 */
function format_tanggal_short(?string $date): string
{
    if ($date === null || trim($date) === '') {
        return '-';
    }

    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return (string) $date;
    }

    $bulan = nama_bulan()[(int) date('n', $timestamp)];
    return (int) date('j', $timestamp) . ' ' . substr($bulan, 0, 3) . ' ' . date('Y', $timestamp);
}

/**
 * Human readable file size.
 */
function format_ukuran(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return round($bytes / 1024) . ' KB';
    }
    return round($bytes / (1024 * 1024), 1) . ' MB';
}

/**
 * Convert a date to a stable accent color pair for folder cards.
 */
function accent_for_date(?string $date): string
{
    $palette = ['indigo', 'teal', 'amber', 'rose', 'violet', 'sky', 'emerald', 'orange'];
    $seed = (int) (abs(crc32((string) $date)) % count($palette));
    return $palette[$seed];
}

/**
 * Build a URL relative to BASE_URL.
 */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Abbreviate a list of names for compact summaries.
 */
function ringkas_nama(array $names, int $limit = 3): array
{
    $shown = array_slice($names, 0, $limit);
    $remaining = max(0, count($names) - count($shown));
    return ['shown' => $shown, 'remaining' => $remaining];
}
