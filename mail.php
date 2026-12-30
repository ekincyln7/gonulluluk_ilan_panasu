<?php
// Mailpit'e (localhost:1025) mail atan basit fonksiyon
function mail_gonder($kime, $konu, $icerik) {
    $f = @fsockopen("127.0.0.1", 1025, $errno, $errstr, 5);
    if (!$f) {
        return false;
    }

    $oku = function () use ($f) {
        $s = "";
        while ($satir = fgets($f, 515)) {
            $s .= $satir;
            if (substr($satir, 3, 1) === " ") {
                break;
            }
        }
        return $s;
    };
    $yaz = function ($komut) use ($f) {
        fwrite($f, $komut . "\r\n");
    };

    $oku();
    $yaz("EHLO localhost");                      $oku();
    $yaz("MAIL FROM:<gonullu@localhost>");       $oku();
    $yaz("RCPT TO:<" . $kime . ">");             $oku();
    $yaz("DATA");                                $oku();

    $mesaj  = "From: Gönüllülük Panosu <gonullu@localhost>\r\n";
    $mesaj .= "To: <" . $kime . ">\r\n";
    $mesaj .= "Subject: =?UTF-8?B?" . base64_encode($konu) . "?=\r\n";
    $mesaj .= "MIME-Version: 1.0\r\n";
    $mesaj .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $mesaj .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $mesaj .= chunk_split(base64_encode($icerik));

    $yaz($mesaj);
    $yaz(".");                                   $oku();
    $yaz("QUIT");
    fclose($f);
    return true;
}