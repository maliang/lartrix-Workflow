<?php

namespace Modules\Workflow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowDefinition extends Model
{
    protected $table = 'workflow_definitions';

    protected $fillable = [
        'code',
        'name',
        'description',
        'category',
        'form_schema',
        'node_config',
        'is_enabled',
        'version',
    ];

    protected $casts = [
        'form_schema' => 'array',
        'node_config' => 'array',
        'is_enabled' => 'boolean',
        'version' => 'integer',
    ];

    /**
     * 关联流程实例
     */
    public function instances(): HasMany
    {
        return $this->hasMany(WorkflowInstance::class, 'definition_id');
    }

    /**
     * 根据 code 获取流程定义
     */
    public static function findByCode(string $code): ?static
    {
        return static::where('code', $code)->where('is_enabled', true)->first();
    }

    /**
     * 获取节点配置
     */
    public function getNode(string $nodeCode): ?array
    {
        $nodes = $this->node_config['nodes'] ?? [];
        foreach ($nodes as $node) {
            if ($node['code'] === $nodeCode) {
                return $node;
            }
        }
        return null;
    }

    /**
     * 获取下一个节点
     */
    public function getNextNode(string $currentNodeCode): ?array
    {
        $nodes = $this->node_config['nodes'] ?? [];
        $found = false;
        foreach ($nodes as $node) {
            if ($found) {
                return $node;
            }
            if ($node['code'] === $currentNodeCode) {
                $found = true;
            }
        }
        return null;
    }

    /**
     * 获取第一个节点
     */
    public function getFirstNode(): ?array
    {
        $nodes = $this->node_config['nodes'] ?? [];
        return $nodes[0] ?? null;
    }

    /**
     * 只查询启用的流程
     */
    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }
}
