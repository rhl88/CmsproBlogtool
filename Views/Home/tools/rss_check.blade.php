@extends('cmspro.blogtool::layouts.home')

@section('title', $tool->name . ' - ' . ($settings['channel_title'] ?? '博客工具'))

@section('content')
<div class="section-inner" style="padding:32px 0 40px;">
    <div class="tool-panel">
        <h1><i class="{{ $tool->icon ?: 'fa fa-rss' }}" style="color:#8b5cf6"></i> {{ $tool->name }}</h1>

        @if($tool->usage_hint)
        <div class="tool-hint">{{ $tool->usage_hint }}</div>
        @endif

        <div class="tool-form">
            <div class="form-item">
                <label for="rss_url">RSS 订阅地址</label>
                <input type="text" id="rss_url" name="rss_url" placeholder="如 https://yourblog.com/feed" autocomplete="off">
                <div class="field-error" id="err-rss_url" style="display:none;"></div>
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
(function () {
    var btn = document.getElementById('btnRun');
    var input = document.getElementById('rss_url');
    var errBox = document.getElementById('err-rss_url');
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
        var url = input.value.trim();
        if (!url) {
            showError('请填写 RSS 地址');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> 检测中…';
        resultBox.style.display = 'none';

        fetch('{{ blogtool_url('api') }}/{{ $tool->slug }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ rss_url: url })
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
                html += '<div style="font-size:14px;color:#1e293b;margin:14px 0 8px;">最新文章预览：</div>';
                items.forEach(function (item) {
                    html += '<div class="result-item">'
                        + '<div class="ri-title"><a href="' + esc(item.url) + '" target="_blank" rel="noopener noreferrer">' + esc(item.title) + '</a></div>'
                        + (item.published_at ? '<div class="ri-meta">发布于 ' + esc(item.published_at) + '</div>' : '')
                        + (item.summary ? '<div class="ri-summary">' + esc(item.summary) + '</div>' : '')
                        + '</div>';
                });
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