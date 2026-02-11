# Workflow 模块

工作流引擎模块，提供可视化流程定义和自动化审批功能。

## 功能特性

- **流程定义**：可视化设计审批流程，支持多种节点类型
- **流程实例**：发起、跟踪、管理流程实例
- **任务处理**：审批、驳回、转办、加签等操作
- **流程日志**：完整记录流程流转历史

## 安装

```bash
php artisan workflow:install
```

## 卸载

```bash
php artisan workflow:uninstall
```

## 目录结构

```
Workflow/
├── app/
│   ├── Console/Commands/      # 安装/卸载命令
│   ├── Http/Controllers/
│   │   └── Admin/             # 后台管理控制器
│   │       ├── DefinitionController.php  # 流程定义
│   │       └── InstanceController.php    # 流程实例
│   ├── Models/
│   │   ├── WorkflowDefinition.php  # 流程定义
│   │   ├── WorkflowInstance.php    # 流程实例
│   │   ├── WorkflowTask.php        # 审批任务
│   │   └── WorkflowLog.php         # 流程日志
│   ├── Services/
│   │   └── WorkflowService.php     # 工作流服务
│   └── Providers/
├── config/
│   └── config.php             # 模块配置
├── database/
│   └── migrations/            # 数据库迁移
└── routes/
    └── api.php                # API 路由
```

## 配置说明

```php
// config/workflow.php
return [
    'models' => [
        // 用户模型（审批人）
        'user' => \Modules\Member\Models\Member::class,
    ],
    
    // 自定义审批人解析器
    'assignee_resolvers' => [
        // 'custom_type' => function ($node, $instance, $operator) {
        //     return []; // 返回审批人数组
        // },
    ],
];
```

## API 接口

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/api/admin/workflow/definitions` | 流程定义列表 |
| POST | `/api/admin/workflow/definitions` | 创建流程定义 |
| PUT | `/api/admin/workflow/definitions/{id}` | 更新流程定义 |
| DELETE | `/api/admin/workflow/definitions/{id}` | 删除流程定义 |
| GET | `/api/admin/workflow/instances` | 流程实例列表 |

## 数据模型

### WorkflowDefinition（流程定义）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| name | string | 流程名称 |
| code | string | 流程编码 |
| description | text | 流程描述 |
| nodes | json | 节点配置 |
| edges | json | 连线配置 |
| is_active | boolean | 是否启用 |

### WorkflowInstance（流程实例）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| definition_id | bigint | 流程定义ID |
| business_type | string | 业务类型 |
| business_id | bigint | 业务ID |
| status | string | 状态 |
| initiator_id | bigint | 发起人ID |

## 依赖模块

- **Member**：提供用户模型（审批人）

## 许可证

MIT
