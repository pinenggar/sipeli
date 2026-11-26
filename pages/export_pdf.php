<?php
/**
 * Export PDF router — handles single date folder or overall rekapitulasi.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/perizinan_repo.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/pdf_folder.php';
require_once __DIR__ . '/pdf_rekap.php';

use Dompdf\Dompdf;
use Dompdf\Options;

require_login();

$tanggal = trim((string) ($_GET['tanggal'] ?? ''));

if (!is_dir(TMP_DIR)) {
    @mkdir(TMP_DIR, 0777, true);
}

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');
$options->set('tempDir', TMP_DIR);
$options->set('fontCache', TMP_DIR);

$dompdf = new Dompdf($options);

if ($tanggal !== '') {
    // Mode A: Single event date folder
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        flash('error', 'Format tanggal acara tidak valid.');
        redirect(url('pages/dashboard.php'));
    }

    $rows = perizinan_by_tanggal_acara($tanggal);
    $html = render_pdf_folder_html($tanggal, $rows);
    $filename = 'Daftar-Izin-' . $tanggal . '.pdf';
    $paperOrientation = 'portrait';
} else {
    // Mode B: Overall rekapitulasi (with optional date range)
    $filters = [
        'dari'   => trim((string) ($_GET['dari'] ?? '')),
        'sampai' => trim((string) ($_GET['sampai'] ?? '')),
    ];

    $metrics = perizinan_rekap_metrics($filters);
    $groupedDates = perizinan_statistik_tanggal($filters);
    $topStudents = perizinan_frekuensi_mahasiswa($filters, 10);
    $rows = perizinan_rekap_rows($filters);

    $html = render_pdf_rekap_html($metrics, $groupedDates, $topStudents, $rows, $filters);
    $suffix = !empty($filters['dari']) ? '-' . $filters['dari'] : '';
    $filename = 'Rekap-Perizinan' . $suffix . '-' . date('Ymd') . '.pdf';
    $paperOrientation = 'portrait';
}

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', $paperOrientation);
$dompdf->render();

// Add running footer page number: "Halaman X dari Y"
$canvas = $dompdf->getCanvas();
$fontMetrics = $dompdf->getFontMetrics();
$font = $fontMetrics->getFont('DejaVu Sans', 'normal');
$size = 8;
$color = [0.4, 0.45, 0.55]; // Muted slate color

// Footer text centered at the bottom of every page
$pageWidth = $canvas->get_width();
$pageHeight = $canvas->get_height();
$footerText = 'SIPELI Kaderisasi Informatika — Halaman {PAGE_NUM} dari {PAGE_COUNT}';

$canvas->page_text(
    ($pageWidth / 2) - 130,
    $pageHeight - 35,
    $footerText,
    $font,
    $size,
    $color
);

// Stream download
$attachment = isset($_GET['stream']) && (int) $_GET['stream'] === 1 ? 0 : 1;
$dompdf->stream($filename, ['Attachment' => $attachment]);
exit;
