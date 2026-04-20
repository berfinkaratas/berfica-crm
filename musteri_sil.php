<?php
session_start();
require_once 'db.php';
/** @var PDO $db */

// Güvenlik: Admin değilse giremez
if (!isset($_SESSION['admin_kullanici_adi'])) {
    header("Location: login.php");
    exit;
}

// URL'den ID numarasını güvenli bir şekilde al
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    try {
        // MSSQL Silme Sorgusu
        $sorgu = $db->prepare("DELETE FROM musteriler WHERE id = ?");
        $sorgu->execute([$id]);

        // Başarıyla silindiyse ana sayfaya dön
        header("Location: index.php?islem=silindi");
        exit;
    } catch (PDOException $e) {
        die("Silme işlemi sırasında hata oluştu: " . $e->getMessage());
    }
} else {
    // ID yoksa direkt ana sayfaya at
    header("Location: index.php");
    exit;
}
?>