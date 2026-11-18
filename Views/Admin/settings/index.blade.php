<!DOCTYPE html>
<html>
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
        .layui-card { margin-bottom: 15px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .layui-tab-content { padding: 20px 10px; }
        .layui-form-mid { padding-top: 0 !important; margin-top: 6px; }
        .layui-form-label { width: unset; }
    </style>
</head>
<body>
<div class="pear-container">
    {{-- 设置卡 --}}
    <div class="layui-card">
        <div class="layui-card-header">博客工具设置</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="blogtoolSettingsForm">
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
                                <label class="layui-form-label">{{ $item['title'] }}</label>
                                <div class="layui-input-block">
                                    @if(($item['type'] ?? 'text') === 'switch')
                                    <input type="checkbox" name="{{ $item['name'] }}" lay-skin="switch" lay-text="是|否" {{ (int)($item['value'] ?? 0) === 1 ? 'checked' : '' }}>
                                    @elseif(($item['type'] ?? 'text') === 'select')
                                    <select name="{{ $item['name'] }}">
                                        @foreach(($item['options'] ?? []) as $option)
                                        <option value="{{ $option['value'] }}" {{ ($item['value'] ?? '') === $option['value'] ? 'selected' : '' }}>{{ $option['label'] }}</option>
                                        @endforeach
                                    </select>
                                    @elseif(($item['type'] ?? 'text') === 'textarea')
                                    <textarea name="{{ $item['name'] }}" class="layui-textarea" placeholder="{{ $item['tips'] ?? '' }}">{{ $item['value'] ?? '' }}</textarea>
                                    @else
                                    <input type="{{ ($item['type'] ?? 'text') === 'number' ? 'number' : 'text' }}" name="{{ $item['name'] }}" value="{{ $item['value'] ?? '' }}" class="layui-input" autocomplete="off" placeholder="{{ $item['tips'] ?? '' }}">
                                    @endif
                                    @if(!empty($item['tips']))
                                    <div class="layui-form-mid layui-word-aux">{{ $item['tips'] }}</div>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @endforeach

                        <div class="layui-form-item">
                            <div class="layui-input-block">
                                <button type="button" class="layui-btn layui-btn-normal" lay-submit lay-filter="saveSettings">
                                    <i class="layui-icon layui-icon-ok"></i> 保存设置
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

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