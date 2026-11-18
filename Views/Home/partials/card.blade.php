<a href="{{ $tool->is_internal ? blogtool_url($tool->slug) : $tool->external_url }}"
   class="tool-card"
   @if(!$tool->is_internal) target="_blank" rel="noopener noreferrer" @endif>
    <div class="tool-icon">
        <i class="{{ $tool->icon ?: 'fa fa-wrench' }}"></i>
    </div>
    <div class="tool-name">
        {{ $tool->name }}
        @if($tool->is_recommend)
        <span class="tool-badge-rec">常用</span>
        @endif
        @if(!$tool->is_internal)
        <span class="tool-badge-ext">外部</span>
        @endif
    </div>
    <div class="tool-desc">{{ $tool->description }}</div>
    <div class="tool-meta">
        @if($tool->category)
        <span>{{ $tool->category->name }}</span>
        @endif
        <span><i class="fa fa-hand-o-right"></i> {{ $tool->usage_count }} 次使用</span>
    </div>
</a>