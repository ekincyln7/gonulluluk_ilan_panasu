<?php
require "includes/header.php";
require_once "includes/yardimci.php";
require_once "config/mail.php";

$tr = ($dil === "tr");
$id = (int)($_GET["id"] ?? 0);

$sorgu = $db->prepare("SELECT i.*, k.ad, k.email FROM ilanlar i JOIN kullanicilar k ON k.id = i.kullanici_id WHERE i.id = ?");
$sorgu->execute([$id]);
$i = $sorgu->fetch(PDO::FETCH_ASSOC);

if (!$i) {
    echo "<div class='alert alert-warning'>" . t("bulunamadi") . "</div>";
    require "includes/footer.php";
    exit;
}

$giris    = isset($_SESSION["kullanici_id"]);
$sahibi   = $giris && $_SESSION["kullanici_id"] == $i["kullanici_id"];
$yonetici = $giris && $_SESSION["rol"] === "admin";

$say = $db->prepare("SELECT COUNT(*) FROM basvurular WHERE ilan_id = ?");
$say->execute([$id]);
$basvuru_sayisi = (int)$say->fetchColumn();

$basvurdum = false;
if ($giris) {
    $k = $db->prepare("SELECT id FROM basvurular WHERE ilan_id = ? AND kullanici_id = ?");
    $k->execute([$id, $_SESSION["kullanici_id"]]);
    $basvurdum = (bool)$k->fetch();
}

$kalan     = kalan_gun($i["etkinlik_tarihi"]);
$gecti     = ($kalan !== null && $kalan < 0);
$kontenjan = $i["kontenjan"] ? (int)$i["kontenjan"] : null;
$dolu      = ($kontenjan !== null && $basvuru_sayisi >= $kontenjan);

$mesaj = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $giris && !$sahibi) {
    if ($gecti) {
        $mesaj = "<div class='alert alert-warning'>" . ($tr ? "Bu etkinlik sona erdi." : "This event has ended.") . "</div>";
    } elseif ($basvurdum) {
        $mesaj = "<div class='alert alert-warning'>" . t("zaten_basvurdun") . "</div>";
    } elseif ($dolu) {
        $mesaj = "<div class='alert alert-warning'>" . ($tr ? "Kontenjan doldu." : "The quota is full.") . "</div>";
    } else {
        $not = trim($_POST["mesaj"]);
        $ekle = $db->prepare("INSERT INTO basvurular (ilan_id, kullanici_id, mesaj) VALUES (?, ?, ?)");
        $ekle->execute([$id, $_SESSION["kullanici_id"], $not]);

        $konu = "Yeni başvuru: " . $i["baslik"];
        $icerik = $_SESSION["ad"] . " ilanına başvurdu.\n\nİlan: " . $i["baslik"] . "\nMesaj: " . ($not !== "" ? $not : "(mesaj yok)");
        mail_gonder($i["email"], $konu, $icerik);

        $basvurdum = true;
        $basvuru_sayisi++;
        $dolu = ($kontenjan !== null && $basvuru_sayisi >= $kontenjan);
        $mesaj = "<div class='alert alert-success'>" . t("basvuru_alindi") . "</div>";
    }
}

// İlan sahibi ve admin başvuranları görür
$basvuranlar = [];
if ($sahibi || $yonetici) {
    $b = $db->prepare("SELECT b.mesaj, b.tarih, k.ad, k.email FROM basvurular b JOIN kullanicilar k ON k.id = b.kullanici_id WHERE b.ilan_id = ? ORDER BY b.id DESC");
    $b->execute([$id]);
    $basvuranlar = $b->fetchAll(PDO::FETCH_ASSOC);
}

// Benzer ilanlar
$bz = $db->prepare("SELECT id, baslik, sehir, resim FROM ilanlar WHERE kategori = ? AND id <> ? ORDER BY id DESC LIMIT 3");
$bz->execute([$i["kategori"], $id]);
$benzer = $bz->fetchAll(PDO::FETCH_ASSOC);

$ilan_link = "http://" . $_SERVER["HTTP_HOST"] . "/gonullu/ilan.php?id=" . $i["id"];
$wa_metin  = t("wa_baslik") . ": " . $i["baslik"] . "\n" . $i["sehir"] . "\n" . t("wa_detay") . ": " . $ilan_link;
$wa_link   = "https://wa.me/?text=" . urlencode($wa_metin);

$parcalar   = preg_split('/[\/,]/', (string)$i["sehir"]);
$hava_sehir = trim($parcalar[0]);
$yuzde      = ($kontenjan !== null) ? min(100, (int)round($basvuru_sayisi / $kontenjan * 100)) : 0;
?>
<style>
@media print {
  .navbar, footer, .no-print, form, iframe, hr { display: none !important; }
  body { background: #fff; }
}
.bilgi-satir { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee; }
.bilgi-satir:last-child { border-bottom: 0; }
</style>

<nav aria-label="breadcrumb" class="no-print">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php"><?= $tr ? "Ana Sayfa" : "Home" ?></a></li>
    <li class="breadcrumb-item"><a href="index.php?kategori=<?= urlencode($i["kategori"]) ?>#ilanlar"><?= htmlspecialchars($i["kategori"]) ?></a></li>
    <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($i["baslik"]) ?></li>
  </ol>
</nav>

<?= $mesaj ?>

<div class="row g-4">
  <div class="col-lg-8">
    <?php if (!empty($i["resim"]) && file_exists("uploads/" . $i["resim"])) { ?>
      <img src="uploads/<?= htmlspecialchars($i["resim"]) ?>" class="rounded mb-3" style="width:100%;max-height:420px;object-fit:cover;" alt="">
    <?php } ?>

    <span class="badge bg-success"><?= htmlspecialchars($i["kategori"]) ?></span>
    <?php if ($kalan !== null) { ?>
      <?php if ($gecti) { ?>
        <span class="badge bg-secondary"><?= $tr ? "Sona erdi" : "Ended" ?></span>
      <?php } elseif ($kalan === 0) { ?>
        <span class="badge bg-danger"><?= $tr ? "Bugün!" : "Today!" ?></span>
      <?php } else { ?>
        <span class="badge <?= $kalan <= 3 ? "bg-warning text-dark" : "bg-info text-dark" ?>"><?= $kalan ?> <?= $tr ? "gün kaldı" : "days left" ?></span>
      <?php } ?>
    <?php } ?>
    <?php if ($dolu) { ?><span class="badge bg-danger"><?= $tr ? "Kontenjan doldu" : "Full" ?></span><?php } ?>

    <h1 class="h2 mt-2"><?= htmlspecialchars($i["baslik"]) ?></h1>
    <p class="text-muted"><?= $tr ? "Yayınlayan" : "Posted by" ?> <?= htmlspecialchars($i["ad"]) ?> · <?= tarih_yaz($i["tarih"], $tr) ?></p>

    <h2 class="h5 mt-4"><?= $tr ? "Etkinlik hakkında" : "About the event" ?></h2>
    <p><?= nl2br(htmlspecialchars($i["aciklama"])) ?></p>

    <?php if ($hava_sehir !== "") { ?>
      <div id="hava" class="alert alert-info"><?= $tr ? "Hava durumu yükleniyor..." : "Loading weather..." ?></div>
    <?php } ?>

    <div class="no-print mb-3">
      <a href="<?= $wa_link ?>" target="_blank" rel="noopener" class="btn btn-success me-2 mb-2"><?= t("whatsapp") ?></a>
      <button type="button" onclick="window.print()" class="btn btn-outline-secondary mb-2"><?= $tr ? "PDF olarak kaydet" : "Save as PDF" ?></button>
    </div>

    <?php if (!empty($i["adres"])) { ?>
      <h2 class="h5 mt-4"><?= t("bulusma") ?></h2>
      <p class="text-muted"><?= htmlspecialchars($i["adres"]) ?></p>
      <iframe width="100%" height="320" style="border:0;border-radius:8px" loading="lazy"
        src="https://www.google.com/maps?q=<?= urlencode($i["adres"]) ?>&output=embed"></iframe>
    <?php } ?>

    <?php if ($sahibi || $yonetici) { ?>
      <div class="no-print mt-5">
        <h2 class="h5"><?= $tr ? "Başvuranlar" : "Applicants" ?> (<?= count($basvuranlar) ?>)</h2>
        <?php if (!$basvuranlar) { ?>
          <p class="text-muted"><?= $tr ? "Henüz başvuru yok." : "No applications yet." ?></p>
        <?php } else { ?>
          <div class="table-responsive">
            <table class="table table-bordered align-middle">
              <tr><th><?= $tr ? "Ad" : "Name" ?></th><th>E-mail</th><th><?= $tr ? "Mesaj" : "Message" ?></th><th><?= $tr ? "Tarih" : "Date" ?></th></tr>
              <?php foreach ($basvuranlar as $b) { ?>
              <tr>
                <td><?= htmlspecialchars($b["ad"]) ?></td>
                <td><a href="mailto:<?= htmlspecialchars($b["email"]) ?>"><?= htmlspecialchars($b["email"]) ?></a></td>
                <td><?= $b["mesaj"] !== "" ? nl2br(htmlspecialchars($b["mesaj"])) : "-" ?></td>
                <td><?= tarih_yaz($b["tarih"], $tr) ?></td>
              </tr>
              <?php } ?>
            </table>
          </div>
        <?php } ?>
      </div>
    <?php } ?>
  </div>

  <div class="col-lg-4">
    <div class="card mb-3">
      <div class="card-header fw-bold"><?= $tr ? "Etkinlik bilgileri" : "Event details" ?></div>
      <div class="card-body">
        <div class="bilgi-satir"><span><?= $tr ? "Tarih" : "Date" ?></span><strong><?= $i["etkinlik_tarihi"] ? tarih_yaz($i["etkinlik_tarihi"], $tr) : ($tr ? "Belirtilmedi" : "Not set") ?></strong></div>
        <div class="bilgi-satir"><span><?= t("sehir") ?></span><strong><?= htmlspecialchars($i["sehir"]) ?: "-" ?></strong></div>
        <div class="bilgi-satir"><span><?= $tr ? "Kategori" : "Category" ?></span><strong><?= htmlspecialchars($i["kategori"]) ?></strong></div>
        <div class="bilgi-satir"><span><?= $tr ? "Başvuru" : "Applications" ?></span><strong><?= $basvuru_sayisi ?></strong></div>

        <?php if ($kontenjan !== null) { ?>
          <div class="mt-3">
            <div class="d-flex justify-content-between small">
              <span><?= $tr ? "Kontenjan" : "Quota" ?></span>
              <span><?= $basvuru_sayisi ?> / <?= $kontenjan ?></span>
            </div>
            <div class="progress" role="progressbar" aria-valuenow="<?= $yuzde ?>" aria-valuemin="0" aria-valuemax="100">
              <div class="progress-bar <?= $dolu ? "bg-danger" : "bg-success" ?>" style="width: <?= $yuzde ?>%"></div>
            </div>
          </div>
        <?php } ?>
      </div>
    </div>

    <div class="card mb-3 no-print">
      <div class="card-body">
        <?php if (!$giris) { ?>
          <p class="mb-0"><?= t("basvurmak_icin") ?> <a href="giris.php"><?= t("giris_yap_link") ?></a>.</p>
        <?php } elseif ($sahibi) { ?>
          <p class="text-muted mb-0"><?= t("senin_ilanin") ?></p>
        <?php } elseif ($basvurdum) { ?>
          <p class="text-success fw-bold mb-0">✓ <?= $tr ? "Bu ilana başvurdun." : "You applied to this listing." ?></p>
        <?php } elseif ($gecti) { ?>
          <p class="text-muted mb-0"><?= $tr ? "Bu etkinlik sona erdi." : "This event has ended." ?></p>
        <?php } elseif ($dolu) { ?>
          <p class="text-danger mb-0"><?= $tr ? "Kontenjan doldu." : "The quota is full." ?></p>
        <?php } else { ?>
          <h2 class="h5"><?= t("gonullu_ol") ?></h2>
          <form method="post">
            <textarea class="form-control mb-2" name="mesaj" rows="3" placeholder="<?= t("tanit") ?>"></textarea>
            <button class="btn btn-success w-100"><?= t("basvur") ?></button>
            <div class="form-text"><?= $tr ? "Adın ve e-postan ilan sahibiyle paylaşılır." : "Your name and e-mail are shared with the organizer." ?></div>
          </form>
        <?php } ?>
      </div>
    </div>

    <?php if ($benzer) { ?>
      <div class="card no-print">
        <div class="card-header fw-bold"><?= $tr ? "Benzer ilanlar" : "Similar listings" ?></div>
        <ul class="list-group list-group-flush">
          <?php foreach ($benzer as $b) { ?>
            <li class="list-group-item">
              <a href="ilan.php?id=<?= $b["id"] ?>" class="text-decoration-none"><?= htmlspecialchars($b["baslik"]) ?></a>
              <div class="small text-muted"><?= htmlspecialchars($b["sehir"]) ?></div>
            </li>
          <?php } ?>
        </ul>
      </div>
    <?php } ?>
  </div>
</div>

<a href="index.php" class="btn btn-secondary mt-4 no-print"><?= t("geri") ?></a>

<?php if ($hava_sehir !== "") { ?>
<script>
const sehir = <?= json_encode($hava_sehir, JSON_UNESCAPED_UNICODE) ?>;
const trDil = <?= $tr ? "true" : "false" ?>;
const kutu = document.getElementById("hava");

function havaYazi(kod) {
  if (kod === 0) return trDil ? "Açık" : "Clear";
  if (kod <= 3) return trDil ? "Parçalı bulutlu" : "Partly cloudy";
  if (kod <= 48) return trDil ? "Sisli" : "Foggy";
  if (kod <= 67) return trDil ? "Yağmurlu" : "Rainy";
  if (kod <= 77) return trDil ? "Karlı" : "Snowy";
  if (kod <= 82) return trDil ? "Sağanak yağmur" : "Showers";
  return trDil ? "Fırtınalı" : "Stormy";
}

fetch("https://geocoding-api.open-meteo.com/v1/search?name=" + encodeURIComponent(sehir) + "&count=1&language=tr")
  .then(r => r.json())
  .then(g => {
    if (!g.results || !g.results.length) throw new Error("yok");
    const y = g.results[0];
    return fetch("https://api.open-meteo.com/v1/forecast?latitude=" + y.latitude + "&longitude=" + y.longitude + "&current=temperature_2m,wind_speed_10m,weather_code");
  })
  .then(r => r.json())
  .then(h => {
    const c = h.current;
    kutu.innerHTML = "<strong>" + sehir + "</strong> — " + Math.round(c.temperature_2m) + "°C, " +
      havaYazi(c.weather_code) + ", " + (trDil ? "rüzgar " : "wind ") + Math.round(c.wind_speed_10m) + " km/s";
  })
  .catch(() => {
    kutu.style.display = "none";
  });
</script>
<?php } ?>

<?php require "includes/footer.php"; ?>