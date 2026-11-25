<?php
/**
 * Task 8 test — rekapitulasi metrics, frequency aggregation, and date grouping.
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/test_rekap.php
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

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

require_once $root . '/config/config.php';
require_once $root . '/includes/helpers.php';
require_once $root . '/includes/auth.php';
require_once $root . '/includes/perizinan_repo.php';

$pdo = Database::getInstance()->getConnection();

// --- Fixture -------------------------------------------------------------
$pdo->exec("DELETE FROM perizinan WHERE nim LIKE '9800%'");
$pdo->exec("INSERT INTO perizinan (nama, nim, tanggal_izin, tanggal_acara, alasan) VALUES
    ('Andi Saputra',   '9800001', '2026-10-01', '2026-10-05', 'Kegiatan lomba'),
    ('Bunga Lestari',  '9800002', '2026-10-02', '2026-10-05', 'Sakit'),
    ('Andi Saputra',   '9800001', '2026-11-08', '2026-11-12', 'Kegiatan lomba'),
    ('Bunga Lestari',  '9800002', '2026-11-09', '2026-11-12', 'Urusan keluarga'),
    ('Andi Saputra',   '9800001', '2026-12-15', '2026-12-20', 'Kegiatan lomba'),
    ('Candra Wijaya',  '9800003', '2026-12-16', '2026-12-20', 'Sakit')");

echo "== Task 8: rekap & statistics ==\n";

check('metrics: total izin, distinct event dates, and average', function () {
    $m = perizinan_rekap_metrics();

    assert_same(6, $m['total_izin'], 'six seeded records');
    assert_same(3, $m['total_acara'], 'three distinct event dates');
    assert_same(2.0, $m['rata_rata'], 'six records over three events averages two');
    assert_same(3, $m['total_mahasiswa'], 'three distinct students');
});

check('metrics: empty dataset reports zero-safe average', function () {
    $m = perizinan_rekap_metrics(['dari' => '2030-01-01', 'sampai' => '2030-12-31']);

    assert_same(0, $m['total_izin'], 'no records in the future period');
    assert_same(0, $m['total_acara'], 'no event dates in the future period');
    assert_same(0.0, $m['rata_rata'], 'average must be 0.0 without division by zero');
});

check('metrics: period filter narrows every counter', function () {
    $m = perizinan_rekap_metrics(['dari' => '2026-11-01', 'sampai' => '2026-11-30']);

    assert_same(2, $m['total_izin'], 'two records inside November');
    assert_same(1, $m['total_acara'], 'one event date inside November');
    assert_same(2.0, $m['rata_rata'], 'two records over one event');
    assert_same(2, $m['total_mahasiswa'], 'two distinct students inside November');
});

check('frequency: students ranked by number of permits', function () {
    $rows = perizinan_frekuensi_mahasiswa();

    assert_same(3, count($rows), 'three distinct students');
    assert_same('9800001', $rows[0]['nim'], 'Andi has the most permits');
    assert_same(3, $rows[0]['frekuensi'], 'Andi appears three times');
    assert_same('9800002', $rows[1]['nim'], 'Bunga is second');
    assert_same(2, $rows[1]['frekuensi'], 'Bunga appears twice');
    assert_same('9800003', $rows[2]['nim'], 'Candra is third');
    assert_same(1, $rows[2]['frekuensi'], 'Candra appears once');
});

check('frequency: related event dates are grouped per student', function () {
    $rows = perizinan_frekuensi_mahasiswa();
    $andi = $rows[0];

    assert_same(3, count($andi['tanggal_list']), 'Andi has three distinct event dates');
    assert_same('2026-12-20', $andi['tanggal_list'][0], 'event dates are newest first');
    assert_same('2026-11-12', $andi['tanggal_list'][1], 'second newest date');
    assert_same('2026-10-05', $andi['tanggal_list'][2], 'oldest date');
});

check('frequency: limit and period filter are respected', function () {
    $limited = perizinan_frekuensi_mahasiswa([], 2);
    assert_same(2, count($limited), 'limit caps the ranking to two rows');

    $nov = perizinan_frekuensi_mahasiswa(['dari' => '2026-11-01', 'sampai' => '2026-11-30']);
    assert_same(2, count($nov), 'two students inside November');
    assert_same(1, $nov[0]['frekuensi'], 'each has one November permit');
    assert_same('Andi Saputra', $nov[0]['nama'], 'ties are broken alphabetically');
});

check('grouping: permits per event date in ascending order', function () {
    $rows = perizinan_statistik_tanggal();

    assert_same(3, count($rows), 'three grouped dates');
    assert_same('2026-10-05', $rows[0]['tanggal_acara'], 'oldest event first');
    assert_same(2, $rows[0]['total'], 'two permits on 2026-10-05');
    assert_same('2026-12-20', $rows[2]['tanggal_acara'], 'newest event last');
    assert_same(2, $rows[2]['total'], 'two permits on 2026-12-20');
});

check('grouping: bar percentages are relative to the busiest event', function () {
    $rows = perizinan_statistik_tanggal();
    $max = max(array_column($rows, 'total'));

    foreach ($rows as $row) {
        $expected = round(((int) $row['total'] / $max) * 100, 1);
        assert_same($expected, (float) $row['persen'], 'percentage for ' . $row['tanggal_acara']);
    }
    assert_same(100.0, (float) $rows[0]['persen'], 'busiest event is at 100%');
});

check('period options: distinct event dates available for the filter', function () {
    $dates = perizinan_event_dates();
    assert_true(in_array('2026-10-05', $dates, true), 'must include the October date');
    assert_true(in_array('2026-12-20', $dates, true), 'must include the December date');
});

check('period filter: rows are complete and ordered newest first', function () {
    $rows = perizinan_rekap_rows(['dari' => '2026-11-01', 'sampai' => '2026-12-31']);

    assert_same(4, count($rows), 'four records in the November–December period');
    assert_same('2026-12-20', $rows[0]['tanggal_acara'], 'newest event first');
    assert_same('Andi Saputra', $rows[0]['nama'], 'alphabetical within the same event');
    assert_true(isset($rows[0]['total_bukti']), 'rows carry evidence counts');
});

$pdo->exec("DELETE FROM perizinan WHERE nim LIKE '9800%'");

if ($failures > 0) {
    echo "\n{$failures} check(s) failed\n";
    exit(1);
}

echo "\nPASS: rekapitulasi metrics, frequency, and grouping verified.\n";
