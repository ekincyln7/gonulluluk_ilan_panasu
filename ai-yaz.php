<?php
require "config/db.php";
require "config/ai.php";
header("Content-Type: application/json; charset=utf-8");

$soru = trim($_POST["soru"] ?? "");
$dil  = ($_POST["dil"] ?? "tr") === "en" ? "İngilizce" : "Türkçe";

if ($soru === "") {
    echo json_encode(["hata" => "Önce yaşadığın problemi veya sorunu yaz."], JSON_UNESCAPED_UNICODE);
    exit;
}

$komut = "Sen bir gönüllülük ve sosyal sorumluluk ilan panosu web sitesinin hızlı AI destek asistanısın.\n"
    . "Dil: $dil\n"
    . "Kullanıcının mesajı: $soru\n\n"
    . "Kurallar: Kısa, net, samimi ve çözüm odaklı yanıt ver. Site kullanımı (ilan ekleme, başvuru yapma, giriş/kayıt, filtreleme, dil seçimi) veya gönüllülük/sosyal sorumlulukla ilgili sorularda doğrudan adım adım yol göster. Uydurma bilgi verme.";

$istek = [
    "contents" => [["parts" => [["text" => $komut]]]],
];

$model = defined("GEMINI_MODEL") && GEMINI_MODEL !== "" ? GEMINI_MODEL : "gemini-2.5-flash";
$url = "https://generativelanguage.googleapis.com/v1beta/models/" . $model . ":generateContent";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_TIMEOUT => 60,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "x-goog-api-key: " . GEMINI_KEY,
    ],
    CURLOPT_POSTFIELDS => json_encode($istek, JSON_UNESCAPED_UNICODE),
]);

if (defined("AI_SSL_KONTROL") && AI_SSL_KONTROL === false) {
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
}

$cevap = curl_exec($ch);
$curl_hata = curl_error($ch);
curl_close($ch);

if ($cevap === false) {
    echo json_encode(["hata" => "Bağlantı hatası: " . $curl_hata], JSON_UNESCAPED_UNICODE);
    exit;
}

$veri = json_decode($cevap, true);

$metin = "";
foreach ($veri["candidates"][0]["content"]["parts"] ?? [] as $parca) {
    $metin .=$parca["text"] ?? "";
}

if (trim($metin) === "") {
    $neden =$veri["error"]["message"] ?? "Boş cevap geldi";
    echo json_encode(["hata" => "AI hatası: " . $neden], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(["cevap" => trim($metin)], JSON_UNESCAPED_UNICODE);