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

/** 数据源负责业务权限、查询与转换，返回现有 RPC 成功信封；失败必须抛异常。 */
interface PushSourceInterface
{
    /**
     * 校验当前执行人及筛选，返回权威字段定义、查询快照及权限签名，不读取数据行。
     * @param array<string, mixed> $query 创建人、来源标识、范围、字段及查询快照
     * @return array<string, mixed> 既有 RPC 成功信封，data 包含字段及权限元数据
     */
    public function describe(array $query): array;

    /**
     * 按来源自己的游标读取一页，结束时 next_cursor 为 null，取数失败必须抛异常。
     * @param array<string, mixed> $query 校验请求内容及 page_size、cursor
     * @return array<string, mixed> 既有 RPC 成功信封，data 遵循 PushPage 协议
     */
    public function read(array $query): array;
}
