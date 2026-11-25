<?php
/**
 * Render printable HTML for rekapitulasi report.
 *
 * @param array{total_izin:int, total_acara:int, total_mahasiswa:int, rata_rata:float} $metrics
 * @param array<int, array> $groupedDates
 * @param array<int, array> $topStudents
 * @param array<int, array> $rows
 * @param array{dari?:string, sampai?:string} $filters
 * @return string
 */
function render_pdf_rekap_html(array $metrics, array $groupedDates, array $topStudents, array $rows, array $filters = []): string
{
    $appName = e(APP_NAME);
    $subTitle = e(APP_SUBTITLE);
    $cetakPada = e(date('d/m/Y H:i:s'));

    $periodeLabel = 'Semua Periode Kaderisasi';
    if (!empty($filters['dari']) && !empty($filters['sampai'])) {
        $periodeLabel = format_tanggal_short($filters['dari']) . ' s/d ' . format_tanggal_short($filters['sampai']);
    } elseif (!empty($filters['dari'])) {
        $periodeLabel = 'Mulai ' . format_tanggal_short($filters['dari']);
    } elseif (!empty($filters['sampai'])) {
        $periodeLabel = 'Sampai ' . format_tanggal_short($filters['sampai']);
    }
    $periodeLabel = e($periodeLabel);

    // Top students rows
    $topRows = '';
    if (empty($topStudents)) {
        $topRows = '<tr><td colspan="4" class="center muted">Tidak ada data mahasiswa.</td></tr>';
    } else {
        foreach ($topStudents as $i => $s) {
            $rank = $i + 1;
            $nama = e($s['nama']);
            $nim = e($s['nim']);
            $frek = e((string) $s['frekuensi']);
            $tList = array_map(static fn ($d) => format_tanggal_short($d), $s['tanggal_list'] ?? []);
            $tJoined = e(implode(', ', $tList));

            $topRows .= <<<HTML
            <tr>
                <td class="center tight">{$rank}</td>
                <td><strong>{$nama}</strong></td>
                <td class="tight mono">{$nim}</td>
                <td class="center tight"><strong>{$frek}</strong> kali</td>
                <td style="font-size: 8pt; color: #475569;">{$tJoined}</td>
            </tr>
HTML;
        }
    }

    // Detail rows
    $detailRows = '';
    if (empty($rows)) {
        $detailRows = '<tr><td colspan="6" class="center muted" style="padding: 20px;">Tidak ada data perizinan pada periode ini.</td></tr>';
    } else {
        foreach ($rows as $i => $r) {
            $no = $i + 1;
            $tAcara = e(format_tanggal_short($r['tanggal_acara']));
            $nama = e($r['nama']);
            $nim = e($r['nim']);
            $tIzin = e(format_tanggal_short($r['tanggal_izin']));
            $alasan = nl2br(e($r['alasan']));
            $nBukti = (int) ($r['total_bukti'] ?? 0);
            $buktiBadge = $nBukti > 0 ? "{$nBukti} file" : "-";

            $detailRows .= <<<HTML
            <tr>
                <td class="center tight">{$no}</td>
                <td class="tight"><strong>{$tAcara}</strong></td>
                <td><strong>{$nama}</strong></td>
                <td class="tight mono">{$nim}</td>
                <td class="tight">{$tIzin}</td>
                <td class="alasan">{$alasan}</td>
                <td class="center tight">{$buktiBadge}</td>
            </tr>
HTML;
        }
    }

    $totalIzinFmt = number_format($metrics['total_izin'], 0, ',', '.');
    $totalAcaraFmt = number_format($metrics['total_acara'], 0, ',', '.');
    $rataRataFmt = number_format($metrics['rata_rata'], 1, ',', '.');
    $totalMhsFmt = number_format($metrics['total_mahasiswa'], 0, ',', '.');

    return <<<HTML
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi Perizinan</title>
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
            margin-bottom: 12px;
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
        .kpi-table {
            width: 100%;
            margin-bottom: 14px;
            border-collapse: separate;
            border-spacing: 6px;
        }
        .kpi-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: center;
        }
        .kpi-label { font-size: 7.5pt; color: #64748b; text-transform: uppercase; font-weight: bold; }
        .kpi-value { font-size: 14pt; font-weight: bold; color: #1e1b4b; margin: 3px 0; }
        .kpi-sub { font-size: 7.5pt; color: #94a3b8; }
        h2.sec-title {
            font-size: 10pt;
            color: #1e1b4b;
            margin: 14px 0 6px 0;
            padding-bottom: 3px;
            border-bottom: 1px solid #e2e8f0;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        table.data th {
            background: #eef2ff;
            color: #312e81;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }
        table.data td {
            padding: 5px 8px;
            border: 1px solid #e2e8f0;
            font-size: 8.5pt;
            vertical-align: top;
        }
        table.data tr:nth-child(even) td { background: #fbfcfe; }
        .tight { width: 1%; white-space: nowrap; }
        .center { text-align: center; }
        .mono { font-family: monospace; font-size: 8pt; }
        .muted { color: #64748b; }
        .alasan { line-height: 1.3; font-size: 8pt; color: #334155; }
        .summary-box {
            margin-top: 16px;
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
                    <div class="meta-line">Dokumen Resmi Rekapitulasi &amp; Statistik Perizinan</div>
                </td>
                <td style="text-align: right; vertical-align: bottom;">
                    <div class="meta-line">Dicetak: {$cetakPada}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="title-block">
        <h1>REKAPITULASI KESELURUHAN PERIZINAN</h1>
        <p>Periode: <strong>{$periodeLabel}</strong></p>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Total Izin</div>
                <div class="kpi-value">{$totalIzinFmt}</div>
                <div class="kpi-sub">Pengajuan</div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Tanggal Acara</div>
                <div class="kpi-value">{$totalAcaraFmt}</div>
                <div class="kpi-sub">Agenda</div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Rata-rata</div>
                <div class="kpi-value">{$rataRataFmt}</div>
                <div class="kpi-sub">Izin per Acara</div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Mahasiswa Unik</div>
                <div class="kpi-value">{$totalMhsFmt}</div>
                <div class="kpi-sub">Orang</div>
            </td>
        </tr>
    </table>

    <h2 class="sec-title">Mahasiswa Paling Sering Izin (Top 10)</h2>
    <table class="data" style="margin-bottom: 12px;">
        <thead>
            <tr>
                <th class="center tight">#</th>
                <th>Nama Mahasiswa</th>
                <th class="tight">NIM</th>
                <th class="center tight">Frekuensi</th>
                <th>Tanggal Acara Terkait</th>
            </tr>
        </thead>
        <tbody>
            {$topRows}
        </tbody>
    </table>

    <h2 class="sec-title">Daftar Lengkap Perizinan</h2>
    <table class="data">
        <thead>
            <tr>
                <th class="center tight">No</th>
                <th class="tight">Tgl Acara</th>
                <th>Nama</th>
                <th class="tight">NIM</th>
                <th class="tight">Tgl Izin</th>
                <th>Alasan</th>
                <th class="center tight">Bukti</th>
            </tr>
        </thead>
        <tbody>
            {$detailRows}
        </tbody>
    </table>

    <div class="summary-box">
        <table>
            <tr>
                <td style="width: 60%; vertical-align: top;">
                    <strong>Pengesahan:</strong> Laporan ini merangkum seluruh perizinan kaderisasi yang tercatat dan terverifikasi dalam sistem.
                </td>
                <td style="width: 40%; text-align: right; vertical-align: top;">
                    <div class="muted">Ketua Pelaksana Kaderisasi,</div>
                    <div style="height: 38px;"></div>
                    <div><strong>Koordinator Sie Acara &amp; Perizinan</strong></div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
HTML;
}
