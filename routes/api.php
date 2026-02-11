<?php

use Illuminate\Support\Facades\Route;
use Modules\Workflow\Http\Controllers\Admin\DefinitionController;
use Modules\Workflow\Http\Controllers\Admin\InstanceController;
use Modules\Workflow\Http\Controllers\WorkflowApiController;

/*
 *--------------------------------------------------------------------------
 * API Routes
 *--------------------------------------------------------------------------
 */

// 平台后台路由（需要 admin 认证）
Route::prefix('api/admin/workflow')->middleware(['auth:admin', \Lartrix\Middleware\Authenticate::class])->group(function () {
    // 流程定义管理
    Route::get('definitions', [DefinitionController::class, 'index']);
    Route::post('definitions', [DefinitionController::class, 'store']);
    Route::get('definitions/{id}', [DefinitionController::class, 'show']);
    Route::put('definitions/{id}', [DefinitionController::class, 'update']);
    Route::delete('definitions/{id}', [DefinitionController::class, 'destroy']);
    Route::put('definitions/{id}/toggle-status', [DefinitionController::class, 'toggleStatus']);

    // 流程实例管理
    Route::get('instances', [InstanceController::class, 'index']);
    Route::get('instances/{id}', [InstanceController::class, 'show']);
    Route::get('instances/{id}/tasks', [InstanceController::class, 'tasks']);
    Route::get('instances/{id}/logs', [InstanceController::class, 'logs']);
});

// 业务 API 路由（需要用户认证）
Route::prefix('api/workflow')->middleware(['auth:sanctum'])->group(function () {
    // 我的待办/已办
    Route::get('tasks/pending', [WorkflowApiController::class, 'pendingTasks']);
    Route::get('tasks/processed', [WorkflowApiController::class, 'processedTasks']);
    Route::get('tasks/{taskId}', [WorkflowApiController::class, 'taskDetail']);

    // 我发起的流程
    Route::get('instances/mine', [WorkflowApiController::class, 'myInstances']);
    Route::get('instances/{instanceId}', [WorkflowApiController::class, 'instanceDetail']);

    // 审批操作
    Route::post('tasks/{taskId}/approve', [WorkflowApiController::class, 'approve']);
    Route::post('tasks/{taskId}/reject', [WorkflowApiController::class, 'reject']);
    Route::post('tasks/{taskId}/transfer', [WorkflowApiController::class, 'transfer']);

    // 撤销流程
    Route::post('instances/{instanceId}/cancel', [WorkflowApiController::class, 'cancel']);
});
