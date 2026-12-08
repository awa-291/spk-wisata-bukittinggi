<?php
require_once __DIR__ . '/config.php';

$pdo = db();

// Helper aman mendeteksi atribut Cost / Benefit dari kolom database apapun namanya
function jenis_kriteria(array $k): string {
    $raw = $k['jenis'] ?? $k['atribut'] ?? $k['sifat'] ?? $k['tipe'] ?? '';
    $val = strtolower(trim((string)$raw));
    if ($val === 'cost' || $val === 'benefit') {
        return $val;
    }
    $nama = mb_strtolower($k['nama_kriteria'] ?? '');
    if (str_contains($nama, 'harga') || str_contains($nama, 'biaya') || str_contains($nama, 'tarif') || str_contains($nama, 'jarak')) {
        return 'cost';
    }
    return 'benefit';
}

// Helper format nilai asli agar mudah dibaca orang awam
function format_nilai_awam(string $nama_kriteria, float $nilai, array $dest): string {
    $kname = mb_strtolower($nama_kriteria);
    if (str_contains($kname, 'harga') || str_contains($kname, 'biaya') || str_contains($kname, 'tarif')) {
        $harga = (int)$dest['harga_tiket'];
        return $harga === 0 ? 'Gratis' : 'Rp ' . number_format($harga, 0, ',', '.');
    }
    if (str_contains($kname, 'jarak')) {
        return number_format((float)$dest['jarak'], 1, ',', '.') . ' km';
    }
    $s = (int)round($nilai);
    return match ($s) {
        5 => 'Sangat Baik (5/5)',
        4 => 'Baik (4/5)',
        3 => 'Cukup (3/5)',
        2 => 'Kurang (2/5)',
        default => 'Terbatas (' . $s . '/5)',
    };
}

// Ambil seluruh destinasi dan kriteria dari database
$destinasi_all = $pdo->query("SELECT * FROM destinasi ORDER BY id_destinasi ASC")->fetchAll();
$kriteria_all  = $pdo->query("SELECT * FROM kriteria ORDER BY id_kriteria ASC")->fetchAll();

// Ambil matriks nilai X_ij
$nilai_raw = [];
foreach ($pdo->query("SELECT id_destinasi, id_kriteria, nilai FROM nilai")->fetchAll() as $row) {
    $nilai_raw[(int)$row['id_destinasi']][(int)$row['id_kriteria']] = (float)$row['nilai'];
}

// Nilai awal slider berdasarkan bobot default di database (skala 1 - 5)
$default_sliders = [];
foreach ($kriteria_all as $k) {
    $kid = (int)$k['id_kriteria'];
    $b   = (float)($k['bobot'] ?? 0.2);
    $lvl = (int)round($b * 15);
    $default_sliders[$kid] = max(1, min(5, $lvl));
}

// Default: semua destinasi & semua kriteria tercentang di awal
$selected_destinasi = array_map(fn($d) => (int)$d['id_destinasi'], $destinasi_all);
$selected_kriteria  = array_map(fn($k) => (int)$k['id_kriteria'], $kriteria_all);
$user_sliders       = $default_sliders;
$error_msg          = '';
$hasil_ranking      = [];
$bobot_norm         = [];
$matriks_norm       = [];
$sudah_dihitung     = false;

// Proses perhitungan SAW saat tombol "Hitung Rekomendasi" ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hitung') {
    $posted_d = $_POST['destinasi'] ?? [];
    $posted_k = $_POST['kriteria'] ?? [];
    $posted_w = $_POST['bobot'] ?? [];

    $selected_destinasi = array_values(array_unique(array_map('intval', $posted_d)));
    $selected_kriteria  = array_values(array_unique(array_map('intval', $posted_k)));

    foreach ($kriteria_all as $k) {
        $kid = (int)$k['id_kriteria'];
        $val = isset($posted_w[$kid]) ? (int)$posted_w[$kid] : $default_sliders[$kid];
        $user_sliders[$kid] = max(1, min(5, $val));
    }

    if (count($selected_destinasi) < 2) {
        $error_msg = 'Pilih minimal 2 destinasi wisata pada Langkah 01 agar dapat dibandingkan.';
    } elseif (count($selected_kriteria) < 1) {
        $error_msg = 'Pilih minimal 1 kriteria penilaian pada Langkah 02 terlebih dahulu.';
    } else {
        $destinasi_aktif = array_values(array_filter(
            $destinasi_all,
            fn($d) => in_array((int)$d['id_destinasi'], $selected_destinasi, true)
        ));

        $kriteria_aktif = array_values(array_filter(
            $kriteria_all,
            fn($k) => in_array((int)$k['id_kriteria'], $selected_kriteria, true)
        ));

        $sum_slider = 0;
        foreach ($kriteria_aktif as $k) {
            $sum_slider += $user_sliders[(int)$k['id_kriteria']];
        }
        foreach ($kriteria_aktif as $k) {
            $kid = (int)$k['id_kriteria'];
            $bobot_norm[$kid] = $sum_slider > 0 ? ($user_sliders[$kid] / $sum_slider) : (1 / count($kriteria_aktif));
        }

        $destinasi_valid = [];
        foreach ($destinasi_aktif as $d) {
            $did = (int)$d['id_destinasi'];
            $lengkap = true;
            foreach ($kriteria_aktif as $k) {
                $kid_cek = (int)$k['id_kriteria'];
                $val_cek = $nilai_raw[$did][$kid_cek] ?? null;
                // Nilai kosong, atau nilai 0 pada kriteria benefit, dianggap BELUM lengkap
                // (nilai 0 pada cost, mis. tiket gratis, tetap sah)
                if ($val_cek === null || (jenis_kriteria($k) === 'benefit' && $val_cek <= 0)) {
                    $lengkap = false;
                    break;
                }
            }
            if ($lengkap) {
                $destinasi_valid[] = $d;
            }
        }

        if (count($destinasi_valid) < 2) {
            $error_msg = 'Minimal 2 destinasi terpilih harus memiliki data penilaian lengkap.';
        } else {
            $extrema = [];
            foreach ($kriteria_aktif as $k) {
                $kid  = (int)$k['id_kriteria'];
                $vals = array_map(fn($d) => $nilai_raw[(int)$d['id_destinasi']][$kid], $destinasi_valid);
                $extrema[$kid] = [
                    'min' => min($vals),
                    'max' => max($vals),
                ];
            }

            foreach ($destinasi_valid as $d) {
                $did        = (int)$d['id_destinasi'];
                $total      = 0.0;
                $keunggulan = [];

                foreach ($kriteria_aktif as $k) {
                    $kid   = (int)$k['id_kriteria'];
                    $x_ij  = $nilai_raw[$did][$kid];
                    $jenis = jenis_kriteria($k);

                    if ($jenis === 'cost') {
                        $min_val = $extrema[$kid]['min'];
                        $r_ij    = ($x_ij > 0) ? ($min_val / $x_ij) : 1.0;
                    } else {
                        $max_val = $extrema[$kid]['max'];
                        $r_ij    = ($max_val > 0) ? ($x_ij / $max_val) : 0.0;
                    }

                    $matriks_norm[$did][$kid] = $r_ij;
                    $total += $bobot_norm[$kid] * $r_ij;

                    // Catat alasan keunggulan yang mudah dipahami pengguna awam
                    if ($r_ij >= 0.85) {
                        $label_asli = format_nilai_awam($k['nama_kriteria'], $x_ij, $d);
                        $keunggulan[] = mb_strtolower($k['nama_kriteria']) . ' (' . $label_asli . ')';
                    }
                }

                $hasil_ranking[] = [
                    'id_destinasi' => $did,
                    'nama'         => $d['nama'],
                    'lokasi'       => $d['lokasi'],
                    'harga_tiket'  => (int)$d['harga_tiket'],
                    'jarak'        => (float)$d['jarak'],
                    'skor'         => $total,
                    'persen'       => round($total * 100),
                    'keunggulan'   => array_slice($keunggulan, 0, 3),
                    'raw_row'      => $d,
                ];
            }

            usort($hasil_ranking, fn($a, $b) => $b['skor'] <=> $a['skor']);
            $sudah_dihitung = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekomendasi Wisata — JELAJAH. Bukittinggi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600;1,700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-cream: #FFF1E2;
            --bg-card: #FFF8F0;
            --bg-tint: #F5E2CE;
            --marun: #8F2424;
            --marun-dark: #70201E;
            --ink-title: #4A2119;
            --ink-body: #70452E;
            --border-warm: #DEC2A8;
            --btn-sand: #E6CBB2;
        }

        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html { scroll-behavior: smooth; }

        body {
            background-color: var(--bg-cream);
            color: var(--ink-body);
            font-family: 'Poppins', sans-serif;
            font-size: 14.5px;
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }

        .serif {
            font-family: 'Cormorant Garamond', Georgia, serif;
            color: var(--ink-title);
        }

        .wrap {
            max-width: 1120px;
            margin: 0 auto;
            padding: 0 32px;
        }

        @media (max-width: 680px) {
            .wrap { padding: 0 20px; }
        }

        /* 1. NAVBAR BERSIH */
        .top-nav {
            position: sticky;
            top: 0;
            z-index: 100;
            background-color: rgba(255, 241, 226, 0.96);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border-warm);
        }

        .nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 70px;
        }

        .brand-logo {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 700;
            font-size: 1.45rem;
            letter-spacing: 0.06em;
            color: var(--ink-title);
            text-decoration: none;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 32px;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--ink-body);
            font-size: 0.85rem;
            font-weight: 500;
            padding: 6px 0;
            border-bottom: 1.5px solid transparent;
            transition: 0.2s;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: var(--ink-title);
            font-weight: 600;
            border-bottom-color: var(--marun);
        }

        @media (max-width: 640px) {
            .nav-links { gap: 16px; }
            .nav-links a { font-size: 0.8rem; }
        }

        /* 2. PAGE HEADER */
        .page-header {
            padding: 56px 0 46px;
            border-bottom: 1px solid var(--border-warm);
        }

        .kicker {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--marun);
            margin-bottom: 12px;
            display: block;
        }

        .page-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2.6rem, 4.6vw, 3.7rem);
            font-weight: 700;
            line-height: 1.06;
            color: var(--ink-title);
            margin-bottom: 16px;
        }

        .page-sub {
            font-size: 0.92rem;
            color: var(--ink-body);
            max-width: 540px;
        }

        /* 3. LAYOUT 2 KOLOM */
        .workspace-sec {
            padding: 64px 0 76px;
        }

        .workspace-grid {
            display: grid;
            grid-template-columns: 260px 1fr;
            gap: 56px;
            align-items: start;
        }

        @media (max-width: 900px) {
            .workspace-grid {
                grid-template-columns: 1fr;
                gap: 36px;
            }
        }

        .steps-sidebar {
            position: sticky;
            top: 98px;
        }

        @media (max-width: 900px) {
            .steps-sidebar { position: static; }
        }

        .sidebar-label {
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--marun);
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-warm);
            display: block;
        }

        .step-nav-item {
            display: flex;
            align-items: baseline;
            gap: 14px;
            padding: 14px 0;
            border-bottom: 1px solid var(--border-warm);
            text-decoration: none;
            color: var(--ink-body);
            transition: 0.2s;
        }

        .step-nav-item:hover,
        .step-nav-item.active {
            color: var(--ink-title);
        }

        .step-nav-num {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--marun);
        }

        .step-nav-text {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.22rem;
            font-weight: 600;
        }

        /* BAGIAN LANGKAH 01 - 04 */
        .step-block {
            padding-bottom: 48px;
            margin-bottom: 48px;
            border-bottom: 1px solid var(--border-warm);
        }

        .step-block:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .step-top-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .step-heading {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            font-weight: 700;
            color: var(--ink-title);
            line-height: 1.15;
            margin-bottom: 6px;
        }

        .step-desc {
            font-size: 0.86rem;
            color: var(--ink-body);
            max-width: 540px;
        }

        .btn-mini-link {
            background: none;
            border: 1px solid var(--border-warm);
            color: var(--ink-title);
            font-family: 'Poppins', sans-serif;
            font-size: 0.74rem;
            font-weight: 600;
            padding: 6px 12px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-mini-link:hover {
            background-color: var(--bg-tint);
        }

        /* CHECKBOX GRID */
        .check-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0 36px;
            border-top: 1px solid var(--border-warm);
        }

        @media (max-width: 640px) {
            .check-grid { grid-template-columns: 1fr; }
        }

        .check-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 4px;
            border-bottom: 1px solid var(--border-warm);
            cursor: pointer;
        }

        .check-left {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .check-item input[type="checkbox"] {
            width: 17px;
            height: 17px;
            margin-top: 3px;
            accent-color: var(--marun);
            cursor: pointer;
            flex-shrink: 0;
        }

        .check-title {
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--ink-title);
            display: block;
            line-height: 1.3;
        }

        .check-sub {
            font-size: 0.74rem;
            color: var(--ink-body);
            display: block;
            margin-top: 2px;
        }

        .attr-hint {
            font-size: 0.68rem;
            font-weight: 500;
            padding: 3px 8px;
            background-color: var(--bg-tint);
            color: var(--ink-body);
            text-align: right;
            line-height: 1.25;
            flex-shrink: 0;
        }

        /* SLIDER BOBOT PREFERENSI */
        .slider-list {
            border-top: 1px solid var(--border-warm);
        }

        .slider-row {
            display: grid;
            grid-template-columns: 200px 1fr 80px;
            gap: 20px;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid var(--border-warm);
            transition: opacity 0.2s;
        }

        .slider-row.disabled {
            opacity: 0.42;
            pointer-events: none;
        }

        @media (max-width: 640px) {
            .slider-row {
                grid-template-columns: 1fr;
                gap: 8px;
            }
        }

        .slider-label {
            font-size: 0.88rem;
            font-weight: 500;
            color: var(--ink-title);
        }

        input[type="range"].heritage-slider {
            -webkit-appearance: none;
            appearance: none;
            width: 100%;
            height: 4px;
            background: var(--marun);
            outline: none;
            cursor: pointer;
        }

        input[type="range"].heritage-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: var(--marun);
            border: 2px solid #FFF8F0;
            box-shadow: 0 0 0 1.5px var(--marun);
            cursor: pointer;
        }

        input[type="range"].heritage-slider::-moz-range-thumb {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: var(--marun);
            border: 2px solid #FFF8F0;
            box-shadow: 0 0 0 1.5px var(--marun);
            cursor: pointer;
        }

        .slider-pct {
            text-align: right;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--marun);
        }

        .slider-scale-legend {
            display: grid;
            grid-template-columns: 200px 1fr 80px;
            gap: 20px;
            padding-top: 10px;
        }

        @media (max-width: 640px) {
            .slider-scale-legend { grid-template-columns: 1fr; }
        }

        .legend-labels {
            display: flex;
            justify-content: space-between;
            font-size: 0.66rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--ink-body);
        }

        /* KARTU KESIMPULAN PEMENANG (RAMAH ORANG AWAM) */
        .winner-callout {
            background-color: var(--bg-card);
            border: 1.5px solid var(--marun);
            padding: 22px 24px;
            margin-bottom: 26px;
        }

        .winner-tag {
            display: inline-block;
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #FFF8F0;
            background-color: var(--marun);
            padding: 3px 10px;
            margin-bottom: 10px;
        }

        .winner-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.85rem;
            font-weight: 700;
            color: var(--ink-title);
            line-height: 1.15;
            margin-bottom: 6px;
        }

        .winner-reason {
            font-size: 0.88rem;
            color: var(--ink-body);
        }

        /* TABEL HASIL REKOMENDASI */
        .rank-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 28px;
        }

        .rank-table th {
            text-align: left;
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--ink-body);
            padding: 12px 10px;
            border-bottom: 1.5px solid var(--ink-title);
        }

        .rank-table td {
            padding: 18px 10px;
            border-bottom: 1px solid var(--border-warm);
            vertical-align: middle;
        }

        .rank-table tr.top-rank td {
            background-color: rgba(245, 226, 206, 0.55);
        }

        .rank-num {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--ink-title);
            width: 85px;
        }

        .rank-table tr.top-rank .rank-num {
            color: var(--marun);
        }

        .rank-dest-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.38rem;
            font-weight: 700;
            color: var(--ink-title);
            text-decoration: none;
        }

        .rank-dest-name:hover {
            text-decoration: underline;
        }

        .rank-dest-meta {
            font-size: 0.78rem;
            color: var(--ink-body);
            margin-top: 2px;
        }

        .rank-reason-pill {
            display: inline-block;
            font-size: 0.72rem;
            color: var(--ink-title);
            background-color: var(--bg-tint);
            padding: 2px 9px;
            margin-top: 6px;
        }

        /* PROGRESS BAR TINGKAT KESESUAIAN */
        .score-box {
            min-width: 145px;
        }

        .score-top {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 5px;
        }

        .score-pct-big {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--marun);
            line-height: 1;
        }

        .score-raw-small {
            font-size: 0.7rem;
            color: var(--ink-body);
        }

        .progress-track {
            width: 100%;
            height: 6px;
            background-color: var(--bg-tint);
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background-color: var(--marun);
        }

        .action-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }

        .btn-marun {
            background-color: var(--marun);
            color: #FFF8F0;
            padding: 11px 24px;
            border: 1.5px solid var(--marun);
            font-family: 'Poppins', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-marun:hover {
            background-color: var(--marun-dark);
            border-color: var(--marun-dark);
        }

        .btn-sand {
            background-color: var(--btn-sand);
            color: var(--ink-title);
            padding: 11px 24px;
            border: 1.5px solid var(--btn-sand);
            font-family: 'Poppins', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-sand:hover {
            background-color: #D9BA9C;
        }

        .alert-box {
            background-color: #FDE8E8;
            border: 1px solid #E5A9A9;
            color: var(--marun);
            padding: 12px 16px;
            font-size: 0.84rem;
            margin-bottom: 24px;
        }

        /* LIPATAN PENJELASAN AWAM */
        details.saw-detail {
            margin-top: 26px;
            border: 1px solid var(--border-warm);
            background-color: var(--bg-card);
            padding: 16px 20px;
        }

        details.saw-detail summary {
            cursor: pointer;
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--ink-title);
        }

        .explain-note {
            font-size: 0.8rem;
            color: var(--ink-body);
            margin-top: 10px;
            line-height: 1.55;
        }

        .mini-matrix {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            font-size: 0.78rem;
        }

        .mini-matrix th, .mini-matrix td {
            padding: 9px 10px;
            border: 1px solid var(--border-warm);
            text-align: center;
        }

        .mini-matrix th {
            background-color: var(--bg-tint);
            color: var(--ink-title);
        }

        /* 4. BAND PENJELASAN METODE SAW (#70201E) */
        .marun-band {
            background-color: var(--marun-dark);
            color: #FFF1E2;
            padding: 64px 0;
        }

        .formula-display {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(1.8rem, 3.2vw, 2.4rem);
            color: #FFF8F0;
            margin-top: 6px;
            padding-bottom: 28px;
            border-bottom: 1px solid rgba(255, 241, 226, 0.2);
            margin-bottom: 34px;
        }

        .saw-3-cols {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 32px;
        }

        @media (max-width: 800px) {
            .saw-3-cols { grid-template-columns: 1fr; }
        }

        /* 5. FOOTER */
        .editorial-footer {
            background-color: var(--marun-dark);
            color: #FFF1E2;
            padding: 52px 0 28px;
            border-top: 1px solid rgba(255, 241, 226, 0.16);
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1.3fr 0.8fr 1.2fr;
            gap: 36px;
            padding-bottom: 34px;
            border-bottom: 1px solid rgba(255, 241, 226, 0.18);
        }

        @media (max-width: 800px) {
            .footer-grid { grid-template-columns: 1fr; }
        }

        .footer-brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.55rem;
            font-weight: 700;
            color: #FFF8F0;
            margin-bottom: 10px;
        }

        .footer-col h5 {
            font-size: 0.7rem;
            letter-spacing: 0.15em;
            text-transform: uppercase;
            color: #E8C5A5;
            margin-bottom: 12px;
        }

        .footer-col ul { list-style: none; }
        .footer-col ul li { margin-bottom: 7px; }
        .footer-col ul a {
            color: #FFF1E2;
            text-decoration: none;
            font-size: 0.84rem;
        }
        .footer-col ul a:hover { color: #E8C5A5; }

        .footer-bottom {
            padding-top: 18px;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 0.76rem;
            color: #DFC0A3;
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <header class="top-nav">
        <div class="wrap nav-inner">
            <a href="index.php" class="brand-logo">JELAJAH.</a>
            <nav class="nav-links">
                <a href="index.php">Beranda</a>
                <a href="destinasi.php">Destinasi</a>
                <a href="rekomendasi.php" class="active">Rekomendasi</a>
                <a href="tentang.php">Tentang</a>
            </nav>
        </div>
    </header>

    <!-- PAGE HEADER -->
    <section class="page-header">
        <div class="wrap">
            <span class="kicker">BERANDA / REKOMENDASI</span>
            <h1 class="page-title">Temukan yang Paling<br>Sesuai.</h1>
            <p class="page-sub">
                Pilih tempat wisata yang ingin dibandingkan, tentukan hal yang paling penting bagimu, dan lihat peringkat destinasi terbaik secara otomatis.
            </p>
        </div>
    </section>

    <!-- WORKSPACE 4 LANGKAH -->
    <section class="workspace-sec">
        <div class="wrap workspace-grid">
            <!-- SIDEBAR LANGKAH -->
            <aside class="steps-sidebar">
                <span class="sidebar-label">LANGKAH</span>
                <a href="#langkah-01" class="step-nav-item active">
                    <span class="step-nav-num">01</span>
                    <span class="step-nav-text">Pilih Destinasi</span>
                </a>
                <a href="#langkah-02" class="step-nav-item">
                    <span class="step-nav-num">02</span>
                    <span class="step-nav-text">Pilih Kriteria</span>
                </a>
                <a href="#langkah-03" class="step-nav-item">
                    <span class="step-nav-num">03</span>
                    <span class="step-nav-text">Atur Prioritas</span>
                </a>
                <a href="#langkah-04" class="step-nav-item">
                    <span class="step-nav-num">04</span>
                    <span class="step-nav-text">Lihat Hasil</span>
                </a>
            </aside>

            <!-- KONTEN UTAMA -->
            <div>
                <?php if ($error_msg !== ''): ?>
                    <div class="alert-box"><?= e($error_msg) ?></div>
                <?php endif; ?>

                <form method="POST" action="rekomendasi.php#langkah-04" id="sawForm">
                    <input type="hidden" name="aksi" value="hitung">

                    <!-- LANGKAH 01: PILIH DESTINASI -->
                    <div class="step-block" id="langkah-01">
                        <div class="step-top-bar">
                            <div>
                                <span class="kicker">LANGKAH 01</span>
                                <h2 class="step-heading">Pilih Destinasi</h2>
                                <p class="step-desc" style="margin-bottom: 0;">
                                    Centang minimal 2 tempat wisata yang ingin kamu bandingkan (bisa pilih 2, 3, atau semuanya).
                                </p>
                            </div>
                            <button type="button" class="btn-mini-link" onclick="toggleAllDestinasi()">Pilih / Batal Semua</button>
                        </div>

                        <div class="check-grid">
                            <?php foreach ($destinasi_all as $d):
                                $did     = (int)$d['id_destinasi'];
                                $checked = in_array($did, $selected_destinasi, true);
                                $tiket   = ((int)$d['harga_tiket'] === 0)
                                    ? 'Gratis'
                                    : 'Rp ' . number_format((int)$d['harga_tiket'], 0, ',', '.');
                            ?>
                                <label class="check-item" for="dest_<?= $did ?>">
                                    <span class="check-left">
                                        <input type="checkbox"
                                               id="dest_<?= $did ?>"
                                               name="destinasi[]"
                                               value="<?= $did ?>"
                                               class="dest-checkbox"
                                               <?= $checked ? 'checked' : '' ?>>
                                        <span>
                                            <span class="check-title"><?= e($d['nama']) ?></span>
                                            <span class="check-sub"><?= e($d['lokasi']) ?> &bull; <?= e($tiket) ?> &bull; <?= number_format((float)$d['jarak'], 1, ',', '.') ?> km</span>
                                        </span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- LANGKAH 02: PILIH KRITERIA -->
                    <div class="step-block" id="langkah-02">
                        <div class="step-top-bar">
                            <div>
                                <span class="kicker">LANGKAH 02</span>
                                <h2 class="step-heading">Pilih Kriteria</h2>
                                <p class="step-desc" style="margin-bottom: 0;">
                                    Centang hal-hal yang menjadi pertimbanganmu saat memilih tempat liburan.
                                </p>
                            </div>
                        </div>

                        <div class="check-grid">
                            <?php foreach ($kriteria_all as $k):
                                $kid       = (int)$k['id_kriteria'];
                                $checked   = in_array($kid, $selected_kriteria, true);
                                $is_cost   = (jenis_kriteria($k) === 'cost');
                                $hint_text = $is_cost ? 'Lebih hemat / dekat lebih baik' : 'Lebih lengkap / baik lebih unggul';
                            ?>
                                <label class="check-item" for="krit_<?= $kid ?>">
                                    <span class="check-left">
                                        <input type="checkbox"
                                               id="krit_<?= $kid ?>"
                                               name="kriteria[]"
                                               value="<?= $kid ?>"
                                               class="krit-checkbox"
                                               data-kid="<?= $kid ?>"
                                               onchange="syncSliders()"
                                               <?= $checked ? 'checked' : '' ?>>
                                        <span class="check-title"><?= e($k['nama_kriteria']) ?></span>
                                    </span>
                                    <span class="attr-hint"><?= e($hint_text) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- LANGKAH 03: ATUR PRIORITAS -->
                    <div class="step-block" id="langkah-03">
                        <span class="kicker">LANGKAH 03</span>
                        <h2 class="step-heading">Atur Tingkat Prioritas</h2>
                        <p class="step-desc">
                            Geser ke kanan jika kriteria tersebut sangat penting bagimu (total prioritas otomatis dibagi 100%).
                        </p>

                        <div class="slider-list">
                            <?php foreach ($kriteria_all as $k):
                                $kid     = (int)$k['id_kriteria'];
                                $checked = in_array($kid, $selected_kriteria, true);
                                $val     = $user_sliders[$kid];
                            ?>
                                <div class="slider-row <?= $checked ? '' : 'disabled' ?>" id="row_slider_<?= $kid ?>">
                                    <label class="slider-label" for="slider_<?= $kid ?>">
                                        <?= e($k['nama_kriteria']) ?>
                                    </label>
                                    <input type="range"
                                           id="slider_<?= $kid ?>"
                                           name="bobot[<?= $kid ?>]"
                                           min="1"
                                           max="5"
                                           step="1"
                                           value="<?= $val ?>"
                                           class="heritage-slider"
                                           data-kid="<?= $kid ?>"
                                           oninput="recalcPct()">
                                    <span class="slider-pct" id="pct_<?= $kid ?>">0%</span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="slider-scale-legend">
                            <div></div>
                            <div class="legend-labels">
                                <span>KURANG PENTING</span>
                                <span>SANGAT PENTING</span>
                            </div>
                            <div></div>
                        </div>
                    </div>

                    <!-- LANGKAH 04: HASIL REKOMENDASI -->
                    <div class="step-block" id="langkah-04">
                        <span class="kicker">LANGKAH 04</span>
                        <h2 class="step-heading">Hasil Rekomendasi</h2>
                        <p class="step-desc">
                            Semakin tinggi persentase kesesuaiannya, semakin cocok destinasi tersebut dengan pilihanmu.
                        </p>

                        <?php if ($sudah_dihitung && !empty($hasil_ranking)):
                            $juara = $hasil_ranking[0];
                            $alasan_juara = !empty($juara['keunggulan'])
                                ? 'Destinasi ini unggul pada aspek ' . implode(', ', $juara['keunggulan']) . '.'
                                : 'Destinasi ini memiliki kombinasi penilaian paling seimbang sesuai prioritas yang kamu tentukan.';
                        ?>
                            <!-- KOTAK KESIMPULAN BAHASA SEDERHANA -->
                            <div class="winner-callout">
                                <span class="winner-tag">PILIHAN TERBAIK UNTUKMU</span>
                                <div class="winner-title">
                                    <?= e($juara['nama']) ?> &mdash; Tingkat Kesesuaian <?= $juara['persen'] ?>%
                                </div>
                                <p class="winner-reason"><?= e($alasan_juara) ?></p>
                            </div>
                        <?php endif; ?>

                        <table class="rank-table">
                            <thead>
                                <tr>
                                    <th>PERINGKAT</th>
                                    <th>DESTINASI</th>
                                    <th>TINGKAT KESESUAIAN</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($sudah_dihitung): ?>
                                    <?php foreach ($hasil_ranking as $idx => $row):
                                        $peringkat = $idx + 1;
                                        $harga_txt = $row['harga_tiket'] === 0
                                            ? 'Gratis'
                                            : 'Rp ' . number_format($row['harga_tiket'], 0, ',', '.');
                                        $ringkas_unggul = !empty($row['keunggulan'])
                                            ? 'Unggul di: ' . implode(', ', $row['keunggulan'])
                                            : 'Alternatif pertimbangan';
                                    ?>
                                        <tr class="<?= $peringkat === 1 ? 'top-rank' : '' ?>">
                                            <td class="rank-num">#<?= $peringkat ?></td>
                                            <td>
                                                <a href="detail_destinasi.php?id=<?= $row['id_destinasi'] ?>" class="rank-dest-name">
                                                    <?= e($row['nama']) ?>
                                                </a>
                                                <div class="rank-dest-meta">
                                                    <?= e($row['lokasi']) ?> &bull; Tiket <?= e($harga_txt) ?> &bull; Jarak <?= number_format($row['jarak'], 1, ',', '.') ?> km
                                                </div>
                                                <span class="rank-reason-pill"><?= e($ringkas_unggul) ?></span>
                                            </td>
                                            <td>
                                                <div class="score-box">
                                                    <div class="score-top">
                                                        <span class="score-pct-big"><?= $row['persen'] ?>%</span>
                                                        <span class="score-raw-small">Skor SAW: <?= number_format($row['skor'], 2, ',', '.') ?></span>
                                                    </div>
                                                    <div class="progress-track">
                                                        <div class="progress-fill" style="width: <?= min(100, max(5, $row['persen'])) ?>%;"></div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <?php
                                    $preview = array_slice($destinasi_all, 0, 3);
                                    foreach ($preview as $idx => $p):
                                    ?>
                                        <tr>
                                            <td class="rank-num">#<?= $idx + 1 ?></td>
                                            <td>
                                                <div class="rank-dest-name"><?= e($p['nama']) ?></div>
                                                <div class="rank-dest-meta">Klik "Hitung Rekomendasi" untuk melihat kecocokan</div>
                                            </td>
                                            <td style="color: var(--ink-body); font-size: 0.84rem;">Belum dihitung</td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <div class="action-row">
                            <button type="submit" class="btn-marun">Hitung Rekomendasi</button>
                            <a href="rekomendasi.php" class="btn-sand">Atur Ulang</a>
                        </div>

                        <?php if ($sudah_dihitung): ?>
                            <details class="saw-detail">
                                <summary>Lihat Perbandingan Data Asli &amp; Persentase Tiap Kriteria</summary>
                                <p class="explain-note">
                                    Tabel di bawah menampilkan data asli setiap tempat wisata beserta nilai kecocokannya (0% &ndash; 100%) pada masing-masing kriteria yang kamu pilih.
                                </p>
                                <div style="overflow-x: auto;">
                                    <table class="mini-matrix">
                                        <thead>
                                            <tr>
                                                <th style="text-align: left;">Destinasi</th>
                                                <?php foreach ($kriteria_all as $k):
                                                    $kid = (int)$k['id_kriteria'];
                                                    if (!isset($bobot_norm[$kid])) continue;
                                                    $bobot_persen = round($bobot_norm[$kid] * 100);
                                                ?>
                                                    <th>
                                                        <?= e($k['nama_kriteria']) ?><br>
                                                        <small style="font-weight: 500;">(Prioritas <?= $bobot_persen ?>%)</small>
                                                    </th>
                                                <?php endforeach; ?>
                                                <th>Total Kesesuaian</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($hasil_ranking as $row):
                                                $did = $row['id_destinasi'];
                                            ?>
                                                <tr>
                                                    <td style="text-align: left; font-weight: 600; color: var(--ink-title);"><?= e($row['nama']) ?></td>
                                                    <?php foreach ($kriteria_all as $k):
                                                        $kid = (int)$k['id_kriteria'];
                                                        if (!isset($bobot_norm[$kid])) continue;
                                                        $nilai_asli_txt = format_nilai_awam($k['nama_kriteria'], $nilai_raw[$did][$kid], $row['raw_row']);
                                                        $cocok_pct      = round(($matriks_norm[$did][$kid] ?? 0) * 100);
                                                    ?>
                                                        <td>
                                                            <strong><?= e($nilai_asli_txt) ?></strong><br>
                                                            <small style="color: var(--ink-body);">Cocok <?= $cocok_pct ?>%</small>
                                                        </td>
                                                    <?php endforeach; ?>
                                                    <td style="font-weight: 700; color: var(--marun);">
                                                        <?= $row['persen'] ?>%<br>
                                                        <small style="font-weight: 500;">(<?= number_format($row['skor'], 2, ',', '.') ?>)</small>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- BAND PENJELASAN CARA KERJA (#70201E) -->
    <section class="marun-band">
        <div class="wrap">
            <span class="kicker" style="color: #E8C5A5;">CARA KERJA SISTEM</span>
            <h2 class="serif" style="font-size: 1.9rem; color: #FFF8F0;">Bagaimana Sistem Menentukan Rekomendasi?</h2>
            <div class="formula-display">
                Perbandingan Adil &times; Prioritas Pilihanmu = Peringkat Terbaik
            </div>

            <div class="saw-3-cols">
                <div>
                    <div class="serif" style="font-size: 1.3rem; color: #E8C5A5; margin-bottom: 4px;">01</div>
                    <h4 style="font-size: 0.98rem; color: #FFF8F0; margin-bottom: 6px;">Menyamakan Skala Penilaian</h4>
                    <p style="font-size: 0.84rem; color: #F3DEC9;">
                        Harga tiket, jarak kilometer, dan kelengkapan fasilitas disetarakan ke skala 0%&ndash;100% agar adil saat dibandingkan.
                    </p>
                </div>
                <div>
                    <div class="serif" style="font-size: 1.3rem; color: #E8C5A5; margin-bottom: 4px;">02</div>
                    <h4 style="font-size: 0.98rem; color: #FFF8F0; margin-bottom: 6px;">Menyesuaikan Keinginanmu</h4>
                    <p style="font-size: 0.84rem; color: #F3DEC9;">
                        Kriteria yang kamu geser ke arah "Sangat Penting" mendapat porsi penilaian lebih besar dibanding kriteria lainnya.
                    </p>
                </div>
                <div>
                    <div class="serif" style="font-size: 1.3rem; color: #E8C5A5; margin-bottom: 4px;">03</div>
                    <h4 style="font-size: 0.98rem; color: #FFF8F0; margin-bottom: 6px;">Mengurutkan Peringkat</h4>
                    <p style="font-size: 0.84rem; color: #F3DEC9;">
                        Semua poin dijumlahkan menggunakan metode <em>Simple Additive Weighting</em> (SAW) hingga muncul peringkat #1 hingga terakhir.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="editorial-footer">
        <div class="wrap">
            <div class="footer-grid">
                <div>
                    <div class="footer-brand">JELAJAH.</div>
                    <p style="font-size: 0.84rem; color: #F3DEC9; max-width: 320px;">
                        Platform eksplorasi wisata alam Bukittinggi berbasis sistem pendukung keputusan.
                    </p>
                </div>

                <div class="footer-col">
                    <h5>NAVIGASI</h5>
                    <ul>
                        <li><a href="index.php">Beranda</a></li>
                        <li><a href="destinasi.php">Destinasi</a></li>
                        <li><a href="rekomendasi.php">Rekomendasi</a></li>
                        <li><a href="tentang.php">Tentang</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h5>METODE SAW</h5>
                    <p style="font-size: 0.84rem; color: #F3DEC9;">
                        <em>Simple Additive Weighting</em> menjumlahkan nilai kriteria yang sudah disetarakan dan dikalikan bobot prioritas, lalu mengurutkan destinasi terbaik.
                    </p>
                </div>
            </div>

            <div class="footer-bottom">
                <span>&copy; 2026 Jelajah Bukittinggi</span>
                <span>Awa Aimasugira</span>
            </div>
        </div>
    </footer>

    <script>
        function toggleAllDestinasi() {
            const boxes = document.querySelectorAll('.dest-checkbox');
            const allChecked = Array.from(boxes).every(cb => cb.checked);
            boxes.forEach(cb => cb.checked = !allChecked);
        }

        function syncSliders() {
            document.querySelectorAll('.krit-checkbox').forEach(cb => {
                const kid = cb.dataset.kid;
                const row = document.getElementById('row_slider_' + kid);
                const slider = document.getElementById('slider_' + kid);
                if (cb.checked) {
                    row.classList.remove('disabled');
                    slider.disabled = false;
                } else {
                    row.classList.add('disabled');
                    slider.disabled = true;
                }
            });
            recalcPct();
        }

        function recalcPct() {
            let total = 0;
            const activeSliders = [];
            document.querySelectorAll('.krit-checkbox').forEach(cb => {
                const kid = cb.dataset.kid;
                const slider = document.getElementById('slider_' + kid);
                const pctEl = document.getElementById('pct_' + kid);
                if (cb.checked) {
                    const val = parseFloat(slider.value) || 0;
                    total += val;
                    activeSliders.push({ val, pctEl });
                } else {
                    pctEl.textContent = '0%';
                }
            });

            activeSliders.forEach(item => {
                const pct = total > 0 ? Math.round((item.val / total) * 100) : 0;
                item.pctEl.textContent = pct + '%';
            });
        }

        syncSliders();
    </script>

</body>
</html>