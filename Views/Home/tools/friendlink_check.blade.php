@extends('cmspro.blogtool::layouts.home')

@section('title', $tool->name . ' - ' . ($settings['channel_title'] ?? '博客工具'))

@section('content')
<div class="section-inner" style="padding:32px 0 40px;">
    <div class="tool-panel">
        <h1><i class="{{ $tool->icon ?: 'fa fa-link' }}" style="color:#8b5cf6"></i> {{ $tool->name }}</h1>

        @if($tool->usage_hint)
        <div class="tool-hint">{{ $tool->usage_hint }}</div>
        @endif

        <div class="tool-form">
            <div class="form-item">
                <label for="target">友链页地址</label>
                <input type="text" id="target" name="target" placeholder="如 https://yourblog.com/links" autocomplete="off">
                <div class="field-error" id="err-target" style="display:none;"></div>
            </div>

            <button type="button" class="tool-btn" id="btnRun">
                <i class="fa fa-check-circle"></i> 开始检测
            </button>
        </div>

        <div id="toolResult" style="display:none;"></div>

        <a href="{{ blogtool_url('') }}" class="tool-back">
            <i class="fa fa-angle-left"></i> 返回工具列表
        </a>
    </div>
</div>
@endsection

@section('tool_script')
<script>
layui = window.layui || {};
(function () {
    var btn = document.getElementById('btnRun');
    var input = document.getElementById('target');
    var errBox = document.getElementById('err-target');
    var resultBox = document.getElementById('toolResult');
    var token = '{{ csrf_token() }}';

    function esc(s) {
        var div = document.createElement('div');
        div.textContent = s == null ? '' : String(s);
        return div.innerHTML;
    }

    function showError(msg) {
        errBox.textContent = msg;
        errBox.style.display = 'block';
    }

    function hideError() {
        errBox.style.display = 'none';
        errBox.textContent = '';
    }

    btn.addEventListener('click', function () {
        hideError();
        var target = input.value.trim();
        if (!target) {
            showError('请填写要检测的友链页地址');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> 检测中，最多约 30 秒…';
        resultBox.style.display = 'none';

        fetch('{{ blogtool_url('api') }}/{{ $tool->slug }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ target: target })
        }).then(function (res) { return res.json(); }).then(function (res) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-check-circle"></i> 开始检测';

            if (res.code !== 0) {
                showError(res.message || '检测失败');
                return;
            }

            var d = res.data || {};
            var details = d.details || {};
            var items = details.items || [];

            var html = '<div class="result-summary ' + (d.success ? 'ok' : 'fail') + '">' + esc(d.message) + '</div>';

            if (items.length > 0) {
                html += '<table class="result-table"><thead><tr>'
                    + '<th style="width:60px;">状态</th><th>链接</th><th style="width:90px;">响应码</th>'
                    + '</tr></thead><tbody>';
                items.forEach(function (item) {
                    html += '<tr>'
                        + '<td class="' + (item.ok ? 'ok' : 'bad') + '">' + (item.ok ? '正常' : '异常') + '</td>'
                        + '<td><a href="' + esc(item.url) + '" target="_blank" rel="noopener noreferrer" style="color:#8b5cf6;">' + esc(item.url) + '</a></td>'
                        + '<td>' + esc(item.status) + '</td>'
                        + '</tr>';
                });
                html += '</tbody></table>';
            }

            resultBox.innerHTML = html;
            resultBox.style.display = 'block';
        }).catch(function () {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-check-circle"></i> 开始检测';
            showError('网络请求失败，请稍后重试');
        });
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { btn.click(); }
    });
})();
</script>
@endsection