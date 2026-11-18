@extends('cmspro.blogtool::layouts.home')

@section('title', ($settings['channel_title'] ?? '博客工具'))

@section('content')
<div class="section-inner">
    <div class="tool-hero">
        <h1>{{ $settings['channel_title'] ?? '博客工具' }}</h1>
        <p>{{ $settings['channel_subtitle'] ?? '给独立博客站长的小工具集合' }}</p>
    </div>

    {{-- 推荐工具 --}}
    @if($recommendTools->isNotEmpty())
    <h2 class="tool-group-title"><i class="fa fa-star" style="color:#f59e0b"></i> 常用工具</h2>
    <div class="tool-grid">
        @foreach($recommendTools as $tool)
        @include('cmspro.blogtool::Home.partials.card', ['tool' => $tool])
        @endforeach
    </div>
    @endif

    {{-- 按分类分组 --}}
    @foreach($categories as $category)
        @if($category->tools->isNotEmpty())
        <h2 class="tool-group-title">
            @if($category->icon)<i class="{{ $category->icon }}" style="color:#8b5cf6"></i>@endif
            {{ $category->name }}
        </h2>
        <div class="tool-grid">
            @foreach($category->tools as $tool)
            @include('cmspro.blogtool::Home.partials.card', ['tool' => $tool])
            @endforeach
        </div>
        @endif
    @endforeach

    {{-- 未归类工具 --}}
    @if($uncategorized->isNotEmpty())
    <h2 class="tool-group-title"><i class="fa fa-th-large" style="color:#8b5cf6"></i> 其他工具</h2>
    <div class="tool-grid">
        @foreach($uncategorized as $tool)
        @include('cmspro.blogtool::Home.partials.card', ['tool' => $tool])
        @endforeach
    </div>
    @endif

    @if($recommendTools->isEmpty() && $uncategorized->isEmpty() && $categories->every(fn ($c) => $c->tools->isEmpty()))
    <div style="text-align:center;padding:60px 0;color:#94a3b8;">
        <i class="fa fa-wrench" style="font-size:32px;display:block;margin-bottom:12px;"></i>
        工具正在准备中，敬请期待。
    </div>
    @endif
</div>
@endsection