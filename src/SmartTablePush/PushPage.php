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

/** 组装标准分页数据，不规定业务游标算法；接收端仍须完整校验不可信 RPC 返回。 */
final class PushPage
{
    /** 与现有推送中心一致的单页最大条数。 */
    public const MAX_PAGE_SIZE = 500;

    /** 未传分页大小时使用上限，明确传入的大小由调用方保证不超过上限。 */
    public static function pageSize(mixed $size): int
    {
        if ($size === null || $size === '') {
            return self::MAX_PAGE_SIZE;
        }

        return (int) $size;
    }

    /**
     * 生成现有分页协议的数据部分，由调用方使用服务既有 RPC 成功信封包装。
     * @param array $metadata 权限签名、字段定义等元数据，不得覆盖分页核心字段
     */
    public static function data(array $rows, int $total, ?string $nextCursor, array $metadata): array
    {
        return ['total' => $total, 'list' => $rows, 'next_cursor' => $nextCursor, ...$metadata];
    }
}
