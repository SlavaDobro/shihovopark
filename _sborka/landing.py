# -*- coding: utf-8 -*-
"""Лендинг аренды: выносит встроенные картинки в файлы и вносит правки по ТЗ.

usage: python -I landing.py <src.html> <out_dir>
"""
import base64
import os
import re
import shutil
import sys

SRC, OUT = sys.argv[1], sys.argv[2]
d = open(SRC, encoding='utf-8').read()

NAMES = [
    'hero',
    'dom-alpaka', 'dom-enota', 'dom-olenya',
    'zona-mangal', 'zona-yurta', 'zona-shater', 'zona-roza-vetrov',
    'act-zooferma', 'act-loshadi', 'act-ekskursii', 'act-razvlecheniya',
    'gal-1', 'gal-2', 'gal-3', 'gal-4', 'gal-5', 'gal-6', 'gal-7', 'gal-8',
]
os.makedirs(os.path.join(OUT, 'img'), exist_ok=True)
it = iter(NAMES)


def save(m):
    name = next(it)
    data = base64.b64decode(m.group(1))
    assert data[:2] == b'\xff\xd8', name
    with open(os.path.join(OUT, 'img', name + '.jpg'), 'wb') as f:
        f.write(data)
    return 'img/%s.jpg' % name


d, n = re.subn(r'data:image/jpeg;base64,([A-Za-z0-9+/=]+)', save, d)
assert n == len(NAMES), n


def once(old, new, count=1):
    global d
    assert d.count(old) == count, (old[:60], d.count(old))
    d = d.replace(old, new)


# ТЗ, п. 1: в УТП указать 35 гектаров
once('Территория 15 га', 'Территория 35 га')

# ТЗ, п. 2: «Подробнее» в карточке дома открывает страницу дома
# Адреса страниц домов — те же, что у них сейчас на сайте (/services/arenda/<адрес>/)
for name, url, dom in (('Дом Альпака', 'dom-alpaka/', 'dom-alpaka'), ('Дом Енота', 'dom-enota/', 'dom-enota'),
                       ('Дом Оленя', 'arenda-eko-kottedzha-2/', 'dom-olenya')):
    pat = re.compile(r'(<article>\s*<img alt="%s".*?<a class="btn" href=")#contacts(">Подробнее →</a>)' % name, re.S)
    d, n = pat.subn(lambda m: m.group(1) + url + '" data-dom="' + dom + m.group(2), d)
    assert n == 1, name

# Зоны отдыха: «Подробнее» открывает страницу зоны на сайте (а не прокручивает в подвал)
for name, url in (('Большая мангальная зона', 'bolshaya-mangalnaya-zona/'),
                  ('Тематическая юрта', 'arenda-tematicheskoy-yurty/'),
                  ('Шатёр', 'shater/'),
                  ('Тематическая юрта «Роза ветров»', 'arenda-tematicheskoy-yurty%20Roza%20Vetrov/')):
    pat = re.compile(r'(<article>\s*<img alt="%s".*?<a class="btn" href=")#contacts(">Подробнее →</a>)' % name, re.S)
    d, n = pat.subn(lambda m: m.group(1) + url + m.group(2), d)
    assert n == 1, name

# Дополнительные возможности: «+» открывает соответствующий раздел сайта
for name, url in (('Посещение зоофермы', '/services/vkhodnye-bilety-2/'),
                  ('Катания на лошадях', '/services/kataniya/kataniya-loshadi-i-poni/'),
                  ('Экскурсии по парку', '/services/ekskursii/'),
                  ('Развлечения для детей и взрослых', '/services/attraktsiony/')):
    pat = re.compile(r'(<article><img alt="%s".*?<a class="btn" href=")#contacts(" aria-label=")Подробнее(">)' % name, re.S)
    d, n = pat.subn(lambda m: m.group(1) + url + m.group(2) + 'Подробнее: ' + name.lower() + m.group(3), d)
    assert n == 1, name

# Меню: «Животные» ведёт на страницу животных, а не в тот же блок, что «Развлечения»
once('<a href="#activities">Животные</a>', '<a href="/animals/">Животные</a>', count=2)
assert d.count('href="#contacts"') == 2, d.count('href="#contacts"')   # остались только пункты меню «Контакты»

# Масштаб ПК-версии считаем по ширине без полосы прокрутки, иначе правый край страницы обрезается на её ширину
once('var scale = innerWidth > 600 ? innerWidth / 800 : 1;',
     'var scale = innerWidth > 600 ? document.documentElement.clientWidth / 800 : 1;')

# ТЗ: бронирование — на странице дома. Общие кнопки «Забронировать» ведут к карточкам домов,
# а не на старую страницу брони, где показаны все дома сразу
once('href="https://shihovopark.ru/services/arenda/zabronirovat/"', 'href="#rent"', count=4)

# Логотип: вместо нарисованного «Шихово Парк» — щит «зооферма Шихово» с основного сайта
shutil.copyfile(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'logo.png'),
                os.path.join(OUT, 'img', 'logo.png'))
d, n = re.subn(r'(?s)<a class="brand" href="#top" aria-label="Шихово Парк">.*?</a>',
               '<a class="brand" href="#top" aria-label="Зооферма Шихово">'
               '<img src="img/logo.png" alt="Зооферма Шихово" width="947" height="990"/></a>', d)
assert n == 2, n
once('</style>', '''
/* --- Логотип зоофермы: щит свисает с верхнего края, как на основном сайте --- */
.brand{align-self:flex-start;margin:-10px 0 -28px;text-shadow:none}
.brand img{width:50px;height:auto;display:block;filter:drop-shadow(0 2px 5px rgba(0,0,0,.3))}
footer .brand{align-self:center;margin:0}
footer .brand img{width:46px;filter:none}
@media(max-width:600px){
  .brand{margin:-12px 0 -34px}
  .brand img{width:64px}
  footer .brand{align-self:flex-start;margin:0}
  footer .brand img{width:66px}
}
</style>''')

# Название в текстах — как на логотипе: «Зооферма Шихово» вместо «Шихово Парк»
once('в Шихово Парке', 'на Зооферме Шихово', count=4)      # title, заголовок первого экрана, «ещё ярче», «О парке»
once('Почему стоит выбрать Шихово Парк?', 'Почему стоит выбрать Зооферму Шихово?')
once('Шихово Парк - это уникальное место', 'Зооферма Шихово - это уникальное место')
once('Как добраться до Шихово Парка?', 'Как добраться до Зоофермы Шихово?')
once('© 2026 Шихово Парк.', '© 2026 Зооферма Шихово.')
assert 'Шихово Парк' not in d and 'Шихово<br>Парк' not in d

# Яндекс Метрика: тот же счётчик, что на основном сайте, плюс цели на кнопки
METRIKA_ID = 86667874
METRIKA_HEAD = '''<!-- Yandex.Metrika counter -->
<script type="text/javascript">
   (function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
   m[i].l=1*new Date();
   for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
   k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})
   (window, document, "script", "https://mc.yandex.ru/metrika/tag.js", "ym");

   ym(%d, "init", {
        clickmap:true,
        trackLinks:true,
        accurateTrackBounce:true,
        webvisor:true
   });
</script>
<!-- /Yandex.Metrika counter -->
''' % METRIKA_ID
METRIKA_BODY = ('<noscript><div><img src="https://mc.yandex.ru/watch/%d" style="position:absolute; left:-9999px;" alt="" />'
                '</div></noscript>\n' % METRIKA_ID)
GOALS_JS = '''/* Цели Яндекс Метрики для страниц аренды. В Метрике для каждой нужна цель типа «JavaScript-событие»
   с тем же идентификатором: arenda_podrobnee, arenda_bron_open, arenda_bron_main, arenda_tel */
(function(){
  var ID = %d;
  function goal(name, params){ if (typeof ym === 'function') ym(ID, 'reachGoal', name, params || {}); }
  document.addEventListener('click', function(e){
    var a = e.target.closest ? e.target.closest('a') : null;
    if (!a) return;
    var href = a.getAttribute('href') || '', dom = a.getAttribute('data-dom');
    if (href.indexOf('tel:') === 0) goal('arenda_tel');                         /* клик по телефону */
    else if (a.classList.contains('js-book')) goal('arenda_bron_open', { dom: document.body.getAttribute('data-dom') }); /* «Забронировать» на странице дома */
    else if (dom && a.classList.contains('btn')) goal('arenda_podrobnee', { dom: dom });  /* «Подробнее» в карточке дома */
    else if (href === '#rent' && a.classList.contains('btn')) goal('arenda_bron_main');      /* общая «Забронировать» на странице аренды */
  }, true);
})();
''' % METRIKA_ID
once('</head>', METRIKA_HEAD + '</head>')
once('<body>', '<body>\n' + METRIKA_BODY)
once('</body>', '<script src="goals.js"></script>\n</body>')
with open(os.path.join(OUT, 'goals.js'), 'w', encoding='utf-8', newline='\n') as f:
    f.write(GOALS_JS)

# картинки ниже первого экрана грузятся по мере прокрутки
d = re.sub(r'<img alt="(?!Дом )', '<img loading="lazy" alt="', d)

with open(os.path.join(OUT, 'index.html'), 'w', encoding='utf-8', newline='\n') as f:
    f.write(d)
print('index.html', len(d), 'bytes;', n, 'ok;', len(NAMES), 'images')
