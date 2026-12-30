<?php
date_default_timezone_set("Europe/Istanbul");

function resim_kucult($kaynak, $hedef, $uzanti, $maks = 900) {
    if ($uzanti === "png") {
        $img = imagecreatefrompng($kaynak);
    } elseif ($uzanti === "webp") {
        $img = imagecreatefromwebp($kaynak);
    } else {
        $img = imagecreatefromjpeg($kaynak);
    }
    if (!$img) {
        return false;
    }

    $w = imagesx($img);
    $h = imagesy($img);

    if ($w > $maks) {
        $yeni_w = $maks;
        $yeni_h = (int)($h * $maks / $w);
        $yeni = imagecreatetruecolor($yeni_w, $yeni_h);

        if ($uzanti === "png" || $uzanti === "webp") {
            imagealphablending($yeni, false);
            imagesavealpha($yeni, true);
        }
        imagecopyresampled($yeni, $img, 0, 0, 0, 0, $yeni_w, $yeni_h, $w, $h);
        $img = $yeni;
    }

    if ($uzanti === "png") {
        return imagepng($img, $hedef, 6);
    } elseif ($uzanti === "webp") {
        return imagewebp($img, $hedef, 80);
    }
    return imagejpeg($img, $hedef, 80);
}

function tarih_yaz($tarih, $tr = true) {
    if (!$tarih) {
        return "";
    }
    $ay_tr = ["", "Ocak", "Şubat", "Mart", "Nisan", "Mayıs", "Haziran", "Temmuz", "Ağustos", "Eylül", "Ekim", "Kasım", "Aralık"];
    $ay_en = ["", "Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
    $t = strtotime($tarih);
    $ay = (int)date("n", $t);
    return date("j", $t) . " " . ($tr ? $ay_tr[$ay] : $ay_en[$ay]) . " " . date("Y", $t);
}

function kalan_gun($tarih) {
    if (!$tarih) {
        return null;
    }
    return (int)round((strtotime($tarih) - strtotime(date("Y-m-d"))) / 86400);
}