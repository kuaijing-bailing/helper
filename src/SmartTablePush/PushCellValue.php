<?php

declare(strict_types=1);
/**
 * This file is part of Kuaijing Bailing.
 *
 * @link     https://www.kuaijingai.com
 * @document https://help.kuaijingai.com
 * @contact  www.kuaijingai.com 7*12 9:00-21:00
 */

namespace Bailing\SmartTablePush;

/** 推送单元格的基础值转换，不解释业务字段、金额方向或展示文案。 */
final class PushCellValue
{
    /**
     * 按字段声明读取原值和业务引用；展示文本与房间值由来源提供。
     * @param array<string, mixed> $field PushFieldSchema 返回的规范字段
     * @param array<string, mixed> $row 来源已完成业务计算的数据行
     * @param string $display 来源列表或导出的展示文本
     * @return array{value: mixed, display: string, refs: array<int, array{kind: string, id: int}>, meta: array<mixed>}
     */
    public static function fromField(array $field, array $row, string $display): array
    {
        $type = $field['column_type'];
        $valueKey = $field['push']['value_key'] ?? $field['key'];
        $raw = $row[$valueKey] ?? null;
        $kind = (string) ($field['reference_kind'] ?? '');
        $id = $row[$field['reference_id_key'] ?? ''] ?? null;
        $value = match ($type) {
            'number' => self::numberValue($raw),
            'date' => self::isDate($raw) ? $raw : null,
            'single_select' => self::scalarValue($raw),
            'person' => self::positiveId($id) === null ? $display : ['uid' => self::positiveId($id), 'realname' => $display],
            default => $display,
        };

        return self::cell($value, $display, self::refs($kind, $id));
    }

    /**
     * 组装统一单元格，原值、展示值和业务引用由来源适配器提供。
     * @param array<int, array{kind: string, id: int}> $refs 稳定业务引用
     * @return array{value: mixed, display: string, refs: array<int, array{kind: string, id: int}>, meta: array<mixed>}
     */
    public static function cell(mixed $value, string $display, array $refs = []): array
    {
        return ['value' => $value, 'display' => $display, 'refs' => $refs, 'meta' => []];
    }

    /** 稳定业务码只接受标量，结构化展示对象不能冒充业务原值。 */
    public static function scalarValue(mixed $value): bool|float|int|string|null
    {
        return is_scalar($value) ? $value : null;
    }

    /**
     * 生成统一业务引用，仅接受正整数或平台整数范围内的纯数字字符串。
     * @return array<int, array{kind: string, id: int}>
     */
    public static function refs(string $kind, mixed $id): array
    {
        $id = self::positiveId($id);

        return $kind !== '' && $id !== null ? [['kind' => $kind, 'id' => $id]] : [];
    }

    /** 将数字标识规范为正整数，拒绝无效或溢出的标识；UUID 来源应自行保留字符串标识。 */
    public static function positiveId(mixed $id): ?int
    {
        if (is_int($id)) {
            return $id > 0 ? $id : null;
        }
        if (is_string($id) && ctype_digit($id)) {
            $digits = ltrim($id, '0');
            if ($digits === '') {
                return null;
            }
            $maximum = (string) PHP_INT_MAX;
            if (strlen($digits) > strlen($maximum) || (strlen($digits) === strlen($maximum) && strcmp($digits, $maximum) > 0)) {
                return null;
            }

            return (int) $digits;
        }

        return null;
    }

    /** 转换原始数值，保留数据库数值字符串以避免浮点转换丢失精度。 */
    public static function numberValue(mixed $value): float|int|string|null
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }
        if (is_string($value) && is_numeric($value)) {
            return $value;
        }

        return null;
    }

    /** 仅接受完整日期或日期时间，拒绝日期前缀编号及无效日历日期。 */
    public static function isDate(mixed $value): bool
    {
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})?)?$/D', $value, $parts) !== 1) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
