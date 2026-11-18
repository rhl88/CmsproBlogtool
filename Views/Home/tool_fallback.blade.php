@extends('cmspro.blogtool::layouts.home')

@section('title', $tool->name . ' - ' . ($settings['channel_title'] ?? '博客工具'))

@section('content')
<div class="section-inner" style="padding:32px 0 40px;">
    <div class="tool-panel" style="text-align:center;">
        <h1 style="justify-content:center;"><i class="{{ $tool->icon ?: 'fa fa-wrench' }}" style="color:#8b5cf6"></i> {{ $tool->name }}</h1>

        <p style="color:#94a3b8;font-size:14px;margin:18px 0 26px;">
            该工具的交互界面尚未配置，请联系管理员补充视图（Home/tools/{{ $tool->tool_key }}.blade.php）。
        </p>

        <a href="{{ blogtool_url('') }}" class="tool-back">
            <i class="fa fa-angle-left"></i> 返回工具列表
        </a>
    </div>
</div>
@endsection