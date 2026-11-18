<?php

namespace App\Apps\CmsproBlogtool\Contracts;

/**
 * 站内工具处理器契约
 *
 * 每个站内工具实现本接口，由 ToolRegistry 按 tool_key 绑定。
 * run() 接收前端提交的表单数据，返回统一结构的结果数组：
 *
 * [
 *     'success' => bool,          // 本次执行是否成功
 *     'message' => string,        // 结果摘要（一句话）
 *     'details' => array,         // 结果明细，供视图渲染
 * ]
 */
interface ToolHandler
{
    /**
     * 执行工具逻辑
     *
     * @param array<string,mixed> $input 前端提交的表单数据
     * @return array{success:bool,message:string,details:array<string,mixed>}
     */
    public function run(array $input): array;

    /**
     * 校验前端提交数据
     *
     * @param array<string,mixed> $input 前端提交的表单数据
     * @return array<string,string> 字段名 => 错误信息；无错误返回空数组
     */
    public function validate(array $input): array;
}