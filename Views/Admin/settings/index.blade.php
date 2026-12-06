<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>博客工具设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body { height: 100%; margin: 0; overflow: hidden; background: #fff; }
        *, *::before, *::after { box-sizing: border-box; }
        .layui-form { height: 100%; overflow-y: auto; padding: 15px 15px 70px; background: #fff; }
        .layui-card { box-shadow: none; border: 1px solid #eee; margin: 0; }
        .layui-card-body { padding: 0 15px 10px; }
        .layui-tab { margin: 0; }
        .layui-tab-title li { white-space: nowrap; }
        .layui-tab-content { padding: 10px 0 0; }
        .layui-form-label { white-space: nowrap; }
        .field-tips { font-size: 14px; color: #5f5f5f; cursor: help; margin-left: 4px; vertical-align: middle; }
        .field-tips:hover { color: #1e9fff; }
        .bottom {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            height: 52px;
            background: #fff;
            border-top: 1px solid #e6e6e6;
            z-index: 999;
            text-align: right;
        }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        .bottom .button-container button { margin-left: 10px; }
    </style>
</head>
<body>
<form class="layui-form" lay-filter="blogtoolSettingsForm">
    <div class="layui-card">
        <div class="layui-card-header">博客工具设置</div>
        <div class="layui-card-body">
            <div class="layui-tab layui-tab-brief" lay-filter="blogtoolSettingsTab">
                <ul class="layui-tab-title">
                    @foreach($configGroups as $index => $group)
                    <li class="{{ $index === 0 ? 'layui-this' : '' }}">{{ $group['title'] }}</li>
                    @endforeach
                </ul>
                <div class="layui-tab-content">
                    @foreach($configGroups as $index => $group)
                    <div class="layui-tab-item {{ $index === 0 ? 'layui-show' : '' }}">
                        @foreach($group['items'] as $item)
                        <div class="layui-form-item">
                            <label class="layui-form-label">{{ $item['title'] }}@if(!empty($item['tips']))<i class="layui-icon layui-icon-tips field-tips" data-tips="{{ $item['tips'] }}"></i>@endif</label>
                            <div class="layui-input-block">
                                @if(($item['type'] ?? 'text') === 'switch')
                                <input type="checkbox" name="{{ $item['name'] }}" lay-skin="switch" lay-text="是|否" {{ (int)($item['value'] ?? 0) === 1 ? 'checked' : '' }}>
                                @elseif(($item['type'] ?? 'text') === 'select')
                                <select name="{{ $item['name'] }}" style="width:260px;">
                                    @foreach(($item['options'] ?? []) as $option)
                                    <option value="{{ $option['value'] }}" {{ ($item['value'] ?? '') === $option['value'] ? 'selected' : '' }}>{{ $option['label'] }}</option>
                                    @endforeach
                                </select>
                                @elseif(($item['type'] ?? 'text') === 'textarea')
                                <textarea name="{{ $item['name'] }}" class="layui-textarea" rows="3" placeholder="{{ $item['tips'] ?? '' }}" style="width:100%;max-width:560px;">{{ $item['value'] ?? '' }}</textarea>
                                @elseif(($item['type'] ?? 'text') === 'number')
                                <input type="number" name="{{ $item['name'] }}" value="{{ $item['value'] ?? '' }}" class="layui-input" autocomplete="off" placeholder="{{ $item['tips'] ?? '' }}" style="width:150px;">
                                @else
                                <input type="text" name="{{ $item['name'] }}" value="{{ $item['value'] ?? '' }}" class="layui-input" autocomplete="off" placeholder="{{ $item['tips'] ?? '' }}" style="width:100%;max-width:480px;">
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="bottom">
        <div class="button-container">
            <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="saveSettings">
                <i class="layui-icon layui-icon-ok"></i> 保存设置
            </button>
        </div>
    </div>
</form>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.jquery;
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function () {
                layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function () {
                    top.location.href = '/admin/login';
                });
            }
        }
    });

    // 字段说明：鼠标悬停在名称右侧问号图标时展示 tips
    $(document).on('mouseenter', '.field-tips', function () {
        var $icon = $(this);
        if (!$icon.attr('data-tips')) { return; }
        layer.tips($icon.attr('data-tips'), $icon, { tips: [1, '#5f5f5f'], time: 8000, maxWidth: 320 });
    }).on('mouseleave', '.field-tips', function () {
        layer.closeAll('tips');
    });

    // 保存设置
    form.on('submit(saveSettings)', function (data) {
        var field = data.field;
        @foreach($configGroups as $group)
            @foreach($group['items'] as $item)
                @if(($item['type'] ?? 'text') === 'switch')
                if (field['{{ $item['name'] }}'] === undefined) {
                    field['{{ $item['name'] }}'] = '0';
                } else {
                    field['{{ $item['name'] }}'] = '1';
                }
                @endif
            @endforeach
        @endforeach

        $.ajax({
            url: '/admin/cmspro/blogtool/settings',
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify(field),
            success: function (res) {
                if (res.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1500 });
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2, time: 1500 });
                }
            },
            error: function (xhr) {
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '请求失败', { icon: 2, time: 1500 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>
