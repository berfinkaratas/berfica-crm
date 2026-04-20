<?php
session_start();
require_once 'db.php';
/** @var PDO $db */

if (!isset($_SESSION['admin_kullanici_adi'])) {
    header("Location: login.php");
    exit;
}

$durum_filtresi = isset($_GET['durum']) ? $_GET['durum'] : '';

// Ana Sorgu Hazırlığı
$sorgu_metni = "SELECT * FROM musteriler WHERE 1=1";
$parametreler = [];

// Tıklanabilir Kart Filtreleri
if ($durum_filtresi === 'aktif') {
    $sorgu_metni .= " AND durum IN ('Görüşülüyor', 'Başladı')";
} elseif ($durum_filtresi === 'acil') {
    $sorgu_metni .= " AND durum NOT IN ('Bitti', 'İptal') AND teslim_tarihi IS NOT NULL AND DATEDIFF(day, GETDATE(), teslim_tarihi) <= 3";
}

// 🚀 Akıllı Sıralama Alanı 🚀
$sorgu_metni .= " ORDER BY ";
$sorgu_metni .= "CASE WHEN durum = 'Bitti' THEN 1 ELSE 0 END ASC, ";
$sorgu_metni .= "CASE WHEN durum = 'İptal' THEN 1 ELSE 0 END ASC, ";
$sorgu_metni .= "CASE WHEN teslim_tarihi IS NULL THEN 1 ELSE 0 END ASC, ";
$sorgu_metni .= "teslim_tarihi ASC, ";
$sorgu_metni .= "eklenme_tarihi DESC";

$sorgu = $db->prepare($sorgu_metni);
$sorgu->execute($parametreler);
$musteriler = $sorgu->fetchAll(PDO::FETCH_ASSOC);

// İSTATİSTİKLER
$toplam_musteri = $db->query("SELECT COUNT(id) FROM musteriler")->fetchColumn();
$aktif_proje = $db->query("SELECT COUNT(id) FROM musteriler WHERE durum IN ('Görüşülüyor', 'Başladı')")->fetchColumn();
$bitti_proje = $db->query("SELECT COUNT(id) FROM musteriler WHERE durum = 'Bitti'")->fetchColumn();

// Takvim Verileri
$takvim_verileri = [];
foreach($musteriler as $m) {
    $takvim_verileri[] = [
        'id' => $m['id'],
        'kayit' => date('Y-m-d', strtotime($m['eklenme_tarihi'])),
        'teslim' => $m['teslim_tarihi'] ? date('Y-m-d', strtotime($m['teslim_tarihi'])) : null,
        'durum' => $m['durum']
    ];
}
$takvim_json = json_encode($takvim_verileri);

// Acil Bildirimler
$acil_sorgu = $db->query("SELECT ad_soyad, proje_adi, DATEDIFF(day, GETDATE(), teslim_tarihi) as kalan_gun 
                     FROM musteriler WHERE durum NOT IN ('Bitti', 'İptal') AND teslim_tarihi IS NOT NULL AND DATEDIFF(day, GETDATE(), teslim_tarihi) <= 3");
$acil_projeler = $acil_sorgu->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Berfica CRM</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* AÇIK TEMA */
        :root {
            --bg-renk: #f8fafc; --kart-bg: #ffffff; --text-koyu: #0f172a; --text-gri: #64748b;
            --mavi-ana: #0ea5e9; --border-renk: #e2e8f0; --yesil: #22c55e; --kirmizi: #ef4444;
            --mor: #a855f7; --turkuaz: #14b8a6; --hover-bg: #f1f5f9;
        }

        /* KOYU TEMA */
        body.dark-mode {
            --bg-renk: #0f172a; --kart-bg: #1e293b; --text-koyu: #f8fafc; --text-gri: #94a3b8;
            --border-renk: #334155; --hover-bg: #334155;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; transition: background-color 0.3s, color 0.3s; }
        body { background: var(--bg-renk); color: var(--text-koyu); min-height: 100vh; padding: 15px 25px; overflow-x: hidden; }

        .navbar { background: var(--kart-bg); border-radius: 12px; padding: 10px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.02); margin-bottom: 20px; position: relative; z-index: 50; border: 1px solid var(--border-renk); }
        .logo { font-size: 22px; font-weight: 800; color: var(--text-koyu); text-decoration: none; display: flex; align-items: center; gap: 8px; width: 200px; }
        .logo i { color: var(--mavi-ana); }

        /* 🚀 YENİ: CANLI ARAMA ÇUBUĞU 🚀 */
        .canli-arama { display: flex; align-items: center; background: var(--hover-bg); border-radius: 20px; padding: 8px 18px; width: 400px; border: 1px solid transparent; transition: 0.3s; }
        .canli-arama:focus-within { border-color: var(--mavi-ana); background: var(--kart-bg); box-shadow: 0 0 0 3px rgba(14,165,233,0.1); }
        .canli-arama i { color: var(--text-gri); font-size: 14px; margin-right: 10px; }
        .canli-arama input { border: none; background: transparent; outline: none; width: 100%; color: var(--text-koyu); font-size: 14px; font-weight: 500; }
        .canli-arama input::placeholder { color: var(--text-gri); opacity: 0.7; }

        .sag-menu { display: flex; align-items: center; gap: 5px; width: 200px; justify-content: flex-end;}
        .kullanici-isim { font-weight: 600; color: var(--text-gri); font-size: 14px; margin-right: 10px; }
        .ayrac { width: 1px; height: 24px; background: var(--border-renk); margin: 0 10px; }

        .ikon-kutu, .cikis-btn { position: relative; cursor: pointer; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px; background: transparent; color: var(--text-gri); transition: all 0.2s; text-decoration: none; }
        .ikon-kutu:hover { background: var(--hover-bg); color: var(--mavi-ana); }
        .cikis-btn { color: #ef4444; } .cikis-btn:hover { background: #fee2e2; color: #dc2626; }

        .bildirim-rozet { position: absolute; top: 0px; right: 0px; background: #ef4444; color: white; font-size: 10px; font-weight: 800; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid var(--kart-bg);}
        .bildirim-dropdown { position: absolute; top: 60px; right: 20px; width: 300px; background: var(--kart-bg); border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border: 1px solid var(--border-renk); display: none; flex-direction: column; z-index: 100; }
        .bildirim-satiri { padding: 12px; border-bottom: 1px solid var(--border-renk); font-size: 12px; color: var(--text-gri); }

        .stat-serit { display: flex; gap: 15px; margin-bottom: 20px; }
        .stat-kutu { flex: 1; background: var(--kart-bg); border-radius: 12px; padding: 15px; display: flex; align-items: center; gap: 15px; border: 1px solid var(--border-renk); box-shadow: 0 2px 4px rgba(0,0,0,0.02); cursor: pointer; transition: transform 0.2s, box-shadow 0.2s; }
        .stat-kutu:hover { transform: translateY(-4px); box-shadow: 0 10px 15px rgba(0,0,0,0.05); border-color: var(--mavi-ana); }
        .stat-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
        .stat-info h3 { font-size: 20px; font-weight: 800; margin-bottom: 2px; }
        .stat-info p { font-size: 12px; font-weight: 600; color: var(--text-gri); }
        .icon-mavi { background: rgba(14, 165, 233, 0.1); color: var(--mavi-ana); } .icon-mor { background: rgba(168, 85, 247, 0.1); color: var(--mor); } .icon-kirmizi { background: rgba(239, 68, 68, 0.1); color: var(--kirmizi); }

        .ana-izgara { display: flex; gap: 20px; align-items: flex-start; }

        .takvim-panel { width: 320px; background: var(--kart-bg); border-radius: 16px; padding: 20px; border: 1px solid var(--border-renk); box-shadow: 0 4px 6px rgba(0,0,0,0.02); flex-shrink: 0; position: sticky; top: 20px; align-self: start; }
        .takvim-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; font-weight: 700; color: var(--text-koyu); }
        .takvim-ok { cursor: pointer; padding: 5px 10px; background: var(--hover-bg); border-radius: 6px; color: var(--text-gri); }
        #takvimBaslik { cursor: pointer; padding: 5px 10px; border-radius: 6px; }

        .takvim-gunler-baslik { display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; font-size: 11px; font-weight: 800; color: var(--text-gri); margin-bottom: 10px; }
        .takvim-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; text-align: center; }
        .takvim-hucre { height: 40px; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: 13px; font-weight: 600; border-radius: 8px; cursor: pointer; border: 1px solid transparent; background: var(--hover-bg); color: var(--text-koyu);}
        .takvim-hucre:hover { border-color: var(--mavi-ana); }
        .takvim-hucre.aktif-secim { background: var(--mavi-ana); color: white; border-color: var(--mavi-ana); }
        .takvim-hucre.bos { background: transparent; cursor: default; border: none; }

        .aylar-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; text-align: center; margin-top: 20px;}
        .ay-hucre { padding: 15px 5px; background: var(--hover-bg); border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; border: 1px solid transparent; color: var(--text-koyu);}

        .nokta-alan { display: flex; gap: 3px; margin-top: 2px; height: 6px; }
        .nokta { width: 6px; height: 6px; border-radius: 50%; }
        .nokta-k { background: var(--yesil); } .nokta-t { background: var(--kirmizi); } .nokta-m { background: var(--mor); } .nokta-b { background: var(--turkuaz); }

        .takvim-lejant { margin-top: 20px; font-size: 11px; font-weight: 600; color: var(--text-gri); display: flex; flex-direction: column; gap: 8px; padding-top: 15px; border-top: 1px solid var(--border-renk); }
        .lejant-satir { display: flex; align-items: center; gap: 6px; }

        .tablo-panel { flex: 1; background: var(--kart-bg); border-radius: 16px; padding: 20px; border: 1px solid var(--border-renk); box-shadow: 0 4px 6px rgba(0,0,0,0.02); overflow-x: auto; }

        /* Aksiyon Bar sadeleşti (Arama burdan kalktı) */
        .aksiyon-bar { display: flex; justify-content: space-between; margin-bottom: 15px; align-items: center; padding-bottom: 15px; border-bottom: 1px solid var(--border-renk); }
        .btn-mavi { background: var(--mavi-ana); color: white; padding: 10px 20px; border-radius: 10px; border: none; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 13px; display: inline-flex; align-items: center; gap: 5px;}

        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 12px 15px; color: var(--text-gri); font-size: 12px; text-transform: uppercase; border-bottom: 2px solid var(--border-renk); }
        td { padding: 12px 15px; border-bottom: 1px solid var(--border-renk); font-size: 14px; }

        .musteri-satiri { cursor: pointer; transition: all 0.2s; position: relative; }
        .musteri-satiri:hover { transform: scale(1.01); background: var(--hover-bg); box-shadow: 0 4px 10px rgba(0,0,0,0.05); z-index: 10; border-radius: 10px; }

        .avatar { width: 35px; height: 35px; border-radius: 50%; background: var(--hover-bg); color: var(--text-gri); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 12px; }
        .rozet { padding: 5px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
        .rozet-yeni { background: rgba(14, 165, 233, 0.1); color: var(--mavi-ana); } .rozet-gorusuluyor { background: rgba(245, 158, 11, 0.1); color: #d97706; } .rozet-basladi { background: rgba(168, 85, 247, 0.1); color: var(--mor); } .rozet-bitti { background: rgba(20, 184, 166, 0.1); color: var(--turkuaz); } .rozet-iptal { background: rgba(239, 68, 68, 0.1); color: var(--kirmizi); }
        .islem-btn { color: var(--text-gri); text-decoration: none; padding: 6px 10px; border-radius: 6px; background: var(--bg-renk); margin-left: 5px; font-size: 12px; transition: 0.2s; border: 1px solid var(--border-renk);}
        .islem-btn:hover { color: var(--mavi-ana); border-color: var(--mavi-ana);}

        .vurgu-kayit { background-color: rgba(34, 197, 94, 0.1) !important; border-left: 3px solid var(--yesil) !important; }
        .vurgu-teslim { background-color: rgba(239, 68, 68, 0.1) !important; border-left: 3px solid var(--kirmizi) !important; }
        .vurgu-ikisi { background-color: rgba(168, 85, 247, 0.1) !important; border-left: 3px solid var(--mor) !important; }
        .vurgu-bitti { background-color: rgba(20, 184, 166, 0.1) !important; border-left: 3px solid var(--turkuaz) !important; }
        .gizle { display: none !important; }

        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1000; justify-content: center; align-items: center; backdrop-filter: blur(4px); }
        .modal-icerik { background: var(--kart-bg); width: 100%; max-width: 500px; padding: 30px; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.2); position: relative; animation: asagidanGel 0.3s ease-out; border: 1px solid var(--border-renk); }
        .modal-kapat { position: absolute; top: 20px; right: 20px; cursor: pointer; font-size: 20px; color: var(--text-gri); transition: 0.2s;}
        .modal-kapat:hover { color: var(--kirmizi); }
        .detay-satir { margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid var(--border-renk); }
        .detay-baslik { font-size: 11px; font-weight: 800; color: var(--text-gri); text-transform: uppercase; margin-bottom: 5px; }
        .detay-deger { font-size: 15px; font-weight: 600; color: var(--text-koyu); }

        @keyframes asagidanGel { 0% { opacity: 0; transform: translateY(20px); } 100% { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="logo"><i class="fa-solid fa-layer-group"></i> Berfica CRM</a>

    <div class="canli-arama">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="aramaKutusu" placeholder="Müşteri, şirket, proje veya tarih ara..." oninput="canliArama(this.value)">
    </div>

    <div class="sag-menu">
        <span class="kullanici-isim">Merhaba, <?= htmlspecialchars($_SESSION['admin_kullanici_adi'] ?? 'Admin') ?> 👋</span>
        <div class="ayrac"></div>
        <div class="ikon-kutu" onclick="temaDegistir()" title="Temayı Değiştir">
            <i class="fa-solid fa-moon" id="temaIkon"></i>
        </div>
        <div class="ikon-kutu" onclick="bildirimGoster()">
            <i class="fa-solid fa-bell"></i>
            <?php if(count($acil_projeler) > 0): ?><span class="bildirim-rozet" id="bildirimRozet"><?= count($acil_projeler) ?></span><?php endif; ?>
        </div>
        <a href="logout.php" class="cikis-btn" title="Çıkış Yap"><i class="fa-solid fa-power-off"></i></a>
    </div>

    <div class="bildirim-dropdown" id="bildirimDropdown">
        <div style="padding: 12px; font-weight: 700; border-bottom: 1px solid var(--border-renk); color:var(--text-koyu);">Yaklaşan Teslimatlar</div>
        <?php foreach($acil_projeler as $acil): ?>
            <div class="bildirim-satiri"><strong><?= htmlspecialchars($acil['ad_soyad']) ?></strong> (<?= htmlspecialchars($acil['proje_adi']) ?>) <br><span style="color: var(--kirmizi); font-weight:bold;"><?= $acil['kalan_gun'] <= 0 ? "Süresi Doldu/Bugün!" : $acil['kalan_gun']." Gün Kaldı" ?></span></div>
        <?php endforeach; ?>
    </div>
</nav>

<div class="stat-serit">
    <div class="stat-kutu" onclick="window.location.href='index.php?durum=hepsi'">
        <div class="stat-icon icon-mavi"><i class="fa-solid fa-users"></i></div>
        <div class="stat-info"><h3 style="color:var(--text-koyu);"><?= $toplam_musteri ?></h3><p>Tüm Müşteriler</p></div>
    </div>
    <div class="stat-kutu" onclick="window.location.href='index.php?durum=aktif'">
        <div class="stat-icon icon-mor"><i class="fa-solid fa-rocket"></i></div>
        <div class="stat-info"><h3 style="color:var(--text-koyu);"><?= $aktif_proje ?></h3><p>Aktif Projeler</p></div>
    </div>
    <div class="stat-kutu" onclick="window.location.href='index.php?durum=acil'">
        <div class="stat-icon icon-kirmizi"><i class="fa-solid fa-fire"></i></div>
        <div class="stat-info"><h3 style="color:var(--text-koyu);"><?= count($acil_projeler) ?></h3><p>Acil Teslimatlar</p></div>
    </div>
</div>

<div class="ana-izgara">
    <div class="takvim-panel">
        <div class="takvim-header">
            <span class="takvim-ok" onclick="okYonlendir(-1)"><i class="fa-solid fa-chevron-left"></i></span>
            <span id="takvimBaslik" onclick="modDegistir()" title="Ay seçmek için tıklayın">Nisan 2026</span>
            <span class="takvim-ok" onclick="okYonlendir(1)"><i class="fa-solid fa-chevron-right"></i></span>
        </div>
        <div id="gunlerGorunumu">
            <div class="takvim-gunler-baslik">
                <div>Pt</div><div>Sa</div><div>Ça</div><div>Pe</div><div>Cu</div><div>Ct</div><div>Pz</div>
            </div>
            <div class="takvim-grid" id="takvimGrid"></div>
        </div>
        <div id="aylarGorunumu" style="display:none;">
            <div class="aylar-grid" id="ayGrid"></div>
        </div>
        <div class="takvim-lejant">
            <div class="lejant-satir"><div class="nokta nokta-k"></div> Kayıt / Başlangıç Tarihi</div>
            <div class="lejant-satir"><div class="nokta nokta-t"></div> Teslim Edilecekler</div>
            <div class="lejant-satir"><div class="nokta nokta-b"></div> Tamamlanan Teslimatlar</div>
        </div>
        <button onclick="window.location.href='index.php'" style="width:100%; margin-top:15px; padding:8px; border-radius:8px; border:1px solid var(--border-renk); background:var(--bg-renk); cursor:pointer; font-weight:600; color:var(--text-gri); font-size:12px; transition:0.2s;">Tüm Listeyi Göster</button>
    </div>

    <div class="tablo-panel">
        <div class="aksiyon-bar">
            <div style="font-weight: 700; color: var(--text-koyu); display: flex; align-items: center; gap: 8px; font-size: 16px;">
                <i class="fa-solid fa-folder-open" style="color: var(--mavi-ana);"></i> Portföy
                <span id="filtreBilgi" style="font-size:12px; color:var(--text-gri); font-weight:500;">
                    <?php if($durum_filtresi=='aktif') echo "(Aktif Projeler)"; elseif($durum_filtresi=='acil') echo "(Acil Durumlar)"; ?>
                </span>
            </div>
            <a href="musteri_ekle.php" class="btn-mavi"><i class="fa-solid fa-plus"></i> Yeni Ekle</a>
        </div>

        <table>
            <thead>
            <tr>
                <th>Müşteri</th>
                <th>İletişim & Proje</th>
                <th>Tarih (Kayıt - Teslim)</th>
                <th>Durum</th>
                <th>İşlem</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach($musteriler as $musteri): ?>
                <?php
                $isim = explode(" ", trim($musteri['ad_soyad']));
                $bas = mb_substr($isim[0], 0, 1, 'UTF-8');
                if(count($isim)>1) { $bas .= mb_substr(end($isim), 0, 1, 'UTF-8'); }

                $k_tarih = date("Y-m-d", strtotime($musteri['eklenme_tarihi']));
                $t_tarih = $musteri['teslim_tarihi'] ? date("Y-m-d", strtotime($musteri['teslim_tarihi'])) : '';
                $t_tarih_tr = $musteri['teslim_tarihi'] ? date("d.m.Y", strtotime($musteri['teslim_tarihi'])) : 'Belirtilmedi';
                ?>
                <tr class="musteri-satiri"
                    data-kayit="<?= $k_tarih ?>"
                    data-teslim="<?= $t_tarih ?>"
                    data-durum="<?= $musteri['durum'] ?>"
                    onclick="detayGoster('<?= htmlspecialchars(addslashes($musteri['ad_soyad'])) ?>', '<?= htmlspecialchars(addslashes($musteri['sirket_adi'] ?? '-')) ?>', '<?= htmlspecialchars(addslashes($musteri['telefon'] ?? '-')) ?>', '<?= htmlspecialchars(addslashes($musteri['eposta'] ?? '-')) ?>', '<?= htmlspecialchars(addslashes($musteri['proje_adi'] ?? '-')) ?>', '<?= date("d.m.Y", strtotime($musteri['eklenme_tarihi'])) ?>', '<?= $t_tarih_tr ?>', '<?= $musteri['durum'] ?>')">

                    <td>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div class="avatar"><?= mb_strtoupper($bas, 'UTF-8') ?></div>
                            <div><strong style="color:var(--text-koyu);"><?= htmlspecialchars($musteri['ad_soyad']) ?></strong><br><span style="font-size: 11px; color:var(--text-gri);"><?= htmlspecialchars($musteri['sirket_adi'] ?? 'Bireysel') ?></span></div>
                        </div>
                    </td>
                    <td>
                        <strong style="color:var(--text-koyu);"><?= htmlspecialchars($musteri['proje_adi'] ?? '-') ?></strong><br>
                        <span style="font-size: 11px; color:var(--text-gri);"><?= htmlspecialchars($musteri['telefon'] ?? '') ?></span>
                    </td>
                    <td>
                        <span style="color: var(--yesil); font-weight:600; font-size:12px;"><i class="fa-solid fa-play"></i> <?= date("d.m.Y", strtotime($musteri['eklenme_tarihi'])) ?></span><br>
                        <span style="color: <?= $musteri['durum']=='Bitti' ? 'var(--turkuaz)' : 'var(--kirmizi)' ?>; font-weight:600; font-size:12px;"><i class="fa-solid fa-flag-checkered"></i> <?= $t_tarih_tr ?></span>
                    </td>
                    <td>
                        <?php
                        $renk = "rozet-yeni";
                        if($musteri['durum'] == 'Görüşülüyor') $renk = "rozet-gorusuluyor";
                        if($musteri['durum'] == 'Başladı') $renk = "rozet-basladi";
                        if($musteri['durum'] == 'Bitti') $renk = "rozet-bitti";
                        if($musteri['durum'] == 'İptal') $renk = "rozet-iptal";
                        ?>
                        <span class="rozet <?= $renk ?>"><?= htmlspecialchars($musteri['durum']) ?></span>
                    </td>
                    <td>
                        <a href="musteri_detay.php?id=<?= $musteri['id'] ?>" class="islem-btn" title="Detaylı İncele" onclick="event.stopPropagation();" style="color: var(--mavi-ana);"><i class="fa-solid fa-eye"></i></a>
                        <a href="musteri_duzenle.php?id=<?= $musteri['id'] ?>" class="islem-btn" onclick="event.stopPropagation();"><i class="fa-solid fa-pen"></i></a>
                        <a href="musteri_sil.php?id=<?= $musteri['id'] ?>" class="islem-btn" onclick="event.stopPropagation(); return confirm('Emin misin?');" style="color:var(--kirmizi);"><i class="fa-solid fa-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="detayModal">
    <div class="modal-icerik">
        <div class="modal-kapat" onclick="detayGizle()"><i class="fa-solid fa-xmark"></i></div>
        <h2 style="color: var(--mavi-ana); margin-bottom: 20px; font-weight: 800;"><i class="fa-solid fa-address-card"></i> Müşteri Dosyası</h2>
        <div class="detay-satir">
            <div class="detay-baslik">Ad Soyad / Şirket</div>
            <div class="detay-deger"><span id="m_ad"></span> <span style="color:var(--text-gri); font-weight:500;">(<span id="m_sirket"></span>)</span></div>
        </div>
        <div class="detay-satir">
            <div class="detay-baslik">İletişim Bilgileri</div>
            <div class="detay-deger"><i class="fa-solid fa-phone" style="font-size:12px; color:var(--text-gri);"></i> <span id="m_tel"></span> &nbsp;|&nbsp; <i class="fa-solid fa-envelope" style="font-size:12px; color:var(--text-gri);"></i> <span id="m_mail"></span></div>
        </div>
        <div class="detay-satir">
            <div class="detay-baslik">Proje Detayı</div>
            <div class="detay-deger" id="m_proje"></div>
        </div>
        <div class="detay-satir" style="border:none; margin-bottom:0; padding-bottom:0;">
            <div class="detay-baslik">Tarihsel Süreç</div>
            <div class="detay-deger">
                Başlangıç: <span style="color:var(--yesil);" id="m_kayit"></span> <br>
                Hedef Teslim: <span style="color:var(--kirmizi);" id="m_teslim"></span> <br><br>
                Durum: <span id="m_durum" style="background:var(--bg-renk); padding:5px 10px; border-radius:8px; font-size:13px; border:1px solid var(--border-renk);"></span>
            </div>
        </div>
    </div>
</div>

<script>
    function temaAyarla(tema) {
        if (tema === 'dark') {
            document.body.classList.add('dark-mode');
            document.getElementById('temaIkon').classList.replace('fa-moon', 'fa-sun');
        } else {
            document.body.classList.remove('dark-mode');
            document.getElementById('temaIkon').classList.replace('fa-sun', 'fa-moon');
        }
    }

    function temaDegistir() {
        let yeniTema = document.body.classList.contains('dark-mode') ? 'light' : 'dark';
        localStorage.setItem('berficaTema', yeniTema);
        temaAyarla(yeniTema);
    }

    // 🚀 YENİ NESİL CANLI ARAMA MOTORU 🚀
    function canliArama(metin) {
        let aranan = metin.toLowerCase();
        let satirlar = document.querySelectorAll('.musteri-satiri');

        // Arama yapıldığında takvim seçimini (eğer varsa) kaldır ki kafa karışmasın
        if(aranan.length > 0) {
            document.querySelectorAll('.takvim-hucre').forEach(h => h.classList.remove('aktif-secim'));
            document.getElementById('filtreBilgi').innerText = "(Canlı Arama...)";
        } else {
            document.getElementById('filtreBilgi').innerText = "";
        }

        satirlar.forEach(satir => {
            // Takvimden gelen eski vurgu renklerini temizle
            satir.classList.remove('vurgu-kayit', 'vurgu-teslim', 'vurgu-ikisi', 'vurgu-bitti');

            // Satırın içindeki tüm metinleri oku (isim, proje, tarih hepsi dahil)
            let icerik = satir.innerText.toLowerCase();

            // Eğer yazılan harfler satırda varsa göster, yoksa gizle
            if(icerik.includes(aranan)) {
                satir.classList.remove('gizle');
            } else {
                satir.classList.add('gizle');
            }
        });
    }

    const veriler = <?= $takvim_json ?>;
    let suAnkiTarih = new Date();
    let takvimModu = 'gunler';
    const ayAdlari = ["Ocak", "Şubat", "Mart", "Nisan", "Mayıs", "Haziran", "Temmuz", "Ağustos", "Eylül", "Ekim", "Kasım", "Aralık"];

    function okYonlendir(yon) {
        if (takvimModu === 'gunler') { suAnkiTarih.setMonth(suAnkiTarih.getMonth() + yon); takvimOlustur(); }
        else { suAnkiTarih.setFullYear(suAnkiTarih.getFullYear() + yon); aySeçiciOlustur(); }
    }

    function modDegistir() {
        if (takvimModu === 'gunler') {
            takvimModu = 'aylar';
            document.getElementById("gunlerGorunumu").style.display = "none";
            document.getElementById("aylarGorunumu").style.display = "block";
            aySeçiciOlustur();
        } else {
            takvimModu = 'gunler';
            document.getElementById("aylarGorunumu").style.display = "none";
            document.getElementById("gunlerGorunumu").style.display = "block";
            takvimOlustur();
        }
    }

    function takvimOlustur() {
        const yil = suAnkiTarih.getFullYear();
        const ay = suAnkiTarih.getMonth();
        document.getElementById("takvimBaslik").innerText = ayAdlari[ay] + " " + yil;

        const ilkGun = new Date(yil, ay, 1).getDay();
        const ilkGunDuzeltme = ilkGun === 0 ? 6 : ilkGun - 1;
        const ayinGunuSayisi = new Date(yil, ay + 1, 0).getDate();

        const grid = document.getElementById("takvimGrid");
        grid.innerHTML = "";

        for (let i = 0; i < ilkGunDuzeltme; i++) grid.innerHTML += `<div class="takvim-hucre bos"></div>`;

        for (let gun = 1; gun <= ayinGunuSayisi; gun++) {
            let strAy = (ay + 1).toString().padStart(2, '0');
            let strGun = gun.toString().padStart(2, '0');
            let tamTarih = `${yil}-${strAy}-${strGun}`;

            let kayitVar = false; let teslimVar = false; let projeBitti = false;
            veriler.forEach(v => {
                if (v.kayit === tamTarih) kayitVar = true;
                if (v.teslim === tamTarih) {
                    teslimVar = true;
                    if(v.durum === 'Bitti') projeBitti = true;
                }
            });

            let noktaHtml = `<div class="nokta-alan"></div>`;
            if (kayitVar && teslimVar && projeBitti) noktaHtml = `<div class="nokta-alan"><div class="nokta nokta-k"></div><div class="nokta nokta-b"></div></div>`;
            else if (kayitVar && teslimVar) noktaHtml = `<div class="nokta-alan"><div class="nokta nokta-m"></div></div>`;
            else if (teslimVar && projeBitti) noktaHtml = `<div class="nokta-alan"><div class="nokta nokta-b"></div></div>`;
            else if (teslimVar) noktaHtml = `<div class="nokta-alan"><div class="nokta nokta-t"></div></div>`;
            else if (kayitVar) noktaHtml = `<div class="nokta-alan"><div class="nokta nokta-k"></div></div>`;

            grid.innerHTML += `<div class="takvim-hucre" onclick="tariheGoreFiltrele('${tamTarih}', this)">${gun}${noktaHtml}</div>`;
        }
    }

    function aySeçiciOlustur() {
        const yil = suAnkiTarih.getFullYear();
        document.getElementById("takvimBaslik").innerText = yil + " (Yıl Seçimi)";
        const ayGrid = document.getElementById("ayGrid");
        ayGrid.innerHTML = "";
        ayAdlari.forEach((ayIsmi, index) => {
            let aktifSinifi = (index === suAnkiTarih.getMonth()) ? "aktif-ay" : "";
            ayGrid.innerHTML += `<div class="ay-hucre ${aktifSinifi}" onclick="aySec(${index})">${ayIsmi}</div>`;
        });
    }

    function aySec(ayIndex) { suAnkiTarih.setMonth(ayIndex); modDegistir(); }

    function tariheGoreFiltrele(secilenTarih, hucreElementi) {
        // Canlı arama kutusunu temizle
        document.getElementById('aramaKutusu').value = '';

        document.querySelectorAll('.takvim-hucre').forEach(h => h.classList.remove('aktif-secim'));
        hucreElementi.classList.add('aktif-secim');

        let trTarih = secilenTarih.split('-').reverse().join('.');
        document.getElementById('filtreBilgi').innerText = "(Tarih: " + trTarih + ")";

        document.querySelectorAll('.musteri-satiri').forEach(satir => {
            satir.classList.remove('vurgu-kayit', 'vurgu-teslim', 'vurgu-ikisi', 'vurgu-bitti', 'gizle');
            let kayit = satir.getAttribute('data-kayit');
            let teslim = satir.getAttribute('data-teslim');
            let durum = satir.getAttribute('data-durum');

            if (kayit === secilenTarih && teslim === secilenTarih) satir.classList.add('vurgu-ikisi');
            else if (teslim === secilenTarih && durum === 'Bitti') satir.classList.add('vurgu-bitti');
            else if (kayit === secilenTarih) satir.classList.add('vurgu-kayit');
            else if (teslim === secilenTarih) satir.classList.add('vurgu-teslim');
            else satir.classList.add('gizle');
        });
    }

    function detayGoster(ad, sirket, tel, mail, proje, kayit, teslim, durum) {
        document.getElementById('m_ad').innerText = ad;
        document.getElementById('m_sirket').innerText = sirket;
        document.getElementById('m_tel').innerText = tel;
        document.getElementById('m_mail').innerText = mail;
        document.getElementById('m_proje').innerText = proje;
        document.getElementById('m_kayit').innerText = kayit;
        document.getElementById('m_teslim').innerText = teslim;
        document.getElementById('m_durum').innerText = durum;

        document.getElementById('detayModal').style.display = 'flex';
    }

    function detayGizle() { document.getElementById('detayModal').style.display = 'none'; }
    window.onclick = function(event) { if (event.target == document.getElementById('detayModal')) { detayGizle(); } }

    function bildirimGoster() {
        let dp = document.getElementById('bildirimDropdown');
        dp.style.display = (dp.style.display === 'flex') ? 'none' : 'flex';
        let rz = document.getElementById('bildirimRozet'); if(rz) rz.style.display = 'none';
        sessionStorage.setItem('bildirimOkundu', 'evet');
    }

    window.onload = function() {
        let kayitliTema = localStorage.getItem('berficaTema') || 'light';
        temaAyarla(kayitliTema);

        if(sessionStorage.getItem('bildirimOkundu') === 'evet') {
            let rz = document.getElementById('bildirimRozet'); if(rz) rz.style.display = 'none';
        }
        takvimOlustur();
    };
</script>

</body>
</html>