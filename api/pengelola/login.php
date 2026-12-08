<?php
require_once __DIR__ . '/../config.php';

if (is_admin_logged_in()) {
    header('Location: index.php');
    exit;
}

$pdo   = db();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan kata sandi wajib diisi.';
    } else {
        $login_ok = false;
        $admin_nama = 'Pengelola';

        // Cek ke tabel pengelola atau admin di database
        foreach (['pengelola', 'admin'] as $tbl) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM {$tbl} WHERE username = ? LIMIT 1");
                $stmt->execute([$username]);
                $adm = $stmt->fetch();

                if ($adm) {
                    $db_pass = (string)($adm['password'] ?? '');
                    if ($password === $db_pass || password_verify($password, $db_pass) || md5($password) === $db_pass) {
                        $login_ok = true;
                        $admin_nama = $adm['nama'] ?? 'Pengelola';
                        break;
                    }
                }
            } catch (Throwable $e) {
                // Lanjut ke tabel berikutnya jika tidak ada
            }
        }

        // Fallback akun default
        if (!$login_ok && ($username === 'admin' || $username === 'pengelola') && $password === 'admin123') {
            $login_ok = true;
            $admin_nama = 'Pengelola';
        }

        if ($login_ok) {
            set_admin_auth($admin_nama);
            header('Location: index.php');
            exit;
        } else {
            $error = 'Username atau kata sandi tidak sesuai.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Pengelola — JELAJAH. Bukittinggi</title>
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
        }

        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            background-color: var(--bg-cream);
            color: var(--ink-body);
            font-family: 'Poppins', sans-serif;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .top-bar {
            border-bottom: 1px solid var(--border-warm);
            padding: 20px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand-logo {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 700;
            font-size: 1.45rem;
            letter-spacing: 0.06em;
            color: var(--ink-title);
            text-decoration: none;
        }

        .back-site {
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--ink-body);
            text-decoration: none;
        }

        .back-site:hover { color: var(--marun); }

        .login-wrap {
            width: 100%;
            max-width: 440px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .login-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-warm);
            padding: 38px 34px;
        }

        .kicker {
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--marun);
            display: block;
            margin-bottom: 8px;
        }

        .login-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.3rem;
            font-weight: 700;
            color: var(--ink-title);
            line-height: 1.1;
            margin-bottom: 8px;
        }

        .login-sub {
            font-size: 0.84rem;
            color: var(--ink-body);
            margin-bottom: 26px;
        }

        .alert-err {
            background-color: #FDE8E8;
            border: 1px solid #E5A9A9;
            color: var(--marun);
            font-size: 0.8rem;
            padding: 10px 14px;
            margin-bottom: 18px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--ink-title);
            margin-bottom: 7px;
        }

        .form-control {
            width: 100%;
            padding: 11px 14px;
            background-color: var(--bg-cream);
            border: 1px solid var(--border-warm);
            font-family: 'Poppins', sans-serif;
            font-size: 0.88rem;
            color: var(--ink-title);
            outline: none;
        }

        .form-control:focus {
            border-color: var(--marun);
        }

        .btn-marun {
            width: 100%;
            background-color: var(--marun);
            color: #FFF8F0;
            padding: 12px 20px;
            border: 1.5px solid var(--marun);
            font-family: 'Poppins', sans-serif;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 6px;
            transition: 0.2s;
        }

        .btn-marun:hover {
            background-color: var(--marun-dark);
            border-color: var(--marun-dark);
        }

        .hint-box {
            margin-top: 20px;
            padding-top: 14px;
            border-top: 1px solid var(--border-warm);
            font-size: 0.75rem;
            color: var(--ink-body);
            text-align: center;
        }

        .mini-footer {
            border-top: 1px solid var(--border-warm);
            padding: 16px 32px;
            text-align: center;
            font-size: 0.75rem;
            color: var(--ink-body);
        }
    </style>
</head>
<body>

    <header class="top-bar">
        <a href="../index.php" class="brand-logo">JELAJAH.</a>
        <a href="../index.php" class="back-site">&larr; Kembali ke Situs Utama</a>
    </header>

    <main class="login-wrap">
        <div class="login-card">
            <span class="kicker">PORTAL PENGELOLA</span>
            <h1 class="login-title">Masuk Pengelola</h1>
            <p class="login-sub">Kelola data destinasi wisata, kriteria penilaian, bobot, serta nilai evaluasi SAW.</p>

            <?php if ($error !== ''): ?>
                <div class="alert-err"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="Masukkan username pengelola" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan kata sandi" required>
                </div>

                <button type="submit" class="btn-marun">Masuk ke Ruang Pengelola</button>
            </form>
        </div>
    </main>

    <footer class="mini-footer">
        &copy; 2026 Jelajah Bukittinggi &mdash; Sistem Pendukung Keputusan Metode SAW
    </footer>

</body>
</html>