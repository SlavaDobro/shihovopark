<?php
/**
 * Новая страница аренды и страницы домов.
 *
 * Подключается первой строкой в /services/index.php (это делает установщик).
 * Обрабатывает адреса:
 *   /services/arenda/            — страница аренды
 *   /services/arenda/<код>/      — страница дома из инфоблока «Домики»
 *   /services/arenda-new/...     — те же страницы для предпросмотра
 *
 * Если адрес не наш, дом не найден или что-то пошло не так — файл просто возвращает
 * управление, и страница открывается как раньше, средствами шаблона сайта.
 */

if (defined('ARENDA_ROUTER_DONE')) {
    return;
}
define('ARENDA_ROUTER_DONE', true);

$arendaPath = (string)parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH);
if (!preg_match('#^/services/(arenda|arenda-new)/(?:([^/]+)/)?$#', $arendaPath, $arendaMatch)) {
    unset($arendaPath, $arendaMatch);
    return;
}

require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');
require_once(__DIR__ . '/lib.php');

$arendaHtml = Arenda::handle($arendaMatch[1], isset($arendaMatch[2]) ? rawurldecode($arendaMatch[2]) : '');
unset($arendaPath, $arendaMatch);

if ($arendaHtml === null) {
    unset($arendaHtml);
    return;
}

// шаблон сайта подменяет картинки на «ленивую» загрузку — для наших страниц отключаем (см. Arenda::lazyOff)
AddEventHandler('main', 'OnEndBufferContent', array('Arenda', 'lazyOff'), 1);
AddEventHandler('main', 'OnEndBufferContent', array('Arenda', 'lazyUndo'), 100000);

echo $arendaHtml;
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php');
die();
