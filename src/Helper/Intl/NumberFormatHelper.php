<?php

declare(strict_types=1);
/**
 * This file is part of Kuaijing Bailing.
 *
 * @link     https://www.kuaijingai.com
 * @document https://help.kuaijingai.com
 * @contact  www.kuaijingai.com 7*12 9:00-21:00
 */

namespace Bailing\Helper\Intl;

use NumberFormatter;

class NumberFormatHelper
{
    /**
     * 按格式配置缓存 NumberFormatter，避免长驻进程中重复初始化 ICU 格式规则。
     *
     * 缓存键包含所有会影响格式器状态的参数；NumberFormatter 实例只在本类内部使用，
     * 不暴露给业务代码修改，避免不同格式化场景相互污染。
     *
     * @var array<string, \NumberFormatter>
     */
    private static array $formatterCache = [];

    /**
     * 转换数字格式为当前时区的数字格式.
     */
    public static function getFormatNumber(float|int|string|null $number, ?string $locale = '', int $decimals = 2): bool|string
    {
        if ($number === null) {
            return '';
        }

        // 字符串先转浮点型
        if (is_string($number)) {
            $number = floatval($number);
        }

        // 设置地区时间格式
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        $fmt = self::getFormatter($locale, \NumberFormatter::DECIMAL, $decimals);
        $tmpNumber = $fmt->format($number);

        // 中文地区、马来地区需要特殊处理
        if (in_array($locale, ['zh-CN', 'zh-TW', 'zh-HK', 'zh-SG', 'en-MY'])) {
            $tmpNumber = getFormatNumber($number, $decimals, true);
        }

        return $tmpNumber;
    }

    /**
     * 转换数字格式为当前时区的书写格式.
     */
    public static function getFormatNumberSpellOut(float|int|string|null $number, ?string $locale = '', int $decimals = 2): bool|string
    {
        if ($number === null) {
            return '';
        }
        // 字符串先转浮点型
        if (is_string($number)) {
            $number = floatval($number);
        }

        // 设置地区时间格式
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        $fmt = self::getFormatter($locale, \NumberFormatter::SPELLOUT, $decimals);
        return $fmt->format($number);
    }

    /**
     * 转换数字格式为当前时区的数字格式（数组）.
     */
    public static function getFormatNumberArray(float|int|string|null $number, ?string $locale = '', int $decimals = 2): array
    {
        if ($number === null) {
            return [
                'show' => '',
                'spellOut' => '',
            ];
        }
        // 字符串先转浮点型
        if (is_string($number)) {
            $number = floatval($number);
        }

        // 设置地区时间格式
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        return [
            'show' => self::getFormatNumber($number, $locale, $decimals),
            'spellOut' => self::getFormatNumberSpellOut($number, $locale, $decimals),
        ];
    }

    /**
     * 转换数字格式为当前时区的货币格式.
     */
    public static function getFormatCurrency(float|int|string|null $number, string $currency = '', ?string $locale = ''): bool|string
    {
        if ($number === null) {
            return '';
        }

        // 字符串先转浮点型
        if (is_string($number)) {
            $number = floatval($number);
        }

        // 设置地区时间格式
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        // 设置货币代码
        $orgCurrency = $currency === '' ? CurrencyHelper::current() : [];
        $currency = $currency ?: ($orgCurrency['currency_code'] ?? '');
        if ($currency === '') {
            return self::getFormatNumber($number, $locale);
        }

        $fmt = clone self::getFormatter($locale, \NumberFormatter::CURRENCY, currency: $currency);
        if (! empty($orgCurrency['currency_symbol'])) {
            $fmt->setSymbol(\NumberFormatter::CURRENCY_SYMBOL, $orgCurrency['currency_symbol']);
        }
        $result = $fmt->formatCurrency($number, $currency);

        // 台湾和人民币去掉.00
        if (str_ends_with($result, '.00') && (($locale == 'zh-TW' && $currency == 'TWD') || ($locale == 'zh-CN' && $currency == 'CNY'))) {
            $result = substr($result, 0, -3);
        }

        // 中国大陆特殊处理，将 CN¥ 换成 ¥
        if (! $orgCurrency && $locale == 'zh-CN' && $currency == 'CNY' && str_starts_with($result, 'CN¥')) {
            return str_replace('CN¥', '¥', $result);
        }

        // 台湾特殊处理，将 $ 换成 NT$
        if (! $orgCurrency && $locale == 'zh-TW' && $currency == 'TWD' && str_starts_with($result, '$')) {
            return str_replace('$', 'NT$', $result);
        }

        return $result;
    }

    /**
     * 转换数字格式为当前时区的带货币符号格式.
     */
    public static function getFormatCurrencySpellOut(float|int|string|null $number, string $currency = '', ?string $locale = ''): bool|string
    {
        if ($number === null) {
            return '';
        }

        // 字符串先转浮点型
        if (is_string($number)) {
            $number = floatval($number);
        }

        // 设置地区时间格式
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        // 设置货币代码
        $orgCurrency = $currency === '' ? CurrencyHelper::current() : [];
        $currency = $currency ?: ($orgCurrency['currency_code'] ?? '');
        if ($currency === '') {
            return self::getFormatNumber($number, $locale);
        }

        // 中文环境下且货币符号是人民币、新台币
        if (in_array($locale, ['zh-CN', 'zh-TW']) && in_array($currency, ['CNY', 'TWD'])) {
            return self::toRmb($number);
        }

        $fmt = clone self::getFormatter($locale, \NumberFormatter::CURRENCY, currency: $currency);
        if (! empty($orgCurrency['currency_symbol'])) {
            $fmt->setSymbol(\NumberFormatter::CURRENCY_SYMBOL, $orgCurrency['currency_symbol']);
        }
        return $fmt->formatCurrency($number, $currency);
    }

    /**
     * 转换数字格式为当前时区的货币格式（数组）.
     */
    public static function getFormatCurrencyArray(float|int|string|null $number, string $currency = '', ?string $locale = '', int $decimals = 2): array
    {
        if ($number === null) {
            return [
                'number' => '',
                'show' => '',
                'spellOut' => '',
            ];
        }
        // 字符串先转浮点型
        if (is_string($number)) {
            $number = floatval($number);
        }

        // 设置地区时间格式
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        // 设置货币代码
        $orgCurrency = $currency === '' ? CurrencyHelper::current() : [];
        $currency = $currency ?: ($orgCurrency['currency_code'] ?? '');
        if ($currency === '') {
            $formatted = self::getFormatNumber($number, $locale, $decimals);
            return ['number' => $formatted, 'show' => $formatted, 'spellOut' => $formatted];
        }

        return [
            'number' => self::getFormatNumber($number, $locale, $decimals),
            'show' => self::getFormatCurrency($number, $orgCurrency ? '' : $currency, $locale),
            'spellOut' => self::getFormatCurrencySpellOut($number, $orgCurrency ? '' : $currency, $locale),
        ];
    }

    /**
     * 转换当前时区的数字格式为标准数字格式.
     */
    public static function getParseNumber(float|int|string|null $number, ?string $locale = ''): bool|string
    {
        if ($number === null) {
            return '';
        }

        // 设置地区时间格式
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        $fmt = self::getFormatter($locale, \NumberFormatter::DECIMAL);
        return $fmt->parse($number);
    }

    /**
     * 转换当前时区的货币格式为标准数字格式，且返回货币类型.
     */
    public static function getParseCurrency(string $numberStr, ?string $locale = ''): array
    {
        // 设置地区时间格式
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        $fmt = self::getFormatter($locale, \NumberFormatter::CURRENCY);
        $result = $fmt->parseCurrency($numberStr, $currency);
        return ['number' => $result, 'currency' => $currency];
    }

    /**
     *数字金额转换成中文大写金额的函数.
     *String Int $num 要转换的小写数字或小写字符串
     *return 大写字母
     *小数位为两位.
     */
    public static function toRmb(float|int|string $num): string
    {
        $c1 = '零壹贰叁肆伍陆柒捌玖';
        $c2 = '分角元拾佰仟万拾佰仟亿';
        // 精确到分后面就不要了，所以只留两个小数位
        $num = str_replace(',', '', (string) $num);
        $num = round(floatval($num), 2);
        // 将数字转化为整数
        $num = strval($num * 100);
        if (strlen($num) > 10) {
            return '金额太大，请检查';
        }
        $i = 0;
        $c = '';
        while (1) {
            if ($i == 0) {
                // 获取最后一位数字
                $n = substr($num, strlen($num) - 1, 1);
            } else {
                $n = $num % 10;
            }
            // 每次将最后一位数字转化为中文
            $p1 = substr($c1, 3 * $n, 3);
            $p2 = substr($c2, 3 * $i, 3);
            if ($n != '0' || ($n == '0' && ($p2 == '亿' || $p2 == '万' || $p2 == '元'))) {
                $c = $p1 . $p2 . $c;
            } else {
                $c = $p1 . $c;
            }
            $i = $i + 1;
            // 去掉数字最后一位了
            $num = $num / 10;
            $num = (int) $num;
            // 结束循环
            if ($num == 0) {
                break;
            }
        }
        $j = 0;
        $slen = strlen($c);
        while ($j < $slen) {
            // utf8一个汉字相当3个字符
            $m = substr($c, $j, 6);
            // 处理数字中很多0的情况,每次循环去掉一个汉字“零”
            if ($m == '零元' || $m == '零万' || $m == '零亿' || $m == '零零') {
                $left = substr($c, 0, $j);
                $right = substr($c, $j + 3);
                $c = $left . $right;
                $j = $j - 3;
                $slen = $slen - 3;
            }
            $j = $j + 3;
        }
        // 这个是为了去掉类似23.0中最后一个“零”字
        if (substr($c, strlen($c) - 3, 3) == '零') {
            $c = substr($c, 0, strlen($c) - 3);
        }
        // 将处理的汉字加上“整”
        if (empty($c)) {
            return '零元整';
        }
        return $c . '整';
    }

    /**
     * 货币符号列表.
     * @return array[]
     */
    public static function currencyList(): array
    {
        return [
            'CNY' => [
                'name' => 'Chinese Yuan',
                'number' => '156',
                'symbol' => '¥',
            ],
            'USD' => [
                'name' => 'United States Dollar',
                'number' => '840',
                'symbol' => '$',
            ],
            'EUR' => [
                'name' => 'Euro',
                'number' => '978',
                'symbol' => '€',
            ],
            'JPY' => [
                'name' => 'Japanese Yen',
                'number' => '392',
                'symbol' => '¥',
            ],
            'HKD' => [
                'name' => 'Hong Kong Dollar',
                'number' => '344',
                'symbol' => 'HK$',
            ],
            'TWD' => [
                'name' => 'New Taiwan Dollar',
                'number' => '901',
                'symbol' => 'NT$',
            ],
            'GBP' => [
                'name' => 'Pound Sterling',
                'number' => '826',
                'symbol' => '£',
            ],
            'AUD' => [
                'name' => 'Australian Dollar',
                'number' => '36',
                'symbol' => '$',
            ],
            'CAD' => [
                'name' => 'Canadian Dollar',
                'number' => '124',
                'symbol' => '$',
            ],
            'CHF' => [
                'name' => 'Swiss Franc',
                'number' => '756',
                'symbol' => 'Fr.',
            ],
            'NZD' => [
                'name' => 'New Zealand Dollar',
                'number' => '554',
                'symbol' => '$',
            ],
            'SGD' => [
                'name' => 'Singapore Dollar',
                'number' => '702',
                'symbol' => '$',
            ],
            'SEK' => [
                'name' => 'Swedish Krona',
                'number' => '752',
                'symbol' => 'kr',
            ],
            'DKK' => [
                'name' => 'Danish Krone',
                'number' => '208',
                'symbol' => 'kr',
            ],
            'PLN' => [
                'name' => 'Polish Zloty',
                'number' => '985',
                'symbol' => 'zł',
            ],
            'NOK' => [
                'name' => 'Norwegian Krone',
                'number' => '578',
                'symbol' => 'kr',
            ],
            'HUF' => [
                'name' => 'Hungarian Forint',
                'number' => '348',
                'symbol' => 'Ft',
            ],
            'RON' => [
                'name' => 'Romanian Leu',
                'number' => '946',
                'symbol' => 'lei',
            ],
            'ILS' => [
                'name' => 'Israeli Shekel',
                'number' => '376',
                'symbol' => '₪',
            ],
            'MXN' => [
                'name' => 'Mexican Peso',
                'number' => '484',
                'symbol' => '$',
            ],
            'BRL' => [
                'name' => 'Brazilian Real',
                'number' => '986',
                'symbol' => 'R$',
            ],
            'MYR' => [
                'name' => 'Malaysian Ringgit',
                'number' => '458',
                'symbol' => 'RM',
            ],
            'PHP' => [
                'name' => 'Philippine Peso',
                'number' => '608',
                'symbol' => '₱',
            ],
            'THB' => [
                'name' => 'Thai Baht',
                'number' => '764',
                'symbol' => '฿',
            ],
            'IDR' => [
                'name' => 'Indonesian Rupiah',
                'number' => '360',
                'symbol' => 'Rp',
            ],
            'INR' => [
                'name' => 'Indian Rupee',
                'number' => '356',
                'symbol' => '₹',
            ],
            'KRW' => [
                'name' => 'South Korean Won',
                'number' => '410',
                'symbol' => '₩',
            ],
            'VND' => [
                'name' => 'Vietnamese Dong',
                'number' => '704',
                'symbol' => '₫',
            ],
            'TRY' => [
                'name' => 'Turkish Lira',
                'number' => '949',
                'symbol' => '₺',
            ],
            'RUB' => [
                'name' => 'Russian Ruble',
                'number' => '643',
                'symbol' => '₽',
            ],
            'CZK' => [
                'name' => 'Czech Koruna',
                'number' => '203',
                'symbol' => 'Kč',
            ],
            'HRK' => [
                'name' => 'Croatian Kuna',
                'number' => '191',
                'symbol' => 'kn',
            ],
            'BGN' => [
                'name' => 'Bulgarian Lev',
                'number' => '975',
                'symbol' => 'лв',
            ],
            'BAM' => [
                'name' => 'Bosnia-Herzegovina Convertible Mark',
                'number' => '977',
                'symbol' => 'KM',
            ],
            'NIO' => [
                'name' => 'Nicaraguan Córdoba',
                'number' => '558',
                'symbol' => 'C$',
            ],
            'NGN' => [
                'name' => 'Nigerian Naira',
                'number' => '566',
                'symbol' => '₦',
            ],
            'ZAR' => [
                'name' => 'South African Rand',
                'number' => '710',
                'symbol' => 'R',
            ],
            'GHS' => [
                'name' => 'Ghanaian Cedi',
                'number' => '936',
                'symbol' => 'GH₵',
            ],
            'UAH' => [
                'name' => 'Ukrainian Hryvnia',
                'number' => '980',
                'symbol' => '₴',
            ],
            'UYU' => [
                'name' => 'Uruguayan Peso',
                'number' => '858',
                'symbol' => '$U',
            ],
            'UZS' => [
                'name' => 'Uzbekistan Som',
                'number' => '860',
                'symbol' => 'лв',
            ],
            'QAR' => [
                'name' => 'Qatari Rial',
                'number' => '634',
                'symbol' => 'ر.ق',
            ],
            'SAR' => [
                'name' => 'Saudi Riyal',
                'number' => '682',
                'symbol' => 'ر.س',
            ],
            'OMR' => [
                'name' => 'Omani Rial',
                'number' => '512',
                'symbol' => 'ر.ع',
            ],
            'KWD' => [
                'name' => 'Kuwaiti Dinar',
                'number' => '414',
                'symbol' => 'د.ك',
            ],
            'BHD' => [
                'name' => 'Bahraini Dinar',
                'number' => '48',
                'symbol' => 'د.ب',
            ],
            'KGS' => [
                'name' => 'Kyrgyzstani Som',
                'number' => '417',
                'symbol' => 'с',
            ],
            'AED' => [
                'name' => 'United Arab Emirates Dirham',
                'number' => '784',
                'symbol' => 'د.إ',
            ],
            'TND' => [
                'name' => 'Tunisian Dinar',
                'number' => '788',
                'symbol' => 'د.ت',
            ],
            'TMT' => [
                'name' => 'Turkmenistan New Manat',
                'number' => '934',
                'symbol' => 'm',
            ],
            'GEL' => [
                'name' => 'Georgian Lari',
                'number' => '981',
                'symbol' => 'ლ',
            ],
            'AMD' => [
                'name' => 'Armenian Dram',
                'number' => '51',
                'symbol' => 'AMD',
            ],
            'AZN' => [
                'name' => 'Azerbaijani Manat',
                'number' => '944',
                'symbol' => 'ман',
            ],
            'BYN' => [
                'name' => 'Belarusian Ruble',
                'number' => '974',
                'symbol' => 'Br',
            ],
            'MNT' => [
                'name' => 'Mongolian Tugrik',
                'number' => '496',
                'symbol' => '₮',
            ],
            'GYD' => [
                'name' => 'Guyanese Dollar',
                'number' => '328',
                'symbol' => '$G',
            ],
            'TTD' => [
                'name' => 'Trinidad and Tobago Dollar',
                'number' => '780',
                'symbol' => '$',
            ],
            'BSD' => [
                'name' => 'Bahamian Dollar',
                'number' => '44',
                'symbol' => '$',
            ],
            'BBD' => [
                'name' => 'Barbadian Dollar',
                'number' => '52',
                'symbol' => '$',
            ],
            'BOB' => [
                'name' => 'Bolivian Boliviano',
                'number' => '68',
                'symbol' => '$',
            ],
            'BWP' => [
                'name' => 'Botswana Pula',
                'number' => '72',
                'symbol' => 'P',
            ],
            'SBD' => [
                'name' => 'Solomon Islands Dollar',
                'number' => '90',
                'symbol' => '$',
            ],
            'SOS' => [
                'name' => 'Somali Shilling',
                'number' => '706',
                'symbol' => 'Sh',
            ],
            'ETB' => [
                'name' => 'Ethiopian Birr',
                'number' => '230',
                'symbol' => 'Br',
            ],
            'MVR' => [
                'name' => 'Maldives Rufiyaa',
                'number' => '462',
                'symbol' => 'ރ.',
            ],
            'MAD' => [
                'name' => 'Moroccan Dirham',
                'number' => '504',
                'symbol' => 'د.م.',
            ],
            'MZN' => [
                'name' => 'Mozambican Metical',
                'number' => '943',
                'symbol' => 'MT',
            ],
            'MRO' => [
                'name' => 'Mauritanian Ouguiya',
                'number' => '478',
                'symbol' => 'UM',
            ],
            'MUR' => [
                'name' => 'Mauritian Rupee',
                'number' => '480',
                'symbol' => '₨',
            ],
            'LRD' => [
                'name' => 'Liberian Dollar',
                'number' => '430',
                'symbol' => '$',
            ],
        ];
    }

    /**
     * 获取可复用的 NumberFormatter 实例。
     */
    private static function getFormatter(string $locale, int $style, ?int $decimals = null, string $currency = ''): \NumberFormatter
    {
        $cacheKey = implode('|', [$locale, $style, $decimals ?? '', $currency]);
        if (! isset(self::$formatterCache[$cacheKey])) {
            $formatter = new \NumberFormatter($locale, $style);
            if ($decimals !== null) {
                $formatter->setAttribute(\NumberFormatter::FRACTION_DIGITS, $decimals);
            }
            self::$formatterCache[$cacheKey] = $formatter;
        }

        return self::$formatterCache[$cacheKey];
    }
}
