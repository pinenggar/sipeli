<?php
/**
 * Perizinan repository — data access and lifecycle operations.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/upload_helper.php';

/**
 * Validate and save a perizinan record (create or update).
 *
 * @param array<string, mixed> $data
 * @param array<int, array>    $newFiles     Normalized $_FILES items
 * @param array<int, int>      $removeFileIds IDs in bukti_dokumen to delete (edit mode)
 * @param ?int                 $id           Existing record ID or null for insert
 * @return array{ok:bool, id:?int, errors:array<string, string>}
 */
function perizinan_save(array $data, array $newFiles, array $removeFileIds = [], ?int $id = null): array
{
    $pdo = Database::getInstance()->getConnection();
    $errors = [];

    $nama = trim((string) ($data['nama'] ?? ''));
    $nim = trim((string) ($data['nim'] ?? ''));
    $tanggalIzin = trim((string) ($data['tanggal_izin'] ?? ''));
    $tanggalAcara = trim((string) ($data['tanggal_acara'] ?? ''));
    $alasan = trim((string) ($data['alasan'] ?? ''));

    if ($nama === '') {
        $errors['nama'] = 'Nama mahasiswa wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $errors['nama'] = 'Nama maksimal 100 karakter.';
    }

    if ($nim === '') {
        $errors['nim'] = 'NIM mahasiswa wajib diisi.';
    } elseif (mb_strlen($nim) > 20) {
        $errors['nim'] = 'NIM maksimal 20 karakter.';
    }

    if ($tanggalIzin === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalIzin)) {
        $errors['tanggal_izin'] = 'Tanggal izin tidak valid.';
    }

    if ($tanggalAcara === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAcara)) {
        $errors['tanggal_acara'] = 'Tanggal acara tidak valid.';
    }

    if ($alasan === '') {
        $errors['alasan'] = 'Alasan izin wajib diisi.';
    }

    // Duplicate check: reject same NIM on the same event date
    if ($nim !== '' && $tanggalAcara !== '') {
        $dupSql = 'SELECT id, nama FROM perizinan WHERE nim = :nim AND tanggal_acara = :acara';
        $params = ['nim' => $nim, 'acara' => $tanggalAcara];
        if ($id !== null) {
            $dupSql .= ' AND id != :id';
            $params['id'] = $id;
        }
        $dupStmt = $pdo->prepare($dupSql . ' LIMIT 1');
        $dupStmt->execute($params);
        $dup = $dupStmt->fetch();
        if ($dup !== false) {
            $errors['nim'] = 'Mahasiswa dengan NIM ini sudah tercatat izin untuk tanggal acara tersebut.';
        }
    }

    // Evidence file validation
    $validatedUploads = [];
    foreach ($newFiles as $file) {
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $v = validate_uploaded_file($file);
        if (!$v['valid']) {
            $errors['bukti'] = $v['error'] ?? 'File tidak valid.';
            break;
        }
        $validatedUploads[] = ['file' => $file, 'ext' => $v['ext']];
    }

    // Count existing vs removed files
    $existingFiles = [];
    if ($id !== null) {
        $fStmt = $pdo->prepare('SELECT id, path_file FROM bukti_dokumen WHERE perizinan_id = :id');
        $fStmt->execute(['id' => $id]);
        $existingFiles = $fStmt->fetchAll();
    }

    $existingRemainingCount = count($existingFiles);
    if (!empty($removeFileIds)) {
        foreach ($existingFiles as $ef) {
            if (in_array((int) $ef['id'], $removeFileIds, true)) {
                $existingRemainingCount--;
            }
        }
    }

    $finalCount = $existingRemainingCount + count($validatedUploads);
    if ($finalCount <= 0 && !isset($errors['bukti'])) {
        $errors['bukti'] = 'Minimal 1 file bukti dokumen harus tetap dilampirkan.';
    }

    if (!empty($errors)) {
        return ['ok' => false, 'id' => null, 'errors' => $errors];
    }

    // Execute save in transaction
    $pdo->beginTransaction();
    $newStoredPaths = [];

    try {
        if ($id === null) {
            $stmt = $pdo->prepare('INSERT INTO perizinan (nama, nim, tanggal_izin, tanggal_acara, alasan)
                                   VALUES (:nama, :nim, :t_izin, :t_acara, :alasan)');
            $stmt->execute([
                'nama'    => $nama,
                'nim'     => $nim,
                't_izin'  => $tanggalIzin,
                't_acara' => $tanggalAcara,
                'alasan'  => $alasan,
            ]);
            $id = (int) $pdo->lastInsertId();
        } else {
            $stmt = $pdo->prepare('UPDATE perizinan
                                   SET nama = :nama, nim = :nim, tanggal_izin = :t_izin,
                                       tanggal_acara = :t_acara, alasan = :alasan
                                   WHERE id = :id');
            $stmt->execute([
                'nama'    => $nama,
                'nim'     => $nim,
                't_izin'  => $tanggalIzin,
                't_acara' => $tanggalAcara,
                'alasan'  => $alasan,
                'id'      => $id,
            ]);
        }

        // Store new files
        $insStmt = $pdo->prepare('INSERT INTO bukti_dokumen (perizinan_id, nama_file, path_file, ukuran, tipe)
                                  VALUES (:pid, :nama, :path, :ukuran, :tipe)');

        foreach ($validatedUploads as $item) {
            $stored = store_uploaded_file($item['file'], $item['ext']);
            $newStoredPaths[] = $stored['stored_name'];

            $insStmt->execute([
                'pid'    => $id,
                'nama'   => (string) $item['file']['name'],
                'path'   => $stored['stored_name'],
                'ukuran' => $stored['ukuran'],
                'tipe'   => $stored['tipe'],
            ]);
        }

        // Remove deferred files
        $filesToDeleteFromDisk = [];
        if (!empty($removeFileIds)) {
            $inClause = implode(',', array_map('intval', $removeFileIds));
            $toDelete = $pdo->query("SELECT path_file FROM bukti_dokumen WHERE id IN ({$inClause}) AND perizinan_id = {$id}")->fetchAll();
            foreach ($toDelete as $td) {
                $filesToDeleteFromDisk[] = $td['path_file'];
            }
            $pdo->exec("DELETE FROM bukti_dokumen WHERE id IN ({$inClause}) AND perizinan_id = {$id}");
        }

        $pdo->commit();

        // Physical deletion only after successful commit
        foreach ($filesToDeleteFromDisk as $path) {
            delete_stored_file($path);
        }

        return ['ok' => true, 'id' => $id, 'errors' => []];
    } catch (Throwable $e) {
        $pdo->rollBack();
        // Clean up newly stored files if rollback occurs
        foreach ($newStoredPaths as $stored) {
            delete_stored_file($stored);
        }
        throw $e;
    }
}

/**
 * Delete a perizinan and its evidence files from disk.
 */
function perizinan_delete(int $id): bool
{
    $pdo = Database::getInstance()->getConnection();

    $stmt = $pdo->prepare('SELECT path_file FROM bukti_dokumen WHERE perizinan_id = :id');
    $stmt->execute(['id' => $id]);
    $files = $stmt->fetchAll();

    $delStmt = $pdo->prepare('DELETE FROM perizinan WHERE id = :id');
    $delStmt->execute(['id' => $id]);

    if ($delStmt->rowCount() > 0) {
        foreach ($files as $f) {
            delete_stored_file($f['path_file']);
        }
        return true;
    }

    return false;
}

/**
 * Find one record by ID with attached evidence rows.
 */
function perizinan_find(int $id): ?array
{
    $pdo = Database::getInstance()->getConnection();

    $stmt = $pdo->prepare('SELECT * FROM perizinan WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    if ($row === false) {
        return null;
    }

    $bStmt = $pdo->prepare('SELECT * FROM bukti_dokumen WHERE perizinan_id = :id ORDER BY id ASC');
    $bStmt->execute(['id' => $id]);
    $row['bukti'] = $bStmt->fetchAll();

    return $row;
}

/**
 * List folders grouped by tanggal_acara.
 *
 * @param string $sort 'desc'|'asc'
 * @return array<int, array{tanggal_acara:string, total:int, ringkasan:string}>
 */
function perizinan_folders(string $sort = 'desc'): array
{
    $pdo = Database::getInstance()->getConnection();
    $direction = strtolower($sort) === 'asc' ? 'ASC' : 'DESC';

    $sql = "SELECT tanggal_acara,
                   COUNT(*) AS total,
                   GROUP_CONCAT(CONCAT(nama, ' (', nim, ')') ORDER BY nama ASC SEPARATOR '||') AS ringkasan
            FROM perizinan
            GROUP BY tanggal_acara
            ORDER BY tanggal_acara {$direction}";

    $rows = $pdo->query($sql)->fetchAll();

    foreach ($rows as &$r) {
        $raw = (string) ($r['ringkasan'] ?? '');
        $r['names'] = $raw !== '' ? explode('||', $raw) : [];
        $r['total'] = (int) $r['total'];
    }

    return $rows;
}

/**
 * Global counters used by the dashboard header tiles.
 *
 * @return array{total_folders:int, total_izin:int, total_bukti:int, total_mahasiswa:int}
 */
function perizinan_totals(): array
{
    $pdo = Database::getInstance()->getConnection();

    $folders = (int) $pdo->query('SELECT COUNT(DISTINCT tanggal_acara) FROM perizinan')->fetchColumn();
    $izin = (int) $pdo->query('SELECT COUNT(*) FROM perizinan')->fetchColumn();
    $bukti = (int) $pdo->query('SELECT COUNT(*) FROM bukti_dokumen')->fetchColumn();
    $mahasiswa = (int) $pdo->query('SELECT COUNT(DISTINCT nim) FROM perizinan')->fetchColumn();

    return [
        'total_folders'   => $folders,
        'total_izin'      => $izin,
        'total_bukti'     => $bukti,
        'total_mahasiswa' => $mahasiswa,
    ];
}

/**
 * List all students for a specific tanggal_acara.
 */
function perizinan_by_tanggal_acara(string $tanggalAcara): array
{
    $pdo = Database::getInstance()->getConnection();

    $stmt = $pdo->prepare('SELECT p.*,
                                  COUNT(b.id) AS total_bukti,
                                  GROUP_CONCAT(b.id SEPARATOR ",") AS bukti_ids,
                                  GROUP_CONCAT(b.nama_file SEPARATOR "||") AS bukti_names,
                                  GROUP_CONCAT(b.path_file SEPARATOR "||") AS bukti_paths,
                                  GROUP_CONCAT(b.ukuran SEPARATOR ",") AS bukti_sizes
                           FROM perizinan p
                           LEFT JOIN bukti_dokumen b ON b.perizinan_id = p.id
                           WHERE p.tanggal_acara = :acara
                           GROUP BY p.id
                           ORDER BY p.nama ASC');
    $stmt->execute(['acara' => $tanggalAcara]);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$r) {
        $r['bukti'] = [];
        if (!empty($r['bukti_ids'])) {
            $ids = explode(',', (string) $r['bukti_ids']);
            $names = explode('||', (string) $r['bukti_names']);
            $paths = explode('||', (string) $r['bukti_paths']);
            $sizes = explode(',', (string) $r['bukti_sizes']);
            foreach ($ids as $i => $bid) {
                $r['bukti'][] = [
                    'id'        => (int) $bid,
                    'nama_file' => $names[$i] ?? '',
                    'path_file' => $paths[$i] ?? '',
                    'ukuran'    => (int) ($sizes[$i] ?? 0),
                ];
            }
        }
    }

    return $rows;
}

/**
 * Distinct event dates for filter dropdowns (newest first).
 *
 * @return array<int, string>
 */
function perizinan_event_dates(): array
{
    $pdo = Database::getInstance()->getConnection();
    return $pdo->query('SELECT DISTINCT tanggal_acara FROM perizinan ORDER BY tanggal_acara DESC')
        ->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Search and filter perizinan records.
 *
 * @param array{q?:string, tanggal_acara?:string, dari?:string, sampai?:string} $filters
 * @return array<int, array<string, mixed>>
 */
function perizinan_search(array $filters): array
{
    $pdo = Database::getInstance()->getConnection();

    $conditions = [];
    $params = [];

    // 1. Free-text keyword across nama, nim, alasan, and dates
    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';

        // Native prepares disallow reusing a named placeholder, so bind one per column.
        $params['q_nama'] = $like;
        $params['q_nim'] = $like;
        $params['q_alasan'] = $like;
        $params['q_tacara'] = $like;
        $params['q_tizin'] = $like;

        $textConds = [
            'p.nama LIKE :q_nama',
            'p.nim LIKE :q_nim',
            'p.alasan LIKE :q_alasan',
            'CAST(p.tanggal_acara AS CHAR) LIKE :q_tacara',
            'CAST(p.tanggal_izin AS CHAR) LIKE :q_tizin',
        ];

        $monthMap = [
            'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
            'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
            'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
        ];

        $lowerQ = mb_strtolower($q, 'UTF-8');
        foreach ($monthMap as $monthName => $monthNum) {
            if (!str_contains($lowerQ, $monthName)) {
                continue;
            }

            $monthKeyA = 'q_month_acara_' . $monthNum;
            $monthKeyI = 'q_month_izin_' . $monthNum;
            $params[$monthKeyA] = $monthNum;
            $params[$monthKeyI] = $monthNum;

            $dateSubConds = [
                "(MONTH(p.tanggal_acara) = :{$monthKeyA} OR MONTH(p.tanggal_izin) = :{$monthKeyI})",
            ];

            if (preg_match('/\b(\d{1,2})\b/', $lowerQ, $dayMatch)) {
                $dayKeyA = 'q_day_acara_' . $monthNum;
                $dayKeyI = 'q_day_izin_' . $monthNum;
                $params[$dayKeyA] = (int) $dayMatch[1];
                $params[$dayKeyI] = (int) $dayMatch[1];
                $dateSubConds[] = "(DAY(p.tanggal_acara) = :{$dayKeyA} OR DAY(p.tanggal_izin) = :{$dayKeyI})";
            }

            if (preg_match('/\b(20\d\d)\b/', $lowerQ, $yearMatch)) {
                $yearKeyA = 'q_year_acara_' . $monthNum;
                $yearKeyI = 'q_year_izin_' . $monthNum;
                $params[$yearKeyA] = (int) $yearMatch[1];
                $params[$yearKeyI] = (int) $yearMatch[1];
                $dateSubConds[] = "(YEAR(p.tanggal_acara) = :{$yearKeyA} OR YEAR(p.tanggal_izin) = :{$yearKeyI})";
            }

            $textConds[] = '(' . implode(' AND ', $dateSubConds) . ')';
            break;
        }

        $conditions[] = '(' . implode(' OR ', $textConds) . ')';
    }

    // 2. Exact event date
    $acara = trim((string) ($filters['tanggal_acara'] ?? ''));
    if ($acara !== '') {
        $conditions[] = 'p.tanggal_acara = :f_acara';
        $params['f_acara'] = $acara;
    }

    // 3. Tanggal izin range (inclusive)
    $dari = trim((string) ($filters['dari'] ?? ''));
    if ($dari !== '') {
        $conditions[] = 'p.tanggal_izin >= :f_dari';
        $params['f_dari'] = $dari;
    }

    $sampai = trim((string) ($filters['sampai'] ?? ''));
    if ($sampai !== '') {
        $conditions[] = 'p.tanggal_izin <= :f_sampai';
        $params['f_sampai'] = $sampai;
    }

    $whereSql = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT p.*,
                   COUNT(b.id) AS total_bukti,
                   GROUP_CONCAT(b.id SEPARATOR ',') AS bukti_ids,
                   GROUP_CONCAT(b.nama_file SEPARATOR '||') AS bukti_names,
                   GROUP_CONCAT(b.path_file SEPARATOR '||') AS bukti_paths,
                   GROUP_CONCAT(b.ukuran SEPARATOR ',') AS bukti_sizes
            FROM perizinan p
            LEFT JOIN bukti_dokumen b ON b.perizinan_id = p.id
            {$whereSql}
            GROUP BY p.id
            ORDER BY p.tanggal_acara DESC, p.nama ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$r) {
        $r['total_bukti'] = (int) $r['total_bukti'];
        $r['bukti'] = [];
        if (!empty($r['bukti_ids'])) {
            $ids = explode(',', (string) $r['bukti_ids']);
            $names = explode('||', (string) $r['bukti_names']);
            $paths = explode('||', (string) $r['bukti_paths']);
            $sizes = explode(',', (string) $r['bukti_sizes']);
            foreach ($ids as $i => $bid) {
                $r['bukti'][] = [
                    'id'        => (int) $bid,
                    'nama_file' => $names[$i] ?? '',
                    'path_file' => $paths[$i] ?? '',
                    'ukuran'    => (int) ($sizes[$i] ?? 0),
                ];
            }
        }
    }

    return $rows;
}

/**
 * Build a period WHERE clause on tanggal_acara from dari/sampai filters.
 *
 * @param array{dari?:string, sampai?:string} $filters
 * @return array{0:string, 1:array<string, string>}
 */
function perizinan_period_where(array $filters): array
{
    $conditions = [];
    $params = [];

    $dari = trim((string) ($filters['dari'] ?? ''));
    if ($dari !== '') {
        $conditions[] = 'tanggal_acara >= :p_dari';
        $params['p_dari'] = $dari;
    }

    $sampai = trim((string) ($filters['sampai'] ?? ''));
    if ($sampai !== '') {
        $conditions[] = 'tanggal_acara <= :p_sampai';
        $params['p_sampai'] = $sampai;
    }

    return [$conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '', $params];
}

/**
 * Summary metrics for the rekap page.
 *
 * @param array{dari?:string, sampai?:string} $filters
 * @return array{total_izin:int, total_acara:int, total_mahasiswa:int, rata_rata:float}
 */
function perizinan_rekap_metrics(array $filters = []): array
{
    $pdo = Database::getInstance()->getConnection();
    [$whereSql, $params] = perizinan_period_where($filters);

    $stmt = $pdo->prepare("SELECT COUNT(*) AS total_izin,
                                  COUNT(DISTINCT tanggal_acara) AS total_acara,
                                  COUNT(DISTINCT nim) AS total_mahasiswa
                           FROM perizinan
                           {$whereSql}");
    $stmt->execute($params);
    $row = $stmt->fetch() ?: [];

    $totalIzin = (int) ($row['total_izin'] ?? 0);
    $totalAcara = (int) ($row['total_acara'] ?? 0);

    return [
        'total_izin'      => $totalIzin,
        'total_acara'     => $totalAcara,
        'total_mahasiswa' => (int) ($row['total_mahasiswa'] ?? 0),
        'rata_rata'       => $totalAcara > 0 ? round($totalIzin / $totalAcara, 1) : 0.0,
    ];
}

/**
 * Rank students by how often they requested permission.
 *
 * @param array{dari?:string, sampai?:string} $filters
 * @return array<int, array{nim:string, nama:string, frekuensi:int, tanggal_list:array<int,string>}>
 */
function perizinan_frekuensi_mahasiswa(array $filters = [], int $limit = 10): array
{
    $pdo = Database::getInstance()->getConnection();
    [$whereSql, $params] = perizinan_period_where($filters);

    $limit = max(1, $limit);

    $sql = "SELECT nim,
                   MAX(nama) AS nama,
                   COUNT(*) AS frekuensi,
                   GROUP_CONCAT(DISTINCT tanggal_acara ORDER BY tanggal_acara DESC SEPARATOR '||') AS tanggal_raw
            FROM perizinan
            {$whereSql}
            GROUP BY nim
            ORDER BY frekuensi DESC, nama ASC
            LIMIT {$limit}";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$r) {
        $raw = (string) ($r['tanggal_raw'] ?? '');
        $r['frekuensi'] = (int) $r['frekuensi'];
        $r['tanggal_list'] = $raw !== '' ? explode('||', $raw) : [];
        unset($r['tanggal_raw']);
    }

    return $rows;
}

/**
 * Permits grouped per event date, ascending, with bar percentage.
 *
 * @param array{dari?:string, sampai?:string} $filters
 * @return array<int, array{tanggal_acara:string, total:int, persen:float}>
 */
function perizinan_statistik_tanggal(array $filters = []): array
{
    $pdo = Database::getInstance()->getConnection();
    [$whereSql, $params] = perizinan_period_where($filters);

    $stmt = $pdo->prepare("SELECT tanggal_acara, COUNT(*) AS total
                           FROM perizinan
                           {$whereSql}
                           GROUP BY tanggal_acara
                           ORDER BY tanggal_acara ASC");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $max = 0;
    foreach ($rows as $r) {
        $max = max($max, (int) $r['total']);
    }

    foreach ($rows as &$r) {
        $r['total'] = (int) $r['total'];
        $r['persen'] = $max > 0 ? round(($r['total'] / $max) * 100, 1) : 0.0;
    }

    return $rows;
}

/**
 * Full permit rows for the rekap table, newest event first.
 *
 * @param array{dari?:string, sampai?:string} $filters
 * @return array<int, array<string, mixed>>
 */
function perizinan_rekap_rows(array $filters = []): array
{
    $pdo = Database::getInstance()->getConnection();
    [$whereSql, $params] = perizinan_period_where($filters);

    $sql = "SELECT p.*, COUNT(b.id) AS total_bukti
            FROM perizinan p
            LEFT JOIN bukti_dokumen b ON b.perizinan_id = p.id
            {$whereSql}
            GROUP BY p.id
            ORDER BY p.tanggal_acara DESC, p.nama ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$r) {
        $r['total_bukti'] = (int) $r['total_bukti'];
    }

    return $rows;
}
