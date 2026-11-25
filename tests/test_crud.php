<?php
/**
 * Task 5 test — perizinan CRUD lifecycle (create / read / update / delete + duplicate guard).
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/test_crud.php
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
require_once $root . '/includes/upload_helper.php';
require_once $root . '/includes/perizinan_repo.php';

$pdo = Database::getInstance()->getConnection();

/** Create a real temporary upload file on disk and return a $_FILES-style entry. */
function fake_upload(string $filename, string $content): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'upl_');
    file_put_contents($tmp, $content);
    return [
        'name'     => $filename,
        'type'     => 'image/png',
        'tmp_name' => $tmp,
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize($tmp),
    ];
}

/** Minimal valid PNG bytes. */
function png_bytes(): string
{
    $im = imagecreatetruecolor(8, 8);
    ob_start();
    imagepng($im);
    $bytes = ob_get_clean();
    imagedestroy($im);
    return $bytes;
}

echo "== Task 5: perizinan CRUD ==\n";

$createdId = null;
$storedFiles = [];

check('create: saves perizinan with two evidence files', function () use (&$createdId, &$storedFiles, $pdo) {
    $payload = [
        'nama'          => 'Andi Pratama',
        'nim'           => '2210512001',
        'tanggal_izin'  => '2026-11-20',
        'tanggal_acara' => '2026-11-21',
        'alasan'        => 'Sedang mengikuti lomba programming di luar kota.',
    ];

    $files = [
        fake_upload('surat-izin.png', png_bytes()),
        fake_upload('bukti-kedua.png', png_bytes()),
    ];

    $result = perizinan_save($payload, $files, [], null);
    assert_true($result['ok'] === true, 'save must succeed: ' . implode(' | ', $result['errors']));

    $createdId = $result['id'];
    assert_true(is_int($createdId) && $createdId > 0, 'must return new id');

    $row = $pdo->query('SELECT * FROM perizinan WHERE id = ' . (int) $createdId)->fetch();
    assert_same('Andi Pratama', $row['nama'], 'nama must be stored');
    assert_same('2210512001', $row['nim'], 'nim must be stored');
    assert_same('2026-11-21', $row['tanggal_acara'], 'tanggal_acara must be stored');

    $bukti = $pdo->query('SELECT * FROM bukti_dokumen WHERE perizinan_id = ' . (int) $createdId)->fetchAll();
    assert_same(2, count($bukti), 'two evidence rows must exist');

    foreach ($bukti as $b) {
        $path = UPLOAD_DIR . '/' . $b['path_file'];
        assert_true(is_file($path), 'stored file must exist on disk: ' . $b['path_file']);
        assert_true(str_starts_with($b['path_file'], date('Ymd') . '_'), 'stored name must be randomized/dated');
        assert_true($b['path_file'] !== $b['nama_file'], 'stored name must differ from original name');
        $storedFiles[] = $b['path_file'];
    }
});

check('duplicate: same NIM on the same tanggal_acara is rejected', function () use ($pdo) {
    $payload = [
        'nama'          => 'Andi Pratama',
        'nim'           => '2210512001',
        'tanggal_izin'  => '2026-11-20',
        'tanggal_acara' => '2026-11-21',
        'alasan'        => 'Input ganda.',
    ];

    $result = perizinan_save($payload, [fake_upload('dup.png', png_bytes())], [], null);
    assert_true($result['ok'] === false, 'duplicate must be rejected');
    assert_true(isset($result['errors']['nim']), 'duplicate error must be attached to nim field');

    $count = (int) $pdo->query("SELECT COUNT(*) FROM perizinan WHERE nim = '2210512001' AND tanggal_acara = '2026-11-21'")->fetchColumn();
    assert_same(1, $count, 'duplicate row must not be inserted');
});

check('duplicate: same NIM on a different tanggal_acara is allowed', function () use ($pdo) {
    $payload = [
        'nama'          => 'Andi Pratama',
        'nim'           => '2210512001',
        'tanggal_izin'  => '2026-11-27',
        'tanggal_acara' => '2026-11-28',
        'alasan'        => 'Izin di acara berikutnya karena sakit.',
    ];

    $result = perizinan_save($payload, [fake_upload('lain.png', png_bytes())], [], null);
    assert_true($result['ok'] === true, 'different event date must be allowed: ' . implode(' | ', $result['errors']));

    $pdo->exec('DELETE FROM perizinan WHERE id = ' . (int) $result['id']);
});

check('validation: required fields are enforced', function () {
    $result = perizinan_save(
        ['nama' => '', 'nim' => '', 'tanggal_izin' => '', 'tanggal_acara' => '', 'alasan' => ''],
        [],
        [],
        null
    );

    assert_true($result['ok'] === false, 'empty payload must fail');
    foreach (['nama', 'nim', 'tanggal_izin', 'tanggal_acara', 'alasan'] as $field) {
        assert_true(isset($result['errors'][$field]), "error for {$field} must be reported");
    }
});

check('validation: at least one evidence file is required on create', function () {
    $result = perizinan_save([
        'nama'          => 'Tanpa Bukti',
        'nim'           => '2210512999',
        'tanggal_izin'  => '2026-11-20',
        'tanggal_acara' => '2026-11-22',
        'alasan'        => 'Lupa lampirkan bukti.',
    ], [], [], null);

    assert_true($result['ok'] === false, 'missing file must fail on create');
    assert_true(isset($result['errors']['bukti']), 'error must be attached to bukti');
});

check('update: edits alasan, removes one file from disk, adds a new one', function () use (&$createdId, &$storedFiles, $pdo) {
    $bukti = $pdo->query('SELECT * FROM bukti_dokumen WHERE perizinan_id = ' . (int) $createdId . ' ORDER BY id')->fetchAll();
    assert_same(2, count($bukti), 'precondition: two files');

    $removedId = (int) $bukti[0]['id'];
    $removedPath = $bukti[0]['path_file'];
    $keptPath = $bukti[1]['path_file'];

    assert_true(is_file(UPLOAD_DIR . '/' . $removedPath), 'precondition: file to remove exists');

    $result = perizinan_save(
        [
            'nama'          => 'Andi Pratama',
            'nim'           => '2210512001',
            'tanggal_izin'  => '2026-11-20',
            'tanggal_acara' => '2026-11-21',
            'alasan'        => 'Alasan diperbarui: mengikuti lomba programming nasional.',
        ],
        [fake_upload('tambahan.png', png_bytes())],
        [$removedId],
        $createdId
    );

    assert_true($result['ok'] === true, 'update must succeed: ' . implode(' | ', $result['errors']));

    $row = $pdo->query('SELECT alasan FROM perizinan WHERE id = ' . (int) $createdId)->fetch();
    assert_true(str_contains($row['alasan'], 'diperbarui'), 'alasan must be updated');

    assert_true(!is_file(UPLOAD_DIR . '/' . $removedPath), 'removed file must be deleted from disk');
    assert_true(is_file(UPLOAD_DIR . '/' . $keptPath), 'kept file must still exist on disk');

    $remaining = $pdo->query('SELECT * FROM bukti_dokumen WHERE perizinan_id = ' . (int) $createdId)->fetchAll();
    assert_same(2, count($remaining), 'should end with 2 files (1 kept + 1 new)');

    $ids = array_map(static fn ($r) => (int) $r['id'], $remaining);
    assert_true(!in_array($removedId, $ids, true), 'removed row must be gone from database');

    $storedFiles = array_map(static fn ($r) => $r['path_file'], $remaining);
});

check('update: cannot remove every evidence file without a replacement', function () use (&$createdId, $pdo) {
    $bukti = $pdo->query('SELECT id FROM bukti_dokumen WHERE perizinan_id = ' . (int) $createdId)->fetchAll();
    $allIds = array_map(static fn ($r) => (int) $r['id'], $bukti);

    $result = perizinan_save(
        [
            'nama'          => 'Andi Pratama',
            'nim'           => '2210512001',
            'tanggal_izin'  => '2026-11-20',
            'tanggal_acara' => '2026-11-21',
            'alasan'        => 'Mencoba menghapus semua bukti.',
        ],
        [],
        $allIds,
        $createdId
    );

    assert_true($result['ok'] === false, 'removing all files must be rejected');
    assert_true(isset($result['errors']['bukti']), 'error must be attached to bukti');

    $count = (int) $pdo->query('SELECT COUNT(*) FROM bukti_dokumen WHERE perizinan_id = ' . (int) $createdId)->fetchColumn();
    assert_same(2, $count, 'files must be untouched when validation fails');
});

check('update: invalid file type is rejected and leaves data untouched', function () use (&$createdId) {
    $result = perizinan_save(
        [
            'nama'          => 'Andi Pratama',
            'nim'           => '2210512001',
            'tanggal_izin'  => '2026-11-20',
            'tanggal_acara' => '2026-11-21',
            'alasan'        => 'Coba unggah file berbahaya.',
        ],
        [fake_upload('shell.php', '<?php echo 1;')],
        [],
        $createdId
    );

    assert_true($result['ok'] === false, 'php upload must be rejected');
    assert_true(isset($result['errors']['bukti']), 'error must be attached to bukti');
});

check('delete: removes record and every file from disk', function () use (&$createdId, &$storedFiles, $pdo) {
    $paths = $storedFiles;
    assert_true(count($paths) > 0, 'precondition: has stored files');

    $ok = perizinan_delete((int) $createdId);
    assert_true($ok === true, 'delete must return true');

    $row = $pdo->query('SELECT id FROM perizinan WHERE id = ' . (int) $createdId)->fetch();
    assert_true($row === false, 'row must be gone');

    $count = (int) $pdo->query('SELECT COUNT(*) FROM bukti_dokumen WHERE perizinan_id = ' . (int) $createdId)->fetchColumn();
    assert_same(0, $count, 'cascade must delete evidence rows');

    foreach ($paths as $p) {
        assert_true(!is_file(UPLOAD_DIR . '/' . $p), 'file must be deleted from disk: ' . $p);
    }
});

check('delete: tolerates files already missing from disk', function () use ($pdo) {
    $result = perizinan_save([
        'nama'          => 'Budi Santoso',
        'nim'           => '2210512002',
        'tanggal_izin'  => '2026-11-20',
        'tanggal_acara' => '2026-11-23',
        'alasan'        => 'Acara keluarga.',
    ], [fake_upload('budi.png', png_bytes())], [], null);

    assert_true($result['ok'] === true, 'setup save must succeed');

    $bukti = $pdo->query('SELECT path_file FROM bukti_dokumen WHERE perizinan_id = ' . (int) $result['id'])->fetchAll();
    foreach ($bukti as $b) {
        @unlink(UPLOAD_DIR . '/' . $b['path_file']); // simulate manual deletion
    }

    assert_true(perizinan_delete((int) $result['id']) === true, 'delete must not crash when files are missing');
});

check('repository: find_one returns record with its evidence list', function () use ($pdo) {
    $result = perizinan_save([
        'nama'          => 'Citra Dewi',
        'nim'           => '2210512003',
        'tanggal_izin'  => '2026-11-20',
        'tanggal_acara' => '2026-11-24',
        'alasan'        => 'Sakit demam berdarah.',
    ], [fake_upload('citra.png', png_bytes())], [], null);

    $row = perizinan_find((int) $result['id']);
    assert_true($row !== null, 'record must be found');
    assert_same('Citra Dewi', $row['nama'], 'nama must match');
    assert_same(1, count($row['bukti']), 'bukti list must be attached');
    assert_true(perizinan_find(999999) === null, 'unknown id must return null');

    perizinan_delete((int) $result['id']);
});

check('dashboard query: groups by tanggal_acara with counts and sort order', function () use ($pdo) {
    $pdo->exec("DELETE FROM perizinan WHERE nim LIKE '9900%'");
    $pdo->exec("INSERT INTO perizinan (nama, nim, tanggal_izin, tanggal_acara, alasan) VALUES
        ('Uji A', '9900001', '2026-12-01', '2026-12-05', 'tes'),
        ('Uji B', '9900002', '2026-12-01', '2026-12-05', 'tes'),
        ('Uji C', '9900003', '2026-12-02', '2026-12-10', 'tes')");

    $desc = perizinan_folders('desc');
    $asc = perizinan_folders('asc');

    $descDates = array_column($desc, 'tanggal_acara');
    $ascDates = array_column($asc, 'tanggal_acara');

    assert_same('2026-12-10', $descDates[0], 'desc must put the newest event first');
    assert_true($ascDates[0] < $ascDates[count($ascDates) - 1], 'asc must put the oldest event first');

    $map = [];
    foreach ($desc as $f) {
        $map[$f['tanggal_acara']] = (int) $f['total'];
    }
    assert_same(2, $map['2026-12-05'], 'group count must be 2');
    assert_same(1, $map['2026-12-10'], 'group count must be 1');

    $pdo->exec("DELETE FROM perizinan WHERE nim LIKE '9900%'");
});

if ($failures > 0) {
    echo "\n{$failures} check(s) failed\n";
    exit(1);
}

echo "\nPASS: perizinan CRUD lifecycle verified.\n";
