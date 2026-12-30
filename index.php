<?php
require "../includes/header.php";

if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "admin") {
    echo "<div class='alert alert-danger'>Bu sayfaya erişimin yok.</div>";
    require "../includes/footer.php";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["sil_id"])) {
    $sil = (int)$_POST["sil_id"];
    $db->prepare("DELETE FROM basvurular WHERE ilan_id = ?")->execute([$sil]);
    $db->prepare("DELETE FROM ilanlar WHERE id = ?")->execute([$sil]);
}

$kullanicilar = $db->query("SELECT id, ad, email, rol FROM kullanicilar ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

$ilanlar = $db->query("SELECT i.id, i.baslik, k.ad,
    (SELECT COUNT(*) FROM basvurular b WHERE b.ilan_id = i.id) AS basvuru_sayisi
    FROM ilanlar i JOIN kullanicilar k ON k.id = i.kullanici_id ORDER BY i.id DESC")->fetchAll(PDO::FETCH_ASSOC);

$kategoriler  = $db->query("SELECT kategori, COUNT(*) AS sayi FROM ilanlar GROUP BY kategori")->fetchAll(PDO::FETCH_ASSOC);
$kat_adlari   = array_column($kategoriler, "kategori");
$kat_sayilari = array_map("intval", array_column($kategoriler, "sayi"));

$ilan_adlari  = array_map(function ($x) { return mb_substr($x["baslik"], 0, 20); }, $ilanlar);
$ilan_basvuru = array_map(function ($x) { return (int)$x["basvuru_sayisi"]; }, $ilanlar);

$toplam_ilan      = count($ilanlar);
$toplam_kullanici = count($kullanicilar);
$toplam_basvuru   = array_sum($ilan_basvuru);
?>
<h2>Admin Paneli</h2>

<div class="row mt-3 text-center">
  <div class="col-md-4 mb-3"><div class="card"><div class="card-body"><h3><?= $toplam_ilan ?></h3>İlan</div></div></div>
  <div class="col-md-4 mb-3"><div class="card"><div class="card-body"><h3><?= $toplam_kullanici ?></h3>Kullanıcı</div></div></div>
  <div class="col-md-4 mb-3"><div class="card"><div class="card-body"><h3><?= $toplam_basvuru ?></h3>Başvuru</div></div></div>
</div>

<div class="row mt-2">
  <div class="col-md-6 mb-4">
    <div class="card"><div class="card-body">
      <h6>Kategoriye göre ilanlar</h6>
      <canvas id="katGrafik"></canvas>
    </div></div>
  </div>
  <div class="col-md-6 mb-4">
    <div class="card"><div class="card-body">
      <h6>İlan başına başvuru</h6>
      <canvas id="basvuruGrafik"></canvas>
    </div></div>
  </div>
</div>

<h5 class="mt-4">İlanlar</h5>
<table class="table table-bordered">
  <tr><th>ID</th><th>Başlık</th><th>Ekleyen</th><th>Başvuru</th><th></th></tr>
  <?php foreach ($ilanlar as $i) { ?>
  <tr>
    <td><?= $i["id"] ?></td>
    <td><?= htmlspecialchars($i["baslik"]) ?></td>
    <td><?= htmlspecialchars($i["ad"]) ?></td>
    <td><?= $i["basvuru_sayisi"] ?></td>
    <td>
      <form method="post" onsubmit="return confirm('Silinsin mi?')">
        <input type="hidden" name="sil_id" value="<?= $i["id"] ?>">
        <button class="btn btn-danger btn-sm">Sil</button>
      </form>
    </td>
  </tr>
  <?php } ?>
</table>

<h5 class="mt-4">Kullanıcılar</h5>
<table class="table table-bordered">
  <tr><th>ID</th><th>Ad</th><th>E-posta</th><th>Rol</th></tr>
  <?php foreach ($kullanicilar as $k) { ?>
  <tr>
    <td><?= $k["id"] ?></td>
    <td><?= htmlspecialchars($k["ad"]) ?></td>
    <td><?= htmlspecialchars($k["email"]) ?></td>
    <td><?= $k["rol"] ?></td>
  </tr>
  <?php } ?>
</table>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('katGrafik'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($kat_adlari, JSON_UNESCAPED_UNICODE) ?>,
    datasets: [{ data: <?= json_encode($kat_sayilari) ?> }]
  }
});

new Chart(document.getElementById('basvuruGrafik'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($ilan_adlari, JSON_UNESCAPED_UNICODE) ?>,
    datasets: [{ label: 'Başvuru', data: <?= json_encode($ilan_basvuru) ?>, backgroundColor: '#198754' }]
  },
  options: { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
<?php require "../includes/footer.php"; ?>