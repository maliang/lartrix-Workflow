<?php

namespace Modules\Workflow\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Workflow\Models\WorkflowTask;
use Modules\Workflow\Models\WorkflowInstance;
use Modules\Workflow\Services\WorkflowService;

class WorkflowApiController extends Controller
{
    public function __construct(
        protected WorkflowService $workflowService
    ) {}

    /**
     * 获取当前用户的待办任务
     */
    public function pendingTasks(Request $request): array
    {
        $user = $request->user();
        $tasks = $this->workflowService->getPendingTasks($user);

        return success($tasks);
    }

    /**
     * 获取当前用户的已办任务
     */
    public function processedTasks(Request $request): array
    {
        $user = $request->user();
        $limit = $request->input('limit', 20);
        $tasks = $this->workflowService->getProcessedTasks($user, $limit);

        return success($tasks);
    }

    /**
     * 获取当前用户发起的流程
     */
    public function myInstances(Request $request): array
    {
        $user = $request->user();
        $status = $request->input('status');
        $instances = $this->workflowService->getInitiatedInstances($user, $status);

        return success($instances);
    }

    /**
     * 获取任务详情
     */
    public function taskDetail(int $taskId): array
    {
        $task = WorkflowTask::with(['instance.definition', 'instance.logs'])
            ->findOrFail($taskId);

        return success($task);
    }

    /**
     * 获取流程实例详情
     */
    public function instanceDetail(int $instanceId): array
    {
        $instance = WorkflowInstance::with(['definition', 'tasks', 'logs'])
            ->findOrFail($instanceId);

        return success($instance);
    }

    /**
     * 审批通过
     */
    public function approve(Request $request, int $taskId): array
    {
        $task = WorkflowTask::findOrFail($taskId);
        $user = $request->user();
        $comment = $request->input('comment');

        // 验证是否是当前审批人
        if (get_class($user) !== $task->assignee_type || $user->getKey() !== $task->assignee_id) {
            return error('您不是该任务的审批人');
        }

        try {
            $instance = $this->workflowService->approve($task, $user, $comment);
            return success($instance, '审批通过');
        } catch (\Exception $e) {
            return error($e->getMessage());
        }
    }

    /**
     * 审批拒绝
     */
    public function reject(Request $request, int $taskId): array
    {
        $task = WorkflowTask::findOrFail($taskId);
        $user = $request->user();
        $comment = $request->input('comment');

        // 验证是否是当前审批人
        if (get_class($user) !== $task->assignee_type || $user->getKey() !== $task->assignee_id) {
            return error('您不是该任务的审批人');
        }

        try {
            $instance = $this->workflowService->reject($task, $user, $comment);
            return success($instance, '已拒绝');
        } catch (\Exception $e) {
            return error($e->getMessage());
        }
    }

    /**
     * 转办任务
     */
    public function transfer(Request $request, int $taskId): array
    {
        $validated = $request->validate([
            'assignee_id' => 'required|integer',
            'comment' => 'nullable|string',
        ]);

        $task = WorkflowTask::findOrFail($taskId);
        $user = $request->user();

        // 验证是否是当前审批人
        if (get_class($user) !== $task->assignee_type || $user->getKey() !== $task->assignee_id) {
            return error('您不是该任务的审批人');
        }

        // 获取新审批人
        $userModel = config('workflow.models.user');
        $newAssignee = $userModel::findOrFail($validated['assignee_id']);

        try {
            $newTask = $this->workflowService->transfer($task, $user, $newAssignee, $validated['comment'] ?? null);
            return success($newTask, '转办成功');
        } catch (\Exception $e) {
            return error($e->getMessage());
        }
    }

    /**
     * 撤销流程
     */
    public function cancel(Request $request, int $instanceId): array
    {
        $instance = WorkflowInstance::findOrFail($instanceId);
        $user = $request->user();
        $comment = $request->input('comment');

        try {
            $instance = $this->workflowService->cancel($instance, $user, $comment);
            return success($instance, '已撤销');
        } catch (\Exception $e) {
            return error($e->getMessage());
        }
    }
}
