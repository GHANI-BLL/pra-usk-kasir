<?php
require_once 'includes/config.php';
requireLogin();

$db = getDB();
$produkList = $db->query("
    SELECT p.*, k.nama AS kategori_nama
    FROM produk p
    LEFT JOIN kategori k ON p.kategori_id = k.id
    WHERE p.aktif = 1
    ORDER BY k.nama, p.nama
")->fetchAll();

$kategoriList = $db->query("SELECT * FROM kategori ORDER BY nama")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kasir — KasirKu</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
  :root{--bg:#0f0f0f;--panel:#1a1a1a;--card:#222;--border:#2e2e2e;--accent:#f5c518;--accent2:#ff6b35;--text:#f0f0f0;--muted:#888;--green:#4ade80;--red:#f87171;}
  *{margin:0;padding:0;box-sizing:border-box;}
  body{font-family:'Syne',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;overflow-x:hidden;}
  header{background:var(--panel);border-bottom:1px solid var(--border);padding:13px 24px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
  .logo{font-size:1.3rem;font-weight:800;}.logo span{color:var(--accent);}
  .nav-links{display:flex;gap:6px;align-items:center;}
  .nav-btn{background:var(--card);border:1px solid var(--border);color:var(--muted);padding:6px 14px;border-radius:8px;cursor:pointer;font-size:.75rem;font-weight:700;font-family:'Syne',sans-serif;text-decoration:none;transition:all .15s;}
  .nav-btn:hover{border-color:var(--accent);color:var(--accent);}
  .nav-btn.danger:hover{border-color:var(--red);color:var(--red);}
  .user-tag{font-size:.72rem;color:var(--muted);font-family:'DM Mono',monospace;}
  .app{display:grid;grid-template-columns:1fr 390px;height:calc(100vh - 54px);}
  /* LEFT */
  .left{padding:18px;overflow-y:auto;border-right:1px solid var(--border);}
  .search-bar{display:flex;gap:10px;margin-bottom:14px;}
  .search-bar input{flex:1;background:var(--card);border:1px solid var(--border);color:var(--text);border-radius:10px;padding:10px 14px;font-size:.88rem;font-family:'Syne',sans-serif;outline:none;transition:border-color .2s;}
  .search-bar input:focus{border-color:var(--accent);}
  .search-bar input::placeholder{color:var(--muted);}
  .cat-tabs{display:flex;gap:7px;flex-wrap:wrap;margin-bottom:14px;}
  .cat-btn{background:var(--card);border:1px solid var(--border);color:var(--muted);padding:5px 13px;border-radius:20px;cursor:pointer;font-size:.74rem;font-weight:700;font-family:'Syne',sans-serif;transition:all .15s;}
  .cat-btn.active,.cat-btn:hover{background:var(--accent);border-color:var(--accent);color:#000;}
  .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(148px,1fr));gap:11px;}
  .pcard{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:15px 11px;cursor:pointer;transition:all .15s;text-align:center;position:relative;}
  .pcard:hover{border-color:var(--accent);transform:translateY(-2px);box-shadow:0 8px 24px rgba(245,197,24,.12);}
  .pcard:active{transform:scale(.97);}
  .pcard.oos{opacity:.4;cursor:not-allowed;pointer-events:none;}
  .pemoji{font-size:2rem;margin-bottom:7px;display:block;}
  .pname{font-size:.8rem;font-weight:700;margin-bottom:3px;line-height:1.2;}
  .pprice{font-family:'DM Mono',monospace;font-size:.76rem;color:var(--accent);}
  .pstock{font-size:.66rem;color:var(--muted);margin-top:3px;}
  /* RIGHT */
  .right{display:flex;flex-direction:column;background:var(--panel);}
  .cart-hdr{padding:16px 18px 12px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
  .cart-title{font-size:.95rem;font-weight:700;}
  .cart-count{background:var(--accent);color:#000;font-size:.7rem;font-weight:700;padding:2px 8px;border-radius:20px;}
  .clear-btn{background:none;border:1px solid var(--border);color:var(--muted);font-size:.7rem;padding:4px 9px;border-radius:6px;cursor:pointer;font-family:'Syne',sans-serif;transition:all .15s;}
  .clear-btn:hover{border-color:var(--red);color:var(--red);}
  .cart-body{flex:1;overflow-y:auto;padding:10px 18px;}
  .empty{text-align:center;padding:50px 20px;color:var(--muted);font-size:.82rem;}
  .empty span{font-size:2.5rem;display:block;margin-bottom:10px;}
  .ci{display:flex;align-items:center;gap:9px;padding:9px 0;border-bottom:1px solid var(--border);animation:si .18s ease;}
  @keyframes si{from{opacity:0;transform:translateX(8px)}to{opacity:1;transform:translateX(0)}}
  .ci-info{flex:1;}
  .ci-name{font-size:.8rem;font-weight:600;}
  .ci-price{font-family:'DM Mono',monospace;font-size:.72rem;color:var(--accent);}
  .ci-qty{display:flex;align-items:center;gap:5px;}
  .qbtn{width:24px;height:24px;background:var(--card);border:1px solid var(--border);color:var(--text);border-radius:5px;cursor:pointer;font-size:.9rem;display:flex;align-items:center;justify-content:center;transition:all .1s;}
  .qbtn:hover{background:var(--accent);color:#000;border-color:var(--accent);}
  .qnum{font-family:'DM Mono',monospace;font-size:.82rem;min-width:18px;text-align:center;}
  .ci-total{font-family:'DM Mono',monospace;font-size:.76rem;font-weight:600;min-width:68px;text-align:right;}
  /* SUMMARY */
  .summary{padding:14px 18px;border-top:1px solid var(--border);}
  .srow{display:flex;justify-content:space-between;margin-bottom:7px;font-size:.8rem;}
  .srow.total{font-size:1.05rem;font-weight:800;color:var(--accent);border-top:1px solid var(--border);padding-top:9px;margin-top:3px;}
  .slabel{color:var(--muted);}
  .sval{font-family:'DM Mono',monospace;}
  /* PAYMENT */
  .pay-section{padding:0 18px 16px;}
  .plabel{font-size:.72rem;color:var(--muted);margin-bottom:7px;font-weight:700;}
  .pms{display:flex;gap:7px;margin-bottom:11px;}
  .pm{flex:1;padding:7px 5px;border-radius:7px;border:1px solid var(--border);background:var(--card);color:var(--muted);cursor:pointer;font-size:.72rem;font-weight:700;font-family:'Syne',sans-serif;transition:all .15s;}
  .pm.active{background:var(--accent);border-color:var(--accent);color:#000;}
  .cash-wrap input{width:100%;background:var(--card);border:1px solid var(--border);color:var(--text);border-radius:9px;padding:9px 13px;font-size:.88rem;font-family:'DM Mono',monospace;outline:none;transition:border-color .2s;}
  .cash-wrap input:focus{border-color:var(--accent);}
  .kembali{font-family:'DM Mono',monospace;font-size:.76rem;color:var(--green);margin:8px 0;min-height:18px;}
  .pay-btn{width:100%;padding:13px;background:var(--accent);color:#000;border:none;border-radius:11px;font-size:.95rem;font-weight:800;font-family:'Syne',sans-serif;cursor:pointer;transition:all .15s;}
  .pay-btn:hover{background:#ffe566;}
  .pay-btn:disabled{opacity:.4;cursor:not-allowed;}
  /* MODAL */
  .overlay{position:fixed;inset:0;background:rgba(0,0,0,.75);display:flex;align-items:center;justify-content:center;z-index:999;opacity:0;pointer-events:none;transition:opacity .2s;}
  .overlay.show{opacity:1;pointer-events:all;}
  .modal{background:var(--panel);border:1px solid var(--border);border-radius:18px;padding:34px 30px;text-align:center;max-width:300px;width:90%;transform:scale(.9);transition:transform .2s;}
  .overlay.show .modal{transform:scale(1);}
  .modal h2{font-size:1.2rem;font-weight:800;margin:12px 0 6px;}
  .modal p{font-size:.8rem;color:var(--muted);margin-bottom:12px;}
  .modal .km{font-family:'DM Mono',monospace;font-size:1.3rem;font-weight:700;color:var(--green);margin-bottom:20px;}
  .modal button{background:var(--accent);color:#000;border:none;border-radius:9px;padding:10px 24px;font-size:.88rem;font-weight:700;font-family:'Syne',sans-serif;cursor:pointer;}
  ::-webkit-scrollbar{width:3px;}
  ::-webkit-scrollbar-thumb{background:var(--border);border-radius:3px;}
</style>
</head>
<body>
<header>
  <div class="logo">Kasir<span>Ku</span></div>
  <div class="nav-links">
    <span class="user-tag">👤 <?= htmlspecialchars($_SESSION['nama']) ?> (<?= $_SESSION['role'] ?>)</span>
    <?php if($_SESSION['role']==='admin'): ?>
    <a href="produk.php" class="nav-btn">📦 Produk</a>
    <a href="laporan.php" class="nav-btn">📊 Laporan</a>
    <?php endif; ?>
    <a href="logout.php" class="nav-btn danger">Keluar</a>
  </div>
</header>

<div class="app">
  <div class="left">
    <div class="search-bar">
      <input type="text" id="searchInput" placeholder="🔍 Cari produk...">
    </div>
    <div class="cat-tabs" id="catTabs"></div>
    <div class="grid" id="prodGrid"></div>
  </div>

  <div class="right">
    <div class="cart-hdr">
      <div style="display:flex;align-items:center;gap:9px">
        <span class="cart-title">🛒 Pesanan</span>
        <span class="cart-count" id="cartCount">0</span>
      </div>
      <button class="clear-btn" onclick="clearCart()">Hapus Semua</button>
    </div>
    <div class="cart-body" id="cartBody">
      <div class="empty" id="emptyMsg"><span>🛍️</span>Belum ada item.<br>Klik produk untuk menambah.</div>
    </div>
    <div class="summary" id="summaryBox" style="display:none">
      <div class="srow"><span class="slabel">Subtotal</span><span class="sval" id="sSubtotal">Rp 0</span></div>
      <div class="srow"><span class="slabel">PPN (11%)</span><span class="sval" id="sTax">Rp 0</span></div>
      <div class="srow total"><span>TOTAL</span><span id="sTotal">Rp 0</span></div>
    </div>
    <div class="pay-section">
      <div class="plabel">METODE PEMBAYARAN</div>
      <div class="pms">
        <button class="pm active" onclick="setPM('tunai',this)">💵 Tunai</button>
        <button class="pm" onclick="setPM('qris',this)">📱 QRIS</button>
        <button class="pm" onclick="setPM('transfer',this)">🏦 Transfer</button>
      </div>
      <div class="cash-wrap" id="cashWrap">
        <input type="number" id="cashInput" placeholder="Jumlah uang diterima..." oninput="calcChange()">
      </div>
      <div class="kembali" id="kembalianInfo"></div>
      <button class="pay-btn" id="payBtn" onclick="bayar()" disabled>BAYAR SEKARANG</button>
    </div>
  </div>
</div>

<div class="overlay" id="overlay">
  <div class="modal">
    <div style="font-size:3rem">✅</div>
    <h2>Transaksi Berhasil!</h2>
    <p id="mSub"></p>
    <div class="km" id="mKem"></div>
    <button onclick="closeModal()">Transaksi Baru</button>
  </div>
</div>

<script>
const produkAll = <?= json_encode($produkList) ?>;
const kategoriAll = <?= json_encode($kategoriList) ?>;
let cart = {}, pm = 'tunai', activeCat = 'Semua', q = '';

// RENDER KATEGORI
function renderCat() {
  const tabs = [{ id: 0, nama: 'Semua' }, ...kategoriAll];
  document.getElementById('catTabs').innerHTML = tabs.map(k =>
    `<button class="cat-btn ${k.nama===activeCat?'active':''}" onclick="setCat('${k.nama}')">${k.nama}</button>`
  ).join('');
}

function setCat(n) { activeCat = n; renderCat(); renderProduk(); }

// RENDER PRODUK
function renderProduk() {
  const filtered = produkAll.filter(p => {
    const matchCat = activeCat==='Semua' || p.kategori_nama===activeCat;
    const matchQ = p.nama.toLowerCase().includes(q.toLowerCase());
    return matchCat && matchQ;
  });
  const grid = document.getElementById('prodGrid');
  if (!filtered.length) { grid.innerHTML='<div style="grid-column:1/-1;text-align:center;color:var(--muted);padding:40px">Produk tidak ditemukan 😕</div>'; return; }
  grid.innerHTML = filtered.map(p => `
    <div class="pcard ${p.stok<=0?'oos':''}" onclick="addCart(${p.id})">
      <span class="pemoji">${p.emoji||'📦'}</span>
      <div class="pname">${p.nama}</div>
      <div class="pprice">${fmtRp(p.harga)}</div>
      <div class="pstock">${p.stok>0?'Stok: '+p.stok:'Habis'}</div>
    </div>`).join('');
}

document.getElementById('searchInput').addEventListener('input', e => { q=e.target.value; renderProduk(); });

// CART
function addCart(id) {
  const p = produkAll.find(x=>x.id==id);
  const inCart = cart[id]?.qty||0;
  if (inCart >= p.stok) return;
  if (cart[id]) cart[id].qty++; else cart[id]={...p,qty:1};
  renderCart();
}
function chgQty(id,d) {
  if (!cart[id]) return;
  cart[id].qty += d;
  if (cart[id].qty<=0) delete cart[id];
  renderCart();
}
function clearCart() { cart={}; renderCart(); }

function renderCart() {
  const items = Object.values(cart);
  document.getElementById('cartCount').textContent = items.reduce((s,i)=>s+i.qty,0);
  const empty = document.getElementById('emptyMsg');
  const summary = document.getElementById('summaryBox');
  const payBtn = document.getElementById('payBtn');
  const body = document.getElementById('cartBody');
  if (!items.length) {
    body.innerHTML=''; body.appendChild(empty); empty.style.display='block';
    summary.style.display='none'; payBtn.disabled=true;
    document.getElementById('kembalianInfo').textContent=''; return;
  }
  empty.style.display='none'; summary.style.display='block'; payBtn.disabled=false;
  body.innerHTML = items.map(i=>`
    <div class="ci">
      <span style="font-size:1.3rem">${i.emoji||'📦'}</span>
      <div class="ci-info">
        <div class="ci-name">${i.nama}</div>
        <div class="ci-price">${fmtRp(i.harga)}</div>
      </div>
      <div class="ci-qty">
        <button class="qbtn" onclick="chgQty(${i.id},-1)">−</button>
        <span class="qnum">${i.qty}</span>
        <button class="qbtn" onclick="chgQty(${i.id},1)">+</button>
      </div>
      <div class="ci-total">${fmtRp(i.harga*i.qty)}</div>
    </div>`).join('');
  const sub = items.reduce((s,i)=>s+i.harga*i.qty,0);
  const tax = Math.round(sub*0.11);
  document.getElementById('sSubtotal').textContent=fmtRp(sub);
  document.getElementById('sTax').textContent=fmtRp(tax);
  document.getElementById('sTotal').textContent=fmtRp(sub+tax);
  calcChange();
}

// PAYMENT
function setPM(m, btn) {
  pm=m; document.querySelectorAll('.pm').forEach(b=>b.classList.remove('active')); btn.classList.add('active');
  document.getElementById('cashWrap').style.display=m==='tunai'?'block':'none';
  document.getElementById('cashInput').value=''; document.getElementById('kembalianInfo').textContent='';
}

function calcChange() {
  if (pm!=='tunai') return;
  const items=Object.values(cart); if(!items.length) return;
  const sub=items.reduce((s,i)=>s+i.harga*i.qty,0);
  const total=sub+Math.round(sub*0.11);
  const bayar=parseInt(document.getElementById('cashInput').value)||0;
  const el=document.getElementById('kembalianInfo');
  if(!bayar){el.textContent='';return;}
  const kem=bayar-total;
  el.style.color=kem<0?'var(--red)':'var(--green)';
  el.textContent=kem<0?`Kurang: ${fmtRp(Math.abs(kem))}`:`Kembalian: ${fmtRp(kem)}`;
}

// BAYAR
async function bayar() {
  const items=Object.values(cart);
  const sub=items.reduce((s,i)=>s+i.harga*i.qty,0);
  const tax=Math.round(sub*0.11);
  const total=sub+tax;
  const dibayar=pm==='tunai'?(parseInt(document.getElementById('cashInput').value)||0):total;
  if(pm==='tunai'&&dibayar<total){
    document.getElementById('kembalianInfo').style.color='var(--red)';
    document.getElementById('kembalianInfo').textContent=`Uang tidak cukup! Kurang: ${fmtRp(total-dibayar)}`; return;
  }
  const payload={items:items.map(i=>({id:i.id,qty:i.qty,harga:i.harga,nama:i.nama})),subtotal:sub,pajak:tax,total,dibayar,kembalian:dibayar-total,metode:pm};
  const btn=document.getElementById('payBtn'); btn.disabled=true; btn.textContent='Memproses...';
  try {
    const res=await fetch('api/transaksi.php',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload)});
    const data=await res.json();
    if(data.success){
      document.getElementById('mSub').textContent=`Kode: ${data.data.kode} | Metode: ${pm.toUpperCase()}`;
      document.getElementById('mKem').textContent=pm==='tunai'&&(dibayar-total)>0?`Kembalian: ${fmtRp(dibayar-total)}`:'';
      document.getElementById('overlay').classList.add('show');
      // update stok lokal
      items.forEach(item=>{const p=produkAll.find(x=>x.id==item.id);if(p)p.stok-=item.qty;});
      renderProduk();
    } else { alert('Gagal: '+data.message); }
  } catch(e){ alert('Error koneksi server.'); }
  btn.disabled=false; btn.textContent='BAYAR SEKARANG';
}

function closeModal() { document.getElementById('overlay').classList.remove('show'); clearCart(); document.getElementById('cashInput').value=''; }
function fmtRp(n){ return 'Rp '+parseInt(n).toLocaleString('id-ID'); }

renderCat(); renderProduk();
</script>
</body>
</html>
