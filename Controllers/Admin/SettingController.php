<?php

namespace App\Apps\CmsproBlogtool\Controllers\Admin;

use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * 博客工具设置后台控制器
 *
 * 提供设置页渲染与保存。
 * 路由前缀：/admin/cmspro/blogtool/settings
 */
class SettingController extends Controller
{
    /**
     * 设置页
     *
     * @return View
     */
    public function index(): View
    {
        $manifest = $this->readManifest();
        $configGroups = $manifest['config_groups'] ?? [];

        foreach ($configGroups as &$group) {
            foreach ($group['items'] as &$item) {
                $code = 'app_cmspro_blogtool_' . $item['name'];
                $item['value'] = ConfigItem::where('code', $code)->value('value') ?? ($item['value'] ?? '');
            }
            unset($item);
        }
        unset($group);

        return view('cmspro.blogtool::Admin.settings.index', ['configGroups' => $configGroups]);
    }

    /**
     * 保存设置
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function save(Request $request): JsonResponse
    {
        $manifest = $this->readManifest();
        $configGroups = $manifest['config_groups'] ?? [];

        $allowedFields = [];
        $switchFields = [];
        foreach ($configGroups as $group) {
            foreach ($group['items'] as $item) {
                $allowedFields[] = $item['name'];
                if (($item['type'] ?? 'text') === 'switch') {
                    $switchFields[] = $item['name'];
                }
            }
        }

        foreach ($allowedFields as $field) {
            if (!$request->has($field)) {
                continue;
            }

            $code = 'app_cmspro_blogtool_' . $field;
            $value = $request->input($field);

            if (in_array($field, $switchFields, true)) {
                $value = in_array($value, ['1', 1, 'on', 'true', true], true) ? '1' : '0';
            }

            ConfigItem::where('code', $code)->update(['value' => $value]);
        }

        // 访问模式可能变化，清路由缓存确保前端立即生效
        Cache::forget('app_cmspro_blogtool_settings');
        try {
            Artisan::call('route:clear');
        } catch (\Throwable $e) {
            // 路由缓存清理失败不影响设置保存
        }

        return response()->json(ApiResponse::success(null, '保存成功'));
    }

    /**
     * 读取并解析 manifest.json
     *
     * @return array<string,mixed>|null
     */
    protected function readManifest(): ?array
    {
        $manifestPath = base_path('app/Apps/CmsproBlogtool/manifest.json');
        if (!file_exists($manifestPath)) {
            return null;
        }

        $decoded = json_decode(file_get_contents($manifestPath), true);
        return is_array($decoded) ? $decoded : null;
    }
}