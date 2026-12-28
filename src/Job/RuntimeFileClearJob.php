<?php

declare(strict_types=1);
/**
 * This file is part of Kuaijing Bailing.
 *
 * @link     https://www.kuaijingai.com
 * @document https://help.kuaijingai.com
 * @contact  www.kuaijingai.com 7*12 9:00-21:00
 */

namespace Bailing\Job;

use Bailing\Annotation\XxlJobTask;
use Bailing\Event\RuntimeFileClear;
use Bailing\Helper\FileHelper;
use Bailing\Model\BailingDataImportSubTask;
use Hyperf\Coordinator\Constants;
use Hyperf\Coordinator\CoordinatorManager;
use Hyperf\Di\Annotation\Inject;
use Hyperf\XxlJob\Annotation\XxlJob;
use Hyperf\XxlJob\Handler\AbstractJobHandler;
use Hyperf\XxlJob\Logger\JobExecutorLoggerInterface;
use Hyperf\XxlJob\Requests\RunRequest;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * 缓存文件的清空（日志）每天凌晨2点2分执行，轮询保证每天都能执行到一个.
 */
#[XxlJob('planRuntimeFileClear')]
#[XxlJobTask(jobDesc: '缓存文件的清空（日志）', cron: '0 2 2 * * ?', jobHandler: 'planRuntimeFileClear', routeStrategy: 'ROUND')]
class RuntimeFileClearJob extends AbstractJobHandler
{
    #[Inject]
    protected JobExecutorLoggerInterface $jobExecutorLogger;

    /**
     * 清理过期运行文件和临时文件，保留 runtime 中的程序缓存。
     */
    public function execute(RunRequest $request): void
    {
        $fileList = FileHelper::getDirFiles(RUNTIME_BASE_PATH . '/', false);
        stdLog()->info('清空缓存日志文件开始执行，文件总数：' . strval(count($fileList)));
        $clearCount = 0;
        foreach ($fileList as $item) {
            // Blade 只在初始化时创建 view，常驻进程运行中删除该目录会导致预览白屏。
            if (! str_contains($item['pathName'], '/container/') && ! str_contains($item['pathName'], '/view/') && ! str_contains($item['pathName'], 'hyperf.pid')) {
                if (isDevEnv()) {
                    $day = cfg('clear_cache_day') ?: 1;
                } else {
                    $day = cfg('clear_cache_day') ?: 7;
                }
                if ($item['mTime'] < time() - $day * 86400) {
                    if (! str_contains($item['pathName'], '/xxl_job/')) {
                        stdLog()->info('清空缓存日志文件欲删除：', [$item['pathName'], date('Y-m-d H:i:s', $item['mTime'])]);
                    }
                    if (@unlink($item['pathName'])) {
                        ++$clearCount;
                    }
                }
            }
        }
        FileHelper::clearEmptyDirs(RUNTIME_BASE_PATH . '/', ['container', 'view']);
        stdLog()->info('清空缓存日志文件完成执行，删除文件总数：' . strval($clearCount));

        // 删除24小时前的临时缓存文件
        $fileList = FileHelper::getDirFiles(tmpDir() . '/', false);
        stdLog()->info('清空缓存上传文件开始执行，文件总数：' . strval(count($fileList)));
        $clearCount = 0;
        foreach ($fileList as $item) {
            if ($item['mTime'] < time() - 86400) {
                stdLog()->info('清空缓存上传文件欲删除：', [$item['pathName'], date('Y-m-d H:i:s', $item['mTime'])]);
                if (@unlink($item['pathName'])) {
                    ++$clearCount;
                }
            }
        }
        FileHelper::clearEmptyDirs(tmpDir() . '/');
        stdLog()->info('清空缓存上传文件完成执行，删除文件总数：' . strval($clearCount));

        container()->get(EventDispatcherInterface::class)->dispatch(new RuntimeFileClear());

        // 删除导入子任务3天前的数据
        $threeDayBefore = date('Y-m-d 00:00:00', time() - 3 * 86400);
        BailingDataImportSubTask::query()->where('created_at', '<', $threeDayBefore)->delete();

        // 终止进程
        CoordinatorManager::until(Constants::WORKER_EXIT)->resume();
    }
}
