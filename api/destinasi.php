<?php
require_once __DIR__ . '/config.php';

$pdo = db();

// Ambil semua destinasi dari database
$destinasi_list = $pdo->query("SELECT * FROM destinasi ORDER BY id_destinasi ASC")->fetchAll();

// Ambil daftar kriteria & nilai penilaian tiap destinasi
$kriteria_rows = $pdo->query("SELECT * FROM kriteria ORDER BY id_kriteria ASC")->fetchAll();
$kriteria_map  = [];
foreach ($kriteria_rows as $k) {
    $kriteria_map[(int)$k['id_kriteria']] = $k;
}

$nilai_map = [];
$nilai_rows = $pdo->query("SELECT id_destinasi, id_kriteria, nilai FROM nilai")->fetchAll();
foreach ($nilai_rows as $nr) {
    $nilai_map[(int)$nr['id_destinasi']][(int)$nr['id_kriteria']] = (float)$nr['nilai'];
}

// Helper teks & foto editorial lengkap untuk ke-12 destinasi
function info_katalog_destinasi(array $d): array {
    $key = mb_strtolower($d['nama']);

    if (str_contains($key, 'jam gadang')) {
        return [
            'wilayah'   => 'PUSAT KOTA BUKITTINGGI',
            'caption'   => 'Pusat Kota Bukittinggi',
            'deskripsi' => 'Menara jam bersejarah berarsitektur atap bagonjong Minangkabau yang dikelilingi taman kota asri dengan latar perbukitan sejuk.',
            'img_local' => 'images/Jam Gadang.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1100&q=80',
        ];
    } elseif (str_contains($key, 'taman panorama') || str_contains($key, 'panorama')) {
        return [
            'wilayah'   => 'KAYU KUBU, BUKITTINGGI',
            'caption'   => 'Kayu Kubu, Bukittinggi',
            'deskripsi' => 'Taman Panorama menawarkan sudut pandang yang memperlihatkan kemegahan lanskap Ngarai Sianok dengan jalur jalan santai yang rindang dan nyaman.',
            'img_local' => 'images/Taman Panorama.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=1100&q=80',
        ];
    } elseif (str_contains($key, 'ngarai')) {
        return [
            'wilayah'   => 'GUGUK PANJANG, BUKITTINGGI',
            'caption'   => 'Ngarai Sianok, Bukittinggi',
            'deskripsi' => 'Ngarai Sianok menghadirkan keindahan lembah dengan tebing-tebing menjulang dan hamparan pepohonan hijau yang membentang luas di sepanjang aliran Batang Sianok.',
            'img_local' => 'images/Ngarai Sianok.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1100&q=80',
        ];
    } elseif (str_contains($key, 'lobang')) {
        return [
            'wilayah'   => 'BUKIT CANGANG, BUKITTINGGI',
            'caption'   => 'Bukit Cangang, Bukittinggi',
            'deskripsi' => 'Terowongan perlindungan bersejarah di dinding tebing Ngarai Sianok dengan lorong panjang nan sejuk dan nilai historis tinggi.',
            'img_local' => 'images/Lobang Jepang.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?auto=format&fit=crop&w=1100&q=80',
        ];
    } elseif (str_contains($key, 'istana bung hatta')) {
        return [
            'wilayah'   => 'CAMPAGO IPUH, BUKITTINGGI',
            'caption'   => 'Campago Ipuh, Bukittinggi',
            'deskripsi' => 'Gedung bersejarah bergaya arsitektur kolonial dengan halaman taman asri yang pernah menjadi kediaman resmi Wakil Presiden pertama RI, Mohammad Hatta.',
            'img_local' => 'images/Istana Bung Hatta.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1100&q=80',
        ];
    } elseif (str_contains($key, 'fort de kock')) {
        return [
            'wilayah'   => 'BENTENG PASAR ATAS, BUKITTINGGI',
            'caption'   => 'Bukit Jirek, Bukittinggi',
            'deskripsi' => 'Peninggalan benteng pertahanan bersejarah di puncak Bukit Jirek yang dikelilingi taman kota rindang dan meriam kuno.',
            'img_local' => 'images/Benteng Fort de Kock.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1100&q=80',
        ];
    } elseif (str_contains($key, 'kinantan')) {
        return [
            'wilayah'   => 'BENTENG PASAR ATAS, BUKITTINGGI',
            'caption'   => 'Benteng Pasar Atas, Bukittinggi',
            'deskripsi' => 'Salah satu taman margasatwa tertua di Indonesia yang memadukan konservasi satwa, rumah adat Baanjuang, dan suasana hutan kota yang sejuk.',
            'img_local' => 'images/Taman Margasatwa Kinantan.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=1100&q=80',
        ];
    } elseif (str_contains($key, 'limpapeh')) {
        return [
            'wilayah'   => 'BENTENG PASAR ATAS, BUKITTINGGI',
            'caption'   => 'Jl. Ahmad Yani, Bukittinggi',
            'deskripsi' => 'Jembatan gantung ikonik beratap gonjong khas Minangkabau yang menghubungkan kawasan Benteng Fort de Kock dan Taman Margasatwa Kinantan.',
            'img_local' => 'images/Jembatan Limpapeh.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1100&q=80',
        ];
    } elseif (str_contains($key, 'koto gadang')) {
        return [
            'wilayah'   => 'KOTO GADANG / NGARAI SIANOK',
            'caption'   => 'Koto Gadang, Agam',
            'deskripsi' => 'Jalur tangga menyusuri lembah hijau Ngarai Sianok dengan jembatan gantung yang menghubungkan Bukittinggi menuju Nagari Koto Gadang.',
            'img_local' => 'images/Janjang Koto Gadang.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1100&q=80',
        ];
    } elseif (str_contains($key, 'rumah kelahiran')) {
        return [
            'wilayah'   => 'AUR TAJUNGKANG, BUKITTINGGI',
            'caption'   => 'Aur Tajungkang, Bukittinggi',
            'deskripsi' => 'Museum rumah kayu tradisional Minangkabau yang merekonstruksi tata ruang asli tempat kelahiran dan masa kecil Bung Hatta.',
            'img_local' => 'images/Rumah Kelahiran Bung Hatta.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1100&q=80',
        ];
    } elseif (str_contains($key, 'janjang saribu')) {
        return [
            'wilayah'   => 'NGARAI SIANOK, GUGUK PANJANG',
            'caption'   => 'Guguk Panjang, Bukittinggi',
            'deskripsi' => 'Rangkaian anak tangga panjang di tepi tebing Ngarai Sianok dengan gardu pandang menghadap panorama lembah dan perbukitan.',
            'img_local' => 'images/Janjang Saribu.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1100&q=80',
        ];
    } elseif (str_contains($key, 'tri daya eka dharma')) {
        return [
            'wilayah'   => 'KAYU KUBU, BUKITTINGGI',
            'caption'   => 'Kayu Kubu, Bukittinggi',
            'deskripsi' => 'Museum perjuangan kemerdekaan dengan halaman luas yang menyimpan koleksi peralatan militer dan arsip dokumentasi sejarah.',
            'img_local' => 'images/Museum Tri Daya Eka Dharma.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1100&q=80',
        ];
    }

    return [
        'wilayah'   => mb_strtoupper($d['lokasi']),
        'caption'   => $d['lokasi'],
        'deskripsi' => 'Destinasi wisata alam pilihan di kawasan dataran tinggi Bukittinggi yang menawarkan ketenangan lanskap pegunungan dan udara sejuk.',
        'img_local' => 'images/' . $d['nama'] . '.jpg',
        'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1100&q=80',
    ];
}

// Helper format skor skala 1-5 menjadi label deskriptif
function label_skor(?float $skor): string {
    if ($skor === null) return '-';
    $s = round($skor);
    return match ((int)$s) {
        5 => 'Sangat Baik (' . number_format($skor, 0) . '/5)',
        4 => 'Baik (' . number_format($skor, 0) . '/5)',
        3 => 'Cukup (' . number_format($skor, 0) . '/5)',
        2 => 'Kurang (' . number_format($skor, 0) . '/5)',
        default => 'Terbatas (' . number_format($skor, 0) . '/5)',
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Destinasi Wisata Alam — JELAJAH. Bukittinggi</title>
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
            max-width: 460px;
        }

        /* 3. ZIG-ZAG EDITORIAL DESTINATION ROW */
        .dest-row {
            padding: 64px 0;
            border-bottom: 1px solid var(--border-warm);
        }

        .dest-row:last-of-type {
            border-bottom: none;
        }

        .dest-grid {
            display: grid;
            grid-template-columns: 1.08fr 0.92fr;
            gap: 54px;
            align-items: center;
        }

        .dest-grid.reverse {
            grid-template-columns: 0.92fr 1.08fr;
        }

        .dest-grid.reverse .dest-media {
            order: 2;
        }

        .dest-grid.reverse .dest-content {
            order: 1;
        }

        @media (max-width: 900px) {
            .dest-grid,
            .dest-grid.reverse {
                grid-template-columns: 1fr;
                gap: 28px;
            }
            .dest-grid.reverse .dest-media,
            .dest-grid.reverse .dest-content {
                order: unset;
            }
        }

        .ed-photo-box {
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 3;
            overflow: hidden;
            background: linear-gradient(150deg, #8F2424 0%, #4A2119 100%);
            border: 1px solid var(--border-warm);
        }

        .ed-photo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            display: block;
            transition: transform 0.5s ease;
        }

        .ed-photo-box:hover img {
            transform: scale(1.03);
        }

        .ed-fig-caption {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 8px;
            font-size: 0.74rem;
            color: var(--ink-body);
        }

        .dest-num {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--marun);
            line-height: 1;
            margin-bottom: 6px;
        }

        .dest-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2rem, 3.2vw, 2.5rem);
            font-weight: 700;
            color: var(--ink-title);
            line-height: 1.1;
            margin-bottom: 6px;
        }

        .dest-region {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--marun);
            margin-bottom: 16px;
        }

        .dest-desc {
            font-size: 0.9rem;
            color: var(--ink-body);
            margin-bottom: 24px;
        }

        /* 2x2 Spec Grid */
        .spec-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px 24px;
            border-top: 1px solid var(--border-warm);
            padding-top: 16px;
            margin-bottom: 24px;
        }

        .spec-item {
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-warm);
        }

        .spec-label {
            font-size: 0.66rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--ink-body);
            margin-bottom: 3px;
        }

        .spec-val {
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--ink-title);
        }

        .dest-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }

        .btn-marun {
            background-color: var(--marun);
            color: #FFF8F0;
            padding: 10px 22px;
            border: 1.5px solid var(--marun);
            font-family: 'Poppins', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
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
            padding: 10px 20px;
            border: 1.5px solid var(--btn-sand);
            font-family: 'Poppins', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-sand:hover {
            background-color: #D9BA9C;
            border-color: #D9BA9C;
        }

        .btn-cream {
            background-color: #FFF8F0;
            color: var(--ink-title);
            padding: 11px 24px;
            border: 1.5px solid #FFF8F0;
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

        .btn-cream:hover {
            background-color: var(--bg-cream);
        }

        /* MODAL GOOGLE MAPS */
        .map-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 999;
            background: rgba(44, 18, 13, 0.72);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .map-modal-backdrop.open {
            display: flex;
        }

        .map-modal-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-warm);
            width: 100%;
            max-width: 760px;
            padding: 22px;
            box-shadow: 0 24px 60px rgba(34, 12, 8, 0.35);
        }

        .map-modal-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border-warm);
            margin-bottom: 16px;
        }

        .map-modal-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.7rem;
            font-weight: 700;
            color: var(--ink-title);
            line-height: 1.1;
        }

        .map-modal-sub {
            font-size: 0.76rem;
            color: var(--marun);
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            margin-top: 3px;
        }

        .map-close-btn {
            background: transparent;
            border: 1px solid var(--border-warm);
            color: var(--ink-title);
            width: 34px;
            height: 34px;
            font-size: 1.15rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
        }

        .map-close-btn:hover {
            background-color: var(--marun);
            border-color: var(--marun);
            color: #FFF8F0;
        }

        .map-modal-frame {
            width: 100%;
            height: 360px;
            border: 1px solid var(--border-warm);
            display: block;
            background-color: #EAD2BA;
        }

        .map-modal-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding-top: 14px;
        }

        /* 4. BAND CTA MARUN GELAP */
        .cta-band {
            background-color: var(--marun-dark);
            color: #FFF1E2;
            padding: 64px 0;
        }

        .cta-grid {
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 40px;
            align-items: center;
        }

        @media (max-width: 820px) {
            .cta-grid { grid-template-columns: 1fr; }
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
                <a href="destinasi.php" class="active">Destinasi</a>
                <a href="rekomendasi.php">Rekomendasi</a>
                <a href="tentang.php">Tentang</a>
            </nav>
        </div>
    </header>

    <!-- PAGE HEADER -->
    <section class="page-header">
        <div class="wrap">
            <span class="kicker">BERANDA / DESTINASI</span>
            <h1 class="page-title">Destinasi Wisata Alam<br>Bukittinggi</h1>
            <p class="page-sub">
                Dari lembah hijau hingga panorama perbukitan, temukan sisi alami Bukittinggi.
            </p>
        </div>
    </section>

    <!-- KATALOG DESTINASI ZIG-ZAG -->
    <main>
        <?php foreach ($destinasi_list as $idx => $d):
            $did      = (int)$d['id_destinasi'];
            $no_urut  = str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
            $is_even  = (($idx + 1) % 2 === 0);
            $info     = info_katalog_destinasi($d);

            if (function_exists('foto_destinasi') && !file_exists(__DIR__ . '/' . $info['img_local'])) {
                $info['img_local'] = foto_destinasi($d['nama'], $info['img_local']);
            }

            // Ambil skor kriteria Fasilitas dan Aksesibilitas dari tabel nilai
            $skor_akses     = null;
            $skor_fasilitas = null;
            foreach ($kriteria_map as $kid => $krow) {
                $kname = mb_strtolower($krow['nama_kriteria']);
                if (str_contains($kname, 'akses')) {
                    $skor_akses = $nilai_map[$did][$kid] ?? null;
                } elseif (str_contains($kname, 'fasilitas')) {
                    $skor_fasilitas = $nilai_map[$did][$kid] ?? null;
                }
            }

            $harga_str = ((int)$d['harga_tiket'] === 0)
                ? 'Gratis'
                : 'Rp ' . number_format((int)$d['harga_tiket'], 0, ',', '.');
            $jarak_str = number_format((float)$d['jarak'], 1, ',', '.') . ' km';
            $fas_str   = label_skor($skor_fasilitas);
            $akses_str = label_skor($skor_akses);

            // Query lokasi untuk Google Maps
            $map_query = trim($d['nama'] . ', ' . $d['lokasi'] . ', Bukittinggi');
        ?>
            <section class="dest-row" id="dest-<?= $did ?>">
                <div class="wrap">
                    <div class="dest-grid <?= $is_even ? 'reverse' : '' ?>">
                        <!-- KOLOM FOTO -->
                        <div class="dest-media">
                            <div class="ed-photo-box">
                                <img src="<?= e($info['img_local']) ?>"
                                     onerror="this.onerror=null; this.src='<?= e($info['img_web']) ?>';"
                                     alt="<?= e($d['nama']) ?>">
                            </div>
                            <div class="ed-fig-caption">
                                <span><?= e($info['caption']) ?></span>
                                <span>Fig. <?= $no_urut ?></span>
                            </div>
                        </div>

                        <!-- KOLOM DESKRIPSI & KRITERIA -->
                        <div class="dest-content">
                            <div class="dest-num"><?= $no_urut ?></div>
                            <h2 class="dest-name"><?= e($d['nama']) ?></h2>
                            <div class="dest-region"><?= e($info['wilayah']) ?></div>
                            <p class="dest-desc"><?= e($info['deskripsi']) ?></p>

                            <div class="spec-grid">
                                <div class="spec-item">
                                    <div class="spec-label">HARGA TIKET</div>
                                    <div class="spec-val"><?= e($harga_str) ?></div>
                                </div>
                                <div class="spec-item">
                                    <div class="spec-label">JARAK DARI PUSAT KOTA</div>
                                    <div class="spec-val"><?= e($jarak_str) ?></div>
                                </div>
                                <div class="spec-item">
                                    <div class="spec-label">FASILITAS</div>
                                    <div class="spec-val"><?= e($fas_str) ?></div>
                                </div>
                                <div class="spec-item">
                                    <div class="spec-label">AKSESIBILITAS</div>
                                    <div class="spec-val"><?= e($akses_str) ?></div>
                                </div>
                            </div>

                            <div class="dest-actions">
                                <a href="detail_destinasi.php?id=<?= $did ?>" class="btn-marun">Lihat Detail</a>
                                <button type="button"
                                        class="btn-sand btn-open-map"
                                        data-nama="<?= e($d['nama']) ?>"
                                        data-wilayah="<?= e($info['wilayah']) ?>"
                                        data-query="<?= e($map_query) ?>">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                        <circle cx="12" cy="10" r="3"></circle>
                                    </svg>
                                    Lihat Peta
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>
    </main>

    <!-- MODAL GOOGLE MAPS -->
    <div class="map-modal-backdrop" id="mapModal" aria-hidden="true">
        <div class="map-modal-card" role="dialog" aria-modal="true" aria-labelledby="mapModalTitle">
            <div class="map-modal-head">
                <div>
                    <h3 class="map-modal-title" id="mapModalTitle">Lokasi Destinasi</h3>
                    <div class="map-modal-sub" id="mapModalSub">BUKITTINGGI, SUMATERA BARAT</div>
                </div>
                <button type="button" class="map-close-btn" id="mapModalClose" aria-label="Tutup Peta">&times;</button>
            </div>

            <iframe
                id="mapModalFrame"
                class="map-modal-frame"
                src=""
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                title="Peta Lokasi Destinasi">
            </iframe>

            <div class="map-modal-foot">
                <span style="font-size: 0.78rem; color: var(--ink-body);">Gunakan tombol di samping untuk rute navigasi langsung.</span>
                <a id="mapModalExternal" href="#" target="_blank" rel="noopener" class="btn-marun">
                    Buka di Google Maps &nearr;
                </a>
            </div>
        </div>
    </div>

    <!-- BAND CTA: BINGUNG MEMILIH DESTINASI? -->
    <section class="cta-band">
        <div class="wrap cta-grid">
            <div>
                <span class="kicker" style="color: #E8C5A5;">REKOMENDASI</span>
                <h2 class="serif" style="font-size: clamp(2.1rem, 3.6vw, 2.8rem); color: #FFF8F0; line-height: 1.1;">
                    Bingung Memilih Destinasi?
                </h2>
            </div>
            <div>
                <p style="font-size: 0.88rem; color: #F3DEC9; margin-bottom: 20px; max-width: 420px;">
                    Beragam pilihan destinasi membutuhkan pertimbangan sesuai keinginan, kebutuhan, dan anggaran perjalananmu.
                </p>
                <a href="rekomendasi.php" class="btn-cream">Mulai Rekomendasi</a>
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
                        <em>Simple Additive Weighting</em> menjumlahkan nilai kriteria yang sudah dinormalisasi dan dikalikan bobot, lalu mengurutkan alternatif dari nilai preferensi tertinggi.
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
        const mapModal = document.getElementById('mapModal');
        const mapModalTitle = document.getElementById('mapModalTitle');
        const mapModalSub = document.getElementById('mapModalSub');
        const mapModalFrame = document.getElementById('mapModalFrame');
        const mapModalExternal = document.getElementById('mapModalExternal');
        const mapModalClose = document.getElementById('mapModalClose');

        document.querySelectorAll('.btn-open-map').forEach(btn => {
            btn.addEventListener('click', function () {
                const nama = this.getAttribute('data-nama');
                const wilayah = this.getAttribute('data-wilayah');
                const query = this.getAttribute('data-query');
                const encoded = encodeURIComponent(query);

                mapModalTitle.textContent = nama;
                mapModalSub.textContent = wilayah;
                mapModalFrame.src = `https://maps.google.com/maps?q=${encoded}&t=&z=15&ie=UTF8&iwloc=&output=embed`;
                mapModalExternal.href = `https://www.google.com/maps/search/?api=1&query=${encoded}`;

                mapModal.classList.add('open');
                mapModal.setAttribute('aria-hidden', 'false');
            });
        });

        function closeMapModal() {
            mapModal.classList.remove('open');
            mapModal.setAttribute('aria-hidden', 'true');
            mapModalFrame.src = '';
        }

        mapModalClose.addEventListener('click', closeMapModal);
        mapModal.addEventListener('click', function (e) {
            if (e.target === mapModal) closeMapModal();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && mapModal.classList.contains('open')) {
                closeMapModal();
            }
        });
    </script>

</body>
</html>