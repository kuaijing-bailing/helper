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

use Bailing\Annotation\EnumCodeInterface;
use Bailing\Exception\BusinessException;
use Psr\Container\ContainerInterface;

/** 显式登记并分发可信数据源，不允许请求指定任意类或服务。 */
final class PushSourceDispatcher
{
    /**
     * 复用业务服务容器，未知来源沿用调用方多语言错误码；不吞掉数据源异常。
     * @param array<string, class-string<PushSourceInterface>> $sources 来源与适配器映射
     */
    public static function page(array $query, array $sources, ContainerInterface $container, EnumCodeInterface $failureCode): array
    {
        $code = $query['source_code'] ?? null;
        if (! is_string($code) || ! isset($sources[$code])) {
            throw new BusinessException((int) $failureCode->getCode(), $failureCode->genI18nMsg([], true));
        }
        $source = $container->get($sources[$code]);
        if (! $source instanceof PushSourceInterface) {
            throw new \LogicException('Push source must implement PushSourceInterface');
        }

        return ! empty($query['validate_only']) ? $source->describe($query) : $source->read($query);
    }
}
