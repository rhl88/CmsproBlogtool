<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', ($settings['channel_title'] ?? '博客工具'))</title>
    <meta name="description" content="@yield('description', $settings['channel_subtitle'] ?? '')">
    <link rel="stylesheet" href="{{ asset('Home/css/home.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <style>
        /* 博客工具频道专属样式 */
        :root { --tool-primary: #8b5cf6; }
        .tool-header {
            background: #fff;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .tool-header .section-inner { display: flex; align-items: center; justify-content: space-between; height: 64px; }
        .tool-logo {
            font-size: 20px;
            font-weight: 700;
            color: var(--tool-primary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .tool-hero { padding: 32px 0 8px; }
        .tool-hero h1 { font-size: 28px; margin-bottom: 8px; color: #1e293b; }
        .tool-hero p { color: #64748b; font-size: 15px; }
        .tool-group-title { font-size: 17px; font-weight: 600; margin: 28px 0 14px; color: #1e293b; }
        .tool-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; }
        .tool-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 20px;
            text-decoration: none;
            display: block;
            color: var(--text);
            transition: box-shadow .2s, transform .2s;
        }
        .tool-card:hover { box-shadow: 0 8px 24px rgba(0,0,0,.08); transform: translateY(-2px); }
        .tool-card .tool-icon {
            width: 44px; height: 44px;
            border-radius: 10px;
            background: #f5f3ff;
            color: var(--tool-primary);
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            margin-bottom: 12px;
        }
        .tool-card .tool-name { font-size: 16px; font-weight: 600; margin-bottom: 6px; display: flex; align-items: center; gap: 8px; }
        .tool-card .tool-desc { font-size: 13px; color: #64748b; line-height: 1.6; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .tool-card .tool-meta { margin-top: 10px; font-size: 12px; color: #94a3b8; display: flex; gap: 10px; }
        .tool-badge-rec { background: #fef3c7; color: #b45309; padding: 2px 8px; border-radius: 4px; font-size: 12px; }
        .tool-badge-ext { background: #e0e7ff; color: #4338ca; padding: 2px 8px; border-radius: 4px; font-size: 12px; }
        /* 工具使用页 */
        .tool-panel { max-width: 860px; margin: 0 auto; background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 30px; }
        .tool-panel h1 { font-size: 24px; margin-bottom: 10px; color: #1e293b; display: flex; align-items: center; gap: 10px; }
        .tool-panel .tool-hint {
            background: #f5f3ff;
            border-left: 3px solid var(--tool-primary);
            padding: 12px 16px;
            border-radius: 6px;
            color: #64748b;
            font-size: 13px;
            line-height: 1.7;
            margin-bottom: 22px;
        }
        .tool-form label { display: block; margin-bottom: 6px; font-size: 14px; color: #1e293b; font-weight: 500; }
        .tool-form input[type=text], .tool-form textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .tool-form textarea { min-height: 90px; resize: vertical; }
        .tool-form .form-item { margin-bottom: 16px; }
        .tool-form .field-error { color: #dc2626; font-size: 13px; margin-top: 6px; }
        .tool-btn {
            display: inline-block;
            padding: 11px 26px;
            background: var(--tool-primary);
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            cursor: pointer;
        }
        .tool-btn:disabled { opacity: .6; cursor: not-allowed; }
        .tool-back { display: inline-block; margin-top: 20px; color: #64748b; text-decoration: none; font-size: 14px; }
        .tool-back:hover { color: var(--tool-primary); }
        /* 结果区 */
        #toolResult { margin-top: 24px; }
        .result-summary { padding: 12px 16px; border-radius: 6px; font-size: 14px; margin-bottom: 14px; }
        .result-summary.ok { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .result-summary.fail { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .result-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .result-table th, .result-table td { padding: 9px 12px; text-align: left; border-bottom: 1px solid #f1f5f9; word-break: break-all; }
        .result-table th { color: #64748b; font-weight: 500; background: #fafafa; }
        .result-table td.ok { color: #059669; font-weight: 500; }
        .result-table td.bad { color: #dc2626; font-weight: 500; }
        .result-item { padding: 12px 0; border-bottom: 1px dashed var(--border); }
        .result-item:last-child { border-bottom: none; }
        .result-item .ri-title { font-size: 14px; color: #1e293b; }
        .result-item .ri-title a { color: var(--tool-primary); text-decoration: none; }
        .result-item .ri-meta { font-size: 12px; color: #94a3b8; margin-top: 4px; }
        .result-item .ri-summary { font-size: 13px; color: #64748b; margin-top: 4px; line-height: 1.6; }
        .tool-footer { background: #1e293b; color: #94a3b8; padding: 26px 0; margin-top: 40px; font-size: 13px; }
        .tool-footer a { color: #cbd5e1; text-decoration: none; }
        .tool-footer a:hover { color: #fff; }
        @media (max-width: 768px) {
            .tool-hero h1 { font-size: 22px; }
            .tool-panel { padding: 20px; }
        }
    </style>
    @yield('tool_head')
</head>
<body>
<header class="tool-header">
    <div class="section-inner">
        <a href="{{ blogtool_url('') }}" class="tool-logo">
            <i class="fa fa-wrench"></i> {{ $settings['channel_title'] ?? '博客工具' }}
        </a>
        <a href="{{ blogtool_url('') }}" style="color:#64748b;text-decoration:none;font-size:14px;">
            <i class="fa fa-angle-left"></i> 返回工具列表
        </a>
    </div>
</header>

<main>
    @yield('content')
</main>

<footer class="tool-footer">
    <div class="section-inner" style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;">
        <div>
            <div>{{ $settings['channel_title'] ?? '博客工具' }}</div>
            <div style="margin-top:6px;">检测类工具仅在需要时请求目标站点，不会存储页面内容。</div>
        </div>
        <div>
            @if(!empty($settings['icp_number']))
            <span>{{ $settings['icp_number'] }}</span>
            @endif
        </div>
    </div>
</footer>

@php $siteAnalytics = \App\Models\ConfigItem::where('code', 'site_analytics')->value('value'); @endphp
@if($siteAnalytics)
{!! $siteAnalytics !!}
@endif
@yield('tool_script')
</body>
</html>