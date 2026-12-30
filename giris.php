<?php
require "includes/header.php";
$hata = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"]);
    $sifre = $_POST["sifre"];

    $sorgu = $db->prepare("SELECT * FROM kullanicilar WHERE email = ?");
    $sorgu->execute([$email]);
    $k = $sorgu->fetch(PDO::FETCH_ASSOC);

    if ($k && password_verify($sifre, $k["sifre"])) {
        session_regenerate_id(true);
        $_SESSION["kullanici_id"] = $k["id"];
        $_SESSION["ad"]  = $k["ad"];
        $_SESSION["rol"] = $k["rol"];
        header("Location: index.php");
        exit;
    } else {
        $hata = t("giris_hata");
    }
}
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <h3><?= t("giris_yap") ?></h3>
    <?php if (isset($_GET["kayit"])) { ?><div class="alert alert-success"><?= t("kayit_tamam") ?></div><?php } ?>
    <?php if ($hata) { ?><div class="alert alert-danger"><?= $hata ?></div><?php } ?>
    <form method="post">
      <input class="form-control mb-2" type="email" name="email" placeholder="<?= t("eposta") ?>" required>
      <input class="form-control mb-3" type="password" name="sifre" placeholder="<?= t("sifre") ?>" required>
      <button class="btn btn-success w-100"><?= t("giris") ?></button>
    </form>
  </div>
</div>
<?php require "includes/footer.php"; ?>