<!DOCTYPE html>
<html>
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
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
        *, *::before, *::after { box-sizing: border-box; }
        .layui-form { height: 100%; }
        .layui-form > .layui-row { height: calc(100vh - 52px); overflow-y: auto; padding: 15px; margin: 0; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid #e6e6e6; text-align: right; }
        .bottom .button-container { display: inline-block; }
        .bottom .button-container button { margin-left: 10px; }
        .layui-form-label { white-space: nowrap; width: 90px; }
        .form-type-block { background: #f8fafc; border: 1px solid #eef2f7; border-radius: 6px; padding: 12px 12px 0; margin-bottom: 14px; }
        .form-type-block .type-title { font-size: 13px; color: #64748b; margin-bottom: 10px; }
    </style>
</head>
<body>
    <form class="layui-form" lay-filter="toolForm">
        <input type="hidden" id="id" name="id" value="{{ $tool->id ?? '' }}">

        <div class="layui-row">
            <div class="layui-col-md12">
                <div class="layui-card-body layui-row">
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">工具名称</label>
                            <div class="layui-input-block">
                                <input type="text" name="name" lay-verify="required" placeholder="如：友链检测" class="layui-input" autocomplete="off" value="{{ $tool->name ?? '' }}">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">工具别名</label>
                            <div class="layui-input-block">
                                <input type="text" name="slug" lay-verify="required" placeholder="如 friendlink-check（小写字母/数字/短横线）" class="layui-input" autocomplete="off" value="{{ $tool->slug ?? '' }}">
                                <div class="layui-form-mid layui-word-aux">站内工具的访问路径为 /tools/{别名}</div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">所属分类</label>
                            <div class="layui-input-block">
                                <select name="category_id">
                                    <option value="">未分类</option>
                                    @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ (string)($tool->category_id ?? '') === (string)$category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">工具简介</label>
                            <div class="layui-input-block">
                                <textarea name="description" class="layui-textarea" style="min-height:80px;" placeholder="展示在工具卡片上的一句话简介">{{ $tool->description ?? '' }}</textarea>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">使用说明</label>
                            <div class="layui-input-block">
                                <input type="text" name="usage_hint" placeholder="展示在工具页顶部的使用指引（可选）" class="layui-input" autocomplete="off" value="{{ $tool->usage_hint ?? '' }}">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">图标</label>
                            <div class="layui-input-block">
                                <input type="text" name="icon" placeholder="FontAwesome 类名，如 fa fa-link" class="layui-input" autocomplete="off" value="{{ $tool->icon ?? '' }}">
                            </div>
                        </div>

                        {{-- 工具形态：站内 / 外部 互斥 --}}
                        <div class="layui-form-item">
                            <label class="layui-form-label">工具形态</label>
                            <div class="layui-input-block form-type-block">
                                <div class="type-title">二选一：站内工具需在「工具实现」下拉中选择已注册的实现；外部工具填写跳转地址</div>
                                <select name="tool_key" id="tool_key" lay-filter="tool_key">
                                    <option value="">（不作为站内工具）</option>
                                    @foreach($registryKeys as $key)
                                    <option value="{{ $key }}" data-label="{{ $registry->label($key) }}" {{ ($tool->tool_key ?? '') === $key ? 'selected' : '' }}>
                                        {{ $registry->label($key) }}（{{ $key }}）
                                    </option>
                                    @endforeach
                                </select>
                                <div style="height:10px;"></div>
                                <input type="text" name="external_url" placeholder="外部工具地址，如 https://tool.example.com" class="layui-input" autocomplete="off" value="{{ $tool->external_url ?? '' }}">
                            </div>
                        </div>

                        <div class="layui-form-item">
                            <label class="layui-form-label">排序</label>
                            <div class="layui-input-inline" style="width: 120px;">
                                <input type="number" name="sort" placeholder="0" class="layui-input" autocomplete="off" value="{{ $tool->sort ?? 0 }}">
                            </div>
                            <div class="layui-form-mid layui-word-aux">越小越靠前</div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">推荐</label>
                            <div class="layui-input-inline">
                                <input type="checkbox" name="is_recommend" lay-skin="switch" lay-text="是|否" {{ (int)($tool->is_recommend ?? 0) === 1 ? 'checked' : '' }}>
                            </div>
                            <label class="layui-form-label">状态</label>
                            <div class="layui-input-inline">
                                <input type="checkbox" name="status" lay-skin="switch" lay-text="上线|下线" {{ (!isset($tool) || (int)($tool->status ?? 1) === 1) ? 'checked' : '' }}>
                            </div>
                        </div>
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
    layui.use(['form', 'jquery'], function () {
        var form = layui.form, $ = layui.jquery;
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