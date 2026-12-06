<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>分类表单</title>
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
    </style>
</head>
<body>
    <form class="layui-form" lay-filter="categoryForm">
        <input type="hidden" id="id" name="id" value="{{ $category->id ?? '' }}">

        <div class="layui-row">
            <div class="layui-form-item">
                <label class="layui-form-label" for="name"><span class="required-mark">*</span>分类名称<i class="layui-icon layui-icon-tips field-tips" data-tips="分类中文名称，展示在后台列表与前台分类筛选中，如「友链检测」"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="name" id="name" lay-verify="required" placeholder="如：性能检测" class="layui-input" autocomplete="off" value="{{ $category->name ?? '' }}" style="width:100%;max-width:400px;">
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label" for="slug"><span class="required-mark">*</span>分类别名<i class="layui-icon layui-icon-tips field-tips" data-tips="URL 友好标识，仅限小写字母、数字与短横线，需全局唯一，如 performance"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="slug" id="slug" lay-verify="required" placeholder="如 performance（小写字母/数字/短横线）" class="layui-input" autocomplete="off" value="{{ $category->slug ?? '' }}" style="width:100%;max-width:400px;">
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label" for="icon">图标<i class="layui-icon layui-icon-tips field-tips" data-tips="FontAwesome 图标类名，如 fa fa-wrench；留空则不显示图标"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="icon" id="icon" placeholder="FontAwesome 类名，如 fa fa-wrench" class="layui-input" autocomplete="off" value="{{ $category->icon ?? '' }}" style="width:100%;max-width:400px;">
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label" for="description">描述<i class="layui-icon layui-icon-tips field-tips" data-tips="分类说明，展示在分类标题下方，可留空"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="description" id="description" placeholder="分类说明（可选）" class="layui-input" autocomplete="off" value="{{ $category->description ?? '' }}" style="width:100%;max-width:480px;">
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label" for="sort">排序<i class="layui-icon layui-icon-tips field-tips" data-tips="数值越小越靠前，影响后台列表与前台分类筛选的展示顺序"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="sort" id="sort" placeholder="0" class="layui-input" autocomplete="off" value="{{ $category->sort ?? 0 }}" style="width:150px;">
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label" for="status">状态<i class="layui-icon layui-icon-tips field-tips" data-tips="启用：前台可见并可按该分类筛选；禁用：前台不展示该分类"></i></label>
                <div class="layui-input-block">
                    <input type="checkbox" id="status" name="status" lay-skin="switch" lay-text="启用|禁用" {{ (!isset($category) || (int)($category->status ?? 1) === 1) ? 'checked' : '' }}>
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

        form.on('submit(save)', function (data) {
            data.field.status = data.field.status ? 1 : 0;

            var url = isEdit
                ? '/admin/cmspro/blogtool/categories/api/update/' + editId
                : '/admin/cmspro/blogtool/categories/api/store';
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
                            if (parent.blogtoolCategoryTableReload) {
                                parent.blogtoolCategoryTableReload();
                            }
                        });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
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
