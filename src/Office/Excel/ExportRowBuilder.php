<?php

declare(strict_types=1);
/**
 * This file is part of Kuaijing Bailing.
 *
 * @link     https://www.kuaijingai.com
 * @document https://help.kuaijingai.com
 * @contact  www.kuaijingai.com 7*12 9:00-21:00
 */

namespace Bailing\Office\Excel;

/**
 * 按导入模板列顺序还原错误文件中的单元格。
 * 错误文件必须和导入模板对齐，不能因为缺字段、字典键或 Excel 日期序列把原数据写丢或写错列。
 */
class ExportRowBuilder
{
    /**
     * Excel 日期序列相对 Unix 时间的天数偏移，序列 0 对应 1899-12-30。
     */
    private const EXCEL_SERIAL_EPOCH_DAYS = 25569;

    /**
     * 一天的秒数，用于把整数日期序列换算成时间戳。
     */
    private const SECONDS_PER_DAY = 86400;

    /**
     * 按工作表原始行号排列错误数据。没有行号时保持调用方传入的顺序。
     *
     * @param array<int, mixed> $rows 待导出的行，并行导入完成顺序可能和模板不一致
     * @return array<int, mixed> 按 excel_row 升序后的行；无法识别行号时返回原数组
     */
    public static function sortByExcelRow(array $rows): array
    {
        if (! array_is_list($rows)) {
            return $rows;
        }
        $hasExcelRow = false;
        foreach ($rows as $row) {
            if (is_array($row) && array_key_exists('excel_row', $row)) {
                $hasExcelRow = true;
                break;
            }
        }
        if (! $hasExcelRow) {
            return $rows;
        }
        usort($rows, static function ($left, $right): int {
            $leftRow = is_array($left) ? (int) ($left['excel_row'] ?? 0) : 0;
            $rightRow = is_array($right) ? (int) ($right['excel_row'] ?? 0) : 0;

            return $leftRow <=> $rightRow;
        });

        return $rows;
    }

    /**
     * 按模板列生成一行导出值。
     * 模板里有而本行没有的列补空，避免后续列左移；字典反查失败时保留用户原值。
     *
     * @param array<int, array<string, mixed>> $properties 已按列序号排好的模板字段
     * @param array<string, mixed> $item 导入行，键为 DTO 字段名
     * @return array<int, mixed> 与模板列数一致的单元格值
     */
    public static function mapRow(array $properties, array $item): array
    {
        $yield = [];
        foreach ($properties as $property) {
            $name = (string) ($property['name'] ?? '');
            if ($name === '' || ! array_key_exists($name, $item)) {
                $yield[] = '';
                continue;
            }
            $value = $item[$name];
            if ((is_int($value) || is_string($value)) && ! empty($property['dictNameArr']) && is_array($property['dictNameArr'])) {
                $yield[] = array_key_exists($value, $property['dictNameArr']) ? $property['dictNameArr'][$value] : $value;
                continue;
            }
            if ((is_int($value) || is_string($value)) && ! empty($property['dictData']) && is_array($property['dictData'])) {
                $yield[] = array_key_exists($value, $property['dictData']) ? $property['dictData'][$value] : $value;
                continue;
            }
            if (! empty($property['path'])) {
                $yield[] = data_get($item, $property['path']);
                continue;
            }
            if (! empty($property['dateTime']) && is_numeric($value)) {
                $yield[] = self::formatExcelDate($value, (string) $property['dateTime']);
                continue;
            }
            $yield[] = $value;
        }

        return $yield;
    }

    /**
     * 把 Excel 日期序列格式化成导出文本。带小数或无法识别的值保持原样。
     *
     * @param int|string $value 单元格原值，整数序列或已经写好的日期文本
     * @param string $dateTime 模板声明的日期精度：date、time 或 datetime
     */
    public static function formatExcelDate(int|string $value, string $dateTime): string
    {
        if (! is_numeric($value)) {
            return (string) $value;
        }
        $serial = (float) $value;
        if (floor($serial) != $serial) {
            return (string) $value;
        }
        $format = match ($dateTime) {
            'time' => 'H:i:s',
            'datetime' => 'Y-m-d H:i:s',
            default => 'Y-m-d',
        };

        return date($format, ((int) $serial - self::EXCEL_SERIAL_EPOCH_DAYS) * self::SECONDS_PER_DAY);
    }
}
