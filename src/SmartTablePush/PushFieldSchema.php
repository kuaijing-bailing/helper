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

use Bailing\Helper\StrHelper;

/** 整理前端声明的推送字段，字段范围仍由来源服务判断。 */
final class PushFieldSchema
{
    /**
     * 补齐字段标识和关联信息，保留前端声明的类型。
     * @param array<string, mixed> $field 前端列声明或任务保存的字段定义
     * @param string $source 来源服务指定的来源标识
     * @return array<string, mixed> 可供定时任务回放的字段定义
     */
    public static function normalize(array $field, string $source): array
    {
        $push = is_array($field['push'] ?? null) ? $field['push'] : [];
        $key = self::text($field['key'] ?? null);
        $type = self::text($field['column_type'] ?? $push['type'] ?? 'text');
        $valueKey = self::text($push['value_key'] ?? $key);
        $referenceKind = self::text($field['reference_kind'] ?? $push['reference_kind'] ?? '');
        $referenceIdKey = self::text($field['reference_id_key'] ?? $push['reference_id_key'] ?? '');
        if (in_array($type, ['person', 'room'], true)) {
            $referenceKind = $referenceKind !== '' ? $referenceKind : $type;
            $referenceIdKey = $referenceIdKey !== '' ? $referenceIdKey : $valueKey;
        }
        $canonicalPush = [];
        if ($valueKey !== '' && $valueKey !== $key) {
            $canonicalPush['value_key'] = $valueKey;
        }
        if ($type === 'date' && self::text($push['date_format'] ?? '') === 'datetime') {
            $canonicalPush['date_format'] = 'datetime';
        }

        return [
            'key' => $key,
            'source_field_id' => $source . '.' . $key,
            'title' => self::text($field['title'] ?? ''),
            'column_type' => $type,
            'reference_kind' => $referenceKind !== '' ? $referenceKind : null,
            'reference_id_key' => $referenceKind !== '' ? $referenceIdKey : null,
            'push' => $canonicalPush,
            'options' => array_values(is_array($field['options'] ?? null) ? $field['options'] : []),
            'target_field' => self::text($field['target_field'] ?? ''),
        ];
    }

    /** 字段声明只接受标量文本，结构化对象不能转换为合法标识。 */
    private static function text(mixed $value): string
    {
        return is_scalar($value) ? StrHelper::mb_trim((string) $value) : '';
    }
}
