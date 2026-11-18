<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>工具使用记录</title>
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
                    <label class="layui-form-label">关键词</label>
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="目标地址 / 结果 / IP" class="layui-input" autocomplete="off">
                    </div>
                </div>
                <div class="layui-form-item layui-inline">
                    <label class="layui-form-label">结果</label>
                    <div class="layui-input-inline">
                        <select name="is_success">
                            <option value="">全部</option>
                            <option value="1">成功</option>
                            <option value="0">失败</option>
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
                    <button type="button" class="layui-btn layui-btn-danger layui-btn-sm" onclick="clearLogs()">
                        <i class="layui-icon layui-icon-delete"></i> 清空日志
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="logTable" lay-filter="logTable"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="operationTpl">
        <button class="layui-btn layui-btn-danger layui-btn-xs" lay-event="del">
            <i class="layui-icon layui-icon-delete"></i> 删除
        </button>
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="resultTpl">
        {{# if(d.is_success === 1){ }}
        <span class="layui-badge layui-bg-green">成功</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-red">失败</span>
        {{# } }}
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="toolTpl">
        {{# if(d.tool){ }}
        {{ d.tool.name }}
        {{# } else { }}
        <span style="color:#cbd5e1;">已删除</span>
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
        { field: 'tool_id', title: '工具', width: 130, templet: '#toolTpl' },
        { field: 'target', title: '检测目标', minWidth: 220 },
        { field: 'result', title: '结果摘要', minWidth: 220 },
        { field: 'is_success', title: '结果', width: 80, align: 'center', templet: '#resultTpl' },
        { field: 'ip', title: '来源 IP', width: 130 },
        { field: 'create_time', title: '时间', width: 165 },
        { title: '操作', width: 100, align: 'center', toolbar: '#operationTpl', fixed: 'right' }
    ]];

    table.render({
        elem: '#logTable',
        url: '/admin/cmspro/blogtool/logs/api/list',
        method: 'get',
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 20,
            limits: [20, 50, 100]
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
        table.reload('logTable', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('tool(logTable)', function (obj) {
        if (obj.event === 'del') {
            layer.confirm('确认删除该条日志？', {
                title: '删除确认', shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1
            }, function (index) {
                $.ajax({
                    url: '/admin/cmspro/blogtool/logs/api/destroy/' + obj.data.id,
                    type: 'DELETE',
                    success: function (res) {
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 });
                            table.reload('logTable');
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

    // 清空全部日志
    window.clearLogs = function () {
        layer.confirm('确认清空全部使用日志？该操作不可恢复。', {
            title: '清空确认', shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1
        }, function (index) {
            $.ajax({
                url: '/admin/cmspro/blogtool/logs/api/clear',
                type: 'POST',
                success: function (res) {
                    if (res.code === 0) {
                        layer.msg('已清空', { icon: 1, time: 1000 });
                        table.reload('logTable', { page: { curr: 1 } });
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
    };
});
</script>
</body>
</html>