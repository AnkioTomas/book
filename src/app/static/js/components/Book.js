/**
 * 书卡：封面、书名、作者、阅读进度
 * @file Book.js
 */

/**
 * 阅读进度画成月相：没读过不画，读一点是新月，读完是满月。
 * @param {number} percent 0–100
 * @param {boolean} read 是否有「已读」标签
 * @returns {string}
 */
function bookMoonHtml(percent, read) {
    if (!read && !percent) return '';
    var p = read ? 1 : percent / 100;
    var r = 5.4;
    // 明暗交界线是半个椭圆，横轴随进度从 r 缩到 0 再涨回 r
    var k = Math.abs(1 - 2 * p) * r;
    return '<span class="book-moon"><svg viewBox="-6 -6 12 12" aria-hidden="true">'
        + '<circle r="' + r + '" fill="none" stroke="currentColor" stroke-opacity=".45"/>'
        + '<path fill="currentColor" d="M0 ' + -r + 'A' + r + ' ' + r + ' 0 0 1 0 ' + r
        + 'A' + k + ' ' + r + ' 0 0 ' + (p < 0.5 ? 0 : 1) + ' 0 ' + -r + '"/></svg>'
        + (read ? '已读' : Math.round(percent) + '%') + '</span>';
}

/**
 * 封面优先级由服务端 /webdav 决定（本地缓存 → WebDAV → coverUrl → 默认封面）；
 * 带上 update_at 作版本号，封面更新后才不会命中浏览器旧缓存。
 * @param {Object} row 书籍行
 * @returns {string}
 */
function bookCardHtml(row) {
    var name = $.escapeHtml(row.bookName || '未命名书籍');
    var author = $.escapeHtml(row.author || '未知作者');
    return '<div class="book-cover"><img loading="lazy" draggable="false" alt="" src="/webdav/'
        + encodeURIComponent(row.filename) + '?v=' + row.update_at + '"></div>'
        + '<div class="book-actions"><button type="button" aria-label="《' + name + '》的更多操作">'
        + '<mdui-icon name="more_horiz"></mdui-icon></button></div>'
        + '<div class="book-name" title="' + name + '">' + name + '</div>'
        + '<div class="book-sub"><span class="book-author" title="' + author + '">' + author + '</span>'
        + bookMoonHtml(row.progressPercent, row.hasReadTag) + '</div>';
}
