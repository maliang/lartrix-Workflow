<?php

namespace Modules\Workflow\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, Button, Space, Tag};
use Lartrix\Schema\Components\Business\CrudPage;
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Workflow\Models\WorkflowInstance;

class InstanceController extends CrudController
{
    protected function getModelClass(): string
    {
        return WorkflowInstance::class;
    }

    protected function getResourceName(): string
    {
        return '流程实例';
    }

    protected function getDefaultOrder(): array
    {
        return ['id', 'desc'];
    }

    protected function getListWith(): array
    {
        return ['definition'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $query->where('title', 'like', "%{$request->input('keyword')}%");
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('definition_id')) {
            $query->where('definition_id', $request->input('definition_id'));
        }
    }

    protected function transformItem($item): array
    {
        $data = $item->toArray();
        $data['definition_name'] = $item->definition?->name ?? '-';
        $data['status_text'] = $this->getStatusText($item->status);
        $data['status_type'] = $this->getStatusType($item->status);
        return $data;
    }

    protected function getStatusText(string $status): string
    {
        return match ($status) {
            'pending' => '审批中',
            'approved' => '已通过',
            'rejected' => '已拒绝',
            'cancelled' => '已撤销',
            default => $status,
        };
    }

    protected function getStatusType(string $status): string
    {
        return match ($status) {
            'pending' => 'warning',
            'approved' => 'success',
            'rejected' => 'error',
            'cancelled' => 'default',
            default => 'info',
        };
    }

    /**
     * 获取流程实例的任务列表
     */
    public function tasks(int $id): array
    {
        $instance = WorkflowInstance::findOrFail($id);
        $tasks = $instance->tasks()->with('assignee')->orderBy('created_at')->get();

        return success($tasks);
    }

    /**
     * 获取流程实例的日志
     */
    public function logs(int $id): array
    {
        $instance = WorkflowInstance::findOrFail($id);
        $logs = $instance->logs()->with('operator')->orderBy('created_at')->get();

        return success($logs);
    }

    protected function listUi(): array
    {
        $schema = CrudPage::make('流程实例')
            ->apiPrefix('/api/admin/workflow/instances')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'title', 'title' => '标题', 'width' => 200, 'ellipsis' => true],
                ['key' => 'definition_name', 'title' => '流程', 'width' => 120],
                ['key' => 'current_node', 'title' => '当前节点', 'width' => 120],
                ['key' => 'status', 'title' => '状态', 'width' => 100, 'slot' => [
                    Tag::make()->props(['type' => '{{ slotData.row.status_type }}'])->children(['{{ slotData.row.status_text }}']),
                ]],
                ['key' => 'created_at', 'title' => '发起时间', 'width' => 180],
                ['key' => 'completed_at', 'title' => '完成时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 120, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            'action' => 'openDrawer',
                            'title' => '流程详情',
                            'width' => 600,
                            'api' => '/api/admin/workflow/instances/{{ slotData.row.id }}',
                        ])->text('详情'),
                        Button::make()->size('small')->type('info')->on('click', [
                            'action' => 'openDrawer',
                            'title' => '审批记录',
                            'width' => 500,
                            'api' => '/api/admin/workflow/instances/{{ slotData.row.id }}/logs',
                        ])->text('日志'),
                    ]),
                ]],
            ])
            ->scrollX(1200)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '标题', 'clearable' => true])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '全部状态',
                    'clearable' => true,
                    'options' => [
                        ['label' => '审批中', 'value' => 'pending'],
                        ['label' => '已通过', 'value' => 'approved'],
                        ['label' => '已拒绝', 'value' => 'rejected'],
                        ['label' => '已撤销', 'value' => 'cancelled'],
                    ],
                ])],
            ])
            ->data([]);

        return success($schema->build());
    }
}
