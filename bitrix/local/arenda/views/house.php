<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
/**
 * Страница дома. Данные — в $d (см. Arenda::handle()).
 * @var array $d
 */
$h = $d['h'];
$base = Arenda::$base;
$book = ' js-book" href="#booking"';

$heroStyle = '';
$extraHead = '';
if ($h['hero'] !== '') {
    $heroStyle = 'background-image:linear-gradient(90deg,rgba(14,26,6,.82) 0%,rgba(14,26,6,.55) 36%,rgba(14,26,6,.08) 62%,rgba(14,26,6,0) 100%),'
        . 'linear-gradient(180deg,rgba(14,26,6,.5) 0%,rgba(14,26,6,0) 32%),' . arenda_css_url($h['hero'])
        . ($h['pos'] !== '' ? ';background-position:' . $h['pos'] : '');
    $extraHead = '<style>@media(max-width:600px){.dom .hero{background-image:linear-gradient(180deg,rgba(15,25,8,.45) 0%,rgba(15,25,8,.05) 28%,'
        . 'rgba(15,25,8,.25) 55%,rgba(15,25,8,.85) 100%),' . arenda_css_url($h['card']) . '!important}}</style>';
}
$amenities = array();
foreach ($h['amenities'] as $title => $items) {
    if ($items) {
        $amenities[$title] = $items;
    }
}
arenda_head($h['seo_title'], $h['seo_description'], $extraHead);
?>
<body class="dom" data-dom="<?= arenda_e($h['code']) ?>">
<?php arenda_metrika_noscript(); ?>
<?php arenda_header($base, $book); ?>

<div class="hero"<?= $heroStyle !== '' ? ' style="' . arenda_e($heroStyle) . '"' : '' ?>>
  <div>
    <a class="back" href="<?= arenda_e($base) ?>#rent">← Все домики</a>
    <h1><?= arenda_e($h['name']) ?></h1>
<?php if ($h['tagline'] !== ''): ?>
    <p><?= arenda_e($h['tagline']) ?></p>
<?php endif; ?>
<?php if ($h['chips']): ?>
    <ul class="chips"><?php foreach ($h['chips'] as $chip): ?><li><?= arenda_e($chip) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
    <a class="btn js-book" href="#booking">Забронировать →</a>
  </div>
</div>

<main>
<?php if ($h['photos']): ?>
  <section id="photos">
    <h2><?= arenda_icon('camera') ?>Фотографии</h2>
    <div class="gal-wrap">
      <div class="gallery" data-carousel data-per="2">
<?php foreach ($h['photos'] as $i => $photo): ?>
        <img <?= $i >= 5 ? 'loading="lazy" ' : '' ?>alt="<?= arenda_e($photo['alt']) ?>" src="<?= arenda_e($photo['src']) ?>" data-big="<?= arenda_e($photo['big']) ?>"/>
<?php endforeach; ?>
      </div>
      <button class="gal-btn gal-prev" type="button" aria-label="Предыдущие фото">‹</button>
      <button class="gal-btn gal-next" type="button" aria-label="Следующие фото">›</button>
    </div>
    <?php arenda_dots(); ?>
  </section>
<?php endif; ?>

<?php if ($h['about'] !== '' || $h['specs']): ?>
  <section id="house" class="text">
    <h2><?= arenda_icon('home') ?>О доме</h2>
    <?= $h['about'] ?>
<?php if ($h['specs']): ?>
    <div class="specs" style="--cols:<?= min(4, count($h['specs'])) ?>"><?php foreach ($h['specs'] as $spec): ?><div><b><?= arenda_e($spec[0]) ?></b><?= arenda_e($spec[1]) ?></div><?php endforeach; ?></div>
<?php endif; ?>
  </section>
<?php endif; ?>

<?php if ($amenities): ?>
  <section id="amenities">
    <h2><?= arenda_icon('star') ?>Что есть в доме</h2>
    <div class="cards" style="--cols:<?= count($amenities) ?>">
<?php foreach ($amenities as $title => $items): ?>
      <div class="card"><h3><?= arenda_e($title) ?></h3><?= arenda_facts($items) ?></div>
<?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php if ($h['price1'] !== '' || $h['price2'] !== '' || $h['included']): ?>
  <section id="price">
    <h2><?= arenda_icon('rub') ?>Стоимость</h2>
    <div class="prices">
<?php if ($h['price1'] !== ''): ?>
      <div class="price">Будни, пн–чт<b><?= arenda_e($h['price1']) ?></b><small>за сутки, 2 человека</small></div>
<?php endif; ?>
<?php if ($h['price2'] !== ''): ?>
      <div class="price">Выходные, пт–вс<b><?= arenda_e($h['price2']) ?></b><small>за сутки, 2 человека</small></div>
<?php endif; ?>
<?php if ($h['included']): ?>
      <div class="incl"><h3>В стоимость включено</h3><?= arenda_facts($h['included']) ?></div>
<?php endif; ?>
    </div>
<?php if ($h['guests_note'] !== ''): ?>
    <p class="note"><?= nl2br(arenda_e($h['guests_note'])) ?></p>
<?php endif; ?>
  </section>
<?php endif; ?>

<?php if ($d['terms'] || $h['rules']): ?>
  <section id="terms">
    <h2><?= arenda_icon('list') ?>Условия бронирования</h2>
<?php if ($d['terms']): ?>
    <ul class="terms" style="--cols:<?= min(3, count($d['terms'])) ?>"><?php foreach ($d['terms'] as $term): ?><li><b><?= arenda_e($term['q']) ?></b><?= arenda_e($term['text']) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
<?php if ($h['rules']): ?>
    <ul class="rules"><?php foreach ($h['rules'] as $rule): ?><li><?= arenda_e($rule) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
  </section>
<?php endif; ?>

  <section class="book" id="booking" data-room="<?= arenda_e($h['bnovo']) ?>" data-uid="<?= arenda_e(Arenda::BNOVO_UID) ?>">
    <h2>Забронировать: <?= arenda_e($h['name']) ?></h2>
    <p>Выберите даты и количество гостей — в модуле бронирования показан только этот дом.</p>
    <div class="book-cta"><a class="btn js-book" href="#booking">Забронировать →</a></div>
    <div class="book-widget">
      <div id="booking_iframe" style="position:relative;padding-bottom:30px">
        <div id="bn_iframe" style="position:absolute;right:0;bottom:0;font-size:12px;line-height:1em;opacity:.5;z-index:10;margin-top:10px">
          <a style="color:#808080!important;background:#fff!important" href="https://bnovo.ru/bnovo-mb/?utm_source=client_modul_br" id="bnovo_link" target="_blank" rel="noopener">Система управления отелем Bnovo ©</a>
        </div>
      </div>
    </div>
    <p class="phone">Вопросы по бронированию — по телефону и в мессенджере MAX: <a href="tel:<?= arenda_e(Arenda::BOOK_PHONE_TEL) ?>"><?= arenda_e(Arenda::BOOK_PHONE) ?></a></p>
  </section>

<?php if ($d['extras']): ?>
  <section id="extras">
    <h2><?= arenda_icon('star') ?>Дополнительные услуги</h2>
    <div class="faq" style="--rows:<?= (int)ceil(count($d['extras']) / 2) ?>">
<?php foreach ($d['extras'] as $item): ?>
      <details><summary><?= arenda_e($item['q']) ?></summary><?= $item['html'] ?></details>
<?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php if ($d['faq']): ?>
  <section id="faq">
    <h2><?= arenda_icon('faq') ?>Вопросы и ответы</h2>
    <div class="faq" style="--rows:<?= (int)ceil(count($d['faq']) / 2) ?>">
<?php foreach ($d['faq'] as $item): ?>
      <details><summary><?= arenda_e($item['q']) ?></summary><?= $item['html'] ?></details>
<?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php if ($d['others']): ?>
  <section id="others" class="others">
    <h2><?= arenda_icon('home') ?>Другие домики</h2>
    <div class="grid carousel" data-carousel>
<?php foreach ($d['others'] as $o): ?>
      <article>
<?php if ($o['card'] !== ''): ?>
        <img loading="lazy" alt="<?= arenda_e($o['name']) ?>" src="<?= arenda_e($o['card']) ?>"<?= arenda_pos($o['pos']) ?>/>
<?php endif; ?>
        <div class="body"><h3><?= arenda_e($o['name']) ?></h3>
          <?= arenda_facts($o['facts']) ?>
          <a class="btn" href="<?= arenda_e($base . $o['code']) ?>/" data-dom="<?= arenda_e($o['code']) ?>">Подробнее →</a></div>
      </article>
<?php endforeach; ?>
    </div>
    <?php arenda_dots(); ?>
  </section>
<?php endif; ?>
</main>

<?php arenda_footer($base, $d['edit']); ?>

<a class="btn fab js-book" href="#booking">Забронировать →</a>

<dialog id="light"><button class="close" aria-label="Закрыть">×</button><button class="nav prev" aria-label="Предыдущее фото">‹</button><button class="nav next" aria-label="Следующее фото">›</button><img alt=""/></dialog>

<script src="https://widget.reservationsteps.ru/iframe/library/dist/booking_iframe.js"></script>
<script src="<?= arenda_asset('house.js') ?>"></script>
<script src="<?= arenda_asset('goals.js') ?>"></script>
</body>
</html>
