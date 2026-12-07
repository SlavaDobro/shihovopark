<?php
/**
 * Имитация ядра Битрикса для локальной проверки: хранит инфоблоки в db.json рядом с собой
 * и отвечает на те вызовы API, которыми пользуются установщик и страницы аренды.
 * Формы ответов повторяют настоящие (поля с «~», свойства с VALUE / ~VALUE / DESCRIPTION).
 */
namespace Bitrix\Main {
    class Loader
    {
        public static function includeModule($name)
        {
            return true;
        }
    }
}

namespace Bitrix\Iblock\InheritedProperty {
    class ElementValues
    {
        protected $id;

        public function __construct($iblockId, $elementId)
        {
            $this->id = (int)$elementId;
        }

        public function getValues()
        {
            $el = \StubDB::$d['elements'][$this->id] ?? array();
            return $el['IPROPERTY_TEMPLATES'] ?? array();
        }
    }
}

namespace {
    define('B_PROLOG_INCLUDED', true);
    define('SITE_ID', 's1');
    define('BX_RESIZE_IMAGE_PROPORTIONAL', 1);
    define('BX_COMP_MANAGED_CACHE', true);

    function htmlspecialcharsbx($s, $flags = ENT_COMPAT, $double = true)
    {
        return htmlspecialchars((string)$s, $flags, 'UTF-8', $double);
    }

    function htmlspecialcharsback($s)
    {
        return htmlspecialchars_decode((string)$s);
    }

    function check_bitrix_sessid()
    {
        return true;
    }

    function bitrix_sessid_post()
    {
        return '<input type="hidden" name="sessid" value="stub">';
    }

    function BXClearCache($full = false, $dir = '')
    {
        return true;
    }

    function AddEventHandler($module, $event, $callback, $sort = 100)
    {
        $GLOBALS['STUB_HANDLERS'][] = array($sort, $callback);
        return true;
    }

    function AddMessage2Log($text, $module = '')
    {
        fwrite(STDERR, "LOG[$module]: $text\n");
    }

    class StubDB
    {
        public static $d = array();
        public static $file = '';

        public static function load()
        {
            self::$file = $_SERVER['DOCUMENT_ROOT'] . '/db.json';
            self::$d = is_file(self::$file) ? json_decode(file_get_contents(self::$file), true) : array();
            foreach (array('types', 'iblocks', 'props', 'enums', 'sections', 'elements', 'files') as $k) {
                if (!isset(self::$d[$k])) {
                    self::$d[$k] = array();
                }
            }
            if (!isset(self::$d['seq'])) {
                self::$d['seq'] = 100;
            }
            register_shutdown_function(function () {
                file_put_contents(StubDB::$file, json_encode(StubDB::$d, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            });
        }

        public static function id()
        {
            return ++self::$d['seq'];
        }

        public static function saveFile($arr)
        {
            if (!is_array($arr) || empty($arr['tmp_name'])) {
                return 0;
            }
            $id = self::id();
            self::$d['files'][$id] = str_replace($_SERVER['DOCUMENT_ROOT'], '', $arr['tmp_name']);
            return $id;
        }
    }

    class StubResult
    {
        protected $rows;

        public function __construct(array $rows)
        {
            $this->rows = array_values($rows);
        }

        public function Fetch()
        {
            return $this->rows ? array_shift($this->rows) : false;
        }

        public function GetNextElement()
        {
            $row = $this->Fetch();
            return $row ? new StubElement($row) : false;
        }
    }

    class StubElement
    {
        protected $el;

        public function __construct(array $el)
        {
            $this->el = $el;
        }

        public function GetFields()
        {
            $out = array();
            foreach ($this->el as $k => $v) {
                if (in_array($k, array('PROPERTY_VALUES', 'IPROPERTY_TEMPLATES'), true) || is_array($v)) {
                    continue;
                }
                $isHtml = (substr($k, -5) === '_TEXT') && (($this->el[$k . '_TYPE'] ?? 'text') === 'html');
                $out[$k] = $isHtml ? $v : htmlspecialcharsbx($v);
                $out['~' . $k] = $v;
            }
            foreach (array('PREVIEW_PICTURE', 'DETAIL_PICTURE', 'PREVIEW_TEXT', 'DETAIL_TEXT', 'CODE', 'IBLOCK_SECTION_ID') as $k) {
                if (!array_key_exists($k, $out)) {
                    $out[$k] = '';
                    $out['~' . $k] = '';
                }
            }
            foreach (array('PREVIEW_TEXT_TYPE', 'DETAIL_TEXT_TYPE') as $k) {
                if (empty($out[$k])) {
                    $out[$k] = 'text';
                }
            }
            return $out;
        }

        public function GetProperties()
        {
            $out = array();
            $values = $this->el['PROPERTY_VALUES'] ?? array();
            foreach (StubDB::$d['props'] as $prop) {
                if ((int)$prop['IBLOCK_ID'] !== (int)$this->el['IBLOCK_ID']) {
                    continue;
                }
                $code = $prop['CODE'];
                $multiple = ($prop['MULTIPLE'] ?? 'N') === 'Y';
                $raw = $values[$code] ?? null;
                $item = array('CODE' => $code, 'PROPERTY_TYPE' => $prop['PROPERTY_TYPE'], 'MULTIPLE' => $multiple ? 'Y' : 'N');
                if ($multiple) {
                    $vals = array();
                    $descr = array();
                    foreach ((array)$raw as $v) {
                        if (is_array($v) && array_key_exists('VALUE', $v)) {
                            $vals[] = $v['VALUE'];
                            $descr[] = $v['DESCRIPTION'] ?? '';
                        } else {
                            $vals[] = $v;
                            $descr[] = '';
                        }
                    }
                    $item['VALUE'] = $vals ? array_map(function ($v) {
                        return is_string($v) ? htmlspecialcharsbx($v) : $v;
                    }, $vals) : false;
                    $item['~VALUE'] = $vals ? $vals : false;
                    $item['DESCRIPTION'] = $vals ? array_map('htmlspecialcharsbx', $descr) : false;
                    $item['~DESCRIPTION'] = $vals ? $descr : false;
                } else {
                    $v = ($raw === null) ? '' : $raw;
                    if ($prop['PROPERTY_TYPE'] === 'L') {
                        $enum = StubDB::$d['enums'][(int)$v] ?? null;
                        $item['VALUE'] = $enum ? $enum['VALUE'] : '';
                        $item['~VALUE'] = $item['VALUE'];
                        $item['VALUE_XML_ID'] = $enum ? $enum['XML_ID'] : '';
                        $item['VALUE_ENUM_ID'] = $enum ? (int)$v : '';
                    } else {
                        $item['VALUE'] = is_string($v) ? htmlspecialcharsbx($v) : $v;
                        $item['~VALUE'] = $v;
                    }
                    $item['DESCRIPTION'] = '';
                    $item['~DESCRIPTION'] = '';
                }
                $out[$code] = $item;
            }
            return $out;
        }
    }

    function stub_match(array $row, array $filter)
    {
        foreach ($filter as $key => $want) {
            $k = ltrim($key, '=');
            if (in_array($k, array('CHECK_PERMISSIONS', 'ACTIVE_DATE'), true)) {
                continue;
            }
            if ($k === 'TYPE') {
                $k = 'IBLOCK_TYPE_ID';
            }
            if ((string)($row[$k] ?? '') !== (string)$want) {
                return false;
            }
        }
        return true;
    }

    function stub_find($table, array $filter)
    {
        $rows = array();
        foreach (StubDB::$d[$table] as $row) {
            if (stub_match($row, $filter)) {
                $rows[] = $row;
            }
        }
        usort($rows, function ($a, $b) {
            return ((int)($a['SORT'] ?? 500) <=> (int)($b['SORT'] ?? 500)) ?: ((int)$a['ID'] <=> (int)$b['ID']);
        });
        return $rows;
    }

    class CIBlockType
    {
        public $LAST_ERROR = '';

        public static function GetByID($id)
        {
            return new StubResult(isset(StubDB::$d['types'][$id]) ? array(StubDB::$d['types'][$id]) : array());
        }

        public function Add($f)
        {
            StubDB::$d['types'][$f['ID']] = $f;
            return true;
        }
    }

    class CIBlock
    {
        public $LAST_ERROR = '';

        public static function GetList($order = array(), $filter = array())
        {
            return new StubResult(stub_find('iblocks', $filter));
        }

        public function Add($f)
        {
            $f['ID'] = StubDB::id();
            StubDB::$d['iblocks'][$f['ID']] = $f;
            return $f['ID'];
        }

        public static function GetFields($id)
        {
            return array('CODE' => array('IS_REQUIRED' => 'N', 'DEFAULT_VALUE' => array()));
        }

        public static function SetFields($id, $fields)
        {
            StubDB::$d['iblocks'][$id]['FIELDS'] = $fields;
        }

        public static function GetPermission($id)
        {
            return 'X';
        }
    }

    class CIBlockProperty
    {
        public $LAST_ERROR = '';

        public static function GetList($order = array(), $filter = array())
        {
            return new StubResult(stub_find('props', $filter));
        }

        public function Add($f)
        {
            $f['ID'] = StubDB::id();
            foreach ($f['VALUES'] ?? array() as $v) {
                $enumId = StubDB::id();
                StubDB::$d['enums'][$enumId] = $v + array('ID' => $enumId, 'IBLOCK_ID' => $f['IBLOCK_ID'], 'CODE' => $f['CODE']);
            }
            unset($f['VALUES']);
            StubDB::$d['props'][$f['ID']] = $f;
            return $f['ID'];
        }
    }

    class CIBlockPropertyEnum
    {
        public static function GetList($order = array(), $filter = array())
        {
            return new StubResult(stub_find('enums', $filter));
        }
    }

    class CIBlockSection
    {
        public $LAST_ERROR = '';

        public static function GetList($order = array(), $filter = array(), $cnt = false, $select = array())
        {
            return new StubResult(stub_find('sections', $filter));
        }

        public function Add($f)
        {
            $f['ID'] = StubDB::id();
            StubDB::$d['sections'][$f['ID']] = $f;
            return $f['ID'];
        }
    }

    class CIBlockElement
    {
        public $LAST_ERROR = '';

        public static function GetList($order = array(), $filter = array(), $group = false, $nav = false, $select = array())
        {
            $rows = stub_find('elements', $filter);
            if (is_array($group)) {
                return count($rows);
            }
            return new StubResult($rows);
        }

        public function Add($f, $wf = false, $search = true, $resize = false)
        {
            if (empty($f['NAME']) || empty($f['IBLOCK_ID'])) {
                $this->LAST_ERROR = 'нет NAME или IBLOCK_ID';
                return false;
            }
            $f['ID'] = StubDB::id();
            foreach (array('PREVIEW_PICTURE', 'DETAIL_PICTURE') as $pic) {
                if (isset($f[$pic])) {
                    $f[$pic] = StubDB::saveFile($f[$pic]);
                }
            }
            foreach ($f['PROPERTY_VALUES'] ?? array() as $code => $value) {
                if (is_array($value)) {
                    foreach ($value as $k => $v) {
                        if (is_array($v) && is_array($v['VALUE'] ?? null) && isset($v['VALUE']['tmp_name'])) {
                            $f['PROPERTY_VALUES'][$code][$k]['VALUE'] = StubDB::saveFile($v['VALUE']);
                        }
                    }
                }
            }
            StubDB::$d['elements'][$f['ID']] = $f;
            return $f['ID'];
        }
    }

    class CFile
    {
        public static function MakeFileArray($path)
        {
            return is_file($path) ? array('name' => basename($path), 'tmp_name' => $path, 'size' => filesize($path), 'type' => 'image/jpeg') : null;
        }

        public static function ResizeImageGet($id, $size, $type = 1, $init = false)
        {
            $path = StubDB::$d['files'][(int)$id] ?? '';
            return $path !== '' ? array('src' => $path, 'width' => $size['width'], 'height' => $size['height']) : false;
        }

        public static function GetPath($id)
        {
            return StubDB::$d['files'][(int)$id] ?? null;
        }
    }

    class CSite
    {
        public static function GetList($by = 'sort', $order = 'asc', $filter = array())
        {
            return new StubResult(array(array('LID' => 's1', 'DEF' => 'Y', 'ACTIVE' => 'Y')));
        }
    }

    class CPHPCache
    {
        public function InitCache($ttl, $id, $dir = false)
        {
            return false;
        }

        public function GetVars()
        {
            return array();
        }

        public function StartDataCache()
        {
            return true;
        }

        public function EndDataCache($vars = false)
        {
        }

        public function CleanDir($dir = false)
        {
        }
    }

    class StubCacheManager
    {
        public function StartTagCache($dir)
        {
        }

        public function RegisterTag($tag)
        {
        }

        public function EndTagCache()
        {
        }
    }

    class StubUser
    {
        public function IsAdmin()
        {
            return getenv('STUB_GUEST') ? false : true;
        }

        public function IsAuthorized()
        {
            return getenv('STUB_GUEST') ? false : true;
        }
    }

    $GLOBALS['USER'] = new StubUser();
    $GLOBALS['APPLICATION'] = new stdClass();
    $GLOBALS['CACHE_MANAGER'] = new StubCacheManager();
    StubDB::load();
}
