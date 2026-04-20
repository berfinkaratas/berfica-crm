<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$serverName = "localhost";
$database = "MusteriTakip";

try {
    echo "<h3>Veritabanı Bağlantı Testi</h3>";
    // SQL Server'a bağlanmayı dene
    $conn = new PDO("sqlsrv:Server=$serverName;Database=$database;TrustServerCertificate=true");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<p style='color:green;'>✅ Tebrikler! PHP, SQL Server'a başarıyla bağlandı.</p>";

} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Bağlantı Başarısız!</p>";
    echo "<b>Hata Mesajı:</b> " . $e->getMessage();
}

// Sürücü yüklü mü kontrol et
if (extension_loaded('sqlsrv')) {
    echo "<p>✅ 'sqlsrv' sürücüsü PHP'de yüklü.</p>";
} else {
    echo "<p style='color:red;'>❌ 'sqlsrv' sürücüsü PHP'de BULUNAMADI! (php.ini ayarlarını kontrol et).</p>";
}
?>