<?php

namespace App\Apps\CmsproBlogtool\Controllers\Admin;

use App\Apps\CmsproBlogtool\Models\Tool;
use App\Apps\CmsproBlogtool\Services\ToolRegistry;
use App\Http\Responses\ApiResponse;
use App\Services\HookManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * 博客工具后台控制器
 *
 * 提供工具注册表的管理（站内工具登记 / 外部工具收录）。
 * 路由前缀：/admin/cmspro/blogtool/tools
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
     * 工具列表页
     *
     * @return View
     */
    public function index(): View
    {
        $registryKeys = $this->registry->keys();

        return view('cmspro.blogtool::Admin.tools.index', [
            'registryKeys' => $registryKeys,
            'registry' => $this->registry,
        ]);
    }

    /**
     * 工具表单页（新增/编辑共用，iframe 弹窗）
     *
     * @param Request $request
     * @return View
     */
    public function form(Request $request): View
    {
        $id = $request->input('id');
        $tool = null;

        if (!empty($id)) {
            $tool = Tool::find($id);
        }

        $categories = \App\Apps\CmsproBlogtool\Models\Category::enabled()->ordered()->get();

        return view('cmspro.blogtool::Admin.tools.form', [
            'tool' => $tool,
            'categories' => $categories,
            'registryKeys' => $this->registry->keys(),
            'registry' => $this->registry,
        ]);
    }

    /**
     * 工具列表数据 API（分页）
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function list(Request $request): JsonResponse
    {
        $keyword = $request->input('keyword');
        $categoryId = $request->input('category_id');
        $status = $request->input('status');

        $query = Tool::query()->with('category');

        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', '%' . $keyword . '%')
                    ->orWhere('slug', 'like', '%' . $keyword . '%');
            });
        }
        if ($categoryId !== null && $categoryId !== '') {
            $query->where('category_id', (int) $categoryId);
        }
        if ($status !== null && $status !== '') {
            $query->where('status', (int) $status);
        }

        $perPage = (int) ($request->input('per_page', 15));
        $paginator = $query->orderByDesc('id')->paginate($perPage);

        return response()->json(ApiResponse::paginate($paginator));
    }

    /**
     * 工具注册表查询 API（供表单页动态获取可用 tool_key）
     *
     * @return JsonResponse
     */
    public function registry(): JsonResponse
    {
        $items = [];
        foreach ($this->registry->keys() as $key) {
            $items[] = ['key' => $key, 'label' => $this->registry->label($key)];
        }

        return response()->json(ApiResponse::success($items));
    }

    /**
     * 工具详情 API
     *
     * @param mixed $id 工具ID（路由参数为字符串）
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        $tool = Tool::with('category')->find($id);
        if ($tool === null) {
            return response()->json(ApiResponse::error(404, '工具不存在'));
        }

        return response()->json(ApiResponse::success($tool->toArray()));
    }

    /**
     * 新增工具
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateData($request);

        if (Tool::where('slug', $data['slug'])->exists()) {
            return response()->json(ApiResponse::error(400, '该别名已存在'));
        }

        $tool = Tool::create($data);

        return response()->json(ApiResponse::success($tool->toArray(), '创建成功'));
    }

    /**
     * 更新工具
     *
     * @param Request $request
     * @param mixed   $id 工具ID（路由参数为字符串）
     * @return JsonResponse
     */
    public function update(Request $request, $id): JsonResponse
    {
        $tool = Tool::find($id);
        if ($tool === null) {
            return response()->json(ApiResponse::error(404, '工具不存在'));
        }

        $data = $this->validateData($request);

        $exists = Tool::where('slug', $data['slug'])->where('id', '!=', $id)->exists();
        if ($exists) {
            return response()->json(ApiResponse::error(400, '该别名已存在'));
        }

        $tool->update($data);

        return response()->json(ApiResponse::success($tool->toArray(), '更新成功'));
    }

    /**
     * 删除工具
     *
     * @param mixed $id 工具ID（路由参数为字符串）
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        $tool = Tool::find($id);
        if ($tool === null) {
            return response()->json(ApiResponse::error(404, '工具不存在'));
        }

        $tool->delete();

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    /**
     * 变更工具上下线状态
     *
     * @param Request $request
     * @param mixed   $id 工具ID（路由参数为字符串）
     * @return JsonResponse
     */
    public function changeStatus(Request $request, $id): JsonResponse
    {
        $tool = Tool::find($id);
        if ($tool === null) {
            return response()->json(ApiResponse::error(404, '工具不存在'));
        }

        $validated = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        $tool->update(['status' => (int) $validated['status']]);

        try {
            $hooks = app(HookManager::class);
            $hooks->doAction('blogtool.after_tool_status_change', [
                'tool_id' => $tool->id,
                'status' => (int) $validated['status'],
            ]);
        } catch (\Throwable $e) {
            // 钩子异常不影响主流程
        }

        return response()->json(ApiResponse::success($tool->toArray(), '状态更新成功'));
    }

    /**
     * 验证请求数据
     *
     * 站内工具需填 tool_key 且必须在注册表中登记；外部工具需填合法的 http(s) 地址。
     *
     * @param Request $request
     * @return array<string,mixed>
     */
    private function validateData(Request $request): array
    {
        $validated = $request->validate([
            'category_id' => 'nullable|integer',
            'name' => 'required|string|max:100',
            'slug' => 'required|string|max:100|regex:/^[a-z0-9\-]+$/',
            'tool_key' => 'nullable|string|max:50',
            'external_url' => 'nullable|string|max:500|not_regex:/^\s*javascript:/i',
            'description' => 'nullable|string|max:2000',
            'icon' => 'nullable|string|max:100',
            'usage_hint' => 'nullable|string|max:500',
            'is_recommend' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer|min:0',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $toolKey = trim((string) ($validated['tool_key'] ?? ''));
        $externalUrl = trim((string) ($validated['external_url'] ?? ''));

        // 两种形态必须二选一；用 ValidationException 统一走框架 422 响应
        if ($toolKey === '' && $externalUrl === '') {
            throw ValidationException::withMessages([
                'tool_key' => ['站内工具与外部工具至少填写一项：站内工具需选择工具实现，外部工具需填写地址'],
            ]);
        }

        // 站内工具的 tool_key 必须已在注册表登记，防止误填导致前台不可执行
        if ($toolKey !== '' && !$this->registry->has($toolKey)) {
            throw ValidationException::withMessages([
                'tool_key' => ['工具实现 ' . $toolKey . ' 未在注册表中登记'],
            ]);
        }

        // 填写了 tool_key 时视为站内工具，清空外部地址，保证互斥
        if ($toolKey !== '') {
            $validated['external_url'] = null;
        } else {
            $validated['tool_key'] = null;
        }

        $validated['is_recommend'] = $validated['is_recommend'] ?? 0;
        $validated['sort'] = $validated['sort'] ?? 0;
        $validated['status'] = $validated['status'] ?? Tool::STATUS_ON;

        return $validated;
    }
}