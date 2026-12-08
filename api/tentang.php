<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang — JELAJAH. Bukittinggi</title>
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

        /* 3. SECTION PLATFORM */
        .platform-sec {
            padding: 68px 0;
            border-bottom: 1px solid var(--border-warm);
        }

        .platform-grid {
            display: grid;
            grid-template-columns: 0.92fr 1.08fr;
            gap: 54px;
            align-items: start;
        }

        @media (max-width: 900px) {
            .platform-grid { grid-template-columns: 1fr; }
        }

        .sec-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2.1rem, 3.5vw, 2.7rem);
            font-weight: 700;
            line-height: 1.1;
            color: var(--ink-title);
            margin-bottom: 24px;
        }

        .ed-photo-box {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 10;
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

        .platform-text {
            padding-top: 26px;
        }

        .platform-text p {
            font-size: 0.9rem;
            color: var(--ink-body);
            margin-bottom: 18px;
            text-align: justify;
        }

        .platform-text p:last-child {
            margin-bottom: 0;
        }

        /* 4. SECTION TUJUAN */
        .tujuan-sec {
            padding: 68px 0;
        }

        .tujuan-head {
            padding-bottom: 32px;
            border-bottom: 1px solid var(--border-warm);
            margin-bottom: 36px;
        }

        .tujuan-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 36px;
        }

        @media (max-width: 820px) {
            .tujuan-grid { grid-template-columns: 1fr; }
        }

        .item-num {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--marun);
            margin-bottom: 6px;
        }

        .item-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.42rem;
            font-weight: 700;
            color: var(--ink-title);
            margin-bottom: 8px;
        }

        .item-desc {
            font-size: 0.86rem;
            color: var(--ink-body);
        }

        /* 5. BAND METODE SAW (#70201E) */
        .marun-band {
            background-color: var(--marun-dark);
            color: #FFF1E2;
            padding: 64px 0;
        }

        .formula-display {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(2rem, 3.6vw, 2.7rem);
            color: #FFF8F0;
            margin-top: 6px;
            padding-bottom: 34px;
            border-bottom: 1px solid rgba(255, 241, 226, 0.2);
            margin-bottom: 36px;
        }

        .saw-3-cols {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 32px;
        }

        @media (max-width: 800px) {
            .saw-3-cols { grid-template-columns: 1fr; }
        }

        /* 6. SECTION PENGEMBANG */
        .dev-sec {
            padding: 68px 0 76px;
        }

        .dev-head {
            padding-bottom: 28px;
            border-bottom: 1px solid var(--border-warm);
            margin-bottom: 32px;
        }

        .dev-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 28px;
        }

        @media (max-width: 900px) {
            .dev-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 520px) {
            .dev-grid { grid-template-columns: 1fr; }
        }

        .dev-label {
            font-size: 0.66rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--marun);
            margin-bottom: 6px;
        }

        .dev-value {
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--ink-title);
            line-height: 1.45;
        }

        .dev-sub {
            font-size: 0.78rem;
            color: var(--ink-body);
            margin-top: 2px;
        }

        /* 7. FOOTER */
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
                <a href="rekomendasi.php">Rekomendasi</a>
                <a href="tentang.php" class="active">Tentang</a>
            </nav>
        </div>
    </header>

    <!-- PAGE HEADER -->
    <section class="page-header">
        <div class="wrap">
            <span class="kicker">BERANDA / TENTANG</span>
            <h1 class="page-title">Tentang Jelajah Bukittinggi</h1>
            <p class="page-sub">
                Platform informasi dan sistem pendukung keputusan untuk memilih destinasi wisata alam di Bukittinggi.
            </p>
        </div>
    </section>

    <!-- 01. PLATFORM -->
    <section class="platform-sec">
        <div class="wrap platform-grid">
            <div>
                <span class="kicker">PLATFORM</span>
                <h2 class="sec-title">Dari Keindahan Alam ke<br>Keputusan yang Tepat</h2>

                <div class="ed-photo-box">
                    <img src="images/Ngarai Sianok.jpg"
                         onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1000&q=80';"
                         alt="Panorama Ngarai Sianok Bukittinggi">
                </div>
                <div class="ed-fig-caption">
                    <span>Bukittinggi, Sumatera Barat</span>
                    <span>Fig. 01</span>
                </div>
            </div>

            <div class="platform-text">
                <p>
                    Bukittinggi memiliki beragam destinasi wisata alam dengan karakter dan pengalaman yang berbeda. Pilihan yang banyak terkadang membuat wisatawan membutuhkan pertimbangan sebelum menentukan tempat yang sesuai dengan keinginan, kebutuhan, serta anggaran perjalanan.
                </p>
                <p>
                    <strong>JELAJAH BUKITTINGGI</strong> hadir sebagai platform informasi dan sistem pendukung keputusan yang membantu pengunjung menemukan destinasi wisata alam berdasarkan sejumlah kriteria dan preferensi yang dipilih.
                </p>
                <p>
                    Melalui metode <em>Simple Additive Weighting</em> (SAW), sistem mengolah kriteria penilaian untuk menghasilkan peringkat alternatif destinasi, sehingga rekomendasi yang diperoleh lebih terarah dan objektif.
                </p>
            </div>
        </div>
    </section>

    <!-- 02. TUJUAN -->
    <section class="tujuan-sec">
        <div class="wrap">
            <div class="tujuan-head">
                <span class="kicker">TUJUAN</span>
                <h2 class="sec-title" style="margin-bottom: 0;">Apa yang Ingin Dicapai</h2>
            </div>

            <div class="tujuan-grid">
                <div>
                    <div class="item-num">01</div>
                    <h3 class="item-title">Memperkenalkan Destinasi</h3>
                    <p class="item-desc">
                        Menyajikan informasi wisata alam Bukittinggi mulai dari Ngarai Sianok, Panorama Baru, hingga Taman Panorama.
                    </p>
                </div>

                <div>
                    <div class="item-num">02</div>
                    <h3 class="item-title">Membantu Pertimbangan</h3>
                    <p class="item-desc">
                        Membantu wisatawan menimbang pilihan sesuai keinginan, kebutuhan, dan anggaran perjalanan.
                    </p>
                </div>

                <div>
                    <div class="item-num">03</div>
                    <h3 class="item-title">Rekomendasi Objektif</h3>
                    <p class="item-desc">
                        Menghasilkan peringkat destinasi dari perhitungan SAW, bukan sekadar anggapan.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- 03. BAND METODE SAW (#70201E) -->
    <section class="marun-band">
        <div class="wrap">
            <span class="kicker" style="color: #E8C5A5;">METODE</span>
            <h2 class="serif" style="font-size: 1.9rem; color: #FFF8F0;">Mengapa Simple Additive Weighting?</h2>
            <div class="formula-display">
                V<sub>i</sub> = &Sigma; w<sub>j</sub> &middot; r<sub>ij</sub>
            </div>

            <div class="saw-3-cols">
                <div>
                    <div class="serif" style="font-size: 1.3rem; color: #E8C5A5; margin-bottom: 4px;">01</div>
                    <h4 style="font-size: 0.98rem; color: #FFF8F0; margin-bottom: 6px;">Sederhana</h4>
                    <p style="font-size: 0.84rem; color: #F3DEC9;">
                        Langkah hitungnya mudah dipahami: normalisasi, pembobotan, lalu penjumlahan.
                    </p>
                </div>

                <div>
                    <div class="serif" style="font-size: 1.3rem; color: #E8C5A5; margin-bottom: 4px;">02</div>
                    <h4 style="font-size: 0.98rem; color: #FFF8F0; margin-bottom: 6px;">Sesuai Preferensi</h4>
                    <p style="font-size: 0.84rem; color: #F3DEC9;">
                        Setiap kriteria dapat diberi bobot sesuai prioritas pengguna.
                    </p>
                </div>

                <div>
                    <div class="serif" style="font-size: 1.3rem; color: #E8C5A5; margin-bottom: 4px;">03</div>
                    <h4 style="font-size: 0.98rem; color: #FFF8F0; margin-bottom: 6px;">Hasil Berperingkat</h4>
                    <p style="font-size: 0.84rem; color: #F3DEC9;">
                        Keluaran berupa urutan destinasi dari nilai preferensi tertinggi.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- 04. PENGEMBANG — DI BALIK SISTEM INI -->
    <section class="dev-sec">
        <div class="wrap">
            <div class="dev-head">
                <span class="kicker">PENGEMBANG</span>
                <h2 class="sec-title" style="margin-bottom: 0;">Di Balik Sistem Ini</h2>
            </div>

            <div class="dev-grid">
                <div>
                    <div class="dev-label">NAMA</div>
                    <div class="dev-value">Awa Aimasugira</div>
                    <div class="dev-sub">NIM. 2924021</div>
                </div>

                <div>
                    <div class="dev-label">INSTITUSI</div>
                    <div class="dev-value">UIN Sjech M. Djamil Djambek Bukittinggi</div>
                    <div class="dev-sub">Fakultas Sains dan Teknologi</div>
                </div>

                <div>
                    <div class="dev-label">MATA KULIAH / PROYEK</div>
                    <div class="dev-value">Sistem Pendukung Keputusan</div>
                    <div class="dev-sub">Program Studi Informatika</div>
                </div>

                <div>
                    <div class="dev-label">KONTAK</div>
                    <div class="dev-value">aimasugiraawa@gmail.com</div>
                    <div class="dev-sub">Bukittinggi, Sumatera Barat</div>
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

</body>
</html>