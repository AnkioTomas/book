<title id="title">仪表盘 - {$title}</title>
<style id="style">
    .page-title.dash-title {
        margin: 0 0 1.25rem;
    }
    .resume {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr) auto;
        gap: 1.125rem 1.375rem;
        align-items: center;
        margin-bottom: 2rem;
        padding: 1.125rem 1.25rem;
        border-radius: 1rem;
        background: rgb(var(--mdui-color-surface-container-low));
    }
    .resume-cover,
    .recent-cover {
        display: block;
        overflow: hidden;
        background: rgb(var(--mdui-color-surface-container));
        box-shadow: 0 0 0 1px rgba(var(--mdui-color-outline), 0.12), 0 1px 2px rgba(20, 24, 34, 0.12);
    }
    .resume-cover {
        width: 5.5rem;
        aspect-ratio: 5 / 7;
        border-radius: 3px 6px 6px 3px;
    }
    .resume-cover image-loader,
    .recent-cover image-loader {
        width: 100%;
        height: 100%;
    }
    .resume-body,
    .recent-body {
        min-width: 0;
    }
    .resume-name {
        font-size: 1.25rem;
        font-weight: 700;
        line-height: 1.3;
    }
    .resume-author,
    .recent-author,
    .dash-empty {
        color: rgb(var(--mdui-color-on-surface-variant));
    }
    .resume-author,
    .recent-author {
        margin-top: 0.4rem;
        font-size: 0.875rem;
    }
    .resume-name,
    .resume-author,
    .recent-name,
    .recent-author {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .resume-meta,
    .recent-meta {
        display: flex;
        align-items: center;
        gap: 0.625rem;
        margin-top: 1rem;
    }
    .progress-track {
        flex: 1;
        max-width: 16rem;
        height: 4px;
        border-radius: 99px;
        background: rgba(var(--mdui-color-outline), 0.22);
        overflow: hidden;
    }
    .progress-bar {
        height: 100%;
        border-radius: 99px;
        background: rgb(var(--mdui-color-primary));
    }
    .resume-percent,
    .recent-percent {
        flex: none;
        font-size: 0.75rem;
        font-variant-numeric: tabular-nums;
        color: rgb(var(--mdui-color-on-surface-variant));
    }
    .resume-go {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        height: 2.5rem;
        padding: 0 1rem 0 0.8rem;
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
    .resume-go:hover {
        opacity: 0.86;
    }
    .resume-go mdui-icon {
        font-size: 1.2rem;
    }
    .recent-head {
        margin: 0 0 0.75rem;
        font-size: 0.95rem;
        font-weight: 700;
    }
    .recent-item {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        gap: 0.75rem;
        align-items: center;
        width: 100%;
        padding: 0.85rem 0.15rem;
        border: 0;
        border-bottom: 1px solid rgba(var(--mdui-color-outline), 0.14);
        font: inherit;
        text-align: left;
        color: inherit;
        background: none;
        cursor: pointer;
    }
    .recent-item:hover .recent-name {
        color: rgb(var(--mdui-color-primary));
    }
    .recent-cover {
        width: 2.75rem;
        aspect-ratio: 5 / 7;
        border-radius: 2px 4px 4px 2px;
    }
    .recent-name,
    .recent-author,
    .recent-meta {
        display: block;
    }
    .recent-name {
        font-size: 0.9375rem;
        font-weight: 600;
    }
    .recent-meta {
        display: flex;
        margin-top: 0.55rem;
    }
    .recent-meta .progress-track {
        max-width: 9rem;
    }
    .dash-empty {
        padding: 0.75rem 0;
        font-size: 0.875rem;
    }
    .resume-go:focus-visible,
    .recent-item:focus-visible {
        outline: 2px solid rgb(var(--mdui-color-primary));
        outline-offset: 2px;
    }
    @media (max-width: 839.98px) {
        .resume {
            grid-template-columns: auto minmax(0, 1fr);
        }
        .resume-go {
            grid-column: 1 / -1;
            width: 100%;
        }
        .resume-name {
            font-size: 1.125rem;
        }
    }
</style>

<div id="container" class="container h-fit py-3">
    <h1 class="page-title dash-title">继续阅读</h1>

    {if $currentReading}
    <div class="resume">
        <image-loader src="{$currentReading.coverUrl}" class="resume-cover"></image-loader>
        <div class="resume-body">
            <div class="resume-name" title="{$currentReading.bookName}">{$currentReading.bookName}</div>
            <div class="resume-author" title="{$currentReading.author}">{$currentReading.author}</div>
            <div class="resume-meta">
                <div class="progress-track"><div class="progress-bar" style="width:{$currentReading.percentValue}%;"></div></div>
                <div class="resume-percent">{$currentReading.percentLabel}%</div>
            </div>
        </div>
        <button type="button" class="resume-go js-resume-reading" data-file="{$currentReading.filename}" data-title="{$currentReading.bookName}">
            <mdui-icon name="menu_book"></mdui-icon>继续阅读
        </button>
    </div>
    {else}
    <div class="dash-empty">还没有阅读记录</div>
    {/if}

    <h2 class="recent-head">最近阅读</h2>
    {if $recentlyReadBooks}
        {foreach $recentlyReadBooks as $book}
        <button type="button" class="recent-item js-resume-reading" data-file="{$book.filename}" data-title="{$book.bookName}">
            <image-loader src="{$book.coverUrl}" class="recent-cover"></image-loader>
            <span class="recent-body">
                <span class="recent-name" title="{$book.bookName}">{$book.bookName}</span>
                <span class="recent-author" title="{$book.author}">{$book.author}</span>
                <span class="recent-meta">
                    <span class="progress-track"><span class="progress-bar" style="width:{$book.percentValue}%;"></span></span>
                    <span class="recent-percent">{$book.percentLabel}%</span>
                </span>
            </span>
        </button>
        {/foreach}
    {else}
    <div class="dash-empty">没有更早的阅读记录</div>
    {/if}
</div>

<script id="script" src="/static/js/dashboard.js?v={$__v}"></script>
