<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



$hata = '';
$basari = '';

/**
 * kullanicilar tablosundaki ad/soyad kolonunu otomatik bulur.
 */
function adKolonunuBul(PDO $db): string
{
    $adaylar = ['ad_soyad', 'adsoyad', 'full_name', 'ad', 'name', 'kullanici_adi'];
    $stmt = $db->query('SHOW COLUMNS FROM kullanicilar');
    $kolonlar = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];

    foreach ($adaylar as $aday) {
        if (in_array($aday, $kolonlar, true)) {
            return $aday;
        }
    }

    return 'ad_soyad';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adSoyad = trim($_POST['ad_soyad'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $sifre   = $_POST['sifre'] ?? '';

    if ($adSoyad === '' || $email === '' || $sifre === '') {
        $hata = 'Lütfen tüm alanları doldurun.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hata = 'Geçerli bir e-posta adresi girin.';
    } else {
        try {
            $kontrol = $db->prepare('SELECT id FROM kullanicilar WHERE email = :email LIMIT 1');
            $kontrol->execute(['email' => $email]);

            if ($kontrol->fetch()) {
                $hata = 'Bu e-posta adresi zaten kayıtlı.';
            } else {
                $adKolonu  = adKolonunuBul($db);
                $sifreHash = password_hash($sifre, PASSWORD_DEFAULT);

                $sql = sprintf(
                    'INSERT INTO kullanicilar (%s, email, sifre) VALUES (:ad_soyad, :email, :sifre)',
                    $adKolonu
                );
                $ekle = $db->prepare($sql);
                $ekle->execute([
                    'ad_soyad' => $adSoyad,
                    'email'    => $email,
                    'sifre'    => $sifreHash,
                ]);

                $basari = 'Kayıt başarıyla tamamlandı.';
            }
        } catch (PDOException $e) {
            $hata = 'Kayıt sırasında hata oluştu: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kayıt Ol</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 24px;
      font-family: system-ui, -apple-system, sans-serif;
      background: #0f172a;
      color: #e2e8f0;
    }
    .card {
      width: 100%;
      max-width: 420px;
      background: #1e293b;
      border: 1px solid #334155;
      border-radius: 16px;
      padding: 28px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
    }
    h1 {
      margin: 0 0 20px;
      font-size: 1.5rem;
      text-align: center;
    }
    form {
      display: flex;
      flex-direction: column;
      gap: 14px;
    }
    .field {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }
    label {
      font-size: 0.9rem;
      color: #cbd5e1;
    }
    input {
      width: 100%;
      padding: 12px 14px;
      border-radius: 10px;
      border: 1px solid #475569;
      background: #0f172a;
      color: #f8fafc;
      font-size: 0.95rem;
      outline: none;
    }
    input:focus {
      border-color: #38bdf8;
    }
    button {
      margin-top: 6px;
      width: 100%;
      padding: 12px 16px;
      border: none;
      border-radius: 10px;
      background: #0284c7;
      color: #fff;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
    }
    button:hover {
      background: #0369a1;
    }
    .msg {
      padding: 12px 14px;
      border-radius: 10px;
      margin-bottom: 14px;
      font-size: 0.9rem;
    }
    .msg-error {
      background: rgba(185, 28, 28, 0.2);
      border: 1px solid #ef4444;
      color: #fecaca;
    }
    .msg-ok {
      background: rgba(21, 128, 61, 0.2);
      border: 1px solid #22c55e;
      color: #bbf7d0;
    }
  </style>
</head>
<body>
  <div class="card">
    <h1>Kayıt Ol</h1>

    <?php if ($hata !== ''): ?>
      <div class="msg msg-error"><?= htmlspecialchars($hata, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($basari !== ''): ?>
      <div class="msg msg-ok"><?= htmlspecialchars($basari, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] ?? '', ENT_QUOTES, 'UTF-8') ?>" />

      <div class="field">
        <label for="ad_soyad">Ad Soyad</label>
        <input id="ad_soyad" type="text" name="ad_soyad" required />
      </div>

      <div class="field">
        <label for="email">E-posta</label>
        <input id="email" type="email" name="email" required />
      </div>

      <div class="field">
        <label for="sifre">Şifre</label>
        <input id="sifre" type="password" name="sifre" required />
      </div>

      <button type="submit">Kaydol</button>
    </form>
  </div>
</body>
</html>