<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>工具分类</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="searchForm">
                <div class="layui-form-item layui-inline">
                    <label class="layui-form-label">名称</label>
                    <div class="layui-input-inline">
                        <input type="text" name="name" placeholder="分类名称" class="layui-input" autocomplete="off">
                    </div>
                </div>
                <div class="layui-form-item layui-inline">
                    <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="search">
                        <i class="layui-icon layui-icon-search"></i> 搜索
                    </button>
                </div>
                <div class="layui-form-item layui-inline" style="float:right;">
                    <button type="button" class="layui-btn layui-btn-sm" onclick="openForm()">
                        <i class="layui-icon layui-icon-add-1"></i> 添加分类
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="categoryTable" lay-filter="categoryTable"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="operationTpl">
        <button class="layui-btn layui-btn-normal layui-btn-xs" lay-event="edit">
            <i class="layui-icon layui-icon-edit"></i> 编辑
        </button>
        <button class="layui-btn layui-btn-danger layui-btn-xs" lay-event="del">
            <i class="layui-icon layui-icon-delete"></i> 删除
        </button>
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="statusTpl">
        {{# if(d.status === 1){ }}
        <span class="layui-badge layui-bg-green">启用</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-gray">禁用</span>
        {{# } }}
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="iconTpl">
        {{# if(d.icon){ }}
        <i class="{{ d.icon }}"></i>
        {{# } else { }}
        <span style="color:#cbd5e1;">-</span>
        {{# } }}
    </script>
    @endverbatim
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function () {
    var table = layui.table, form = layui.form, layer = layui.layer, $ = layui.jquery;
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

    var cols = [[
        { field: 'id', title: 'ID', width: 70, sort: true },
        { field: 'name', title: '分类名称', minWidth: 140 },
        { field: 'slug', title: '别名', width: 130 },
        { field: 'icon', title: '图标', width: 80, align: 'center', templet: '#iconTpl' },
        { field: 'sort', title: '排序', width: 80, sort: true },
        { field: 'status', title: '状态', width: 90, align: 'center', templet: '#statusTpl' },
        { title: '操作', width: 180, align: 'center', toolbar: '#operationTpl', fixed: 'right' }
    ]];

    table.render({
        elem: '#categoryTable',
        url: '/admin/cmspro/blogtool/categories/api/list',
        method: 'get',
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 15,
            limits: [15, 30, 50, 100]
        },
        cols: cols,
        skin: false,
        parseData: function (res) {
            return {
                code: res.code,
                msg: res.message,
                count: res.data.pagination.total,
                data: res.data.items
            };
        },
        request: { pageName: 'page', limitName: 'per_page' }
    });

    form.on('submit(search)', function (data) {
        table.reload('categoryTable', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('tool(categoryTable)', function (obj) {
        var data = obj.data;
        if (obj.event === 'edit') {
            openForm(data.id);
        } else if (obj.event === 'del') {
            layer.confirm('确认删除分类「' + data.name + '」？', {
                title: '删除确认', shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1
            }, function (index) {
                $.ajax({
                    url: '/admin/cmspro/blogtool/categories/api/destroy/' + data.id,
                    type: 'DELETE',
                    success: function (res) {
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 });
                            table.reload('categoryTable');
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function (xhr) {
                        layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '请求失败', { icon: 2, time: 1500 });
                    }
                });
                layer.close(index);
            });
        }
    });

    function openForm(id) {
        var title = id ? '编辑分类' : '新增分类';
        var url = '/admin/cmspro/blogtool/categories/form' + (id ? '?id=' + id : '');
        layer.open({
            type: 2,
            title: title,
            area: ['560px', '500px'],
            shade: [0.5, '#000'],
            shadeClose: 0,
            closeBtn: 1,
            content: url
        });
    }

    window.blogtoolCategoryTableReload = function () {
        table.reload('categoryTable');
    };
    window.openForm = openForm;
});
</script>
</body>
</html>