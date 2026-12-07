#!/bin/sh
# Сквозная локальная проверка версии для Битрикса на имитации ядра:
# установка -> подключение к /services/index.php -> запросы страниц -> отключение.
# Запуск (из папки novaya-stranica, в Linux/WSL): sh _sborka/bitrix_stub/run.sh
set -e
HERE="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$HERE/../.." && pwd)"
STUB="${TMPDIR:-/tmp}/arenda_stub_root"
OUT="$ROOT/bitrix/_preview"

rm -rf "$STUB"
mkdir -p "$STUB/bitrix/modules/main/include" "$STUB/bitrix/php_interface" "$STUB/services" "$OUT"
cp "$HERE/prolog_before.php" "$STUB/bitrix/modules/main/include/prolog_before.php"
echo '<?php /* конец запроса */' > "$STUB/bitrix/modules/main/include/epilog_after.php"
cp -r "$ROOT/bitrix/local" "$STUB/local"
# прежняя страница раздела услуг: начинается так же, как на сайте
printf '<?\nrequire($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");\n?>OLD-BITRIX-PAGE' > "$STUB/services/index.php"
printf '<?php echo "[шапка сайта]";' > "$STUB/bitrix/header.php"

php_run() { # $1 = адрес, $2 = действие установщика, остальное — файл
  REQUEST_URI="$1" ACTION="$2" DOCROOT="$STUB" php -d display_errors=1 -d error_reporting=E_ALL -d short_open_tag=On -r '
    $_SERVER["DOCUMENT_ROOT"] = getenv("DOCROOT");
    $_SERVER["REQUEST_URI"] = getenv("REQUEST_URI");
    $_SERVER["HTTP_HOST"] = "test.local";
    if (getenv("ACTION") !== "") { $_POST["action"] = getenv("ACTION"); }
    chdir(dirname($argv[1]));
    require $argv[1];
  ' "$3"
}

echo "== 1. установка данных"
php_run /local/arenda/install/ data "$STUB/local/arenda/install/index.php" > "$OUT/install-1.html"
grep -o '<li class="[a-z]*">[^<]*' "$OUT/install-1.html" | sed 's/<li class="//;s/">/: /' | awk -F: '{c[$1]++} END {for (k in c) print "   " k ": " c[k]}'
grep -o '<li class="fail">[^<]*' "$OUT/install-1.html" | sed 's/<li class="fail">/   ОШИБКА: /' || true

echo "== 2. повторная установка (ничего не должно добавиться)"
php_run /local/arenda/install/ data "$STUB/local/arenda/install/index.php" > "$OUT/install-2.html"
echo "   добавлено: $(grep -c '<li class="ok">Добавлено' "$OUT/install-2.html" || true), ошибок: $(grep -c '<li class="fail">' "$OUT/install-2.html" || true)"

echo "== 3. до подключения раздел услуг работает по-старому"
php_run /services/arenda-new/ "" "$STUB/services/index.php" | head -c 60; echo

echo "== 4. подключение"
php_run /local/arenda/install/ hook_on "$STUB/local/arenda/install/index.php" | grep -o '<li class="[a-z]*">[^<]*' | sed 's/<li class="//;s/">/: /;s/^/   /'
echo "   начало /services/index.php: $(head -c 130 "$STUB/services/index.php" | tr '\n' ' ')"
ls "$STUB/bitrix/php_interface/arenda_backup/" | sed 's/^/   копия: /'

echo "== 5. страницы"
for url in /services/arenda-new/ /services/arenda-new/dom-alpaka/ /services/arenda-new/dom-enota/ /services/arenda-new/arenda-eko-kottedzha-2/ /services/arenda/dom-alpaka/; do
  name=$(echo "$url" | sed 's#^/services/##;s#/$##;s#/#_#g')
  php_run "$url" "" "$STUB/services/index.php" > "$OUT/stub_$name.html" 2> "$OUT/stub_$name.err" || true
  echo "   $url -> $(wc -c < "$OUT/stub_$name.html") байт, title: $(grep -o '<title>[^<]*' "$OUT/stub_$name.html" | sed 's/<title>//'), предупреждений PHP: $(grep -c -E 'Warning|Notice|Deprecated|Fatal|LOG\[' "$OUT/stub_$name.html" "$OUT/stub_$name.err" | awk -F: '{s+=$2} END {print s}')"
done

echo "== 6. чужие адреса уходят на прежнюю страницу"
for url in /services/arenda-new/shater/ /services/arenda-new/dom-lisa/ /services/arenda/zabronirovat/ /services/ekskursii/ "/services/arenda-new/arenda-tematicheskoy-yurty%20Roza%20Vetrov/"; do
  echo "   $url -> $(php_run "$url" "" "$STUB/services/index.php" 2>&1 | head -c 70)"
done

echo "== 7. гость не видит ссылку «править в админке»"
echo "   админ: $(grep -c 'arenda-edit' "$OUT/stub_arenda-new.html"), гость: $(STUB_GUEST=1 php_run /services/arenda-new/ "" "$STUB/services/index.php" | grep -c 'class="arenda-edit"' || true)"

echo "== 8. отключение"
php_run /local/arenda/install/ hook_off "$STUB/local/arenda/install/index.php" | grep -o '<li class="[a-z]*">[^<]*' | sed 's/<li class="//;s/">/: /;s/^/   /'
echo "   /services/index.php совпадает с исходным: $(printf '<?\nrequire($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");\n?>OLD-BITRIX-PAGE' | cmp -s - "$STUB/services/index.php" && echo да || echo НЕТ)"
