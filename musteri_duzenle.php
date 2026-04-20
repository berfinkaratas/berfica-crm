<?php
session_start();
require_once 'db.php';
/** @var PDO $db */

if (!isset($_SESSION['admin_kullanici_adi'])) {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$mesaj = "";

// 1. MEVCUT MÜŞTERİ BİLGİLERİNİ ÇEK
$sorgu = $db->prepare("SELECT * FROM musteriler WHERE id = ?");
$sorgu->execute([$id]);
$musteri = $sorgu->fetch(PDO::FETCH_ASSOC);

// Eğer böyle bir müşteri yoksa (yanlış ID girildiyse)
if (!$musteri) {
    die("Hata: Müşteri kaydı bulunamadı veya silinmiş!");
}

// 2. FORM GÖNDERİLDİĞİNDE GÜNCELLEME İŞLEMİ (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ad_soyad = trim($_POST['ad_soyad']);
    $sirket_adi = trim($_POST['sirket_adi']);
    $eposta = trim($_POST['eposta']);
    $telefon = trim($_POST['telefon']);
    $proje_adi = trim($_POST['proje_adi']);
    $teslim_tarihi = trim($_POST['teslim_tarihi']);
    $durum = trim($_POST['durum']);

    if (!empty($ad_soyad) && !empty($durum)) {
        try {
            $sql = "UPDATE musteriler 
                    SET ad_soyad = ?, sirket_adi = ?, eposta = ?, telefon = ?, proje_adi = ?, teslim_tarihi = ?, durum = ? 
                    WHERE id = ?";
            $guncelle = $db->prepare($sql);

            // Tarih boşsa NULL olarak kaydet
            $teslim_tarihi_db = !empty($teslim_tarihi) ? $teslim_tarihi : null;

            $guncelle->execute([$ad_soyad, $sirket_adi, $eposta, $telefon, $proje_adi, $teslim_tarihi_db, $durum, $id]);

            // Güncelleme başarılıysa ana sayfaya gönder
            header("Location: index.php?islem=guncellendi");
            exit;
        } catch (PDOException $e) {
            $mesaj = "<div class='hata-mesaj'>Güncelleme hatası: " . $e->getMessage() . "</div>";
        }
    } else {
        $mesaj = "<div class='hata-mesaj'>Lütfen ad soyad ve durum alanlarını doldurun!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Müşteri Düzenle | Berfica CRM</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg-renk: #f8fafc;
            --kart-bg: #ffffff;
            --text-koyu: #0f172a;
            --text-gri: #64748b;
            --mavi-ana: #0ea5e9;
            --mavi-hover: #0284c7;
            --border-renk: #e2e8f0;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }

        body { background: var(--bg-renk); color: var(--text-koyu); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 40px 20px; }

        .form-kutusu {
            background: var(--kart-bg); border: 1px solid var(--border-renk); border-radius: 20px;
            padding: 40px; width: 100%; max-width: 700px; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            animation: asagidanGel 0.5s ease-out forwards;
        }

        @keyframes asagidanGel { 0% { opacity: 0; transform: translateY(20px); } 100% { opacity: 1; transform: translateY(0); } }

        .baslik { font-size: 24px; font-weight: 800; color: var(--text-koyu); margin-bottom: 5px; display:flex; align-items:center; gap:10px;}
        .alt-baslik { color: var(--text-gri); font-size: 14px; margin-bottom: 30px; }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        @media (max-width: 600px) { .form-grid { grid-template-columns: 1fr; } }

        .input-grup label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--text-gri); font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;}

        input, select {
            width: 100%; padding: 12px 15px; border-radius: 10px; border: 1px solid var(--border-renk);
            background: #f8fafc; color: var(--text-koyu); font-size: 14px; outline: none; transition: 0.3s; font-weight: 500;
        }
        input:focus, select:focus { border-color: var(--mavi-ana); background: white; box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1); }

        .tam-genislik { grid-column: 1 / -1; }

        .buton-grup { display: flex; gap: 15px; margin-top: 30px; }
        .btn { flex: 1; padding: 14px; border-radius: 12px; border: none; font-weight: 700; cursor: pointer; transition: 0.3s; text-align: center; text-decoration: none; font-size: 14px; }
        .btn-kaydet { background: var(--mavi-ana); color: white; }
        .btn-kaydet:hover { background: var(--mavi-hover); transform: translateY(-2px); box-shadow: 0 8px 15px rgba(14, 165, 233, 0.2); }
        .btn-geri { background: white; color: var(--text-gri); border: 1px solid var(--border-renk); }
        .btn-geri:hover { background: #f1f5f9; }
        .hata-mesaj { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; text-align: center; font-weight: 600; }
    </style>
</head>
<body>

<div class="form-kutusu">
    <div class="baslik"><i class="fa-solid fa-pen-to-square" style="color: var(--mavi-ana);"></i> Kaydı Düzenle</div>
    <div class="alt-baslik"><strong><?= htmlspecialchars($musteri['ad_soyad']) ?></strong> adlı müşterinin bilgilerini güncelliyorsunuz.</div>

    <?= $mesaj ?>

    <form method="POST">
        <div class="form-grid">
            <div class="input-grup">
                <label>Yetkili Adı Soyadı *</label>
                <input type="text" name="ad_soyad" value="<?= htmlspecialchars($musteri['ad_soyad']) ?>" required>
            </div>

            <div class="input-grup">
                <label>Şirket / Marka Adı</label>
                <input type="text" name="sirket_adi" value="<?= htmlspecialchars($musteri['sirket_adi'] ?? '') ?>">
            </div>

            <div class="input-grup">
                <label>E-Posta Adresi</label>
                <input type="email" name="eposta" value="<?= htmlspecialchars($musteri['eposta'] ?? '') ?>">
            </div>

            <div class="input-grup">
                <label>Telefon Numarası</label>
                <input type="text" name="telefon" value="<?= htmlspecialchars($musteri['telefon'] ?? '') ?>">
            </div>

            <div class="input-grup tam-genislik">
                <label>Proje Adı veya Detayı</label>
                <input type="text" name="proje_adi" value="<?= htmlspecialchars($musteri['proje_adi'] ?? '') ?>">
            </div>

            <div class="input-grup">
                <label><i class="fa-regular fa-calendar-check" style="color: var(--mavi-ana);"></i> Hedef Teslim Tarihi</label>
                <input type="date" name="teslim_tarihi" value="<?= $musteri['teslim_tarihi'] ? date('Y-m-d', strtotime($musteri['teslim_tarihi'])) : '' ?>">
            </div>

            <div class="input-grup">
                <label>Proje Durumu *</label>
                <select name="durum" required>
                    <option value="Yeni" <?= $musteri['durum'] == 'Yeni' ? 'selected' : '' ?>>Yeni Anlaşma</option>
                    <option value="Görüşülüyor" <?= $musteri['durum'] == 'Görüşülüyor' ? 'selected' : '' ?>>Görüşülüyor</option>
                    <option value="Başladı" <?= $musteri['durum'] == 'Başladı' ? 'selected' : '' ?>>Projeye Başlandı</option>
                    <option value="Bitti" <?= $musteri['durum'] == 'Bitti' ? 'selected' : '' ?>>Tamamlandı</option>
                    <option value="İptal" <?= $musteri['durum'] == 'İptal' ? 'selected' : '' ?>>İptal Edildi</option>
                </select>
            </div>
        </div>

        <div class="buton-grup">
            <a href="index.php" class="btn btn-geri">Vazgeç</a>
            <button type="submit" class="btn btn-kaydet"><i class="fa-solid fa-floppy-disk"></i> Değişiklikleri Kaydet</button>
        </div>
    </form>
</div>

</body>
</html>