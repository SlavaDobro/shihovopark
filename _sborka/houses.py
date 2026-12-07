# -*- coding: utf-8 -*-
"""Страницы домов в стиле лендинга аренды.

Берёт из готового лендинга (index.html) стили, шапку и подвал и собирает
dom.css, dom.js и три страницы dom-*/index.html.

usage: python -I houses.py <arenda_dir>
"""
import html
import os
import re
import sys

OUT = sys.argv[1]
landing = open(os.path.join(OUT, 'index.html'), encoding='utf-8').read()

BNOVO_UID = 'fbb8128d-62f6-4211-831f-5e2aa8e6e5a9'
BOOK_PHONE = '+7 (925) 668-08-85'
BOOK_TEL = '+79256680885'

# ---------------------------------------------------------------- данные
INCLUDED = [
    'Билеты в парк на всех гостей на все дни проживания (парк работает ежедневно с 10:00 до 18:00). '
    'Приехать можно раньше в день заселения, а после выселения остаться до закрытия парка',
    'Бесплатная парковка на территории',
    'Собственная мангальная зона',
]
AMENITIES = [
    ('В доме', ['Кондиционер и климат-контроль', 'Обогреватель', 'Светонепроницаемые шторы', 'Wi-Fi', 'Вид на сад и лес']),
    ('Ванная комната', ['Собственный санузел', 'Душ', 'Фен', 'Тапочки', 'Туалетно-косметические принадлежности']),
    ('Кухня', ['Всё необходимое для приготовления еды', 'Холодильник', 'Микроволновка', 'Чайник, кофе и чай',
               'Столовые приборы', 'Обеденный стол']),
]
TERMS = [
    ('Заезд с 15:00 до 18:00, выезд в 11:00.', 'Круглосуточной стойки регистрации и заселения нет.'),
    ('Аванс 50%.', 'Аванс невозвратный, но возможен перенос даты и времени — не позднее чем за 7 суток до даты бронирования.'),
    ('Именинникам скидка 10%.', 'Действует на бронирование дома на 1 сутки: за 3 дня до дня рождения, в сам день и 3 дня после.'),
]
EXTRAS = [
    ('Барбекю-набор', ['Уголь (3 кг), розжиг, решётка, шампуры, опахало. Стоимость 500 ₽. '
                       'Решётка, шампуры и опахало даются в аренду.']),
    ('Вязанка дров', ['Стоимость 500 ₽.']),
    ('«Счастье у порога»', ['Мы приведём ваше любимое животное к дому, чтобы устроить поздравление, которое невозможно '
                            'забыть. Живые эмоции, тёплые объятия и кадры, которые захочется показать всем. Идеально для '
                            'дней рождения, годовщин, памятных дат и фотографий.',
                            'Длительность: 30 минут. Кролик — 2 000 ₽, козлик — 2 000 ₽, хаски — 3 500 ₽, северный олень — '
                            '3 500 ₽, альпака — 3 500 ₽, лошадь или пони — 3 500 ₽.']),
    ('Фотосессия', ['Атмосферные кадры от профессионального фотографа. А если захотите — пригласим пушистую модель: '
                    'альпаку, оленя, лошадь и других, чтобы сделать по-настоящему волшебные кадры. Стоимость 7 000 ₽ / час.']),
    ('Подарочный сертификат', ['Подарочный сертификат можно оформить по номеру %s.' % BOOK_PHONE]),
    ('«Романтик»', ['Лепестки роз, шампанское, фрукты и тишина загородного домика. Идеально для предложения руки и сердца, '
                    'годовщины или вечера, когда хочется побыть только вдвоём. А если захотите усилить момент — приведём '
                    'животное для сюрприза. Стоимость пакета 6 000 ₽.']),
]
FAQ = [
    ('Входные билеты в парк входят в стоимость?',
     ['Да, входные билеты входят в стоимость на всех гостей на все дни пребывания. Отдельно оплачиваются экспозиции: '
      'Хаски Остров, Северная деревня, Тропикариум, Крокодилляриум (оплачиваются однократно на все дни пребывания).']),
    ('Есть ли мангальная зона и входит ли она в стоимость?',
     ['Да, у каждого домика есть своя крытая мангальная зона со столом, лавочками, мангалом и освещением, также есть зоны '
      'с костровой чашей. Огонь в костровых и мангальных зонах гость разводит и контролирует самостоятельно. На месте можно '
      'приобрести барбекю-набор и вязанку дров.']),
    ('Во сколько заезд и выезд из домиков?',
     ['Заезд в 15:00, выезд в 11:00. На территорию фермы можно приехать до заселения, а после выселения остаться до '
      'закрытия парка.',
      'Такой интервал нужен для качественной уборки и подготовки домика и мангальной зоны. При возможности мы идём '
      'навстречу и готовы заселить пораньше или выселить попозже. В праздничные дни время может меняться.']),
    ('Есть ли доплата за гостей?',
     ['Стоимость домиков указана за двухместное размещение. Размещение дополнительного гостя — 2 000 ₽ за человека '
      '(в пределах вместимости домика). Дети до 3 лет проживают бесплатно, в домах Енота и Оленя мы предоставляем манеж. '
      'Размещение детей до 3 лет в доме Альпака невозможно. В праздничные дни цена может меняться.']),
    ('Какие условия переноса и оплаты?',
     ['Бесплатная отмена возможна через отдел бронирования не позднее чем за 7 дней до заезда.',
      'После бронирования с вами свяжется отдел бронирования, чтобы подтвердить заезд и выставить счёт на предоплату 50% '
      '(ссылкой или QR-кодом). Остальная часть оплачивается при заезде: через терминал, по QR-коду или наличными в кассе.']),
    ('Можно ли приехать со своими животными?', ['Нет, заселение с животными строго запрещено.']),
    ('Есть ли скидки и льготы?',
     ['Имениннику — скидка 10% на 1 ночь: действует за 3 дня до дня рождения, в сам день и 3 дня после. А ещё мы дарим '
      'именинникам подарки.',
      'Постоянным гостям — скидка 10%. Если вы останавливались у нас более 4 раз, расскажите об этом оператору (важно, '
      'чтобы все бронирования были с одного номера телефона).',
      'Гостям с инвалидностью — без доплаты за дополнительное место.']),
    ('Как добраться?',
     ['Мы находимся в 50 км от МКАД. Добраться можно по Ленинградскому или Дмитровскому шоссе и по М-11 «Нева». '
      '<a href="https://yandex.ru/maps/?ll=37.279235%2C56.177540&mode=routes&rtext=~56.177540%2C37.279235&rtt=auto&z=10" '
      'target="_blank" rel="noopener">Построить маршрут в Яндекс Картах</a>']),
]

HOUSES = [
    dict(
        code='dom-alpaka', name='Дом Альпака', gen='Дом Альпака', room='610213', photos=12, pos='50% 68%',
        tagline='Очаровательный дом с характером. Отличный выбор для пары или семьи',
        chips=['До 4 гостей', '30 м²', 'от 10 000 ₽ / сутки'],
        text=['Светлый интерьер с панорамными окнами в спальне и гостиной. Проектор в гостиной, собственная терраса и '
              'беседка с зоной барбекю — набор для барбекю и вязанку дров можно приобрести на месте.',
              'В домике отдельная спальня с двуспальной кроватью 160 см и кухня-гостиная с раскладным диваном и столовой '
              'группой. Есть всё необходимое для приготовления пищи.'],
        specs=[('До 4 гостей', 'вместимость'), ('30 м²', 'площадь дома'), ('Спальня', 'двуспальная кровать 160 см'),
               ('Кухня-гостиная', 'раскладной диван и столовая группа')],
        price=('10 000 ₽', '12 000 ₽'),
        guests='В коттедже возможно одновременное проживание до 4 человек. За каждого дополнительного человека взимается '
               'доплата 2 000 ₽ в сутки. Дети до 3 лет — бесплатно.',
        rules=['Размещение с животными не предусмотрено', 'В этом доме нет возможности поставить детскую кроватку'],
        desc='Дом Альпака на Зооферме Шихово: до 4 гостей, 30 м², панорамные окна, терраса и своя мангальная зона. '
             'Цены, условия и онлайн-бронирование.',
    ),
    dict(
        code='dom-enota', name='Дом Енота', gen='Дом Енота', room='530216', photos=12, pos='50% 52%',
        tagline='Уютный уголок посреди берёзовой рощи. Отличный выбор для пары или небольшой компании',
        chips=['До 4 гостей', '38 м²', 'от 12 000 ₽ / сутки'],
        text=['Светлый интерьер с панорамными окнами, собственная терраса, костровая зона и беседка с зоной барбекю — '
              'набор для барбекю и вязанку дров можно приобрести на месте.',
              'В домике отдельная спальня с двуспальной кроватью 160 см и кухня-гостиная с раскладным диваном и столовой '
              'группой. Есть всё необходимое для приготовления пищи.'],
        specs=[('До 4 гостей', 'и ребёнок до 3 лет бесплатно'), ('38 м²', 'площадь дома'),
               ('Спальня', 'двуспальная кровать 160 см'), ('Кухня-гостиная', 'раскладной диван и столовая группа')],
        price=('12 000 ₽', '14 000 ₽'),
        guests='В коттедже возможно одновременное проживание до 4 человек. За каждого дополнительного человека больше двух '
               'взимается доплата 2 000 ₽ в сутки. Дети до 3 лет — бесплатно.',
        rules=['Размещение с животными не предусмотрено', 'Размещение без детской кроватки'],
        desc='Дом Енота на Зооферме Шихово: до 4 гостей, 38 м², терраса, костровая и мангальная зоны в берёзовой роще. '
             'Цены, условия и онлайн-бронирование.',
    ),
    dict(
        code='dom-olenya', slug='arenda-eko-kottedzha-2', name='Дом Оленя', gen='Дом Оленя', room='530217', photos=12, pos='50% 62%',
        tagline='Место тишины и гармонии. Просторный дом для семьи или компании',
        chips=['До 5 гостей', '46 м²', 'от 12 000 ₽ / сутки'],
        text=['Панорамные окна спальни и гостиной выходят прямо на берёзовую рощу. Есть собственная беседка с зоной '
              'барбекю и костровая зона — набор для барбекю и вязанку дров можно приобрести на месте.',
              'В домике отдельная спальня с панорамным окном и двуспальной кроватью 160 см, кухня-гостиная с раскладным '
              'диваном, софой и столовой группой. Есть всё необходимое для приготовления пищи.'],
        specs=[('До 5 гостей', 'и ребёнок до 3 лет бесплатно'), ('46 м²', 'площадь дома'),
               ('Спальня', 'панорамное окно, кровать 160 см'), ('Кухня-гостиная', 'диван, софа и столовая группа')],
        price=('12 000 ₽', '14 000 ₽'),
        guests='В коттедже возможно одновременное проживание до 5 человек и ребёнка до 3 лет. За каждого дополнительного '
               'человека взимается доплата 2 000 ₽ в сутки. Дети до 3 лет — бесплатно.',
        rules=['Размещение с животными не предусмотрено'],
        desc='Дом Оленя на Зооферме Шихово: до 5 гостей, 46 м², панорамные окна на берёзовую рощу, беседка с барбекю и '
             'костровая зона. Цены, условия и онлайн-бронирование.',
    ),
]

# ---------------------------------------------------------------- куски лендинга
base_css = re.search(r'(?s)<style>(.*?)</style>', landing).group(1)
head_fonts = ''.join(re.findall(r'<link [^>]*fonts\.g[^>]*>', landing))
header = re.search(r'(?s)<header id="top">.*?</header>', landing).group(0)
footer = re.search(r'(?s)<footer id="contacts">.*?</footer>', landing).group(0)
# счётчик Метрики — тот же код, что на лендинге
metrika_head = re.search(r'(?s)<!-- Yandex\.Metrika counter -->.*?<!-- /Yandex\.Metrika counter -->', landing).group(0)
metrika_body = re.search(r'<noscript><div><img src="https://mc\.yandex\.ru/watch/.*?</noscript>\n', landing).group(0)


def relink(block):
    block = re.sub(r'href="#', 'href="../#', block)
    block = block.replace('src="img/', 'src="../img/')
    # на странице дома кнопка «Забронировать» в шапке и меню раскрывает модуль брони этого дома
    block, n = re.subn(r'<a class="btn" href="\.\./#rent">(?=Забронировать)',
                       '<a class="btn js-book" href="#booking">', block)
    return block


header, footer = relink(header), relink(footer)
assert header.count('js-book') == 2, header.count('js-book')

IC_PHOTO = re.search(r'(?s)<section id="gallery">\s*<h2>(<svg.*?</svg>)', landing).group(1)
IC_HOME = re.search(r'(?s)<section id="rent">\s*<h2>(<svg.*?</svg>)', landing).group(1)
IC_STAR = re.search(r'(?s)<section id="activities">\s*<h2>(<svg.*?</svg>)', landing).group(1)
IC_FAQ = re.search(r'(?s)<section id="faq">\s*<h2>(<svg.*?</svg>)', landing).group(1)
IC_RUB = ('<svg class="ic" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10"/>'
          '<path d="M10 17V7h3.2a2.8 2.8 0 0 1 0 5.6H8.4M8.4 15h5" fill="none" stroke="#f6f4e9" stroke-width="1.9" '
          'stroke-linecap="round" stroke-linejoin="round"/></svg>')
IC_LIST = ('<svg class="ic" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 2h9l5 5v13a2 2 0 0 1-2 2H6'
           'a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z"/><path d="M8 11h8M8 14.5h8M8 18h5" fill="none" stroke="#f6f4e9" '
           'stroke-width="1.8" stroke-linecap="round"/></svg>')

# ---------------------------------------------------------------- стили и скрипт
DOM_CSS = '''
/* ================= Страница дома (поверх стилей лендинга) ================= */
.dom main section{min-height:0!important}
.dom .hero{height:auto}
.back{display:inline-block;font-size:10px;font-weight:600;margin-bottom:9px;text-shadow:0 1px 3px rgba(0,0,0,.6)}
.back:hover{text-decoration:underline}
.dom .hero h1{font-size:34px;line-height:1;margin-bottom:9px}
.dom .hero p{width:340px}
.chips{list-style:none;display:flex;flex-wrap:wrap;gap:6px;padding:0;margin:0 0 14px}
.chips li{background:rgba(255,255,255,.93);color:#243811;border-radius:12px;padding:4px 10px;font-size:10px;font-weight:700}
.text p{max-width:670px;line-height:1.5;margin:0 0 8px}
.specs{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:14px}
.specs div{background:#f0f0d6;border-radius:8px;padding:10px 12px;line-height:1.35}
.specs b{display:block;font-size:13px;margin-bottom:2px;color:#2f4a10}
.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.card{background:#f8f6eb;border-radius:8px;box-shadow:0 2px 5px #0002;padding:12px 14px}
.card h3{margin-bottom:6px}
.card .facts{margin:0}
.facts li{padding-left:17px;text-indent:-17px}
.prices{display:grid;grid-template-columns:150px 150px 1fr;gap:16px}
.price{background:#f8f6eb;border-radius:8px;box-shadow:0 2px 5px #0002;padding:14px 12px;text-align:center;display:flex;flex-direction:column;justify-content:center}
.price b{display:block;font-size:22px;font-weight:800;color:#2f4a10;margin:5px 0;letter-spacing:-.4px;white-space:nowrap}
.price small{color:#5b6450;font-size:10px}
.incl{background:#f0f0d6;border-radius:8px;padding:12px 14px}
.incl h3{margin-bottom:6px}
.incl .facts{margin:0;line-height:1.4}
.incl .facts li{margin:4px 0}
.note{border-left:3px solid #639522;background:#f0f0d6;border-radius:0 8px 8px 0;padding:9px 12px;margin:14px 0 0;line-height:1.45}
.terms{list-style:none;padding:0;margin:0;display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.terms li{background:#f8f6eb;border-radius:8px;box-shadow:0 2px 5px #0002;padding:12px 14px;line-height:1.45}
.terms b{display:block;margin-bottom:3px;color:#2f4a10}
.rules{list-style:none;padding:0;margin:14px 0 0;display:flex;flex-wrap:wrap;gap:8px}
.rules li{border:1px solid #d9a39d;background:#fbeeec;color:#8f2018;border-radius:14px;padding:5px 12px;font-weight:700;font-size:10px}
.book{background:#dce29c;border-radius:15px;padding:18px 24px;scroll-margin-top:12px}
.book h2{font-size:20px;line-height:24px}
.book>p{font-size:12px;margin:4px 0 14px;max-width:440px;line-height:1.4}
.book .btn{height:32px;min-width:170px;font-size:11px}
.book .phone{margin:12px 0 0;font-size:11px}
.book .phone a{font-weight:800;white-space:nowrap}
.book-widget{display:none;margin-top:16px;background:#fff;border-radius:12px;padding:10px;position:relative;min-height:120px}
.book.open .book-widget{display:block}
.book.open .book-cta{display:none}
.faq.r3{grid-template-rows:repeat(3,auto)}
.faq.r4{grid-template-rows:repeat(4,auto)}
details p{line-height:1.45}
details a{text-decoration:underline}
.others .grid{grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
#light .nav{position:absolute;top:calc(50% - 20px);width:40px;height:40px;right:auto;font-size:26px;line-height:38px}
#light .nav.prev{left:8px}
#light .nav.next{left:auto;right:8px}

@media(max-width:600px){
  .dom .hero{height:auto!important;min-height:78vh!important;min-height:78svh!important}
  .back{font-size:14px;margin-bottom:12px}
  .dom .hero h1{font-size:36px}
  .dom .hero p{width:auto}
  .chips{gap:8px;margin-bottom:20px}
  .chips li{font-size:13px;padding:6px 12px;border-radius:15px}
  .text p{font-size:15px;line-height:1.55;margin-bottom:12px}
  .specs{grid-template-columns:1fr 1fr;gap:12px;margin-top:16px}
  .specs div{border-radius:14px;padding:14px;font-size:13.5px}
  .specs b{font-size:17px}
  .cards{grid-template-columns:1fr;gap:12px}
  .card{border-radius:18px;padding:16px 18px;box-shadow:0 6px 18px rgba(40,60,10,.12)}
  .card .facts,.incl .facts{font-size:15px;line-height:1.5}
  .facts li{padding-left:22px;text-indent:-22px}
  .facts li:before{font-size:16px;margin-right:8px}
  .prices{grid-template-columns:1fr 1fr;gap:12px}
  .price{border-radius:18px;padding:18px 10px;font-size:14px}
  .price b{font-size:24px}
  .price small{font-size:13px}
  .incl{grid-column:1/-1;border-radius:18px;padding:16px 18px}
  .note{font-size:14.5px;padding:12px 14px;border-radius:0 14px 14px 0}
  .terms{grid-template-columns:1fr;gap:12px}
  .terms li{border-radius:18px;padding:16px 18px;font-size:15px}
  .rules li{font-size:13.5px;padding:8px 14px;border-radius:18px}
  .book{padding:22px 18px;border-radius:22px;scroll-margin-top:16px}
  .book h2{font-size:22px;line-height:1.2}
  .book>p{font-size:15px;margin:8px 0 18px}
  .book .btn{width:100%;height:52px;font-size:16px;border-radius:26px}
  .book .phone{font-size:15px;margin-top:16px}
  .book-widget{margin:18px -8px 0;padding:6px;border-radius:14px}
  .others .grid{grid-template-columns:none}
  #light .nav{width:44px;height:44px}
}
'''

DOM_JS = r'''
(function(){
  var hero = document.querySelector('.hero'), widget = document.querySelector('.book-widget');

  /* Масштаб ПК-версии — как на лендинге */
  function fit(){
    /* ширину берём без полосы прокрутки, иначе правый край страницы обрезается */
    var pc = innerWidth > 600, scale = pc ? document.documentElement.clientWidth / 800 : 1;
    document.body.style.zoom = scale;
    hero.style.height = pc ? Math.max(300, innerHeight * 0.68 / scale) + 'px' : '';
    /* модуль бронирования рисуем в натуральную величину, без общего увеличения */
    if (widget) widget.style.zoom = pc ? 1 / scale : 1;
  }
  fit(); addEventListener('resize', fit);

  /* Плавающая кнопка: появляется, когда первый экран прокручен, и прячется у блока бронирования */
  var fab = document.querySelector('.fab'), book = document.getElementById('booking'), seen = { hero: true, book: false };
  function fabUpd(){ fab.classList.toggle('on', !seen.hero && !seen.book); }
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function(en){ seen.hero = en[0].isIntersecting; fabUpd(); }, { threshold: 0 }).observe(hero);
    new IntersectionObserver(function(en){ seen.book = en[0].isIntersecting; fabUpd(); }, { threshold: 0 }).observe(book);
  } else { fab.classList.add('on'); }

  /* Мобильное меню */
  var head = document.getElementById('top'), burger = document.getElementById('burger');
  function closeMenu(){ head.classList.remove('open'); burger.setAttribute('aria-expanded', false); }
  burger.addEventListener('click', function(){ burger.setAttribute('aria-expanded', head.classList.toggle('open')); });
  document.querySelectorAll('#m-menu a').forEach(function(a){ a.addEventListener('click', closeMenu); });
  document.addEventListener('click', function(e){ if (head.classList.contains('open') && !head.contains(e.target)) closeMenu(); });

  /* «Забронировать»: раскрываем модуль Bnovo только с этим домом */
  var inited = false;
  document.addEventListener('click', function(e){
    var btn = e.target.closest ? e.target.closest('.js-book') : null;
    if (!btn) return;
    e.preventDefault();
    if (typeof BookingIframe !== 'undefined') {
      book.classList.add('open');
      if (!inited) {
        inited = true;
        new BookingIframe({
          html_id: 'booking_iframe',
          uid: book.getAttribute('data-uid'),
          lang: 'ru',
          width: 'auto',
          height: 'auto',
          rooms: book.getAttribute('data-room'), /* только этот дом */
          IsMobile: '0',
          scroll_to_rooms: '0'
        }).init();
      }
    }
    book.scrollIntoView({ behavior: 'smooth', block: 'start' });
    /* если плавная прокрутка не довела до блока (фоновая вкладка, медленное устройство) — переходим сразу */
    setTimeout(function(){
      if (Math.abs(book.getBoundingClientRect().top) > 120) book.scrollIntoView({ block: 'start' });
    }, 1300);
  });

  /* Карусели: точки + стрелки (на телефоне) */
  document.querySelectorAll('[data-carousel]').forEach(function(track){
    var section = track.closest('section'), dotsBox = section.querySelector('[data-dots]');
    var per = +(track.getAttribute('data-per') || 1), items = track.children.length, prev, next, list;
    function pages(){ return Math.ceil(items / per); }
    function step(){ var cs = getComputedStyle(track); return track.clientWidth - (parseFloat(cs.paddingLeft) || 0) - (parseFloat(cs.paddingRight) || 0) + (parseFloat(cs.columnGap) || 0); }
    function current(){ var s = step(); return s > 0 ? Math.min(pages() - 1, Math.round(track.scrollLeft / s)) : 0; }
    function go(i){ track.scrollTo({ left: i * step(), behavior: 'smooth' }); }
    function update(){
      if (!list) return;
      var c = current();
      [].forEach.call(list.children, function(b, i){ b.classList.toggle('on', i === c); });
      prev.disabled = c === 0; next.disabled = c >= pages() - 1;
    }
    if (!dotsBox || pages() < 2) return;
    dotsBox.classList.add('has');
    prev = document.createElement('button'); prev.className = 'arrow'; prev.type = 'button'; prev.setAttribute('aria-label', 'Назад'); prev.textContent = '‹';
    next = document.createElement('button'); next.className = 'arrow'; next.type = 'button'; next.setAttribute('aria-label', 'Вперёд'); next.textContent = '›';
    list = document.createElement('div'); list.className = 'dots-list';
    for (var i = 0; i < pages(); i++) (function(i){
      var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Слайд ' + (i + 1));
      b.addEventListener('click', function(){ go(i); }); list.appendChild(b);
    })(i);
    prev.addEventListener('click', function(){ go(Math.max(0, current() - 1)); });
    next.addEventListener('click', function(){ go(Math.min(pages() - 1, current() + 1)); });
    dotsBox.appendChild(prev); dotsBox.appendChild(list); dotsBox.appendChild(next);
    track.addEventListener('scroll', function(){ requestAnimationFrame(update); }, { passive: true });
    update();
  });

  /* Галерея на ПК: стрелки листают по 5 фото */
  var gal = document.querySelector('.gallery'), gp = document.querySelector('.gal-prev'), gn = document.querySelector('.gal-next');
  function galUpd(){ gp.disabled = gal.scrollLeft < 5; gn.disabled = gal.scrollLeft + gal.clientWidth >= gal.scrollWidth - 5; }
  gp.addEventListener('click', function(){ gal.scrollBy({ left: -gal.clientWidth, behavior: 'smooth' }); });
  gn.addEventListener('click', function(){ gal.scrollBy({ left: gal.clientWidth, behavior: 'smooth' }); });
  gal.addEventListener('scroll', galUpd, { passive: true }); galUpd(); addEventListener('load', galUpd);

  /* Просмотр фото с перелистыванием */
  var d = document.getElementById('light'), big = d.querySelector('img'), shots = [].slice.call(gal.querySelectorAll('img')), cur = 0;
  function show(i){ cur = (i + shots.length) % shots.length; big.src = shots[cur].src; big.alt = shots[cur].alt; }
  shots.forEach(function(im, i){ im.addEventListener('click', function(){ show(i); d.showModal(); }); });
  d.querySelector('.close').onclick = function(){ d.close(); };
  d.querySelector('.prev').onclick = function(){ show(cur - 1); };
  d.querySelector('.next').onclick = function(){ show(cur + 1); };
  d.onclick = function(e){ if (e.target === d) d.close(); };
  d.addEventListener('keydown', function(e){ if (e.key === 'ArrowLeft') show(cur - 1); if (e.key === 'ArrowRight') show(cur + 1); });
})();
'''

# ---------------------------------------------------------------- шаблон страницы
esc = html.escape


def facts(items):
    return '<ul class="facts">' + ''.join('<li>%s</li>' % esc(i) for i in items) + '</ul>'


def details(items):
    out = []
    for q, ps in items:
        out.append('      <details><summary>%s</summary>%s</details>' % (esc(q), ''.join('<p>%s</p>' % p for p in ps)))
    return '\n'.join(out)


def card(h):
    return '''      <article>
        <img loading="lazy" alt="{name}" src="../img/{code}.jpg" style="object-position:{pos}"/>
        <div class="body"><h3>{name}</h3>
          {facts}
          <a class="btn" href="../{slug}/" data-dom="{code}">Подробнее →</a></div>
      </article>'''.format(name=esc(h['name']), code=h['code'], slug=h.get('slug', h['code']), pos=h['pos'],
                           facts=facts([h['chips'][0], 'Будни %s / сутки' % h['price'][0],
                                        'Выходные от %s / сутки' % h['price'][1]]))


def page(h):
    others = '\n'.join(card(o) for o in HOUSES if o is not h)
    gallery = '\n'.join('        <img %salt="%s — фото %d" src="../img/%s/%d.webp"/>'
                        % ('' if i <= 5 else 'loading="lazy" ', esc(h['name']), i, h['code'], i)
                        for i in range(1, h['photos'] + 1))
    hero_bg = ('linear-gradient(90deg,rgba(14,26,6,.82) 0%,rgba(14,26,6,.55) 36%,rgba(14,26,6,.08) 62%,rgba(14,26,6,0) 100%),'
               'linear-gradient(180deg,rgba(14,26,6,.5) 0%,rgba(14,26,6,0) 32%),url(../img/{code}.jpg)').format(code=h['code'])
    return '''<!DOCTYPE html>
<html lang="ru"><head><meta charset="utf-8"/><meta content="width=device-width, initial-scale=1" name="viewport"/>
<title>{name} — аренда домика на Зооферме Шихово</title>
<meta name="description" content="{desc}"/>
{fonts}
<link rel="stylesheet" href="../dom.css"/>
<style>@media(max-width:600px){{.dom .hero{{background-image:linear-gradient(180deg,rgba(15,25,8,.45) 0%,rgba(15,25,8,.05) 28%,rgba(15,25,8,.25) 55%,rgba(15,25,8,.85) 100%),url(../img/{code}.jpg)!important}}}}</style>
{metrika_head}</head>
<body class="dom" data-dom="{code}">
{metrika_body}{header}

<div class="hero" style="background-image:{hero_bg};background-position:{pos}">
  <div>
    <a class="back" href="../#rent">← Все домики</a>
    <h1>{name}</h1>
    <p>{tagline}</p>
    <ul class="chips">{chips}</ul>
    <a class="btn js-book" href="#booking">Забронировать →</a>
  </div>
</div>

<main>
  <section id="photos">
    <h2>{ic_photo}Фотографии</h2>
    <div class="gal-wrap">
      <div class="gallery" data-carousel data-per="2">
{gallery}
      </div>
      <button class="gal-btn gal-prev" type="button" aria-label="Предыдущие фото">‹</button>
      <button class="gal-btn gal-next" type="button" aria-label="Следующие фото">›</button>
    </div>
    <div class="dots" data-dots></div>
  </section>

  <section id="house" class="text">
    <h2>{ic_home}О доме</h2>
{text}
    <div class="specs">{specs}</div>
  </section>

  <section id="amenities">
    <h2>{ic_star}Что есть в доме</h2>
    <div class="cards">
{amenities}
    </div>
  </section>

  <section id="price">
    <h2>{ic_rub}Стоимость</h2>
    <div class="prices">
      <div class="price">Будни, пн–чт<b>{p1}</b><small>за сутки, 2 человека</small></div>
      <div class="price">Выходные, пт–вс<b>{p2}</b><small>за сутки, 2 человека</small></div>
      <div class="incl"><h3>В стоимость включено</h3>{included}</div>
    </div>
    <p class="note">{guests}</p>
  </section>

  <section id="terms">
    <h2>{ic_list}Условия бронирования</h2>
    <ul class="terms">{terms}</ul>
    <ul class="rules">{rules}</ul>
  </section>

  <section class="book" id="booking" data-room="{room}" data-uid="{uid}">
    <h2>Забронировать {gen}</h2>
    <p>Выберите даты и количество гостей — в модуле бронирования показан только этот дом.</p>
    <div class="book-cta"><a class="btn js-book" href="#booking">Забронировать →</a></div>
    <div class="book-widget">
      <div id="booking_iframe" style="position:relative;padding-bottom:30px">
        <div id="bn_iframe" style="position:absolute;right:0;bottom:0;font-size:12px;line-height:1em;opacity:.5;z-index:10;margin-top:10px">
          <a style="color:#808080!important;background:#fff!important" href="https://bnovo.ru/bnovo-mb/?utm_source=client_modul_br" id="bnovo_link" target="_blank" rel="noopener">Система управления отелем Bnovo ©</a>
        </div>
      </div>
    </div>
    <p class="phone">Вопросы по бронированию — по телефону и в мессенджере MAX: <a href="tel:{tel}">{phone}</a></p>
  </section>

  <section id="extras">
    <h2>{ic_star}Дополнительные услуги</h2>
    <div class="faq r3">
{extras}
    </div>
  </section>

  <section id="faq">
    <h2>{ic_faq}Вопросы и ответы</h2>
    <div class="faq r4">
{faq}
    </div>
  </section>

  <section id="others" class="others">
    <h2>{ic_home}Другие домики</h2>
    <div class="grid carousel" data-carousel>
{others}
    </div>
    <div class="dots" data-dots></div>
  </section>
</main>

{footer}

<a class="btn fab js-book" href="#booking">Забронировать →</a>

<dialog id="light"><button class="close" aria-label="Закрыть">×</button><button class="nav prev" aria-label="Предыдущее фото">‹</button><button class="nav next" aria-label="Следующее фото">›</button><img alt=""/></dialog>

<script src="https://widget.reservationsteps.ru/iframe/library/dist/booking_iframe.js"></script>
<script src="../dom.js"></script>
<script src="../goals.js"></script>
</body>
</html>
'''.format(
        name=esc(h['name']), gen=esc(h['gen']), code=h['code'], pos=h['pos'], desc=esc(h['desc']), fonts=head_fonts,
        header=header, footer=footer, metrika_head=metrika_head, metrika_body=metrika_body, hero_bg=hero_bg, tagline=esc(h['tagline']),
        chips=''.join('<li>%s</li>' % esc(c) for c in h['chips']),
        ic_photo=IC_PHOTO, ic_home=IC_HOME, ic_star=IC_STAR, ic_faq=IC_FAQ, ic_rub=IC_RUB, ic_list=IC_LIST,
        gallery=gallery,
        text='\n'.join('    <p>%s</p>' % esc(t) for t in h['text']),
        specs=''.join('<div><b>%s</b>%s</div>' % (esc(a), esc(b)) for a, b in h['specs']),
        amenities='\n'.join('      <div class="card"><h3>%s</h3>%s</div>' % (esc(t), facts(i)) for t, i in AMENITIES),
        p1=h['price'][0], p2=h['price'][1], included=facts(INCLUDED), guests=esc(h['guests']),
        terms=''.join('<li><b>%s</b>%s</li>' % (esc(a), esc(b)) for a, b in TERMS),
        rules=''.join('<li>%s</li>' % esc(r) for r in h['rules']),
        room=h['room'], uid=BNOVO_UID, tel=BOOK_TEL, phone=BOOK_PHONE,
        extras=details([(q, [esc(p) for p in ps]) for q, ps in EXTRAS]), faq=details(FAQ), others=others)


def write(rel, text):
    full = os.path.join(OUT, rel.replace('/', os.sep))
    os.makedirs(os.path.dirname(full), exist_ok=True)
    with open(full, 'w', encoding='utf-8', newline='\n') as f:
        f.write(text)
    print('ok', rel, len(text))


write('dom.css', '/* Стили лендинга аренды (копия из index.html) */\n' + base_css.strip() + '\n' + DOM_CSS)
write('dom.js', DOM_JS.lstrip())
for h in HOUSES:
    # адрес страницы — как у этого дома сейчас на сайте; картинки лежат по короткому коду
    write('%s/index.html' % h.get('slug', h['code']), page(h))
