<?php
session_start();
require_once __DIR__ . '/../config.php';

// Keluar (Logout)
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Proteksi halaman pengelola
if (empty($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$pdo        = db();
$tab        = $_GET['tab'] ?? 'destinasi';
$flash      = $_SESSION['flash_msg'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'ok';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

// Pastikan folder images/ tersedia
$images_dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images';
if (!is_dir($images_dir)) {
    @mkdir($images_dir, 0777, true);
}

// Helper simpan file foto upload ke images/<Nama Destinasi>.jpg
function simpan_foto_destinasi(array $file, string $nama_destinasi, string $images_dir): bool {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
        return false;
    }

    $ext_valid = ['jpg', 'jpeg', 'png', 'webp'];
    $ext_asli  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext_asli, $ext_valid, true)) {
        return false;
    }

    // Bersihkan karakter ilegal nama file Windows tapi pertahankan spasi & huruf asli
    $nama_aman = preg_replace('/[\\\\\\/\\:\\*\\?\\"\\<\\>\\|]/', '', trim($nama_destinasi));
    if ($nama_aman === '') {
        return false;
    }

    $tujuan = $images_dir . DIRECTORY_SEPARATOR . $nama_aman . '.jpg';

    // Konversi ke JPG standar jika GD aktif agar kompatibel di semua halaman
    if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
        $raw = @file_get_contents($file['tmp_name']);
        if ($raw !== false) {
            $img = @imagecreatefromstring($raw);
            if ($img !== false) {
                $ok = @imagejpeg($img, $tujuan, 90);
                imagedestroy($img);
                if ($ok) {
                    return true;
                }
            }
        }
    }

    return @move_uploaded_file($file['tmp_name'], $tujuan);
}

// Deteksi kolom dinamis pada tabel destinasi
$dest_cols = [];
try {
    foreach ($pdo->query("SHOW COLUMNS FROM destinasi")->fetchAll() as $col) {
        $dest_cols[] = $col['Field'];
    }
} catch (Throwable $e) {
    $dest_cols = ['id_destinasi', 'nama', 'lokasi', 'harga_tiket', 'jarak'];
}
$punya_kategori = in_array('kategori', $dest_cols, true);
$punya_foto_col = in_array('foto', $dest_cols, true);

// Deteksi kolom dinamis pada tabel kriteria (jenis / atribut / sifat / tipe)
$krit_cols = [];
try {
    foreach ($pdo->query("SHOW COLUMNS FROM kriteria")->fetchAll() as $col) {
        $krit_cols[] = $col['Field'];
    }
} catch (Throwable $e) {
    $krit_cols = ['id_kriteria', 'nama_kriteria', 'bobot', 'jenis'];
}

$kolom_atribut = null;
foreach (['jenis', 'atribut', 'sifat', 'tipe'] as $kandidat) {
    if (in_array($kandidat, $krit_cols, true)) {
        $kolom_atribut = $kandidat;
        break;
    }
}
$punya_bobot = in_array('bobot', $krit_cols, true);

// Helper membaca jenis Cost / Benefit
function get_jenis_kriteria(array $k): string {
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

// =========================================================================
// PROSES AKSI POST (TAMBAH, UBAH, HAPUS DESTINASI, KRITERIA, & NILAI)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // 1. SIMPAN DESTINASI (TAMBAH / EDIT + UPLOAD/UBAH FOTO)
    if ($aksi === 'simpan_destinasi') {
        $id_dest     = (int)($_POST['id_destinasi'] ?? 0);
        $nama        = trim($_POST['nama'] ?? '');
        $lokasi      = trim($_POST['lokasi'] ?? '');
        $harga_tiket = max(0, (int)($_POST['harga_tiket'] ?? 0));
        $jarak       = max(0.0, (float)str_replace(',', '.', $_POST['jarak'] ?? '0'));
        $ada_upload  = isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;

        if ($nama !== '' && $lokasi !== '') {
            if ($id_dest > 0) {
                // Ambil nama lama untuk jaga-jaga jika nama destinasi diganti
                $st_old = $pdo->prepare("SELECT nama FROM destinasi WHERE id_destinasi = ?");
                $st_old->execute([$id_dest]);
                $nama_lama = (string)($st_old->fetchColumn() ?: $nama);

                $sets   = ['nama = ?', 'lokasi = ?', 'harga_tiket = ?', 'jarak = ?'];
                $params = [$nama, $lokasi, $harga_tiket, $jarak];
                if ($punya_foto_col) {
                    $sets[]   = 'foto = ?';
                    $params[] = $nama . '.jpg';
                }
                $params[] = $id_dest;

                $stmt = $pdo->prepare("UPDATE destinasi SET " . implode(', ', $sets) . " WHERE id_destinasi = ?");
                $stmt->execute($params);

                // Jika nama berubah & tidak upload foto baru, rename file foto lama
                $file_lama = $images_dir . DIRECTORY_SEPARATOR . $nama_lama . '.jpg';
                $file_baru = $images_dir . DIRECTORY_SEPARATOR . $nama . '.jpg';
                if (!$ada_upload && $nama_lama !== $nama && file_exists($file_lama) && !file_exists($file_baru)) {
                    @rename($file_lama, $file_baru);
                }

                // Jika pengelola memilih foto baru, timpa foto destinasi
                $foto_ok = false;
                if ($ada_upload) {
                    $foto_ok = simpan_foto_destinasi($_FILES['foto'], $nama, $images_dir);
                }

                // Sinkronkan nilai Harga & Jarak pada tabel nilai
                $krits = $pdo->query("SELECT * FROM kriteria")->fetchAll();
                $up_n  = $pdo->prepare("UPDATE nilai SET nilai = ? WHERE id_destinasi = ? AND id_kriteria = ?");
                foreach ($krits as $kr) {
                    $kn = mb_strtolower($kr['nama_kriteria']);
                    if (str_contains($kn, 'harga') || str_contains($kn, 'biaya')) {
                        $up_n->execute([$harga_tiket, $id_dest, (int)$kr['id_kriteria']]);
                    } elseif (str_contains($kn, 'jarak')) {
                        $up_n->execute([$jarak, $id_dest, (int)$kr['id_kriteria']]);
                    }
                }

                $_SESSION['flash_msg'] = $foto_ok
                    ? 'Data dan foto destinasi "' . $nama . '" berhasil diperbarui.'
                    : 'Data destinasi "' . $nama . '" berhasil diperbarui.';
            } else {
                $cols   = ['nama', 'lokasi', 'harga_tiket', 'jarak'];
                $marks  = ['?', '?', '?', '?'];
                $params = [$nama, $lokasi, $harga_tiket, $jarak];
                if ($punya_kategori) {
                    $cols[]   = 'kategori';
                    $marks[]  = '?';
                    $params[] = 'Wisata Alam';
                }
                if ($punya_foto_col) {
                    $cols[]   = 'foto';
                    $marks[]  = '?';
                    $params[] = $nama . '.jpg';
                }

                $stmt = $pdo->prepare("INSERT INTO destinasi (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $marks) . ")");
                $stmt->execute($params);
                $new_did = (int)$pdo->lastInsertId();

                // Simpan foto jika diunggah
                $foto_ok = false;
                if ($ada_upload) {
                    $foto_ok = simpan_foto_destinasi($_FILES['foto'], $nama, $images_dir);
                }

                // Otomatis sinkronkan nilai Harga & Jarak jika kriteria tersebut ada
                $krits = $pdo->query("SELECT * FROM kriteria")->fetchAll();
                $ins_n = $pdo->prepare("INSERT INTO nilai (id_destinasi, id_kriteria, nilai) VALUES (?, ?, ?)");
                foreach ($krits as $kr) {
                    $kn = mb_strtolower($kr['nama_kriteria']);
                    if (str_contains($kn, 'harga') || str_contains($kn, 'biaya')) {
                        $val_init = $harga_tiket;
                    } elseif (str_contains($kn, 'jarak')) {
                        $val_init = $jarak;
                    } else {
                        $val_init = 4;
                    }
                    $ins_n->execute([$new_did, (int)$kr['id_kriteria'], $val_init]);
                }

                $_SESSION['flash_msg'] = $foto_ok
                    ? 'Destinasi baru "' . $nama . '" beserta fotonya berhasil ditambahkan.'
                    : 'Destinasi baru "' . $nama . '" berhasil ditambahkan.';
            }
        }
        header('Location: index.php?tab=destinasi');
        exit;
    }

    // 2. HAPUS DESTINASI
    if ($aksi === 'hapus_destinasi') {
        $id_dest = (int)($_POST['id_destinasi'] ?? 0);
        if ($id_dest > 0) {
            $pdo->prepare("DELETE FROM nilai WHERE id_destinasi = ?")->execute([$id_dest]);
            $pdo->prepare("DELETE FROM destinasi WHERE id_destinasi = ?")->execute([$id_dest]);
            $_SESSION['flash_msg'] = 'Destinasi berhasil dihapus dari sistem.';
        }
        header('Location: index.php?tab=destinasi');
        exit;
    }

    // 3. SIMPAN KRITERIA (TAMBAH / EDIT)
    if ($aksi === 'simpan_kriteria') {
        $id_krit = (int)($_POST['id_kriteria'] ?? 0);
        $nama_k  = trim($_POST['nama_kriteria'] ?? '');
        $bobot_k = max(0.01, (float)str_replace(',', '.', $_POST['bobot'] ?? '0.2'));
        $jenis_k = strtolower(trim($_POST['jenis'] ?? 'benefit')) === 'cost' ? 'cost' : 'benefit';

        if ($nama_k !== '') {
            if ($id_krit > 0) {
                $sets   = ['nama_kriteria = ?'];
                $params = [$nama_k];
                if ($punya_bobot) {
                    $sets[]   = 'bobot = ?';
                    $params[] = $bobot_k;
                }
                if ($kolom_atribut !== null) {
                    $sets[]   = "$kolom_atribut = ?";
                    $params[] = $jenis_k;
                }
                $params[] = $id_krit;
                $sql = "UPDATE kriteria SET " . implode(', ', $sets) . " WHERE id_kriteria = ?";
                $pdo->prepare($sql)->execute($params);
                $_SESSION['flash_msg'] = 'Kriteria "' . $nama_k . '" berhasil diperbarui.';
            } else {
                $cols   = ['nama_kriteria'];
                $marks  = ['?'];
                $params = [$nama_k];
                if ($punya_bobot) {
                    $cols[]   = 'bobot';
                    $marks[]  = '?';
                    $params[] = $bobot_k;
                }
                if ($kolom_atribut !== null) {
                    $cols[]   = $kolom_atribut;
                    $marks[]  = '?';
                    $params[] = $jenis_k;
                }
                $sql = "INSERT INTO kriteria (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $marks) . ")";
                $pdo->prepare($sql)->execute($params);
                $new_kid = (int)$pdo->lastInsertId();

                // Beri nilai awal 3 ke semua destinasi untuk kriteria baru ini
                $dests = $pdo->query("SELECT id_destinasi FROM destinasi")->fetchAll();
                $ins_n = $pdo->prepare("INSERT INTO nilai (id_destinasi, id_kriteria, nilai) VALUES (?, ?, 3)");
                foreach ($dests as $ds) {
                    $ins_n->execute([(int)$ds['id_destinasi'], $new_kid]);
                }

                $_SESSION['flash_msg'] = 'Kriteria baru "' . $nama_k . '" berhasil ditambahkan.';
            }
        }
        header('Location: index.php?tab=kriteria');
        exit;
    }

    // 4. HAPUS KRITERIA
    if ($aksi === 'hapus_kriteria') {
        $id_krit = (int)($_POST['id_kriteria'] ?? 0);
        if ($id_krit > 0) {
            $pdo->prepare("DELETE FROM nilai WHERE id_kriteria = ?")->execute([$id_krit]);
            $pdo->prepare("DELETE FROM kriteria WHERE id_kriteria = ?")->execute([$id_krit]);
            $_SESSION['flash_msg'] = 'Kriteria berhasil dihapus.';
        }
        header('Location: index.php?tab=kriteria');
        exit;
    }

    // 5. SIMPAN MATRIKS PENILAIAN (X_ij)
    if ($aksi === 'simpan_nilai') {
        $matrix   = $_POST['nilai'] ?? [];
        $del_stmt = $pdo->prepare("DELETE FROM nilai WHERE id_destinasi = ? AND id_kriteria = ?");
        $ins_stmt = $pdo->prepare("INSERT INTO nilai (id_destinasi, id_kriteria, nilai) VALUES (?, ?, ?)");

        foreach ($matrix as $did_str => $krit_arr) {
            $did = (int)$did_str;
            if (!is_array($krit_arr)) continue;
            foreach ($krit_arr as $kid_str => $val_raw) {
                $kid = (int)$kid_str;
                $val = (float)str_replace(',', '.', (string)$val_raw);
                $del_stmt->execute([$did, $kid]);
                $ins_stmt->execute([$did, $kid, $val]);
            }
        }

        $_SESSION['flash_msg'] = 'Seluruh nilai penilaian destinasi berhasil disimpan.';
        header('Location: index.php?tab=nilai');
        exit;
    }
}

// =========================================================================
// AMBIL DATA TERBARU UNTUK DITAMPILKAN
// =========================================================================
$destinasi_list = $pdo->query("SELECT * FROM destinasi ORDER BY id_destinasi ASC")->fetchAll();
$kriteria_list  = $pdo->query("SELECT * FROM kriteria ORDER BY id_kriteria ASC")->fetchAll();

$nilai_map = [];
foreach ($pdo->query("SELECT id_destinasi, id_kriteria, nilai FROM nilai")->fetchAll() as $nr) {
    $nilai_map[(int)$nr['id_destinasi']][(int)$nr['id_kriteria']] = (float)$nr['nilai'];
}

// Data edit jika pengelola mengklik tombol Ubah
$edit_dest = null;
if ($tab === 'destinasi' && isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    foreach ($destinasi_list as $d) {
        if ((int)$d['id_destinasi'] === $eid) {
            $edit_dest = $d;
            break;
        }
    }
}

$edit_krit = null;
if ($tab === 'kriteria' && isset($_GET['edit'])) {
    $ekid = (int)$_GET['edit'];
    foreach ($kriteria_list as $k) {
        if ((int)$k['id_kriteria'] === $ekid) {
            $edit_krit = $k;
            break;
        }
    }
}

// Hitung Ringkasan SAW dengan Bobot Default
$total_bobot = 0.0;
foreach ($kriteria_list as $k) {
    $total_bobot += (float)($k['bobot'] ?? 0);
}

$hasil_saw = [];
if (!empty($destinasi_list) && !empty($kriteria_list)) {
    $sum_w = 0.0;
    foreach ($kriteria_list as $k) {
        $sum_w += max(0.0001, (float)($k['bobot'] ?? 1));
    }

    $extrema = [];
    foreach ($kriteria_list as $k) {
        $kid  = (int)$k['id_kriteria'];
        $vals = [];
        foreach ($destinasi_list as $d) {
            $vals[] = $nilai_map[(int)$d['id_destinasi']][$kid] ?? 0.0;
        }
        $extrema[$kid] = [
            'min' => !empty($vals) ? min($vals) : 0.0,
            'max' => !empty($vals) ? max($vals) : 0.0,
        ];
    }

    foreach ($destinasi_list as $d) {
        $did   = (int)$d['id_destinasi'];
        $total = 0.0;
        foreach ($kriteria_list as $k) {
            $kid   = (int)$k['id_kriteria'];
            $x_ij  = $nilai_map[$did][$kid] ?? 0.0;
            $w_j   = max(0.0001, (float)($k['bobot'] ?? 1)) / $sum_w;
            $jenis = get_jenis_kriteria($k);

            if ($jenis === 'cost') {
                $r_ij = ($x_ij > 0) ? ($extrema[$kid]['min'] / $x_ij) : 1.0;
            } else {
                $r_ij = ($extrema[$kid]['max'] > 0) ? ($x_ij / $extrema[$kid]['max']) : 0.0;
            }
            $total += $w_j * $r_ij;
        }
        $hasil_saw[] = [
            'nama'   => $d['nama'],
            'lokasi' => $d['lokasi'],
            'skor'   => $total,
            'persen' => round($total * 100),
        ];
    }
    usort($hasil_saw, fn($a, $b) => $b['skor'] <=> $a['skor']);
}

$juara_nama = !empty($hasil_saw) ? $hasil_saw[0]['nama'] : '-';
$sapaan_pengelola = $_SESSION['admin_nama'] ?? 'Pengelola';
if (strcasecmp($sapaan_pengelola, 'admin') === 0 || strcasecmp($sapaan_pengelola, 'administrator') === 0) {
    $sapaan_pengelola = 'Pengelola';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Pengelola — JELAJAH. Bukittinggi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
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

        body {
            background-color: var(--bg-cream);
            color: var(--ink-body);
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            line-height: 1.6;
        }

        .wrap {
            max-width: 1140px;
            margin: 0 auto;
            padding: 0 32px;
        }

        @media (max-width: 680px) {
            .wrap { padding: 0 20px; }
        }

        /* NAVBAR PENGELOLA */
        .admin-nav {
            background-color: var(--marun-dark);
            color: #FFF1E2;
            border-bottom: 1px solid rgba(255, 241, 226, 0.18);
        }

        .nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 68px;
            gap: 16px;
        }

        .brand-group {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-logo {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 700;
            font-size: 1.45rem;
            letter-spacing: 0.06em;
            color: #FFF8F0;
            text-decoration: none;
        }

        .badge-pengelola {
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            padding: 3px 9px;
            border: 1px solid rgba(255, 241, 226, 0.35);
            color: #E8C5A5;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .nav-actions a {
            color: #FFF1E2;
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 500;
        }

        .nav-actions a:hover { color: #E8C5A5; }

        .btn-logout {
            background-color: rgba(255, 248, 240, 0.12);
            padding: 6px 14px;
            border: 1px solid rgba(255, 241, 226, 0.3);
        }

        /* HEADER & STAT BAR */
        .dash-header {
            padding: 40px 0 32px;
            border-bottom: 1px solid var(--border-warm);
        }

        .kicker {
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--marun);
            display: block;
            margin-bottom: 6px;
        }

        .dash-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--ink-title);
            line-height: 1.1;
            margin-bottom: 24px;
        }

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        @media (max-width: 840px) {
            .stat-grid { grid-template-columns: repeat(2, 1fr); }
        }

        .stat-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-warm);
            padding: 18px 20px;
        }

        .stat-label {
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--ink-body);
            margin-bottom: 4px;
        }

        .stat-val {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.85rem;
            font-weight: 700;
            color: var(--ink-title);
            line-height: 1.15;
        }

        /* TAB NAVIGASI */
        .tab-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            border-bottom: 1px solid var(--border-warm);
            margin-top: 32px;
        }

        .tab-link {
            padding: 12px 22px;
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--ink-body);
            text-decoration: none;
            border: 1px solid transparent;
            border-bottom: none;
            margin-bottom: -1px;
        }

        .tab-link:hover {
            color: var(--ink-title);
        }

        .tab-link.active {
            background-color: var(--bg-card);
            color: var(--marun);
            border-color: var(--border-warm);
            border-bottom: 2px solid var(--bg-card);
        }

        /* AREA KONTEN TAB */
        .tab-panel {
            background-color: var(--bg-card);
            border: 1px solid var(--border-warm);
            border-top: none;
            padding: 34px 30px;
            margin-bottom: 64px;
        }

        .flash-ok {
            background-color: #EDF7ED;
            border: 1px solid #B7DFB9;
            color: #1E4620;
            padding: 12px 16px;
            font-size: 0.84rem;
            margin-top: 24px;
        }

        .flash-err {
            background-color: #FDECEA;
            border: 1px solid #F5C2C0;
            color: #611A15;
            padding: 12px 16px;
            font-size: 0.84rem;
            margin-top: 24px;
        }

        .split-2 {
            display: grid;
            grid-template-columns: 340px 1fr;
            gap: 36px;
            align-items: start;
        }

        @media (max-width: 900px) {
            .split-2 { grid-template-columns: 1fr; }
        }

        .form-box {
            background-color: var(--bg-cream);
            border: 1px solid var(--border-warm);
            padding: 22px;
        }

        .box-heading {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.55rem;
            font-weight: 700;
            color: var(--ink-title);
            margin-bottom: 16px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-warm);
        }

        .f-group {
            margin-bottom: 14px;
        }

        .f-group label {
            display: block;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--ink-title);
            margin-bottom: 5px;
        }

        .f-input {
            width: 100%;
            padding: 9px 12px;
            background-color: #FFF8F0;
            border: 1px solid var(--border-warm);
            font-family: 'Poppins', sans-serif;
            font-size: 0.84rem;
            color: var(--ink-title);
            outline: none;
        }

        .f-input:focus { border-color: var(--marun); }

        .foto-preview-box {
            width: 100%;
            aspect-ratio: 16 / 10;
            border: 1px solid var(--border-warm);
            background-color: var(--bg-tint);
            overflow: hidden;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.76rem;
            color: var(--ink-body);
        }

        .foto-preview-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .foto-hint {
            font-size: 0.72rem;
            color: var(--ink-body);
            margin-top: 4px;
            display: block;
        }

        .thumb-table {
            width: 56px;
            height: 40px;
            object-fit: cover;
            border: 1px solid var(--border-warm);
            display: block;
            background-color: var(--bg-tint);
        }

        .btn-marun {
            background-color: var(--marun);
            color: #FFF8F0;
            padding: 10px 20px;
            border: 1.5px solid var(--marun);
            font-family: 'Poppins', sans-serif;
            font-size: 0.8rem;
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
            padding: 10px 18px;
            border: 1.5px solid var(--btn-sand);
            font-family: 'Poppins', sans-serif;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        /* TABEL DATA PENGELOLA */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            text-align: left;
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--ink-body);
            padding: 11px 10px;
            border-bottom: 1.5px solid var(--ink-title);
            background-color: var(--bg-tint);
        }

        .data-table td {
            padding: 12px 10px;
            border-bottom: 1px solid var(--border-warm);
            font-size: 0.84rem;
            vertical-align: middle;
        }

        .badge-attr {
            font-size: 0.68rem;
            font-weight: 600;
            text-transform: uppercase;
            padding: 2px 8px;
            background-color: var(--bg-tint);
            color: var(--ink-title);
        }

        .act-links {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .btn-edit {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--ink-title);
            background-color: var(--btn-sand);
            padding: 4px 10px;
            text-decoration: none;
        }

        .btn-del {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--marun);
            background: none;
            border: 1px solid var(--marun);
            padding: 3px 9px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
        }

        .btn-del:hover {
            background-color: var(--marun);
            color: #FFF8F0;
        }

        .matrix-input {
            width: 90px;
            padding: 6px 8px;
            text-align: center;
            background-color: var(--bg-cream);
            border: 1px solid var(--border-warm);
            font-family: 'Poppins', sans-serif;
            font-size: 0.84rem;
            color: var(--ink-title);
        }

        .matrix-input:focus {
            border-color: var(--marun);
            outline: none;
        }
    </style>
</head>
<body>

    <!-- NAVBAR PENGELOLA -->
    <header class="admin-nav">
        <div class="wrap nav-inner">
            <div class="brand-group">
                <a href="index.php" class="brand-logo">JELAJAH.</a>
                <span class="badge-pengelola">Ruang Pengelola</span>
            </div>

            <div class="nav-actions">
                <a href="../index.php" target="_blank">Lihat Website &nearr;</a>
                <a href="index.php?logout=1" class="btn-logout">Keluar</a>
            </div>
        </div>
    </header>

    <div class="wrap">
        <!-- HEADER & STATISTIK -->
        <section class="dash-header">
            <span class="kicker">HALO, <?= e(mb_strtoupper($sapaan_pengelola)) ?></span>
            <h1 class="dash-title">Manajemen Data &amp; Penilaian SAW</h1>

            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Destinasi</div>
                    <div class="stat-val"><?= count($destinasi_list) ?> Tempat</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Kriteria</div>
                    <div class="stat-val"><?= count($kriteria_list) ?> Aspek</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Akumulasi Bobot</div>
                    <div class="stat-val"><?= number_format($total_bobot, 2, ',', '.') ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Peringkat #1 Saat Ini</div>
                    <div class="stat-val" style="font-size: 1.45rem;"><?= e($juara_nama) ?></div>
                </div>
            </div>
        </section>

        <?php if ($flash !== ''): ?>
            <div class="<?= $flash_type === 'err' ? 'flash-err' : 'flash-ok' ?>"><?= e($flash) ?></div>
        <?php endif; ?>

        <!-- NAVIGASI TAB -->
        <nav class="tab-bar">
            <a href="index.php?tab=destinasi" class="tab-link <?= $tab === 'destinasi' ? 'active' : '' ?>">01. Data Destinasi</a>
            <a href="index.php?tab=kriteria" class="tab-link <?= $tab === 'kriteria' ? 'active' : '' ?>">02. Kriteria &amp; Bobot</a>
            <a href="index.php?tab=nilai" class="tab-link <?= $tab === 'nilai' ? 'active' : '' ?>">03. Nilai Penilaian Destinasi</a>
            <a href="index.php?tab=hasil" class="tab-link <?= $tab === 'hasil' ? 'active' : '' ?>">04. Hasil Perhitungan SAW</a>
        </nav>

        <!-- PANEL ISI TAB -->
        <main class="tab-panel">

            <?php if ($tab === 'destinasi'): ?>
                <!-- TAB 01: KELOLA DESTINASI -->
                <div class="split-2">
                    <div class="form-box" id="form-destinasi">
                        <h2 class="box-heading"><?= $edit_dest ? 'Ubah Destinasi' : 'Tambah Destinasi Baru' ?></h2>
                        <form method="POST" action="index.php?tab=destinasi" enctype="multipart/form-data">
                            <input type="hidden" name="aksi" value="simpan_destinasi">
                            <input type="hidden" name="id_destinasi" value="<?= (int)($edit_dest['id_destinasi'] ?? 0) ?>">

                            <div class="f-group">
                                <label>Nama Destinasi</label>
                                <input type="text" name="nama" class="f-input" placeholder="Contoh: Ngarai Sianok" value="<?= e($edit_dest['nama'] ?? '') ?>" required>
                            </div>

                            <div class="f-group">
                                <label>Lokasi / Alamat</label>
                                <input type="text" name="lokasi" class="f-input" placeholder="Contoh: Jl. Panorama, Guguk Panjang" value="<?= e($edit_dest['lokasi'] ?? '') ?>" required>
                            </div>

                            <div class="f-group">
                                <label>Harga Tiket Masuk (Rp)</label>
                                <input type="number" name="harga_tiket" min="0" step="500" class="f-input" placeholder="0 jika gratis" value="<?= e((string)($edit_dest['harga_tiket'] ?? '15000')) ?>" required>
                            </div>

                            <div class="f-group">
                                <label>Jarak dari Pusat Kota (km)</label>
                                <input type="number" name="jarak" min="0" step="0.1" class="f-input" placeholder="Contoh: 1.5" value="<?= e((string)($edit_dest['jarak'] ?? '1.5')) ?>" required>
                            </div>

                            <div class="f-group">
                                <label><?= $edit_dest ? 'Ubah Foto Destinasi (Opsional)' : 'Foto Destinasi (JPG / PNG)' ?></label>
                                <?php if ($edit_dest):
                                    $cek_edit_foto = $images_dir . DIRECTORY_SEPARATOR . $edit_dest['nama'] . '.jpg';
                                    $ts_edit = file_exists($cek_edit_foto) ? filemtime($cek_edit_foto) : time();
                                ?>
                                    <div class="foto-preview-box">
                                        <?php if (file_exists($cek_edit_foto)): ?>
                                            <img src="../images/<?= e($edit_dest['nama']) ?>.jpg?v=<?= $ts_edit ?>" alt="<?= e($edit_dest['nama']) ?>">
                                        <?php else: ?>
                                            <span>Belum ada foto</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="f-input">
                                <small class="foto-hint">
                                    <?= $edit_dest ? 'Kosongkan jika tidak ingin mengganti foto.' : 'Otomatis tersimpan ke folder images/.' ?>
                                </small>
                            </div>

                            <div style="display: flex; gap: 10px; margin-top: 18px;">
                                <button type="submit" class="btn-marun"><?= $edit_dest ? 'Simpan Perubahan' : 'Tambah Destinasi' ?></button>
                                <?php if ($edit_dest): ?>
                                    <a href="index.php?tab=destinasi" class="btn-sand">Batal</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <div style="overflow-x: auto;">
                        <h2 class="box-heading">Daftar Destinasi Terdaftar</h2>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Foto</th>
                                    <th>Nama Destinasi</th>
                                    <th>Lokasi</th>
                                    <th>Tiket</th>
                                    <th>Jarak</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($destinasi_list as $idx => $d):
                                    $did = (int)$d['id_destinasi'];
                                    $tiket_str = ((int)$d['harga_tiket'] === 0)
                                        ? 'Gratis'
                                        : 'Rp ' . number_format((int)$d['harga_tiket'], 0, ',', '.');
                                    $cek_row_foto = $images_dir . DIRECTORY_SEPARATOR . $d['nama'] . '.jpg';
                                    $ts_row = file_exists($cek_row_foto) ? filemtime($cek_row_foto) : time();
                                ?>
                                    <tr>
                                        <td><?= $idx + 1 ?></td>
                                        <td>
                                            <?php if (file_exists($cek_row_foto)): ?>
                                                <img src="../images/<?= e($d['nama']) ?>.jpg?v=<?= $ts_row ?>" alt="<?= e($d['nama']) ?>" class="thumb-table">
                                            <?php else: ?>
                                                <div class="thumb-table" style="display:flex;align-items:center;justify-content:center;font-size:0.65rem;">-</div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-weight: 600; color: var(--ink-title);"><?= e($d['nama']) ?></td>
                                        <td><?= e($d['lokasi']) ?></td>
                                        <td><?= e($tiket_str) ?></td>
                                        <td><?= number_format((float)$d['jarak'], 1, ',', '.') ?> km</td>
                                        <td>
                                            <div class="act-links">
                                                <a href="index.php?tab=destinasi&edit=<?= $did ?>#form-destinasi" class="btn-edit">Ubah</a>
                                                <form method="POST" action="index.php?tab=destinasi" onsubmit="return confirm('Hapus destinasi ini beserta seluruh nilainya?');">
                                                    <input type="hidden" name="aksi" value="hapus_destinasi">
                                                    <input type="hidden" name="id_destinasi" value="<?= $did ?>">
                                                    <button type="submit" class="btn-del">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($tab === 'kriteria'): ?>
                <!-- TAB 02: KELOLA KRITERIA & BOBOT -->
                <div class="split-2">
                    <div class="form-box">
                        <h2 class="box-heading"><?= $edit_krit ? 'Ubah Kriteria' : 'Tambah Kriteria Baru' ?></h2>
                        <form method="POST" action="index.php?tab=kriteria">
                            <input type="hidden" name="aksi" value="simpan_kriteria">
                            <input type="hidden" name="id_kriteria" value="<?= (int)($edit_krit['id_kriteria'] ?? 0) ?>">

                            <div class="f-group">
                                <label>Nama Kriteria</label>
                                <input type="text" name="nama_kriteria" class="f-input" placeholder="Contoh: Kebersihan" value="<?= e($edit_krit['nama_kriteria'] ?? '') ?>" required>
                            </div>

                            <div class="f-group">
                                <label>Sifat Kriteria</label>
                                <?php $cur_jenis = $edit_krit ? get_jenis_kriteria($edit_krit) : 'benefit'; ?>
                                <select name="jenis" class="f-input">
                                    <option value="benefit" <?= $cur_jenis === 'benefit' ? 'selected' : '' ?>>Benefit (Semakin tinggi semakin baik)</option>
                                    <option value="cost" <?= $cur_jenis === 'cost' ? 'selected' : '' ?>>Cost (Semakin rendah/murah semakin baik)</option>
                                </select>
                            </div>

                            <div class="f-group">
                                <label>Bobot Default (Contoh: 0.25)</label>
                                <input type="number" name="bobot" min="0.01" max="1" step="0.01" class="f-input" value="<?= e((string)($edit_krit['bobot'] ?? '0.20')) ?>" required>
                            </div>

                            <div style="display: flex; gap: 10px; margin-top: 18px;">
                                <button type="submit" class="btn-marun"><?= $edit_krit ? 'Simpan Perubahan' : 'Tambah Kriteria' ?></button>
                                <?php if ($edit_krit): ?>
                                    <a href="index.php?tab=kriteria" class="btn-sand">Batal</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <div style="overflow-x: auto;">
                        <h2 class="box-heading">Daftar Kriteria Penilaian</h2>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Kriteria</th>
                                    <th>Sifat</th>
                                    <th>Bobot</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($kriteria_list as $idx => $k):
                                    $kid   = (int)$k['id_kriteria'];
                                    $jenis = get_jenis_kriteria($k);
                                ?>
                                    <tr>
                                        <td style="font-weight: 600;">C<?= $idx + 1 ?></td>
                                        <td style="font-weight: 600; color: var(--ink-title);"><?= e($k['nama_kriteria']) ?></td>
                                        <td><span class="badge-attr"><?= e($jenis) ?></span></td>
                                        <td><?= number_format((float)($k['bobot'] ?? 0), 2, ',', '.') ?></td>
                                        <td>
                                            <div class="act-links">
                                                <a href="index.php?tab=kriteria&edit=<?= $kid ?>" class="btn-edit">Ubah</a>
                                                <form method="POST" action="index.php?tab=kriteria" onsubmit="return confirm('Hapus kriteria ini?');">
                                                    <input type="hidden" name="aksi" value="hapus_kriteria">
                                                    <input type="hidden" name="id_kriteria" value="<?= $kid ?>">
                                                    <button type="submit" class="btn-del">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($tab === 'nilai'): ?>
                <!-- TAB 03: MATRIKS PENILAIAN DESTINASI -->
                <h2 class="box-heading">Input &amp; Ubah Nilai Penilaian Destinasi</h2>
                <p style="font-size: 0.84rem; margin-bottom: 20px;">
                    Isi nilai setiap kriteria untuk masing-masing destinasi (untuk kriteria skala penilaian seperti Fasilitas, Aksesibilitas, Keamanan, Daya Tarik gunakan skala <strong>1 &ndash; 5</strong>; untuk Harga Tiket dan Jarak isi sesuai nominal/kilometer aslinya).
                </p>

                <form method="POST" action="index.php?tab=nilai">
                    <input type="hidden" name="aksi" value="simpan_nilai">
                    <div style="overflow-x: auto; margin-bottom: 22px;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Destinasi</th>
                                    <?php foreach ($kriteria_list as $k): ?>
                                        <th style="text-align: center;">
                                            <?= e($k['nama_kriteria']) ?><br>
                                            <small style="font-weight: 500; text-transform: capitalize;">(<?= e(get_jenis_kriteria($k)) ?>)</small>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($destinasi_list as $d):
                                    $did = (int)$d['id_destinasi'];
                                ?>
                                    <tr>
                                        <td style="font-weight: 600; color: var(--ink-title);"><?= e($d['nama']) ?></td>
                                        <?php foreach ($kriteria_list as $k):
                                            $kid = (int)$k['id_kriteria'];
                                            $val = $nilai_map[$did][$kid] ?? 0;
                                        ?>
                                            <td style="text-align: center;">
                                                <input type="number"
                                                       step="any"
                                                       name="nilai[<?= $did ?>][<?= $kid ?>]"
                                                       value="<?= e((string)$val) ?>"
                                                       class="matrix-input"
                                                       required>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <button type="submit" class="btn-marun">Simpan Semua Nilai Penilaian</button>
                </form>

            <?php elseif ($tab === 'hasil'): ?>
                <!-- TAB 04: PREVIEW PERINGKAT SAW -->
                <h2 class="box-heading">Peringkat Destinasi Berdasarkan Bobot Default Database</h2>
                <p style="font-size: 0.84rem; margin-bottom: 20px;">
                    Pratinjau urutan rekomendasi otomatis apabila seluruh destinasi dibandingkan menggunakan bobot default yang tersimpan saat ini.
                </p>

                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Peringkat</th>
                                <th>Nama Destinasi</th>
                                <th>Lokasi</th>
                                <th>Skor Preferensi SAW</th>
                                <th>Tingkat Kesesuaian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hasil_saw as $idx => $hs): ?>
                                <tr style="<?= $idx === 0 ? 'background-color: rgba(245, 226, 206, 0.55);' : '' ?>">
                                    <td style="font-weight: 700; color: var(--marun);">#<?= $idx + 1 ?></td>
                                    <td style="font-weight: 600; color: var(--ink-title);"><?= e($hs['nama']) ?></td>
                                    <td><?= e($hs['lokasi']) ?></td>
                                    <td style="font-weight: 600;"><?= number_format($hs['skor'], 4, ',', '.') ?></td>
                                    <td style="font-weight: 700; color: var(--marun);"><?= $hs['persen'] ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </main>
    </div>

</body>
</html>