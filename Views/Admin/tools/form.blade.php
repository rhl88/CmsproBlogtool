<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>工具表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; background: #fff; }
        *, *::before, *::after { box-sizing: border-box; }
        .layui-form { height: 100%; background: #fff; }
        .layui-form > .layui-row { height: calc(100vh - 52px); overflow-y: auto; padding: 15px; margin: 0; background: #fff; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid #e6e6e6; text-align: right; }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        .bottom .button-container button { margin-left: 10px; }
        .layui-form-label { white-space: nowrap; }
        .field-tips { font-size: 14px; color: #5f5f5f; cursor: help; margin-left: 4px; vertical-align: middle; }
        .field-tips:hover { color: #1e9fff; }
        .required-mark { color: #ff5722; margin-right: 2px; }
        .section-head { font-size: 14px; font-weight: 600; color: #1e293b; padding: 8px 0 12px; margin-top: 8px; border-bottom: 1px solid #f1f5f9; margin-bottom: 14px; }
        /* 同行字段：窄屏自动回落为单列 */
        .form-grid { display: flex; flex-wrap: wrap; }
        .form-grid > .layui-form-item { width: 50%; }
        @media (max-width: 900px) {
            .form-grid > .layui-form-item { width: 100%; }
        }
    </style>
</head>
<body>
    <form class="layui-form" lay-filter="toolForm">
        <input type="hidden" id="id" name="id" value="{{ $tool->id ?? '' }}">

        <div class="layui-row">
            <div class="section-head">基本信息</div>

            <div class="layui-form-item">
                <label class="layui-form-label" for="name"><span class="required-mark">*</span>工具名称<i class="layui-icon layui-icon-tips field-tips" data-tips="工具名称，展示在后台列表与前台工具卡片标题，如「友链检测」"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="name" id="name" lay-verify="required" placeholder="如：友链检测" class="layui-input" autocomplete="off" value="{{ $tool->name ?? '' }}" style="width:100%;max-width:480px;">
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label" for="slug"><span class="required-mark">*</span>工具别名<i class="layui-icon layui-icon-tips field-tips" data-tips="URL 友好标识，仅限小写字母、数字与短横线；站内工具的访问路径为 /tools/{别名}"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="slug" id="slug" lay-verify="required" placeholder="如 friendlink-check（小写字母/数字/短横线）" class="layui-input" autocomplete="off" value="{{ $tool->slug ?? '' }}" style="width:100%;max-width:480px;">
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label" for="category_id">所属分类<i class="layui-icon layui-icon-tips field-tips" data-tips="工具归属分类，用于前台分类筛选；选择「未分类」则不参与分类筛选"></i></label>
                <div class="layui-input-block">
                    <select name="category_id" id="category_id" style="width:260px;">
                        <option value="">未分类</option>
                        @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ (string)($tool->category_id ?? '') === (string)$category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label" for="description">工具简介<i class="layui-icon layui-icon-tips field-tips" data-tips="一句话简介，展示在前台工具卡片上"></i></label>
                <div class="layui-input-block">
                    <textarea name="description" id="description" class="layui-textarea" rows="3" style="width:100%;max-width:640px;min-height:80px;" placeholder="展示在工具卡片上的一句话简介">{{ $tool->description ?? '' }}</textarea>
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label" for="usage_hint">使用说明<i class="layui-icon layui-icon-tips field-tips" data-tips="展示在工具页顶部的使用指引，如操作步骤或注意事项，可留空"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="usage_hint" id="usage_hint" placeholder="展示在工具页顶部的使用指引（可选）" class="layui-input" autocomplete="off" value="{{ $tool->usage_hint ?? '' }}" style="width:100%;max-width:560px;">
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label" for="icon">图标<i class="layui-icon layui-icon-tips field-tips" data-tips="FontAwesome 图标类名，如 fa fa-link；留空则不显示图标"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="icon" id="icon" placeholder="FontAwesome 类名，如 fa fa-link" class="layui-input" autocomplete="off" value="{{ $tool->icon ?? '' }}" style="width:100%;max-width:400px;">
                </div>
            </div>

            <div class="section-head">工具形态（站内与外部二选一）</div>

            <div class="layui-form-item">
                <label class="layui-form-label" for="tool_key">站内实现<i class="layui-icon layui-icon-tips field-tips" data-tips="选择已注册的站内实现后，该工具使用站内页面；选择「不作为站内工具」则需填写外部地址"></i></label>
                <div class="layui-input-block">
                    <select name="tool_key" id="tool_key" lay-filter="tool_key" style="width:320px;">
                        <option value="">（不作为站内工具）</option>
                        @foreach($registryKeys as $key)
                        <option value="{{ $key }}" data-label="{{ $registry->label($key) }}" {{ ($tool->tool_key ?? '') === $key ? 'selected' : '' }}>
                            {{ $registry->label($key) }}（{{ $key }}）
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label" for="external_url">外部地址<i class="layui-icon layui-icon-tips field-tips" data-tips="外部工具跳转地址，如 https://tool.example.com；若已选择站内实现，保存时将忽略此地址"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="external_url" id="external_url" placeholder="外部工具地址，如 https://tool.example.com" class="layui-input" autocomplete="off" value="{{ $tool->external_url ?? '' }}" style="width:100%;max-width:560px;">
                </div>
            </div>

            <div class="section-head">展示设置</div>

            <div class="form-grid">
                <div class="layui-form-item">
                    <label class="layui-form-label" for="sort">排序<i class="layui-icon layui-icon-tips field-tips" data-tips="数值越小越靠前，影响前台工具列表的展示顺序"></i></label>
                    <div class="layui-input-block">
                        <input type="number" name="sort" id="sort" placeholder="0" class="layui-input" autocomplete="off" value="{{ $tool->sort ?? 0 }}" style="width:150px;">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label" for="is_recommend">推荐<i class="layui-icon layui-icon-tips field-tips" data-tips="开启后该工具进入前台推荐位优先展示"></i></label>
                    <div class="layui-input-block">
                        <input type="checkbox" id="is_recommend" name="is_recommend" lay-skin="switch" lay-text="是|否" {{ (int)($tool->is_recommend ?? 0) === 1 ? 'checked' : '' }}>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label" for="status">状态<i class="layui-icon layui-icon-tips field-tips" data-tips="上线：前台可见并可访问；下线：前台不展示该工具"></i></label>
                    <div class="layui-input-block">
                        <input type="checkbox" id="status" name="status" lay-skin="switch" lay-text="上线|下线" {{ (!isset($tool) || (int)($tool->status ?? 1) === 1) ? 'checked' : '' }}>
                    </div>
                </div>
            </div>
        </div>

        <div class="bottom">
            <div class="button-container">
                <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">
                    <i class="layui-icon layui-icon-ok"></i> 提交
                </button>
                <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">
                    <i class="layui-icon layui-icon-refresh"></i> 清空
                </button>
            </div>
        </div>
    </form>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
    <script>
    layui.use(['form', 'jquery', 'layer'], function () {
        var form = layui.form, $ = layui.jquery, layer = layui.layer;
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

        var editId = $('#id').val();
        var isEdit = !!editId;

        // 选择站内实现时提示将忽略外部地址
        form.on('select(tool_key)', function (data) {
            if (data.value && $('input[name="external_url"]').val()) {
                layer.msg('已选择站内工具实现，保存时将忽略外部工具地址', { icon: 0, time: 2200 });
            }
        });

        form.on('submit(save)', function (data) {
            data.field.status = data.field.status ? 1 : 0;
            data.field.is_recommend = data.field.is_recommend ? 1 : 0;
            if (data.field.category_id === '') {
                delete data.field.category_id;
            }
            if (data.field.tool_key === '') {
                delete data.field.tool_key;
            }

            var url = isEdit
                ? '/admin/cmspro/blogtool/tools/api/update/' + editId
                : '/admin/cmspro/blogtool/tools/api/store';
            var method = isEdit ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: method,
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify(data.field),
                success: function (res) {
                    if (res.code === 0) {
                        layer.msg(isEdit ? '编辑成功' : '新增成功', { icon: 1, time: 1000 }, function () {
                            var index = parent.layer.getFrameIndex(window.name);
                            parent.layer.close(index);
                            if (parent.blogtoolToolTableReload) {
                                parent.blogtoolToolTableReload();
                            }
                        });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                    }
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || '请求失败';
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        var first = Object.values(xhr.responseJSON.errors)[0];
                        if (Array.isArray(first)) { msg = first[0]; }
                    }
                    layer.msg(msg, { icon: 2, time: 2500 });
                }
            });
            return false;
        });
    });
    </script>
</body>
</html>
