<?php
require "includes/header.php";
require_once "includes/yardimci.php";

if (!isset($_SESSION["kullanici_id"])) {
    header("Location: giris.php");
    exit;
}

$tr = ($dil === "tr");
$hata = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $baslik   = trim($_POST["baslik"]);
    $aciklama = trim($_POST["aciklama"]);
    $kategori = $_POST["kategori"];
    $sehir    = trim($_POST["sehir"]);
    $adres    = trim($_POST["adres"]);
    $tarih    = trim($_POST["etkinlik_tarihi"] ?? "");
    $kont     = (int)($_POST["kontenjan"] ?? 0);
    $resim    = null;

    $tarih_db = null;
    if ($tarih !== "") {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tarih) || $tarih < date("Y-m-d")) {
            $hata = $tr ? "Etkinlik tarihi bugünden önce olamaz." : "Event date cannot be in the past.";
        } else {
            $tarih_db = $tarih;
        }
    }
    $kont_db = $kont > 0 ? $kont : null;

    if ($hata === "" && ($baslik === "" || $aciklama === "")) {
        $hata = t("zorunlu");
    }

    if ($hata === "") {
        if (!empty($_FILES["resim"]["name"])) {
            $izinli = ["jpg", "jpeg", "png", "webp"];
            $uzanti = strtolower(pathinfo($_FILES["resim"]["name"], PATHINFO_EXTENSION));

            if (!in_array($uzanti, $izinli)) {
                $hata = t("uzanti_hata");
            } elseif ($_FILES["resim"]["size"] > 5 * 1024 * 1024) {
                $hata = $tr ? "Resim en fazla 5 MB olabilir." : "Image can be 5 MB at most.";
            } else {
                $resim = uniqid() . "." . $uzanti;
                $ok = resim_kucult($_FILES["resim"]["tmp_name"], "uploads/" . $resim, $uzanti);
                if (!$ok) {
                    $hata = $tr ? "Resim işlenemedi." : "Image could not be processed.";
                    $resim = null;
                }
            }
        }

        if ($hata === "") {
            $ekle = $db->prepare("INSERT INTO ilanlar (kullanici_id, baslik, aciklama, kategori, sehir, adres, resim, etkinlik_tarihi, kontenjan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $ekle->execute([$_SESSION["kullanici_id"], $baslik, $aciklama, $kategori, $sehir, $adres, $resim, $tarih_db, $kont_db]);
            header("Location: ilan.php?id=" . $db->lastInsertId());
            exit;
        }
    }
}
?>
<div class="row justify-content-center">
  <div class="col-md-8">
    <h3 class="mb-3"><?= t("yeni_ilan") ?></h3>
    <?php if ($hata) { ?><div class="alert alert-danger"><?= $hata ?></div><?php } ?>

    <form method="post" enctype="multipart/form-data" id="ilanForm">
      <input class="form-control mb-2" name="baslik" placeholder="<?= t("baslik") ?>" required>

      <select class="form-select mb-2" name="kategori">
        <option>Eğitim</option>
        <option>Çevre</option>
        <option>Sağlık</option>
        <option>Hayvan Hakları</option>
        <option>Yardım Kampanyası</option>
        <option>Diğer</option>
      </select>

      <div class="row g-2 mb-2">
        <div class="col-md-6">
          <input class="form-control" name="sehir" placeholder="<?= t("sehir") ?>">
        </div>
        <div class="col-md-6">
          <input class="form-control" name="adres" placeholder="<?= t("adres") ?>">
        </div>
      </div>

      <div class="row g-2 mb-2">
        <div class="col-md-6">
          <label class="form-label small mb-0"><?= $tr ? "Etkinlik tarihi (isteğe bağlı)" : "Event date (optional)" ?></label>
          <input class="form-control" type="date" name="etkinlik_tarihi" min="<?= date("Y-m-d") ?>" aria-label="<?= $tr ? "Etkinlik tarihi" : "Event date" ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label small mb-0"><?= $tr ? "Gönüllü kontenjanı (isteğe bağlı)" : "Volunteer quota (optional)" ?></label>
          <input class="form-control" type="number" name="kontenjan" min="1" max="1000" placeholder="<?= $tr ? "Örn: 20" : "e.g. 20" ?>">
        </div>
      </div>

      <button type="button" id="aiBtn" class="btn btn-outline-primary btn-sm mb-2">
        <?= $tr ? "✨ AI ile açıklama yaz" : "✨ Write description with AI" ?>
      </button>
      <div id="aiMesaj" class="small text-muted mb-1" aria-live="polite"></div>

      <textarea class="form-control mb-2" name="aciklama" rows="6" placeholder="<?= t("aciklama") ?>" required></textarea>

      <label class="form-label small mb-0"><?= $tr ? "Kapak fotoğrafı (isteğe bağlı)" : "Cover photo (optional)" ?></label>
      <input class="form-control mb-3" type="file" name="resim" accept="image/*">

      <button class="btn btn-success w-100"><?= t("yayinla") ?></button>
    </form>
  </div>
</div>

<script>
const form = document.getElementById("ilanForm");
const aiBtn = document.getElementById("aiBtn");
const aiMesaj = document.getElementById("aiMesaj");
const trDil = <?= $tr ? "true" : "false" ?>;

aiBtn.addEventListener("click", function () {
  const veri = new FormData();
  veri.append("csrf", form.querySelector("input[name=csrf]").value);
  veri.append("dil", trDil ? "tr" : "en");
  veri.append("baslik", form.baslik.value);
  veri.append("kategori", form.kategori.value);
  veri.append("sehir", form.sehir.value);
  veri.append("adres", form.adres.value);

  aiBtn.disabled = true;
  aiMesaj.textContent = trDil ? "Yazılıyor, birkaç saniye sürer..." : "Writing, this takes a few seconds...";

  fetch("ai-yaz.php", { method: "POST", body: veri })
    .then(r => r.json())
    .then(s => {
      if (s.metin) {
        form.aciklama.value = s.metin;
        aiMesaj.textContent = trDil ? "Hazır! İstersen düzenleyebilirsin." : "Done! You can edit it.";
      } else {
        aiMesaj.textContent = s.hata || (trDil ? "Hata oluştu." : "An error occurred.");
      }
    })
    .catch(() => {
      aiMesaj.textContent = trDil ? "Bağlantı hatası." : "Connection error.";
    })
    .finally(() => {
      aiBtn.disabled = false;
    });
});
</script>
<?php require "includes/footer.php"; ?>