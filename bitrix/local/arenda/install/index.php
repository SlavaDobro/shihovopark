<?php
/**
 * Установщик новой страницы аренды. Открывается в браузере администратором сайта:
 *   /local/arenda/install/
 *
 * 1. Создаёт тип инфоблоков «Страница аренды», три инфоблока, их свойства и разделы,
 *    наполняет содержимым и картинками из папки install/. Уже существующее не трогает —
 *    запускать можно повторно.
 * 2. Подключает страницы к разделу услуг: добавляет одну строку в начало /services/index.php
 *    (с резервной копией) и умеет убрать её обратно.
 *
 * После установки папку /local/arenda/install/ можно удалить.
 */
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

global $USER, $APPLICATION;

header('Content-Type: text/html; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow');

if (!is_object($USER) || !$USER->IsAdmin()) {
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Установка страницы аренды</title>'
        . '<p style="font:16px Arial;margin:40px">Эта страница доступна только администратору сайта. '
        . '<a href="/bitrix/admin/">Войдите в админку</a> и откройте её снова.</p>';
    require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php');
    die();
}

@set_time_limit(600);

class ArendaInstaller
{
    const TYPE = 'arenda';
    const HOOK = '<?php require_once($_SERVER["DOCUMENT_ROOT"]."/local/arenda/router.php"); /* новая страница аренды */ ?>';

    public $log = array();
    public $errors = 0;
    protected $data = array();
    protected $imgDir = '';

    public function __construct()
    {
        $this->imgDir = __DIR__ . '/img/';
        $json = @file_get_contents(__DIR__ . '/data.json');
        $this->data = $json ? json_decode($json, true) : array();
    }

    protected function ok($text)
    {
        $this->log[] = array('ok', $text);
    }

    protected function skip($text)
    {
        $this->log[] = array('skip', $text);
    }

    protected function fail($text)
    {
        $this->errors++;
        $this->log[] = array('fail', $text);
    }

    // ------------------------------------------------------------------ шаг 1: инфоблоки и содержимое

    public function installData()
    {
        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            $this->fail('Не подключился модуль «Информационные блоки»');
            return;
        }
        if (!$this->data) {
            $this->fail('Не найден или не читается файл install/data.json');
            return;
        }
        if (!$this->createType()) {
            return;
        }
        $siteId = $this->siteId();

        // --- Домики
        $houses = $this->createIblock('arenda_houses', 'Домики', 10, $siteId, '/services/arenda/#ELEMENT_CODE#/', true);
        if ($houses) {
            $this->createProps($houses, array(
                array('BNOVO', 'ID категории в Bnovo', 'S', array('HINT' => 'Число из кабинета Bnovo. Без него у дома нет своей страницы и кнопки «Подробнее»')),
                array('GUESTS', 'Вместимость', 'S', array('HINT' => 'Например: До 4 гостей')),
                array('AREA', 'Площадь', 'S', array('HINT' => 'Например: 30 м²')),
                array('PRICE1', 'Цена в будни (пн–чт)', 'S', array('HINT' => 'Например: 10 000 ₽')),
                array('PRICE2', 'Цена в выходные (пт–вс)', 'S', array('HINT' => 'Например: 12 000 ₽')),
                array('SPECS', 'Характеристики: заголовок и пояснение', 'S', array('MULTIPLE' => 'Y', 'WITH_DESCRIPTION' => 'Y', 'MULTIPLE_CNT' => 2)),
                array('AM_HOME', 'Оснащение: в доме', 'S', array('MULTIPLE' => 'Y', 'MULTIPLE_CNT' => 2)),
                array('AM_BATH', 'Оснащение: ванная комната', 'S', array('MULTIPLE' => 'Y', 'MULTIPLE_CNT' => 2)),
                array('AM_KITCHEN', 'Оснащение: кухня', 'S', array('MULTIPLE' => 'Y', 'MULTIPLE_CNT' => 2)),
                array('INCLUDED', 'В стоимость включено', 'S', array('MULTIPLE' => 'Y', 'MULTIPLE_CNT' => 2, 'COL_COUNT' => 90)),
                array('GUESTS_NOTE', 'Про доплату за гостей', 'S', array('ROW_COUNT' => 3, 'COL_COUNT' => 90)),
                array('RULES', 'Ограничения', 'S', array('MULTIPLE' => 'Y', 'MULTIPLE_CNT' => 2, 'COL_COUNT' => 60)),
                array('PHOTOS', 'Фотографии', 'F', array('MULTIPLE' => 'Y', 'WITH_DESCRIPTION' => 'Y', 'FILE_TYPE' => 'jpg, jpeg, png, webp, gif')),
                array('FACTS', 'Строки в карточке (если пусто — берутся из вместимости и цен)', 'S', array('MULTIPLE' => 'Y', 'MULTIPLE_CNT' => 2)),
                array('PIC_POS', 'Положение кадра главного фото', 'S', array('HINT' => 'Необязательно. Например: 50% 60%')),
            ));
            $this->fillHouses($houses);
        }

        // --- Блоки страницы аренды
        $blocks = $this->createIblock('arenda_blocks', 'Блоки страницы аренды', 20, $siteId, '', false);
        if ($blocks) {
            $this->createProps($blocks, array(
                array('FACTS', 'Строки под названием (для зон отдыха)', 'S', array('MULTIPLE' => 'Y', 'MULTIPLE_CNT' => 2)),
                array('LINK', 'Ссылка кнопки', 'S', array('COL_COUNT' => 90, 'HINT' => 'Адрес страницы, например /services/arenda/shater/')),
                array('ICON', 'Значок (для преимуществ)', 'L', array('VALUES' => array(
                    array('VALUE' => 'Дерево', 'XML_ID' => 'tree', 'SORT' => 10),
                    array('VALUE' => 'Лапа', 'XML_ID' => 'paw', 'SORT' => 20),
                    array('VALUE' => 'Шапочка выпускника', 'XML_ID' => 'hat', 'SORT' => 30),
                    array('VALUE' => 'Хлопушка', 'XML_ID' => 'party', 'SORT' => 40),
                    array('VALUE' => 'Скамейка', 'XML_ID' => 'bench', 'SORT' => 50),
                    array('VALUE' => 'Сердце', 'XML_ID' => 'heart', 'SORT' => 60),
                ))),
                array('RATING', 'Оценка, звёзд (для отзывов)', 'N', array()),
                array('PIC_POS', 'Положение кадра фото', 'S', array('HINT' => 'Необязательно. Например: 50% 60%')),
            ));
            $sections = $this->createSections($blocks, array(
                'texts' => 'Первый экран и тексты',
                'zones' => 'Зоны отдыха',
                'activities' => 'Дополнительные возможности',
                'benefits' => 'Преимущества',
                'gallery' => 'Галерея',
                'reviews' => 'Отзывы',
            ));
            $this->fillBlocks($blocks, $sections);
        }

        // --- Вопросы, условия, услуги
        $faq = $this->createIblock('arenda_faq', 'Вопросы, условия, услуги', 30, $siteId, '', false);
        if ($faq) {
            $sections = $this->createSections($faq, array(
                'faq_arenda' => 'Вопросы — страница аренды',
                'faq_house' => 'Вопросы — страницы домов',
                'extras' => 'Дополнительные услуги',
                'terms' => 'Условия бронирования',
            ));
            $this->fillFaq($faq, $sections);
        }

        $this->clearCache();
    }

    protected function siteId()
    {
        $by = 'sort';
        $order = 'asc';
        $first = '';
        $res = CSite::GetList($by, $order, array('ACTIVE' => 'Y'));
        while ($site = $res->Fetch()) {
            if ($first === '') {
                $first = $site['LID'];
            }
            if ($site['DEF'] === 'Y') {
                return $site['LID'];
            }
        }
        return $first !== '' ? $first : 's1';
    }

    protected function createType()
    {
        if (CIBlockType::GetByID(self::TYPE)->Fetch()) {
            $this->skip('Тип инфоблоков «Страница аренды» уже есть');
            return true;
        }
        $type = new CIBlockType();
        $ok = $type->Add(array(
            'ID' => self::TYPE,
            'SECTIONS' => 'Y',
            'IN_RSS' => 'N',
            'SORT' => 450,
            'LANG' => array(
                'ru' => array('NAME' => 'Страница аренды', 'SECTION_NAME' => 'Разделы', 'ELEMENT_NAME' => 'Элементы'),
                'en' => array('NAME' => 'Rent page', 'SECTION_NAME' => 'Sections', 'ELEMENT_NAME' => 'Elements'),
            ),
        ));
        if (!$ok) {
            $this->fail('Не создан тип инфоблоков: ' . $type->LAST_ERROR);
            return false;
        }
        $this->ok('Создан тип инфоблоков «Страница аренды»');
        return true;
    }

    protected function createIblock($code, $name, $sort, $siteId, $detailUrl, $codeRequired)
    {
        $row = CIBlock::GetList(array(), array('TYPE' => self::TYPE, 'CODE' => $code, 'CHECK_PERMISSIONS' => 'N'))->Fetch();
        if ($row) {
            $this->skip('Инфоблок «' . $name . '» уже есть (ID ' . $row['ID'] . ')');
            return (int)$row['ID'];
        }
        $ib = new CIBlock();
        $id = $ib->Add(array(
            'ACTIVE' => 'Y',
            'NAME' => $name,
            'CODE' => $code,
            'IBLOCK_TYPE_ID' => self::TYPE,
            'SITE_ID' => array($siteId),
            'SORT' => $sort,
            'GROUP_ID' => array('2' => 'R'),
            'LIST_PAGE_URL' => '/services/arenda/',
            'SECTION_PAGE_URL' => '/services/arenda/',
            'DETAIL_PAGE_URL' => $detailUrl !== '' ? $detailUrl : '/services/arenda/',
            'INDEX_ELEMENT' => 'N',
            'INDEX_SECTION' => 'N',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'VERSION' => 1,
        ));
        if (!$id) {
            $this->fail('Не создан инфоблок «' . $name . '»: ' . $ib->LAST_ERROR);
            return 0;
        }
        if ($codeRequired) {
            // адрес страницы дома строится из символьного кода: делаем его обязательным и уникальным
            $fields = CIBlock::GetFields($id);
            $fields['CODE']['IS_REQUIRED'] = 'Y';
            $fields['CODE']['DEFAULT_VALUE'] = array(
                'UNIQUE' => 'Y', 'TRANSLITERATION' => 'Y', 'TRANS_LEN' => 100, 'TRANS_CASE' => 'L',
                'TRANS_SPACE' => '-', 'TRANS_OTHER' => '-', 'TRANS_EAT' => 'Y', 'USE_GOOGLE' => 'N',
            );
            CIBlock::SetFields($id, $fields);
        }
        $this->ok('Создан инфоблок «' . $name . '» (ID ' . $id . ')');
        return (int)$id;
    }

    protected function createProps($iblockId, array $props)
    {
        $sort = 100;
        foreach ($props as $prop) {
            list($code, $name, $type, $extra) = $prop;
            $sort += 100;
            if (CIBlockProperty::GetList(array(), array('IBLOCK_ID' => $iblockId, 'CODE' => $code))->Fetch()) {
                continue;
            }
            $fields = array_merge(array(
                'IBLOCK_ID' => $iblockId,
                'NAME' => $name,
                'CODE' => $code,
                'ACTIVE' => 'Y',
                'SORT' => $sort,
                'PROPERTY_TYPE' => $type,
                'MULTIPLE' => 'N',
                'COL_COUNT' => 50,
            ), $extra);
            $ibp = new CIBlockProperty();
            if (!$ibp->Add($fields)) {
                $this->fail('Не создано свойство ' . $code . ': ' . $ibp->LAST_ERROR);
            } else {
                $this->ok('Свойство «' . $name . '»');
            }
        }
    }

    /** @return array код раздела => ID */
    protected function createSections($iblockId, array $sections)
    {
        $ids = array();
        $sort = 0;
        foreach ($sections as $code => $name) {
            $sort += 100;
            $row = CIBlockSection::GetList(array(), array('IBLOCK_ID' => $iblockId, '=CODE' => $code, 'CHECK_PERMISSIONS' => 'N'), false, array('ID'))->Fetch();
            if ($row) {
                $ids[$code] = (int)$row['ID'];
                continue;
            }
            $bs = new CIBlockSection();
            $id = $bs->Add(array('IBLOCK_ID' => $iblockId, 'NAME' => $name, 'CODE' => $code, 'SORT' => $sort, 'ACTIVE' => 'Y'));
            if (!$id) {
                $this->fail('Не создан раздел «' . $name . '»: ' . $bs->LAST_ERROR);
                continue;
            }
            $ids[$code] = (int)$id;
            $this->ok('Раздел «' . $name . '»');
        }
        return $ids;
    }

    protected function file($name)
    {
        $path = $this->imgDir . $name;
        if (!is_file($path)) {
            $this->fail('Нет картинки install/img/' . $name);
            return null;
        }
        $file = CFile::MakeFileArray($path);
        if (!is_array($file)) {
            $this->fail('Не читается картинка install/img/' . $name);
            return null;
        }
        $file['MODULE_ID'] = 'iblock';
        return $file;
    }

    protected function paragraphs(array $items)
    {
        $out = '';
        foreach ($items as $text) {
            $out .= '<p>' . $text . '</p>';
        }
        return $out;
    }

    /** Добавляет элемент, если такого ещё нет (ищет по внешнему коду) */
    protected function addElement($iblockId, $xmlId, array $fields, array $props = array(), array $seo = array())
    {
        $row = CIBlockElement::GetList(array(), array('IBLOCK_ID' => $iblockId, '=XML_ID' => $xmlId, 'CHECK_PERMISSIONS' => 'N'), false, false, array('ID'))->Fetch();
        if ($row) {
            return (int)$row['ID'];
        }
        $fields = array_merge(array('IBLOCK_ID' => $iblockId, 'XML_ID' => $xmlId, 'ACTIVE' => 'Y', 'SORT' => 500), $fields);
        foreach (array('PREVIEW_PICTURE', 'DETAIL_PICTURE') as $pic) {
            if (array_key_exists($pic, $fields) && !$fields[$pic]) {
                unset($fields[$pic]);
            }
        }
        if ($props) {
            $fields['PROPERTY_VALUES'] = $props;
        }
        if ($seo) {
            $fields['IPROPERTY_TEMPLATES'] = $seo;
        }
        $el = new CIBlockElement();
        $id = $el->Add($fields, false, false, false);
        if (!$id) {
            $this->fail('Не добавлен элемент «' . $fields['NAME'] . '»: ' . $el->LAST_ERROR);
            return 0;
        }
        $this->ok('Добавлено: ' . $fields['NAME']);
        return (int)$id;
    }

    protected function fillHouses($iblockId)
    {
        $d = $this->data;
        $sort = 0;
        foreach ($d['houses'] as $h) {
            $sort += 100;
            $photos = array();
            for ($i = 1; $i <= (int)$h['photos']; $i++) {
                $file = $this->file($h['img'] . '/' . $i . '.jpg');
                if ($file) {
                    $photos['n' . count($photos)] = array('VALUE' => $file, 'DESCRIPTION' => '');
                }
            }
            $specs = array();
            foreach ($h['specs'] as $spec) {
                $specs['n' . count($specs)] = array('VALUE' => $spec[0], 'DESCRIPTION' => $spec[1]);
            }
            $about = array();
            foreach ($h['about'] as $text) {
                $about[] = htmlspecialcharsbx($text);
            }
            $this->addElement($iblockId, 'arenda_house_' . $h['code'], array(
                'NAME' => $h['name'],
                'CODE' => $h['code'],
                'SORT' => $sort,
                'PREVIEW_TEXT' => $h['tagline'],
                'PREVIEW_TEXT_TYPE' => 'text',
                'DETAIL_TEXT' => $this->paragraphs($about),
                'DETAIL_TEXT_TYPE' => 'html',
                'PREVIEW_PICTURE' => $this->file($h['img'] . '.jpg'),
            ), array(
                'BNOVO' => $h['bnovo'],
                'GUESTS' => $h['guests'],
                'AREA' => $h['area'],
                'PRICE1' => $h['price1'],
                'PRICE2' => $h['price2'],
                'SPECS' => $specs,
                'AM_HOME' => $d['amenities']['AM_HOME'],
                'AM_BATH' => $d['amenities']['AM_BATH'],
                'AM_KITCHEN' => $d['amenities']['AM_KITCHEN'],
                'INCLUDED' => $d['included'],
                'GUESTS_NOTE' => $h['guests_note'],
                'RULES' => $h['rules'],
                'PHOTOS' => $photos,
                'PIC_POS' => $h['pos'],
            ), array(
                'ELEMENT_META_TITLE' => $h['seo_title'],
                'ELEMENT_META_DESCRIPTION' => $h['seo_description'],
            ));
        }
        foreach ($d['soon'] as $h) {
            $sort += 100;
            $this->addElement($iblockId, 'arenda_house_' . $h['code'], array(
                'NAME' => $h['name'],
                'CODE' => $h['code'],
                'SORT' => $sort,
            ), array('FACTS' => $h['facts']));
        }
    }

    protected function fillBlocks($iblockId, array $sections)
    {
        $d = $this->data;
        $icons = array();
        $res = CIBlockPropertyEnum::GetList(array('SORT' => 'ASC'), array('IBLOCK_ID' => $iblockId, 'CODE' => 'ICON'));
        while ($enum = $res->Fetch()) {
            $icons[$enum['XML_ID']] = (int)$enum['ID'];
        }

        if (isset($sections['texts'])) {
            $about = array();
            foreach ($d['about']['paragraphs'] as $text) {
                $about[] = htmlspecialcharsbx($text);
            }
            $this->addElement($iblockId, 'arenda_text_hero', array(
                'NAME' => $d['hero']['title'],
                'CODE' => 'hero',
                'SORT' => 100,
                'IBLOCK_SECTION_ID' => $sections['texts'],
                'PREVIEW_TEXT' => $d['hero']['subtitle'],
                'PREVIEW_TEXT_TYPE' => 'text',
                'PREVIEW_PICTURE' => $this->file($d['hero']['img']),
                'DETAIL_PICTURE' => $this->file($d['hero']['img_mobile']),
            ), array(), array(
                'ELEMENT_META_TITLE' => $d['hero']['title'],
                'ELEMENT_META_DESCRIPTION' => 'Аренда домиков и зон отдыха на Зооферме Шихово: Дом Альпака, Дом Енота, Дом Оленя, '
                    . 'мангальные зоны, тематические юрты и шатёр. Цены, условия и онлайн-бронирование.',
            ));
            $this->addElement($iblockId, 'arenda_text_about', array(
                'NAME' => $d['about']['title'],
                'CODE' => 'about',
                'SORT' => 200,
                'IBLOCK_SECTION_ID' => $sections['texts'],
                'PREVIEW_TEXT' => $this->paragraphs($about),
                'PREVIEW_TEXT_TYPE' => 'html',
            ));
        }

        foreach (array('zones', 'activities', 'gallery') as $block) {
            if (!isset($sections[$block])) {
                continue;
            }
            $sort = 0;
            foreach ($d[$block] as $i => $item) {
                $sort += 100;
                $props = array('PIC_POS' => isset($item['pos']) ? $item['pos'] : '');
                if (isset($item['facts'])) {
                    $props['FACTS'] = $item['facts'];
                }
                if (isset($item['link'])) {
                    $props['LINK'] = $item['link'];
                }
                $this->addElement($iblockId, 'arenda_' . $block . '_' . ($i + 1), array(
                    'NAME' => $item['name'],
                    'SORT' => $sort,
                    'IBLOCK_SECTION_ID' => $sections[$block],
                    'PREVIEW_PICTURE' => $this->file($item['img']),
                ), $props);
            }
        }

        if (isset($sections['benefits'])) {
            $sort = 0;
            foreach ($d['benefits'] as $i => $item) {
                $sort += 100;
                $props = isset($icons[$item['icon']]) ? array('ICON' => $icons[$item['icon']]) : array();
                $this->addElement($iblockId, 'arenda_benefits_' . ($i + 1), array(
                    'NAME' => $item['name'],
                    'SORT' => $sort,
                    'IBLOCK_SECTION_ID' => $sections['benefits'],
                ), $props);
            }
        }

        if (isset($sections['reviews'])) {
            $sort = 0;
            foreach ($d['reviews'] as $i => $item) {
                $sort += 100;
                $this->addElement($iblockId, 'arenda_reviews_' . ($i + 1), array(
                    'NAME' => $item['name'],
                    'SORT' => $sort,
                    'IBLOCK_SECTION_ID' => $sections['reviews'],
                    'PREVIEW_TEXT' => $item['text'],
                    'PREVIEW_TEXT_TYPE' => 'text',
                ), array('RATING' => $item['rating']));
            }
        }
    }

    protected function fillFaq($iblockId, array $sections)
    {
        $d = $this->data;
        if (isset($sections['faq_arenda'])) {
            $sort = 0;
            foreach ($d['faq_arenda'] as $i => $question) {
                $sort += 100;
                $this->addElement($iblockId, 'arenda_faq_arenda_' . ($i + 1), array(
                    'NAME' => $question,
                    'SORT' => $sort,
                    'IBLOCK_SECTION_ID' => $sections['faq_arenda'],
                    'PREVIEW_TEXT' => $d['faq_arenda_answer'],
                    'PREVIEW_TEXT_TYPE' => 'text',
                ));
            }
        }
        foreach (array('faq_house', 'extras') as $block) {
            if (!isset($sections[$block])) {
                continue;
            }
            $sort = 0;
            foreach ($d[$block] as $i => $item) {
                $sort += 100;
                $this->addElement($iblockId, 'arenda_' . $block . '_' . ($i + 1), array(
                    'NAME' => $item[0],
                    'SORT' => $sort,
                    'IBLOCK_SECTION_ID' => $sections[$block],
                    'PREVIEW_TEXT' => $this->paragraphs($item[1]),
                    'PREVIEW_TEXT_TYPE' => 'html',
                ));
            }
        }
        if (isset($sections['terms'])) {
            $sort = 0;
            foreach ($d['terms'] as $i => $item) {
                $sort += 100;
                $this->addElement($iblockId, 'arenda_terms_' . ($i + 1), array(
                    'NAME' => $item[0],
                    'SORT' => $sort,
                    'IBLOCK_SECTION_ID' => $sections['terms'],
                    'PREVIEW_TEXT' => $item[1],
                    'PREVIEW_TEXT_TYPE' => 'text',
                ));
            }
        }
    }

    public function clearCache()
    {
        $cache = new CPHPCache();
        $cache->CleanDir('/arenda');
        if (function_exists('BXClearCache')) {
            BXClearCache(true, '/arenda/');
        }
        $this->ok('Кеш страниц аренды сброшен');
    }

    // ------------------------------------------------------------------ шаг 2: подключение к разделу услуг

    public function servicesFile()
    {
        return $_SERVER['DOCUMENT_ROOT'] . '/services/index.php';
    }

    public function hookEnabled()
    {
        $content = @file_get_contents($this->servicesFile());
        return $content !== false && strpos($content, '/local/arenda/router.php') !== false;
    }

    public function enableHook()
    {
        $file = $this->servicesFile();
        $content = @file_get_contents($file);
        if ($content === false) {
            $this->fail('Не читается файл /services/index.php');
            return;
        }
        if (strpos($content, '/local/arenda/router.php') !== false) {
            $this->skip('Страницы уже подключены к разделу услуг');
            return;
        }
        if (strncmp(ltrim($content), '<?', 2) !== 0) {
            $this->fail('/services/index.php начинается не с PHP-кода — подключите вручную: первой строкой файла добавьте ' . htmlspecialcharsbx(self::HOOK));
            return;
        }
        $backupDir = $_SERVER['DOCUMENT_ROOT'] . '/bitrix/php_interface/arenda_backup';
        if (!is_dir($backupDir)) {
            @mkdir($backupDir, 0755, true);
        }
        $backup = $backupDir . '/services_index_' . date('Ymd_His') . '.php.txt';
        if (@file_put_contents($backup, $content) === false) {
            $this->fail('Не удалось сохранить резервную копию /services/index.php — подключение отменено');
            return;
        }
        if (@file_put_contents($file, self::HOOK . ltrim($content), LOCK_EX) === false) {
            $this->fail('Нет прав на запись в /services/index.php');
            return;
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
        $this->ok('Страницы подключены к разделу услуг. Резервная копия: /bitrix/php_interface/arenda_backup/' . basename($backup));
    }

    public function disableHook()
    {
        $file = $this->servicesFile();
        $content = @file_get_contents($file);
        if ($content === false || strpos($content, self::HOOK) === false) {
            $this->skip('Строка подключения в /services/index.php не найдена');
            return;
        }
        if (@file_put_contents($file, str_replace(self::HOOK, '', $content), LOCK_EX) === false) {
            $this->fail('Нет прав на запись в /services/index.php');
            return;
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
        $this->ok('Подключение убрано: раздел услуг работает как раньше');
    }

    // ------------------------------------------------------------------ состояние

    public function status()
    {
        $out = array('iblocks' => array(), 'houses' => 0);
        if (\Bitrix\Main\Loader::includeModule('iblock')) {
            $res = CIBlock::GetList(array('SORT' => 'ASC'), array('TYPE' => self::TYPE, 'CHECK_PERMISSIONS' => 'N'));
            while ($row = $res->Fetch()) {
                $out['iblocks'][$row['CODE']] = array(
                    'id' => (int)$row['ID'],
                    'name' => $row['NAME'],
                    'count' => (int)CIBlockElement::GetList(array(), array('IBLOCK_ID' => $row['ID'], 'CHECK_PERMISSIONS' => 'N'), array()),
                );
            }
        }
        return $out;
    }
}

$installer = new ArendaInstaller();
$action = isset($_POST['action']) ? (string)$_POST['action'] : '';
if ($action !== '') {
    if (!check_bitrix_sessid()) {
        $installer->log[] = array('fail', 'Сессия устарела — обновите страницу и нажмите кнопку ещё раз');
    } elseif ($action === 'data') {
        $installer->installData();
    } elseif ($action === 'hook_on') {
        $installer->enableHook();
    } elseif ($action === 'hook_off') {
        $installer->disableHook();
    } elseif ($action === 'cache') {
        $installer->clearCache();
    }
}
$status = $installer->status();
$hook = $installer->hookEnabled();
$staticExists = is_dir($_SERVER['DOCUMENT_ROOT'] . '/services/arenda');
$e = 'htmlspecialcharsbx';
?>
<!DOCTYPE html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Установка страницы аренды</title>
<style>
body{margin:0;background:#f6f4e9;color:#192014;font:16px/1.5 Arial,sans-serif}
main{max-width:820px;margin:0 auto;padding:32px 16px 64px}
h1{font-size:26px;margin:0 0 6px}h2{font-size:19px;margin:0 0 8px}
.card{background:#fff;border:1px solid #d6dbbd;border-radius:14px;padding:20px 22px;margin:16px 0}
.card p{margin:0 0 12px;color:#4a5340}
button{background:#4b721e;color:#fff;border:0;border-radius:22px;padding:10px 20px;font:600 15px Arial;cursor:pointer}
button.ghost{background:#fff;color:#192014;border:1px solid #c9cfae}
.state{display:inline-block;border-radius:12px;padding:2px 10px;font-size:13px;font-weight:600;margin-left:8px;vertical-align:2px}
.on{background:#dcebc3;color:#2f4a10}.off{background:#eee;color:#555}
ul.log{list-style:none;padding:0;margin:0;font-size:14px}ul.log li{padding:3px 0 3px 22px;position:relative}
ul.log li:before{position:absolute;left:0}
ul.log .ok:before{content:"✓";color:#3d7a12}ul.log .skip:before{content:"•";color:#888}ul.log .fail:before{content:"✕";color:#b3261e}
ul.log .fail{color:#b3261e;font-weight:600}
table{border-collapse:collapse;font-size:14px}td{padding:3px 14px 3px 0}
a{color:#2f6a10}code{background:#f0f0d6;padding:1px 5px;border-radius:4px}
</style></head>
<body><main>
<h1>Страница аренды — установка</h1>
<p>Сайт: <?= $e($_SERVER['HTTP_HOST']) ?></p>

<?php if ($installer->log): ?>
<div class="card">
  <h2>Что сделано<?php if ($installer->errors): ?> <span class="state" style="background:#fbe0dc;color:#b3261e">ошибок: <?= (int)$installer->errors ?></span><?php endif; ?></h2>
  <ul class="log">
<?php foreach ($installer->log as $line): ?>
    <li class="<?= $e($line[0]) ?>"><?= $e($line[1]) ?></li>
<?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<div class="card">
  <h2>Шаг 1. Инфоблоки и содержимое
    <span class="state <?= count($status['iblocks']) >= 3 ? 'on' : 'off' ?>"><?= count($status['iblocks']) >= 3 ? 'установлено' : 'не установлено' ?></span></h2>
  <p>Создаёт раздел «Страница аренды» в админке («Контент») и наполняет его: дома, зоны отдыха, галерея, вопросы, условия. То, что уже есть, не меняется — запускать можно повторно.</p>
<?php if ($status['iblocks']): ?>
  <table>
<?php foreach ($status['iblocks'] as $ib): ?>
    <tr><td><?= $e($ib['name']) ?></td><td>элементов: <?= (int)$ib['count'] ?></td>
      <td><a href="/bitrix/admin/iblock_list_admin.php?IBLOCK_ID=<?= (int)$ib['id'] ?>&amp;type=arenda&amp;lang=ru&amp;find_section_section=0" target="_blank">открыть в админке</a></td></tr>
<?php endforeach; ?>
  </table><br>
<?php endif; ?>
  <form method="post"><?= bitrix_sessid_post() ?><input type="hidden" name="action" value="data">
    <button type="submit"><?= count($status['iblocks']) >= 3 ? 'Проверить и дополнить' : 'Установить' ?></button></form>
</div>

<div class="card">
  <h2>Шаг 2. Подключение к разделу услуг
    <span class="state <?= $hook ? 'on' : 'off' ?>"><?= $hook ? 'подключено' : 'не подключено' ?></span></h2>
  <p>Добавляет одну строку в начало файла <code>/services/index.php</code> (с резервной копией). После этого новые страницы открываются по адресу для предпросмотра, а остальные страницы раздела работают как раньше.</p>
<?php if ($hook): ?>
  <p>Предпросмотр: <a href="/services/arenda-new/" target="_blank">/services/arenda-new/</a></p>
  <form method="post"><?= bitrix_sessid_post() ?><input type="hidden" name="action" value="hook_off">
    <button type="submit" class="ghost">Отключить</button></form>
<?php else: ?>
  <form method="post"><?= bitrix_sessid_post() ?><input type="hidden" name="action" value="hook_on">
    <button type="submit">Подключить</button></form>
<?php endif; ?>
</div>

<div class="card">
  <h2>Шаг 3. Переключение основного адреса</h2>
<?php if ($staticExists): ?>
  <p>Сейчас по адресу <code>/services/arenda/</code> открывается прежняя версия из папки с готовыми файлами. Когда предпросмотр проверен — удалите на сервере папку <code>/services/arenda</code> (только её), и по основному адресу начнёт открываться версия из админки.</p>
<?php elseif ($hook): ?>
  <p>Папки с готовыми файлами нет — по адресу <a href="/services/arenda/" target="_blank">/services/arenda/</a> уже открывается версия из админки.</p>
<?php else: ?>
  <p>Сначала выполните шаг 2.</p>
<?php endif; ?>
</div>

<div class="card">
  <h2>Кеш</h2>
  <p>Правки в админке видны на сайте сразу. Если что-то не обновилось — сбросьте кеш страниц аренды.</p>
  <form method="post"><?= bitrix_sessid_post() ?><input type="hidden" name="action" value="cache">
    <button type="submit" class="ghost">Сбросить кеш</button></form>
</div>
</main></body></html>
<?php
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php');
