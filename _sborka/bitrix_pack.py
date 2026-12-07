# -*- coding: utf-8 -*-
"""Готовит версию для Битрикса из собранных статических страниц.

Берёт из services/arenda стили, скрипты, значки и содержимое и раскладывает в bitrix/local/arenda:
  assets/        стили, скрипты, логотип
  views/icons.php значки (SVG)
  install/data.json и install/img/ — содержимое для первичного наполнения инфоблоков

PHP-файлы (router.php, lib.php, views/*.php, install/index.php) пишутся руками и здесь не трогаются.

usage (из папки novaya-stranica): python -I _sborka/bitrix_pack.py
"""
import html
import io
import json
import os
import re
import shutil
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
SRC = os.path.join(ROOT, 'services', 'arenda')
OUT = os.path.join(ROOT, 'bitrix', 'local', 'arenda')


def read(*parts):
    with io.open(os.path.join(*parts), encoding='utf-8') as f:
        return f.read()


def write(rel, text):
    full = os.path.join(OUT, *rel.split('/'))
    os.makedirs(os.path.dirname(full), exist_ok=True)
    with io.open(full, 'w', encoding='utf-8', newline='\n') as f:
        f.write(text)
    print('ok', rel, len(text))


def once(text, old, new, count=1):
    assert text.count(old) == count, (old[:70], text.count(old))
    return text.replace(old, new)


landing = read(SRC, 'index.html')

# ------------------------------------------------------------------ стили и скрипты
EXTRA_CSS = '''
/* ================= Версия для Битрикса ================= */
/* число колонок и строк берётся из количества элементов в админке */
.hero h1{max-width:345px}
.dom .hero h1{max-width:520px}
@media(min-width:601px){
  .benefits{grid-template-columns:repeat(var(--cols,6),1fr)}
  .specs{grid-template-columns:repeat(var(--cols,4),1fr)}
  .cards{grid-template-columns:repeat(var(--cols,3),1fr)}
  .terms{grid-template-columns:repeat(var(--cols,3),1fr)}
  .faq{grid-template-rows:repeat(var(--rows,6),auto)}
}
@media(max-width:600px){
  .hero h1,.dom .hero h1{max-width:none}
}
/* ссылка «править в админке» — видна только редакторам */
.arenda-edit{position:fixed;left:10px;bottom:10px;z-index:60;background:#243811;color:#fff;font-weight:600;font-size:8px;
  padding:6px 10px;border-radius:12px;box-shadow:0 3px 10px #0005;opacity:.9}
.arenda-edit:hover{opacity:1}
@media(max-width:600px){.arenda-edit{font-size:13px;padding:8px 13px;border-radius:18px;left:auto;right:12px;top:72px;bottom:auto}}
'''
write('assets/arenda.css', read(SRC, 'dom.css') + EXTRA_CSS)

script = re.search(r'(?s)<script>\s*(\(function\(\)\{.*?\}\)\(\);)\s*</script>', landing).group(1)
# в просмотре фото показываем большую версию, а не уменьшенную
script = once(script, "d.querySelector('img').src = i.src;", "d.querySelector('img').src = i.getAttribute('data-big') || i.src;")
write('assets/landing.js', script + '\n')

house_js = read(SRC, 'dom.js')
house_js = once(house_js, 'big.src = shots[cur].src;', "big.src = shots[cur].getAttribute('data-big') || shots[cur].src;")
write('assets/house.js', house_js)
write('assets/goals.js', read(SRC, 'goals.js'))
os.makedirs(os.path.join(OUT, 'assets', 'img'), exist_ok=True)
shutil.copyfile(os.path.join(HERE, 'logo.png'), os.path.join(OUT, 'assets', 'img', 'logo.png'))

# ------------------------------------------------------------------ данные домов из houses.py
src = read(HERE, 'houses.py')
head = src.split('# ---------------------------------------------------------------- куски лендинга')[0]
ns = {'__name__': 'houses_data'}
argv = sys.argv
sys.argv = ['houses.py', SRC]
exec(compile(head, 'houses.py', 'exec'), ns)
sys.argv = argv
tail = src.split('# ---------------------------------------------------------------- куски лендинга')[1]
ic_rub = re.search(r"IC_RUB = \((.*?)\)\nIC_LIST", tail, re.S).group(1)
ic_list = re.search(r"IC_LIST = \((.*?)\)\n\n", tail, re.S).group(1)
IC_RUB = eval('(' + ic_rub + ')')
IC_LIST = eval('(' + ic_list + ')')

# ------------------------------------------------------------------ значки
def h2_icon(section_id):
    return re.search(r'(?s)<section id="%s">\s*<h2>(<svg.*?</svg>)' % section_id, landing).group(1)


benefit_icons = re.findall(r'<div><b>(<svg.*?</svg>)</b>([^<]+)</div>', landing)
assert len(benefit_icons) == 6, len(benefit_icons)
BENEFIT_KEYS = ['tree', 'paw', 'hat', 'party', 'bench', 'heart']
icons = {
    'home': h2_icon('rent'), 'zones': h2_icon('zones'), 'star': h2_icon('activities'), 'camera': h2_icon('gallery'),
    'reviews': h2_icon('reviews'), 'faq': h2_icon('faq'), 'rub': IC_RUB, 'list': IC_LIST,
    'avatar': re.search(r'(?s)(<svg class="avatar".*?</svg>)', landing).group(1),
    'fox': re.search(r'(?s)<div class="fox-art"[^>]*>\s*(<svg.*?</svg>)', landing).group(1),
    'foliage': '\n'.join(re.findall(r'(?s)<svg class="foliage".*?</svg>', landing)),
}
for key, (svg, _text) in zip(BENEFIT_KEYS, benefit_icons):
    icons['benefit_' + key] = svg


def php_str(s):
    return "'" + s.replace('\\', '\\\\').replace("'", "\\'") + "'"


write('views/icons.php',
      "<?php\nif (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {\n    die();\n}\n"
      "/* Значки страниц аренды. Файл собирается скриптом _sborka/bitrix_pack.py */\nreturn array(\n"
      + ''.join('    %s => %s,\n' % (php_str(k), php_str(v)) for k, v in icons.items()) + ");\n")

# ------------------------------------------------------------------ содержимое лендинга
def text(s):
    return html.unescape(re.sub(r'\s+', ' ', re.sub(r'<br\s*/?>', ' ', s))).strip()


def block(section_id):
    return re.search(r'(?s)<section id="%s">(.*?)</section>' % section_id, landing).group(1)


def img_name(src_attr):
    return src_attr.split('/')[-1]


zones = []
for art in re.findall(r'(?s)<article>(.*?)</article>', block('zones')):
    zones.append({
        'name': text(re.search(r'<h3>(.*?)</h3>', art).group(1)),
        'img': img_name(re.search(r'src="([^"]+)"', art).group(1)),
        'pos': (re.search(r'object-position:([^"]+)"', art) or [None, ''])[1],
        'facts': [text(x) for x in re.findall(r'<li>(.*?)</li>', art)],
        'link': '/services/arenda/' + re.search(r'<a class="btn" href="([^"]+)"', art).group(1),
    })
assert len(zones) == 4

activities = []
for art in re.findall(r'(?s)<article>(.*?)</article>', block('activities')):
    activities.append({
        'name': text(re.search(r'<h3>(.*?)</h3>', art).group(1)),
        'img': img_name(re.search(r'src="([^"]+)"', art).group(1)),
        'pos': (re.search(r'object-position:([^"]+)"', art) or [None, ''])[1],
        'link': re.search(r'<a class="btn" href="([^"]+)"', art).group(1),
    })
assert len(activities) == 4

gallery = []
for alt, src_attr, rest in re.findall(r'<img loading="lazy" alt="([^"]*)" src="(img/gal-[^"]+)"([^>]*)/>', block('gallery')):
    gallery.append({'name': html.unescape(alt), 'img': img_name(src_attr),
                    'pos': (re.search(r'object-position:([^"]+)"', rest) or [None, ''])[1]})
assert len(gallery) == 8, len(gallery)

about = block('about')
review = re.search(r'(?s)<div class="review">.*?</svg>\s*<div>(.*?)<div class="stars">', landing).group(1)
faq_arenda = [re.sub(r'^\d+\.\s*', '', text(q)) for q in re.findall(r'<summary>(.*?)</summary>', block('faq'))]
assert len(faq_arenda) == 12

hero = re.search(r'(?s)<div class="hero".*?<h1>(.*?)</h1>\s*<p>(.*?)</p>', landing)

HOUSES = ns['HOUSES']
data = {
    'houses': [{
        'code': h.get('slug', h['code']), 'img': h['code'], 'name': h['name'], 'bnovo': h['room'], 'pos': h['pos'],
        'tagline': h['tagline'], 'about': h['text'], 'guests': h['chips'][0], 'area': h['chips'][1],
        'price1': h['price'][0], 'price2': h['price'][1], 'specs': [list(s) for s in h['specs']],
        'guests_note': h['guests'], 'rules': h['rules'], 'photos': h['photos'], 'seo_description': h['desc'],
        'seo_title': '%s — аренда домика на Зооферме Шихово' % h['name'],
    } for h in HOUSES],
    'soon': [{'code': 'dom-lisa', 'name': 'Дом Лиса', 'facts': ['Скоро открытие']}],
    'amenities': {'AM_HOME': ns['AMENITIES'][0][1], 'AM_BATH': ns['AMENITIES'][1][1], 'AM_KITCHEN': ns['AMENITIES'][2][1]},
    'included': ns['INCLUDED'],
    'terms': [list(t) for t in ns['TERMS']],
    'extras': [[q, [html.escape(p, quote=False) for p in ps]] for q, ps in ns['EXTRAS']],
    'faq_house': [[q, ps] for q, ps in ns['FAQ']],
    'faq_arenda': faq_arenda,
    'faq_arenda_answer': 'Информация уточняется у администрации парка.',
    'hero': {'title': text(hero.group(1)), 'subtitle': text(hero.group(2)), 'img': 'hero.jpg', 'img_mobile': 'dom-enota.jpg'},
    'about': {'title': text(re.search(r'<h2>(.*?)</h2>', about).group(1)),
              'paragraphs': [text(p) for p in re.findall(r'(?s)<p>(.*?)</p>', about)]},
    'zones': zones,
    'activities': activities,
    'benefits': [{'name': text(t), 'icon': k} for k, (_svg, t) in zip(BENEFIT_KEYS, benefit_icons)],
    'gallery': gallery,
    'reviews': [{'name': 'Гость парка', 'text': text(review).strip('«»'), 'rating': 5}],
}
write('install/data.json', json.dumps(data, ensure_ascii=False, indent=1))

# ------------------------------------------------------------------ картинки для наполнения
img_out = os.path.join(OUT, 'install', 'img')
if os.path.isdir(img_out):
    shutil.rmtree(img_out)
shutil.copytree(os.path.join(SRC, 'img'), img_out, ignore=shutil.ignore_patterns('logo.png', '*.webp'))
# фото домов — в JPEG (готовит _sborka/webp2jpg.php): WebP ядро Битрикса не уменьшает
photos = os.path.join(HERE, 'bitrix_photos')
assert os.path.isdir(photos), 'сначала: php _sborka/webp2jpg.php services/arenda/img _sborka/bitrix_photos'
shutil.copytree(photos, img_out, dirs_exist_ok=True)
n = sum(len(files) for _d, _s, files in os.walk(img_out))
print('ok install/img: %d файлов' % n)
