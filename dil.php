<?php
// Dil seçimi: önce adres (?dil=en), yoksa oturum, yoksa çerez, yoksa Türkçe
if (isset($_GET["dil"]) && in_array($_GET["dil"], ["tr", "en"])) {
    $_SESSION["dil"] = $_GET["dil"];
    setcookie("dil", $_GET["dil"], time() + 60 * 60 * 24 * 30, "/");
}

if (!isset($_SESSION["dil"]) && isset($_COOKIE["dil"]) && in_array($_COOKIE["dil"], ["tr", "en"])) {
    $_SESSION["dil"] = $_COOKIE["dil"];
}

$dil = $_SESSION["dil"] ?? "tr";

$metin = [
    "tr" => [
        "site" => "Gönüllülük Panosu", "merhaba" => "Merhaba", "giris" => "Giriş",
        "kayit" => "Kayıt Ol", "cikis" => "Çıkış", "admin" => "Admin",
        "ilanlar" => "Güncel İlanlar", "ilan_ekle" => "+ İlan Ekle", "detay" => "Detay",
        "ilan_yok" => "Henüz ilan yok, ilk ilanı sen ekle!",
        "ad_soyad" => "Ad Soyad", "eposta" => "E-posta", "sifre" => "Şifre",
        "giris_yap" => "Giriş Yap", "kayit_hata" => "Bilgileri kontrol et, şifre en az 6 karakter olmalı.",
        "email_var" => "Bu e-posta zaten kayıtlı.", "kayit_tamam" => "Kayıt tamam, giriş yapabilirsin.",
        "giris_hata" => "E-posta veya şifre hatalı.",
        "yeni_ilan" => "Yeni İlan Ekle", "baslik" => "İlan başlığı", "aciklama" => "Açıklama",
        "sehir" => "Şehir", "adres" => "Buluşma adresi (örn: Bandırma Sahil, Balıkesir)",
        "yayinla" => "İlanı Yayınla", "zorunlu" => "Başlık ve açıklama zorunlu.",
        "uzanti_hata" => "Sadece jpg, png, webp yükleyebilirsin.", "boyut_hata" => "Resim en fazla 2 MB olabilir.",
        "bulunamadi" => "İlan bulunamadı.", "zaten_basvurdun" => "Bu ilana zaten başvurdun.",
        "basvuru_alindi" => "Başvurun alındı!", "whatsapp" => "WhatsApp'ta Paylaş",
        "bulusma" => "Buluşma Noktası", "basvurmak_icin" => "Başvurmak için", "giris_yap_link" => "giriş yap",
        "senin_ilanin" => "Bu senin ilanın.", "gonullu_ol" => "Gönüllü Ol",
        "tanit" => "Kendini kısaca tanıt (isteğe bağlı)", "basvur" => "Başvur", "geri" => "← Geri",
        "wa_baslik" => "Gönüllülük ilanı", "wa_detay" => "Detaylar",
    ],
    "en" => [
        "site" => "Volunteer Board", "merhaba" => "Hello", "giris" => "Login",
        "kayit" => "Sign Up", "cikis" => "Logout", "admin" => "Admin",
        "ilanlar" => "Latest Listings", "ilan_ekle" => "+ Add Listing", "detay" => "Details",
        "ilan_yok" => "No listings yet, add the first one!",
        "ad_soyad" => "Full Name", "eposta" => "E-mail", "sifre" => "Password",
        "giris_yap" => "Log In", "kayit_hata" => "Check your info, password must be at least 6 characters.",
        "email_var" => "This e-mail is already registered.", "kayit_tamam" => "Registration complete, you can log in.",
        "giris_hata" => "Wrong e-mail or password.",
        "yeni_ilan" => "Add New Listing", "baslik" => "Listing title", "aciklama" => "Description",
        "sehir" => "City", "adres" => "Meeting address (e.g. Bandirma Beach, Balikesir)",
        "yayinla" => "Publish Listing", "zorunlu" => "Title and description are required.",
        "uzanti_hata" => "Only jpg, png, webp allowed.", "boyut_hata" => "Image can be 2 MB at most.",
        "bulunamadi" => "Listing not found.", "zaten_basvurdun" => "You already applied to this listing.",
        "basvuru_alindi" => "Your application was received!", "whatsapp" => "Share on WhatsApp",
        "bulusma" => "Meeting Point", "basvurmak_icin" => "To apply, please", "giris_yap_link" => "log in",
        "senin_ilanin" => "This is your listing.", "gonullu_ol" => "Volunteer",
        "tanit" => "Briefly introduce yourself (optional)", "basvur" => "Apply", "geri" => "← Back",
        "wa_baslik" => "Volunteer listing", "wa_detay" => "Details",
    ],
];

function t($anahtar) {
    global $metin, $dil;
    return $metin[$dil][$anahtar] ?? $anahtar;
}

function dil_link($hedef) {
    return "?" . http_build_query(array_merge($_GET, ["dil" => $hedef]));
}