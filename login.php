<?php
session_start();
require_once 'db.php';

$hata = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $kadi = trim($_POST['kullanici_adi']);
    $sifre = trim($_POST['sifre']);

    // NOT: Veritabanındaki yönetici tablonun adının 'yoneticiler' olduğunu varsayıyorum.
    // Eğer farklıysa (örn: adminler) aşağıdaki sorguyu ona göre değiştir.
    // Eğer şifreleme (hash) kullanmıyorsan bu yapı çalışacaktır.
    try {
        $sorgu = $db->prepare("SELECT * FROM yoneticiler WHERE kullanici_adi = ? AND sifre = ?");
        $sorgu->execute([$kadi, $sifre]);
        $kullanici = $sorgu->fetch(PDO::FETCH_ASSOC);

        if ($kullanici) {
            $_SESSION['admin_kullanici_adi'] = $kullanici['kullanici_adi'];
            header("Location: index.php");
            exit;
        } else {
            $hata = "Kullanıcı adı veya şifre hatalı!";
        }
    } catch (PDOException $e) {
        $hata = "Veritabanı hatası: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş | Berfica CRM</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg-renk: #f8fafc; --kart-bg: #ffffff; --text-koyu: #0f172a; --text-gri: #64748b;
            --mavi-ana: #0ea5e9; --border-renk: #e2e8f0; --hover-bg: #f1f5f9;
        }
        body.dark-mode {
            --bg-renk: #0f172a; --kart-bg: #1e293b; --text-koyu: #f8fafc; --text-gri: #94a3b8;
            --border-renk: #334155; --hover-bg: #334155;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; transition: background-color 0.3s, color 0.3s; }
        body { background: var(--bg-renk); color: var(--text-koyu); min-height: 100vh; display: flex; align-items: center; justify-content: center; position: relative; }

        .tema-buton { position: absolute; top: 20px; right: 20px; background: var(--kart-bg); border: 1px solid var(--border-renk); width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--text-gri); cursor: pointer; font-size: 18px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .tema-buton:hover { color: var(--mavi-ana); }

        .login-kart { background: var(--kart-bg); padding: 40px; border-radius: 20px; width: 100%; max-width: 400px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); border: 1px solid var(--border-renk); text-align: center; animation: asagidanGel 0.5s ease-out; }
        @keyframes asagidanGel { 0% { opacity: 0; transform: translateY(20px); } 100% { opacity: 1; transform: translateY(0); } }

        .logo { font-size: 28px; font-weight: 800; color: var(--text-koyu); margin-bottom: 5px; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .logo i { color: var(--mavi-ana); }
        .alt-yazi { color: var(--text-gri); font-size: 14px; margin-bottom: 30px; }

        .input-grup { margin-bottom: 20px; text-align: left; }
        .input-grup label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--text-gri); font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; }
        input { width: 100%; padding: 15px; border-radius: 12px; border: 1px solid var(--border-renk); background: var(--bg-renk); color: var(--text-koyu); font-size: 15px; outline: none; transition: 0.3s; font-weight: 500; }
        input:focus { border-color: var(--mavi-ana); box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1); background: var(--kart-bg); }

        .btn-giris { width: 100%; padding: 15px; border-radius: 12px; border: none; background: var(--mavi-ana); color: white; font-weight: 700; font-size: 16px; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        .btn-giris:hover { filter: brightness(0.9); transform: translateY(-2px); box-shadow: 0 8px 15px rgba(14, 165, 233, 0.2); }

        .hata { background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 12px; border-radius: 10px; font-size: 13px; font-weight: 600; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2); }
    </style>
</head>
<body>

<div class="tema-buton" onclick="temaDegistir()"><i class="fa-solid fa-moon" id="temaIkon"></i></div>

<div class="login-kart">
    <div class="logo"><i class="fa-solid fa-layer-group"></i> Berfica CRM</div>
    <div class="alt-yazi">Yönetim Paneline Giriş Yapın</div>

    <?php if($hata): ?><div class="hata"><?= $hata ?></div><?php endif; ?>

    <form method="POST">
        <div class="input-grup">
            <label>Kullanıcı Adı</label>
            <input type="text" name="kullanici_adi" placeholder="Örn: admin" required>
        </div>
        <div class="input-grup">
            <label>Şifre</label>
            <input type="password" name="sifre" placeholder="••••••" required>
        </div>
        <button type="submit" class="btn-giris">Giriş Yap <i class="fa-solid fa-arrow-right" style="margin-left: 5px;"></i></button>
    </form>
</div>

<script>
    // Ortak Tema Mantığı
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
    window.onload = function() {
        let kayitliTema = localStorage.getItem('berficaTema') || 'light';
        temaAyarla(kayitliTema);
    };
</script>

</body>
</html>