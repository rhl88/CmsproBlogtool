@extends('cmspro.blogtool::layouts.home')

@section('title', $tool->name . ' - ' . ($settings['channel_title'] ?? '博客工具'))

@section('tool_head')
<style>
    .md-wrap { display: flex; gap: 14px; align-items: stretch; }
    .md-wrap textarea {
        width: 100%;
        min-height: 420px;
        padding: 12px;
        border: 1px solid var(--border);
        border-radius: 6px;
        font-family: Consolas, Monaco, 'Courier New', monospace;
        font-size: 13px;
        line-height: 1.7;
        resize: vertical;
        box-sizing: border-box;
    }
    .md-preview {
        width: 100%;
        min-height: 420px;
        padding: 12px 16px;
        border: 1px solid var(--border);
        border-radius: 6px;
        background: #fafafa;
        font-size: 14px;
        line-height: 1.8;
        overflow: auto;
        box-sizing: border-box;
    }
    .md-preview h1, .md-preview h2, .md-preview h3 { margin: 14px 0 8px; color: #1e293b; }
    .md-preview p { margin: 8px 0; color: #475569; }
    .md-preview code {
        background: #eef2f7;
        padding: 2px 6px;
        border-radius: 4px;
        font-family: Consolas, Monaco, monospace;
        font-size: 13px;
        color: #b91c1c;
    }
    .md-preview pre {
        background: #1e293b;
        color: #e2e8f0;
        padding: 12px;
        border-radius: 6px;
        overflow: auto;
        font-size: 13px;
    }
    .md-preview pre code { background: none; color: inherit; padding: 0; }
    .md-preview blockquote {
        border-left: 3px solid #8b5cf6;
        margin: 8px 0;
        padding: 4px 14px;
        color: #64748b;
        background: #f5f3ff;
    }
    .md-preview ul, .md-preview ol { padding-left: 22px; color: #475569; }
    @media (max-width: 768px) {
        .md-wrap { flex-direction: column; }
    }
</style>
@endsection

@section('content')
<div class="section-inner" style="padding:32px 0 40px;">
    <div class="tool-panel">
        <h1><i class="{{ $tool->icon ?: 'fa fa-file-text-o' }}" style="color:#8b5cf6"></i> {{ $tool->name }}</h1>

        @if($tool->usage_hint)
        <div class="tool-hint">{{ $tool->usage_hint }}</div>
        @endif

        <div class="md-wrap">
            <textarea id="mdInput" placeholder="# 在这里输入 Markdown&#10;&#10;支持 **加粗**、`行内代码`、代码块、引用与列表。"></textarea>
            <div class="md-preview" id="mdPreview"></div>
        </div>

        <div style="margin-top:14px;font-size:13px;color:#94a3b8;">
            <i class="fa fa-shield"></i> 所有内容仅在浏览器本地渲染，不会上传到服务器。
        </div>

        <a href="{{ blogtool_url('') }}" class="tool-back">
            <i class="fa fa-angle-left"></i> 返回工具列表
        </a>
    </div>
</div>
@endsection

@section('tool_script')
<script>
/**
 * 极简 Markdown 渲染（纯本地，无依赖）
 * 支持：标题、加粗/斜体/行内代码、代码块、引用、无序/有序列表、链接与段落
 * 输出前先做 HTML 转义，不存在注入风险。
 */
(function () {
    var input = document.getElementById('mdInput');
    var preview = document.getElementById('mdPreview');

    function esc(s) {
        return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function inline(s) {
        return s
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
            .replace(/\*([^*]+)\*/g, '<em>$1</em>')
            .replace(/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer" style="color:#8b5cf6;">$1</a>');
    }

    function render(src) {
        var lines = esc(src).split('\n');
        var html = [];
        var inCode = false, codeBuf = [];
        var listMode = null; // 'ul' | 'ol'

        function closeList() {
            if (listMode) { html.push('</' + listMode + '>'); listMode = null; }
        }

        for (var i = 0; i < lines.length; i++) {
            var line = lines[i];

            // 代码块围栏
            if (/^```/.test(line)) {
                if (inCode) {
                    html.push('<pre><code>' + codeBuf.join('\n') + '</code></pre>');
                    codeBuf = [];
                    inCode = false;
                } else {
                    closeList();
                    inCode = true;
                }
                continue;
            }
            if (inCode) { codeBuf.push(line); continue; }

            var m;
            if ((m = line.match(/^(#{1,3})\s+(.*)$/))) {
                closeList();
                html.push('<h' + m[1].length + '>' + inline(m[2]) + '</h' + m[1].length + '>');
            } else if ((m = line.match(/^&gt;\s?(.*)$/))) {
                closeList();
                html.push('<blockquote>' + inline(m[1]) + '</blockquote>');
            } else if ((m = line.match(/^\s*[-*]\s+(.*)$/))) {
                if (listMode !== 'ul') { closeList(); html.push('<ul>'); listMode = 'ul'; }
                html.push('<li>' + inline(m[1]) + '</li>');
            } else if ((m = line.match(/^\s*\d+\.\s+(.*)$/))) {
                if (listMode !== 'ol') { closeList(); html.push('<ol>'); listMode = 'ol'; }
                html.push('<li>' + inline(m[1]) + '</li>');
            } else if (line.trim() === '') {
                closeList();
            } else {
                closeList();
                html.push('<p>' + inline(line) + '</p>');
            }
        }
        if (inCode) { html.push('<pre><code>' + codeBuf.join('\n') + '</code></pre>'); }
        closeList();

        preview.innerHTML = html.join('');
    }

    input.addEventListener('input', function () { render(input.value); });

    // 初始示例内容
    input.value = '# 你好，Markdown\n\n这是一个**纯本地**的 Markdown 编辑器。\n\n- 支持 *斜体* 与 `行内代码`\n- 支持[链接](https://blog123.cn)\n\n```js\nconsole.log("hello blog123");\n```\n\n> 写作愉快！';
    render(input.value);
})();
</script>
@endsection