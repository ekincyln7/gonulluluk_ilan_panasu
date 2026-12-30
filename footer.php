</main>

<footer class="bg-success text-white mt-5 py-4">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center">
    <div>
      <strong><?= t("site") ?></strong><br>
      <small><?= $dil === "tr" ? "Gönüllülük ve sosyal sorumluluk ilan panosu" : "Volunteer and social responsibility board" ?></small>
    </div>
    <div class="mt-3 mt-md-0">
      <a class="text-white me-3" href="/gonullu/index.php"><?= $dil === "tr" ? "Ana Sayfa" : "Home" ?></a>
      <a class="text-white me-3" href="/gonullu/ilan-ekle.php"><?= t("ilan_ekle") ?></a>
      <a class="text-white" href="/gonullu/api.php">API (JSON)</a>
    </div>
  </div>
  <div class="container text-center mt-3"><small>© 2026 <?= t("site") ?></small></div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Erişilebilirlik iyileştirmeleri
document.querySelectorAll("input:not([type=hidden]), textarea, select").forEach(function (el) {
  if (!el.getAttribute("aria-label")) {
    el.setAttribute("aria-label", el.placeholder || el.name);
  }
});

document.querySelectorAll("img").forEach(function (img) {
  if (img.getAttribute("alt")) return;
  var kart = img.closest(".card");
  var baslik = kart ? kart.querySelector(".card-title") : document.querySelector("main h2");
  img.setAttribute("alt", baslik ? baslik.textContent.trim() : "");
});

document.querySelectorAll("iframe").forEach(function (f) {
  if (!f.getAttribute("title")) f.setAttribute("title", "Google Maps");
});

document.querySelectorAll(".alert").forEach(function (a) {
  if (!a.getAttribute("role")) a.setAttribute("role", "alert");
});

["aiMesaj", "hava"].forEach(function (id) {
  var el = document.getElementById(id);
  if (el) el.setAttribute("aria-live", "polite");
});
</script>
</body>
</html>