<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
/**
 * Страница аренды. Данные — в $d (см. Arenda::landing()).
 * @var array $d
 */
$base = Arenda::$base;
$book = '" href="#rent"';
$heroStyle = '';
if ($d['hero']['bg'] !== '') {
    $heroStyle = 'background-image:linear-gradient(90deg,rgba(14,26,6,.82) 0%,rgba(14,26,6,.55) 36%,rgba(14,26,6,.08) 62%,rgba(14,26,6,0) 100%),'
        . 'linear-gradient(180deg,rgba(14,26,6,.5) 0%,rgba(14,26,6,0) 32%),' . arenda_css_url($d['hero']['bg']);
}
$extraHead = '';
if ($d['hero']['bg_m'] !== '') {
    $extraHead = '<style>@media(max-width:600px){.hero{background-image:linear-gradient(180deg,rgba(15,25,8,.45) 0%,rgba(15,25,8,.05) 28%,'
        . 'rgba(15,25,8,.25) 55%,rgba(15,25,8,.85) 100%),' . arenda_css_url($d['hero']['bg_m']) . '!important}}</style>';
}
arenda_head($d['seo_title'], $d['seo_description'], $extraHead);
?>
<body>
<?php arenda_metrika_noscript(); ?>
<?php arenda_header('', $book); ?>

<div class="hero"<?= $heroStyle !== '' ? ' style="' . arenda_e($heroStyle) . '"' : '' ?>>
  <div>
    <h1><?= arenda_title($d['hero']['title']) ?></h1>
<?php if ($d['hero']['subtitle'] !== ''): ?>
    <p><?= arenda_e($d['hero']['subtitle']) ?></p>
<?php endif; ?>
    <a class="btn" href="#rent">Забронировать отдых →</a>
  </div>
</div>

<main>
<?php if ($d['houses']): ?>
  <section id="rent">
    <h2><?= arenda_icon('home') ?>Наши объекты</h2>
    <p>Уютные домики для отдыха на природе</p>
    <div class="grid carousel" data-carousel>
<?php foreach ($d['houses'] as $h): ?>
<?php if ($h['card'] !== ''): ?>
      <article>
        <img alt="<?= arenda_e($h['name']) ?>" src="<?= arenda_e($h['card']) ?>"<?= arenda_pos($h['pos']) ?>/>
<?php else: ?>
      <article class="fox-card">
        <div class="fox-art" role="img" aria-label="<?= arenda_e($h['name']) ?>"><?= arenda_icon('fox') ?></div>
<?php endif; ?>
        <div class="body"><h3><?= arenda_e($h['name']) ?></h3>
          <?= arenda_facts($h['facts']) ?>
<?php if ($h['bnovo'] !== ''): ?>
          <a class="btn" href="<?= arenda_e($base . $h['code']) ?>/" data-dom="<?= arenda_e($h['code']) ?>">Подробнее →</a>
<?php endif; ?>
        </div>
      </article>
<?php endforeach; ?>
    </div>
    <?php arenda_dots(); ?>
  </section>
<?php endif; ?>

<?php if ($d['zones']): ?>
  <section id="zones">
    <h2><?= arenda_icon('zones') ?>Зоны отдыха</h2>
    <p>Пространство для любых форматов отдыха</p>
    <div class="grid carousel" data-carousel>
<?php foreach ($d['zones'] as $z): ?>
      <article>
<?php if ($z['img'] !== ''): ?>
        <img loading="lazy" alt="<?= arenda_e($z['name']) ?>" src="<?= arenda_e($z['img']) ?>"<?= arenda_pos($z['pos']) ?>/>
<?php endif; ?>
        <div class="body"><h3><?= arenda_e($z['name']) ?></h3>
          <?= arenda_facts($z['facts']) ?>
<?php if ($z['link'] !== ''): ?>
          <a class="btn" href="<?= arenda_e($z['link']) ?>">Подробнее →</a>
<?php endif; ?>
        </div>
      </article>
<?php endforeach; ?>
    </div>
    <?php arenda_dots(); ?>
  </section>
<?php endif; ?>

<?php if ($d['activities']): ?>
  <section id="activities">
    <h2><?= arenda_icon('star') ?>Дополнительные возможности</h2>
    <p>Сделайте отдых на Зооферме Шихово ещё ярче!</p>
    <div class="grid four">
<?php foreach ($d['activities'] as $a):
    // первое слово — жирной строкой, остальное — второй строкой
    $parts = explode(' ', trim($a['name']), 2);
    ?>
      <article><?php if ($a['img'] !== ''): ?><img loading="lazy" alt="<?= arenda_e($a['name']) ?>" src="<?= arenda_e($a['img']) ?>"<?= arenda_pos($a['pos']) ?>/><?php endif; ?><div class="body"><h3><?= arenda_e($parts[0]) ?><?php if (isset($parts[1])): ?><br/><?= arenda_e($parts[1]) ?><?php endif; ?></h3><?php if ($a['link'] !== ''): ?><a class="btn" href="<?= arenda_e($a['link']) ?>" aria-label="Подробнее: <?= arenda_e($a['name']) ?>">＋</a><?php endif; ?></div></article>
<?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php if ($d['benefits']): ?>
  <section>
    <h2><?= arenda_icon('star') ?>Почему стоит выбрать Зооферму Шихово?</h2>
    <div class="benefits" style="--cols:<?= count($d['benefits']) ?>">
<?php foreach ($d['benefits'] as $b): ?>
      <div><b><?= arenda_icon('benefit_' . ($b['icon'] !== '' ? $b['icon'] : 'heart')) ?></b><?= arenda_e($b['name']) ?></div>
<?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php if ($d['gallery']): ?>
  <section id="gallery">
    <h2><?= arenda_icon('camera') ?>Галерея</h2>
    <div class="gal-wrap">
      <div class="gallery" data-carousel data-per="2">
<?php foreach ($d['gallery'] as $g): if ($g['img'] === '') { continue; } ?>
        <img loading="lazy" alt="<?= arenda_e($g['name']) ?>" src="<?= arenda_e($g['img']) ?>" data-big="<?= arenda_e($g['img_big']) ?>"<?= arenda_pos($g['pos']) ?>/>
<?php endforeach; ?>
      </div>
      <button class="gal-btn gal-prev" type="button" aria-label="Предыдущие фото">‹</button>
      <button class="gal-btn gal-next" type="button" aria-label="Следующие фото">›</button>
    </div>
    <?php arenda_dots(); ?>
  </section>
<?php endif; ?>

<?php if ($d['about']['html'] !== ''): ?>
  <section id="about">
<?php if ($d['about']['title'] !== ''): ?>
    <h2><?= arenda_e($d['about']['title']) ?></h2>
<?php endif; ?>
    <?= $d['about']['html'] ?>
  </section>
<?php endif; ?>

<?php if ($d['reviews']): ?>
  <section id="reviews">
    <h2><?= arenda_icon('reviews') ?>Отзывы наших гостей</h2>
    <div class="reviews" data-carousel>
<?php foreach ($d['reviews'] as $r): ?>
      <div class="review">
        <?= arenda_icon('avatar') ?>
        <div>«<?= nl2br(arenda_e(trim(strip_tags($r['text']), " \t\n\r«»"))) ?>»<div class="stars"><?= str_repeat('★', $r['rating']) ?></div></div>
      </div>
<?php endforeach; ?>
    </div>
    <?php arenda_dots(); ?>
  </section>
<?php endif; ?>

<?php if ($d['faq']): ?>
  <section id="faq">
    <h2><?= arenda_icon('faq') ?>Часто задаваемые вопросы</h2>
    <div class="faq" style="--rows:<?= (int)ceil(count($d['faq']) / 2) ?>">
<?php foreach ($d['faq'] as $i => $q): ?>
      <details><summary><?= ($i + 1) ?>. <?= arenda_e($q['q']) ?></summary><?= $q['html'] ?></details>
<?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

</main>

<?php arenda_footer('', $d['edit']); ?>

<a class="btn fab" href="#rent">Забронировать →</a>

<dialog id="light"><button aria-label="Закрыть">×</button><img alt="Фото парка"/></dialog>

<?= arenda_icon('foliage') ?>
<script src="<?= arenda_asset('landing.js') ?>"></script>
<script src="<?= arenda_asset('goals.js') ?>"></script>
</body>
</html>
