<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/dil.php";

// Tüm POST formlarına gizli güvenlik anahtarını otomatik ekle
ob_start(function ($html) {
    $alan = '<input type="hidden" name="csrf" value="' . $_SESSION["csrf"] . '">';
    return preg_replace('/(<form[^>]*method=["\']post["\'][^>]*>)/i', '$1' . $alan, $html);
});
?>
<!DOCTYPE html>
<html lang="<?= $dil ?>" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= t("site") ?></title>
  <script>
    // Sayfa yüklenmeden önce kayıtlı temayı uygula (beyaz parlama olmasın)
    (function () {
      const kayitliTema = localStorage.getItem("tema");
      if (kayitliTema === "dark" || kayitliTema === "light") {
        document.documentElement.setAttribute("data-bs-theme", kayitliTema);
      }
    })();
  </script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .atla-link {
      position: absolute; left: -9999px; top: 0;
      background: #000; color: #fff; padding: 8px 14px; z-index: 2000;
    }
    .atla-link:focus { left: 8px; top: 8px; color: #fff; }
    a:focus-visible, button:focus-visible, input:focus-visible,
    select:focus-visible, textarea:focus-visible {
      outline: 3px solid #ffbf47 !important;
      outline-offset: 2px;
    }
    main:focus { outline: none; }

    /* Sol Üst AI Destek Penceresi */
    .ai-destek-kutu {
      position: fixed;
      top: 66px;
      left: 16px;
      width: min(420px, calc(100vw - 32px));
      z-index: 1080;
      display: none;
      border-radius: 18px;
      overflow: hidden;
      background: #ffffff;
      box-shadow: 0 20px 45px rgba(15, 58, 38, 0.24), 0 0 0 1px rgba(25, 135, 84, 0.16);
      animation: aiAcilma .18s ease-out;
    }
    .ai-destek-kutu.acik { display: block; }

    @keyframes aiAcilma {
      from { opacity: 0; transform: translateY(-8px) scale(0.98); }
      to   { opacity: 1; transform: translateY(0) scale(1); }
    }

    .ai-ust-panel {
      background: linear-gradient(135deg, #0f5132 0%, #198754 55%, #20c997 100%);
      color: #fff;
      padding: 14px 16px;
    }

    .ai-logo-kutu {
      width: 42px;
      height: 42px;
      border-radius: 13px;
      background: linear-gradient(145deg, rgba(255,255,255,0.28), rgba(255,255,255,0.1));
      border: 1px solid rgba(255,255,255,0.35);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 1.3rem;
      box-shadow: inset 0 1px 1px rgba(255,255,255,0.4);
      flex-shrink: 0;
    }

    .ai-canli-nokta {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #75f9c5;
      box-shadow: 0 0 8px #75f9c5;
      display: inline-block;
      margin-right: 5px;
    }

    .ai-durum-bar {
      background: linear-gradient(90deg, #ecfdf5 0%, #f0f9ff 100%);
      border-bottom: 1px solid #d1fae5;
      padding: 7px 14px;
      font-size: 0.74rem;
      color: #065f46;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .ai-sohbet-alan {
      background: radial-gradient(circle at top right, #ecfdf5 0%, #f8fafc 60%, #ffffff 100%);
      padding: 12px 14px;
      max-height: 250px;
      overflow-y: auto;
    }

    .ai-balon-bot {
      background: #ffffff;
      border: 1px solid #d1e7dd;
      border-left: 4px solid #198754;
      border-radius: 4px 14px 14px 14px;
      padding: 10px 12px;
      font-size: 0.84rem;
      color: #1e293b;
      white-space: pre-line;
      box-shadow: 0 2px 8px rgba(16, 185, 129, 0.06);
    }

    .ai-balon-kullanici {
      background: linear-gradient(135deg, #198754, #157347);
      color: #fff;
      border-radius: 14px 14px 4px 14px;
      padding: 8px 12px;
      font-size: 0.82rem;
      margin-top: 8px;
      margin-left: 36px;
      box-shadow: 0 3px 10px rgba(25, 135, 84, 0.2);
    }

    .ai-balon-yanit {
      background: #f0fdf4;
      border: 1px solid #bbf7d0;
      border-radius: 14px 14px 14px 4px;
      padding: 9px 12px;
      font-size: 0.83rem;
      color: #0f172a;
      margin-top: 6px;
      margin-right: 18px;
      white-space: pre-line;
    }

    .ai-kart-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 7px;
      margin-bottom: 10px;
    }

    .ai-hizli-kart {
      border: 1px solid #e2e8f0;
      background: #ffffff;
      border-radius: 11px;
      padding: 7px 9px;
      text-align: left;
      transition: all .15s ease;
      cursor: pointer;
    }

    .ai-hizli-kart:hover {
      border-color: #198754;
      background: #f0fdf4;
      transform: translateY(-1px);
    }

    .ai-hizli-kart .baslik {
      display: block;
      font-size: 0.78rem;
      font-weight: 700;
      color: #0f5132;
    }

    .ai-hizli-kart .alt {
      display: block;
      font-size: 0.69rem;
      color: #64748b;
    }

    .ai-alt-panel {
      background: #f8fafc;
      border-top: 1px solid #e2e8f0;
      padding: 11px 14px;
    }

    /* Karanlık Mod Uyumlu Renkler */
    [data-bs-theme="dark"] body {
      background-color: #0f172a;
      color: #e2e8f0;
    }
    [data-bs-theme="dark"] .card {
      background-color: #1e293b;
      border-color: #334155;
    }
    [data-bs-theme="dark"] .card-footer {
      background-color: #162032;
      border-top-color: #334155;
    }
    [data-bs-theme="dark"] .yer-tutucu {
      background: #132a21 !important;
      color: #4ade80 !important;
    }
    [data-bs-theme="dark"] .ai-destek-kutu {
      background: #1e293b;
      box-shadow: 0 20px 45px rgba(0, 0, 0, 0.55), 0 0 0 1px rgba(74, 222, 128, 0.22);
    }
    [data-bs-theme="dark"] .ai-durum-bar {
      background: linear-gradient(90deg, #132a21 0%, #17253b 100%);
      border-bottom-color: #263c33;
      color: #6ee7b7;
    }
    [data-bs-theme="dark"] .ai-sohbet-alan {
      background: radial-gradient(circle at top right, #132a21 0%, #0f172a 70%, #1e293b 100%);
    }
    [data-bs-theme="dark"] .ai-balon-bot {
      background: #1e293b;
      border-color: #334155;
      border-left-color: #20c997;
      color: #e2e8f0;
    }
    [data-bs-theme="dark"] .ai-balon-yanit {
      background: #132a21;
      border-color: #1f4d3a;
      color: #e2e8f0;
    }
    [data-bs-theme="dark"] .ai-hizli-kart {
      background: #1e293b;
      border-color: #334155;
    }
    [data-bs-theme="dark"] .ai-hizli-kart:hover {
      background: #132a21;
      border-color: #20c997;
    }
    [data-bs-theme="dark"] .ai-hizli-kart .baslik {
      color: #6ee7b7;
    }
    [data-bs-theme="dark"] .ai-hizli-kart .alt {
      color: #94a3b8;
    }
    [data-bs-theme="dark"] .ai-alt-panel {
      background: #162032;
      border-top-color: #334155;
    }
  </style>
</head>
<body>
<a class="atla-link" href="#icerik"><?= $dil === "tr" ? "Ana içeriğe geç" : "Skip to main content" ?></a>

<nav class="navbar navbar-expand-lg navbar-dark bg-success" aria-label="<?= $dil === 'tr' ? 'Ana menü' : 'Main menu' ?>">
  <div class="container">
    <div class="d-flex align-items-center gap-2">
      <a class="navbar-brand me-1" href="/gonullu/index.php"><?= t("site") ?></a>
      <button type="button" id="aiDestekAcBtn" class="btn btn-warning btn-sm fw-semibold shadow-sm" aria-expanded="false" aria-controls="aiDestekKutu">
        ✨ <?= $dil === "tr" ? "AI Destek" : "AI Help" ?>
      </button>
    </div>

    <div class="ms-auto d-flex align-items-center">
      <button type="button" id="temaBtn" class="btn btn-sm btn-outline-light me-2"
              aria-label="<?= $dil === 'tr' ? 'Karanlık veya aydınlık mod değiştir' : 'Toggle dark or light mode' ?>"
              title="<?= $dil === 'tr' ? 'Tema değiştir' : 'Switch theme' ?>">
        🌙
      </button>

      <a class="btn btn-sm <?= $dil === 'tr' ? 'btn-light' : 'btn-outline-light' ?> me-1" href="<?= dil_link('tr') ?>" lang="tr" aria-label="Türkçe" <?= $dil === 'tr' ? 'aria-current="true"' : '' ?>>TR</a>
      <a class="btn btn-sm <?= $dil === 'en' ? 'btn-light' : 'btn-outline-light' ?> me-3" href="<?= dil_link('en') ?>" lang="en" aria-label="English" <?= $dil === 'en' ? 'aria-current="true"' : '' ?>>EN</a>

      <?php if (isset($_SESSION["kullanici_id"])) { ?>
        <span class="text-white me-3"><?= t("merhaba") ?>, <?= htmlspecialchars($_SESSION["ad"]) ?></span>
        <?php if ($_SESSION["rol"] === "admin") { ?>
          <a class="btn btn-warning btn-sm me-2" href="/gonullu/admin/"><?= t("admin") ?></a>
        <?php } ?>
        <a class="btn btn-light btn-sm" href="/gonullu/cikis.php"><?= t("cikis") ?></a>
      <?php } else { ?>
        <a class="btn btn-light btn-sm me-2" href="/gonullu/giris.php"><?= t("giris") ?></a>
        <a class="btn btn-outline-light btn-sm" href="/gonullu/kayit.php"><?= t("kayit") ?></a>
      <?php } ?>
    </div>
  </div>
</nav>

<div id="aiDestekKutu" class="ai-destek-kutu" role="dialog" aria-label="<?= $dil === 'tr' ? 'AI Destek Kutusu' : 'AI Support Box' ?>">
  <!-- Üst Marka & Durum Alanı -->
  <div class="ai-ust-panel d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center gap-2">
      <div class="ai-logo-kutu" aria-hidden="true">🌱</div>
      <div>
        <div class="fw-bold lh-sm" style="font-size:0.95rem;">
          <?= t("site") ?> <span class="badge bg-warning text-dark ms-1" style="font-size:0.65rem;">AI</span>
        </div>
        <div style="font-size:0.73rem;opacity:0.92;">
          <span class="ai-canli-nokta"></span><?= $dil === "tr" ? "Anlık Destek Asistanı · Hazır" : "Instant Support Assistant · Online" ?>
        </div>
      </div>
    </div>
    <div class="d-flex align-items-center gap-1">
      <button type="button" id="aiSifirlaBtn" class="btn btn-sm btn-outline-light py-0 px-2" style="font-size:0.72rem;"
              title="<?= $dil === 'tr' ? 'Sohbeti sıfırla' : 'Reset chat' ?>">
        ↺
      </button>
      <button type="button" id="aiDestekKapatBtn" class="btn-close btn-close-white" aria-label="<?= $dil === 'tr' ? 'Kapat' : 'Close' ?>"></button>
    </div>
  </div>

  <!-- Mini Bilgi Şeridi -->
  <div class="ai-durum-bar">
    <span><?= $dil === "tr" ? "⚡ Hızlı Rehber & Sorun Çözümü" : "⚡ Quick Guide & Troubleshooting" ?></span>
    <span class="badge bg-success-subtle text-success border border-success-subtle">
      <?= strtoupper($dil) ?>
    </span>
  </div>

  <!-- Sohbet & Detay Alanı -->
  <div id="aiMesaj" class="ai-sohbet-alan">
    <div class="ai-balon-bot">
      <?php if ($dil === "tr") { ?>
        <strong>Merhaba! Gönüllülük Panosu Asistanı karşında.</strong>
        İlan yayınlama, gönüllü başvurusu, hesap işlemleri veya etkinlik bulma konularında yaşadığın problemi yaz; adım adım çözüm üreteyim.
      <?php } else { ?>
        <strong>Hello! Volunteer Board Assistant is here.</strong>
        Tell me what you need help with—posting listings, applying as a volunteer, account issues, or finding events.
      <?php } ?>
    </div>
  </div>

  <!-- Alt Kısım: Hazır Kartlar + Mesaj Kutusu -->
  <div class="ai-alt-panel">
    <div class="ai-kart-grid">
      <button type="button" class="ai-hizli-kart ai-hazir-soru"
              data-soru="<?= $dil === 'tr' ? 'Yeni gönüllü ilanı nasıl eklerim, görsel ve tarih nasıl ayarlanır?' : 'How do I add a new volunteer listing with image and date?' ?>">
        <span class="baslik">📢 <?= $dil === "tr" ? "İlan Yayınla" : "Post Listing" ?></span>
        <span class="alt"><?= $dil === "tr" ? "Adım adım ilan rehberi" : "Step-by-step guide" ?></span>
      </button>

      <button type="button" class="ai-hizli-kart ai-hazir-soru"
              data-soru="<?= $dil === 'tr' ? 'Bir etkinliğe nasıl başvururum ve kontenjan nasıl işler?' : 'How do I apply to an event and how does quota work?' ?>">
        <span class="baslik">🤝 <?= $dil === "tr" ? "Başvuru Yap" : "Apply Now" ?></span>
        <span class="alt"><?= $dil === "tr" ? "Gönüllülük & kontenjan" : "Volunteers & spots" ?></span>
      </button>

      <button type="button" class="ai-hizli-kart ai-hazir-soru"
              data-soru="<?= $dil === 'tr' ? 'Giriş yapamıyorum veya kayıt olurken hata alıyorum, ne yapmalıyım?' : 'I cannot log in or get an error signing up, what should I do?' ?>">
        <span class="baslik">🔐 <?= $dil === "tr" ? "Hesap & Giriş" : "Account & Login" ?></span>
        <span class="alt"><?= $dil === "tr" ? "Oturum sorunlarını çöz" : "Fix sign-in issues" ?></span>
      </button>

      <button type="button" class="ai-hizli-kart ai-hazir-soru"
              data-soru="<?= $dil === 'tr' ? 'Şehir veya kategoriye göre ilanları nasıl filtreleyebilirim?' : 'How can I filter listings by city or category?' ?>">
        <span class="baslik">🔎 <?= $dil === "tr" ? "İlan Keşfet" : "Explore Events" ?></span>
        <span class="alt"><?= $dil === "tr" ? "Filtre & arama ipuçları" : "Search & filter tips" ?></span>
      </button>
    </div>

    <form id="aiDestekForm" method="post">
      <div class="input-group">
        <input type="text" id="aiDestekSoru" name="soru" class="form-control form-control-sm"
               placeholder="<?= $dil === 'tr' ? 'Problemini detaylıca yaz...' : 'Describe your issue in detail...' ?>">
        <button type="submit" id="aiDestekGonderBtn" class="btn btn-success btn-sm fw-semibold px-3">
          <?= $dil === "tr" ? "Gönder" : "Send" ?>
        </button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  // Karanlık / Aydınlık Mod Kontrolü
  const temaBtn = document.getElementById("temaBtn");
  function temaGuncelle(tema) {
    document.documentElement.setAttribute("data-bs-theme", tema);
    localStorage.setItem("tema", tema);
    if (temaBtn) {
      temaBtn.textContent = tema === "dark" ? "☀️" : "🌙";
    }
  }
  const baslangicTema = document.documentElement.getAttribute("data-bs-theme") || "light";
  temaGuncelle(baslangicTema);

  if (temaBtn) {
    temaBtn.addEventListener("click", function () {
      const mevcut = document.documentElement.getAttribute("data-bs-theme");
      temaGuncelle(mevcut === "dark" ? "light" : "dark");
    });
  }

  // AI Destek Kutusu Kontrolü
  const acBtn = document.getElementById("aiDestekAcBtn");
  const kapatBtn = document.getElementById("aiDestekKapatBtn");
  const sifirlaBtn = document.getElementById("aiSifirlaBtn");
  const kutu = document.getElementById("aiDestekKutu");
  const form = document.getElementById("aiDestekForm");
  const girdi = document.getElementById("aiDestekSoru");
  const gonderBtn = document.getElementById("aiDestekGonderBtn");
  const mesajKutu = document.getElementById("aiMesaj");
  const hazirButonlar = document.querySelectorAll(".ai-hazir-soru");
  const trDil = <?= $dil === "tr" ? "true" : "false" ?>;

  if (!acBtn || !kutu || !form) return;

  const ilkMesajHtml = mesajKutu.innerHTML;

  function kutuyuKapat(odakGeriVer) {
    kutu.classList.remove("acik");
    acBtn.setAttribute("aria-expanded", "false");
    if (odakGeriVer) acBtn.focus();
  }

  function balonEkle(sinif, metin, htmlMi) {
    const div = document.createElement("div");
    div.className = sinif;
    if (htmlMi) {
      div.innerHTML = metin;
    } else {
      div.textContent = metin;
    }
    mesajKutu.appendChild(div);
    mesajKutu.scrollTop = mesajKutu.scrollHeight;
    return div;
  }

  function soruGonder(metin) {
    const soru = (metin || "").trim();
    if (!soru) {
      balonEkle("ai-balon-yanit", trDil ? "Lütfen bir soru veya problem yaz." : "Please enter a question or issue.", false);
      return;
    }

    balonEkle("ai-balon-kullanici", soru, false);
    girdi.value = "";

    const beklemeBalonu = balonEkle(
      "ai-balon-yanit text-muted fst-italic",
      trDil ? "✨ Çözüm hazırlanıyor..." : "✨ Preparing solution...",
      false
    );

    const veri = new FormData();
    const csrfInput = form.querySelector("input[name=csrf]");
    if (csrfInput) veri.append("csrf", csrfInput.value);
    veri.append("soru", soru);
    veri.append("dil", trDil ? "tr" : "en");

    gonderBtn.disabled = true;
    hazirButonlar.forEach(b => b.disabled = true);

    fetch("/gonullu/ai-destek.php", { method: "POST", body: veri })
      .then(r => r.json())
      .then(s => {
        beklemeBalonu.classList.remove("text-muted", "fst-italic");
        if (s.cevap) {
          beklemeBalonu.textContent = s.cevap;
        } else {
          beklemeBalonu.className = "ai-balon-yanit text-danger";
          beklemeBalonu.textContent = s.hata || (trDil ? "Bir hata oluştu." : "An error occurred.");
        }
        mesajKutu.scrollTop = mesajKutu.scrollHeight;
      })
      .catch(() => {
        beklemeBalonu.className = "ai-balon-yanit text-danger";
        beklemeBalonu.textContent = trDil ? "Bağlantı hatası oluştu." : "Connection error occurred.";
      })
      .finally(() => {
        gonderBtn.disabled = false;
        hazirButonlar.forEach(b => b.disabled = false);
      });
  }

  acBtn.addEventListener("click", function () {
    const acik = kutu.classList.toggle("acik");
    acBtn.setAttribute("aria-expanded", acik ? "true" : "false");
    if (acik) girdi.focus();
  });

  kapatBtn.addEventListener("click", function () {
    kutuyuKapat(true);
  });

  sifirlaBtn.addEventListener("click", function () {
    mesajKutu.innerHTML = ilkMesajHtml;
    girdi.value = "";
    girdi.focus();
  });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && kutu.classList.contains("acik")) {
      kutuyuKapat(true);
    }
  });

  document.addEventListener("click", function (e) {
    if (kutu.classList.contains("acik") && !kutu.contains(e.target) && !acBtn.contains(e.target)) {
      kutuyuKapat(false);
    }
  });

  hazirButonlar.forEach(function (btn) {
    btn.addEventListener("click", function () {
      const s = btn.getAttribute("data-soru") || "";
      soruGonder(s);
    });
  });

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    soruGonder(girdi.value);
  });
})();
</script>

<main id="icerik" class="container mt-4" tabindex="-1">