<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 流程定义表
        Schema::create('workflow_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique()->comment('唯一标识');
            $table->string('name', 100)->comment('流程名称');
            $table->string('description')->nullable()->comment('描述');
            $table->string('category', 50)->nullable()->comment('分类');
            $table->json('form_schema')->nullable()->comment('表单 Schema');
            $table->json('node_config')->comment('节点配置');
            $table->boolean('is_enabled')->default(true)->comment('是否启用');
            $table->unsignedInteger('version')->default(1)->comment('版本号');
            $table->timestamps();

            $table->index('category');
            $table->index('is_enabled');
        });

        // 流程实例表
        Schema::create('workflow_instances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('definition_id')->constrained('workflow_definitions')->cascadeOnDelete();
            $table->string('business_type', 100)->nullable()->comment('业务类型');
            $table->unsignedBigInteger('business_id')->nullable()->comment('业务 ID');
            $table->string('title')->comment('实例标题');
            $table->json('form_data')->nullable()->comment('表单数据');
            $table->string('initiator_type', 100)->comment('发起人类型');
            $table->unsignedBigInteger('initiator_id')->comment('发起人 ID');
            $table->string('status', 20)->default('pending')->comment('状态：pending/approved/rejected/cancelled');
            $table->string('current_node', 50)->nullable()->comment('当前节点');
            $table->timestamp('completed_at')->nullable()->comment('完成时间');
            $table->timestamps();

            $table->index(['business_type', 'business_id']);
            $table->index(['initiator_type', 'initiator_id']);
            $table->index('status');
            $table->index('current_node');
        });

        // 审批任务表
        Schema::create('workflow_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instance_id')->constrained('workflow_instances')->cascadeOnDelete();
            $table->string('node_code', 50)->comment('节点编码');
            $table->string('node_name', 100)->comment('节点名称');
            $table->string('node_type', 20)->default('approval')->comment('节点类型：approval/cc/condition');
            $table->string('approval_type', 20)->default('or')->comment('审批类型：or(或签)/and(会签)');
            $table->string('assignee_type', 100)->comment('审批人类型');
            $table->unsignedBigInteger('assignee_id')->comment('审批人 ID');
            $table->string('action', 20)->default('pending')->comment('操作：pending/approved/rejected/transferred');
            $table->text('comment')->nullable()->comment('审批意见');
            $table->timestamp('processed_at')->nullable()->comment('处理时间');
            $table->timestamps();

            $table->index(['assignee_type', 'assignee_id']);
            $table->index('action');
            $table->index('node_code');
        });

        // 操作日志表
        Schema::create('workflow_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instance_id')->constrained('workflow_instances')->cascadeOnDelete();
            $table->unsignedBigInteger('task_id')->nullable()->comment('任务 ID');
            $table->string('operator_type', 100)->comment('操作人类型');
            $table->unsignedBigInteger('operator_id')->comment('操作人 ID');
            $table->string('action', 50)->comment('操作类型');
            $table->string('from_node', 50)->nullable()->comment('来源节点');
            $table->string('to_node', 50)->nullable()->comment('目标节点');
            $table->text('comment')->nullable()->comment('备注');
            $table->json('snapshot')->nullable()->comment('数据快照');
            $table->timestamps();

            $table->index(['operator_type', 'operator_id']);
            $table->index('action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workflow_logs');
        Schema::dropIfExists('workflow_tasks');
        Schema::dropIfExists('workflow_instances');
        Schema::dropIfExists('workflow_definitions');
    }
};
