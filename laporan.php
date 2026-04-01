<?php
require_once 'includes/config.php';
requireAdmin();
$db = getDB();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

// Ringkasan
$ring = $db->prepare("
    SELECT COUNT(*) AS jumlah_trx,
           SUM(subtotal) AS total_subtotal,
           SUM(pajak) AS total_pajak,
           SUM(total) AS total_omset
    FROM transaksi
    WHERE DATE(created_at) BETWEEN ? AND ? AND status='selesai'
");
$ring->execute([$from, $to]);
$ringkasan = $ring->fetch();

// Transaksi per hari
$perHari = $db->prepare("
    SELECT DATE(created_at) AS tgl, COUNT(*) AS jml, SUM(total) AS omset
    FROM transaksi
    WHERE DATE(created_at) BETWEEN ? AND ? AND status='selesai'
    GROUP BY DATE(created_at) ORDER BY tgl DESC
");
$perHari->execute([$from, $to]);
$hariList = $perHari->fetchAll();

// Produk terlaris
$terlaris = $db->prepare("
    SELECT d.nama_produk, SUM(d.qty) AS total_qty, SUM(d.subtotal) AS total_omset
    FROM detail_transaksi d
    JOIN transaksi t ON d.transaksi_id=t.id
    WHERE DATE(t.created_at) BETWEEN ? AND ? AND t.status='selesai'
    GROUP BY d.nama_produk ORDER BY total_qty DESC LIMIT 10
");
$terlaris->execute([$from, $to]);
$terlarisData = $terlaris->fetchAll();

// Transaksi terbaru
$trxList = $db->prepare("
    SELECT t.*, u.nama AS kasir_nama
    FROM transaksi t
    LEFT JOIN users u ON t.user_id=u.id
    WHERE DATE(t.created_at) BETWEEN ? AND ? AND t.status='selesai'
    ORDER BY t.created_at DESC LIMIT 50
");
$trxList->execute([$from, $to]);
$transaksiList = $trxList->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Laporan — KasirKu</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
  :root{--bg:#0f0f0f;--panel:#1a1a1a;--card:#222;--border:#2e2e2e;--accent:#f5c518;--text:#f0f0f0;--muted:#888;--green:#4ade80;--red:#f87171;}
  *{margin:0;padding:0;box-sizing:border-box;}
  body{font-family:'Syne',sans-serif;background:var(--bg);color:var(--text);}
  header{background:var(--panel);border-bottom:1px solid var(--border);padding:13px 24px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
  .logo{font-size:1.3rem;font-weight:800;}.logo span{color:var(--accent);}
  .nav-links{display:flex;gap:7px;}
  .nav-btn{background:var(--card);border:1px solid var(--border);color:var(--muted);padding:6px 13px;border-radius:8px;font-size:.74rem;font-weight:700;font-family:'Syne',sans-serif;text-decoration:none;transition:all .15s;}
  .nav-btn:hover{border-color:var(--accent);color:var(--accent);}
  .nav-btn.danger:hover{border-color:var(--red);color:var(--red);}
  .container{max-width:1100px;margin:0 auto;padding:28px 20px;}
  h1{font-size:1.5rem;font-weight:800;margin-bottom:22px;}
  .filter-bar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:24px;background:var(--panel);border:1px solid var(--border);border-radius:12px;padding:16px;}
  .filter-bar label{font-size:.72rem;color:var(--muted);font-weight:700;}
  .filter-bar input{background:var(--card);border:1px solid var(--border);color:var(--text);border-radius:8px;padding:8px 12px;font-size:.82rem;font-family:'DM Mono',monospace;outline:none;}
  .filter-bar input:focus{border-color:var(--accent);}
  .btn-filter{background:var(--accent);color:#000;border:none;border-radius:8px;padding:9px 20px;font-size:.82rem;font-weight:700;font-family:'Syne',sans-serif;cursor:pointer;}
  .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:24px;}
  .stat{background:var(--panel);border:1px solid var(--border);border-radius:14px;padding:20px;}
  .stat-label{font-size:.72rem;color:var(--muted);font-weight:700;letter-spacing:.4px;margin-bottom:6px;}
  .stat-val{font-size:1.5rem;font-weight:800;font-family:'DM Mono',monospace;color:var(--accent);}
  .stat-sub{font-size:.72rem;color:var(--muted);margin-top:4px;}
  .grid2{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px;}
  .card{background:var(--panel);border:1px solid var(--border);border-radius:14px;padding:20px;}
  .card h2{font-size:.95rem;font-weight:700;margin-bottom:14px;}
  table{width:100%;border-collapse:collapse;}
  th{font-size:.68rem;color:var(--muted);font-weight:700;padding:7px 10px;border-bottom:1px solid var(--border);text-align:left;letter-spacing:.4px;}
  td{padding:9px 10px;border-bottom:1px solid var(--border);font-size:.78rem;vertical-align:middle;}
  tr:hover td{background:rgba(255,255,255,.02);}
  .mono{font-family:'DM Mono',monospace;}
  .badge-m{font-size:.68rem;background:var(--card);border:1px solid var(--border);padding:2px 8px;border-radius:20px;color:var(--muted);}
  @media(max-width:700px){.grid2{grid-template-columns:1fr;}}
</style>
</head>
<body>
<header>
  <div class="logo">Kasir<span>Ku</span></div>
  <div class="nav-links">
    <a href="index.php" class="nav-btn">🏠 Kasir</a>
    <a href="produk.php" class="nav-btn">📦 Produk</a>
    <a href="logout.php" class="nav-btn danger">Keluar</a>
  </div>
</header>
<div class="container">
  <h1>📊 Laporan Penjualan</h1>

  <form class="filter-bar" method="GET">
    <div>
      <label>DARI TANGGAL</label><br>
      <input type="date" name="from" value="<?= $from ?>">
    </div>
    <div>
      <label>SAMPAI TANGGAL</label><br>
      <input type="date" name="to" value="<?= $to ?>">
    </div>
    <button type="submit" class="btn-filter" style="margin-top:16px">Tampilkan</button>
  </form>

  <div class="stats">
    <div class="stat">
      <div class="stat-label">TOTAL TRANSAKSI</div>
      <div class="stat-val"><?= number_format($ringkasan['jumlah_trx']??0) ?></div>
      <div class="stat-sub">Periode: <?= $from ?> s/d <?= $to ?></div>
    </div>
    <div class="stat">
      <div class="stat-label">TOTAL OMSET</div>
      <div class="stat-val"><?= formatRp($ringkasan['total_omset']??0) ?></div>
    </div>
    <div class="stat">
      <div class="stat-label">TOTAL PPN (11%)</div>
      <div class="stat-val"><?= formatRp($ringkasan['total_pajak']??0) ?></div>
    </div>
    <div class="stat">
      <div class="stat-label">SUBTOTAL (SEBELUM PAJAK)</div>
      <div class="stat-val"><?= formatRp($ringkasan['total_subtotal']??0) ?></div>
    </div>
  </div>

  <div class="grid2">
    <!-- Produk Terlaris -->
    <div class="card">
      <h2>🏆 Produk Terlaris</h2>
      <table>
        <thead><tr><th>#</th><th>PRODUK</th><th>QTY</th><th>OMSET</th></tr></thead>
        <tbody>
          <?php foreach($terlarisData as $i=>$t): ?>
          <tr>
            <td style="color:var(--accent);font-weight:700"><?= $i+1 ?></td>
            <td><?= htmlspecialchars($t['nama_produk']) ?></td>
            <td class="mono"><?= $t['total_qty'] ?></td>
            <td class="mono"><?= formatRp($t['total_omset']) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if(!$terlarisData): ?><tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px">Tidak ada data</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Per Hari -->
    <div class="card">
      <h2>📅 Omset Per Hari</h2>
      <table>
        <thead><tr><th>TANGGAL</th><th>TRX</th><th>OMSET</th></tr></thead>
        <tbody>
          <?php foreach($hariList as $h): ?>
          <tr>
            <td class="mono"><?= $h['tgl'] ?></td>
            <td class="mono"><?= $h['jml'] ?></td>
            <td class="mono" style="color:var(--green)"><?= formatRp($h['omset']) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if(!$hariList): ?><tr><td colspan="3" style="text-align:center;color:var(--muted);padding:20px">Tidak ada data</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Riwayat Transaksi -->
  <div class="card">
    <h2>🧾 Riwayat Transaksi (<?= count($transaksiList) ?> terakhir)</h2>
    <table>
      <thead><tr><th>KODE</th><th>WAKTU</th><th>KASIR</th><th>TOTAL</th><th>METODE</th><th>KEMBALIAN</th></tr></thead>
      <tbody>
        <?php foreach($transaksiList as $t): ?>
        <tr>
          <td class="mono" style="color:var(--accent)"><?= $t['kode'] ?></td>
          <td class="mono"><?= date('d/m H:i', strtotime($t['created_at'])) ?></td>
          <td><?= htmlspecialchars($t['kasir_nama']??'-') ?></td>
          <td class="mono" style="color:var(--green)"><?= formatRp($t['total']) ?></td>
          <td><span class="badge-m"><?= strtoupper($t['metode_bayar']) ?></span></td>
          <td class="mono"><?= formatRp($t['kembalian']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(!$transaksiList): ?><tr><td colspan="6" style="text-align:center;color:var(--muted);padding:20px">Tidak ada transaksi</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
