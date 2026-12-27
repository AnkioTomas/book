<title id="title">书籍列表 - {$title}</title>
<style id="style">
    /* 自定义元素升级前隐藏对话框表单，避免进页 FOUC 闪一下整页表单 */
    mdui-dialog-form:not(:defined),
    meta-fill-picker:not(:defined),
    zlib-picker:not(:defined),
    drag-upload:not(:defined) {
        display: none !important;
    }
    mdui-chip-group:not(:defined) {
        visibility: hidden;
    }

    /* 宽弹窗：必须写在页面 style 里；组件内 style 打不穿 mdui 默认 560px */
    mdui-dialog.zlib-dialog::part(panel),
    mdui-dialog.meta-fill-dialog::part(panel) {
        width: min(960px, 96vw) !important;
        max-width: 960px !important;
        height: min(var(--80vh, 80vh), 720px) !important;
        max-height: var(--80vh, 80vh) !important;
    }
    mdui-dialog.zlib-dialog::part(body),
    mdui-dialog.meta-fill-dialog::part(body) {
        display: flex !important;
        flex-direction: column !important;
        min-height: 0 !important;
        overflow: hidden !important;
    }

    /* ---------- 页头 ---------- */
    .book-head {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 1.5rem;
    }
    .book-head .page-title {
        margin-right: auto;
    }
    .book-head .search-box {
        flex: 0 1 17.5rem;
        height: 2.5rem;
        padding: 0 1rem;
    }
    .book-add {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        height: 2.5rem;
        padding: 0 1.125rem 0 0.875rem;
        border: 0;
        border-radius: 9999px;
        font: inherit;
        font-size: 0.875rem;
        font-weight: 600;
        white-space: nowrap;
        color: rgb(var(--mdui-color-on-primary));
        background: rgb(var(--mdui-color-primary));
        cursor: pointer;
    }
    .book-add:hover {
        opacity: 0.86;
    }
    .book-add mdui-icon {
        font-size: 1.25rem;
    }

    /* ---------- 筛选行 ---------- */
    .book-bar {
        display: flex;
        align-items: center;
        gap: 0.5rem 1.375rem;
        margin-bottom: 1.5rem;
    }
    .book-chips {
        display: flex;
        flex: 1;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
        min-width: 0;
    }
    .book-chip,
    .book-quiet,
    .filter-panel button {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        height: 2rem;
        padding: 0;
        border: 0;
        font: inherit;
        font-size: 0.875rem;
        white-space: nowrap;
        color: rgb(var(--mdui-color-on-surface-variant));
        background: none;
        cursor: pointer;
    }
    .book-quiet:hover {
        color: rgb(var(--mdui-color-on-surface));
    }
    .book-quiet mdui-icon {
        font-size: 1.25rem;
    }
    .book-chip {
        max-width: 14rem;
        height: 1.75rem;
        padding: 0 0.5rem 0 0.75rem;
        border-radius: 9999px;
        font-size: 0.8125rem;
        color: rgb(var(--mdui-color-on-surface));
        background: rgb(var(--mdui-color-surface-container));
    }
    .book-chip:hover {
        background: rgb(var(--mdui-color-surface-container-highest));
    }
    .book-chip span {
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .book-chip mdui-icon {
        font-size: 1rem;
    }
    .book-tools {
        display: flex;
        align-items: center;
        gap: 1.125rem;
    }

    /* ---------- 筛选面板：桌面跟着按钮弹出，手机从底部升起 ---------- */
    .filter-panel {
        inset: var(--panel-top) var(--panel-right) auto auto;
        width: 22rem;
        max-height: min(36rem, 70vh);
        margin: 0;
        padding: 0.875rem;
        border: 0;
        border-radius: 1rem;
        box-sizing: border-box;
        overflow-y: auto;
        overscroll-behavior: contain;
        color: rgb(var(--mdui-color-on-surface));
        background: rgb(var(--mdui-color-surface-container-low));
        box-shadow: var(--mdui-elevation-level3);
    }
    .filter-panel .search-box {
        height: 2.5rem;
        padding: 0 0.875rem;
        background: rgb(var(--mdui-color-surface-container-high));
    }
    .filter-panel .search-box:focus-within {
        box-shadow: inset 0 0 0 2px rgb(var(--mdui-color-primary));
    }
    .filter-panel h3 {
        margin: 1rem 0.25rem 0.5rem;
        font-size: 0.8125rem;
        font-weight: 400;
        color: rgb(var(--mdui-color-on-surface-variant));
    }
    .filter-panel p {
        margin: 1.5rem 0;
        text-align: center;
        color: rgb(var(--mdui-color-on-surface-variant));
    }
    .filter-options {
        display: flex;
        flex-wrap: wrap;
        gap: 0.375rem;
    }
    .filter-options button {
        max-width: 100%;
        height: 1.875rem;
        padding: 0 0.75rem;
        border-radius: 9999px;
        font-size: 0.8125rem;
        color: inherit;
        background: rgb(var(--mdui-color-surface-container-high));
    }
    .filter-options button:hover {
        background: rgb(var(--mdui-color-surface-container-highest));
    }
    .filter-options button[aria-pressed="true"] {
        color: rgb(var(--mdui-color-on-primary));
        background: rgb(var(--mdui-color-primary));
    }
    .filter-options .filter-expand,
    .filter-options .filter-expand:hover {
        color: rgb(var(--mdui-color-primary));
        background: none;
    }
    .filter-options mdui-icon {
        font-size: 1rem;
    }

    /* ---------- 书 ---------- */
    #bookTable .card-view-selection-bar {
        display: none;
    }
    #bookTable .card-view-container {
        grid-template-columns: repeat(auto-fill, minmax(148px, 1fr));
        gap: 2.125rem 1.75rem;
        padding: 0;
    }
    #bookTable .card-view-item {
        border-radius: 4px;
        outline-offset: 6px;
    }
    #bookTable .card-view-item.selected {
        box-shadow: none;
    }
    .book-cover {
        position: relative;
        aspect-ratio: 5 / 7;
        border-radius: 3px 5px 5px 3px;
        overflow: hidden;
        background: rgb(var(--mdui-color-surface-container));
        box-shadow: 0 0 0 1px rgba(var(--mdui-color-outline), 0.12), 0 1px 2px rgba(20, 24, 34, 0.14), 0 6px 16px -6px rgba(20, 24, 34, 0.24);
        transition: transform 0.28s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 0.28s cubic-bezier(0.2, 0.8, 0.2, 1);
    }
    .book-cover img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    /* 书脊折痕：一道很淡的明暗，让平面图像一本书 */
    .book-cover::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(90deg, rgba(255, 255, 255, 0.16) 0, rgba(0, 0, 0, 0.1) 2.2%, rgba(255, 255, 255, 0.12) 3.6%, transparent 7%);
    }
    .card-view-item.selected .book-cover {
        box-shadow: 0 0 0 3px rgb(var(--mdui-color-surface)), 0 0 0 5px rgb(var(--mdui-color-primary));
    }
    .book-name {
        margin-top: 0.75rem;
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1.4;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .book-sub {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-top: 0.125rem;
        font-size: 0.78rem;
        color: rgb(var(--mdui-color-on-surface-variant));
    }
    .book-author {
        flex: 1;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .book-moon {
        display: inline-flex;
        flex: none;
        align-items: center;
        gap: 0.3rem;
        font-variant-numeric: tabular-nums;
    }
    .book-moon svg {
        width: 12px;
        height: 12px;
        overflow: visible;
    }

    /* 勾选框：真的 mdui-checkbox 透明铺满，圆圈由外层画 */
    #bookTable .card-checkbox,
    .book-actions {
        position: absolute;
        top: 8px;
        z-index: 2;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        opacity: 0;
        transition: opacity 0.15s, transform 0.28s cubic-bezier(0.2, 0.8, 0.2, 1);
    }
    #bookTable .card-checkbox {
        left: 8px;
        right: auto;
        pointer-events: auto;
    }
    #bookTable .card-checkbox::before {
        content: "";
        position: absolute;
        inset: 3px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: rgba(16, 18, 22, 0.28);
        box-shadow: inset 0 0 0 1.5px #fff, 0 0 3px rgba(0, 0, 0, 0.35);
    }
    #bookTable .selected .card-checkbox::before {
        content: "check";
        inset: 1px;
        font: 1.125rem/1 "Material Icons";
        color: rgb(var(--mdui-color-on-primary));
        background: rgb(var(--mdui-color-primary));
        box-shadow: none;
    }
    #bookTable .card-checkbox mdui-checkbox {
        width: 28px;
        height: 28px;
        opacity: 0;
    }
    .book-actions {
        right: 8px;
    }
    .book-actions button {
        display: grid;
        place-items: center;
        width: 28px;
        height: 28px;
        padding: 0;
        border: 0;
        border-radius: 50%;
        color: #fff;
        background: rgba(16, 18, 22, 0.62);
        cursor: pointer;
    }
    .book-actions mdui-icon {
        font-size: 1.125rem;
    }
    #bookTable .card-view-item:hover .card-checkbox,
    #bookTable .card-view-item:focus-within .card-checkbox,
    #bookTable .card-view-item.selected .card-checkbox,
    #bookTable .picking .card-checkbox,
    .card-view-item:hover .book-actions,
    .card-view-item:focus-within .book-actions {
        opacity: 1;
    }
    #bookTable .picking .book-actions {
        display: none;
    }
    @media (hover: hover) {
        .card-view-item:hover .book-cover,
        #bookTable .card-view-item:hover .card-checkbox,
        .card-view-item:hover .book-actions {
            transform: translateY(-5px);
        }
        .card-view-item:not(.selected):hover .book-cover {
            box-shadow: 0 0 0 1px rgba(var(--mdui-color-outline), 0.12), 0 2px 4px rgba(20, 24, 34, 0.14), 0 18px 32px -12px rgba(20, 24, 34, 0.4);
        }
    }
    /* 触屏：平时不放按钮，长按进入多选 */
    @media (hover: none) {
        #bookTable .card-view-item {
            user-select: none;
            -webkit-user-select: none;
            -webkit-touch-callout: none;
        }
        #bookTable .card-view-container:not(.picking) .card-checkbox,
        .book-actions {
            display: none;
        }
    }

    /* ---------- 列表视图 ---------- */
    #bookTable.list .card-view-container {
        display: block;
    }
    #bookTable.list .card-view-item {
        border-bottom: 1px solid rgba(var(--mdui-color-outline), 0.16);
        border-radius: 0;
    }
    #bookTable.list .card-content {
        display: grid;
        grid-template-columns: 44px minmax(0, 1.4fr) minmax(0, 1fr);
        align-items: center;
        column-gap: 1.125rem;
        padding: 0.75rem 0;
    }
    #bookTable.list .book-cover,
    #bookTable.list .card-view-item .card-checkbox,
    #bookTable.list .card-view-item .book-actions {
        transform: none;
    }
    #bookTable.list .book-name,
    #bookTable.list .book-sub {
        margin: 0;
        font-size: 0.875rem;
    }
    #bookTable.list .book-sub {
        padding-right: 2.75rem;
    }
    #bookTable.list .card-checkbox,
    #bookTable.list .book-actions {
        top: calc(50% - 14px);
    }
    #bookTable.list .book-actions {
        right: 0;
    }
    #bookTable.list .book-actions button {
        color: inherit;
        background: none;
    }

    /* ---------- 空结果、分页 ---------- */
    .book-empty {
        grid-column: 1 / -1;
        padding: 5.5rem 0;
        text-align: center;
        color: rgb(var(--mdui-color-on-surface-variant));
    }
    .book-empty b {
        display: block;
        margin-bottom: 0.25rem;
        font-size: 1rem;
        color: rgb(var(--mdui-color-on-surface));
    }
    .book-empty button {
        margin-top: 1rem;
        padding: 0.5rem 1rem;
        border: 0;
        font: inherit;
        font-weight: 600;
        color: rgb(var(--mdui-color-primary));
        background: none;
        cursor: pointer;
    }
    #bookTable .pg {
        justify-content: center;
        margin-top: 2.75rem;
    }
    #bookTable .pg-count {
        display: none;
    }
    #bookTable .pg-btn[aria-current="page"] {
        color: rgb(var(--mdui-color-on-primary));
        background: rgb(var(--mdui-color-primary));
    }

    /* ---------- 多选条：选中书才出现。里面有 mdui-dropdown，不能用 transform 做动画 ---------- */
    .book-dock {
        position: fixed;
        inset: auto 0 -4rem var(--layout3-nav, 0px);
        z-index: 40;
        display: flex;
        align-items: center;
        gap: 0.125rem;
        width: fit-content;
        height: 3.25rem;
        margin: 0 auto;
        padding: 0 0.5rem 0 1.25rem;
        border-radius: 9999px;
        font-size: 0.875rem;
        color: rgb(var(--mdui-color-inverse-on-surface));
        background: rgb(var(--mdui-color-inverse-surface));
        box-shadow: 0 16px 40px -10px rgba(0, 0, 0, 0.45);
        opacity: 0;
        visibility: hidden;
        transition: bottom 0.3s cubic-bezier(0.2, 0.8, 0.2, 1), opacity 0.2s, visibility 0.3s;
    }
    .book-dock.show {
        bottom: 1.75rem;
        opacity: 1;
        visibility: visible;
    }
    .book-dock b {
        margin-right: 0.75rem;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .book-dock button {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        height: 2.25rem;
        padding: 0 0.8rem;
        border: 0;
        border-radius: 9999px;
        font: inherit;
        white-space: nowrap;
        color: inherit;
        background: none;
        cursor: pointer;
    }
    .book-dock button:hover {
        background: rgba(128, 134, 148, 0.3);
    }
    .book-dock button mdui-icon {
        font-size: 1.25rem;
    }
    /* 只对一本书有意义的操作 */
    .book-dock:not(.single) .only-single {
        display: none;
    }

    .book-add:focus-visible,
    .book-chip:focus-visible,
    .book-quiet:focus-visible,
    .filter-panel button:focus-visible,
    .book-actions button:focus-visible,
    .book-empty button:focus-visible,
    .book-dock button:focus-visible,
    #bookTable .card-view-item:focus-visible,
    #bookTable .card-checkbox:focus-within {
        outline: 2px solid rgb(var(--mdui-color-primary));
    }

    /* 断点与侧栏收起一致 */
    @media (max-width: 839.98px) {
        .book-bar {
            flex-wrap: wrap;
        }
        #readTabs {
            flex: 1 1 100%;
            width: 100%;
            max-width: none;
        }
        .book-tools {
            margin-left: auto;
        }
        .book-dock {
            left: 0;
        }
        .book-dock.show {
            bottom: calc(4.75rem + env(safe-area-inset-bottom));
        }
        .filter-panel {
            inset: auto 0 0;
            width: 100%;
            max-width: none;
            max-height: min(36rem, calc(100dvh - 5.5rem - env(safe-area-inset-bottom)));
            padding-bottom: calc(1.25rem + env(safe-area-inset-bottom));
            border-radius: 1.25rem 1.25rem 0 0;
        }
        .filter-panel::backdrop {
            background: rgba(0, 0, 0, 0.4);
        }
        .filter-panel .search-box {
            height: 2.75rem;
        }
        .filter-options button {
            height: 2.25rem;
        }
    }
    @media (max-width: 600px) {
        .book-head {
            flex-wrap: wrap;
            margin-bottom: 0.75rem;
        }
        .book-head .search-box {
            flex-basis: 100%;
            order: 1;
            max-width: none;
            height: 2.75rem;
        }
        .book-add {
            width: 2.75rem;
            height: 2.75rem;
            padding: 0;
            justify-content: center;
        }
        .book-add span,
        .book-tools .book-label,
        .book-dock button span {
            display: none;
        }
        .book-bar {
            flex-wrap: wrap;
            justify-content: space-between;
            margin-bottom: 1rem;
        }
        .book-chips {
            flex-basis: 100%;
            order: 1;
        }
        .book-chips:empty {
            display: none;
        }
        .book-chip {
            height: 2.25rem;
        }
        .book-quiet {
            height: 2.5rem;
        }
        #bookTable .card-view-container {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1.375rem 0.875rem;
        }
        #bookTable .book-name {
            margin-top: 0.5rem;
            font-size: 0.8125rem;
        }
        /* 三列放不下两样，有进度就先看进度 */
        #bookTable:not(.list) .book-sub:has(.book-moon) .book-author {
            display: none;
        }
        #bookTable.list .book-name {
            margin-top: 0;
        }
        #bookTable.list .card-content {
            grid-template-columns: 44px minmax(0, 1fr);
            row-gap: 0.125rem;
        }
        #bookTable.list .book-cover {
            grid-row: span 2;
        }
        #bookTable.list .book-name {
            align-self: end;
        }
        #bookTable.list .book-sub {
            align-self: start;
            padding: 0;
        }
        .book-dock {
            padding-left: 1.125rem;
        }
        .book-dock button {
            height: 2.75rem;
            padding: 0 0.7rem;
        }
    }

    /* 自动完成下拉列表 */
    mdui-dropdown {
        --mdui-comp-dropdown-z-index: 2000;
    }
    
    mdui-dropdown mdui-list {
        max-height: 240px;
        overflow-y: auto;
        background: rgb(var(--mdui-color-surface-container));
        box-shadow: var(--mdui-elevation-level2);
        border-radius: 4px;
    }
    
    mdui-dropdown mdui-list-item {
        cursor: pointer;
    }
    
    /* —— 编辑书籍弹窗 —— */
    .book-edit-form {
        display: flex;
        flex-direction: column;
        gap: 1.15rem;
    }
    .book-edit-hero {
        display: flex;
        gap: 1rem;
        align-items: flex-start;
    }
    .book-edit-cover {
        flex: 0 0 6.75rem;
        width: 6.75rem;
        aspect-ratio: 2 / 3;
        height: auto;
        border-radius: 0.75rem;
        overflow: hidden;
        background: rgba(var(--mdui-color-surface-container-highest), 1);
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        align-self: flex-start;
    }
    .book-edit-cover img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center top;
        display: none;
    }
    .book-edit-cover.has-cover img {
        display: block;
    }
    .book-edit-cover-empty {
        color: rgba(var(--mdui-color-on-surface-variant), 0.7);
        font-size: 0.75rem;
        text-align: center;
        padding: 0.5rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.35rem;
    }
    .book-edit-cover.has-cover .book-edit-cover-empty {
        display: none;
    }
    .book-edit-main {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
    }
    /* end-icon 默认 40px 会撑出 filled 背景；压到跟清空按钮同量级 */
    .book-edit-form mdui-text-field mdui-button-icon[slot="end-icon"] {
        width: 2rem;
        height: 2rem;
        font-size: 1.25rem;
    }
    .book-edit-form mdui-text-field mdui-button-icon[slot="end-icon"]::part(button) {
        width: 2rem;
        height: 2rem;
    }
    .book-edit-rate {
        display: flex;
        align-items: center;
        gap: 0.25rem;
        margin-top: 0.25rem;
        min-height: 2.5rem;
    }
    .book-edit-rate-label {
        font-size: var(--mdui-typescale-body-small-size, 0.75rem);
        color: rgb(var(--mdui-color-on-surface-variant));
        margin-right: 0.35rem;
        flex-shrink: 0;
    }
    .book-edit-rate mdui-button-icon {
        color: rgb(var(--mdui-color-primary));
    }
    .book-edit-tags {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    .book-edit-tags-label {
        font-size: var(--mdui-typescale-body-small-size, 0.75rem);
        color: rgb(var(--mdui-color-on-surface-variant));
    }
    .book-edit-tag-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        min-height: 1.75rem;
    }
    .book-edit-tag-chips:empty::before {
        content: '暂无标签';
        font-size: 0.75rem;
        color: rgba(var(--mdui-color-on-surface-variant), 0.55);
    }
    @media (max-width: 600px) {
        .book-edit-hero {
            flex-direction: column;
            align-items: center;
        }
        .book-edit-cover {
            flex-basis: 7.5rem;
            width: 7.5rem;
        }
        .book-edit-main {
            width: 100%;
        }
    }
</style>

<div id="container" class="container py-3">
    <header class="book-head">
        <h1 class="page-title">书库<small id="bookCount"></small></h1>
        <div id="searchForm" class="search-box" role="search">
            <mdui-icon name="search"></mdui-icon>
            <input type="search" name="search" placeholder="搜索书名或作者" aria-label="搜索书名或作者">
        </div>
        <mdui-dropdown placement="bottom-end">
            <button slot="trigger" type="button" class="book-add" aria-label="添加书籍"><mdui-icon name="add"></mdui-icon><span>添加</span></button>
            <mdui-menu>
                <mdui-menu-item id="btnAdd" icon="upload_file--outlined">本地文件</mdui-menu-item>
                <mdui-menu-item id="btnZlib" icon="cloud_download--outlined">Z站搜书</mdui-menu-item>
                <mdui-menu-item id="btnSync" icon="sync">从 WebDAV 同步</mdui-menu-item>
            </mdui-menu>
        </mdui-dropdown>
    </header>

    <div class="book-bar">
        <mdui-chip-group id="readTabs" variant="segmented" value="" aria-label="阅读状态">
            <button type="button" value="">全部</button>
            <button type="button" value="reading">在读</button>
            <button type="button" value="new">未读</button>
            <button type="button" value="1">已读</button>
        </mdui-chip-group>
        <div class="book-chips" id="filterChips"></div>
        <div class="book-tools">
            <button type="button" class="book-quiet" id="btnFilter" popovertarget="filterPanel" aria-label="筛选"><mdui-icon name="filter_list"></mdui-icon><span class="book-label">筛选</span></button>
            <mdui-dropdown placement="bottom-end">
                <button slot="trigger" type="button" class="book-quiet" aria-label="排序"><mdui-icon name="swap_vert"></mdui-icon><span class="book-label" id="sortLabel"></span></button>
                <mdui-menu id="sortMenu"></mdui-menu>
            </mdui-dropdown>
            <button type="button" class="book-quiet" id="btnView"><mdui-icon></mdui-icon></button>
            <mdui-dropdown placement="bottom-end">
                <button slot="trigger" type="button" class="book-quiet" aria-label="整理全库"><mdui-icon name="more_horiz"></mdui-icon></button>
                <mdui-menu>
                    <mdui-menu-item id="btnFillAll" icon="playlist_add_check">AI 填充全部缺失</mdui-menu-item>
                    <mdui-menu-item id="btnCleanAllAuthors" icon="person_off--outlined">清理作者国籍前缀</mdui-menu-item>
                    <mdui-menu-item id="btnRemoveDuplicates" icon="content_copy">删除重复</mdui-menu-item>
                </mdui-menu>
            </mdui-dropdown>
        </div>
    </div>

    <div id="filterPanel" class="filter-panel" popover aria-label="筛选">
        <div class="search-box" role="search">
            <mdui-icon name="search"></mdui-icon>
            <input type="search" placeholder="找分类、系列、标签、作者" aria-label="找分类、系列、标签、作者">
        </div>
        <div id="filterGroups"></div>
    </div>

    <div id="bookTable"></div>

    <div id="bookDock" class="book-dock" role="toolbar" aria-label="批量操作">
        <b id="pickedCount" aria-live="polite"></b>
        <button type="button" id="btnPickAll" aria-label="全选本页"><mdui-icon name="select_all"></mdui-icon><span>全选本页</span></button>
        <button type="button" id="btnBatchSetCategory" aria-label="设置分类"><mdui-icon name="folder--outlined"></mdui-icon><span>分类</span></button>
        <button type="button" id="btnBatchMarkRead" aria-label="标记已读"><mdui-icon name="check"></mdui-icon><span>已读</span></button>
        <mdui-dropdown placement="top-end">
            <button slot="trigger" type="button" aria-label="更多批量操作"><mdui-icon name="more_horiz"></mdui-icon></button>
            <mdui-menu>
                <mdui-menu-item class="only-single" id="btnPickedEdit" icon="edit--outlined">编辑</mdui-menu-item>
                <mdui-menu-item class="only-single" id="btnPickedDownload" icon="download">下载</mdui-menu-item>
                <mdui-menu-item class="only-single" id="btnPickedSync" icon="sync">从文档元数据同步</mdui-menu-item>
                <mdui-divider class="only-single"></mdui-divider>
                <mdui-menu-item id="btnBatchEdit" icon="edit_note">批量编辑</mdui-menu-item>
                <mdui-menu-item id="btnBatchMarkUnread" icon="radio_button_unchecked">标记未读</mdui-menu-item>
                <mdui-menu-item id="btnBatchAiIdentify" icon="auto_awesome--outlined">AI 识别</mdui-menu-item>
                <mdui-menu-item id="btnBatchAiClassify" icon="label--outlined">AI 分类</mdui-menu-item>
                <mdui-menu-item id="btnBatchAiFillMissing" icon="playlist_add_check">AI 填充缺失</mdui-menu-item>
                <mdui-menu-item id="btnBatchScrape" icon="image--outlined">刮削封面</mdui-menu-item>
                <mdui-menu-item id="btnBatchCleanAuthors" icon="person_off--outlined">清理作者国籍前缀</mdui-menu-item>
                <mdui-menu-item id="btnOrganize" icon="folder_copy--outlined">整理源文件</mdui-menu-item>
                <mdui-divider></mdui-divider>
                <mdui-menu-item id="btnBatchDelete" icon="delete--outlined" style="--mdui-color-on-surface: var(--mdui-color-error); --mdui-color-on-surface-variant: var(--mdui-color-error)">删除</mdui-menu-item>
            </mdui-menu>
        </mdui-dropdown>
        <button type="button" id="btnPickNone" aria-label="取消选择"><mdui-icon name="close"></mdui-icon></button>
    </div>

    <!-- 编辑对话框 -->
    <mdui-dialog-form id="bookEditDialog" label="编辑书籍" saveName="保存" >
        <form id="bookEditForm" class="book-edit-form">
            <mdui-text-field type="hidden" name="id"></mdui-text-field>
            <!-- 实际提交字段，由 chip / 星级 UI 同步；视觉隐藏，保留 Form.js 读写 -->
            <mdui-text-field class="d-none" name="category" id="editCategory"></mdui-text-field>
            <mdui-text-field class="d-none" name="rate" id="editRate" type="number" min="0" max="5"></mdui-text-field>

            <div class="book-edit-hero">
                <div class="book-edit-cover" id="editCoverBox">
                    <img id="editCoverPreview" alt="封面预览" referrerpolicy="no-referrer">
                    <div class="book-edit-cover-empty">
                        <mdui-icon name="image"></mdui-icon>
                        无封面
                    </div>
                </div>
                <div class="book-edit-main">
                    <mdui-text-field
                            label="书名"
                            name="bookName"
                            id="bookName"
                            required
                    >
                        <mdui-button-icon
                                slot="end-icon"
                                icon="manage_search"
                                id="metaFillBtn"
                                title="元数据补全"
                        ></mdui-button-icon>
                    </mdui-text-field>
                    <mdui-text-field label="作者" name="author"></mdui-text-field>
                    <mdui-text-field label="封面 URL" name="coverUrl" id="editCoverUrl" clearable></mdui-text-field>
                    <div class="book-edit-rate" id="editRateStars" role="group" aria-label="评分">
                        <span class="book-edit-rate-label">评分</span>
                    </div>
                </div>
            </div>

            <mdui-text-field
                    label="简介"
                    name="description"
                    rows="3"
                    type="textarea"
            ></mdui-text-field>

            <div class="row col-space12">
                <div class="col-xs12 col-sm4">
                    <mdui-search-input
                            id="editFavorite"
                            name="favorite"
                            label="分类"
                            placeholder="可选择或输入新值"
                            search-uri="/index/book/searchFavorite"
                            min-length="0"
                            clearable
                    ></mdui-search-input>
                </div>
                <div class="col-xs12 col-sm5">
                    <mdui-dropdown id="seriesDropdown">
                        <mdui-text-field
                            slot="trigger"
                            id="editSeries"
                            label="系列名称"
                            name="series"
                            helper="可选择或输入新值"
                            clearable
                            icon="arrow_drop_down"
                            end-icon
                        ></mdui-text-field>
                        <mdui-list id="seriesList"></mdui-list>
                    </mdui-dropdown>
                </div>
                <div class="col-xs12 col-sm3">
                    <mdui-text-field
                            label="系列编号"
                            name="seriesNum"
                            type="number"
                            min="0"
                    ></mdui-text-field>
                </div>
            </div>

            <div class="book-edit-tags">
                <div class="book-edit-tags-label">标签</div>
                <div class="book-edit-tag-chips" id="editTagChips"></div>
                <mdui-text-field
                        id="editTagInput"
                        label="添加标签"
                        placeholder="回车添加"
                >
                    <mdui-button-icon
                            slot="end-icon"
                            icon="add"
                            id="editTagAddBtn"
                            title="添加"
                    ></mdui-button-icon>
                </mdui-text-field>
            </div>
        </form>
    </mdui-dialog-form>

    <meta-fill-picker id="metaFillPicker"></meta-fill-picker>
    <zlib-picker id="zlibPicker"></zlib-picker>

    <!-- 批量编辑对话框 -->
    <mdui-dialog-form id="batchEditDialog" label="批量编辑书籍">
        <form id="batchEditForm">
            <div class="mb-3">
                <mdui-text-field

                    label="批量设置作者"
                    name="author"
                    id="batchAuthor"
                    clearable
                    helper="将选中的所有书籍设置为该作者"
                ></mdui-text-field>
            </div>

            <div class="mb-3">
                <mdui-search-input
                    id="batchFavorite"
                    name="favorite"
                    label="批量设置分类"
                    placeholder="可选择已有分类或输入新分类"
                    search-uri="/index/book/searchFavorite"
                    min-length="0"
                    clearable
                    helper="将选中的所有书籍设置为该分类（单值）"
                ></mdui-search-input>
            </div>

            <div class="mb-3">
                <mdui-text-field

                    label="批量设置标签"
                    name="category"
                    id="batchCategory"
                    clearable
                    helper="多个标签用换行分隔，将覆盖原有标签"
                ></mdui-text-field>
            </div>

            <div class="mb-3">
                <mdui-text-field

                    label="批量设置系列"
                    name="series"
                    id="batchSeries"
                    clearable
                    helper="将选中的所有书籍设置为该系列"
                ></mdui-text-field>
            </div>

            <div class="body-small text-on-surface-variant">
                提示：只填写需要批量设置的字段，留空的字段不会被修改
            </div>
        </form>
    </mdui-dialog-form>

    <!-- 设置分类对话框（单本 / 批量共用） -->
    <mdui-dialog-form id="setCategoryDialog" label="设置分类" saveName="确定">
        <form id="setCategoryForm">
            <div class="body-medium mb-3" id="setCategoryTip"></div>
            <div class="mb-3">
                <mdui-search-input
                        id="setCategoryFavorite"
                        name="favorite"
                        label="分类"
                        placeholder="可选择已有分类或输入新分类"
                        search-uri="/index/book/searchFavorite"
                        min-length="0"
                        clearable
                ></mdui-search-input>
            </div>
            <div class="body-small text-on-surface-variant">
                提示：只修改分类，不影响标签；如需移除分类请点「清空分类」
            </div>
            <mdui-button class="mt-3" variant="tonal" id="btnClearCategory">清空分类</mdui-button>
        </form>
    </mdui-dialog-form>

    <drag-upload
        accept=".epub,.mobi,.azw,.azw3,.pdf,.txt,.cbz"
        hint="EPUB, MOBI, AZW, AZW3, PDF, TXT, CBZ"
    ></drag-upload>
</div>



<script id="script" src="/static/js/book.js?v={$__v}"></script>