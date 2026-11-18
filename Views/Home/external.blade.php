@extends('cmspro.blogtool::layouts.home')

@section('title', $tool->name . ' - ' . ($settings['channel_title'] ?? '博客工具'))

@section('content')
<div class="section-inner" style="padding:32px 0 40px;">
    <div class="tool-panel" style="text-align:center;">
        <h1 style="justify-content:center;"><i class="{{ $tool->icon ?: 'fa fa-external-link' }}" style="color:#8b5cf6"></i> {{ $tool->name }}</h1>

        @if($tool->description)
        <p style="color:#64748b;font-size:14px;line-height:1.8;margin:16px 0 26px;">{{ $tool->description }}</p>
        @endif

        <a href="{{ $tool->external_url }}" target="_blank" rel="noopener noreferrer" class="tool-btn" style="text-decoration:none;">
            <i class="fa fa-external-link"></i> 前往使用（{{ parse_url($tool->external_url, PHP_URL_HOST) }}）
        </a>

        <div style="margin-top:18px;font-size:12px;color:#94a3b8;">
            该工具由第三方提供，使用前请注意甄别其隐私与安全政策。
        </div>

        <a href="{{ blogtool_url('') }}" class="tool-back">
            <i class="fa fa-angle-left"></i> 返回工具列表
        </a>
    </div>
</div>
@endsection