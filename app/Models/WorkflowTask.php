<?php

namespace Modules\Workflow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WorkflowTask extends Model
{
    protected $table = 'workflow_tasks';

    protected $fillable = [
        'instance_id',
        'node_code',
        'node_name',
        'node_type',
        'approval_type',
        'assignee_type',
        'assignee_id',
        'action',
        'comment',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
    ];

    /**
     * 操作常量
     */
    const ACTION_PENDING = 'pending';
    const ACTION_APPROVED = 'approved';
    const ACTION_REJECTED = 'rejected';
    const ACTION_TRANSFERRED = 'transferred';

    /**
     * 节点类型常量
     */
    const NODE_TYPE_APPROVAL = 'approval';
    const NODE_TYPE_CC = 'cc';
    const NODE_TYPE_CONDITION = 'condition';

    /**
     * 审批类型常量
     */
    const APPROVAL_TYPE_OR = 'or';   // 或签：任一人通过即可
    const APPROVAL_TYPE_AND = 'and'; // 会签：所有人都要通过

    /**
     * 关联流程实例
     */
    public function instance(): BelongsTo
    {
        return $this->belongsTo(WorkflowInstance::class, 'instance_id');
    }

    /**
     * 关联审批人（多态）
     */
    public function assignee(): MorphTo
    {
        return $this->morphTo('assignee');
    }

    /**
     * 是否待处理
     */
    public function isPending(): bool
    {
        return $this->action === self::ACTION_PENDING;
    }

    /**
     * 是否已通过
     */
    public function isApproved(): bool
    {
        return $this->action === self::ACTION_APPROVED;
    }

    /**
     * 是否已拒绝
     */
    public function isRejected(): bool
    {
        return $this->action === self::ACTION_REJECTED;
    }

    /**
     * 只查询待处理的任务
     */
    public function scopePending($query)
    {
        return $query->where('action', self::ACTION_PENDING);
    }

    /**
     * 按审批人查询
     */
    public function scopeForAssignee($query, string $type, int $id)
    {
        return $query->where('assignee_type', $type)->where('assignee_id', $id);
    }
}
