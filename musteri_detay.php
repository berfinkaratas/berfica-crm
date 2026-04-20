<?php
session_start();
require_once 'db.php';
/** @var PDO $db */

if (!isset($_SESSION['admin_kullanici_adi'])) {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Müşteri Bilgilerini Çek
$sorgu = $db->prepare("SELECT * FROM musteriler WHERE id = ?");
$sorgu->execute([$id]);
$musteri = $sorgu->fetch(PDO::FETCH_ASSOC);

if (!$musteri) {
    die("Hata: Müşteri kaydı bulunamadı!");
}

// ----------------------------------------------------
// AKILLI WHATSAPP NUMARA FORMATLAYICI
// ----------------------------------------------------
$orijinal_tel = $musteri['telefon'] ?? '';
// Numara içindeki boşlukları ve harfleri temizle (Sadece rakamlar kalsın)
$temiz_tel = preg_replace('/[^0-9]/', '', $orijinal_tel);

// Eğer numara 0 ile başlıyorsa (Örn: 05551234567) başına 9 ekle (90555...)
if (strpos($temiz_tel, '0') === 0) {
    $whatsapp_numarasi = '9' . $temiz_tel;
}
// Eğer numara 5 ile başlıyorsa (Örn: 5551234567) başına 90 ekle
elseif (strlen($temiz_tel) == 10) {
    $whatsapp_numarasi = '90' . $temiz_tel;
}
// Diğer durumlarda olduğu gibi bırak
else {
    $whatsapp_numarasi = $temiz_tel;
}
// ----------------------------------------------------

// İsimden Avatar Harflerini Al
$isim_parca = explode(" ", trim($musteri['ad_soyad']));
$bas = mb_substr($isim_parca[0], 0, 1, 'UTF-8');
if(count($isim_parca)>1) { $bas .= mb_substr(end($isim_parca), 0, 1, 'UTF-8'); }
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($musteri['ad_soyad']) ?> | Berfica CRM</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg-renk: #f8fafc; --kart-bg: #ffffff; --text-koyu: #0f172a; --text-gri: #64748b;
            --mavi-ana: #0ea5e9; --border-renk: #e2e8f0; --yesil: #22c55e; --kirmizi: #ef4444;
            --wp-yesil: #25D366; /* WhatsApp Özel Rengi */
            --hover-bg: #f1f5f9;
        }
        body.dark-mode {
            --bg-renk: #0f172a; --kart-bg: #1e293b; --text-koyu: #f8fafc; --text-gri: #94a3b8;
            --border-renk: #334155; --hover-bg: #334155;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; transition: background-color 0.3s, color 0.3s; }
        body { background: var(--bg-renk); color: var(--text-koyu); min-height: 100vh; padding: 40px 20px; display: flex; justify-content: center; align-items: flex-start; }

        .detay-konteyner { max-width: 900px; width: 100%; animation: asagidanGel 0.5s ease-out; }
        @keyframes asagidanGel { 0% { opacity: 0; transform: translateY(20px); } 100% { opacity: 1; transform: translateY(0); } }

        .ust-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .btn-geri { background: var(--kart-bg); color: var(--text-koyu); padding: 10px 20px; border-radius: 10px; text-decoration: none; font-weight: 600; border: 1px solid var(--border-renk); box-shadow: 0 2px 4px rgba(0,0,0,0.02); display: flex; align-items: center; gap: 8px; transition: 0.2s;}
        .btn-geri:hover { background: var(--hover-bg); transform: translateX(-3px); }

        .profil-kart { background: var(--kart-bg); border-radius: 20px; border: 1px solid var(--border-renk); box-shadow: 0 10px 25px rgba(0,0,0,0.03); overflow: hidden; display: flex; flex-wrap: wrap; }

        /* Sol Profil Kısmı */
        .profil-sol { width: 35%; background: var(--hover-bg); padding: 40px 30px; display: flex; flex-direction: column; align-items: center; text-align: center; border-right: 1px solid var(--border-renk); }
        @media (max-width: 768px) { .profil-sol { width: 100%; border-right: none; border-bottom: 1px solid var(--border-renk); } }

        .buyuk-avatar { width: 100px; height: 100px; border-radius: 50%; background: var(--mavi-ana); color: white; display: flex; align-items: center; justify-content: center; font-size: 36px; font-weight: 800; margin-bottom: 15px; box-shadow: 0 10px 20px rgba(14, 165, 233, 0.3); }
        .m-isim { font-size: 22px; font-weight: 800; margin-bottom: 5px; color: var(--text-koyu); }
        .m-sirket { font-size: 14px; font-weight: 600; color: var(--text-gri); margin-bottom: 25px; }

        /* İLETİŞİM BUTONLARI */
        .iletisim-butonlari { width: 100%; display: flex; flex-direction: column; gap: 10px; }
        .btn-iletisim { width: 100%; padding: 12px; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 14px; display: flex; align-items: center; justify-content: center; gap: 10px; transition: 0.2s; color: white; }
        .btn-wp { background: var(--wp-yesil); box-shadow: 0 4px 15px rgba(37, 211, 102, 0.3); }
        .btn-wp:hover { filter: brightness(1.1); transform: translateY(-2px); }
        .btn-mail { background: var(--mavi-ana); box-shadow: 0 4px 15px rgba(14, 165, 233, 0.3); }
        .btn-mail:hover { filter: brightness(1.1); transform: translateY(-2px); }
        .btn-pasif { background: var(--border-renk); color: var(--text-gri); cursor: not-allowed; box-shadow: none; }

        /* Sağ Detay Kısmı */
        .profil-sag { width: 65%; padding: 40px; }
        @media (max-width: 768px) { .profil-sag { width: 100%; padding: 30px; } }

        .bolum-baslik { font-size: 14px; font-weight: 800; color: var(--text-gri); text-transform: uppercase; margin-bottom: 15px; letter-spacing: 1px; border-bottom: 2px solid var(--border-renk); padding-bottom: 5px; display: flex; align-items: center; gap: 8px;}

        .bilgi-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .bilgi-kutu { background: var(--hover-bg); padding: 15px; border-radius: 12px; border: 1px solid var(--border-renk); }
        .bilgi-label { font-size: 12px; color: var(--text-gri); font-weight: 600; margin-bottom: 5px; }
        .bilgi-deger { font-size: 15px; font-weight: 700; color: var(--text-koyu); }

        .rozet { padding: 6px 12px; border-radius: 8px; font-size: 13px; font-weight: 700; display: inline-block; }
    </style>
</head>
<body>

<div class="detay-konteyner">
    <div class="ust-bar">
        <a href="index.php" class="btn-geri"><i class="fa-solid fa-arrow-left"></i> Portföye Dön</a>
        <a href="musteri_duzenle.php?id=<?= $musteri['id'] ?>" class="btn-geri" style="color: var(--mavi-ana);"><i class="fa-solid fa-pen"></i> Düzenle</a>
    </div>

    <div class="profil-kart">
        <div class="profil-sol">
            <div class="buyuk-avatar"><?= mb_strtoupper($bas, 'UTF-8') ?></div>
            <div class="m-isim"><?= htmlspecialchars($musteri['ad_soyad']) ?></div>
            <div class="m-sirket"><i class="fa-solid fa-building"></i> <?= htmlspecialchars($musteri['sirket_adi'] ?? 'Bireysel Müşteri') ?></div>

            <div class="iletisim-butonlari">
                <?php if(!empty($whatsapp_numarasi)): ?>
                    <a href="https://wa.me/<?= $whatsapp_numarasi ?>" target="_blank" class="btn-iletisim btn-wp">
                        <i class="fa-brands fa-whatsapp" style="font-size: 18px;"></i> WhatsApp'tan Yaz
                    </a>
                <?php else: ?>
                    <div class="btn-iletisim btn-pasif"><i class="fa-solid fa-phone-slash"></i> Numara Yok</div>
                <?php endif; ?>

                <?php if(!empty($musteri['eposta'])): ?>
                    <a href="mailto:<?= htmlspecialchars($musteri['eposta']) ?>" class="btn-iletisim btn-mail">
                        <i class="fa-solid fa-envelope" style="font-size: 18px;"></i> E-Posta Gönder
                    </a>
                <?php else: ?>
                    <div class="btn-iletisim btn-pasif"><i class="fa-solid fa-envelope-circle-xmark"></i> E-Posta Yok</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="profil-sag">
            <div class="bolum-baslik"><i class="fa-solid fa-bars-progress" style="color: var(--mavi-ana);"></i> Proje Bilgileri</div>

            <div style="background: var(--hover-bg); padding: 20px; border-radius: 12px; margin-bottom: 30px; border: 1px solid var(--border-renk); font-weight: 600; line-height: 1.5;">
                <?= htmlspecialchars($musteri['proje_adi'] ?? 'Proje detayı girilmemiş.') ?>
            </div>

            <div class="bolum-baslik"><i class="fa-solid fa-calendar-days" style="color: var(--mavi-ana);"></i> Takvim & Durum</div>
            <div class="bilgi-grid">
                <div class="bilgi-kutu">
                    <div class="bilgi-label">Kayıt Tarihi</div>
                    <div class="bilgi-deger" style="color: var(--yesil);"><i class="fa-solid fa-play"></i> <?= date("d.m.Y", strtotime($musteri['eklenme_tarihi'])) ?></div>
                </div>
                <div class="bilgi-kutu">
                    <div class="bilgi-label">Hedef Teslim</div>
                    <div class="bilgi-deger" style="color: var(--kirmizi);"><i class="fa-solid fa-flag-checkered"></i> <?= $musteri['teslim_tarihi'] ? date("d.m.Y", strtotime($musteri['teslim_tarihi'])) : 'Belirtilmedi' ?></div>
                </div>
                <div class="bilgi-kutu" style="grid-column: 1 / -1; display:flex; justify-content:space-between; align-items:center;">
                    <div class="bilgi-label" style="margin:0;">Proje Durumu</div>
                    <div class="rozet" style="background: var(--kart-bg); border: 1px solid var(--border-renk);"><?= htmlspecialchars($musteri['durum']) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Tema kontrolü
    window.onload = function() {
        let kayitliTema = localStorage.getItem('berficaTema') || 'light';
        if (kayitliTema === 'dark') {
            document.body.classList.add('dark-mode');
        }
    };
</script>

</body>
</html>