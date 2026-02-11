<?php

namespace Modules\Workflow\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Workflow\Models\WorkflowDefinition;
use Modules\Workflow\Models\WorkflowInstance;
use Modules\Workflow\Models\WorkflowTask;
use Modules\Workflow\Models\WorkflowLog;

class WorkflowService
{
    /**
     * 发起流程
     *
     * @param string $definitionCode 流程定义编码
     * @param Model $initiator 发起人
     * @param string $title 流程标题
     * @param array $formData 表单数据
     * @param Model|null $business 关联业务对象
     * @return WorkflowInstance
     */
    public function start(
        string $definitionCode,
        Model $initiator,
        string $title,
        array $formData = [],
        ?Model $business = null
    ): WorkflowInstance {
        $definition = WorkflowDefinition::findByCode($definitionCode);
        
        if (!$definition) {
            throw new \InvalidArgumentException("流程定义 [{$definitionCode}] 不存在或未启用");
        }

        return DB::transaction(function () use ($definition, $initiator, $title, $formData, $business) {
            // 创建流程实例
            $instance = WorkflowInstance::create([
                'definition_id' => $definition->id,
                'business_type' => $business ? get_class($business) : null,
                'business_id' => $business?->getKey(),
                'title' => $title,
                'form_data' => $formData,
                'initiator_type' => get_class($initiator),
                'initiator_id' => $initiator->getKey(),
                'status' => WorkflowInstance::STATUS_PENDING,
            ]);

            // 记录提交日志
            $this->log($instance, $initiator, WorkflowLog::ACTION_SUBMIT, null, null, '发起申请');

            // 获取第一个节点并创建任务
            $firstNode = $definition->getFirstNode();
            if ($firstNode) {
                $this->createTasksForNode($instance, $firstNode, $initiator);
                $instance->update(['current_node' => $firstNode['code']]);
            }

            return $instance;
        });
    }

    /**
     * 审批通过
     *
     * @param WorkflowTask $task 审批任务
     * @param Model $operator 操作人
     * @param string|null $comment 审批意见
     * @return WorkflowInstance
     */
    public function approve(WorkflowTask $task, Model $operator, ?string $comment = null): WorkflowInstance
    {
        if (!$task->isPending()) {
            throw new \InvalidArgumentException('该任务已处理');
        }

        $instance = $task->instance;
        
        if (!$instance->isPending()) {
            throw new \InvalidArgumentException('该流程已结束');
        }

        return DB::transaction(function () use ($task, $instance, $operator, $comment) {
            // 更新任务状态
            $task->update([
                'action' => WorkflowTask::ACTION_APPROVED,
                'comment' => $comment,
                'processed_at' => now(),
            ]);

            // 记录日志
            $this->log($instance, $operator, WorkflowLog::ACTION_APPROVE, $task->node_code, null, $comment, $task->id);

            // 检查当前节点是否完成
            if ($this->isNodeCompleted($instance, $task->node_code)) {
                // 进入下一个节点
                $this->moveToNextNode($instance, $operator);
            }

            return $instance->fresh();
        });
    }

    /**
     * 审批拒绝
     *
     * @param WorkflowTask $task 审批任务
     * @param Model $operator 操作人
     * @param string|null $comment 审批意见
     * @return WorkflowInstance
     */
    public function reject(WorkflowTask $task, Model $operator, ?string $comment = null): WorkflowInstance
    {
        if (!$task->isPending()) {
            throw new \InvalidArgumentException('该任务已处理');
        }

        $instance = $task->instance;
        
        if (!$instance->isPending()) {
            throw new \InvalidArgumentException('该流程已结束');
        }

        return DB::transaction(function () use ($task, $instance, $operator, $comment) {
            // 更新任务状态
            $task->update([
                'action' => WorkflowTask::ACTION_REJECTED,
                'comment' => $comment,
                'processed_at' => now(),
            ]);

            // 更新流程状态为拒绝
            $instance->update([
                'status' => WorkflowInstance::STATUS_REJECTED,
                'completed_at' => now(),
            ]);

            // 取消其他待处理任务
            $instance->pendingTasks()->update([
                'action' => WorkflowTask::ACTION_REJECTED,
                'processed_at' => now(),
            ]);

            // 记录日志
            $this->log($instance, $operator, WorkflowLog::ACTION_REJECT, $task->node_code, null, $comment, $task->id);

            return $instance->fresh();
        });
    }

    /**
     * 撤销流程
     *
     * @param WorkflowInstance $instance 流程实例
     * @param Model $operator 操作人
     * @param string|null $comment 备注
     * @return WorkflowInstance
     */
    public function cancel(WorkflowInstance $instance, Model $operator, ?string $comment = null): WorkflowInstance
    {
        if (!$instance->isPending()) {
            throw new \InvalidArgumentException('该流程已结束，无法撤销');
        }

        // 只有发起人可以撤销
        if (get_class($operator) !== $instance->initiator_type || $operator->getKey() !== $instance->initiator_id) {
            throw new \InvalidArgumentException('只有发起人可以撤销流程');
        }

        return DB::transaction(function () use ($instance, $operator, $comment) {
            // 更新流程状态
            $instance->update([
                'status' => WorkflowInstance::STATUS_CANCELLED,
                'completed_at' => now(),
            ]);

            // 取消所有待处理任务
            $instance->pendingTasks()->update([
                'action' => WorkflowTask::ACTION_REJECTED,
                'processed_at' => now(),
            ]);

            // 记录日志
            $this->log($instance, $operator, WorkflowLog::ACTION_CANCEL, $instance->current_node, null, $comment);

            return $instance->fresh();
        });
    }

    /**
     * 转办任务
     *
     * @param WorkflowTask $task 审批任务
     * @param Model $operator 操作人
     * @param Model $newAssignee 新审批人
     * @param string|null $comment 备注
     * @return WorkflowTask
     */
    public function transfer(WorkflowTask $task, Model $operator, Model $newAssignee, ?string $comment = null): WorkflowTask
    {
        if (!$task->isPending()) {
            throw new \InvalidArgumentException('该任务已处理');
        }

        $instance = $task->instance;

        return DB::transaction(function () use ($task, $instance, $operator, $newAssignee, $comment) {
            // 更新原任务状态
            $task->update([
                'action' => WorkflowTask::ACTION_TRANSFERRED,
                'comment' => $comment,
                'processed_at' => now(),
            ]);

            // 创建新任务
            $newTask = WorkflowTask::create([
                'instance_id' => $instance->id,
                'node_code' => $task->node_code,
                'node_name' => $task->node_name,
                'node_type' => $task->node_type,
                'approval_type' => $task->approval_type,
                'assignee_type' => get_class($newAssignee),
                'assignee_id' => $newAssignee->getKey(),
                'action' => WorkflowTask::ACTION_PENDING,
            ]);

            // 记录日志
            $this->log(
                $instance,
                $operator,
                WorkflowLog::ACTION_TRANSFER,
                $task->node_code,
                $task->node_code,
                $comment . ' -> 转办给 ' . $newAssignee->getKey(),
                $task->id
            );

            return $newTask;
        });
    }

    /**
     * 获取用户待办任务
     *
     * @param Model $user 用户
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPendingTasks(Model $user)
    {
        return WorkflowTask::with(['instance.definition'])
            ->forAssignee(get_class($user), $user->getKey())
            ->pending()
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * 获取用户已办任务
     *
     * @param Model $user 用户
     * @param int $limit 数量限制
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getProcessedTasks(Model $user, int $limit = 20)
    {
        return WorkflowTask::with(['instance.definition'])
            ->forAssignee(get_class($user), $user->getKey())
            ->where('action', '!=', WorkflowTask::ACTION_PENDING)
            ->orderBy('processed_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * 获取用户发起的流程
     *
     * @param Model $user 用户
     * @param string|null $status 状态筛选
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getInitiatedInstances(Model $user, ?string $status = null)
    {
        $query = WorkflowInstance::with(['definition'])
            ->where('initiator_type', get_class($user))
            ->where('initiator_id', $user->getKey());

        if ($status) {
            $query->where('status', $status);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * 检查节点是否完成
     */
    protected function isNodeCompleted(WorkflowInstance $instance, string $nodeCode): bool
    {
        $tasks = $instance->tasks()->where('node_code', $nodeCode)->get();
        
        if ($tasks->isEmpty()) {
            return true;
        }

        $firstTask = $tasks->first();
        
        // 或签：任一人通过即完成
        if ($firstTask->approval_type === WorkflowTask::APPROVAL_TYPE_OR) {
            return $tasks->contains('action', WorkflowTask::ACTION_APPROVED);
        }
        
        // 会签：所有人都要通过
        return $tasks->every(fn($task) => $task->action === WorkflowTask::ACTION_APPROVED);
    }

    /**
     * 进入下一个节点
     */
    protected function moveToNextNode(WorkflowInstance $instance, Model $operator): void
    {
        $definition = $instance->definition;
        $nextNode = $definition->getNextNode($instance->current_node);

        if ($nextNode) {
            // 创建下一节点的任务
            $this->createTasksForNode($instance, $nextNode, $operator);
            $instance->update(['current_node' => $nextNode['code']]);
        } else {
            // 没有下一节点，流程结束
            $instance->update([
                'status' => WorkflowInstance::STATUS_APPROVED,
                'current_node' => null,
                'completed_at' => now(),
            ]);
        }
    }

    /**
     * 为节点创建任务
     */
    protected function createTasksForNode(WorkflowInstance $instance, array $node, Model $operator): void
    {
        $assignees = $this->resolveAssignees($node, $instance, $operator);

        foreach ($assignees as $assignee) {
            WorkflowTask::create([
                'instance_id' => $instance->id,
                'node_code' => $node['code'],
                'node_name' => $node['name'],
                'node_type' => $node['type'] ?? WorkflowTask::NODE_TYPE_APPROVAL,
                'approval_type' => $node['approval_type'] ?? WorkflowTask::APPROVAL_TYPE_OR,
                'assignee_type' => get_class($assignee),
                'assignee_id' => $assignee->getKey(),
                'action' => WorkflowTask::ACTION_PENDING,
            ]);
        }
    }

    /**
     * 解析节点审批人
     */
    protected function resolveAssignees(array $node, WorkflowInstance $instance, Model $operator): array
    {
        $assigneeType = $node['assignee_type'] ?? 'fixed';
        $assignees = [];

        switch ($assigneeType) {
            case 'fixed':
                // 固定审批人
                $assigneeClass = $node['assignee_class'] ?? config('workflow.models.user');
                $assigneeIds = $node['assignee_ids'] ?? [];
                foreach ($assigneeIds as $id) {
                    $assignee = $assigneeClass::find($id);
                    if ($assignee) {
                        $assignees[] = $assignee;
                    }
                }
                break;

            case 'initiator':
                // 发起人
                $assignees[] = $instance->initiator;
                break;

            case 'role':
                // 按角色
                // 需要根据实际项目实现
                break;

            case 'department_leader':
                // 部门领导
                // 需要根据实际项目实现
                break;

            default:
                // 自定义解析器
                $resolver = config("workflow.assignee_resolvers.{$assigneeType}");
                if ($resolver && is_callable($resolver)) {
                    $assignees = $resolver($node, $instance, $operator);
                }
        }

        return $assignees;
    }

    /**
     * 记录日志
     */
    protected function log(
        WorkflowInstance $instance,
        Model $operator,
        string $action,
        ?string $fromNode = null,
        ?string $toNode = null,
        ?string $comment = null,
        ?int $taskId = null
    ): WorkflowLog {
        return WorkflowLog::create([
            'instance_id' => $instance->id,
            'task_id' => $taskId,
            'operator_type' => get_class($operator),
            'operator_id' => $operator->getKey(),
            'action' => $action,
            'from_node' => $fromNode,
            'to_node' => $toNode,
            'comment' => $comment,
            'snapshot' => [
                'form_data' => $instance->form_data,
                'status' => $instance->status,
            ],
        ]);
    }
}
