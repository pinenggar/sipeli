<?php
/**
 * Task 7 test — unified search & multi-criteria filters.
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/test_search.php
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
$pdo->exec("DELETE FROM perizinan WHERE nim LIKE '9700%'");
$pdo->exec("INSERT INTO perizinan (nama, nim, tanggal_izin, tanggal_acara, alasan) VALUES
    ('Rizky Ramadhan',  '9700001', '2026-11-02', '2026-11-10', 'Mengikuti lomba hackathon nasional di Bandung'),
    ('Salsabila Putri', '9700002', '2026-11-05', '2026-11-10', 'Sakit demam dan harus istirahat total'),
    ('Tegar Prakoso',   '9700003', '2026-12-01', '2026-12-08', 'Acara keluarga besar di luar kota'),
    ('Umi Kalsum',      '9700004', '2026-12-03', '2026-12-08', 'Menghadiri wisuda kakak di Surabaya')");

echo "== Task 7: search & filters ==\n";

check('search: empty filters return every record', function () {
    $rows = perizinan_search([]);
    $nims = array_column($rows, 'nim');
    foreach (['9700001', '9700002', '9700003', '9700004'] as $nim) {
        assert_true(in_array($nim, $nims, true), "fixture {$nim} must be returned");
    }
});

check('search: partial name match is case-insensitive', function () {
    $rows = perizinan_search(['q' => 'rizky']);
    assert_same(1, count($rows), 'lowercase partial name must match one row');
    assert_same('9700001', $rows[0]['nim'], 'must match Rizky Ramadhan');

    $rowsUpper = perizinan_search(['q' => 'SALSABILA']);
    assert_same(1, count($rowsUpper), 'uppercase partial name must match');
    assert_same('9700002', $rowsUpper[0]['nim'], 'must match Salsabila Putri');
});

check('search: matches NIM partially', function () {
    $rows = perizinan_search(['q' => '9700003']);
    assert_same(1, count($rows), 'full NIM must match exactly one row');

    $partial = perizinan_search(['q' => '970000']);
    assert_same(4, count($partial), 'shared NIM prefix must match all fixtures');
});

check('search: matches words inside alasan', function () {
    $rows = perizinan_search(['q' => 'hackathon']);
    assert_same(1, count($rows), 'keyword inside alasan must match');
    assert_same('Rizky Ramadhan', $rows[0]['nama'], 'matched row must be Rizky');

    $sakit = perizinan_search(['q' => 'SAKIT']);
    assert_same(1, count($sakit), 'uppercase alasan keyword must match');
});

check('search: matches event date written as YYYY-MM-DD', function () {
    $rows = perizinan_search(['q' => '2026-12-08']);
    assert_same(2, count($rows), 'exact event date must return both rows');

    $izinDate = perizinan_search(['q' => '2026-11-02']);
    assert_same(1, count($izinDate), 'exact tanggal_izin must match one row');
});

check('search: matches Indonesian month name and day number', function () {
    $november = perizinan_search(['q' => 'November']);
    assert_same(2, count($november), 'November must match the two November rows');

    $desember = perizinan_search(['q' => 'desember']);
    assert_same(2, count($desember), 'lowercase desember must match two December rows');

    $day = perizinan_search(['q' => '8 Desember 2026']);
    assert_same(2, count($day), 'full Indonesian date phrase must match');

    $none = perizinan_search(['q' => 'Januari']);
    assert_same(0, count($none), 'January must not match anything');
});

check('search: unknown keyword yields empty result set', function () {
    assert_same([], perizinan_search(['q' => 'zzz-tidak-ada-zzz']), 'unknown keyword must be empty');
});

check('filter: exact tanggal_acara narrows results', function () {
    $rows = perizinan_search(['tanggal_acara' => '2026-11-10']);
    assert_same(2, count($rows), 'two rows on 2026-11-10');

    $empty = perizinan_search(['tanggal_acara' => '2026-01-01']);
    assert_same(0, count($empty), 'date without rows must be empty');
});

check('filter: tanggal_izin range is inclusive on both ends', function () {
    $rows = perizinan_search(['dari' => '2026-11-01', 'sampai' => '2026-11-30']);
    $nims = array_column($rows, 'nim');
    sort($nims);
    assert_same(['9700001', '9700002'], $nims, 'November range must return exactly the November rows');

    $openEnd = perizinan_search(['dari' => '2026-12-01']);
    assert_same(2, count($openEnd), 'open-ended range must include December rows');
});

check('combined: keyword + event date + range are ANDed together', function () {
    $rows = perizinan_search([
        'q'             => 'keluarga',
        'tanggal_acara' => '2026-12-08',
        'dari'          => '2026-12-01',
        'sampai'        => '2026-12-31',
    ]);

    assert_same(1, count($rows), 'combined filters must intersect to one row');
    assert_same('9700003', $rows[0]['nim'], 'must be Tegar Prakoso');

    $contradict = perizinan_search(['q' => 'hackathon', 'tanggal_acara' => '2026-12-08']);
    assert_same(0, count($contradict), 'contradicting filters must return nothing');
});

check('results: include evidence count for each row', function () use ($pdo) {
    $id = (int) $pdo->query("SELECT id FROM perizinan WHERE nim = '9700001'")->fetchColumn();
    $pdo->exec("INSERT INTO bukti_dokumen (perizinan_id, nama_file, path_file, ukuran, tipe)
                VALUES ({$id}, 'a.pdf', '20260101_aaaaaaaaaaaaaaaa.pdf', 1024, 'application/pdf'),
                       ({$id}, 'b.png', '20260101_bbbbbbbbbbbbbbbb.png', 2048, 'image/png')");

    $rows = perizinan_search(['q' => '9700001']);
    assert_same(1, count($rows), 'one row expected');
    assert_same(2, (int) $rows[0]['total_bukti'], 'evidence count must be 2');

    $pdo->exec("DELETE FROM bukti_dokumen WHERE perizinan_id = {$id}");
});

check('results: sorted by event date desc then name asc', function () {
    $rows = perizinan_search([]);
    $filtered = array_values(array_filter($rows, static fn ($r) => str_starts_with((string) $r['nim'], '9700')));

    assert_same('2026-12-08', $filtered[0]['tanggal_acara'], 'newest event date first');
    assert_same('Tegar Prakoso', $filtered[0]['nama'], 'alphabetical within the same date');
    assert_same('Umi Kalsum', $filtered[1]['nama'], 'alphabetical within the same date');
});

check('options: distinct event dates are exposed for the filter dropdown', function () {
    $dates = perizinan_event_dates();
    assert_true(in_array('2026-11-10', $dates, true), 'must include 2026-11-10');
    assert_true(in_array('2026-12-08', $dates, true), 'must include 2026-12-08');

    $sorted = $dates;
    rsort($sorted);
    assert_same($sorted, $dates, 'event dates must be newest first');
});

$pdo->exec("DELETE FROM perizinan WHERE nim LIKE '9700%'");

if ($failures > 0) {
    echo "\n{$failures} check(s) failed\n";
    exit(1);
}

echo "\nPASS: unified search and filters verified.\n";
