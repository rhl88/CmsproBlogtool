<?php

namespace App\Apps\CmsproBlogtool\Controllers\Admin;

use App\Apps\CmsproBlogtool\Models\ToolLog;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * 博客工具使用日志后台控制器
 *
 * 提供日志列表、单条删除与批量清空。
 * 路由前缀：/admin/cmspro/blogtool/logs
 */
class LogController extends Controller
{
    /**
     * 日志列表页
     *
     * @return View
     */
    public function index(): View
    {
        return view('cmspro.blogtool::Admin.logs.index');
    }

    /**
     * 日志列表数据 API（分页）
     *
     * 支持按 tool_id 精确筛选与 result/ip 模糊搜索。
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function list(Request $request): JsonResponse
    {
        $toolId = $request->input('tool_id');
        $keyword = $request->input('keyword');
        $status = $request->input('is_success');

        $query = ToolLog::query()->with('tool');

        if ($toolId !== null && $toolId !== '') {
            $query->where('tool_id', (int) $toolId);
        }
        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('target', 'like', '%' . $keyword . '%')
                    ->orWhere('result', 'like', '%' . $keyword . '%')
                    ->orWhere('ip', 'like', '%' . $keyword . '%');
            });
        }
        if ($status !== null && $status !== '') {
            $query->where('is_success', (int) $status);
        }

        $perPage = (int) ($request->input('per_page', 15));
        $paginator = $query->orderByDesc('id')->paginate($perPage);

        return response()->json(ApiResponse::paginate($paginator));
    }

    /**
     * 删除单条日志
     *
     * @param mixed $id 日志ID（路由参数为字符串）
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        $log = ToolLog::find($id);
        if ($log === null) {
            return response()->json(ApiResponse::error(404, '日志不存在'));
        }

        $log->delete();

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    /**
     * 清空全部日志
     *
     * @return JsonResponse
     */
    public function clear(): JsonResponse
    {
        ToolLog::query()->delete();

        return response()->json(ApiResponse::success(null, '日志已清空'));
    }
}