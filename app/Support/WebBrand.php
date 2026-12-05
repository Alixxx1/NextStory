<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** صور هوية المتجر من اللوجو: أيقونة مربعة (التاب/الشاشة الرئيسية) وصورة معاينة اللينك 1200×630، بتتعمل مرة لكل لوجو وتتحفظ جنبه */
class WebBrand
{
    /** رابط الصورة (icon|og) أو null لو مفيش لوجو */
    public static function url(object $shop, string $kind): ?string
    {
        $disk = Storage::disk('public');
        if (!$shop->logo || !$disk->exists($shop->logo) || !function_exists('imagecreatefromstring')) return null;
        $rel = 'web/' . $shop->store_uuid . "/brand/$kind-" . substr(md5($shop->logo . $disk->lastModified($shop->logo)), 0, 10) . '.png';
        if (!$disk->exists($rel)) {
            $src = @imagecreatefromstring($disk->get($shop->logo));
            if (!$src) return null;
            foreach ($disk->files(dirname($rel)) as $f) if (str_starts_with(basename($f), "$kind-")) $disk->delete($f);
            [$w, $h] = $kind === 'og' ? [1200, 630] : [512, 512];
            $im = imagecreatetruecolor($w, $h);
            imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
            [$x, $y, $cw, $ch] = $kind === 'og' ? self::trim($src) : self::emblem($src);
            [$bw, $bh] = $kind === 'og' ? [980, 400] : [430, 430];
            $k = min($bw / $cw, $bh / $ch);
            imagecopyresampled($im, $src, (int) (($w - $cw * $k) / 2), (int) (($h - $ch * $k) / 2) - ($kind === 'og' ? 12 : 0), $x, $y, (int) ($cw * $k), (int) ($ch * $k), $cw, $ch);
            if ($kind === 'og') { [$r, $g, $b] = sscanf(WebShop::color(WebShop::settings($shop)), '#%02x%02x%02x'); imagefilledrectangle($im, 0, $h - 24, $w, $h, imagecolorallocate($im, $r, $g, $b)); }
            ob_start(); imagepng($im, null, 7); $disk->put($rel, ob_get_clean());
        }
        return '/storage/' . $rel;
    }

    /** الأعمدة والصفوف اللي فيها رسم (مش شفاف ولا أبيض) */
    private static function ink($im): array
    {
        $w = imagesx($im); $h = imagesy($im); $s = max(1, (int) ($w / 300));
        $cols = array_fill(0, $w, 0); $rows = [];
        for ($x = 0; $x < $w; $x += $s) for ($y = 0; $y < $h; $y += $s) {
            $c = imagecolorat($im, $x, $y); $a = ($c >> 24) & 127; $l = (($c >> 16) & 255) + (($c >> 8) & 255) + ($c & 255);
            if ($a < 90 && $l < 720) { $cols[$x] = 1; $rows[$y][$x] = 1; }
        }
        return [$cols, $rows, $s];
    }

    /** اللوجو من غير الهوامش الفاضية */
    private static function trim($im): array
    {
        [$cols, $rows] = self::ink($im);
        $xs = array_keys(array_filter($cols)); $ys = array_keys($rows);
        if (!$xs || !$ys) return [0, 0, imagesx($im), imagesy($im)];
        return [min($xs), min($ys), max($xs) - min($xs) + 1, max($ys) - min($ys) + 1];
    }

    /** للأيقونة: لو اللوجو عريض (رسمة + كلام) بناخد الرسمة اللي على الطرف (أطول جزء)، وإلا اللوجو كله */
    private static function emblem($im): array
    {
        [$x0, $y0, $w0, $h0] = $box = self::trim($im);
        if ($w0 < $h0 * 1.6) return $box;
        [$cols, $rows, $s] = self::ink($im);
        $gap = max(3 * $s, (int) ($w0 * .02)); $segs = []; $start = null; $last = null;
        foreach (array_keys(array_filter($cols)) as $x) {
            if ($start === null) $start = $x;
            elseif ($x - $last > $gap) { $segs[] = [$start, $last]; $start = $x; }
            $last = $x;
        }
        if ($start !== null) $segs[] = [$start, $last];
        if (count($segs) < 2) return $box;
        $best = null;
        foreach ([reset($segs), end($segs)] as [$a, $b]) {
            $ys = array_keys(array_filter($rows, fn ($r) => array_filter(array_keys($r), fn ($x) => $x >= $a && $x <= $b)));
            $hh = $ys ? max($ys) - min($ys) + 1 : 0; $ww = $b - $a + 1;
            if ($hh >= $h0 * .75 && $ww <= $hh * 1.8 && (!$best || $hh > $best[3])) $best = [$a, min($ys), $ww + $s, $hh];
        }
        return $best ?? $box;
    }
}
