<?php

namespace Modules\Workflow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WorkflowInstance extends Model
{
    protected $table = 'workflow_instances';

    protected $fillable = [
        'definition_id',
        'business_type',
        'business_id',
        'title',
        'form_data',
        'initiator_type',
        'initiator_id',
        'status',
        'current_node',
        'completed_at',
    ];

    protected $casts = [
        'form_data' => 'array',
        'completed_at' => 'datetime',
    ];

    /**
     * 状态常量
     */
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * 关联流程定义
     */
    public function definition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class, 'definition_id');
    }

    /**
     * 关联业务对象（多态）
     */
    public function business(): MorphTo
    {
        return $this->morphTo('business');
    }

    /**
     * 关联发起人（多态）
     */
    public function initiator(): MorphTo
    {
        return $this->morphTo('initiator');
    }

    /**
     * 关联审批任务
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(WorkflowTask::class, 'instance_id');
    }

    /**
     * 关联操作日志
     */
    public function logs(): HasMany
    {
        return $this->hasMany(WorkflowLog::class, 'instance_id');
    }

    /**
     * 获取当前待处理的任务
     */
    public function pendingTasks(): HasMany
    {
        return $this->tasks()->where('action', WorkflowTask::ACTION_PENDING);
    }

    /**
     * 是否待审批
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * 是否已通过
     */
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * 是否已拒绝
     */
    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /**
     * 是否已取消
     */
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * 是否已结束
     */
    public function isCompleted(): bool
    {
        return in_array($this->status, [
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
            self::STATUS_CANCELLED,
        ]);
    }
}
