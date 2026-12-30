<?php
require "config/db.php";

$format = $_GET["format"] ?? "json";

$ilanlar = $db->query("SELECT i.id, i.baslik, i.aciklama, i.kategori, i.sehir, i.adres, i.tarih, k.ad AS ekleyen
    FROM ilanlar i JOIN kullanicilar k ON k.id = i.kullanici_id ORDER BY i.id DESC")->fetchAll(PDO::FETCH_ASSOC);

if ($format === "xml") {
    header("Content-Type: application/xml; charset=utf-8");
    $xml = new SimpleXMLElement("<ilanlar></ilanlar>");
    foreach ($ilanlar as $i) {
        $dugum = $xml->addChild("ilan");
        foreach ($i as $anahtar => $deger) {
            $dugum->addChild($anahtar, htmlspecialchars((string)$deger));
        }
    }
    echo $xml->asXML();
} else {
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($ilanlar, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}