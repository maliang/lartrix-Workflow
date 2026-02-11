<?php

namespace Modules\Workflow\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, SwitchC, Button, Space, Popconfirm, Tag, InputNumber, DatePicker};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Workflow\Models\WorkflowDefinition;

class DefinitionController extends CrudController
{
    protected function getModelClass(): string
    {
        return WorkflowDefinition::class;
    }

    protected function getResourceName(): string
    {
        return '流程定义';
    }

    protected function getDefaultOrder(): array
    {
        return ['id', 'desc'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('code', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->has('is_enabled') && $request->input('is_enabled') !== null) {
            $query->where('is_enabled', $request->boolean('is_enabled'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'code' => 'required|string|max:50|unique:workflow_definitions,code',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:50',
            'form_schema' => 'nullable|array',
            'node_config' => 'required|array',
            'node_config.nodes' => 'required|array|min:1',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return [
            'code' => "string|max:50|unique:workflow_definitions,code,{$id}",
            'name' => 'string|max:100',
            'description' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:50',
            'form_schema' => 'nullable|array',
            'node_config' => 'array',
            'node_config.nodes' => 'array|min:1',
            'is_enabled' => 'boolean',
        ];
    }

    protected function prepareUpdateData(array $validated): array
    {
        // 如果修改了节点配置，版本号+1
        if (isset($validated['node_config'])) {
            $model = WorkflowDefinition::find(request()->route('id'));
            if ($model) {
                $validated['version'] = $model->version + 1;
            }
        }
        return $validated;
    }

    protected function transformItem($item): array
    {
        $data = $item->toArray();
        $data['node_count'] = count($item->node_config['nodes'] ?? []);
        return $data;
    }

    protected function beforeDestroy($model): ?array
    {
        // 检查是否有关联的流程实例
        if ($model->instances()->exists()) {
            return error('该流程定义已有流程实例，无法删除');
        }
        return null;
    }

    /**
     * 启用/禁用流程定义
     */
    public function toggleStatus(int $id): array
    {
        $definition = WorkflowDefinition::findOrFail($id);
        $definition->update(['is_enabled' => !$definition->is_enabled]);

        return success($definition, $definition->is_enabled ? '已启用' : '已禁用');
    }

    protected function listUi(): array
    {
        $form = OptForm::make('formData')
            ->labelWidth(100)
            ->fields([
                ['编码', 'code', Input::make()->props(['placeholder' => '请输入编码']), ''],
                ['名称', 'name', Input::make()->props(['placeholder' => '请输入名称']), ''],
                ['描述', 'description', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入描述']), ''],
                ['分类', 'category', Input::make()->props(['placeholder' => '请输入分类']), ''],
                ['启用', 'is_enabled', SwitchC::make(), true],
                ['表单设计', 'form_schema', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入表单设计JSON']), []],
                ['节点配置', 'node_config', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入节点配置JSON']), ['nodes' => []]],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('流程定义')
            ->apiPrefix('/api/admin/workflow/definitions')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'code', 'title' => '编码', 'width' => 150],
                ['key' => 'name', 'title' => '名称', 'width' => 150],
                ['key' => 'category', 'title' => '分类', 'width' => 100],
                ['key' => 'node_count', 'title' => '节点数', 'width' => 80, 'slot' => [
                    Tag::make()->props(['type' => 'info'])->children(['{{ slotData.row.node_count }}']),
                ]],
                ['key' => 'version', 'title' => '版本', 'width' => 80],
                ['key' => 'is_enabled', 'title' => '状态', 'width' => 100, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_enabled }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/workflow/definitions/{{ slotData.row.id }}/toggle-status')
                                ->put()
                                ->then([CallAction::make('$message.success', ['状态已更新']), CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'created_at', 'title' => '创建时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 150, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/workflow/definitions/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1200)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '编码/名称', 'clearable' => true])],
                ['分类', 'category', Input::make()->props(['placeholder' => '分类', 'clearable' => true])],
                ['状态', 'is_enabled', Select::make()->props([
                    'placeholder' => '全部状态',
                    'clearable' => true,
                    'options' => [
                        ['label' => '启用', 'value' => true],
                        ['label' => '禁用', 'value' => false],
                    ],
                ])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', ['is_enabled' => true, 'node_config' => ['nodes' => []]]),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增流程'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/workflow/definitions/{{ editingId }}')
                            ->put()->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/workflow/definitions')
                            ->post()->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['新增成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ]],
                ],
            ])
            ->modal('form', '{{ editingId ? "编辑流程" : "新增流程" }}', $form);

        return success($schema->build());
    }
}
