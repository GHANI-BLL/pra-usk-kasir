<?php
require_once '../includes/config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method tidak diizinkan.', null, 405);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty($data['items'])) {
    jsonResponse(false, 'Data transaksi tidak valid.');
}

$db = getDB();

try {
    $db->beginTransaction();

    // Validasi stok & harga dari DB (jangan percaya client)
    $kode = generateKode();
    $subtotal = 0;
    $validItems = [];

    foreach ($data['items'] as $item) {
        $stmt = $db->prepare("SELECT id, nama, harga, stok FROM produk WHERE id = ? AND aktif = 1 FOR UPDATE");
        $stmt->execute([$item['id']]);
        $produk = $stmt->fetch();

        if (!$produk) {
            $db->rollBack();
            jsonResponse(false, "Produk ID {$item['id']} tidak ditemukan.");
        }
        if ($produk['stok'] < $item['qty']) {
            $db->rollBack();
            jsonResponse(false, "Stok {$produk['nama']} tidak cukup. Tersisa: {$produk['stok']}");
        }

        $itemSubtotal = $produk['harga'] * $item['qty'];
        $subtotal += $itemSubtotal;
        $validItems[] = [
            'id'       => $produk['id'],
            'nama'     => $produk['nama'],
            'harga'    => $produk['harga'],
            'qty'      => $item['qty'],
            'subtotal' => $itemSubtotal,
        ];
    }

    $pajak    = round($subtotal * TAX_RATE);
    $total    = $subtotal + $pajak;
    $dibayar  = (float) ($data['dibayar'] ?? $total);
    $kembalian = $dibayar - $total;
    $metode   = in_array($data['metode'] ?? '', ['tunai','qris','transfer']) ? $data['metode'] : 'tunai';

    if ($metode === 'tunai' && $dibayar < $total) {
        $db->rollBack();
        jsonResponse(false, 'Jumlah bayar kurang dari total.');
    }

    // Insert transaksi
    $stmt = $db->prepare("
        INSERT INTO transaksi (kode, user_id, subtotal, pajak, total, dibayar, kembalian, metode_bayar)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$kode, $_SESSION['user_id'], $subtotal, $pajak, $total, $dibayar, max(0,$kembalian), $metode]);
    $transaksiId = $db->lastInsertId();

    // Insert detail & kurangi stok
    $stmtDetail = $db->prepare("INSERT INTO detail_transaksi (transaksi_id, produk_id, nama_produk, harga, qty, subtotal) VALUES (?,?,?,?,?,?)");
    $stmtStok   = $db->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?");

    foreach ($validItems as $vi) {
        $stmtDetail->execute([$transaksiId, $vi['id'], $vi['nama'], $vi['harga'], $vi['qty'], $vi['subtotal']]);
        $stmtStok->execute([$vi['qty'], $vi['id']]);
    }

    $db->commit();
    jsonResponse(true, 'Transaksi berhasil.', ['kode' => $kode, 'total' => $total, 'kembalian' => max(0,$kembalian)]);

} catch (PDOException $e) {
    $db->rollBack();
    jsonResponse(false, 'Terjadi kesalahan database: ' . $e->getMessage(), null, 500);
}
