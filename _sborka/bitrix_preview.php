<?php
/**
 * Локальная проверка шаблонов без Битрикса: подставляет данные из install/data.json
 * и сохраняет готовые страницы в bitrix/_preview/.
 *
 * usage (из папки novaya-stranica): php _sborka/bitrix_preview.php
 * затем открыть папку bitrix/ как корень сайта: /_preview/landing.html, /_preview/house-*.html
 */
define('B_PROLOG_INCLUDED', true);
$root = dirname(__DIR__) . '/bitrix';
$_SERVER['DOCUMENT_ROOT'] = $root;
$_SERVER['REQUEST_URI'] = '/services/arenda-new/';
$_SERVER['HTTP_HOST'] = 'localhost';

function htmlspecialcharsbx($s, $flags = ENT_COMPAT, $double = true)
{
    return htmlspecialchars((string)$s, $flags, 'UTF-8', $double);
}

require $root . '/local/arenda/lib.php';

class ArendaPreview extends Arenda
{
    public static function page($view, array $d)
    {
        return self::render($view, $d);
    }

    public static function richText($text, $type)
    {
        return self::rich($text, $type);
    }
}

$d = json_decode(file_get_contents($root . '/local/arenda/install/data.json'), true);
$img = '/local/arenda/install/img/';
$p = function (array $items) {
    return '<p>' . implode('</p><p>', $items) . '</p>';
};

$houses = array();
foreach ($d['houses'] as $h) {
    $photos = array();
    for ($i = 1; $i <= $h['photos']; $i++) {
        $src = $img . $h['img'] . '/' . $i . '.jpg';
        $photos[] = array('src' => $src, 'big' => $src, 'alt' => $h['name'] . ' — фото ' . $i);
    }
    $houses[] = array(
        'id' => count($houses) + 1, 'name' => $h['name'], 'code' => $h['code'], 'tagline' => $h['tagline'],
        'about' => $p(array_map('htmlspecialcharsbx', $h['about'])),
        'card' => $img . $h['img'] . '.jpg', 'hero' => $img . $h['img'] . '.jpg', 'pos' => $h['pos'], 'bnovo' => $h['bnovo'],
        'guests' => $h['guests'], 'area' => $h['area'], 'price1' => $h['price1'], 'price2' => $h['price2'],
        'facts' => array($h['guests'], 'Будни ' . $h['price1'] . ' / сутки', 'Выходные от ' . $h['price2'] . ' / сутки'),
        'chips' => array($h['guests'], $h['area'], 'от ' . $h['price1'] . ' / сутки'),
        'specs' => $h['specs'],
        'amenities' => array('В доме' => $d['amenities']['AM_HOME'], 'Ванная комната' => $d['amenities']['AM_BATH'], 'Кухня' => $d['amenities']['AM_KITCHEN']),
        'included' => $d['included'], 'guests_note' => $h['guests_note'], 'rules' => $h['rules'], 'photos' => $photos,
        'seo_title' => $h['seo_title'], 'seo_description' => $h['seo_description'],
    );
}
foreach ($d['soon'] as $h) {
    $houses[] = array('id' => 99, 'name' => $h['name'], 'code' => $h['code'], 'card' => '', 'pos' => '', 'bnovo' => '', 'facts' => $h['facts']);
}

$block = function (array $item) use ($img) {
    $src = isset($item['img']) ? $img . $item['img'] : '';
    return array(
        'name' => $item['name'], 'img' => $src, 'img_big' => $src, 'pos' => isset($item['pos']) ? $item['pos'] : '',
        'facts' => isset($item['facts']) ? $item['facts'] : array(), 'link' => isset($item['link']) ? $item['link'] : '',
        'icon' => isset($item['icon']) ? $item['icon'] : '', 'text' => isset($item['text']) ? $item['text'] : '',
        'rating' => isset($item['rating']) ? $item['rating'] : 5,
    );
};
$qa = function ($q, $html) {
    return array('q' => $q, 'text' => trim(strip_tags($html)), 'html' => $html);
};

$landing = array(
    'seo_title' => $d['hero']['title'], 'seo_description' => 'Описание для поиска',
    'hero' => array('title' => $d['hero']['title'], 'subtitle' => $d['hero']['subtitle'], 'bg' => $img . $d['hero']['img'], 'bg_m' => $img . $d['hero']['img_mobile']),
    'houses' => $houses,
    'zones' => array_map($block, $d['zones']), 'activities' => array_map($block, $d['activities']),
    'benefits' => array_map($block, $d['benefits']), 'gallery' => array_map($block, $d['gallery']),
    'reviews' => array_map($block, $d['reviews']),
    'about' => array('title' => $d['about']['title'], 'html' => $p(array_map('htmlspecialcharsbx', $d['about']['paragraphs']))),
    'faq' => array_map(function ($q) use ($d, $qa) {
        return $qa($q, ArendaPreview::richText($d['faq_arenda_answer'], 'text'));
    }, $d['faq_arenda']),
    'edit' => '/bitrix/admin/',
);

$terms = array_map(function ($t) use ($qa) {
    return $qa($t[0], ArendaPreview::richText($t[1], 'text'));
}, $d['terms']);
$extras = array_map(function ($t) use ($qa, $p) {
    return $qa($t[0], $p($t[1]));
}, $d['extras']);
$faq = array_map(function ($t) use ($qa, $p) {
    return $qa($t[0], $p($t[1]));
}, $d['faq_house']);

$out = $root . '/_preview';
if (!is_dir($out)) {
    mkdir($out, 0777, true);
}
Arenda::$base = '/_preview/';
// в предпросмотре страницы лежат файлами: /_preview/landing.html и /_preview/house-<код>.html
$fix = function ($html) {
    $html = preg_replace('#href="/_preview/([a-z0-9-]+)/"#', 'href="/_preview/house-$1.html"', $html);
    return str_replace('href="/_preview/#', 'href="/_preview/landing.html#', $html);
};
file_put_contents($out . '/landing.html', $fix(ArendaPreview::page('landing', $landing)));
echo "landing.html\n";
foreach ($houses as $h) {
    if ($h['bnovo'] === '') {
        continue;
    }
    $others = array_values(array_filter($houses, function ($o) use ($h) {
        return $o['id'] !== $h['id'] && $o['bnovo'] !== '';
    }));
    file_put_contents($out . '/house-' . $h['code'] . '.html', $fix(ArendaPreview::page('house', array(
        'h' => $h, 'others' => $others, 'terms' => $terms, 'extras' => $extras, 'faq' => $faq, 'edit' => '',
    ))));
    echo 'house-' . $h['code'] . ".html\n";
}
