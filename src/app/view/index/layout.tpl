<!doctype html>
<html lang="zh-CN" class="mdui-theme-auto scroll-line">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, shrink-to-fit=no"/>
    <meta name="renderer" content="webkit"/>
    <title id="title">{$title}</title>
    {include file="publicHeader.tpl"}
    <style id="style"></style>
</head>

<body class="bg layout3">

<mdui-layout>
    <mdui-navigation-drawer open class="navigation-drawer position-fixed" id="navigation-drawer" close-on-overlay-click close-on-esc>
        <div class="nav-brand">
            {if isset($brandLogo) && $brandLogo != ''}
                <img src="{$brandLogo}" alt="">
            {elseif isset($brandMark) && $brandMark != ''}
                <div class="brand-mark" aria-hidden="true">{$brandMark}</div>
            {/if}
            <span>{if isset($brandName)}{$brandName}{else}{$title}{/if}</span>
            {if isset($appVersion) && $appVersion != ''}
                <small>{$appVersion}</small>
            {/if}
            <button type="button" class="navigation-drawer-switch nav-collapse" aria-label="收起侧栏">
                <mdui-icon name="chevron_left"></mdui-icon>
            </button>
        </div>
        <mdui-list class="m-2">
            {include file="menuNav.tpl"}
        </mdui-list>
        <div class="nav-foot">
            <mdui-dropdown class="nav-user" placement="top-start">
                <button slot="trigger" type="button">
                    {if $user->avatar != ''}
                        <mdui-avatar src="{$user->avatar}"></mdui-avatar>
                    {else}
                        <mdui-avatar icon="account_circle"></mdui-avatar>
                    {/if}
                    <span>{$userDisplayName}</span>
                </button>
                <mdui-menu>
                    <mdui-menu-item disabled>
                        <div style="display:flex;flex-direction:column;gap:0.15rem;min-width:10rem;">
                            <span style="font-size:0.85rem;opacity:0.72;">{$userRole}</span>
                            <span style="font-size:0.8rem;opacity:0.6;">@{$user->username}</span>
                        </div>
                    </mdui-menu-item>
                    <mdui-divider></mdui-divider>
                    <mdui-menu-item icon="lock" data-pjax-item data-href="/login/pwd">修改密码</mdui-menu-item>
                    <mdui-menu-item icon="logout" href="/login/logout">退出登录</mdui-menu-item>
                </mdui-menu>
            </mdui-dropdown>
            <theme-switcher iconBtn="true"{if isset($defaultColor) && $defaultColor != ''} default-color="{$defaultColor}"{/if}></theme-switcher>
            <lang-switcher iconBtn="true"></lang-switcher>
        </div>
    </mdui-navigation-drawer>

    <button type="button" class="navigation-drawer-switch nav-reopen" aria-label="打开侧栏">
        <mdui-icon name="menu"></mdui-icon>
    </button>

    <mdui-layout-main class="layout-main">
        <div id="bodyContainer">
            <div id="container" class="container mt-0">

            </div>
        </div>
    </mdui-layout-main>
</mdui-layout>

{* 手机底部标签栏：侧栏里带 url 的一级页面，加一个打开侧栏的「更多」。选中态看侧栏的 active *}
<nav class="tab-bar" aria-label="主导航">
    {foreach $menuConfig as $node}
        {if isset($node.url)}
            <button type="button" data-pjax-item data-href="{$node.url}">
                <mdui-icon name="{if isset($node.icon)}{$node.icon}{/if}"></mdui-icon>{$node.title}
            </button>
        {/if}
    {/foreach}
    <button type="button" id="navigation-drawer-switch">
        <mdui-icon name="menu"></mdui-icon>更多
    </button>
</nav>
<style>
    {foreach $menuConfig as $node}
        {if isset($node.url)}
            body.layout3:has(#navigation-drawer [data-link="{$node.url}"][active]) .tab-bar [data-href="{$node.url}"] { font-weight: 600; color: rgb(var(--mdui-color-primary)); }
        {/if}
    {/foreach}
    /* 桌面抽屉是非模态，MDUI 只给了 z-index:1。封面、勾选框自己的 z-index 会盖住侧栏里的主题和语言菜单。 */
    @media (min-width: 840px) {
        #navigation-drawer { z-index: 200; }
    }
</style>

{if isset($__template_file) && $__template_file}
    <article id="page" hidden>
        {include file=$__template_file}
    </article>
{/if}
<script id="script"></script>
{include file="publicScript.tpl"}
</body>
</html>
