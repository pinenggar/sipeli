<?php
/**
 * Render printable HTML for one event-date folder report.
 *
 * @param string               $tanggalAcara YYYY-MM-DD
 * @param array<int, array>    $rows
 * @param array<string, mixed> $meta
 * @return string
 */
function render_pdf_folder_html(string $tanggalAcara, array $rows, array $meta = []): string
{
    $appName = e(APP_NAME);
    $subTitle = e(APP_SUBTITLE);
    $tanggalId = e(format_tanggal_id($tanggalAcara));
    $cetakPada = e(date('d/m/Y H:i:s'));
    $totalIzin = count($rows);

    $totalBukti = 0;
    foreach ($rows as $r) {
        $totalBukti += count($r['bukti'] ?? []);
    }

    $tbody = '';
    if (empty($rows)) {
        $tbody = '<tr><td colspan="6" class="center muted" style="padding: 24px;">Tidak ada mahasiswa yang mengajukan izin untuk tanggal acara ini.</td></tr>';
    } else {
        foreach ($rows as $i => $r) {
            $no = $i + 1;
            $nama = e($r['nama']);
            $nim = e($r['nim']);
            $tIzin = e(format_tanggal_short($r['tanggal_izin']));
            $alasan = nl2br(e($r['alasan']));
            $nBukti = count($r['bukti'] ?? []);
            $buktiBadge = $nBukti > 0
                ? '<span class="badge badge-ok">Ada (' . $nBukti . ' berkas)</span>'
                : '<span class="badge badge-muted">Tidak ada</span>';

            $tbody .= <<<HTML
            <tr>
                <td class="center tight">{$no}</td>
                <td>
                    <strong>{$nama}</strong>
                </td>
                <td class="tight mono">{$nim}</td>
                <td class="tight">{$tIzin}</td>
                <td class="alasan">{$alasan}</td>
                <td class="center tight">{$buktiBadge}</td>
            </tr>
HTML;
        }
    }

    return <<<HTML
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Perizinan - {$tanggalAcara}</title>
    <style>
        @page {
            margin: 28mm 16mm 22mm 16mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5pt;
            color: #1e293b;
            line-height: 1.45;
        }
        .header {
            border-bottom: 2.5px solid #4f46e5;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .brand {
            font-size: 15pt;
            font-weight: bold;
            color: #1e1b4b;
            letter-spacing: -0.3px;
        }
        .subbrand {
            font-size: 9.5pt;
            color: #4f46e5;
            font-weight: bold;
            margin-top: 1px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .meta-line {
            font-size: 8pt;
            color: #64748b;
            margin-top: 4px;
        }
        .title-block {
            background: #f8fafc;
            border-left: 4px solid #4f46e5;
            padding: 8px 12px;
            margin-bottom: 14px;
        }
        .title-block h1 {
            font-size: 12pt;
            margin: 0;
            color: #0f172a;
        }
        .title-block p {
            margin: 3px 0 0 0;
            font-size: 8.5pt;
            color: #475569;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        table.data th {
            background: #eef2ff;
            color: #312e81;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 7px 8px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }
        table.data td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            font-size: 8.5pt;
            vertical-align: top;
        }
        table.data tr:nth-child(even) td {
            background: #fbfcfe;
        }
        .tight { width: 1%; white-space: nowrap; }
        .center { text-align: center; }
        .mono { font-family: monospace; font-size: 8pt; }
        .muted { color: #64748b; }
        .alasan { line-height: 1.35; color: #334155; }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 7.5pt;
            font-weight: bold;
        }
        .badge-ok { background: #d1fae5; color: #065f46; }
        .badge-muted { background: #f1f5f9; color: #64748b; }
        .summary-box {
            margin-top: 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 8px 12px;
            font-size: 8.5pt;
        }
        .summary-box table { width: 100%; }
        .summary-box td { padding: 2px 6px; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <div class="brand">{$appName}</div>
                    <div class="subbrand">{$subTitle}</div>
                    <div class="meta-line">Dokumen Resmi Rekap Perizinan Peserta Kaderisasi</div>
                </td>
                <td style="text-align: right; vertical-align: bottom;">
                    <div class="meta-line">Dicetak: {$cetakPada}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="title-block">
        <h1>LAPORAN PERIZINAN TANGGAL ACARA</h1>
        <p><strong>{$tanggalId}</strong> &bull; Total Mahasiswa Izin: <strong>{$totalIzin}</strong> orang &bull; Total Bukti: <strong>{$totalBukti}</strong> berkas</p>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th class="center tight">No</th>
                <th>Nama Mahasiswa</th>
                <th class="tight">NIM</th>
                <th class="tight">Tanggal Izin</th>
                <th>Alasan</th>
                <th class="center tight">Bukti</th>
            </tr>
        </thead>
        <tbody>
            {$tbody}
        </tbody>
    </table>

    <div class="summary-box">
        <table>
            <tr>
                <td style="width: 60%; vertical-align: top;">
                    <strong>Catatan:</strong> Data di atas merupakan perizinan sah yang telah diverifikasi oleh panitia kaderisasi beserta dokumen bukti yang tersimpan dalam sistem.
                </td>
                <td style="width: 40%; text-align: right; vertical-align: top;">
                    <div class="muted">Penanggung Jawab Kaderisasi,</div>
                    <div style="height: 38px;"></div>
                    <div><strong>Sie Perizinan &amp; Presensi</strong></div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
HTML;
}
