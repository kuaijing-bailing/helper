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

/** 只处理执行身份生命周期和范围签名，不查询业务用户或推断授权范围。 */
final class PushExecutionContext
{
    /**
     * 在指定身份下执行回调，成功、异常及嵌套调用均恢复原身份，异常原样向上传递。
     * @param object $user 业务已经校验的执行身份
     * @param callable(): array<string, mixed> $callback 来源校验或分页读取
     * @return array<string, mixed> 回调返回的来源结果
     */
    public static function withUser(object $user, callable $callback): array
    {
        $previousUser = contextGet('nowUser');
        contextSet('nowUser', $user);
        try {
            return $callback();
        } finally {
            contextSet('nowUser', $previousUser);
        }
    }

    /**
     * 对已确认的权限范围签名，维度和标识顺序不影响结果，不修改调用方入参。
     * @param array<string, array<int, int>|bool|int|string> $scope 业务已经确认的有效权限范围
     */
    public static function scopeSignature(array $scope): string
    {
        ksort($scope);
        foreach ($scope as &$ids) {
            if (is_array($ids)) {
                $ids = array_map(intval(...), $ids);
                sort($ids, SORT_NUMERIC);
                continue;
            }
            $ids = is_int($ids) || is_bool($ids) ? (int) $ids : (string) $ids;
        }
        unset($ids);

        return hash('sha256', json_encode($scope, JSON_THROW_ON_ERROR));
    }
}
