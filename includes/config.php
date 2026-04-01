<?php
// ============================================
//  KasirKu — Konfigurasi Database
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // ganti sesuai MySQL user kamu
define('DB_PASS', '');           // ganti sesuai password MySQL kamu
define('DB_NAME', 'kasirku');
define('TAX_RATE', 0.11);        // PPN 11%
define('APP_NAME', 'KasirKu');

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Koneksi PDO
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['success' => false, 'message' => 'Koneksi database gagal: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// Helper: JSON response
function jsonResponse(bool $success, string $message = '', mixed $data = null, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

// Helper: cek login
function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        if (isAjax()) {
            jsonResponse(false, 'Sesi habis, silakan login ulang.', null, 401);
        }
        header('Location: /kasirku/login.php');
        exit;
    }
}

// Helper: cek role admin
function requireAdmin(): void {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        if (isAjax()) {
            jsonResponse(false, 'Akses ditolak.', null, 403);
        }
        header('Location: /kasirku/index.php');
        exit;
    }
}

function isAjax(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function generateKode(): string {
    return 'TRX-' . strtoupper(substr(uniqid(), -6)) . '-' . date('His');
}

function formatRp(float $n): string {
    return 'Rp ' . number_format($n, 0, ',', '.');
}
