<?php

namespace Modules\Workflow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WorkflowLog extends Model
{
    protected $table = 'workflow_logs';

    protected $fillable = [
        'instance_id',
        'task_id',
        'operator_type',
        'operator_id',
        'action',
        'from_node',
        'to_node',
        'comment',
        'snapshot',
    ];

    protected $casts = [
        'snapshot' => 'array',
    ];

    /**
     * 操作类型常量
     */
    const ACTION_SUBMIT = 'submit';       // 提交
    const ACTION_APPROVE = 'approve';     // 通过
    const ACTION_REJECT = 'reject';       // 拒绝
    const ACTION_TRANSFER = 'transfer';   // 转办
    const ACTION_CANCEL = 'cancel';       // 撤销
    const ACTION_RESUBMIT = 'resubmit';   // 重新提交

    /**
     * 关联流程实例
     */
    public function instance(): BelongsTo
    {
        return $this->belongsTo(WorkflowInstance::class, 'instance_id');
    }

    /**
     * 关联任务
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(WorkflowTask::class, 'task_id');
    }

    /**
     * 关联操作人（多态）
     */
    public function operator(): MorphTo
    {
        return $this->morphTo('operator');
    }

    /**
     * 获取操作类型文本
     */
    public function getActionTextAttribute(): string
    {
        return match ($this->action) {
            self::ACTION_SUBMIT => '提交申请',
            self::ACTION_APPROVE => '审批通过',
            self::ACTION_REJECT => '审批拒绝',
            self::ACTION_TRANSFER => '转办',
            self::ACTION_CANCEL => '撤销申请',
            self::ACTION_RESUBMIT => '重新提交',
            default => $this->action,
        };
    }
}
