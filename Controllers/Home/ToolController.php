<?php

namespace App\Apps\CmsproBlogtool\Controllers\Home;

use App\Apps\CmsproBlogtool\Models\Category;
use App\Apps\CmsproBlogtool\Models\Tool;
use App\Apps\CmsproBlogtool\Models\ToolLog;
use App\Apps\CmsproBlogtool\Services\CheckSupport;
use App\Apps\CmsproBlogtool\Services\ToolRegistry;
use App\Http\Responses\ApiResponse;
use App\Services\HookManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * 博客工具前端控制器
 *
 * 提供工具首页、工具使用页与站内工具执行接口。
 * 路由：GET /、GET /{slug}、POST /api/{slug}
 */
class ToolController extends Controller
{
    /**
     * 工具注册表
     *
     * @var ToolRegistry
     */
    protected ToolRegistry $registry;

    /**
     * 构造函数注入工具注册表
     *
     * @param ToolRegistry $registry
     */
    public function __construct(ToolRegistry $registry)
    {
        $this->registry = $registry;
    }

    /**
     * 工具频道首页
     *
     * 按分类分组展示全部上线工具。
     *
     * @return View
     */
    public function index(): View
    {
        $categories = Category::enabled()->ordered()->with(['tools' => function ($query) {
            $query->active()->ordered();
        }])->get();

        // 推荐工具（不分分类，用于首页顶部突出展示）
        $recommendTools = Tool::active()->with('category')->where('is_recommend', 1)->ordered()->get();

        // 未归类的工具单独收集，避免在分组展示中遗漏
        $uncategorized = Tool::active()->whereNull('category_id')->ordered()->get();

        return view('cmspro.blogtool::Home.index', [
            'categories' => $categories,
            'recommendTools' => $recommendTools,
            'uncategorized' => $uncategorized,
        ]);
    }

    /**
     * 工具使用页
     *
     * 外部工具直接展示跳转入口；站内工具渲染对应视图。
     * 视图约定：Views/Home/tools/{tool_key}.blade.php，缺失时回退通用视图。
     *
     * @param string $slug 工具别名
     * @return View
     */
    public function show(string $slug): View
    {
        $tool = Tool::active()->with('category')->where('slug', $slug)->first();

        if ($tool === null) {
            abort(404);
        }

        // 外部工具：渲染跳转页
        if (!$tool->is_internal) {
            return view('cmspro.blogtool::Home.external', ['tool' => $tool]);
        }

        // 站内工具：渲染其专属视图，缺失时回退通用视图
        $view = 'cmspro.blogtool::Home.tools.' . $tool->tool_key;
        if (!view()->exists($view)) {
            $view = 'cmspro.blogtool::Home.tool_fallback';
        }

        return view($view, [
            'tool' => $tool,
            'registry' => $this->registry,
        ]);
    }

    /**
     * 站内工具执行接口
     *
     * 按 slug 定位工具并交由 ToolRegistry 中登记的处理器执行。
     *
     * @param Request $request
     * @param string  $slug    工具别名
     * @return JsonResponse
     */
    public function execute(Request $request, string $slug): JsonResponse
    {
        $tool = Tool::active()->where('slug', $slug)->first();

        if ($tool === null) {
            return response()->json(ApiResponse::error(404, '工具不存在或已下线'));
        }

        if (!$tool->is_internal) {
            return response()->json(ApiResponse::error(400, '该工具为外部工具，无需服务端执行'));
        }

        $handler = $this->registry->handler($tool->tool_key);
        if ($handler === null) {
            return response()->json(ApiResponse::error(500, '工具处理器未注册：' . $tool->tool_key));
        }

        $input = $request->all();

        // 输入校验
        $errors = $handler->validate($input);
        if (!empty($errors)) {
            return response()->json(ApiResponse::error(422, reset($errors)));
        }

        // 执行
        try {
            $result = $handler->run($input);
        } catch (\Throwable $e) {
            $this->writeLog($tool, $request, false, '执行异常：' . $e->getMessage());

            return response()->json(ApiResponse::error(500, '工具执行失败：' . $e->getMessage()));
        }

        $success = (bool) ($result['success'] ?? false);

        // 计入使用次数并记录日志
        $tool->increment('usage_count');
        $this->writeLog($tool, $request, $success, (string) ($result['message'] ?? ''), $this->extractTarget($input));

        // 触发钩子
        try {
            $hooks = app(HookManager::class);
            $hooks->doAction('blogtool.after_execute', [
                'tool_id' => $tool->id,
                'tool_key' => $tool->tool_key,
                'success' => $success,
            ]);
        } catch (\Throwable $e) {
            // 钩子异常不影响返回
        }

        $payload = [
            'success' => $success,
            'message' => (string) ($result['message'] ?? ''),
            'details' => $result['details'] ?? [],
        ];

        // 业务层面的「检测失败」仍是成功的请求，用 code=0 返回并附带 success 标记
        return response()->json(ApiResponse::success($payload));
    }

    /**
     * 从输入中提取检测目标地址（用于日志）
     *
     * @param array<string,mixed> $input
     * @return string|null
     */
    protected function extractTarget(array $input): ?string
    {
        foreach (['target', 'rss_url', 'url'] as $key) {
            if (!empty($input[$key]) && is_string($input[$key])) {
                return mb_substr($input[$key], 0, 500);
            }
        }

        return null;
    }

    /**
     * 写入使用日志
     *
     * @param Tool         $tool    工具
     * @param Request      $request 当前请求
     * @param bool         $success 是否成功
     * @param string       $result  结果摘要
     * @param string|null  $target  检测目标
     */
    protected function writeLog(Tool $tool, Request $request, bool $success, string $result, ?string $target = null): void
    {
        // 记录开关关闭时跳过
        if (CheckSupport::config('enable_log', '1') !== '1') {
            return;
        }

        try {
            ToolLog::create([
                'tool_id' => $tool->id,
                'ip' => $request->ip(),
                'target' => $target,
                'result' => mb_substr($result, 0, 255),
                'is_success' => $success ? 1 : 0,
            ]);
        } catch (\Throwable $e) {
            // 日志写入失败不影响主流程
        }
    }
}