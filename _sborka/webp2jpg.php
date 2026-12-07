<?php
/**
 * Перекодирует фото домов из WebP в JPEG: ядро Битрикса на сайте не умеет уменьшать WebP,
 * а JPEG уменьшает само — галерея грузится быстрее.
 *
 * usage: php webp2jpg.php <папка services/arenda/img> <папка назначения>
 */
if ($argc < 3) {
    fwrite(STDERR, "usage: php webp2jpg.php <src> <dst>\n");
    exit(1);
}
$src = rtrim($argv[1], '/');
$dst = rtrim($argv[2], '/');
$total = 0;
foreach (glob($src . '/*', GLOB_ONLYDIR) as $dir) {
    $name = basename($dir);
    if (!is_dir($dst . '/' . $name)) {
        mkdir($dst . '/' . $name, 0777, true);
    }
    foreach (glob($dir . '/*.webp') as $file) {
        $im = imagecreatefromwebp($file);
        if (!$im) {
            fwrite(STDERR, "не читается: $file\n");
            continue;
        }
        $out = $dst . '/' . $name . '/' . basename($file, '.webp') . '.jpg';
        imagejpeg($im, $out, 86);
        $total += filesize($out);
        echo $name . '/' . basename($out) . ' ' . imagesx($im) . 'x' . imagesy($im) . ' ' . round(filesize($out) / 1024) . " КБ\n";
        imagedestroy($im);
    }
}
echo 'всего: ' . round($total / 1048576, 1) . " МБ\n";
