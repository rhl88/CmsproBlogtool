<?php

namespace App\Apps\CmsproBlogtool\Controllers\Admin;

use App\Apps\CmsproBlogtool\Models\Category;
use App\Apps\CmsproBlogtool\Models\Tool;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * 博客工具分类后台控制器
 *
 * 提供分类的列表页、表单页与增删改查 API。
 * 路由前缀：/admin/cmspro/blogtool/categories
 */
class CategoryController extends Controller
{
    /**
     * 分类列表页
     *
     * @return View
     */
    public function index(): View
    {
        return view('cmspro.blogtool::Admin.categories.index');
    }

    /**
     * 分类表单页（新增/编辑共用，iframe 弹窗）
     *
     * @param Request $request
     * @return View
     */
    public function form(Request $request): View
    {
        $id = $request->input('id');
        $category = null;

        if (!empty($id)) {
            $category = Category::find($id);
        }

        return view('cmspro.blogtool::Admin.categories.form', ['category' => $category]);
    }

    /**
     * 分类列表数据 API（分页）
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function list(Request $request): JsonResponse
    {
        $name = $request->input('name');
        $status = $request->input('status');

        $query = Category::query()->ordered();

        if (!empty($name)) {
            $query->where('name', 'like', '%' . $name . '%');
        }
        if ($status !== null && $status !== '') {
            $query->where('status', (int) $status);
        }

        $perPage = (int) ($request->input('per_page', 15));
        $paginator = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($paginator));
    }

    /**
     * 分类详情 API
     *
     * @param mixed $id 分类ID（路由参数为字符串）
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        $category = Category::find($id);
        if ($category === null) {
            return response()->json(ApiResponse::error(404, '分类不存在'));
        }

        return response()->json(ApiResponse::success($category->toArray()));
    }

    /**
     * 新增分类
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateData($request);

        if (Category::where('slug', $data['slug'])->exists()) {
            return response()->json(ApiResponse::error(400, '该别名已存在'));
        }

        $category = Category::create($data);

        return response()->json(ApiResponse::success($category->toArray(), '创建成功'));
    }

    /**
     * 更新分类
     *
     * @param Request $request
     * @param mixed   $id 分类ID（路由参数为字符串）
     * @return JsonResponse
     */
    public function update(Request $request, $id): JsonResponse
    {
        $category = Category::find($id);
        if ($category === null) {
            return response()->json(ApiResponse::error(404, '分类不存在'));
        }

        $data = $this->validateData($request);

        $exists = Category::where('slug', $data['slug'])->where('id', '!=', $id)->exists();
        if ($exists) {
            return response()->json(ApiResponse::error(400, '该别名已存在'));
        }

        $category->update($data);

        return response()->json(ApiResponse::success($category->toArray(), '更新成功'));
    }

    /**
     * 删除分类
     *
     * 若分类下存在工具则拒绝删除，避免产生孤儿数据。
     *
     * @param mixed $id 分类ID（路由参数为字符串）
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        $category = Category::find($id);
        if ($category === null) {
            return response()->json(ApiResponse::error(404, '分类不存在'));
        }

        $count = Tool::where('category_id', $id)->count();
        if ($count > 0) {
            return response()->json(ApiResponse::error(400, '该分类下存在 ' . $count . ' 个工具，无法删除'));
        }

        $category->delete();

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    /**
     * 验证请求数据
     *
     * @param Request $request
     * @return array<string,mixed>
     */
    private function validateData(Request $request): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'slug' => 'required|string|max:50|regex:/^[a-z0-9\-]+$/',
            'icon' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:255',
            'sort' => 'nullable|integer|min:0',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $validated['sort'] = $validated['sort'] ?? 0;
        $validated['status'] = $validated['status'] ?? 1;

        return $validated;
    }
}