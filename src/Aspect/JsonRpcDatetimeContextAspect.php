<?php

declare(strict_types=1);
/**
 * This file is part of Kuaijing Bailing.
 *
 * @link     https://www.kuaijingai.com
 * @document https://help.kuaijingai.com
 * @contact  www.kuaijingai.com 7*12 9:00-21:00
 */
namespace Bailing\Aspect;

use Bailing\Helper\Intl\DateTimeContextHelper;
use Hyperf\Di\Annotation\Aspect;
use Hyperf\Di\Aop\AbstractAspect;
use Hyperf\Di\Aop\ProceedingJoinPoint;

/**
 * 发出 JSON-RPC 前写入调用方用户和机构，下游据此解析显示时区。
 */
#[Aspect]
class JsonRpcDatetimeContextAspect extends AbstractAspect
{
    public array $classes = [
        'Hyperf\\RpcClient\\AbstractServiceClient::__generateData',
    ];

    public array $annotations = [];

    public function process(ProceedingJoinPoint $proceedingJoinPoint)
    {
        $previous = DateTimeContextHelper::attachRpcIdentity();
        try {
            return $proceedingJoinPoint->process();
        } finally {
            DateTimeContextHelper::releaseRpcResolving($previous);
        }
    }
}
