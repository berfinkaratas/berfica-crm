<?php
session_start();
require_once 'db.php';
/** @var PDO $db */

if (!isset($_SESSION['admin_kullanici_adi'])) {
    header("Location: login.php");
    exit;
}

$mesaj = "";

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
            $sql = "INSERT INTO musteriler (ad_soyad, sirket_adi, eposta, telefon, proje_adi, teslim_tarihi, durum, eklenme_tarihi) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, GETDATE())";
            $sorgu = $db->prepare($sql);

            $teslim_tarihi_db = !empty($teslim_tarihi) ? $teslim_tarihi : null;
            $sorgu->execute([$ad_soyad, $sirket_adi, $eposta, $telefon, $proje_adi, $teslim_tarihi_db, $durum]);

            header("Location: index.php?durum=eklendi");
            exit;
        } catch (PDOException $e) {
            $mesaj = "<div class='hata-mesaj'>Kayıt hatası: " . $e->getMessage() . "</div>";
        }
    } else {
        $mesaj = "<div class='hata-mesaj'>Lütfen zorunlu alanları (*) doldurun!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Müşteri | Berfica CRM</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <style>
        :root {
            --bg-renk: #f8fafc; --kart-bg: #ffffff; --text-koyu: #0f172a; --text-gri: #64748b;
            --mavi-ana: #0ea5e9; --border-renk: #e2e8f0; --hover-bg: #f1f5f9;
        }
        body.dark-mode {
            --bg-renk: #0f172a; --kart-bg: #1e293b; --text-koyu: #f8fafc; --text-gri: #94a3b8;
            --border-renk: #334155; --hover-bg: #334155;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; transition: background-color 0.3s, color 0.3s, border-color 0.3s; }
        body { background: var(--bg-renk); color: var(--text-koyu); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 40px 20px; }

        .form-kutusu { background: var(--kart-bg); border: 1px solid var(--border-renk); border-radius: 20px; padding: 40px; width: 100%; max-width: 700px; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05); animation: asagidanGel 0.5s ease-out forwards; }
        @keyframes asagidanGel { 0% { opacity: 0; transform: translateY(20px); } 100% { opacity: 1; transform: translateY(0); } }

        .baslik { font-size: 24px; font-weight: 800; color: var(--text-koyu); margin-bottom: 5px; display:flex; align-items:center; gap:10px;}
        .alt-baslik { color: var(--text-gri); font-size: 14px; margin-bottom: 30px; }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        @media (max-width: 600px) { .form-grid { grid-template-columns: 1fr; } }

        .input-grup label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--text-gri); font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;}
        input, select { width: 100%; padding: 15px; border-radius: 12px; border: 1px solid var(--border-renk); background: var(--bg-renk); color: var(--text-koyu); font-size: 14px; outline: none; transition: 0.3s; font-weight: 500; cursor: text;}
        input:focus, select:focus { border-color: var(--mavi-ana); background: var(--kart-bg); box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1); }
        .tam-genislik { grid-column: 1 / -1; }

        .buton-grup { display: flex; gap: 15px; margin-top: 30px; }
        .btn { flex: 1; padding: 15px; border-radius: 12px; border: none; font-weight: 700; cursor: pointer; transition: 0.3s; text-align: center; text-decoration: none; font-size: 15px; display: flex; align-items: center; justify-content: center; gap: 8px;}
        .btn-kaydet { background: var(--mavi-ana); color: white; }
        .btn-kaydet:hover { filter: brightness(0.9); transform: translateY(-2px); box-shadow: 0 8px 15px rgba(14, 165, 233, 0.2); }
        .btn-geri { background: transparent; color: var(--text-gri); border: 1px solid var(--border-renk); }
        .btn-geri:hover { background: var(--hover-bg); color: var(--text-koyu); }
        .hata-mesaj { background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; text-align: center; font-weight: 600; border: 1px solid rgba(239, 68, 68, 0.2); }

        /* 🎨 TAKVİM GÖRÜNÜMÜ DÜZELTİLDİ (Taşma Sorunu Çözüldü) 🎨 */
        .flatpickr-calendar { background: var(--kart-bg) !important; border: 1px solid var(--border-renk) !important; box-shadow: 0 10px 25px rgba(0,0,0,0.1) !important; border-radius: 12px !important;}
        .flatpickr-day { color: var(--text-koyu) !important; border-radius: 8px !important; }
        .flatpickr-day:hover, .flatpickr-day:focus { background: var(--hover-bg) !important; border-color: transparent !important; }
        .flatpickr-day.selected { background: var(--mavi-ana) !important; color: white !important; font-weight: bold !important; border: none !important; }
        .flatpickr-month, .flatpickr-current-month, .flatpickr-weekday { color: var(--text-koyu) !important; fill: var(--text-koyu) !important; }
        .flatpickr-prev-month svg, .flatpickr-next-month svg { fill: var(--text-koyu) !important; }
        .flatpickr-prev-month:hover svg, .flatpickr-next-month:hover svg { fill: var(--mavi-ana) !important; }
        .flatpickr-months .flatpickr-month { height: 40px !important; }
    </style>
</head>
<body>

<div class="form-kutusu">
    <div class="baslik"><i class="fa-solid fa-user-plus" style="color: var(--mavi-ana);"></i> Yeni Müşteri Ekle</div>
    <div class="alt-baslik">Sisteme yeni bir proje ve müşteri kaydı oluşturun.</div>

    <?= $mesaj ?>

    <form method="POST">
        <div class="form-grid">
            <div class="input-grup">
                <label>Yetkili Adı Soyadı *</label>
                <input type="text" name="ad_soyad" required autocomplete="off">
            </div>
            <div class="input-grup">
                <label>Şirket / Marka Adı</label>
                <input type="text" name="sirket_adi" autocomplete="off">
            </div>
            <div class="input-grup">
                <label>E-Posta Adresi</label>
                <input type="email" name="eposta" autocomplete="off">
            </div>
            <div class="input-grup">
                <label>Telefon Numarası</label>
                <input type="text" name="telefon" autocomplete="off">
            </div>
            <div class="input-grup tam-genislik">
                <label>Proje Adı veya Detayı</label>
                <input type="text" name="proje_adi" autocomplete="off">
            </div>
            <div class="input-grup">
                <label><i class="fa-regular fa-calendar-check" style="color: var(--mavi-ana);"></i> Hedef Teslim Tarihi</label>
                <input type="text" name="teslim_tarihi" id="akilliTakvim" placeholder="Tarih Seçmek İçin Tıklayın..." autocomplete="off">
            </div>
            <div class="input-grup">
                <label>Proje Durumu *</label>
                <select name="durum" required>
                    <option value="Yeni">Yeni Anlaşma</option>
                    <option value="Görüşülüyor">Görüşülüyor</option>
                    <option value="Başladı">Projeye Başlandı</option>
                    <option value="Bitti">Tamamlandı</option>
                    <option value="İptal">İptal Edildi</option>
                </select>
            </div>
        </div>

        <div class="buton-grup">
            <a href="index.php" class="btn btn-geri"><i class="fa-solid fa-arrow-left"></i> Vazgeç</a>
            <button type="submit" class="btn btn-kaydet"><i class="fa-solid fa-floppy-disk"></i> Sistemi Kaydet</button>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://npmcdn.com/flatpickr/dist/l10n/tr.js"></script>

<script>
    flatpickr("#akilliTakvim", {
        locale: "tr",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "d F Y",
        disableMobile: true
    });

    window.onload = function() {
        let kayitliTema = localStorage.getItem('berficaTema') || 'light';
        if (kayitliTema === 'dark') {
            document.body.classList.add('dark-mode');
        }
    };
</script>

</body>
</html>