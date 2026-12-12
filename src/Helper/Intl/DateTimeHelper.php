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

use Hyperf\Context\Context;
use IntlDateFormatter;
use Hyperf\DbConnection\Db;

class DateTimeHelper
{
    /**
     * 按地区、时区和格式配置缓存 IntlDateFormatter，避免重复初始化 ICU 日期格式规则。
     *
     * 格式化器只在本类内部使用，创建后不再修改，缓存实例可以安全复用不同时间戳的格式化请求。
     *
     * @var array<string, \IntlDateFormatter>
     */
    private static array $formatterCache = [];

    /**
     * 时间文本转时间戳，按进程默认时区解析。
     */
    public static function strtotime(string $dateTime = 'now'): int
    {
        if ($dateTime == 'now') {
            return time();
        }

        return strtotime($dateTime);
    }

    /**
     * 按进程默认时区把时间戳格式化成时间文本。
     * @param int $timeStamp 时间戳
     * @param string $format 时间格式，默认为 Y-m-d H:i:s，（dateTime返回格式化的日期时间，date返回日期， time返回时间）
     */
    public static function getDateTimeByUnixTimestamp(int $timeStamp, string $format = 'Y-m-d H:i:s'): string
    {
        if (empty($timeStamp)) {
            return '';
        }

        if ($format == 'datetime') {
            return self::getFormatDateTime($timeStamp);
        }
        if ($format == 'date') {
            return self::getFormatDate($timeStamp);
        }
        if ($format == 'time') {
            return self::getFormatTime($timeStamp);
        }

        return date($format, $timeStamp);
    }

    /**
     * 获取格式化的日期时间格式.
     */
    public static function getFormatDateTime(int|string $dateTime, ?string $locale = ''): string
    {
        if (empty($dateTime)) {
            return '';
        }

        // 转换为时间戳
        if (! is_numeric($dateTime)) {
            $unixTimestamp = self::strtotime($dateTime);
            if (empty($unixTimestamp)) {
                return $dateTime;
            }
        } else {
            $unixTimestamp = $dateTime;
        }

        // 设置地区时间格式
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        $formatter = self::getFormatter(
            $locale,
            \IntlDateFormatter::SHORT,
            \IntlDateFormatter::SHORT,
            date_default_timezone_get(),
            pattern: self::displayPattern('date_time', 'i18n_date_time_pattern', 'yyyy/MM/dd HH:mm')
        );

        // 返回格式化时间
        return $formatter->format($unixTimestamp);
    }

    /**
     * 获取格式化的年月格式.
     */
    public static function getFormatYearMonth(int|string $dateTime, ?string $locale = ''): string
    {
        if (empty($dateTime)) {
            return '';
        }

        // 转换为时间戳
        if (! is_numeric($dateTime)) {
            $unixTimestamp = self::strtotime($dateTime);
            if (empty($unixTimestamp)) {
                return $dateTime;
            }
        } else {
            $unixTimestamp = $dateTime;
        }

        // 设置地区
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        $formatter = self::getFormatter(
            $locale,
            \IntlDateFormatter::SHORT,
            \IntlDateFormatter::NONE,
            date_default_timezone_get(),
            pattern: self::displayPattern('year_month', 'i18n_year_month_pattern', 'yyyy/MM')
        );

        // 格式化时间
        return $formatter->format($unixTimestamp);
    }

    /**
     * 获取格式化的月日格式.
     */
    public static function getFormatMonthDay(int|string $dateTime, ?string $locale = ''): string
    {
        if (empty($dateTime)) {
            return '';
        }

        // 转换为时间戳
        if (! is_numeric($dateTime)) {
            $unixTimestamp = self::strtotime($dateTime);
            if (empty($unixTimestamp)) {
                return $dateTime;
            }
        } else {
            $unixTimestamp = $dateTime;
        }

        // 设置地区
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        $formatter = self::getFormatter(
            $locale,
            \IntlDateFormatter::SHORT,
            \IntlDateFormatter::NONE,
            date_default_timezone_get(),
            pattern: self::displayPattern('month_day', 'i18n_month_day_pattern', 'MM/dd')
        );

        // 格式化时间
        return $formatter->format($unixTimestamp);
    }

    /**
     * 获取格式化的月格式.
     */
    public static function getFormatMonth(int|string $dateTime, ?string $locale = ''): string
    {
        if (empty($dateTime)) {
            return '';
        }

        // 转换为时间戳
        if (! is_numeric($dateTime)) {
            $unixTimestamp = self::strtotime($dateTime);
            if (empty($unixTimestamp)) {
                return $dateTime;
            }
        } else {
            $unixTimestamp = $dateTime;
        }

        // 设置地区
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        $formatter = self::getFormatter(
            $locale,
            \IntlDateFormatter::SHORT,
            \IntlDateFormatter::NONE,
            date_default_timezone_get(),
            pattern: self::displayPattern('month', 'i18n_month_pattern', 'M月')
        );

        // 格式化时间
        return $formatter->format($unixTimestamp);
    }

    /**
     * 获取格式化的日期格式.
     */
    public static function getFormatDate(int|string $dateTime, ?string $locale = ''): string
    {
        if (empty($dateTime)) {
            return '';
        }

        // 转换为时间戳
        if (! is_numeric($dateTime)) {
            $unixTimestamp = self::strtotime($dateTime);
            if (empty($unixTimestamp)) {
                return $dateTime;
            }
        } else {
            $unixTimestamp = $dateTime;
        }

        // 设置地区
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        $formatter = self::getFormatter(
            $locale,
            \IntlDateFormatter::SHORT,
            \IntlDateFormatter::NONE,
            date_default_timezone_get(),
            pattern: self::displayPattern('date', 'i18n_date_pattern', 'yyyy/MM/dd')
        );

        // 格式化时间
        return $formatter->format($unixTimestamp);
    }

    /**
     * 获取格式化的时间格式.
     */
    public static function getFormatTime(int|string $dateTime, ?string $locale = ''): string
    {
        if (empty($dateTime)) {
            return '';
        }

        // 转换为时间戳
        if (! is_numeric($dateTime)) {
            $unixTimestamp = self::strtotime($dateTime);
            if (empty($unixTimestamp)) {
                return $dateTime;
            }
        } else {
            $unixTimestamp = $dateTime;
        }

        // 设置地区
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        $formatter = self::getFormatter(
            $locale,
            \IntlDateFormatter::NONE,
            \IntlDateFormatter::SHORT,
            date_default_timezone_get(),
            pattern: self::displayPattern('time', 'i18n_time_pattern', 'HH:mm')
        );

        // 格式化时间
        return $formatter->format($unixTimestamp);
    }

    /**
     * 获取自定义格式的时间（默认为周几）.
     */
    public static function getFormatDateByPattern(int|string $dateTime, string $pattern = 'EEEE', ?string $locale = ''): string
    {
        if (empty($dateTime)) {
            return '';
        }

        // 转换为时间戳
        if (! is_numeric($dateTime)) {
            $unixTimestamp = self::strtotime($dateTime);
            if (empty($unixTimestamp)) {
                return $dateTime;
            }
        } else {
            $unixTimestamp = $dateTime;
        }

        // 设置地区
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        $formatter = self::getFormatter(
            $locale,
            \IntlDateFormatter::FULL,
            \IntlDateFormatter::FULL,
            date_default_timezone_get(),
            \IntlDateFormatter::GREGORIAN,
            $pattern
        );

        // 格式化时间
        return $formatter->format($unixTimestamp);
    }

    /**
     * 转换为 YYYY-MM-DD HH:II:SS 的日期时间格式（一般用于保存）.
     */
    public static function convertDateTime(string $dateTime, ?string $locale = ''): string
    {
        if (empty($dateTime)) {
            return '';
        }

        // 设置地区
        empty($locale) && $locale = cfg('system_locale') ?: 'zh-CN';

        $formatter = self::getFormatter($locale, \IntlDateFormatter::SHORT, \IntlDateFormatter::SHORT, date_default_timezone_get());

        // 转化为时间戳
        $unixTimestamp = $formatter->parse($dateTime);
        if (empty($unixTimestamp)) {
            return '';
        }
        return date('Y-m-d H:i:s', $unixTimestamp);
    }

    /**
     * 生成用于存储的实际时刻；关闭 UTC 模式时保持原 getTime() 的系统时区行为。
     * @param null|int $timestamp Unix 秒时间戳，null 表示当前时刻；不接受本地日期字符串
     */
    public static function getStorageDateTime(?int $timestamp = null): string
    {
        $timestamp ??= time();
        return TimeZoneConfigHelper::isUtcEnabled()
            ? gmdate('Y-m-d H:i:s', $timestamp)
            : self::getDateTimeByUnixTimestamp($timestamp);
    }

    /**
     * 将明确按 UTC 存储的实际时刻转为本地展示文本，不改变原始值或进程默认时区。
     * @param int|string $utcDateTime UTC 的 Y-m-d H:i:s[.微秒] 字符串或 Unix 秒时间戳
     * @param string $timeZone 已解析的有效用户/机构 IANA 时区，不能传固定偏移
     * @param string $pattern ICU 展示格式，结果不得作为原始 UTC 字段再次保存
     * @param string $locale 日期格式区域 locale，与界面语言分别维护
     * @throws \InvalidArgumentException 输入不是实际时刻、日历日期非法或时区无效
     */
    public static function formatUtcDateTime(int|string $utcDateTime, string $timeZone, string $pattern = 'yyyy-MM-dd HH:mm:ss', string $locale = 'zh-CN'): string
    {
        if ($utcDateTime === '') {
            return '';
        }
        if (! in_array($timeZone, TimeZoneConfigHelper::timeZones(), true)) {
            throw new \InvalidArgumentException('The display time zone must be a valid IANA identifier.');
        }
        if (is_int($utcDateTime)) {
            // 时间戳是原始时刻，不能对数值加减时区偏移。
            $instant = (new \DateTimeImmutable('@' . $utcDateTime))->setTimezone(new \DateTimeZone('UTC'));
        } else {
            // 纯日期、年月、纯时间和本地化展示文本不能进入实际时刻接口。
            if (! preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}(?:\.\d{1,6})?$/D', $utcDateTime)) {
                throw new \InvalidArgumentException('Expected a UTC Y-m-d H:i:s value, optionally with microseconds.');
            }
            $format = str_contains($utcDateTime, '.') ? '!Y-m-d H:i:s.u' : '!Y-m-d H:i:s';
            $instant = \DateTimeImmutable::createFromFormat($format, $utcDateTime, new \DateTimeZone('UTC'));
            $errors = \DateTimeImmutable::getLastErrors();
            if (! $instant || ($errors !== false && ($errors['warning_count'] || $errors['error_count']))) {
                throw new \InvalidArgumentException('Invalid UTC calendar date or time.');
            }
        }
        $formatter = self::getFormatter($locale, \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, $timeZone, pattern: $pattern);
        // ICU 的展示精度为毫秒；保留原始字段精度，禁止展示字符串回写存储字段。
        return $formatter->format($instant->getTimestamp() + (int) $instant->format('u') / 1000000);
    }

    /**
     * 生成模型 i18n 展示时间。仅日期时间且 UTC 开关开启时，把库存 UTC 值转到用户时区。
     * 纯日期、纯时间、关闭开关或无法识别的值保持原格式化。展示文本不得回写存储字段。
     * @param mixed $value 数据库原值或日期对象；日期对象取墙上数字，不能用其时间戳
     */
    public static function formatI18nDateTime(mixed $value, string $format): string
    {
        if ($format === 'datetime' && TimeZoneConfigHelper::isUtcEnabled()) {
            $source = self::utcDisplaySource($value);
            if ($source !== null && $source !== '') {
                try {
                    return self::formatInstantInContext($source);
                } catch (\Throwable $exception) {
                    stdLog()->warning('i18n utc datetime fallback: ' . $exception->getMessage());
                }
            }
        }
        return self::legacyI18nDateTime($value, $format);
    }

    /**
     * 将已明确语义的实际时刻按有效用户/机构时区及区域格式展示。
     * @param int|string $dateTime Unix 秒数或 UTC 的 Y-m-d H:i:s[.微秒]，不能传合同日历日期、账期或本地输入
     * @param null|string $locale 调用方显式 locale；null 时使用独立的日期格式区域配置
     * @return string 仅供展示，不得作为原始 UTC 字段再次提交；关闭 UTC 模式时保留旧工具行为
     */
    public static function formatInstantInContext(int|string $dateTime, ?string $locale = null): string
    {
        if ($dateTime === '') {
            return '';
        }
        if (! TimeZoneConfigHelper::isUtcEnabled()) {
            return self::getFormatDateTime($dateTime, $locale);
        }
        $configuration = DateTimeContextHelper::resolve();
        return self::formatUtcDateTime(
            $dateTime,
            $configuration['time_zone'],
            $configuration['patterns']['date_time'],
            $locale ?: $configuration['locale']
        );
    }

    /**
     * 把业务日期的日界转成可与库存 UTC 时刻比较的时间。
     * UTC 未开启时保持原来的墙上日界，避免影响未启用时区的客户。
     * 时区与选择器相同：用户设置优先，其次机构默认时区，最后 SERVER_TIME_ZONE。
     * @param string $date Y-m-d 业务日期，不是 UTC 时刻
     * @param string $boundary start 为 00:00:00，end 为 23:59:59
     */
    public static function businessBoundaryUtc(string $date, string $boundary = 'start', int $orgId = 0): string
    {
        $wall = $date . ($boundary === 'end' ? ' 23:59:59' : ' 00:00:00');
        if (! TimeZoneConfigHelper::isUtcEnabled()) {
            return $wall;
        }
        $timeZone = self::boundaryZone($orgId);
        $candidates = self::localInputUtcCandidates($wall, $timeZone);
        if ($candidates !== []) {
            // 重复时段：一天的开始含第一次，结束含最后一次。
            $chosen = $boundary === 'end' ? $candidates[array_key_last($candidates)] : $candidates[0];

            return $chosen['value'];
        }

        return self::missingDayBoundaryUtc($date, $boundary, $timeZone);
    }

    /**
     * 库存 UTC 时刻转回当前有效时区的墙上时间。UTC 未开启时只规范格式，不换算。
     */
    public static function businessWallFromStoredInstant(string $storedInstant, int $orgId = 0): string
    {
        $timestamp = strtotime($storedInstant);
        if ($timestamp === false) {
            return $storedInstant;
        }
        if (! TimeZoneConfigHelper::isUtcEnabled()) {
            return date('Y-m-d H:i:s', $timestamp);
        }
        return self::utcToLocalInput(date('Y-m-d H:i:s', $timestamp), self::boundaryZone($orgId));
    }

    /**
     * 从库存 UTC 时刻取出业务日期。不能直接对 UTC 字符串取 Y-m-d。
     */
    public static function businessDateFromStoredInstant(string $storedInstant, int $orgId = 0): string
    {
        return substr(self::businessWallFromStoredInstant($storedInstant, $orgId), 0, 10);
    }

    /**
     * 机构当前业务日，只用于日历日比较。关闭 UTC 时等于进程时区的今天。
     * 开启后使用机构默认时区，不用当前用户的显示时区。
     */
    public static function currentBusinessDate(int $orgId = 0): string
    {
        if (! TimeZoneConfigHelper::isUtcEnabled()) {
            return date('Y-m-d');
        }
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
            ->setTimezone(self::inputTimeZone(self::organizationBusinessZone($orgId)))
            ->format('Y-m-d');
    }

    /**
     * 当前查看口径的日历日。有查看人时用个人时区，否则用机构，最后用部署时区。
     * 关闭 UTC 时等于进程时区的今天，避免改变未启用时区的客户。
     */
    public static function currentBoundaryDate(int $orgId = 0): string
    {
        if (! TimeZoneConfigHelper::isUtcEnabled()) {
            return date('Y-m-d');
        }
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
            ->setTimezone(self::inputTimeZone(self::boundaryZone($orgId)))
            ->format('Y-m-d');
    }

    /** 只在日历日上移动天数，不把日期当成 UTC 时刻。 */
    public static function shiftCalendarDate(string $date, int $days): string
    {
        $day = substr(trim($date), 0, 10);
        if ($days === 0) {
            return $day;
        }
        $prefix = $days > 0 ? '+' : '';
        return (new \DateTimeImmutable($day))->modify($prefix . $days . ' days')->format('Y-m-d');
    }

    /**
     * 机构业务日历上的相对日期，结果仍是墙上日期，不能拿去和 UTC 时刻比较。
     * 关闭 UTC 时保持原来的 date/strtotime。
     */
    public static function organizationCalendarBound(string $modify = 'today', string $clock = '00:00:00', int $orgId = 0): string
    {
        $orgId = self::resolveContextOrgId($orgId);
        if (! TimeZoneConfigHelper::isUtcEnabled()) {
            $timestamp = strtotime($modify === 'today' ? 'today' : $modify);
            return $clock === '' ? date('Y-m-d', $timestamp) : date('Y-m-d ' . $clock, $timestamp);
        }
        $base = new \DateTimeImmutable(self::currentBusinessDate($orgId));
        $day = ($modify === 'today' ? $base : $base->modify($modify))->format('Y-m-d');
        return $clock === '' ? $day : $day . ' ' . $clock;
    }

    /**
     * 查看人口径的相对日界，转成可与库存 UTC 时刻比较的时间。
     * 关闭 UTC 时保持原来的进程时区日界。
     */
    public static function boundaryInstant(string $modify = 'today', string $boundary = 'start', int $orgId = 0): string
    {
        $orgId = self::resolveContextOrgId($orgId);
        if (! TimeZoneConfigHelper::isUtcEnabled()) {
            $timestamp = strtotime($modify === 'today' ? 'today' : $modify);
            return date($boundary === 'end' ? 'Y-m-d 23:59:59' : 'Y-m-d 00:00:00', $timestamp);
        }
        $base = new \DateTimeImmutable(self::currentBoundaryDate($orgId));
        $day = ($modify === 'today' ? $base : $base->modify($modify))->format('Y-m-d');
        return self::businessBoundaryUtc($day, $boundary === 'end' ? 'end' : 'start', $orgId);
    }

    /**
     * 查看人口径的本周或本月边界，转成可与库存 UTC 时刻比较的时间。
     * 周从周一开始到周日结束，与原来的 Carbon 默认周一致。
     * 关闭 UTC 时仍返回进程时区的墙上时间，不换算。
     */
    public static function boundaryPeriodInstant(string $period, string $boundary = 'start', int $orgId = 0): string
    {
        if (! in_array($period, ['week', 'month'], true) || ! in_array($boundary, ['start', 'end'], true)) {
            throw new \InvalidArgumentException('Expected a week or month boundary.');
        }
        $orgId = self::resolveContextOrgId($orgId);
        if (! TimeZoneConfigHelper::isUtcEnabled()) {
            return self::viewerPeriodEdge($period, $boundary, new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        }
        $local = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
            ->setTimezone(self::inputTimeZone(self::boundaryZone($orgId)));

        return self::viewerPeriodEdge($period, $boundary, $local)
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
    }

    /** 机构当地时刻是否已到指定钟点。关闭 UTC 时仍用进程时区。 */
    public static function organizationClockReached(int $orgId, string $hourMinute): bool
    {
        if (! TimeZoneConfigHelper::isUtcEnabled()) {
            return time() >= strtotime(date('Y-m-d ' . $hourMinute . ':00'));
        }
        $now = self::organizationNow($orgId);
        $remindAt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $now->format('Y-m-d') . ' ' . $hourMinute . ':00', $now->getTimezone());
        return $remindAt !== false && $now >= $remindAt;
    }

    /**
     * 机构业务日的日界，转成可与库存 UTC 时刻比较的时间。不使用当前查看人的时区。
     */
    public static function organizationInstantBound(string $modify = 'today', string $boundary = 'start', int $orgId = 0): string
    {
        $orgId = self::resolveContextOrgId($orgId);
        if (! TimeZoneConfigHelper::isUtcEnabled()) {
            $timestamp = strtotime($modify === 'today' ? 'today' : $modify);
            return date($boundary === 'end' ? 'Y-m-d 23:59:59' : 'Y-m-d 00:00:00', $timestamp);
        }
        return DateTimeContextHelper::runForOrganization($orgId, function () use ($orgId, $modify, $boundary): string {
            $base = new \DateTimeImmutable(self::currentBusinessDate($orgId));
            $day = ($modify === 'today' ? $base : $base->modify($modify))->format('Y-m-d');
            return self::businessBoundaryUtc($day, $boundary === 'end' ? 'end' : 'start', $orgId);
        });
    }

    /**
     * UTC 存储值转为选择器的本地墙上时间，保留输入秒数及微秒精度。
     * @param string $value Y-m-d H:i[:s[.u]]，不得传纯日期或 Unix 数字
     */
    public static function utcToLocalInput(string $value, string $timeZone): string
    {
        $instant = self::parseInputDateTime($value);
        return $instant->setTimezone(self::inputTimeZone($timeZone))->format(self::inputDateTimePattern($value));
    }

    /**
     * 枚举本地输入的所有 UTC 候选。空数组表示缺失时段；多个候选必须由用户明确选择。
     * @return array<int, array{value: string, offset: string}> 按实际时刻先后排序，offset 仅用于提示
     */
    public static function localInputUtcCandidates(string $value, string $timeZone): array
    {
        // 先按 UTC 解析日历数字，防止 PHP 静默把缺失时间推进或替用户选择重复时段。
        $wall = self::parseInputDateTime($value);
        $zone = self::inputTimeZone($timeZone);
        $timestamp = $wall->getTimestamp();
        $span = 2 * 86400;
        $transitions = $zone->getTransitions($timestamp - $span, $timestamp + $span);
        $offsets = $transitions === false ? [$zone->getOffset($wall)] : array_column($transitions, 'offset');
        $pattern = self::inputDateTimePattern($value);
        $candidates = [];
        foreach (array_unique($offsets) as $offset) {
            $utc = $wall->modify(sprintf('%+d seconds', -$offset));
            $local = $utc->setTimezone($zone);
            if ($local->format('Y-m-d H:i:s.u') !== $wall->format('Y-m-d H:i:s.u')) {
                continue;
            }
            $candidates[$utc->getTimestamp()] = ['value' => $utc->format($pattern), 'offset' => $local->format('P')];
        }
        ksort($candidates, SORT_NUMERIC);
        return array_values($candidates);
    }

    /**
     * locale列表，用于格式化时间选择.
     */
    public static function localeList(): array
    {
        return [
            'zh-CN',
            'af-ZA',
            'am-ET',
            'ar-AE',
            'ar-BH',
            'ar-DZ',
            'ar-EG',
            'ar-IQ',
            'ar-JO',
            'ar-KW',
            'ar-LB',
            'ar-LY',
            'ar-MA',
            'arn-CL',
            'ar-OM',
            'ar-QA',
            'ar-SA',
            'ar-SY',
            'ar-TN',
            'ar-YE',
            'as-IN',
            'az-Cyrl-AZ',
            'az-Latn-AZ',
            'ba-RU',
            'be-BY',
            'bg-BG',
            'bn-BD',
            'bn-IN',
            'bo-CN',
            'br-FR',
            'bs-Cyrl-BA',
            'bs-Latn-BA',
            'ca-ES',
            'co-FR',
            'cs-CZ',
            'cy-GB',
            'da-DK',
            'de-AT',
            'de-CH',
            'de-DE',
            'de-LI',
            'de-LU',
            'dsb-DE',
            'dv-MV',
            'el-GR',
            'en-029',
            'en-AU',
            'en-BZ',
            'en-CA',
            'en-GB',
            'en-IE',
            'en-IN',
            'en-JM',
            'en-MY',
            'en-NZ',
            'en-PH',
            'en-SG',
            'en-TT',
            'en-US',
            'en-ZA',
            'en-ZW',
            'es-AR',
            'es-BO',
            'es-CL',
            'es-CO',
            'es-CR',
            'es-DO',
            'es-EC',
            'es-ES',
            'es-GT',
            'es-HN',
            'es-MX',
            'es-NI',
            'es-PA',
            'es-PE',
            'es-PR',
            'es-PY',
            'es-SV',
            'es-US',
            'es-UY',
            'es-VE',
            'et-EE',
            'eu-ES',
            'fa-IR',
            'fi-FI',
            'fil-PH',
            'fo-FO',
            'fr-BE',
            'fr-CA',
            'fr-CH',
            'fr-FR',
            'fr-LU',
            'fr-MC',
            'fy-NL',
            'ga-IE',
            'gd-GB',
            'gl-ES',
            'gsw-FR',
            'gu-IN',
            'ha-Latn-NG',
            'he-IL',
            'hi-IN',
            'hr-BA',
            'hr-HR',
            'hsb-DE',
            'hu-HU',
            'hy-AM',
            'id-ID',
            'ig-NG',
            'ii-CN',
            'is-IS',
            'it-CH',
            'it-IT',
            'iu-Cans-CA',
            'iu-Latn-CA',
            'ja-JP',
            'ka-GE',
            'kk-KZ',
            'kl-GL',
            'km-KH',
            'kn-IN',
            'kok-IN',
            'ko-KR',
            'ky-KG',
            'lb-LU',
            'lo-LA',
            'lt-LT',
            'lv-LV',
            'mi-NZ',
            'mk-MK',
            'ml-IN',
            'mn-MN',
            'mn-Mong-CN',
            'moh-CA',
            'mr-IN',
            'ms-BN',
            'ms-MY',
            'mt-MT',
            'nb-NO',
            'ne-NP',
            'nl-BE',
            'nl-NL',
            'nn-NO',
            'nso-ZA',
            'oc-FR',
            'or-IN',
            'pa-IN',
            'pl-PL',
            'prs-AF',
            'ps-AF',
            'pt-BR',
            'pt-PT',
            'qut-GT',
            'quz-BO',
            'quz-EC',
            'quz-PE',
            'rm-CH',
            'ro-RO',
            'ru-RU',
            'rw-RW',
            'sah-RU',
            'sa-IN',
            'se-FI',
            'se-NO',
            'se-SE',
            'si-LK',
            'sk-SK',
            'sl-SI',
            'sma-NO',
            'sma-SE',
            'smj-NO',
            'smj-SE',
            'smn-FI',
            'sms-FI',
            'sq-AL',
            'sr-Cyrl-BA',
            'sr-Cyrl-CS',
            'sr-Cyrl-ME',
            'sr-Cyrl-RS',
            'sr-Latn-BA',
            'sr-Latn-CS',
            'sr-Latn-ME',
            'sr-Latn-RS',
            'sv-FI',
            'sv-SE',
            'sw-KE',
            'syr-SY',
            'ta-IN',
            'te-IN',
            'tg-Cyrl-TJ',
            'th-TH',
            'tk-TM',
            'tn-ZA',
            'tr-TR',
            'tt-RU',
            'tzm-Latn-DZ',
            'ug-CN',
            'uk-UA',
            'ur-PK',
            'uz-Cyrl-UZ',
            'uz-Latn-UZ',
            'vi-VN',
            'wo-SN',
            'xh-ZA',
            'yo-NG',
            'zh-HK',
            'zh-MO',
            'zh-SG',
            'zh-TW',
            'zu-ZA',
        ];
    }

    /**
     * 机构本地当前时刻。关闭 UTC 时等于进程时区的现在，避免未启用客户改变日历日。
     */
    public static function organizationNow(int $orgId): \DateTimeImmutable
    {
        if (! TimeZoneConfigHelper::isUtcEnabled()) {
            return new \DateTimeImmutable('now');
        }
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
            ->setTimezone(self::inputTimeZone(self::organizationBusinessZone($orgId)));
    }

    /**
     * 机构本地墙上时间。计划应到、班次提醒等日历钟点用它比较，不能和 UTC 库存时刻混比。
     */
    public static function organizationWallClock(int $orgId, string $format = 'Y-m-d H:i:s'): string
    {
        return self::organizationNow($orgId)->format($format);
    }

    /** 在给定时区的当前时刻上取本周或本月的起止。周一 00:00:00 起，周日 23:59:59 止。 */
    /**
     * 日界落在夏令时缺口中时使用。开始取当天第一个有效时刻，结束取当天最后一个有效时刻。
     */
    private static function missingDayBoundaryUtc(string $date, string $boundary, string $timeZone): string
    {
        $zone = self::inputTimeZone($timeZone);
        $wall = $date . ($boundary === 'end' ? ' 23:59:59' : ' 00:00:00');
        $nominal = self::parseInputDateTime($wall)->getTimestamp();
        $transitions = $zone->getTransitions($nominal - 172800, $nominal + 172800);
        if ($transitions === false) {
            throw new \InvalidArgumentException('Business day boundary does not map to a UTC instant.');
        }
        if ($boundary !== 'end') {
            foreach ($transitions as $transition) {
                $local = (new \DateTimeImmutable('@' . $transition['ts']))->setTimezone($zone);
                if ($local->format('Y-m-d') === $date) {
                    return gmdate('Y-m-d H:i:s', $transition['ts']);
                }
            }
        }
        foreach ($transitions as $transition) {
            $local = (new \DateTimeImmutable('@' . $transition['ts']))->setTimezone($zone);
            if ($local->format('Y-m-d') > $date) {
                return gmdate('Y-m-d H:i:s', $transition['ts'] - 1);
            }
        }
        throw new \InvalidArgumentException('Business day boundary does not map to a UTC instant.');
    }

    private static function viewerPeriodEdge(string $period, string $boundary, \DateTimeImmutable $local): \DateTimeImmutable
    {
        if ($period === 'week') {
            $monday = $local->modify('-' . ((int) $local->format('N') - 1) . ' days')->setTime(0, 0, 0);

            return $boundary === 'end' ? $monday->modify('+6 days')->setTime(23, 59, 59) : $monday;
        }
        if ($boundary === 'end') {
            return $local->modify('last day of this month')->setTime(23, 59, 59);
        }

        return $local->modify('first day of this month')->setTime(0, 0, 0);
    }

    private static function resolveContextOrgId(int $orgId): int
    {
        if ($orgId > 0) {
            return $orgId;
        }
        if (function_exists('contextGet')) {
            $user = contextGet('nowUser');
            if (is_object($user) && ! empty($user->org_id)) {
                return (int) $user->org_id;
            }
        }
        try {
            return (int) (DateTimeContextHelper::resolve()['org_id'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /** 机构未配置或读取失败时回退部署时区，避免定时任务改用浏览者时区。 */
    private static function organizationBusinessZone(int $orgId): string
    {
        if ($orgId > 0) {
            try {
                $orgZone = TimeZoneConfigHelper::getOrgTimeZone($orgId, env('APP_NAME') !== 'org');
                if (is_string($orgZone) && $orgZone !== '' && in_array($orgZone, TimeZoneConfigHelper::timeZones(), true)) {
                    return $orgZone;
                }
            } catch (\Throwable) {
            }
        }
        $server = env('SERVER_TIME_ZONE', 'Asia/Shanghai');
        return is_string($server) && $server !== '' && in_array($server, TimeZoneConfigHelper::timeZones(), true)
            ? $server : 'Asia/Shanghai';
    }

    /**
     * 与选择器的有效时区顺序一致。
     * 有查看人时用个人时区；没有查看人时用调用方传入的机构，再没有才用部署时区。
     * 无身份时 resolve 仍会返回 SERVER_TIME_ZONE，不能因此忽略已经传入的机构。
     */
    private static function boundaryZone(int $orgId = 0): string
    {
        $resolved = [];
        try {
            $resolved = DateTimeContextHelper::resolve();
        } catch (\Throwable) {
        }
        $uid = (int) ($resolved['uid'] ?? 0);
        $zone = $resolved['time_zone'] ?? '';
        if ($uid > 0 && self::isIanaTimeZone($zone)) {
            return $zone;
        }
        $targetOrgId = $orgId > 0 ? $orgId : (int) ($resolved['org_id'] ?? 0);
        if ($targetOrgId > 0) {
            // 上下文里的机构时区已经解析过，只有调用方另外指定机构时才再读配置。
            if ($orgId <= 0 && self::isIanaTimeZone($zone)) {
                return $zone;
            }
            try {
                $orgZone = TimeZoneConfigHelper::getOrgTimeZone($targetOrgId, env('APP_NAME') !== 'org');
                if (self::isIanaTimeZone($orgZone)) {
                    return $orgZone;
                }
            } catch (\Throwable) {
            }
        }
        $server = env('SERVER_TIME_ZONE', 'Asia/Shanghai');
        return self::isIanaTimeZone($server) ? $server : 'Asia/Shanghai';
    }

    /** 只接受可持久化的 IANA 标识，固定偏移和空值都不能当作时区。 */
    private static function isIanaTimeZone(mixed $zone): bool
    {
        return is_string($zone) && $zone !== '' && in_array($zone, TimeZoneConfigHelper::timeZones(), true);
    }

    /** 取出可按 UTC 解析的库存时刻；纯日期等无法识别的值返回 null。 */
    private static function utcDisplaySource(mixed $value): int|string|null
    {
        if ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d H:i:s');
        }
        if (is_int($value)) {
            return $value;
        }
        if (! is_string($value)) {
            return null;
        }
        $value = str_replace('T', ' ', trim($value));
        if (preg_match('/^\d+$/', $value) === 1) {
            return (int) $value;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value) === 1) {
            $value .= ':00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}(?:\.\d{1,6})?$/', $value) !== 1) {
            return null;
        }
        return $value;
    }

    /** 保持原 i18n 格式化，不把纯日期或关闭开关的值解释为 UTC。 */
    private static function legacyI18nDateTime(mixed $value, string $format): string
    {
        if ($value instanceof \DateTimeInterface) {
            return self::getDateTimeByUnixTimestamp($value->getTimestamp(), $format);
        }
        if (is_int($value) || (is_string($value) && preg_match('/^\d+$/', $value) === 1)) {
            return self::getDateTimeByUnixTimestamp((int) $value, $format);
        }
        if (! is_string($value) || $value === '') {
            return '';
        }
        return self::getDateTimeByUnixTimestamp(self::strtotime($value), $format);
    }

    /** 严格校验日历数字；不依赖进程默认时区，不接受自动溢出的日期。 */
    private static function parseInputDateTime(string $value): \DateTimeImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(?::\d{2}(?:\.\d{1,6})?)?$/D', $value)) {
            throw new \InvalidArgumentException('Expected a complete date and time.');
        }
        $pattern = strlen($value) === 16 ? '!Y-m-d H:i' : (str_contains($value, '.') ? '!Y-m-d H:i:s.u' : '!Y-m-d H:i:s');
        $date = \DateTimeImmutable::createFromFormat($pattern, $value, new \DateTimeZone('UTC'));
        $errors = \DateTimeImmutable::getLastErrors();
        if (! $date || ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) || (int) $date->format('Y') < 1) {
            throw new \InvalidArgumentException('Invalid calendar date or time.');
        }
        return $date;
    }

    /** 选择器输出统一补齐秒，微秒输入保留完整精度，避免再次保存时丢失实际时刻。 */
    private static function inputDateTimePattern(string $value): string
    {
        return str_contains($value, '.') ? 'Y-m-d H:i:s.u' : 'Y-m-d H:i:s';
    }

    /** 接受 IANA 标识；固定偏移不是可持久化的用户时区。 */
    private static function inputTimeZone(string $timeZone): \DateTimeZone
    {
        if (! in_array($timeZone, TimeZoneConfigHelper::timeZones(), true)) {
            throw new \InvalidArgumentException('Expected an IANA time zone.');
        }
        return new \DateTimeZone($timeZone);
    }

    /**
     * 获取可复用的 IntlDateFormatter 实例。
     */

    /** 展示格式优先使用当前用户日期区域，避免列表继续读取全局参数设置。 */
    private static function displayPattern(string $field, string $configName, string $default): string
    {
        if (cfg('open_internationalize') && ! Context::has('bailing.datetime.resolving')) {
            $cacheKey = 'bailing.datetime.display_patterns';
            if (! Context::has($cacheKey)) {
                $patterns = [];
                try {
                    $resolved = DateTimeContextHelper::resolve(false);
                    $patterns = is_array($resolved['patterns'] ?? null) ? $resolved['patterns'] : [];
                } catch (\Throwable $exception) {
                    stdLog()->warning('date display pattern fallback: ' . $exception->getMessage());
                }
                Context::set($cacheKey, $patterns);
            }
            $patterns = Context::get($cacheKey);
            if (is_string($patterns[$field] ?? null) && $patterns[$field] !== '') {
                return $patterns[$field];
            }
        }
        return cfg($configName) ?: $default;
    }

    private static function getFormatter(
        string $locale,
        int $dateType,
        int $timeType,
        ?string $timezone = null,
        ?int $calendar = null,
        ?string $pattern = null
    ): \IntlDateFormatter {
        $cacheKey = serialize([$locale, $dateType, $timeType, $timezone, $calendar, $pattern]);
        if (! isset(self::$formatterCache[$cacheKey])) {
            $formatter = new \IntlDateFormatter($locale, $dateType, $timeType, $timezone, $calendar);
            if ($pattern !== null) {
                $formatter->setPattern($pattern);
            }
            self::$formatterCache[$cacheKey] = $formatter;
        }

        return self::$formatterCache[$cacheKey];
    }

    /**
     * 机构当地钟点已到且该业务日尚未处理时占一条记录。
     * 只有会发消息、建合同或重复触发事件的任务调用。状态变更靠原查询条件避免重复。
     */
    public static function claimOrganizationJob(string $jobKey, int $orgId, string $hourMinute): bool
    {
        if ($orgId <= 0 || ! self::organizationClockReached($orgId, $hourMinute)) {
            return false;
        }
        $inserted = Db::table("bailing_business_job_mark")->insertOrIgnore([
            "job_key" => $jobKey,
            "org_id" => $orgId,
            "business_date" => self::currentBusinessDate($orgId),
            "created_at" => date("Y-m-d H:i:s"),
        ]);

        return $inserted > 0;
    }

    /**
     * 动作失败时删除占用，下一小时可以补跑。成功后的记录保留到下一个业务日。
     */
    public static function releaseOrganizationJob(string $jobKey, int $orgId): void
    {
        if ($orgId <= 0) {
            return;
        }
        Db::table("bailing_business_job_mark")
            ->where("job_key", $jobKey)
            ->where("org_id", $orgId)
            ->where("business_date", self::currentBusinessDate($orgId))
            ->delete();
    }

}
