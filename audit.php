<?php
session_start();
require_once 'config.php';
cekAdmin();

$db = getDB();
$db->query("CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pengguna_id INT,
    aksi VARCHAR(100) NOT NULL,
    target_type VARCHAR(50),
    target_id INT,
    detail TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE SET NULL
)");

$page   = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * 20;
$total  = $db->query("SELECT COUNT(*) as n FROM audit_log")->fetch_assoc()['n'];
$pages  = ceil($total / 20);
$logs   = $db->query("SELECT a.*, p.nama FROM audit_log a LEFT JOIN pengguna p ON a.pengguna_id=p.id ORDER BY a.created_at DESC LIMIT 20 OFFSET $offset")->fetch_all(MYSQLI_ASSOC);
$db->close();

function getAksiBadge($aksi) {
    $map = [
        'LOGIN'        => 'badge-LOGIN',
        'UPLOAD'       => 'badge-UPLOAD',
        'DOWNLOAD'     => 'badge-DOWNLOAD',
        'APPROVE_USER' => 'badge-APPROVE',
        'DELETE'       => 'badge-DELETE',
        'EDIT'         => 'badge-EDIT',
        'BACKUP'       => 'badge-BACKUP',
    ];
    return $map[$aksi] ?? 'badge-OTHER';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<script>
(function(){if(localStorage.getItem('siarsip_dark')==='1'){document.documentElement.classList.add('dark-mode');}})();
</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Audit Log — SiARSIP</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
<style>
/* ===== AUDIT TABLE - FULL DARK MODE SUPPORT ===== */
.audit-wrap { overflow-x: auto; }

.audit-tbl {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}
.audit-tbl thead tr {
  background: var(--mist);
  transition: background .4s;
}
.audit-tbl th {
  padding: 10px 14px;
  text-align: left;
  color: var(--text-mid);
  font-weight: 700;
  font-size: 11px;
  letter-spacing: .5px;
  text-transform: uppercase;
  white-space: nowrap;
  transition: color .4s;
}
.audit-tbl td {
  padding: 10px 14px;
  border-bottom: 1px solid var(--border);
  color: var(--text-dark);
  vertical-align: middle;
  transition: background .4s, border-color .4s, color .4s;
}
.audit-tbl tr:last-child td { border: none; }
.audit-tbl tbody tr:hover td {
  background: var(--table-hover);
}
.td-mono {
  font-family: 'JetBrains Mono', monospace;
  font-size: 11px;
  color: var(--text-soft) !important;
  white-space: nowrap;
}
.td-user { font-weight: 600; color: var(--text-dark); }
.td-target { color: var(--text-mid); font-size: 11px; }
.td-detail {
  color: var(--text-mid);
  max-width: 200px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 12px;
}

/* ===== BADGE AKSI - LIGHT & DARK ===== */
.aksi-pill {
  padding: 3px 11px;
  border-radius: 999px;
  font-size: 10px;
  font-weight: 700;
  display: inline-block;
  white-space: nowrap;
  transition: background .4s, color .4s;
}
/* Light mode */
.badge-LOGIN    { background: #dbeafe; color: #1d4ed8; }
.badge-UPLOAD   { background: #ede9fe; color: #5b21b6; }
.badge-DOWNLOAD { background: #d1fae5; color: #065f46; }
.badge-APPROVE  { background: #fef3c7; color: #92400e; }
.badge-DELETE   { background: #fee2e2; color: #991b1b; }
.badge-EDIT     { background: #fef3c7; color: #92400e; }
.badge-BACKUP   { background: #d1fae5; color: #065f46; }
.badge-OTHER    { background: #f1f5f9; color: #374151; }

/* Dark mode - CSS class auto switch */
body.dark-mode .badge-LOGIN, html.dark-mode body .badge-LOGIN    { background: rgba(29,78,216,.3);  color: #93c5fd; }
body.dark-mode .badge-UPLOAD, html.dark-mode body .badge-UPLOAD   { background: rgba(91,33,182,.3);  color: #c4b5fd; }
body.dark-mode .badge-DOWNLOAD, html.dark-mode body .badge-DOWNLOAD { background: rgba(6,95,70,.3);    color: #6ee7b7; }
body.dark-mode .badge-APPROVE, html.dark-mode body .badge-APPROVE  { background: rgba(146,64,14,.3);  color: #fcd34d; }
body.dark-mode .badge-DELETE, html.dark-mode body .badge-DELETE   { background: rgba(153,27,27,.3);  color: #f87171; }
body.dark-mode .badge-EDIT, html.dark-mode body .badge-EDIT     { background: rgba(146,64,14,.3);  color: #fcd34d; }
body.dark-mode .badge-BACKUP, html.dark-mode body .badge-BACKUP   { background: rgba(6,95,70,.3);    color: #6ee7b7; }
body.dark-mode .badge-OTHER, html.dark-mode body .badge-OTHER    { background: rgba(30,41,59,.4);   color: #94a3b8; }

/* Dark mode table */
body.dark-mode .audit-tbl thead tr, html.dark-mode body .audit-tbl thead tr { background: #0f172a; }
body.dark-mode .audit-tbl td, html.dark-mode body .audit-tbl td { border-bottom-color: #1e293b; }
body.dark-mode .audit-tbl tbody tr:hover td, html.dark-mode body .audit-tbl tbody tr:hover td { background: rgba(30,58,95,.25); }
</style>
</head>
<body>
<div class="sky-bg"></div>
<div class="clouds-layer">
  <div class="cloud c1"></div><div class="cloud c2"></div>
  <div class="cloud c3"></div><div class="cloud c4"></div>
</div>
<div class="stars-layer"></div>
<div class="ocean-layer">
  <div class="wave wave1"><svg viewBox="0 0 1200 160" preserveAspectRatio="none"><path d="M0,80 C150,120 350,40 600,80 C850,120 1050,40 1200,80 L1200,160 L0,160 Z" fill="#4fb3d9" opacity="0.6"/></svg></div>
  <div class="wave wave2"><svg viewBox="0 0 1200 160" preserveAspectRatio="none"><path d="M0,100 C200,60 400,130 600,100 C800,70 1000,130 1200,100 L1200,160 L0,160 Z" fill="#1a7fa8" opacity="0.7"/></svg></div>
  <div class="wave wave3"><svg viewBox="0 0 1200 160" preserveAspectRatio="none"><path d="M0,120 C300,80 600,140 900,110 C1050,95 1150,125 1200,120 L1200,160 L0,160 Z" fill="#0e4d6e"/></svg></div>
</div>

<?php if (isset($_GET['success'])): ?><div class="notif success show" id="notif">✅ <?= htmlspecialchars($_GET['success']) ?></div><?php endif; ?>
<?php if (isset($_GET['error'])): ?><div class="notif error show" id="notif">❌ <?= htmlspecialchars($_GET['error']) ?></div><?php endif; ?>

<div class="wrapper">
  <?php include 'inc/header.php'; ?>

  <div style="max-width:1100px;margin:32px auto;padding:0 32px 200px;">
    <div class="panel">
      <div class="panel-header">
        <div>
          <div class="panel-title">🔍 Audit Log</div>
          <div class="panel-sub"><?= number_format($total) ?> total aktivitas tercatat</div>
        </div>
        <a href="export.php?type=audit" class="btn-search" style="font-size:12px;padding:8px 14px;text-decoration:none;">📊 Export CSV</a>
      </div>

      <?php if (empty($logs)): ?>
      <div style="text-align:center;padding:40px;color:var(--text-soft);">
        <div style="font-size:48px;margin-bottom:12px;">🔍</div>
        <div style="font-size:14px;color:var(--text-dark);">Belum ada log audit.</div>
        <div style="font-size:12px;margin-top:6px;">Log akan muncul setelah ada aktivitas di sistem.</div>
      </div>
      <?php else: ?>

      <div class="audit-wrap">
        <table class="audit-tbl">
          <thead>
            <tr>
              <th>Waktu</th>
              <th>Pengguna</th>
              <th>Aksi</th>
              <th>Target</th>
              <th>Detail</th>
              <th>IP Address</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($logs as $l): ?>
            <tr>
              <td class="td-mono"><?= date('d/m/Y H:i:s', strtotime($l['created_at'])) ?></td>
              <td class="td-user"><?= htmlspecialchars($l['nama'] ?? '—') ?></td>
              <td>
                <span class="aksi-pill <?= getAksiBadge($l['aksi']) ?>">
                  <?= htmlspecialchars($l['aksi']) ?>
                </span>
              </td>
              <td class="td-target">
                <?= htmlspecialchars(($l['target_type'] ?? '') . ($l['target_id'] ? ' #'.$l['target_id'] : '')) ?>
              </td>
              <td class="td-detail" title="<?= htmlspecialchars($l['detail'] ?? '') ?>">
                <?= htmlspecialchars($l['detail'] ?? '—') ?>
              </td>
              <td class="td-mono"><?= htmlspecialchars($l['ip_address'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php endif; ?>

      <!-- Pagination -->
      <?php if ($pages > 1): ?>
      <div class="pagination" style="margin-top:18px;">
        <?php if ($page > 1): ?>
        <a href="?page=<?= $page-1 ?>" class="tab">← Prev</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= min($pages, 10); $i++): ?>
        <a href="?page=<?= $i ?>" class="tab <?= $i===$page?'active':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
        <a href="?page=<?= $page+1 ?>" class="tab">Next →</a>
        <?php endif; ?>
      </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<script src="assets/script.js"></script>
</body>
</html>
