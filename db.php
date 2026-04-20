<?php
/**
 * Berfica CRM - Profesyonel Veritabanı Bağlantı Yapılandırması
 * Geliştirici: Berfin
 */

// Sunucu ve Veritabanı Bilgileri
$host   = "localhost\\SQLEXPRESS";
$dbname = "MusteriTakip";
$user   = ""; // Windows Authentication için boş bırakıldı
$pass   = "";

try {
    /* Bağlantı Dizgesi (DSN)
       Encrypt=0: Yerel sertifika hatalarını önler.
       TrustServerCertificate=true: Güvenli olmayan yerel sertifikalara izin verir.
    */
    $dsn = "sqlsrv:Server=$host;Database=$dbname;TrustServerCertificate=true;Encrypt=0";

    // Profesyonel PDO Ayarları
    $options = [
        // Hataları 'Exception' olarak fırlat (catch bloğuna düşer)
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

        // Verileri her zaman sütun isimleriyle dizi olarak getir
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

        // SQL Injection koruması için gerçek 'prepared statements' kullan
        PDO::ATTR_EMULATE_PREPARES   => false,

        // 🚀 Çok Kritik: Türkçe karakterlerin bozulmasını engeller
        PDO::SQLSRV_ATTR_ENCODING    => PDO::SQLSRV_ENCODING_UTF8,
    ];

    // Bağlantıyı kur
    $db = new PDO($dsn, $user, $pass, $options);

} catch (PDOException $e) {
    /* Hata Yönetimi:
       Lokaldeyken hatayı tam gösteririz, canlıda (Production) ise sadece genel bir mesaj.
    */
    error_log("Bağlantı Hatası: " . $e->getMessage());
    die("Veritabanı bağlantı hatası! Lütfen yapılandırma dosyalarını ve SQL Server servislerini kontrol edin.");
}

// Bağlantı başarılıysa kod buradan devam eder...
?>