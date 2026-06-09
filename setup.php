<?php
require_once 'config.php';
$db = getDB();

// Buat semua tabel yang dibutuhkan
$db->query("ALTER TABLE pengguna ADD COLUMN IF NOT EXISTS status ENUM('pending','aktif','nonaktif') DEFAULT 'pending'");
$db->query("ALTER TABLE pengguna ADD COLUMN IF NOT EXISTS login_attempt INT DEFAULT 0");
$db->query("ALTER TABLE pengguna ADD COLUMN IF NOT EXISTS locked_until TIMESTAMP NULL DEFAULT NULL");
$db->query("ALTER TABLE pengguna ADD COLUMN IF NOT EXISTS foto VARCHAR(255) DEFAULT NULL");
$db->query("ALTER TABLE dokumen ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP NULL DEFAULT NULL");

$db->query("CREATE TABLE IF NOT EXISTS favorit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pengguna_id INT NOT NULL,
    dokumen_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_fav (pengguna_id, dokumen_id),
    FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE,
    FOREIGN KEY (dokumen_id) REFERENCES dokumen(id) ON DELETE CASCADE
)");

$db->query("CREATE TABLE IF NOT EXISTS komentar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dokumen_id INT NOT NULL,
    pengguna_id INT NOT NULL,
    isi TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dokumen_id) REFERENCES dokumen(id) ON DELETE CASCADE,
    FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
)");

$db->query("CREATE TABLE IF NOT EXISTS notifikasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pengguna_id INT NOT NULL,
    judul VARCHAR(255) NOT NULL,
    pesan TEXT NOT NULL,
    url VARCHAR(255),
    is_read TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
)");

$db->query("CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pengguna_id INT,
    aksi VARCHAR(100) NOT NULL,
    target_type VARCHAR(50),
    target_id INT,
    detail TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE SET NULL
)");

$db->query("CREATE TABLE IF NOT EXISTS riwayat_download (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dokumen_id INT NOT NULL,
    pengguna_id INT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dokumen_id) REFERENCES dokumen(id) ON DELETE CASCADE
)");

$db->query("CREATE TABLE IF NOT EXISTS share_link (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dokumen_id INT NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dokumen_id) REFERENCES dokumen(id) ON DELETE CASCADE
)");

// Cek apakah admin sudah ada
$cek = $db->query("SELECT COUNT(*) as n FROM pengguna WHERE role='admin'")->fetch_assoc()['n'];
if ($cek > 0) {
    // Update status admin jadi aktif
    $db->query("UPDATE pengguna SET status='aktif' WHERE role='admin'");
    $db->close();
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Setup</title>
    <style>body{font-family:sans-serif;background:#e8f4fd;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;}
    .card{background:white;border-radius:16px;padding:32px;max-width:400px;text-align:center;box-shadow:0 10px 40px rgba(0,0,0,.1);}
    h2{color:#0e4d6e;}p{color:#64748b;font-size:13px;margin:10px 0 20px;}
    a{display:block;padding:12px;background:#1a7fa8;color:white;border-radius:10px;text-decoration:none;font-weight:600;}</style>
    </head><body><div class="card">
    <div style="font-size:40px;margin-bottom:12px;">⚠️</div>
    <h2>Setup Sudah Dijalankan!</h2>
    <p>Data pengguna sudah ada. Hapus file setup.php untuk keamanan!</p>
    <a href="login.php">→ Ke Halaman Login</a>
    </div></body></html>';
    exit;
}

// Buat admin
$hash = password_hash('4444', PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO pengguna (nip, nama, password, role, status) VALUES ('admin', 'Administrator', ?, 'admin', 'aktif')");
$stmt->bind_param("s", $hash);
$stmt->execute();
$stmt->close();
$db->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<script>
(function(){if(localStorage.getItem('siarsip_dark')==='1'){document.documentElement.classList.add('dark-mode');}})();
</script>
<meta charset="UTF-8">
<title>Setup Berhasil — SiARSIP</title>
<style>
body{font-family:sans-serif;background:#e8f4fd;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;}
.card{background:white;border-radius:16px;padding:36px;max-width:440px;width:100%;box-shadow:0 10px 40px rgba(0,0,0,.1);}
h2{color:#0e4d6e;margin-bottom:8px;}
p{color:#64748b;font-size:13px;margin-bottom:20px;}
table{width:100%;border-collapse:collapse;font-size:13px;margin:16px 0;}
th{background:#0e4d6e;color:white;padding:10px;text-align:left;}
td{padding:10px;border-bottom:1px solid #e2e8f0;}
.warn{background:#fef3c7;border-radius:10px;padding:12px;font-size:12px;color:#92400e;margin-bottom:16px;}
.btn{display:block;text-align:center;padding:12px;background:#1a7fa8;color:white;border-radius:10px;text-decoration:none;font-weight:600;}
</style>
</head>
<body>
<div class="card">
  <div style="font-size:44px;text-align:center;margin-bottom:12px;">🎉</div>
  <h2 style="text-align:center;">Setup Berhasil!</h2>
  <p style="text-align:center;">Semua tabel database dan akun admin telah dibuat.</p>
  <table>
    <tr><th>Username</th><th>Password</th><th>Role</th></tr>
    <tr><td><strong>admin</strong></td><td><strong>4444</strong></td><td>Admin</td></tr>
  </table>
  <div class="warn">⚠️ <strong>Penting!</strong> Hapus file <code>setup.php</code> setelah login untuk keamanan!</div>
  <a href="login.php" class="btn">→ Masuk ke SiARSIP</a>
</div>
</body>
</html>
