<?php
require_once 'includes/config.php';
requireAdmin();
$db = getDB();

$msg = ''; $msgType = '';

// HANDLE FORM ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah' || $action === 'edit') {
        $nama  = trim($_POST['nama'] ?? '');
        $harga = (int) ($_POST['harga'] ?? 0);
        $stok  = (int) ($_POST['stok'] ?? 0);
        $katId = (int) ($_POST['kategori_id'] ?? 0);
        $emoji = trim($_POST['emoji'] ?? '📦');
        if ($nama && $harga >= 0 && $katId) {
            if ($action === 'tambah') {
                $db->prepare("INSERT INTO produk (kategori_id,nama,harga,stok,emoji) VALUES (?,?,?,?,?)")->execute([$katId,$nama,$harga,$stok,$emoji]);
                $msg='Produk berhasil ditambahkan.'; $msgType='ok';
            } else {
                $id = (int)$_POST['id'];
                $db->prepare("UPDATE produk SET kategori_id=?,nama=?,harga=?,stok=?,emoji=? WHERE id=?")->execute([$katId,$nama,$harga,$stok,$emoji,$id]);
                $msg='Produk berhasil diperbarui.'; $msgType='ok';
            }
        } else { $msg='Isi semua field dengan benar.'; $msgType='err'; }
    } elseif ($action === 'hapus') {
        $id=(int)$_POST['id'];
        $db->prepare("UPDATE produk SET aktif=0 WHERE id=?")->execute([$id]);
        $msg='Produk berhasil dihapus.'; $msgType='ok';
    } elseif ($action === 'tambah_kategori') {
        $nama=trim($_POST['nama_kat']??'');
        if($nama){ $db->prepare("INSERT INTO kategori (nama) VALUES (?)")->execute([$nama]); $msg='Kategori ditambahkan.'; $msgType='ok'; }
    }
}

$produkList  = $db->query("SELECT p.*,k.nama AS kat FROM produk p LEFT JOIN kategori k ON p.kategori_id=k.id WHERE p.aktif=1 ORDER BY k.nama,p.nama")->fetchAll();
$kategoriList = $db->query("SELECT * FROM kategori ORDER BY nama")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Produk — KasirKu</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
  :root{--bg:#0f0f0f;--panel:#1a1a1a;--card:#222;--border:#2e2e2e;--accent:#f5c518;--text:#f0f0f0;--muted:#888;--green:#4ade80;--red:#f87171;}
  *{margin:0;padding:0;box-sizing:border-box;}
  body{font-family:'Syne',sans-serif;background:var(--bg);color:var(--text);}
  header{background:var(--panel);border-bottom:1px solid var(--border);padding:13px 24px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
  .logo{font-size:1.3rem;font-weight:800;}.logo span{color:var(--accent);}
  .nav-links{display:flex;gap:7px;}
  .nav-btn{background:var(--card);border:1px solid var(--border);color:var(--muted);padding:6px 13px;border-radius:8px;cursor:pointer;font-size:.74rem;font-weight:700;font-family:'Syne',sans-serif;text-decoration:none;transition:all .15s;}
  .nav-btn:hover{border-color:var(--accent);color:var(--accent);}
  .nav-btn.danger:hover{border-color:var(--red);color:var(--red);}
  .container{max-width:1100px;margin:0 auto;padding:28px 20px;}
  h1{font-size:1.5rem;font-weight:800;margin-bottom:22px;}
  .msg{padding:10px 16px;border-radius:8px;font-size:.82rem;margin-bottom:18px;}
  .msg.ok{background:#1a3a1a;border:1px solid var(--green);color:var(--green);}
  .msg.err{background:#3a1a1a;border:1px solid var(--red);color:var(--red);}
  .grid2{display:grid;grid-template-columns:340px 1fr;gap:20px;align-items:start;}
  .card{background:var(--panel);border:1px solid var(--border);border-radius:14px;padding:22px;}
  .card h2{font-size:1rem;font-weight:700;margin-bottom:16px;}
  label{font-size:.72rem;color:var(--muted);display:block;margin-bottom:5px;font-weight:700;letter-spacing:.4px;}
  input,select{width:100%;background:var(--card);border:1px solid var(--border);color:var(--text);border-radius:9px;padding:10px 13px;font-size:.88rem;font-family:'Syne',sans-serif;outline:none;transition:border-color .2s;margin-bottom:13px;}
  input:focus,select:focus{border-color:var(--accent);}
  select option{background:var(--card);}
  .btn{padding:10px 18px;border-radius:9px;border:none;font-size:.82rem;font-weight:700;font-family:'Syne',sans-serif;cursor:pointer;transition:all .15s;}
  .btn-primary{background:var(--accent);color:#000;width:100%;}
  .btn-primary:hover{background:#ffe566;}
  .btn-sm{padding:5px 11px;font-size:.7rem;}
  .btn-edit{background:var(--card);border:1px solid var(--border);color:var(--text);}
  .btn-del{background:#3a1a1a;border:1px solid var(--red);color:var(--red);}
  table{width:100%;border-collapse:collapse;}
  th{font-size:.72rem;color:var(--muted);font-weight:700;padding:8px 12px;border-bottom:1px solid var(--border);text-align:left;letter-spacing:.4px;}
  td{padding:10px 12px;border-bottom:1px solid var(--border);font-size:.82rem;vertical-align:middle;}
  tr:hover td{background:rgba(255,255,255,.02);}
  .badge{display:inline-block;background:var(--card);border:1px solid var(--border);padding:2px 9px;border-radius:20px;font-size:.68rem;color:var(--muted);}
  .mono{font-family:'DM Mono',monospace;}
  .sep{border-top:1px solid var(--border);margin:18px 0;}
</style>
</head>
<body>
<header>
  <div class="logo">Kasir<span>Ku</span></div>
  <div class="nav-links">
    <a href="index.php" class="nav-btn">🏠 Kasir</a>
    <a href="laporan.php" class="nav-btn">📊 Laporan</a>
    <a href="logout.php" class="nav-btn danger">Keluar</a>
  </div>
</header>
<div class="container">
  <h1>📦 Manajemen Produk</h1>
  <?php if($msg): ?><div class="msg <?= $msgType ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <div class="grid2">
    <!-- FORM KIRI -->
    <div>
      <div class="card" id="formCard">
        <h2 id="formTitle">➕ Tambah Produk</h2>
        <form method="POST" id="prodForm">
          <input type="hidden" name="action" value="tambah" id="formAction">
          <input type="hidden" name="id" id="formId">
          <label>EMOJI</label>
          <input type="text" name="emoji" id="fEmoji" value="📦" maxlength="2">
          <label>NAMA PRODUK</label>
          <input type="text" name="nama" id="fNama" placeholder="Contoh: Nasi Goreng" required>
          <label>KATEGORI</label>
          <select name="kategori_id" id="fKat" required>
            <option value="">-- Pilih Kategori --</option>
            <?php foreach($kategoriList as $k): ?>
            <option value="<?=$k['id']?>"><?=htmlspecialchars($k['nama'])?></option>
            <?php endforeach; ?>
          </select>
          <label>HARGA (Rp)</label>
          <input type="number" name="harga" id="fHarga" placeholder="0" min="0" required>
          <label>STOK</label>
          <input type="number" name="stok" id="fStok" placeholder="0" min="0">
          <button type="submit" class="btn btn-primary" id="submitBtn">SIMPAN PRODUK</button>
          <button type="button" class="btn btn-primary" onclick="resetForm()" style="background:var(--card);color:var(--muted);border:1px solid var(--border);margin-top:8px;">Reset Form</button>
        </form>
      </div>

      <div class="card" style="margin-top:16px">
        <h2>🏷️ Tambah Kategori</h2>
        <form method="POST">
          <input type="hidden" name="action" value="tambah_kategori">
          <label>NAMA KATEGORI</label>
          <input type="text" name="nama_kat" placeholder="Contoh: Dessert" required>
          <button type="submit" class="btn btn-primary">TAMBAH KATEGORI</button>
        </form>
      </div>
    </div>

    <!-- TABEL PRODUK -->
    <div class="card">
      <h2>📋 Daftar Produk (<?= count($produkList) ?>)</h2>
      <table>
        <thead>
          <tr><th>PRODUK</th><th>KATEGORI</th><th>HARGA</th><th>STOK</th><th>AKSI</th></tr>
        </thead>
        <tbody>
          <?php foreach($produkList as $p): ?>
          <tr>
            <td><?= $p['emoji'] ?> <?= htmlspecialchars($p['nama']) ?></td>
            <td><span class="badge"><?= htmlspecialchars($p['kat']??'-') ?></span></td>
            <td class="mono"><?= formatRp($p['harga']) ?></td>
            <td class="mono" style="color:<?=$p['stok']<=5?'var(--red)':'var(--green)'?>"><?= $p['stok'] ?></td>
            <td style="display:flex;gap:6px">
              <button class="btn btn-sm btn-edit" onclick='editProduk(<?=json_encode($p)?>)'>Edit</button>
              <form method="POST" onsubmit="return confirm('Hapus produk ini?')" style="display:inline">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" value="<?=$p['id']?>">
                <button type="submit" class="btn btn-sm btn-del">Hapus</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script>
function editProduk(p) {
  document.getElementById('formTitle').textContent='✏️ Edit Produk';
  document.getElementById('formAction').value='edit';
  document.getElementById('formId').value=p.id;
  document.getElementById('fEmoji').value=p.emoji||'📦';
  document.getElementById('fNama').value=p.nama;
  document.getElementById('fKat').value=p.kategori_id;
  document.getElementById('fHarga').value=p.harga;
  document.getElementById('fStok').value=p.stok;
  document.getElementById('submitBtn').textContent='UPDATE PRODUK';
  window.scrollTo({top:0,behavior:'smooth'});
}
function resetForm() {
  document.getElementById('formTitle').textContent='➕ Tambah Produk';
  document.getElementById('formAction').value='tambah';
  document.getElementById('prodForm').reset();
  document.getElementById('submitBtn').textContent='SIMPAN PRODUK';
}
</script>
</body>
</html>
