<?php
/**
 * Task 6 test — dashboard folder aggregation & folder detail queries.
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/test_dashboard.php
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

// --- Fixture: deterministic data set -------------------------------------
$pdo->exec("DELETE FROM perizinan WHERE nim LIKE '9800%'");
$pdo->exec("INSERT INTO perizinan (nama, nim, tanggal_izin, tanggal_acara, alasan) VALUES
    ('Ahmad Fauzi',   '9800001', '2026-12-01', '2026-12-05', 'Lomba'),
    ('Bella Safitri', '9800002', '2026-12-01', '2026-12-05', 'Sakit'),
    ('Candra Wijaya', '9800003', '2026-12-02', '2026-12-05', 'Keluarga'),
    ('Dewi Lestari',  '9800004', '2026-12-03', '2026-12-10', 'Seminar'),
    ('Eko Nugroho',   '9800005', '2026-12-04', '2026-12-15', 'Beasiswa')");

echo "== Task 6: dashboard & folder detail ==\n";

check('folders: aggregates one row per tanggal_acara with accurate counts', function () use ($pdo) {
    $folders = perizinan_folders('desc');
    $byDate = [];
    foreach ($folders as $f) {
        if (str_starts_with((string) $f['tanggal_acara'], '2026-12-')) {
            $byDate[$f['tanggal_acara']] = (int) $f['total'];
        }
    }

    assert_same(3, $byDate['2026-12-05'] ?? null, '2026-12-05 must hold 3 records');
    assert_same(1, $byDate['2026-12-10'] ?? null, '2026-12-10 must hold 1 record');
    assert_same(1, $byDate['2026-12-15'] ?? null, '2026-12-15 must hold 1 record');
});

check('folders: DESC puts newest event date first, ASC puts oldest first', function () {
    $desc = array_values(array_filter(perizinan_folders('desc'), static fn ($f) => str_starts_with((string) $f['tanggal_acara'], '2026-12-')));
    $asc = array_values(array_filter(perizinan_folders('asc'), static fn ($f) => str_starts_with((string) $f['tanggal_acara'], '2026-12-')));

    assert_same('2026-12-15', $desc[0]['tanggal_acara'], 'desc first must be the latest date');
    assert_same('2026-12-05', $asc[0]['tanggal_acara'], 'asc first must be the earliest date');

    $descDates = array_column($desc, 'tanggal_acara');
    $sorted = $descDates;
    rsort($sorted);
    assert_same($sorted, $descDates, 'desc ordering must be monotonic');
});

check('folders: carries name summary list for card preview', function () {
    $folders = perizinan_folders('desc');
    $target = null;
    foreach ($folders as $f) {
        if ($f['tanggal_acara'] === '2026-12-05') {
            $target = $f;
            break;
        }
    }

    assert_true($target !== null, 'folder 2026-12-05 must exist');
    assert_same(3, count($target['names']), 'names summary must list every student');
    assert_true(in_array('Ahmad Fauzi (9800001)', $target['names'], true), 'summary must include name + nim');

    $preview = ringkas_nama($target['names'], 2);
    assert_same(2, count($preview['shown']), 'preview limit respected');
    assert_same(1, $preview['remaining'], 'remaining counter must report the rest');
});

check('totals: dashboard counters match fixture data', function () {
    $totals = perizinan_totals();

    assert_true(isset($totals['total_folders'], $totals['total_izin'], $totals['total_bukti']), 'totals keys must exist');
    assert_same(3, $totals['total_folders'], 'three distinct event dates');
    assert_same(5, $totals['total_izin'], 'five perizinan rows');
    assert_true($totals['total_bukti'] >= 0, 'total_bukti must be numeric');
});

check('folder detail: returns every record for the date with evidence list', function () {
    $rows = perizinan_by_tanggal_acara('2026-12-05');

    assert_same(3, count($rows), 'three rows for 2026-12-05');

    $names = array_column($rows, 'nama');
    assert_same(['Ahmad Fauzi', 'Bella Safitri', 'Candra Wijaya'], $names, 'rows sorted by nama');

    foreach ($rows as $r) {
        assert_true(isset($r['bukti']) && is_array($r['bukti']), 'each row must expose bukti array');
        assert_same(0, (int) $r['total_bukti'], 'fixture rows have no evidence');
    }

    assert_same([], perizinan_by_tanggal_acara('2099-01-01'), 'unknown date must return empty list');
});

check('folder detail: evidence rows are decoded into structured items', function () {
    $pdo = Database::getInstance()->getConnection();

    $id = (int) $pdo->query("SELECT id FROM perizinan WHERE nim = '9800004'")->fetchColumn();
    $pdo->exec("INSERT INTO bukti_dokumen (perizinan_id, nama_file, path_file, ukuran, tipe)
                VALUES ({$id}, 'surat.pdf', '20260101_deadbeef.pdf', 2048, 'application/pdf')");

    $rows = perizinan_by_tanggal_acara('2026-12-10');
    assert_same(1, count($rows), 'one record on 2026-12-10');
    assert_same(1, (int) $rows[0]['total_bukti'], 'record must report one evidence file');
    assert_same('surat.pdf', $rows[0]['bukti'][0]['nama_file'], 'evidence name decoded');
    assert_same(2048, $rows[0]['bukti'][0]['ukuran'], 'evidence size decoded');
    assert_true((int) $rows[0]['bukti'][0]['id'] > 0, 'evidence id decoded');

    $pdo->exec("DELETE FROM bukti_dokumen WHERE perizinan_id = {$id}");
});

check('folder detail: date with zero records reports null-safe empty state', function () {
    assert_same([], perizinan_by_tanggal_acara(''), 'empty date returns empty array');
});

// --- Cleanup --------------------------------------------------------------
$pdo->exec("DELETE FROM perizinan WHERE nim LIKE '9800%'");

if ($failures > 0) {
    echo "\n{$failures} check(s) failed\n";
    exit(1);
}

echo "\nPASS: dashboard aggregation and folder detail verified.\n";
