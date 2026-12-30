<?php
session_start();

try {
    $db = new PDO(
        "mysql:host=localhost;dbname=gonulluluk;charset=utf8mb4",
        "gonullu",
        "gonullu123"
    );
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Bağlantı hatası: " . $e->getMessage());
}

// CSRF koruması: her oturuma özel anahtar
if (!isset($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(16));
}

// Form gönderilirken anahtar doğru mu kontrol et
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $gelen = $_POST["csrf"] ?? "";
    if (!hash_equals($_SESSION["csrf"], $gelen)) {
        http_response_code(403);
        die("Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar dene.");
    }
}