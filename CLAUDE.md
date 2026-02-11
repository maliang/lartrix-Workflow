# Workflow 模块 - Claude 开发指南

## 模块概述

工作流引擎模块，为其他业务模块提供审批流程支持。

## 核心概念

### 流程定义 (WorkflowDefinition)
- 使用 JSON 存储节点和连线配置
- 支持节点类型：开始、审批、条件、结束
- `is_active` 控制流程是否可用

### 流程实例 (WorkflowInstance)
- 通过 `business_type` + `business_id` 关联业务数据
- 状态流转：pending → running → completed/rejected/cancelled

### 审批任务 (WorkflowTask)
- 每个审批节点生成一个任务
- 支持操作：approve（通过）、reject（驳回）、transfer（转办）

## 关键文件

| 文件 | 职责 |
|------|------|
| `Services/WorkflowService.php` | 流程引擎核心逻辑 |
| `Models/WorkflowDefinition.php` | 流程定义模型 |
| `Models/WorkflowInstance.php` | 流程实例模型 |
| `config/config.php` | 模型配置、审批人解析器 |

## 外部依赖

```php
// config/config.php
'models' => [
    'user' => \Modules\Member\Models\Member::class,  // 审批人模型
]
```

**修改依赖**：通过环境变量 `WORKFLOW_USER_MODEL` 或直接修改配置文件。

## 开发注意事项

1. **流程设计存储**：`nodes` 和 `edges` 字段存储 JSON，前端使用流程设计器编辑
2. **审批人解析**：通过 `assignee_resolvers` 配置自定义审批人获取逻辑
3. **业务集成**：其他模块通过 `WorkflowService::start()` 发起流程

## 常见任务

### 添加新的审批人类型

```php
// config/config.php
'assignee_resolvers' => [
    'department_leader' => function ($node, $instance, $operator) {
        // 获取部门领导
        return [$leaderId];
    },
],
```

### 集成工作流到业务模块

```php
use Modules\Workflow\Services\WorkflowService;

// 发起审批
$workflowService->start('expense_claim', $expenseClaim->id, $userId);

// 审批通过
$workflowService->approve($taskId, $userId, '同意');
```

## 测试要点

- 流程定义的 CRUD 操作
- 流程实例的状态流转
- 多人审批、条件分支场景
