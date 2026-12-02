# -*- coding: utf-8 -*-
"""Проверка ссылок на страницах аренды.

Файлы и якоря внутри папки проверяются на диске; ссылки на остальные страницы сайта
(они отдаются Битриксом) — запросом к сайту.

usage: python -I check_links.py <arenda_dir> [адрес сайта, по умолчанию https://test.zerobounce.ru]
"""
import io
import os
import posixpath
import re
import sys
import urllib.request

sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')
ROOT = sys.argv[1]
SITE = (sys.argv[2] if len(sys.argv) > 2 else 'https://test.zerobounce.ru').rstrip('/')
PREFIX = '/services/arenda/'          # где папка лежит на сайте
pages = ['index.html'] + ['%s/index.html' % d for d in ('dom-alpaka', 'dom-enota', 'arenda-eko-kottedzha-2')]
html = {p: open(os.path.join(ROOT, p), encoding='utf-8').read() for p in pages}
ids = {p: set(re.findall(r'\bid="([^"]+)"', t)) for p, t in html.items()}
bad = total = 0
site_pages = {}
for p, t in html.items():
    base = posixpath.dirname(p)
    refs = re.findall(r'(?:href|src)="([^"]+)"', t) + re.findall(r'url\((?!["\']?data:)["\']?([^)"\']+)', t)
    ext = set()
    for r in refs:
        if re.match(r'(https?:)?//|tel:|mailto:|data:', r):
            if r.startswith('http'):
                ext.add(re.sub(r'^https?://([^/]+).*', r'\1', r))
            continue
        total += 1
        path, _, frag = r.partition('#')
        if path.startswith('/'):                       # страница сайта от корня
            site_pages.setdefault(path, p)
            continue
        target = posixpath.normpath(posixpath.join(base, path)) if path else p
        if target == '.':
            target = 'index.html'
        elif path.endswith('/'):
            target += '/index.html'
        if not os.path.isfile(os.path.join(ROOT, *target.split('/'))):
            if path.endswith('/') and not target.startswith('..'):   # соседняя страница раздела на сайте
                site_pages.setdefault(PREFIX + target[:-len('index.html')], p)
            else:
                bad += 1
                print('НЕТ ФАЙЛА  %-24s %s' % (p, r))
            continue
        if frag and target in ids and frag not in ids[target]:
            bad += 1
            print('НЕТ ЯКОРЯ  %-24s %s' % (p, r))
    print('%-34s внешние адреса: %s' % (p, ', '.join(sorted(ext))))

print('страницы сайта (%s):' % SITE)
for path in sorted(site_pages):
    try:
        req = urllib.request.Request(SITE + path, headers={'User-Agent': 'Mozilla/5.0'})
        code = urllib.request.urlopen(req, timeout=40).getcode()
    except Exception as e:                              # noqa: BLE001
        code = getattr(e, 'code', e)
    if code != 200:
        bad += 1
    print('  %s  %s' % (code, path))
print('проверено ссылок и файлов: %d, ошибок: %d' % (total, bad))
