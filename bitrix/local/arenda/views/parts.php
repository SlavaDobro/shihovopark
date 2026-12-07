<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** Общие части страниц аренды: <head>, шапка, подвал, значки. */

function arenda_e($text)
{
    return htmlspecialcharsbx((string)$text);
}

/** Заголовок: предлоги и союзы не остаются в конце строки (неразрывный пробел после них) */
function arenda_title($text)
{
    return preg_replace(
        '/(?<=^|\s)(и|а|в|во|на|с|со|к|ко|у|о|об|по|за|от|до|из|для|не|ни)\s+/iu',
        '$1&nbsp;',
        arenda_e($text)
    );
}

/** Адрес файла из /local/arenda/assets/ с меткой версии — чтобы после правок браузеры брали свежий файл */
function arenda_asset($file)
{
    $path = '/local/arenda/assets/' . $file;
    $full = $_SERVER['DOCUMENT_ROOT'] . $path;
    return $path . '?v=' . (is_file($full) ? filemtime($full) : 1);
}

function arenda_icon($key)
{
    static $icons = null;
    if ($icons === null) {
        $icons = include(__DIR__ . '/icons.php');
    }
    return isset($icons[$key]) ? $icons[$key] : '';
}

/** Список с «♣» */
function arenda_facts(array $items)
{
    if (!$items) {
        return '';
    }
    $out = '<ul class="facts">';
    foreach ($items as $item) {
        $out .= '<li>' . arenda_e($item) . '</li>';
    }
    return $out . '</ul>';
}

/** Адрес картинки для CSS: url("…") без символов, которые могут сломать правило */
function arenda_css_url($url)
{
    return 'url("' . str_replace(array('"', '\\', '<', '>', ' ', '(', ')'), array('%22', '%5C', '%3C', '%3E', '%20', '%28', '%29'), (string)$url) . '")';
}

function arenda_pos($pos)
{
    return $pos !== '' ? ' style="object-position:' . arenda_e($pos) . '"' : '';
}

function arenda_head($title, $description, $extra = '')
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $scheme = $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https' ? 'https' : $scheme;
    }
    $host = preg_replace('/[^a-z0-9.:-]/i', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '');
    $path = (string)parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    $path = str_replace('/services/arenda-new/', '/services/arenda/', $path);
    ?>
<!DOCTYPE html>
<html lang="ru"><head><meta charset="UTF-8"/><meta content="width=device-width, initial-scale=1" name="viewport"/>
<title><?= arenda_e($title) ?></title>
<?php if ($description !== ''): ?>
<meta name="description" content="<?= arenda_e($description) ?>"/>
<?php endif; ?>
<?php if ($host !== ''): ?>
<link rel="canonical" href="<?= arenda_e($scheme . '://' . $host . $path) ?>"/>
<?php endif; ?>
<?php if (strpos(Arenda::$base, 'arenda-new') !== false): ?>
<meta name="robots" content="noindex, nofollow"/>
<?php endif; ?>
<link rel="icon" href="/favicon.png" type="image/png"/>
<link rel="preconnect" href="https://fonts.googleapis.com"/><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= arenda_asset('arenda.css') ?>"/>
<?= $extra ?>
<!-- Yandex.Metrika counter -->
<script type="text/javascript">
   (function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
   m[i].l=1*new Date();
   for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
   k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})
   (window, document, "script", "https://mc.yandex.ru/metrika/tag.js", "ym");

   ym(<?= (int)Arenda::METRIKA_ID ?>, "init", {
        clickmap:true,
        trackLinks:true,
        accurateTrackBounce:true,
        webvisor:true
   });
</script>
<!-- /Yandex.Metrika counter -->
</head>
<?php
}

function arenda_metrika_noscript()
{
    ?>
<noscript><div><img src="https://mc.yandex.ru/watch/<?= (int)Arenda::METRIKA_ID ?>" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
<?php
}

function arenda_logo($home)
{
    ?><a class="brand" href="<?= arenda_e($home) ?>#top" aria-label="<?= arenda_e(Arenda::SITE_NAME) ?>"><img src="<?= arenda_asset('img/logo.png') ?>" alt="<?= arenda_e(Arenda::SITE_NAME) ?>" width="947" height="990"/></a><?php
}

function arenda_nav($home)
{
    ?><a href="<?= arenda_e($home) ?>#about">О парке</a><a href="/animals/">Животные</a><a href="<?= arenda_e($home) ?>#activities">Развлечения</a><a href="<?= arenda_e($home) ?>#rent">Аренда</a><a href="<?= arenda_e($home) ?>#reviews">Отзывы</a><a href="<?= arenda_e($home) ?>#contacts">Контакты</a><?php
}

/**
 * @param string $home     '' на странице аренды, адрес раздела на странице дома
 * @param string $bookAttr атрибуты кнопки «Забронировать»
 */
function arenda_header($home, $bookAttr)
{
    ?>
<header id="top">
  <div class="bar">
    <?php arenda_logo($home); ?>
    <nav>
      <?php arenda_nav($home); ?>
    </nav>
    <span><?= arenda_e(Arenda::PHONE) ?></span>
    <a class="btn<?= $bookAttr ?>>Забронировать →</a>
    <div class="m-actions m-only">
      <a class="icon-btn" href="tel:<?= arenda_e(Arenda::PHONE_TEL) ?>" aria-label="Позвонить"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg></a>
      <button class="icon-btn" type="button" id="burger" aria-label="Меню" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
    </div>
  </div>
  <div class="m-menu" id="m-menu">
    <a href="<?= arenda_e($home) ?>#rent">Аренда домиков</a><a href="<?= arenda_e($home) ?>#zones">Зоны отдыха</a><a href="<?= arenda_e($home) ?>#activities">Развлечения</a><a href="<?= arenda_e($home) ?>#gallery">Галерея</a><a href="<?= arenda_e($home) ?>#reviews">Отзывы</a><a href="<?= arenda_e($home) ?>#faq">Вопросы</a>
    <a class="m-phone" href="tel:<?= arenda_e(Arenda::PHONE_TEL) ?>"><?= arenda_e(Arenda::PHONE) ?></a>
    <a class="btn<?= $bookAttr ?>>Забронировать →</a>
  </div>
</header>
<?php
}

function arenda_footer($home, $edit)
{
    ?>
<footer id="contacts">
  <div class="bar">
    <?php arenda_logo($home); ?>
    <nav><?php arenda_nav($home); ?></nav>
    <span><?= arenda_e(Arenda::PHONE) ?></span>
  </div>
  <small>© <?= date('Y') ?> <?= arenda_e(Arenda::SITE_NAME) ?>. Все права защищены.</small>
</footer>
<?php
}

/** Точки и стрелки карусели появляются скриптом; блок нужен пустым */
function arenda_dots()
{
    echo '<div class="dots" data-dots></div>';
}
