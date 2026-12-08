<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config.php';

$pdo = db();
$destinasi_list = $pdo->query("SELECT * FROM destinasi ORDER BY id_destinasi ASC LIMIT 3")->fetchAll();

$is_logged_in = isset($_SESSION['id_pengelola']) || isset($_SESSION['pengelola_id']) || isset($_SESSION['username']) || isset($_SESSION['login']);
$target_admin = $is_logged_in ? 'pengelola/index.php' : 'pengelola/login.php';

function info_destinasi_beranda(string $nama, string $lokasi): array {
    $key = mb_strtolower($nama);
    if (str_contains($key, 'jam gadang')) {
        return [
            'wilayah'   => 'PUSAT KOTA BUKITTINGGI',
            'deskripsi' => 'Menara jam ikonik berarsitektur atap gonjong Minangkabau yang dikelilingi taman kota asri.',
            'img_local' => 'images/Jam Gadang.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=900&q=80',
        ];
    } elseif (str_contains($key, 'taman panorama') || str_contains($key, 'panorama')) {
        return [
            'wilayah'   => 'KAYU KUBU, BUKITTINGGI',
            'deskripsi' => 'Taman di tepi ngarai dengan jalur jalan santai dan area teduh untuk beristirahat.',
            'img_local' => 'images/Taman Panorama.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=900&q=80',
        ];
    } elseif (str_contains($key, 'ngarai')) {
        return [
            'wilayah'   => 'GUGUK PANJANG, BUKITTINGGI',
            'deskripsi' => 'Lembah curam sepanjang belasan kilometer dengan dinding tebing hijau dan Batang Sianok di dasarnya.',
            'img_local' => 'images/Ngarai Sianok.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1100&q=80',
        ];
    } elseif (str_contains($key, 'lobang')) {
        return [
            'wilayah'   => 'BUKIT CANGANG, BUKITTINGGI',
            'deskripsi' => 'Terowongan perlindungan bersejarah di dinding tebing Ngarai Sianok dengan lorong panjang nan sejuk.',
            'img_local' => 'images/Lobang Jepang.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?auto=format&fit=crop&w=900&q=80',
        ];
    } elseif (str_contains($key, 'istana bung hatta')) {
        return [
            'wilayah'   => 'CAMPAGO IPUH, BUKITTINGGI',
            'deskripsi' => 'Gedung bersejarah bergaya kolonial dengan halaman taman luas di kawasan pusat Kota Bukittinggi.',
            'img_local' => 'images/Istana Bung Hatta.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=900&q=80',
        ];
    } elseif (str_contains($key, 'fort de kock')) {
        return [
            'wilayah'   => 'BENTENG PASAR ATAS, BUKITTINGGI',
            'deskripsi' => 'Peninggalan benteng bersejarah di puncak Bukit Jirek yang dikelilingi taman kota rindang.',
            'img_local' => 'images/Benteng Fort de Kock.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=900&q=80',
        ];
    } elseif (str_contains($key, 'kinantan')) {
        return [
            'wilayah'   => 'BENTENG PASAR ATAS, BUKITTINGGI',
            'deskripsi' => 'Taman margasatwa tertua di Indonesia dengan koleksi satwa dan Rumah Adat Baanjuang.',
            'img_local' => 'images/Taman Margasatwa Kinantan.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=900&q=80',
        ];
    } elseif (str_contains($key, 'limpapeh')) {
        return [
            'wilayah'   => 'BENTENG PASAR ATAS, BUKITTINGGI',
            'deskripsi' => 'Jembatan gantung ikonik beratap gonjong yang membentang di atas pusat kota Bukittinggi.',
            'img_local' => 'images/Jembatan Limpapeh.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=900&q=80',
        ];
    } elseif (str_contains($key, 'koto gadang')) {
        return [
            'wilayah'   => 'KOTO GADANG / NGARAI SIANOK',
            'deskripsi' => 'Jalur tangga menyusuri lembah hijau Ngarai Sianok dengan jembatan gantung menuju Koto Gadang.',
            'img_local' => 'images/Janjang Koto Gadang.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=900&q=80',
        ];
    } elseif (str_contains($key, 'rumah kelahiran')) {
        return [
            'wilayah'   => 'AUR TAJUNGKANG, BUKITTINGGI',
            'deskripsi' => 'Museum rumah kayu tradisional Minangkabau tempat lahir dan masa kecil Bung Hatta.',
            'img_local' => 'images/Rumah Kelahiran Bung Hatta.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=900&q=80',
        ];
    } elseif (str_contains($key, 'janjang saribu')) {
        return [
            'wilayah'   => 'NGARAI SIANOK, GUGUK PANJANG',
            'deskripsi' => 'Rangkaian anak tangga panjang di tepi tebing Ngarai Sianok dengan gardu pandang lembah.',
            'img_local' => 'images/Janjang Saribu.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=900&q=80',
        ];
    } elseif (str_contains($key, 'tri daya eka dharma')) {
        return [
            'wilayah'   => 'KAYU KUBU, BUKITTINGGI',
            'deskripsi' => 'Museum perjuangan kemerdekaan dengan koleksi sejarah militer di kawasan Taman Panorama.',
            'img_local' => 'images/Museum Tri Daya Eka Dharma.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=900&q=80',
        ];
    }

    return [
        'wilayah'   => mb_strtoupper($lokasi),
        'deskripsi' => 'Destinasi wisata alam pilihan di dataran tinggi Bukittinggi dengan suasana sejuk dan lanskap memikat.',
        'img_local' => 'images/' . $nama . '.jpg',
        'img_web'   => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=900&q=80',
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JELAJAH. — Eksplorasi Wisata Alam Bukittinggi</title>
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

        /* KICKER & BUTTONS */
        .kicker {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--marun);
            margin-bottom: 10px;
            display: block;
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
            padding: 10px 22px;
            border: 1.5px solid var(--btn-sand);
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

        .btn-sand:hover { background-color: #D9BA9C; }

        .btn-cream {
            background-color: #FFF8F0;
            color: var(--ink-title);
            padding: 10px 22px;
            border: 1.5px solid #FFF8F0;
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

        .btn-cream:hover { background-color: var(--bg-cream); }

        /* BINGKAI FOTO EDITORIAL */
        .ed-photo-box {
            position: relative;
            width: 100%;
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

        .ed-photo-box:hover img { transform: scale(1.03); }

        .ed-fig-caption {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 8px;
            font-size: 0.74rem;
            color: var(--ink-body);
        }

        /* 01. HERO BERANDA */
        .hero-sec {
            padding: 52px 0 64px;
            border-bottom: 1px solid var(--border-warm);
        }
        .hero-grid {
            display: grid;
            grid-template-columns: 0.92fr 1.08fr;
            gap: 48px;
            align-items: stretch;
        }
        @media (max-width: 900px) {
            .hero-grid { grid-template-columns: 1fr; }
        }
        .hero-left {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding-top: 12px;
        }
        .hero-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2.9rem, 5vw, 4.1rem);
            font-weight: 700;
            line-height: 1.03;
            color: var(--ink-title);
            margin-bottom: 18px;
        }
        .hero-title em {
            font-style: italic;
            color: var(--marun);
        }
        .hero-desc {
            font-size: 0.9rem;
            color: var(--ink-body);
            max-width: 390px;
            margin-bottom: 26px;
        }
        .hero-btns {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 32px;
        }
        .hero-coord-foot {
            border-top: 1px solid var(--border-warm);
            padding-top: 12px;
            display: flex;
            justify-content: space-between;
            font-size: 0.72rem;
            color: var(--ink-body);
            letter-spacing: 0.04em;
        }
        .hero-photo {
            aspect-ratio: 4 / 3;
            max-height: 430px;
        }

        /* 02. MENGENAL KOTA */
        .about-sec {
            padding: 72px 0;
            border-bottom: 1px solid var(--border-warm);
        }
        .about-grid {
            display: grid;
            grid-template-columns: 0.88fr 1.12fr;
            gap: 52px;
            align-items: start;
        }
        @media (max-width: 900px) {
            .about-grid { grid-template-columns: 1fr; }
        }
        .sec-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2.1rem, 3.6vw, 2.75rem);
            font-weight: 700;
            line-height: 1.1;
            color: var(--ink-title);
            margin-bottom: 22px;
        }
        .about-photo { aspect-ratio: 16 / 10; }
        .dropcap::first-letter {
            font-family: 'Cormorant Garamond', serif;
            float: left;
            font-size: 3.4rem;
            line-height: 0.82;
            padding-right: 10px;
            padding-top: 4px;
            font-weight: 700;
            color: var(--marun);
        }
        .about-paragraphs p {
            font-size: 0.9rem;
            margin-bottom: 18px;
            text-align: justify;
        }

        /* 03. EKSPLORASI — ASYMMETRIC MAGAZINE GRID (02 & 03 SEJAJAR RATA KIRI) */
        .explore-sec { padding: 72px 0; }
        .explore-top {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
            align-items: end;
            margin-bottom: 42px;
        }
        @media (max-width: 780px) {
            .explore-top { grid-template-columns: 1fr; }
        }
        .asymmetric-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 44px;
            align-items: start;
        }
        @media (max-width: 880px) {
            .asymmetric-grid { grid-template-columns: 1fr; }
        }
        .photo-featured { aspect-ratio: 4 / 3; }
        .photo-secondary { aspect-ratio: 16 / 10; }
        .ed-item-num {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--marun);
            margin-top: 14px;
        }
        .ed-item-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--ink-title);
            line-height: 1.15;
        }
        .ed-item-region {
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--marun);
            margin: 4px 0 8px;
        }
        .ed-item-desc {
            font-size: 0.85rem;
            color: var(--ink-body);
            margin-bottom: 10px;
        }
        .ed-item-link {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--ink-title);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .ed-item-link:hover { color: var(--marun); }

        .right-stack {
            display: flex;
            flex-direction: column;
            gap: 36px;
        }
        .right-stack-item-offset { padding-left: 0; }

        /* 04. BAND MARUN GELAP */
        .marun-band {
            background-color: var(--marun-dark);
            color: #FFF1E2;
            padding: 64px 0;
        }
        .marun-band .kicker { color: #E8C5A5; }
        .marun-band h2, .marun-band h3, .marun-band h4 { color: #FFF8F0; }
        .marun-band p { color: #F3DEC9; }
        .rek-head-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            align-items: end;
            padding-bottom: 36px;
            border-bottom: 1px solid rgba(255, 241, 226, 0.2);
            margin-bottom: 36px;
        }
        @media (max-width: 820px) {
            .rek-head-grid { grid-template-columns: 1fr; }
        }
        .rek-steps-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 32px;
            margin-bottom: 36px;
        }
        @media (max-width: 820px) {
            .rek-steps-grid { grid-template-columns: 1fr; }
        }

        /* 05. PETA */
        .map-sec { padding: 72px 0; }
        .map-grid {
            display: grid;
            grid-template-columns: 0.85fr 1.15fr;
            gap: 48px;
            align-items: center;
        }
        @media (max-width: 880px) {
            .map-grid { grid-template-columns: 1fr; }
        }
        .coord-list {
            list-style: none;
            margin: 22px 0 12px;
            border-top: 1px solid var(--border-warm);
        }
        .coord-list li {
            padding: 11px 0;
            border-bottom: 1px solid var(--border-warm);
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
        }
        .coord-list li strong { color: var(--ink-title); }
        .coord-list li span { font-family: monospace; color: var(--ink-body); }
        .topo-box {
            background-color: #F4DEC8;
            border: 1px solid var(--border-warm);
            padding: 18px;
        }

        /* FOOTER */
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

        /* Pintu rahasia pengelola (menyatu total dengan teks biasa) */
        .secret-gate {
            color: inherit;
            text-decoration: none;
            cursor: default;
            user-select: none;
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <header class="top-nav">
        <div class="wrap nav-inner">
            <a href="index.php" class="brand-logo">JELAJAH.</a>
            <nav class="nav-links">
                <a href="index.php" class="active">Beranda</a>
                <a href="destinasi.php">Destinasi</a>
                <a href="rekomendasi.php">Rekomendasi</a>
                <a href="tentang.php">Tentang</a>
            </nav>
        </div>
    </header>

    <!-- 01. HERO EDITORIAL -->
    <section class="hero-sec">
        <div class="wrap hero-grid">
            <div class="hero-left">
                <div>
                    <span class="kicker">BUKITTINGGI, WEST SUMATRA</span>
                    <h1 class="hero-title">
                        Bingung Mau<br>
                        <em>Liburan?</em>&nbsp;Cek<br>
                        Rekomendasi Terbaik!
                    </h1>
                    <p class="hero-desc">
                        Jelajahi keindahan wisata alam Bukittinggi dan temukan destinasi yang paling sesuai dengan preferensimu.
                    </p>
                    <div class="hero-btns">
                        <a href="rekomendasi.php" class="btn-marun">Temukan Destinasi</a>
                        <a href="destinasi.php" class="btn-sand">Jelajahi Wisata</a>
                    </div>
                </div>

                <div class="hero-coord-foot">
                    <span>No. 01</span>
                </div>
            </div>

            <div>
                <div class="ed-photo-box hero-photo">
                    <img src="images/Ngarai Sianok.jpg"
                         onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1100&q=80';"
                         alt="Ngarai Sianok Bukittinggi">

                    <svg style="position:absolute; inset:0; width:100%; height:100%; pointer-events:none; opacity:0.42;" viewBox="0 0 600 450" preserveAspectRatio="none">
                        <path d="M0 150 Q180 100 340 160 T600 120" fill="none" stroke="#FFF1E2" stroke-width="1.2"/>
                        <path d="M0 205 Q180 155 340 215 T600 175" fill="none" stroke="#FFF1E2" stroke-width="1.2"/>
                        <path d="M0 260 Q180 210 340 270 T600 230" fill="none" stroke="#FFF1E2" stroke-width="1.2"/>
                        <path d="M0 315 Q180 265 340 325 T600 285" fill="none" stroke="#FFF1E2" stroke-width="1.2"/>
                        <path d="M0 370 Q180 320 340 380 T600 340" fill="none" stroke="#FFF1E2" stroke-width="1.2"/>
                    </svg>
                </div>
                <div class="ed-fig-caption">
                    <span>Ngarai Sianok, Kab. Agam</span>
                    <span>01</span>
                </div>
            </div>
        </div>
    </section>

    <!-- 02. MENGENAL KOTA -->
    <section class="about-sec">
        <div class="wrap about-grid">
            <div>
                <span class="kicker">MENGENAL KOTA 02</span>
                <h2 class="sec-title">Mengenal<br>Keindahan Alam<br>Bukittinggi</h2>

                <div class="ed-photo-box about-photo">
                    <img src="images/Jam Gadang.jpg"
                         onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=900&q=80';"
                         alt="Panorama Kota Bukittinggi">
                </div>
                <div class="ed-fig-caption">
                    <span>Bukittinggi, Sumatera Barat</span>
                    <span>02</span>
                </div>
            </div>

            <div class="about-paragraphs" style="padding-top: 26px;">
                <p class="dropcap">
                    Bukittinggi merupakan salah satu kota yang memiliki pesona alam dan kekayaan lanskap yang begitu memikat di Provinsi Sumatera Barat. Terletak di kawasan dataran tinggi Minangkabau, kota ini dianugerahi udara yang sejuk, bentang perbukitan yang hijau, lembah yang memukau, serta panorama alam yang menghadirkan suasana tenang. Ngarai Sianok, Panorama Baru, dan Taman Panorama menawarkan karakter dan pengalaman yang berbeda bagi setiap pengunjung.
                </p>
                <p>
                    Karena pilihan destinasinya beragam, wisatawan sering membutuhkan pertimbangan sebelum menentukan tempat yang sesuai. <strong>JELAJAH BUKITTINGGI</strong> hadir sebagai sistem pendukung keputusan yang menggunakan metode <em>Simple Additive Weighting</em> (SAW) untuk menghasilkan peringkat destinasi wisata alam berdasarkan kriteria dan preferensi yang dipilih. Jelajahi setiap sudut keindahan Bukittinggi dan temukan destinasi yang paling sesuai.
                </p>
            </div>
        </div>
    </section>

    <!-- 03. EKSPLORASI -->
    <section class="explore-sec">
        <div class="wrap">
            <div class="explore-top">
                <div>
                    <span class="kicker">EKSPLORASI 03</span>
                    <h2 class="sec-title" style="margin-bottom: 0;">Lanskap yang Layak<br>Dijelajahi</h2>
                </div>
            </div>

            <?php
            $d1 = $destinasi_list[0] ?? ['nama' => 'Ngarai Sianok', 'lokasi' => 'Koto Gadang, Agam'];
            $d2 = $destinasi_list[1] ?? ['nama' => 'Taman Panorama', 'lokasi' => 'Bukittinggi'];
            $d3 = $destinasi_list[2] ?? ['nama' => 'Lobang Jepang', 'lokasi' => 'Bukittinggi'];

            $info1 = info_destinasi_beranda($d1['nama'], $d1['lokasi']);
            $info2 = info_destinasi_beranda($d2['nama'], $d2['lokasi']);
            $info3 = info_destinasi_beranda($d3['nama'], $d3['lokasi']);
            ?>

            <div class="asymmetric-grid">
                <!-- Item 01 (Kiri Besar) -->
                <div>
                    <div class="ed-photo-box photo-featured">
                        <img src="<?= e($info1['img_local']) ?>"
                             onerror="this.onerror=null; this.src='<?= e($info1['img_web']) ?>';"
                             alt="<?= e($d1['nama']) ?>">
                    </div>
                    <div class="ed-item-num">01</div>
                    <h3 class="ed-item-title"><?= e($d1['nama']) ?></h3>
                    <div class="ed-item-region"><?= e($info1['wilayah']) ?></div>
                    <p class="ed-item-desc"><?= e($info1['deskripsi']) ?></p>
                    <a href="destinasi.php" class="ed-item-link">Lihat Destinasi &rarr;</a>
                </div>

                <!-- Item 02 & 03 (Kanan Bertingkat & Sejajar Rata Kiri) -->
                <div class="right-stack">
                    <div>
                        <div class="ed-photo-box photo-secondary">
                            <img src="<?= e($info2['img_local']) ?>"
                                 onerror="this.onerror=null; this.src='<?= e($info2['img_web']) ?>';"
                                 alt="<?= e($d2['nama']) ?>">
                        </div>
                        <div class="ed-item-num">02</div>
                        <h3 class="ed-item-title"><?= e($d2['nama']) ?></h3>
                        <div class="ed-item-region"><?= e($info2['wilayah']) ?></div>
                        <p class="ed-item-desc"><?= e($info2['deskripsi']) ?></p>
                        <a href="destinasi.php" class="ed-item-link">Lihat Destinasi &rarr;</a>
                    </div>

                    <div class="right-stack-item-offset">
                        <div class="ed-photo-box photo-secondary">
                            <img src="<?= e($info3['img_local']) ?>"
                                 onerror="this.onerror=null; this.src='<?= e($info3['img_web']) ?>';"
                                 alt="<?= e($d3['nama']) ?>">
                        </div>
                        <div class="ed-item-num">03</div>
                        <h3 class="ed-item-title"><?= e($d3['nama']) ?></h3>
                        <div class="ed-item-region"><?= e($info3['wilayah']) ?></div>
                        <p class="ed-item-desc"><?= e($info3['deskripsi']) ?></p>
                        <a href="destinasi.php" class="ed-item-link">Lihat Destinasi &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 04. BAND SISTEM REKOMENDASI -->
    <section class="marun-band">
        <div class="wrap">
            <div class="rek-head-grid">
                <div>
                    <span class="kicker">SISTEM REKOMENDASI 04</span>
                    <h2 class="serif" style="font-size: clamp(2.1rem, 3.6vw, 2.8rem); line-height: 1.1;">
                        Bukan Sekadar Memilih,<br>Temukan yang Paling Sesuai.
                    </h2>
                </div>
                <p style="font-size: 0.88rem; max-width: 440px;">
                    Setiap perjalanan memiliki preferensi. Sistem kami membantu menentukan destinasi wisata alam berdasarkan kriteria dan bobot pilihanmu menggunakan metode <em>Simple Additive Weighting</em> (SAW).
                </p>
            </div>

            <div class="rek-steps-grid">
                <div>
                    <div class="serif" style="font-size: 1.35rem; color: #E8C5A5; margin-bottom: 6px;">01</div>
                    <h4 style="font-size: 0.98rem; margin-bottom: 6px;">Pilih Kriteria</h4>
                    <p style="font-size: 0.84rem;">Tentukan aspek yang kamu pertimbangkan dalam memilih destinasi wisata alam.</p>
                </div>
                <div>
                    <div class="serif" style="font-size: 1.35rem; color: #E8C5A5; margin-bottom: 6px;">02</div>
                    <h4 style="font-size: 0.98rem; margin-bottom: 6px;">Tentukan Bobot Preferensi</h4>
                    <p style="font-size: 0.84rem;">Beri tingkat kepentingan pada setiap kriteria sesuai prioritas perjalananmu.</p>
                </div>
                <div>
                    <div class="serif" style="font-size: 1.35rem; color: #E8C5A5; margin-bottom: 6px;">03</div>
                    <h4 style="font-size: 0.98rem; margin-bottom: 6px;">Dapatkan Hasil Rekomendasi</h4>
                    <p style="font-size: 0.84rem;">Destinasi diurutkan berdasarkan nilai preferensi hasil perhitungan SAW.</p>
                </div>
            </div>

            <a href="rekomendasi.php" class="btn-cream">Mulai Rekomendasi</a>
        </div>
    </section>

    <!-- 05. PETA -->
    <section class="map-sec">
        <div class="wrap map-grid">
            <div>
                <span class="kicker">PETA 05</span>
                <h2 class="sec-title">Kenali Setiap Sudut<br>Bukittinggi</h2>
                <p style="font-size: 0.88rem;">
                    Kota di dataran tinggi yang dikelilingi ngarai, perbukitan, dan gunung. Setiap destinasi punya karakter lanskapnya sendiri.
                </p>

                <ul class="coord-list">
                    <li><strong>&bull; Ngarai Sianok</strong><span>0&deg;18&prime; LS 100&deg;21&prime; BT</span></li>
                    <li><strong>&bull; Panorama Baru</strong><span>0&deg;18&prime; LS 100&deg;22&prime; BT</span></li>
                    <li><strong>&bull; Taman Panorama</strong><span>0&deg;18&prime; LS 100&deg;22&prime; BT</span></li>
                </ul>
                <small style="font-size: 0.72rem; color: var(--ink-body);">Koordinat perkiraan, sesuaikan dengan data asli.</small>
            </div>

            <div class="topo-box">
                <svg viewBox="0 0 560 310" width="100%" height="auto" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 60 Q160 30 310 65 T550 45" fill="none" stroke="#B68A6A" stroke-width="1.2"/>
                    <path d="M10 105 Q160 75 310 110 T550 90" fill="none" stroke="#B68A6A" stroke-width="1.2"/>
                    <path d="M10 150 Q160 120 310 155 T550 135" fill="none" stroke="#B68A6A" stroke-width="1.2"/>
                    <path d="M10 195 Q160 165 310 200 T550 180" fill="none" stroke="#B68A6A" stroke-width="1.2"/>
                    <path d="M10 240 Q160 210 310 245 T550 225" fill="none" stroke="#B68A6A" stroke-width="1.2"/>

                    <line x1="115" y1="25" x2="355" y2="290" stroke="#4A2119" stroke-width="2" stroke-dasharray="3 6"/>

                    <circle cx="172" cy="115" r="7.5" fill="#8F2424"/>
                    <text x="186" y="119" font-family="Poppins, sans-serif" font-size="10.5" font-weight="700" fill="#4A2119">NGARAI SIANOK</text>

                    <circle cx="282" cy="158" r="7.5" fill="#8F2424"/>
                    <text x="296" y="162" font-family="Poppins, sans-serif" font-size="10.5" font-weight="700" fill="#4A2119">PANORAMA BARU</text>

                    <circle cx="352" cy="132" r="7.5" fill="#8F2424"/>
                    <text x="366" y="136" font-family="Poppins, sans-serif" font-size="10.5" font-weight="700" fill="#4A2119">TAMAN PANORAMA</text>

                    <text x="14" y="296" font-family="Poppins, sans-serif" font-size="9.5" font-weight="600" fill="#70452E">SKALA ILUSTRATIF &bull; UTARA &uarr;</text>
                </svg>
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
                <span><a href="<?= e($target_admin) ?>" class="secret-gate">&copy;</a> 2026 Jelajah Bukittinggi</span>
                <span>Awa Aimasugira</span>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('keydown', function (e) {
            if (e.altKey && (e.key === 'l' || e.key === 'L')) {
                e.preventDefault();
                window.location.href = '<?= e($target_admin) ?>';
            }
        });
    </script>

</body>
</html>