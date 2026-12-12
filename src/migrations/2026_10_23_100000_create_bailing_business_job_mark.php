<?php

declare(strict_types=1);
/**
 * This file is part of Kuaijing Bailing.
 *
 * @link     https://www.kuaijingai.com
 * @document https://help.kuaijingai.com
 * @contact  www.kuaijingai.com 7*12 9:00-21:00
 */
use Hyperf\Database\Migrations\Migration;
use Hyperf\Database\Schema\Blueprint;
use Hyperf\Database\Schema\Schema;

// 记录会发消息或生成合同的机构任务，避免每小时补跑时重复执行.
return new class extends Migration {
    /**
     * 每个服务在自己的库中创建。唯一索引保证同一机构同一业务日只占一次.
     */
    public function up(): void
    {
        if (Schema::hasTable('bailing_business_job_mark')) {
            return;
        }
        Schema::create('bailing_business_job_mark', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('job_key', 80)->comment('任务标识');
            $table->integer('org_id')->comment('机构ID');
            $table->date('business_date')->comment('机构业务日');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['job_key', 'org_id', 'business_date'], 'bailing_business_job_mark_unique');
            $table->comment('机构业务日任务处理记录');
        });
    }

    /**
     * 回滚只删除处理记录，不改业务数据.
     */
    public function down(): void
    {
        Schema::dropIfExists('bailing_business_job_mark');
    }
};
