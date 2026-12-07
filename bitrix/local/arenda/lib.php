<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * Данные и отрисовка страниц аренды. Всё содержимое берётся из трёх инфоблоков типа «Страница аренды».
 */
class Arenda
{
    const IBLOCK_TYPE = 'arenda';
    const IB_HOUSES = 'arenda_houses';   // Домики
    const IB_BLOCKS = 'arenda_blocks';   // Блоки страницы аренды
    const IB_FAQ = 'arenda_faq';         // Вопросы, условия, доп. услуги

    const CACHE_TTL = 600;
    const CACHE_DIR = '/arenda';

    const METRIKA_ID = 86667874;
    const BNOVO_UID = 'fbb8128d-62f6-4211-831f-5e2aa8e6e5a9';
    const PHONE = '+7 (495) 255-31-21';
    const PHONE_TEL = '+74952553121';
    const BOOK_PHONE = '+7 (925) 668-08-85';
    const BOOK_PHONE_TEL = '+79256680885';
    const SITE_NAME = 'Зооферма Шихово';

    /** Адрес раздела: /services/arenda/ или /services/arenda-new/ (предпросмотр) */
    public static $base = '/services/arenda/';

    /**
     * @return string|null готовая страница или null, если показывать нечего (откроется прежняя страница сайта)
     */
    public static function handle($prefix, $code)
    {
        $level = ob_get_level();
        try {
            if (!\Bitrix\Main\Loader::includeModule('iblock')) {
                return null;
            }
            self::$base = '/services/' . $prefix . '/';

            if ($code === '') {
                $data = self::landing();
                return $data ? self::render('landing', $data) : null;
            }

            $house = self::house($code);
            if (!$house || $house['bnovo'] === '') {
                return null;
            }
            $faq = self::faq();
            $others = array();
            foreach (self::houses() as $item) {
                if ($item['id'] !== $house['id'] && $item['bnovo'] !== '') {
                    $others[] = $item;
                }
            }
            return self::render('house', array(
                'h' => $house,
                'others' => $others,
                'terms' => isset($faq['terms']) ? $faq['terms'] : array(),
                'extras' => isset($faq['extras']) ? $faq['extras'] : array(),
                'faq' => isset($faq['faq_house']) ? $faq['faq_house'] : array(),
                'edit' => self::editUrl(self::IB_HOUSES, $house['id']),
            ));
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            if (function_exists('AddMessage2Log')) {
                AddMessage2Log('Arenda: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine(), 'arenda');
            }
            if (isset($_GET['arenda_debug']) && is_object($GLOBALS['USER']) && $GLOBALS['USER']->IsAdmin()) {
                return '<pre>' . htmlspecialcharsbx((string)$e) . '</pre>';
            }
            return null;
        }
    }

    /**
     * Шаблон сайта перед отдачей страницы переписывает все картинки на «ленивую» загрузку,
     * которой нужен его собственный скрипт. На наших страницах этого скрипта нет, поэтому
     * выключаем подмену (вызывается раньше обработчика шаблона)...
     */
    public static function lazyOff(&$content)
    {
        foreach (array_keys($GLOBALS) as $key) {
            if (strpos((string)$key, '_USE_LAZY_LOAD_') === 0) {
                $GLOBALS[$key] = false;
            }
        }
    }

    /** ...и на всякий случай возвращаем картинкам настоящий адрес, если подмена всё же произошла */
    public static function lazyUndo(&$content)
    {
        if (strpos($content, 'data-src=') === false && strpos($content, 'data-lazyload') === false) {
            return;
        }
        $fixed = preg_replace(
            array(
                '/(<img\b[^>]*?)\s+src="data:image\/gif;base64,[A-Za-z0-9+\/=]+"\s+data-src=/i',
                '/(<img\b[^>]*?)\s+class="lazyload\s*"/i',
                '/(<(?:img|div|a|li|span)\b[^>]*?)\s+data-lazyload(?=[\s>\/])/i',
            ),
            array('$1 src=', '$1', '$1'),
            $content
        );
        if (is_string($fixed)) {
            $content = $fixed;
        }
    }

    protected static function render($view, array $d)
    {
        require_once(__DIR__ . '/views/parts.php');
        ob_start();
        include(__DIR__ . '/views/' . $view . '.php');
        return ob_get_clean();
    }

    // ------------------------------------------------------------------ инфоблоки и кеш

    /** @return array код инфоблока => ID */
    public static function iblocks()
    {
        static $ids = null;
        if ($ids === null) {
            $ids = array();
            $res = CIBlock::GetList(array(), array('TYPE' => self::IBLOCK_TYPE, 'CHECK_PERMISSIONS' => 'N'));
            while ($row = $res->Fetch()) {
                $ids[$row['CODE']] = (int)$row['ID'];
            }
        }
        return $ids;
    }

    public static function iblockId($code)
    {
        $ids = self::iblocks();
        return isset($ids[$code]) ? $ids[$code] : 0;
    }

    /** Кеш с привязкой к инфоблоку: после правки в админке данные обновляются сразу */
    protected static function cached($key, $iblockCode, $callback)
    {
        $iblockId = self::iblockId($iblockCode);
        if (!$iblockId) {
            return null;
        }
        $cache = new CPHPCache();
        $cacheId = 'arenda_' . $key . '_' . $iblockId . '_' . SITE_ID;
        if ($cache->InitCache(self::CACHE_TTL, $cacheId, self::CACHE_DIR)) {
            $vars = $cache->GetVars();
            return $vars['d'];
        }
        $data = call_user_func($callback, $iblockId);
        if ($cache->StartDataCache()) {
            if (defined('BX_COMP_MANAGED_CACHE')) {
                global $CACHE_MANAGER;
                $CACHE_MANAGER->StartTagCache(self::CACHE_DIR);
                $CACHE_MANAGER->RegisterTag('iblock_id_' . $iblockId);
                $CACHE_MANAGER->EndTagCache();
            }
            $cache->EndDataCache(array('d' => $data));
        }
        return $data;
    }

    // ------------------------------------------------------------------ вспомогательное

    /** Значение свойства как строка */
    protected static function pv(array $props, $code)
    {
        if (!isset($props[$code])) {
            return '';
        }
        $v = isset($props[$code]['~VALUE']) ? $props[$code]['~VALUE'] : $props[$code]['VALUE'];
        if (is_array($v)) {
            $v = reset($v);
        }
        return trim((string)$v);
    }

    /** Значения множественного свойства как список строк */
    protected static function pvList(array $props, $code)
    {
        if (!isset($props[$code])) {
            return array();
        }
        $v = isset($props[$code]['~VALUE']) ? $props[$code]['~VALUE'] : $props[$code]['VALUE'];
        $out = array();
        foreach ((array)$v as $item) {
            $item = trim((string)$item);
            if ($item !== '') {
                $out[] = $item;
            }
        }
        return $out;
    }

    /** Множественное свойство с описанием: список пар [значение, описание] */
    protected static function pvPairs(array $props, $code)
    {
        if (!isset($props[$code])) {
            return array();
        }
        $values = (array)(isset($props[$code]['~VALUE']) ? $props[$code]['~VALUE'] : $props[$code]['VALUE']);
        if (isset($props[$code]['~DESCRIPTION'])) {
            $descr = (array)$props[$code]['~DESCRIPTION'];
        } else {
            $descr = array();
            foreach ((array)(isset($props[$code]['DESCRIPTION']) ? $props[$code]['DESCRIPTION'] : array()) as $k => $text) {
                $descr[$k] = htmlspecialcharsback((string)$text);
            }
        }
        $out = array();
        foreach ($values as $k => $value) {
            $value = trim((string)$value);
            if ($value !== '') {
                $out[] = array($value, isset($descr[$k]) ? trim((string)$descr[$k]) : '');
            }
        }
        return $out;
    }

    /** Картинка, уменьшенная до нужного размера (без обрезки) */
    protected static function pic($fileId, $size)
    {
        $fileId = (int)$fileId;
        if ($fileId <= 0) {
            return '';
        }
        $res = CFile::ResizeImageGet($fileId, array('width' => $size, 'height' => $size), BX_RESIZE_IMAGE_PROPORTIONAL, false);
        if (is_array($res) && !empty($res['src'])) {
            return $res['src'];
        }
        return (string)CFile::GetPath($fileId);
    }

    /** Текст из поля с редактором: HTML отдаём как есть, обычный текст — абзацами */
    protected static function rich($text, $type)
    {
        $text = trim((string)$text);
        if ($text === '') {
            return '';
        }
        if (strtolower((string)$type) === 'html') {
            return stripos($text, '<p') === false && stripos($text, '<ul') === false && stripos($text, '<div') === false
                ? '<p>' . $text . '</p>'
                : $text;
        }
        $out = '';
        foreach (preg_split('/\R\s*\R/u', $text) as $para) {
            $para = trim($para);
            if ($para !== '') {
                $out .= '<p>' . nl2br(htmlspecialcharsbx($para)) . '</p>';
            }
        }
        return $out;
    }

    /** Позиция кадра вида «50% 60%»; всё прочее отбрасываем */
    protected static function pos($value)
    {
        return preg_match('/^\d{1,3}% \d{1,3}%$/', (string)$value) ? (string)$value : '';
    }

    /** Заголовок и описание из вкладки «SEO» элемента */
    protected static function seo($iblockId, $elementId)
    {
        $out = array('title' => '', 'description' => '');
        if (class_exists('\Bitrix\Iblock\InheritedProperty\ElementValues')) {
            $ipv = new \Bitrix\Iblock\InheritedProperty\ElementValues($iblockId, $elementId);
            $values = $ipv->getValues();
            $out['title'] = isset($values['ELEMENT_META_TITLE']) ? trim((string)$values['ELEMENT_META_TITLE']) : '';
            $out['description'] = isset($values['ELEMENT_META_DESCRIPTION']) ? trim((string)$values['ELEMENT_META_DESCRIPTION']) : '';
        }
        return $out;
    }

    /** Ссылка «править в админке» — только тем, у кого есть право изменять инфоблок */
    public static function editUrl($iblockCode, $elementId = 0)
    {
        global $USER;
        $iblockId = self::iblockId($iblockCode);
        if (!$iblockId || !is_object($USER) || !$USER->IsAuthorized() || CIBlock::GetPermission($iblockId) < 'W') {
            return '';
        }
        if ($elementId) {
            return '/bitrix/admin/iblock_element_edit.php?IBLOCK_ID=' . $iblockId . '&type=' . self::IBLOCK_TYPE . '&ID=' . (int)$elementId . '&lang=ru';
        }
        return '/bitrix/admin/iblock_admin.php?type=' . self::IBLOCK_TYPE . '&lang=ru&admin=N';
    }

    protected static function elements($iblockId)
    {
        return CIBlockElement::GetList(
            array('SORT' => 'ASC', 'ID' => 'ASC'),
            array('IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y', 'CHECK_PERMISSIONS' => 'N'),
            false,
            false,
            array('ID', 'IBLOCK_ID', 'IBLOCK_SECTION_ID', 'NAME', 'CODE', 'SORT', 'PREVIEW_PICTURE', 'DETAIL_PICTURE',
                'PREVIEW_TEXT', 'PREVIEW_TEXT_TYPE', 'DETAIL_TEXT', 'DETAIL_TEXT_TYPE')
        );
    }

    protected static function sectionCodes($iblockId)
    {
        $map = array();
        $res = CIBlockSection::GetList(array('SORT' => 'ASC'), array('IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'CHECK_PERMISSIONS' => 'N'), false, array('ID', 'CODE'));
        while ($row = $res->Fetch()) {
            $map[(int)$row['ID']] = (string)$row['CODE'];
        }
        return $map;
    }

    // ------------------------------------------------------------------ дома

    /** Все активные дома по порядку сортировки */
    public static function houses()
    {
        $list = self::cached('houses', self::IB_HOUSES, function ($iblockId) {
            $list = array();
            $res = Arenda::elements($iblockId);
            while ($ob = $res->GetNextElement()) {
                $list[] = Arenda::mapHouse($ob->GetFields(), $ob->GetProperties(), $iblockId);
            }
            return $list;
        });
        return is_array($list) ? $list : array();
    }

    public static function house($code)
    {
        foreach (self::houses() as $house) {
            if ($house['code'] === $code) {
                return $house;
            }
        }
        return null;
    }

    public static function mapHouse(array $f, array $p, $iblockId)
    {
        $name = (string)$f['~NAME'];
        $picId = (int)$f['PREVIEW_PICTURE'];
        $price1 = self::pv($p, 'PRICE1');
        $price2 = self::pv($p, 'PRICE2');
        $guests = self::pv($p, 'GUESTS');
        $area = self::pv($p, 'AREA');

        // строки в карточке: свои, если заполнены, иначе собираем из вместимости и цен
        $facts = self::pvList($p, 'FACTS');
        if (!$facts) {
            if ($guests !== '') {
                $facts[] = $guests;
            }
            if ($price1 !== '') {
                $facts[] = 'Будни ' . $price1 . ' / сутки';
            }
            if ($price2 !== '') {
                $facts[] = 'Выходные от ' . $price2 . ' / сутки';
            }
        }
        $chips = array();
        foreach (array($guests, $area, $price1 !== '' ? 'от ' . $price1 . ' / сутки' : '') as $chip) {
            if ($chip !== '') {
                $chips[] = $chip;
            }
        }

        $photos = array();
        $photoIds = isset($p['PHOTOS']['VALUE']) ? (array)$p['PHOTOS']['VALUE'] : array();
        $photoDescr = isset($p['PHOTOS']['~DESCRIPTION']) ? (array)$p['PHOTOS']['~DESCRIPTION'] : array();
        $n = 0;
        foreach ($photoIds as $k => $fileId) {
            $src = self::pic($fileId, 900);
            if ($src === '') {
                continue;
            }
            $n++;
            $alt = isset($photoDescr[$k]) ? trim((string)$photoDescr[$k]) : '';
            $photos[] = array(
                'src' => $src,
                'big' => self::pic($fileId, 2000),
                'alt' => $alt !== '' ? $alt : $name . ' — фото ' . $n,
            );
        }

        $seo = self::seo($iblockId, (int)$f['ID']);

        return array(
            'id' => (int)$f['ID'],
            'name' => $name,
            'code' => (string)$f['CODE'],
            'tagline' => trim(strip_tags((string)$f['~PREVIEW_TEXT'])),
            'about' => self::rich($f['~DETAIL_TEXT'], $f['DETAIL_TEXT_TYPE']),
            'card' => self::pic($picId, 900),
            'hero' => self::pic($picId, 2400),
            'pos' => self::pos(self::pv($p, 'PIC_POS')),
            'bnovo' => preg_replace('/[^0-9,]/', '', self::pv($p, 'BNOVO')),
            'guests' => $guests,
            'area' => $area,
            'price1' => $price1,
            'price2' => $price2,
            'facts' => $facts,
            'chips' => $chips,
            'specs' => self::pvPairs($p, 'SPECS'),
            'amenities' => array(
                'В доме' => self::pvList($p, 'AM_HOME'),
                'Ванная комната' => self::pvList($p, 'AM_BATH'),
                'Кухня' => self::pvList($p, 'AM_KITCHEN'),
            ),
            'included' => self::pvList($p, 'INCLUDED'),
            'guests_note' => self::pv($p, 'GUESTS_NOTE'),
            'rules' => self::pvList($p, 'RULES'),
            'photos' => $photos,
            'seo_title' => $seo['title'] !== '' ? $seo['title'] : $name . ' — аренда домика на Зооферме Шихово',
            'seo_description' => $seo['description'],
        );
    }

    // ------------------------------------------------------------------ блоки страницы аренды

    /** Элементы инфоблока «Блоки страницы», разложенные по коду раздела */
    public static function blocks()
    {
        $data = self::cached('blocks', self::IB_BLOCKS, function ($iblockId) {
            $sections = Arenda::sectionCodes($iblockId);
            $out = array();
            $res = Arenda::elements($iblockId);
            while ($ob = $res->GetNextElement()) {
                $f = $ob->GetFields();
                $p = $ob->GetProperties();
                $sectionId = (int)$f['IBLOCK_SECTION_ID'];
                if (!isset($sections[$sectionId])) {
                    continue;
                }
                $out[$sections[$sectionId]][] = Arenda::mapBlock($f, $p, $iblockId);
            }
            return $out;
        });
        return is_array($data) ? $data : array();
    }

    public static function mapBlock(array $f, array $p, $iblockId)
    {
        $picId = (int)$f['PREVIEW_PICTURE'];
        $pic2Id = (int)$f['DETAIL_PICTURE'];
        $rating = (int)self::pv($p, 'RATING');
        $item = array(
            'id' => (int)$f['ID'],
            'name' => (string)$f['~NAME'],
            'code' => (string)$f['CODE'],
            'text' => trim((string)$f['~PREVIEW_TEXT']),
            'html' => self::rich($f['~PREVIEW_TEXT'], $f['PREVIEW_TEXT_TYPE']),
            'img' => self::pic($picId, 900),
            'img_big' => self::pic($picId, 2400),
            'img2' => self::pic($pic2Id, 1200),
            'pos' => self::pos(self::pv($p, 'PIC_POS')),
            'facts' => self::pvList($p, 'FACTS'),
            'link' => self::pv($p, 'LINK'),
            'icon' => isset($p['ICON']['VALUE_XML_ID']) ? (string)$p['ICON']['VALUE_XML_ID'] : '',
            'rating' => $rating >= 1 && $rating <= 5 ? $rating : 5,
        );
        if ($item['code'] === 'hero') {
            $item['seo'] = self::seo($iblockId, $item['id']);
        }
        return $item;
    }

    // ------------------------------------------------------------------ вопросы, условия, доп. услуги

    /** Элементы инфоблока «Вопросы и условия» по коду раздела: список [заголовок, текст] */
    public static function faq()
    {
        $data = self::cached('faq', self::IB_FAQ, function ($iblockId) {
            $sections = Arenda::sectionCodes($iblockId);
            $out = array();
            $res = Arenda::elements($iblockId);
            while ($ob = $res->GetNextElement()) {
                $f = $ob->GetFields();
                $sectionId = (int)$f['IBLOCK_SECTION_ID'];
                if (!isset($sections[$sectionId])) {
                    continue;
                }
                $out[$sections[$sectionId]][] = array(
                    'q' => (string)$f['~NAME'],
                    'text' => trim(strip_tags((string)$f['~PREVIEW_TEXT'])),
                    'html' => Arenda::rich($f['~PREVIEW_TEXT'], $f['PREVIEW_TEXT_TYPE']),
                );
            }
            return $out;
        });
        return is_array($data) ? $data : array();
    }

    // ------------------------------------------------------------------ страница аренды целиком

    protected static function landing()
    {
        $blocks = self::blocks();
        $houses = self::houses();
        if (!$blocks && !$houses) {
            return null;
        }
        $texts = array();
        foreach (isset($blocks['texts']) ? $blocks['texts'] : array() as $item) {
            $texts[$item['code']] = $item;
        }
        $hero = isset($texts['hero']) ? $texts['hero'] : array();
        $about = isset($texts['about']) ? $texts['about'] : array();
        $faq = self::faq();

        $title = !empty($hero['name']) ? $hero['name'] : 'Аренда коттеджей и зон отдыха на Зооферме Шихово';
        $seo = isset($hero['seo']) ? $hero['seo'] : array('title' => '', 'description' => '');

        return array(
            'seo_title' => $seo['title'] !== '' ? $seo['title'] : $title,
            'seo_description' => $seo['description'],
            'hero' => array(
                'title' => $title,
                'subtitle' => isset($hero['text']) ? trim(strip_tags($hero['text'])) : '',
                'bg' => isset($hero['img_big']) ? $hero['img_big'] : '',
                'bg_m' => !empty($hero['img2']) ? $hero['img2'] : (isset($hero['img_big']) ? $hero['img_big'] : ''),
            ),
            'houses' => $houses,
            'zones' => isset($blocks['zones']) ? $blocks['zones'] : array(),
            'activities' => isset($blocks['activities']) ? $blocks['activities'] : array(),
            'benefits' => isset($blocks['benefits']) ? $blocks['benefits'] : array(),
            'gallery' => isset($blocks['gallery']) ? $blocks['gallery'] : array(),
            'reviews' => isset($blocks['reviews']) ? $blocks['reviews'] : array(),
            'about' => array(
                'title' => !empty($about['name']) ? $about['name'] : '',
                'html' => isset($about['html']) ? $about['html'] : '',
            ),
            'faq' => isset($faq['faq_arenda']) ? $faq['faq_arenda'] : array(),
            'edit' => self::editUrl(self::IB_BLOCKS),
        );
    }
}
