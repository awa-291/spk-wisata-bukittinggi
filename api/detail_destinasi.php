<?php
require_once __DIR__ . '/config.php';
$pdo = db();

// Ambil ID destinasi dari parameter URL (?id=...)
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM destinasi WHERE id_destinasi = ?");
    $stmt->execute([$id]);
    $dest = $stmt->fetch();
} else {
    $dest = $pdo->query("SELECT * FROM destinasi ORDER BY id_destinasi ASC LIMIT 1")->fetch();
}

if (!$dest) {
    header('Location: destinasi.php');
    exit;
}

$did = (int)$dest['id_destinasi'];

// Ambil daftar kriteria & nilai destinasi ini
$kriteria_rows = $pdo->query("SELECT * FROM kriteria ORDER BY id_kriteria ASC")->fetchAll();
$nilai_stmt    = $pdo->prepare("SELECT id_kriteria, nilai FROM nilai WHERE id_destinasi = ?");
$nilai_stmt->execute([$did]);
$nilai_dest = [];
foreach ($nilai_stmt->fetchAll() as $nr) {
    $nilai_dest[(int)$nr['id_kriteria']] = (float)$nr['nilai'];
}

// Ambil destinasi lainnya untuk rekomendasi bacaan di bagian bawah
$stmt_other = $pdo->prepare("SELECT * FROM destinasi WHERE id_destinasi != ? ORDER BY id_destinasi ASC LIMIT 2");
$stmt_other->execute([$did]);
$destinasi_lain = $stmt_other->fetchAll();

// Helper narasi & foto editorial lengkap per destinasi (sesuai folder images/)
function detail_editorial_destinasi(array $d): array {
    $key = mb_strtolower($d['nama']);

    if (str_contains($key, 'jam gadang')) {
        return [
            'wilayah'   => 'PUSAT KOTA BUKITTINGGI',
            'koordinat' => '0°18′19″ LS 100°22′09″ BT',
            'jam_buka'  => '24 Jam (Taman Kota)',
            'ringkasan' => 'Menara jam bersejarah ikon Kota Bukittinggi dengan atap bagonjong khas Minangkabau yang dikelilingi taman kota asri dan panorama pegunungan.',
            'narasi_1'  => 'Dibangun pada tahun 1926, Jam Gadang berdiri megah di jantung Kota Bukittinggi dengan arsitektur menara tinggi dan atap gonjong tradisional Minangkabau yang menjadi penanda utama kota.',
            'narasi_2'  => 'Kawasan taman pelataran di sekitarnya tertata rapi dengan jalur pejalan kaki luas, area duduk santai, serta latar lanskap perbukitan sejuk yang ramai dikunjungi wisatawan sepanjang hari.',
            'aktivitas' => ['Ikon Sejarah Bukittinggi', 'Taman Pelataran Kota', 'Fotografi Arsitektur Gonjong', 'Akses Pusat Kota'],
            'img_local' => 'images/Jam Gadang.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1200&q=80',
        ];
    } elseif (str_contains($key, 'taman panorama') || str_contains($key, 'panorama')) {
        return [
            'wilayah'   => 'KAYU KUBU, BUKITTINGGI',
            'koordinat' => '0°18′36″ LS 100°21′54″ BT',
            'jam_buka'  => '07.30 – 18.00 WIB',
            'ringkasan' => 'Taman Panorama menawarkan area taman rindang di tepi tebing yang memperlihatkan kemegahan lanskap Ngarai Sianok secara menyeluruh.',
            'narasi_1'  => 'Taman Panorama merupakan salah satu ruang terbuka alam paling ikonik di Bukittinggi. Lokasinya yang dekat dengan pusat kota memudahkan wisatawan menikmati pemandangan lembah tanpa harus menempuh perjalanan jauh.',
            'narasi_2'  => 'Dilengkapi jalur pejalan kaki yang tertata, gazebo peristirahatan, serta area pepohonan teduh, tempat ini cocok untuk rekreasi santai bersama keluarga.',
            'aktivitas' => ['Taman Tepi Ngarai', 'Jalur Jalan Santai', 'Gazebo & Area Teduh', 'Akses Dekat Pusat Kota'],
            'img_local' => 'images/Taman Panorama.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=1200&q=80',
        ];
    } elseif (str_contains($key, 'ngarai')) {
        return [
            'wilayah'   => 'GUGUK PANJANG, BUKITTINGGI',
            'koordinat' => '0°18′ LS 100°21′ BT',
            'jam_buka'  => '07.00 – 18.00 WIB',
            'ringkasan' => 'Ngarai Sianok menghadirkan keindahan lembah curam sepanjang belasan kilometer dengan dinding tebing hijau menjulang dan aliran Batang Sianok di dasarnya.',
            'narasi_1'  => 'Terbentuk akibat aktivitas patahan Semangko, Ngarai Sianok menyuguhkan panorama alam yang megah sekaligus menenangkan. Dinding tebing setinggi sekitar 100 meter berdiri kokoh mengapit hamparan sawah hijau dan sungai jernih yang berkelok di dasar lembah.',
            'narasi_2'  => 'Pengunjung dapat menikmati suasana udara pegunungan yang sejuk, berjalan santai menyusuri jalur tepi ngarai, berfoto dengan latar tebing curam, maupun melanjutkan perjalanan menuju kawasan Koto Gadang.',
            'aktivitas' => ['Panorama Tebing & Lembah', 'Fotografi Lanskap', 'Jelajah Tepi Sungai Batang Sianok', 'Wisata Alam Keluarga'],
            'img_local' => 'images/Ngarai Sianok.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1200&q=80',
        ];
    } elseif (str_contains($key, 'lobang')) {
        return [
            'wilayah'   => 'BUKIT CANGANG, BUKITTINGGI',
            'koordinat' => '0°18′38″ LS 100°21′52″ BT',
            'jam_buka'  => '07.30 – 18.00 WIB',
            'ringkasan' => 'Terowongan perlindungan bersejarah di dinding tebing Ngarai Sianok dengan jaringan lorong panjang yang sejuk dan sarat nilai historis.',
            'narasi_1'  => 'Lobang Jepang merupakan kompleks bunker bawah tanah yang dipahat menembus batuan cadas di tepi Ngarai Sianok dengan panjang lorong mencapai ribuan meter.',
            'narasi_2'  => 'Di dalamnya terdapat ruang amunisi, ruang sidang, dapur, hingga pintu pengintaian yang langsung menghadap ke lembah ngarai di kawasan Taman Panorama.',
            'aktivitas' => ['Wisata Sejarah Bunker', 'Jelajah Lorong Bawah Tanah', 'Pintu Pengintaian Ngarai', 'Edukasi Historis'],
            'img_local' => 'images/Lobang Jepang.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?auto=format&fit=crop&w=1200&q=80',
        ];
    } elseif (str_contains($key, 'istana bung hatta')) {
        return [
            'wilayah'   => 'CAMPAGO IPUH, BUKITTINGGI',
            'koordinat' => '0°18′15″ LS 100°22′06″ BT',
            'jam_buka'  => '08.00 – 17.00 WIB',
            'ringkasan' => 'Gedung bersejarah bergaya arsitektur kolonial dengan halaman taman luas yang pernah menjadi kediaman resmi Wakil Presiden pertama RI, Mohammad Hatta.',
            'narasi_1'  => 'Terletak tepat di seberang kawasan Jam Gadang, Istana Bung Hatta memiliki nilai sejarah penting pada masa pemerintahan darurat Republik Indonesia di Bukittinggi.',
            'narasi_2'  => 'Bangunan utama yang terawat rapi dikelilingi pepohonan rindang dan taman hijau yang menghadirkan ketenangan di tengah pusat kota.',
            'aktivitas' => ['Arsitektur Bersejarah', 'Taman Halaman Asri', 'Napak Tilas Perjuangan', 'Pusat Kota Bukittinggi'],
            'img_local' => 'images/Istana Bung Hatta.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1200&q=80',
        ];
    } elseif (str_contains($key, 'fort de kock')) {
        return [
            'wilayah'   => 'BENTENG PASAR ATAS, BUKITTINGGI',
            'koordinat' => '0°18′04″ LS 100°22′05″ BT',
            'jam_buka'  => '07.30 – 17.30 WIB',
            'ringkasan' => 'Peninggalan benteng pertahanan bersejarah di puncak Bukit Jirek yang dikelilingi taman kota rindang dan meriam kuno.',
            'narasi_1'  => 'Benteng Fort de Kock berdiri di atas bukit strategis dengan panorama kota Bukittinggi dari ketinggian serta koleksi meriam peninggalan masa kolonial.',
            'narasi_2'  => 'Kawasan ini terhubung langsung dengan Taman Margasatwa Kinantan melalui Jembatan Limpapeh sehingga menjadi satu kesatuan wisata sejarah dan alam.',
            'aktivitas' => ['Situs Benteng Bukit Jirek', 'Meriam Bersejarah', 'Taman Hutan Kota', 'Terhubung Jembatan Limpapeh'],
            'img_local' => 'images/Benteng Fort de Kock.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1200&q=80',
        ];
    } elseif (str_contains($key, 'kinantan')) {
        return [
            'wilayah'   => 'BENTENG PASAR ATAS, BUKITTINGGI',
            'koordinat' => '0°18′02″ LS 100°22′12″ BT',
            'jam_buka'  => '08.00 – 17.00 WIB',
            'ringkasan' => 'Salah satu taman margasatwa tertua di Indonesia yang memadukan konservasi satwa, Museum Rumah Adat Baanjuang, dan suasana hutan kota yang sejuk.',
            'narasi_1'  => 'Taman Margasatwa dan Budaya Kinantan berdiri di atas Bukit Cubadak Bungkuak dengan koleksi beragam satwa endemik Sumatera maupun mancanegara.',
            'narasi_2'  => 'Di dalam area taman juga berdiri Rumah Adat Baanjuang yang menyimpan koleksi benda budaya Minangkabau untuk wisata edukasi keluarga.',
            'aktivitas' => ['Konservasi Satwa', 'Museum Rumah Adat Baanjuang', 'Wisata Edukasi Keluarga', 'Pepohonan Rindang'],
            'img_local' => 'images/Taman Margasatwa Kinantan.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=1200&q=80',
        ];
    } elseif (str_contains($key, 'limpapeh')) {
        return [
            'wilayah'   => 'BENTENG PASAR ATAS, BUKITTINGGI',
            'koordinat' => '0°18′03″ LS 100°22′08″ BT',
            'jam_buka'  => '08.00 – 17.00 WIB',
            'ringkasan' => 'Jembatan gantung ikonik beratap gonjong khas Minangkabau yang membentang di atas jalan raya penghubung Benteng Fort de Kock dan Kinantan.',
            'narasi_1'  => 'Jembatan Limpapeh memiliki panjang sekitar 90 meter dengan ornamen atap bagonjong berwarna merah marun yang mencolok di antara pepohonan bukit.',
            'narasi_2'  => 'Dari atas jembatan gantung ini, pengunjung dapat merasakan sensasi melintas di ketinggian sambil melihat lanskap kota Bukittinggi.',
            'aktivitas' => ['Jembatan Gantung Ikonik', 'Arsitektur Atap Gonjong', 'Spot Foto Ketinggian', 'Akses Antar Bukit'],
            'img_local' => 'images/Jembatan Limpapeh.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1200&q=80',
        ];
    } elseif (str_contains($key, 'koto gadang')) {
        return [
            'wilayah'   => 'KOTO GADANG / NGARAI SIANOK',
            'koordinat' => '0°18′45″ LS 100°21′18″ BT',
            'jam_buka'  => '07.00 – 17.30 WIB',
            'ringkasan' => 'Jalur tangga menyusuri lembah hijau Ngarai Sianok dengan jembatan gantung yang menghubungkan Bukittinggi menuju Nagari Koto Gadang.',
            'narasi_1'  => 'Janjang Koto Gadang menyajikan pengalaman berjalan kaki menyusuri dinding lembah dengan pemandangan tebing curam, pepohonan tropis, dan aliran sungai di bawahnya.',
            'narasi_2'  => 'Rute ini bermuara di Nagari Koto Gadang yang terkenal dengan kerajinan perak tradisional dan suasana pedesaan Minangkabau yang tenang.',
            'aktivitas' => ['Trekking Tangga Lembah', 'Jembatan Gantung Ngarai', 'Panorama Alam Terbuka', 'Jelajah Koto Gadang'],
            'img_local' => 'images/Janjang Koto Gadang.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1200&q=80',
        ];
    } elseif (str_contains($key, 'rumah kelahiran')) {
        return [
            'wilayah'   => 'AUR TAJUNGKANG, BUKITTINGGI',
            'koordinat' => '0°18′27″ LS 100°22′15″ BT',
            'jam_buka'  => '08.00 – 16.00 WIB',
            'ringkasan' => 'Museum rumah kayu tradisional Minangkabau yang merekonstruksi tata ruang asli tempat kelahiran dan masa kecil Bung Hatta.',
            'narasi_1'  => 'Rumah Kelahiran Bung Hatta mempertahankan arsitektur rumah kayu dua lantai dengan perabotan klasik, kamar tidur masa kecil, serta koleksi foto dokumentasi sejarah.',
            'narasi_2'  => 'Suasana rumah yang bersih, teduh, dan tertata rapi memberikan pengalaman wisata sejarah yang intim di kawasan pusat Bukittinggi.',
            'aktivitas' => ['Museum Rumah Kayu', 'Napak Tilas Bung Hatta', 'Edukasi Sejarah Nasional', 'Lokasi Pusat Kota'],
            'img_local' => 'images/Rumah Kelahiran Bung Hatta.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1200&q=80',
        ];
    } elseif (str_contains($key, 'janjang saribu')) {
        return [
            'wilayah'   => 'NGARAI SIANOK, GUGUK PANJANG',
            'koordinat' => '0°18′22″ LS 100°21′35″ BT',
            'jam_buka'  => '07.00 – 18.00 WIB',
            'ringkasan' => 'Rangkaian anak tangga panjang di tepi tebing Ngarai Sianok dengan gardu pandang menghadap panorama lembah dan perbukitan.',
            'narasi_1'  => 'Janjang Saribu membentang mengikuti kontur tebing curam Ngarai Sianok dengan pemandangan terbuka ke arah hamparan hijau lembah dan Gunung Singgalang.',
            'narasi_2'  => 'Tersedia beberapa titik istirahat dan gardu pandang bagi pengunjung yang ingin menikmati udara pagi yang segar sambil berfoto.',
            'aktivitas' => ['Jalur Tangga Tepi Tebing', 'Gardu Pandang Lembah', 'Spot Foto Panorama', 'Wisata Alam Pagi'],
            'img_local' => 'images/Janjang Saribu.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1200&q=80',
        ];
    } elseif (str_contains($key, 'tri daya eka dharma')) {
        return [
            'wilayah'   => 'KAYU KUBU, BUKITTINGGI',
            'koordinat' => '0°18′34″ LS 100°21′58″ BT',
            'jam_buka'  => '08.00 – 16.00 WIB',
            'ringkasan' => 'Museum perjuangan kemerdekaan dengan halaman luas yang menyimpan koleksi peralatan militer dan arsip dokumentasi sejarah.',
            'narasi_1'  => 'Museum Tri Daya Eka Dharma berlokasi tidak jauh dari Taman Panorama dan menampilkan berbagai koleksi sejarah perjuangan mempertahankan kemerdekaan di Sumatera Tengah.',
            'narasi_2'  => 'Halamannya yang asri dan lapang membuat kawasan museum ini nyaman dikunjungi untuk wisata edukasi maupun rekreasi keluarga.',
            'aktivitas' => ['Museum Perjuangan', 'Koleksi Sejarah Militer', 'Halaman Taman Luas', 'Wisata Edukasi'],
            'img_local' => 'images/Museum Tri Daya Eka Dharma.jpg',
            'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1200&q=80',
        ];
    }

    return [
        'wilayah'   => mb_strtoupper($d['lokasi']),
        'koordinat' => '0°18′ LS 100°22′ BT',
        'jam_buka'  => '08.00 – 17.30 WIB',
        'ringkasan' => 'Destinasi wisata alam pilihan di dataran tinggi Bukittinggi yang menawarkan ketenangan lanskap pegunungan dan udara sejuk.',
        'narasi_1'  => $d['nama'] . ' merupakan salah satu daya tarik wisata alam di kawasan ' . $d['lokasi'] . ' yang menyajikan suasana asri khas dataran tinggi Minangkabau.',
        'narasi_2'  => 'Dengan akses yang terjangkau dari pusat Kota Bukittinggi, destinasi ini menjadi alternatif menarik bagi wisatawan yang mencari ketenangan alam.',
        'aktivitas' => ['Wisata Alam Terbuka', 'Fotografi Alam', 'Rekreasi Santai'],
        'img_local' => 'images/' . $d['nama'] . '.jpg',
        'img_web'   => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1200&q=80',
    ];
}

function label_skor_detail(?float $skor): string {
    if ($skor === null) return '-';
    $s = (int)round($skor);
    return match ($s) {
        5 => 'Sangat Baik (5/5)',
        4 => 'Baik (4/5)',
        3 => 'Cukup (3/5)',
        2 => 'Kurang (2/5)',
        default => 'Terbatas (' . $s . '/5)',
    };
}

$info = detail_editorial_destinasi($dest);
if (function_exists('foto_destinasi') && !file_exists(__DIR__ . '/' . $info['img_local'])) {
    $info['img_local'] = foto_destinasi($dest['nama'], $info['img_local']);
}

$skor_akses     = null;
$skor_fasilitas = null;
foreach ($kriteria_rows as $krow) {
    $kid   = (int)$krow['id_kriteria'];
    $kname = mb_strtolower($krow['nama_kriteria']);
    if (str_contains($kname, 'akses')) {
        $skor_akses = $nilai_dest[$kid] ?? null;
    } elseif (str_contains($kname, 'fasilitas')) {
        $skor_fasilitas = $nilai_dest[$kid] ?? null;
    }
}

$kategori_str = trim((string)($dest['kategori'] ?? ''));
if ($kategori_str === '') {
    $kategori_str = 'Wisata Alam';
}

$harga_str = ((int)$dest['harga_tiket'] === 0)
    ? 'Gratis'
    : 'Rp ' . number_format((int)$dest['harga_tiket'], 0, ',', '.');
$jarak_str = number_format((float)$dest['jarak'], 1, ',', '.') . ' km';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($dest['nama']) ?> — Detail Destinasi JELAJAH.</title>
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

        /* 2. HEADER DETAIL */
        .detail-header {
            padding: 48px 0 40px;
            border-bottom: 1px solid var(--border-warm);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--marun);
            text-decoration: none;
            margin-bottom: 18px;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .kicker {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--marun);
            margin-bottom: 10px;
            display: block;
        }

        .detail-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2.7rem, 5vw, 4rem);
            font-weight: 700;
            line-height: 1.05;
            color: var(--ink-title);
            margin-bottom: 14px;
        }

        .detail-lead {
            font-size: 0.95rem;
            color: var(--ink-body);
            max-width: 620px;
        }

        /* 3. FOTO UTAMA & RINGKASAN PARAMETER */
        .hero-media-sec {
            padding: 48px 0 64px;
            border-bottom: 1px solid var(--border-warm);
        }

        .ed-photo-hero {
            width: 100%;
            aspect-ratio: 16 / 8;
            max-height: 470px;
            overflow: hidden;
            background: linear-gradient(150deg, #8F2424 0%, #4A2119 100%);
            border: 1px solid var(--border-warm);
        }

        @media (max-width: 720px) {
            .ed-photo-hero { aspect-ratio: 4 / 3; }
        }

        .ed-photo-hero img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .ed-fig-caption {
            display: flex;
            justify-content: space-between;
            padding-top: 8px;
            font-size: 0.74rem;
            color: var(--ink-body);
            margin-bottom: 44px;
        }

        .detail-body-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 54px;
            align-items: start;
        }

        @media (max-width: 880px) {
            .detail-body-grid { grid-template-columns: 1fr; }
        }

        .narasi-col h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            font-weight: 700;
            color: var(--ink-title);
            margin-bottom: 16px;
        }

        .narasi-col p {
            font-size: 0.92rem;
            margin-bottom: 18px;
            text-align: justify;
        }

        .tag-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 22px;
        }

        .tag-pill {
            font-size: 0.76rem;
            font-weight: 500;
            padding: 6px 14px;
            background-color: var(--bg-tint);
            border: 1px solid var(--border-warm);
            color: var(--ink-title);
        }

        /* KARTU PARAMETER SAW KANAN */
        .spec-panel {
            background-color: var(--bg-card);
            border: 1px solid var(--border-warm);
            padding: 28px;
        }

        .spec-panel-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.55rem;
            font-weight: 700;
            color: var(--ink-title);
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-warm);
            margin-bottom: 16px;
        }

        .spec-row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 12px 0;
            border-bottom: 1px solid var(--border-warm);
            font-size: 0.86rem;
        }

        .spec-row span:first-child {
            color: var(--ink-body);
        }

        .spec-row strong {
            color: var(--ink-title);
            text-align: right;
        }

        .btn-marun {
            background-color: var(--marun);
            color: #FFF8F0;
            padding: 12px 22px;
            border: 1.5px solid var(--marun);
            font-family: 'Poppins', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            margin-top: 22px;
            transition: 0.2s;
        }

        .btn-marun:hover {
            background-color: var(--marun-dark);
            border-color: var(--marun-dark);
        }

        /* 4. DESTINASI LAINNYA */
        .other-sec {
            padding: 64px 0 76px;
        }

        .other-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 36px;
            margin-top: 28px;
        }

        @media (max-width: 720px) {
            .other-grid { grid-template-columns: 1fr; }
        }

        .other-card {
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .other-photo {
            aspect-ratio: 16 / 10;
            overflow: hidden;
            border: 1px solid var(--border-warm);
            margin-bottom: 12px;
        }

        .other-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.4s ease;
        }

        .other-card:hover .other-photo img {
            transform: scale(1.03);
        }

        .other-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--ink-title);
        }

        .other-meta {
            font-size: 0.8rem;
            color: var(--ink-body);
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

    <!-- HEADER DETAIL -->
    <section class="detail-header">
        <div class="wrap">
            <a href="destinasi.php" class="back-link">&larr; Kembali ke Daftar Destinasi</a>
            <span class="kicker"><?= e($info['wilayah']) ?></span>
            <h1 class="detail-title"><?= e($dest['nama']) ?></h1>
            <p class="detail-lead"><?= e($info['ringkasan']) ?></p>
        </div>
    </section>

    <!-- FOTO & RINCIAN LENGKAP -->
    <section class="hero-media-sec">
        <div class="wrap">
            <div class="ed-photo-hero">
                <img src="<?= e($info['img_local']) ?>"
                     onerror="this.onerror=null; this.src='<?= e($info['img_web']) ?>';"
                     alt="<?= e($dest['nama']) ?>">
            </div>
            <div class="ed-fig-caption">
                <span><?= e($dest['lokasi']) ?> &bull; <?= e($info['koordinat']) ?></span>
                <span>Arsip Destinasi #<?= str_pad((string)$did, 2, '0', STR_PAD_LEFT) ?></span>
            </div>

            <div class="detail-body-grid">
                <div class="narasi-col">
                    <span class="kicker">GAMBARAN LANSKAP</span>
                    <h2>Mengenal <?= e($dest['nama']) ?></h2>
                    <p><?= e($info['narasi_1']) ?></p>
                    <p><?= e($info['narasi_2']) ?></p>

                    <div class="tag-list">
                        <?php foreach ($info['aktivitas'] as $akt): ?>
                            <span class="tag-pill"><?= e($akt) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <aside class="spec-panel">
                    <h3 class="spec-panel-title">Parameter Penilaian SAW</h3>

                    <div class="spec-row">
                        <span>Kategori</span>
                        <strong><?= e($kategori_str) ?></strong>
                    </div>
                    <div class="spec-row">
                        <span>Harga Tiket</span>
                        <strong><?= e($harga_str) ?></strong>
                    </div>
                    <div class="spec-row">
                        <span>Jarak dari Pusat Kota</span>
                        <strong><?= e($jarak_str) ?></strong>
                    </div>
                    <div class="spec-row">
                        <span>Fasilitas</span>
                        <strong><?= e(label_skor_detail($skor_fasilitas)) ?></strong>
                    </div>
                    <div class="spec-row">
                        <span>Aksesibilitas</span>
                        <strong><?= e(label_skor_detail($skor_akses)) ?></strong>
                    </div>
                    <div class="spec-row" style="border-bottom: none;">
                        <span>Jam Operasional</span>
                        <strong><?= e($info['jam_buka']) ?></strong>
                    </div>

                    <a href="rekomendasi.php" class="btn-marun">Hitung Peringkat di SAW &rarr;</a>
                </aside>
            </div>
        </div>
    </section>

    <!-- DESTINASI LAINNYA -->
    <?php if (!empty($destinasi_lain)): ?>
        <section class="other-sec">
            <div class="wrap">
                <span class="kicker">EKSPLORASI LAINNYA</span>
                <h2 class="serif" style="font-size: 2.1rem;">Destinasi Wisata Alam Lainnya</h2>

                <div class="other-grid">
                    <?php foreach ($destinasi_lain as $dl):
                        $info_dl = detail_editorial_destinasi($dl);
                        if (function_exists('foto_destinasi') && !file_exists(__DIR__ . '/' . $info_dl['img_local'])) {
                            $info_dl['img_local'] = foto_destinasi($dl['nama'], $info_dl['img_local']);
                        }
                        $harga_dl = ((int)$dl['harga_tiket'] === 0)
                            ? 'Gratis'
                            : 'Rp ' . number_format((int)$dl['harga_tiket'], 0, ',', '.');
                    ?>
                        <a href="detail_destinasi.php?id=<?= (int)$dl['id_destinasi'] ?>" class="other-card">
                            <div class="other-photo">
                                <img src="<?= e($info_dl['img_local']) ?>"
                                     onerror="this.onerror=null; this.src='<?= e($info_dl['img_web']) ?>';"
                                     alt="<?= e($dl['nama']) ?>">
                            </div>
                            <div class="other-title"><?= e($dl['nama']) ?></div>
                            <div class="other-meta">
                                <?= e($dl['lokasi']) ?> &bull; Tiket <?= e($harga_dl) ?> &bull; <?= number_format((float)$dl['jarak'], 1, ',', '.') ?> km
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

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