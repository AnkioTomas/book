<title id="title">笔记与高亮 - {$title}</title>
<style id="style">
    .annotation-toolbar { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
    .annotation-toolbar .search-box { flex:1 1 16rem; }
    /* 组件样式随脚本加载，就绪前不露出原生按钮 */
    mdui-chip-group:not(:defined) { visibility:hidden; }
    #annotationTable .card-view-item { cursor:default; padding:0; }
    .annotation-book { overflow:hidden; }
    .annotation-book-head { cursor:pointer; }
    .annotation-cover { width:48px; height:66px; border-radius:6px; overflow:hidden; flex:none; }
    .annotation-items { border-top:1px solid rgba(var(--mdui-color-outline),.14); }
    .annotation-item { padding:14px 16px; border-bottom:1px solid rgba(var(--mdui-color-outline),.1); }
    .annotation-item:last-child { border-bottom:0; }
    .annotation-mark { width:4px; align-self:stretch; border-radius:4px; flex:none; }
    .annotation-note { margin-top:8px; padding:8px 10px; border-radius:8px; white-space:pre-wrap; background:rgba(var(--mdui-color-tertiary),.1); }
    .annotation-meta { font-size:.75rem; color:rgb(var(--mdui-color-on-surface-variant)); }
    @media (max-width:600px) {
        .annotation-toolbar .search-box { flex-basis:100%; max-width:none; }
    }
</style>

<div id="container" class="container h-fit py-3">
    <div class="annotation-toolbar">
        <div class="search-box" role="search">
            <mdui-icon name="search"></mdui-icon>
            <input type="search" id="annotation-search" placeholder="搜索书籍、章节、高亮或笔记" aria-label="搜索书籍、章节、高亮或笔记">
        </div>
        <mdui-chip-group id="annotation-type" variant="segmented" aria-label="类型">
            <button type="button" value="">全部</button>
            <button type="button" value="highlight">高亮</button>
            <button type="button" value="note">笔记</button>
        </mdui-chip-group>
    </div>
    <div id="annotationTable" class="w-100"></div>
</div>

<script id="script" src="/static/js/annotations.js?v={$__v}"></script>
