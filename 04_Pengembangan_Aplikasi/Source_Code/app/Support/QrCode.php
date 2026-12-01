<?php

namespace App\Support;

/**
 * Pola penanda tiket (bukan QR standar): matriks 25x25 deterministik dari kode tiket,
 * dengan tiga kotak pencari sudut. Hanya untuk tampilan tiket; verifikasi memakai kode teks.
 * (Disebut jujur di dokumentasi: bukan QR ISO/IEC 18004 yang dapat dipindai.)
 */
class QrCode
{
    public static function svg(string $text, int $size = 160): string
    {
        $n = 25; $m = array_fill(0, $n, array_fill(0, $n, 0));
        $seed = crc32($text); mt_srand($seed);
        for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) $m[$y][$x] = mt_rand(0, 99) < 48 ? 1 : 0;
        foreach ([[0, 0], [$n - 7, 0], [0, $n - 7]] as [$ox, $oy]) {
            for ($y = -1; $y <= 7; $y++) for ($x = -1; $x <= 7; $x++) {
                $px = $ox + $x; $py = $oy + $y; if ($px < 0 || $py < 0 || $px >= $n || $py >= $n) continue;
                $edge = $x == 0 || $x == 6 || $y == 0 || $y == 6; $core = $x >= 2 && $x <= 4 && $y >= 2 && $y <= 4;
                $m[$py][$px] = ($x >= 0 && $x <= 6 && $y >= 0 && $y <= 6 && ($edge || $core)) ? 1 : 0;
            }
        }
        mt_srand();
        $c = $size / $n; $r = '';
        for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) if ($m[$y][$x]) $r .= sprintf('<rect x="%.2f" y="%.2f" width="%.2f" height="%.2f"/>', $x * $c, $y * $c, $c + .2, $c + .2);

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 '.$size.' '.$size.'" fill="#E8E5F5" role="img" aria-label="Penanda tiket">'.$r.'</svg>';
    }
}
