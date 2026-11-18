<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>工具管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    {{-- 搜索条件卡 --}}
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="searchForm">
                <div class="layui-form-item layui-inline">
                    <label class="layui-form-label">关键词</label>
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="工具名称或别名" class="layui-input" autocomplete="off">
                    </div>
                </div>
                <div class="layui-form-item layui-inline">
                    <label class="layui-form-label">状态</label>
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部</option>
                            <option value="1">上线</option>
                            <option value="0">下线</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item layui-inline">
                    <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="search">
                        <i class="layui-icon layui-icon-search"></i> 搜索
                    </button>
                    <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">
                        <i class="layui-icon layui-icon-refresh"></i> 重置
                    </button>
                </div>
                <div class="layui-form-item layui-inline" style="float:right;">
                    <button type="button" class="layui-btn layui-btn-sm" onclick="openForm()">
                        <i class="layui-icon layui-icon-add-1"></i> 添加工具
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- 表格卡 --}}
    <div class="layui-card">
        <div class="layui-card-body">
            <table id="toolTable" lay-filter="toolTable"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="operationTpl">
        <button class="layui-btn layui-btn-normal layui-btn-xs" lay-event="edit">
            <i class="layui-icon layui-icon-edit"></i> 编辑
        </button>
        <button class="layui-btn layui-btn-warm layui-btn-xs" lay-event="toggle">
            <i class="layui-icon layui-icon-upload"></i> 上下线
        </button>
        <button class="layui-btn layui-btn-danger layui-btn-xs" lay-event="del">
            <i class="layui-icon layui-icon-delete"></i> 删除
        </button>
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="statusTpl">
        {{# if(d.status === 1){ }}
        <span class="layui-badge layui-bg-green">上线</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-gray">下线</span>
        {{# } }}
    </script>
    @endverbatim

    {{-- 工具形态列：站内/外部 --}}
    @verbatim
    <script type="text/html" id="typeTpl">
        {{# if(d.tool_key){ }}
        <span class="layui-badge layui-bg-blue">站内</span>
        {{# } else if(d.external_url){ }}
        <span class="layui-badge layui-bg-cyan">外部</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-gray">未配置</span>
        {{# } }}
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="catTpl">
        {{# if(d.category){ }}
        {{ d.category.name }}
        {{# } else { }}
        <span style="color:#cbd5e1;">未分类</span>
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
        { field: 'name', title: '工具名称', minWidth: 150 },
        { field: 'slug', title: '别名', width: 150 },
        { field: 'tool_key', title: '形态', width: 90, align: 'center', templet: '#typeTpl' },
        { field: 'category_id', title: '分类', width: 120, templet: '#catTpl' },
        { field: 'usage_count', title: '使用次数', width: 100, sort: true },
        { field: 'is_recommend', title: '推荐', width: 80, align: 'center', templet: function (d) {
            return d.is_recommend === 1 ? '<span class="layui-badge layui-bg-orange">推荐</span>' : '<span style="color:#cbd5e1;">-</span>';
        } },
        { field: 'status', title: '状态', width: 80, align: 'center', templet: '#statusTpl' },
        { title: '操作', width: 250, align: 'center', toolbar: '#operationTpl', fixed: 'right' }
    ]];

    table.render({
        elem: '#toolTable',
        url: '/admin/cmspro/blogtool/tools/api/list',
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
        table.reload('toolTable', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('tool(toolTable)', function (obj) {
        var data = obj.data;
        if (obj.event === 'edit') {
            openForm(data.id);
        } else if (obj.event === 'toggle') {
            var next = data.status === 1 ? 0 : 1;
            var label = next === 1 ? '上线' : '下线';
            layer.confirm('确认将工具「' + data.name + '」' + label + '？', {
                title: '状态确认', shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1
            }, function (index) {
                $.ajax({
                    url: '/admin/cmspro/blogtool/tools/api/status/' + data.id,
                    type: 'POST',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ status: next }),
                    success: function (res) {
                        if (res.code === 0) {
                            layer.msg('操作成功', { icon: 1, time: 1000 });
                            table.reload('toolTable');
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function (xhr) {
                        layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '请求失败', { icon: 2, time: 1500 });
                    }
                });
                layer.close(index);
            });
        } else if (obj.event === 'del') {
            layer.confirm('确认删除工具「' + data.name + '」？', {
                title: '删除确认', shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1
            }, function (index) {
                $.ajax({
                    url: '/admin/cmspro/blogtool/tools/api/destroy/' + data.id,
                    type: 'DELETE',
                    success: function (res) {
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 });
                            table.reload('toolTable');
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
        var title = id ? '编辑工具' : '添加工具';
        var url = '/admin/cmspro/blogtool/tools/form' + (id ? '?id=' + id : '');
        layer.open({
            type: 2,
            title: title,
            area: ['720px', '680px'],
            shade: [0.5, '#000'],
            shadeClose: 0,
            closeBtn: 1,
            content: url
        });
    }

    window.blogtoolToolTableReload = function () {
        table.reload('toolTable');
    };
    window.openForm = openForm;
});
</script>
</body>
</html>