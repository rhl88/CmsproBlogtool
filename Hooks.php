<?php

namespace App\Apps\CmsproBlogtool;

use App\Services\HookManager;

/**
 * CmsproBlogtool 钩子注册器
 *
 * 注册本应用对外暴露的扩展点：
 * - blogtool.after_execute：一次工具执行完成后触发
 * - blogtool.after_tool_status_change：工具上下线状态变更后触发
 */
class Hooks
{
    /**
     * 应用 ID 上下文（用于钩子注册时标识来源应用）
     */
    private const APP_ID_CONTEXT = 'cmspro.blogtool';

    /**
     * 注册钩子点
     *
     * @param HookManager $hooks 钩子管理器
     */
    public function register(HookManager $hooks): void
    {
        $hooks->registerAction('blogtool.after_execute', [$this, 'onAfterExecute'], 10, self::APP_ID_CONTEXT);
        $hooks->registerAction('blogtool.after_tool_status_change', [$this, 'onToolStatusChange'], 10, self::APP_ID_CONTEXT);
    }

    /**
     * 工具执行后的回调
     *
     * @param mixed $payload 载荷（可携带工具标识与执行结果）
     */
    public function onAfterExecute($payload = null): void
    {
        // Stub：当前版本无额外逻辑
    }

    /**
     * 工具状态变更后的回调
     *
     * @param mixed $payload 载荷（可携带工具ID与状态）
     */
    public function onToolStatusChange($payload = null): void
    {
        // Stub：当前版本无额外逻辑
    }
}