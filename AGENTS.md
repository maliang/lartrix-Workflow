# Workflow 模块 - AI Agent 工作指南

## 模块定位

| 属性 | 值 |
|------|-----|
| 类型 | core |
| 优先级 | 10 |
| 依赖 | Member |

## 目录导航

```
Workflow/
├── app/
│   ├── Http/Controllers/Admin/
│   │   ├── DefinitionController.php  ← 流程定义管理
│   │   └── InstanceController.php    ← 流程实例管理
│   ├── Models/
│   │   ├── WorkflowDefinition.php    ← 流程定义
│   │   ├── WorkflowInstance.php      ← 流程实例
│   │   ├── WorkflowTask.php          ← 审批任务
│   │   └── WorkflowLog.php           ← 流程日志
│   └── Services/
│       └── WorkflowService.php       ← 核心业务逻辑
├── config/config.php                  ← 模型配置
├── database/migrations/               ← 数据表定义
└── routes/api.php                     ← API 路由
```

## 修改指南

### 修改流程定义功能
→ `app/Http/Controllers/Admin/DefinitionController.php`

### 修改流程引擎逻辑
→ `app/Services/WorkflowService.php`

### 修改外部模型依赖
→ `config/config.php` 的 `models` 配置

### 添加新的审批人类型
→ `config/config.php` 的 `assignee_resolvers` 配置

## 数据表

| 表名 | 说明 |
|------|------|
| workflow_definitions | 流程定义 |
| workflow_instances | 流程实例 |
| workflow_tasks | 审批任务 |
| workflow_logs | 流程日志 |

## API 路由

```
GET|POST        /api/admin/workflow/definitions
GET|PUT|DELETE  /api/admin/workflow/definitions/{id}
GET             /api/admin/workflow/instances
```

## 与其他模块的关系

```
Workflow
    ↑ 被依赖
Finance (报销审批)
Contract (合同审批)
其他需要审批的业务模块
```

## 开发规范

1. **Controller**：使用 Lartrix Schema 的 `CrudPage` + `OptForm` 构建 UI
2. **Service**：业务逻辑集中在 `WorkflowService`
3. **配置**：外部依赖通过 `config/config.php` 配置，支持环境变量覆盖
4. **表名**：使用 `workflow_` 前缀

## 注意事项

- 流程定义的 `nodes`/`edges` 是 JSON 字段，前端使用流程设计器
- 修改用户模型时，确保新模型有 `id`、`name` 等基础字段
- 流程实例通过 `business_type` + `business_id` 多态关联业务数据
