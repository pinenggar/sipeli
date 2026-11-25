<?php
/**
 * Task 9 test — DomPDF generation for single folder and overall rekap.
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/test_pdf.php
 */

$root = dirname(__DIR__);
$failures = 0;

function check(string $label, callable $fn): void
{
    global $failures;
    try {
        $fn();
        echo "ok   - {$label}\n";
    } catch (Throwable $e) {
        $failures++;
        echo "FAIL - {$label}: " . $e->getMessage() . "\n";
    }
}

function assert_true(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

function assert_same(mixed $expected, mixed $actual, string $msg): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($msg . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')');
    }
}

require_once $root . '/config/config.php';
require_once $root . '/includes/helpers.php';
require_once $root . '/vendor/autoload.php';
require_once $root . '/pages/pdf_folder.php';
require_once $root . '/pages/pdf_rekap.php';

use Dompdf\Dompdf;
use Dompdf\Options;

echo "== Task 9: DomPDF export ==\n";

check('autoload: Dompdf class is available', function () {
    assert_true(class_exists(Dompdf::class), 'Dompdf class must exist');
    assert_true(class_exists(Options::class), 'Dompdf Options class must exist');
});

check('scratch space: project temp dir is writable', function () {
    assert_true(defined('TMP_DIR'), 'TMP_DIR constant must be defined');
    if (!is_dir(TMP_DIR)) {
        @mkdir(TMP_DIR, 0777, true);
    }
    assert_true(is_dir(TMP_DIR), 'TMP_DIR must exist');
    assert_true(is_writable(TMP_DIR), 'TMP_DIR must be writable by the current process');
});

check('template: folder HTML renders correctly with fixtures', function () {
    $rows = [
        [
            'id'            => 1,
            'nama'          => 'Ahmad Fauzi',
            'nim'           => '2210512001',
            'tanggal_izin'  => '2026-11-05',
            'tanggal_acara' => '2026-11-10',
            'alasan'        => 'Mengikuti ujian kompetensi',
            'bukti'         => [['id' => 10], ['id' => 11]],
        ],
        [
            'id'            => 2,
            'nama'          => 'Bella Safitri',
            'nim'           => '2210512002',
            'tanggal_izin'  => '2026-11-06',
            'tanggal_acara' => '2026-11-10',
            'alasan'        => 'Sakit flu berat',
            'bukti'         => [],
        ],
    ];

    $html = render_pdf_folder_html('2026-11-10', $rows);
    assert_true(str_contains($html, 'Ahmad Fauzi'), 'must contain first student');
    assert_true(str_contains($html, '2210512001'), 'must contain first NIM');
    assert_true(str_contains($html, 'Bella Safitri'), 'must contain second student');
    assert_true(str_contains($html, 'Ada (2 berkas)'), 'must contain evidence count');
    assert_true(str_contains($html, 'Tidak ada'), 'must report empty evidence cleanly');
});

check('pdf buffer: folder report renders valid PDF binary', function () {
    $rows = [
        [
            'id'            => 1,
            'nama'          => 'Ahmad Fauzi',
            'nim'           => '2210512001',
            'tanggal_izin'  => '2026-11-05',
            'tanggal_acara' => '2026-11-10',
            'alasan'        => 'Mengikuti ujian kompetensi',
            'bukti'         => [['id' => 10]],
        ],
    ];

    $html = render_pdf_folder_html('2026-11-10', $rows);

    $opts = new Options();
    $opts->set('isHtml5ParserEnabled', true);
    $opts->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($opts);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $output = $dompdf->output();
    assert_true(str_starts_with($output, '%PDF-'), 'output must start with PDF magic bytes');
    assert_true(strlen($output) > 1000, 'PDF output must be non-trivial (>1KB)');
});

check('template: rekap HTML renders metrics, ranking, and details', function () {
    $metrics = [
        'total_izin'      => 8,
        'total_acara'     => 3,
        'total_mahasiswa' => 5,
        'rata_rata'       => 2.7,
    ];
    $groupedDates = [
        ['tanggal_acara' => '2026-11-05', 'total' => 2, 'persen' => 66.7],
        ['tanggal_acara' => '2026-11-12', 'total' => 3, 'persen' => 100.0],
    ];
    $topStudents = [
        ['nama' => 'Andi', 'nim' => '22101', 'frekuensi' => 3, 'tanggal_list' => ['2026-11-12', '2026-11-05']],
    ];
    $rows = [
        [
            'id'            => 1,
            'nama'          => 'Andi',
            'nim'           => '22101',
            'tanggal_acara' => '2026-11-12',
            'tanggal_izin'  => '2026-11-10',
            'alasan'        => 'Lomba',
            'total_bukti'   => 1,
        ],
    ];

    $html = render_pdf_rekap_html($metrics, $groupedDates, $topStudents, $rows, ['dari' => '2026-11-01', 'sampai' => '2026-11-30']);
    assert_true(str_contains($html, 'REKAPITULASI KESELURUHAN PERIZINAN'), 'must contain title');
    assert_true(str_contains($html, '2,7'), 'must format Indonesian decimal average');
    assert_true(str_contains($html, '3</b> kali') || str_contains($html, '<strong>3</strong> kali'), 'must render frequency');
});

check('pdf buffer: rekap report renders valid PDF binary', function () {
    $metrics = [
        'total_izin'      => 2,
        'total_acara'     => 1,
        'total_mahasiswa' => 2,
        'rata_rata'       => 2.0,
    ];
    $groupedDates = [
        ['tanggal_acara' => '2026-11-05', 'total' => 2, 'persen' => 100.0],
    ];
    $topStudents = [
        ['nama' => 'Andi', 'nim' => '22101', 'frekuensi' => 1, 'tanggal_list' => ['2026-11-05']],
    ];
    $rows = [
        [
            'id'            => 1,
            'nama'          => 'Andi',
            'nim'           => '22101',
            'tanggal_acara' => '2026-11-05',
            'tanggal_izin'  => '2026-11-04',
            'alasan'        => 'Uji coba rekap PDF',
            'total_bukti'   => 1,
        ],
    ];

    $html = render_pdf_rekap_html($metrics, $groupedDates, $topStudents, $rows);

    $opts = new Options();
    $opts->set('isHtml5ParserEnabled', true);
    $opts->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($opts);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $output = $dompdf->output();
    assert_true(str_starts_with($output, '%PDF-'), 'output must start with PDF magic bytes');
    assert_true(strlen($output) > 1000, 'PDF output must be non-trivial (>1KB)');
});

if ($failures > 0) {
    echo "\n{$failures} check(s) failed\n";
    exit(1);
}

echo "\nPASS: DomPDF export verified.\n";
