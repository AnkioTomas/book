/**
 * 书籍列表页面交互逻辑
 * @file book.js
 */

window.pageLoadFiles = [
    'Toaster',
    'CardView',
    'ChipGroup',
    'Form',
    'SearchInput',
    "FileUploader",
    "DialogForm",
    'Layer',
    '/js/components/Book.js',
    '/js/components/MetaFillPicker.js',
    '/js/components/ZlibPicker.js',
    'ContextMenu',
    'DragUpload'
];

window.pageOnLoad = function () {

    var BOOK_EXTENSIONS = ['.epub', '.mobi', '.azw', '.azw3', '.pdf', '.txt', '.cbz'];

    var cardView = null;
    var filterOptions = null;
    var expandedFilters = {};
    // 筛选面板的分组：key 是地址栏和接口的参数名，source 是 filters 接口的字段名
    var FILTERS = [
        { key: 'favorite', title: '分类', source: 'favorites' },
        { key: 'series', title: '系列', source: 'groupNames' },
        { key: 'category', title: '标签', source: 'categories' },
        { key: 'author', title: '作者', source: 'authors' }
    ];
    // 不是真实分类名的 favorite 取值
    var SPECIAL_FAVORITES = { unorganized: '未整理', empty: '无分类', incomplete: '缺失详情' };
    var FILTER_PREVIEW = 12;
    var SORTS = { '': '最近添加', recent: '最近阅读', name: '书名', author: '作者', progress: '阅读进度' };
    var sort = localStorage.getItem('book-sort') || '';
    var filterPanel = $('#filterPanel')[0];
    var searchInput = $('#searchForm input')[0];
    var editDialog = $('#bookEditDialog')[0];
    var batchDialog = $('#batchEditDialog')[0];
    var setCategoryDialog = $('#setCategoryDialog')[0];
    var setCategoryTargets = [];
    var $metaFill = $('#metaFillPicker');
    var $zlibPicker = $('#zlibPicker');
    var $dragUpload = $('drag-upload');
    var pageEvents = new AbortController();
    var editExtrasReady = false;

    var editingBook = null;
    var debouncedSearch = $.debounce(reload, 300);

    function coverPreviewSrc(url) {
        url = String(url || '').trim();
        var book = editingBook;
        // 未改动封面 URL 时预览服务端实际封面（本地缓存 → WebDAV → URL），与书架一致
        if (book && book.filename && (!url || url === String(book.coverUrl || ''))) {
            return '/webdav/' + encodeURIComponent(book.filename) + '?v=' + (book.update_at || 0);
        }
        if (!url) return '';
        if (url.indexOf('/proxy/') === 0 || url.indexOf('/webdav/') === 0 || url.indexOf('data:') === 0) {
            return url;
        }
        return '/proxy/' + encodeURIComponent(url);
    }

    function readEditTags() {
        return String($('#editCategory').val() || '')
            .split(/\n+/)
            .map(function (t) { return t.trim(); })
            .filter(Boolean);
    }

    function writeEditTags(tags) {
        var seen = {};
        var clean = [];
        (tags || []).forEach(function (t) {
            t = String(t || '').trim();
            if (!t || seen[t]) return;
            seen[t] = true;
            clean.push(t);
        });
        $('#editCategory').val(clean.join('\n'));
        renderEditTagChips(clean);
    }

    function renderEditTagChips(tags) {
        var $box = $('#editTagChips');
        $box.empty();
        (tags || []).forEach(function (tag) {
            var $chip = $('<mdui-chip variant="input" deletable></mdui-chip>');
            $chip.attr('data-tag', tag);
            $chip.text(tag);
            $chip.on('delete', function () { removeEditTag(tag); });
            $box.append($chip);
        });
    }

    function addEditTag(raw) {
        var tag = String(raw || '').trim();
        if (!tag) return;
        var tags = readEditTags();
        if (tags.indexOf(tag) >= 0) return;
        tags.push(tag);
        writeEditTags(tags);
    }

    function removeEditTag(tag) {
        writeEditTags(readEditTags().filter(function (t) { return t !== tag; }));
    }

    function renderEditRateStars(rate) {
        rate = Math.max(0, Math.min(5, parseInt(rate, 10) || 0));
        var $box = $('#editRateStars');
        $box.find('mdui-button-icon[data-rate]').remove();
        for (var i = 1; i <= 5; i++) {
            var filled = i <= rate;
            var $btn = $('<mdui-button-icon></mdui-button-icon>');
            $btn.attr({
                'data-rate': String(i),
                icon: filled ? 'star' : 'star_border',
                title: i + ' 星'
            });
            $box.append($btn);
        }
    }

    function setEditRate(rate) {
        rate = Math.max(0, Math.min(5, parseInt(rate, 10) || 0));
        $('#editRate').val(String(rate));
        renderEditRateStars(rate);
    }

    function syncCoverPreview() {
        var url = $('#editCoverUrl').val();
        var src = coverPreviewSrc(url);
        var $box = $('#editCoverBox');
        var $img = $('#editCoverPreview');
        if (!src) {
            $box.removeClass('has-cover');
            $img.removeAttr('src');
            return;
        }
        $img.attr('src', src);
        $box.addClass('has-cover');
        $img.off('error.editCover').on('error.editCover', function () {
            $box.removeClass('has-cover');
        });
    }

    function syncEditFormExtras() {
        renderEditTagChips(readEditTags());
        setEditRate($('#editRate').val());
        syncCoverPreview();
    }

    function initEditFormExtras() {
        if (editExtrasReady) return;
        editExtrasReady = true;

        $('#editCoverUrl').on('input change', syncCoverPreview);

        $('#editRateStars').on('click', 'mdui-button-icon[data-rate]', function () {
            var next = parseInt($(this).attr('data-rate'), 10) || 0;
            var cur = parseInt($('#editRate').val(), 10) || 0;
            setEditRate(cur === next ? 0 : next);
        });

        function commitTagInput() {
            var $input = $('#editTagInput');
            addEditTag($input.val());
            $input.val('');
        }

        $('#editTagAddBtn').on('click', commitTagInput);
        $('#editTagInput').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                commitTagInput();
            }
        });

        syncEditFormExtras();
    }

    // AI 识别：提交后台任务，AI 自动检索并直接写库，进度在任务面板查看
    // onlyEmpty=true 时仅补空字段（缺失详情）
    function aiIdentifyRun(books, onlyEmpty) {
        if (!books || !books.length) return;
        var ids = books.map(function (b) { return b.id; });
        var params = { ids: JSON.stringify(ids) };
        if (onlyEmpty) params.onlyEmpty = '1';

        $.request.get('/index/book/aiIdentify', params, function (res) {
            if (res.code === 200) {
                $.toaster.success(res.msg || '已提交后台 AI 识别任务');
            } else {
                $.toaster.error(res.msg || 'AI 识别提交失败');
            }
        }, function () {
            $.toaster.error('AI 识别提交失败');
        });
    }

    function aiFillIncompleteAll() {
        $.request.get('/index/book/aiFillIncomplete', {}, function (res) {
            if (res.code === 200) {
                $.toaster.success(res.msg || '已提交');
            } else {
                $.toaster.error(res.msg || '提交失败');
            }
        }, function () {
            $.toaster.error('提交失败');
        });
    }

    // AI 分类：提交后台任务，AI 自动判断分类和标签并写库
    function aiClassifyRun(books) {
        if (!books || !books.length) return;
        var ids = books.map(function (b) { return b.id; });

        $.request.get('/index/book/aiClassify', { ids: JSON.stringify(ids) }, function (res) {
            if (res.code === 200) {
                $.toaster.success(res.msg || '已提交后台 AI 分类任务');
            } else {
                $.toaster.error(res.msg || 'AI 分类提交失败');
            }
        }, function () {
            $.toaster.error('AI 分类提交失败');
        });
    }

    function listParams() {
        return Object.assign($.url.getAllParams(), { sort: sort });
    }

    function reload() {
        cardView.reload(listParams(), true);
    }

    // 地址栏是筛选条件的唯一来源，界面只跟着它画
    function onFilterChange() {
        searchInput.value = $.url.getParam('search') || '';
        renderFilters();
        reload();
    }

    function setFilter(key, value) {
        $.url.setParam(key, value);
        onFilterChange();
    }

    function clearFilters() {
        ['search', 'finished'].concat(FILTERS.map(function (f) { return f.key; })).forEach(function (key) {
            $.url.setParam(key, '');
        });
        onFilterChange();
    }

    function filterLabel(key, value) {
        return (key === 'favorite' && SPECIAL_FAVORITES[value]) || value;
    }

    function filterGroupHtml(group, keyword) {
        var current = $.url.getParam(group.key);
        var values = filterOptions[group.source];
        if (group.key === 'favorite') values = values.concat(Object.keys(SPECIAL_FAVORITES));
        // 「已读」有自己的标签页
        if (group.key === 'category') values = values.filter(function (v) { return v !== '已读'; });

        var matched = values.filter(function (v) {
            return filterLabel(group.key, v).toLowerCase().indexOf(keyword) !== -1;
        });
        if (!matched.length) return '';

        var folded = !keyword && !expandedFilters[group.key] && matched.length > FILTER_PREVIEW;
        var shown = !folded ? matched : matched.filter(function (v, i) { return i < FILTER_PREVIEW || v === current; });

        return '<h3>' + group.title + '</h3><div class="filter-options">' + shown.map(function (v) {
            var hidden = group.key === 'favorite' && filterOptions.hiddenFavorites.indexOf(v) !== -1;
            return '<button type="button" data-key="' + group.key + '" data-value="' + $.escapeHtml(v) + '" aria-pressed="' + (v === current) + '">'
                + (hidden ? '<mdui-icon name="visibility_off"></mdui-icon>' : '')
                + $.escapeHtml(filterLabel(group.key, v)) + '</button>';
        }).join('')
            + (folded ? '<button type="button" class="filter-expand" data-expand="' + group.key + '">全部 ' + matched.length + ' 个</button>' : '')
            + '</div>';
    }

    function renderFilterPanel() {
        var keyword = $(filterPanel).find('input').val().trim().toLowerCase();
        $('#filterGroups').html(FILTERS.map(function (group) {
            return filterGroupHtml(group, keyword);
        }).join('') || '<p>没有匹配的条件</p>');
    }

    function renderFilters() {
        $('#readTabs')[0].value = $.url.getParam('finished') || '';

        var favorite = $.url.getParam('favorite');
        $('#filterChips').html(FILTERS.map(function (group) {
            var value = $.url.getParam(group.key);
            if (!value) return '';
            var label = $.escapeHtml(filterLabel(group.key, value));
            return '<button type="button" class="book-chip" data-key="' + group.key + '" aria-label="移除筛选 ' + label + '">'
                + '<span>' + label + '</span><mdui-icon name="close"></mdui-icon></button>';
        }).join(''));

        // 选了系列时默认按系列编号排
        $('#sortLabel').text(!sort && $.url.getParam('series') ? '系列编号' : SORTS[sort]);

        if (!filterOptions) return;
        if (favorite && !SPECIAL_FAVORITES[favorite]) {
            var hidden = filterOptions.hiddenFavorites.indexOf(favorite) !== -1;
            $('#filterChips').append('<button type="button" class="book-quiet" data-hide="' + (hidden ? '0' : '1') + '">'
                + '<mdui-icon name="' + (hidden ? 'visibility' : 'visibility_off') + '--outlined"></mdui-icon>'
                + (hidden ? '取消隐藏此分类' : '隐藏此分类') + '</button>');
        }
        renderFilterPanel();
    }

    function loadFilters() {
        $.request.get('/index/book/filters', {}, function (res) {
            if (res.code !== 200) return;
            filterOptions = res.data;
            renderFilters();
        });
    }

    function renderSort() {
        $('#sortMenu').html(Object.keys(SORTS).map(function (key) {
            return '<mdui-menu-item data-sort="' + key + '"' + (key === sort ? ' end-icon="check"' : '') + '>' + SORTS[key] + '</mdui-menu-item>';
        }).join(''));
    }

    function setView(list) {
        $('#bookTable')[0].classList.toggle('list', list);
        $('#btnView').attr('aria-label', list ? '切换到封面视图' : '切换到列表视图')
            .find('mdui-icon').attr('name', list ? 'grid_view' : 'view_list');
        localStorage.setItem('book-view', list ? 'list' : '');
    }

    // 面板跟着按钮右对齐；手机上由 CSS 固定在底部，这两个值不生效
    function placeFilterPanel() {
        var r = $('#btnFilter')[0].getBoundingClientRect();
        filterPanel.style.setProperty('--panel-top', r.bottom + 8 + 'px');
        filterPanel.style.setProperty('--panel-right', document.documentElement.clientWidth - r.right + 'px');
    }

    function togglePick(row) {
        var selected = cardView.getSelectedRows();
        cardView.setSelected(selected.includes(row)
            ? selected.filter(function (b) { return b !== row; })
            : selected.concat(row));
    }

    function downloadBook(book) {
        window.open('/index/book/file?filename=' + encodeURIComponent(book.filename), '_blank', 'noopener');
    }

    function editBook(book) {
        editingBook = book;
        editDialog.open();
        editDialog.setValue(book);
        var fav = document.getElementById('editFavorite');
        if (fav) fav.setValue(book.favorite || '', book.favorite || '');
        syncEditFormExtras();
    }

    function requireSelected(warnMsg) {
        var selected = cardView.getSelectedRows();
        if (!selected || !selected.length) {
            $.toaster.warn(warnMsg);
            return null;
        }
        return selected;
    }

    function confirm(msg, title, onYes) {
        $.layer.confirm({ msg: msg, title: title, yes: onYes, no: function () {} });
    }

    function openReader(row) {
        var filename = row.filename || '';
        var ext = '.' + (filename.split('.').pop() || '').toLowerCase();
        if (!filename) return $.toaster.warn('文件名缺失，无法打开阅读器');
        if (ext === '.txt' || !BOOK_EXTENSIONS.includes(ext)) {
            return $.toaster.warn('该文件格式暂不支持阅读器打开');
        }
        window.open(
            '/index/book/reader?file=' + encodeURIComponent(filename) + '&title=' + encodeURIComponent(row.bookName || filename),
            '_blank',
            'noopener'
        );
    }

    function bookIds(books) {
        return JSON.stringify(books.map(function (b) { return b.id; }));
    }

    // 批量请求：一次提交 ids，带 loading，完成后弹提示并刷新
    function batchRequest(url, data, loadingText) {
        $("body").showLoading(loadingText);
        $.request.postForm(url, data, function (res) {
            $("body").closeLoading();
            if (res.code === 200) {
                $.toaster.success(res.msg);
                cardView.reload();
            } else {
                $.toaster.error(res.msg || '操作失败');
            }
        }, function () {
            $("body").closeLoading();
            $.toaster.error('请求失败');
        });
    }

    function batchDelete(books) {
        batchRequest('/index/book/delete', { ids: bookIds(books) }, '正在删除 ' + books.length + ' 本书籍...');
    }

    // 刮削是慢 I/O，走后台任务，进度在任务面板查看
    function batchScrape(books) {
        $("body").showLoading('正在提交刮削任务…');
        $.request.postForm('/index/book/scrapeCover', { ids: bookIds(books) }, function (res) {
            $("body").closeLoading();
            res.code === 200 ? $.toaster.success(res.msg) : $.toaster.error(res.msg || '刮削提交失败');
        }, function () {
            $("body").closeLoading();
            $.toaster.error('刮削提交失败');
        });
    }

    // 单本同步执行，直接返回结果
    function syncCover(book) {
        $("body").showLoading('正在从文档元数据同步封面…');
        $.request.postForm('/index/book/syncCover', { ids: bookIds([book]) }, function (res) {
            $("body").closeLoading();
            if (res.code === 200) {
                $.toaster.success(res.msg);
                cardView.reload();
            } else {
                $.toaster.error(res.msg || '同步失败');
            }
        }, function () {
            $("body").closeLoading();
            $.toaster.error('同步失败');
        });
    }

    function batchReadState(books, read) {
        batchRequest('/index/book/batchRead', { ids: bookIds(books), read: read ? '1' : '0' }, read ? '正在标记已读…' : '正在标记未读…');
    }

    // 分类搜索框：字符串列表 + 允许手输新值（Form.val 读的是 value）
    function setupFavoriteSearchInput(el) {
        if (!el || el._favoriteSearchBound) return;
        el._favoriteSearchBound = true;
        el.renderItem = function (row) {
            var name = String(row == null ? '' : row);
            return { key: name, value: name };
        };
        el.addEventListener('input', function () {
            el.value = el.text;
        });
    }

    function setupFavoriteSearchInputs() {
        ['setCategoryFavorite', 'editFavorite', 'batchFavorite'].forEach(function (id) {
            setupFavoriteSearchInput(document.getElementById(id));
        });
    }

    // 设置分类：单本 / 批量共用对话框，复用 batchUpdate，仅改 favorite
    function openSetCategory(books) {
        if (!books || !books.length) return;
        setCategoryTargets = books;
        var input = document.getElementById('setCategoryFavorite');
        var current = books.length === 1 ? (books[0].favorite || '') : '';
        if (input) input.setValue(current, current);
        $('#setCategoryTip').text(books.length === 1
            ? '为《' + (books[0].bookName || books[0].filename || '') + '》设置分类'
            : '为选中的 ' + books.length + ' 本书籍设置同一分类');
        setCategoryDialog.open();
    }

    function applyCategory(name) {
        var books = setCategoryTargets;
        if (!books || !books.length) return;
        setCategoryDialog.close();
        batchRequest('/index/book/batchUpdate', { ids: bookIds(books), favorite: name },
            name ? '正在设置分类…' : '正在清空分类…');
    }

    function setCategoryHidden(name, hide) {
        $("body").showLoading(hide ? '正在隐藏分类…' : '正在取消隐藏…');
        $.request.postForm('/index/book/categoryHidden', { name: name, hidden: hide ? '1' : '0' }, function (res) {
            $("body").closeLoading();
            if (res.code !== 200) return $.toaster.error(res.msg || '操作失败');
            $.toaster.success(res.msg);
            loadFilters();
        }, function () {
            $("body").closeLoading();
            $.toaster.error('请求失败');
        });
    }

    // books 为空时清理全库
    function cleanAuthors(books) {
        var scope = books ? '选中的 ' + books.length + ' 本' : '书库全部书籍';
        confirm('将去掉' + scope + '作者名中的国籍前缀，例如 [日]、（美）、(英)、【法】。', '清理作者国籍前缀', function () {
            batchRequest('/index/book/cleanAuthors', books ? { ids: bookIds(books) } : {}, '正在清理作者名…');
        });
    }

    function uploadBatch(files) {
        var total = files.length, count = 0, failed = 0;

        function onOneDone() {
            if (++count < total) return;
            if (failed) {
                $.toaster.warn('上传结束：成功 ' + (total - failed) + ' 个，失败 ' + failed + ' 个');
            } else {
                $.toaster.success(total + ' 个文件上传完成');
            }
            cardView.reload(true);
        }

        function onOneFailed(file, msg) {
            failed++;
            $.toaster.error(file.name + ': ' + (msg || '上传失败'));
            onOneDone();
        }

        for (var i = 0; i < files.length; i++) {
            (function (file) {
                $.file._uploadWithChunks(file, {
                    uploadEndpoint: '/index/upload/upload',
                    uploadData: {},
                    chunkSize: 1024 * 1024 * 2,
                    onSuccess: function (res) {
                        $.request.postForm("/index/upload/publish", {
                            name: res.data
                        }, function (ret) {
                            ret.code === 200 ? onOneDone() : onOneFailed(file, ret.msg);
                        }, function () {
                            onOneFailed(file, '入库请求失败');
                        });
                    },
                    onError: function (msg) {
                        onOneFailed(file, msg);
                    }
                });
            })(files[i]);
        }
    }

    function showBookMenu(book, x, y) {
        $.menu({
            x: x,
            y: y,
            actions: [
                { text: '编辑', icon: 'edit--outlined', action: function () { editBook(book); } },
                {
                    text: '设置分类',
                    icon: 'folder--outlined',
                    action: function () {
                        // 若当前有多选且包含该书，则对所有选中项设置
                        var selected = cardView.getSelectedRows();
                        openSetCategory(selected.includes(book) ? selected : [book]);
                    }
                },
                {
                    text: book.hasReadTag ? '标记未读' : '标记已读',
                    icon: book.hasReadTag ? 'radio_button_unchecked' : 'check',
                    action: function () { batchReadState([book], !book.hasReadTag); }
                },
                { text: 'AI 识别', icon: 'auto_awesome--outlined', action: function () { aiIdentifyRun([book]); } },
                { text: 'AI 分类', icon: 'label--outlined', action: function () { aiClassifyRun([book]); } },
                { text: '从文档元数据同步', icon: 'sync', action: function () { syncCover(book); } },
                { text: '下载', icon: 'download', action: function () { downloadBook(book); } },
                {
                    text: '删除',
                    icon: 'delete--outlined',
                    danger: true,
                    action: function () {
                        confirm('确定要删除这本书籍吗？', '删除', function () { batchDelete([book]); });
                    }
                }
            ]
        });
    }

    function initBookGestures() {
        var cards = cardView.cardsContainer;
        var signal = pageEvents.signal;
        var pressTimer = null;
        var held = false;

        function bookOf(e) {
            var item = e.target.closest('.card-view-item');
            return item && cardView.getRow(Number(item.dataset.index));
        }

        cards.addEventListener('click', function (e) {
            var button = e.target.closest('.book-actions button');
            if (!button) return;
            var r = button.getBoundingClientRect();
            showBookMenu(bookOf(e), r.left, r.bottom + 6);
        });

        cards.addEventListener('contextmenu', function (e) {
            var book = bookOf(e);
            if (!book) return;
            e.preventDefault();
            // 安卓长按也会触发，长按归多选
            if (e.pointerType !== 'touch') showBookMenu(book, e.clientX, e.clientY);
        });

        cards.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target.matches('.card-view-item')) e.target.click();
        });

        // 手机：长按进入多选，之后点一下就是选
        cards.addEventListener('touchstart', function (e) {
            var book = bookOf(e);
            held = false;
            clearTimeout(pressTimer);
            if (!book) return;
            pressTimer = setTimeout(function () {
                held = true;
                togglePick(book);
                if (navigator.vibrate) navigator.vibrate(12);
            }, 420);
        }, { passive: true });
        ['touchmove', 'touchend', 'touchcancel'].forEach(function (type) {
            cards.addEventListener(type, function (e) {
                clearTimeout(pressTimer);
                // 松手后的 click 会把刚选中的书又点掉
                if (type === 'touchend' && held) e.preventDefault();
            });
        });

        // 捕获阶段先判断：等菜单自己关掉再看，就分不清这次 Esc 是关菜单还是取消选择
        window.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape' || !cardView.getSelectedRows().length) return;
            if (document.querySelector('mdui-dialog[open], mdui-dropdown[open], .context-menu, #filterPanel:popover-open')) return;
            cardView.clearSelection();
        }, { capture: true, signal: signal });
    }

    function syncWebdav() {
        $("body").showLoading('正在提交同步…');
        $.request.postForm('/index/book/sync', {}, function (res) {
            $("body").closeLoading();
            if (res.code === 200 || res.code === 201) {
                $.toaster.success(res.msg);
            } else {
                $.toaster.error(res.msg || '同步提交失败');
            }
        }, function () {
            $("body").closeLoading();
            $.toaster.error('同步请求失败');
        });
    }

    function bindEvents() {
        setupFavoriteSearchInputs();

        // 只听 input：失焦还会触发 change，会把刚翻的页重置回第一页
        // 用原生监听：$.on 会写 event.data，而原生输入框的 InputEvent.data 只读，会抛错
        searchInput.addEventListener('input', function () {
            $.url.setParam('search', this.value);
            debouncedSearch();
        });

        $('#readTabs').on('change', function () {
            setFilter('finished', this.value);
        });

        $('#filterChips').on('click', '[data-key]', function () {
            setFilter($(this).attr('data-key'), '');
        });

        $('#filterChips').on('click', '[data-hide]', function () {
            var name = $.url.getParam('favorite');
            if ($(this).attr('data-hide') === '0') return setCategoryHidden(name, false);
            confirm('隐藏后，分类「' + $.escapeHtml(name) + '」下的书不会出现在书库列表中，筛选该分类仍可查看，可随时取消隐藏。', '隐藏分类', function () {
                setCategoryHidden(name, true);
            });
        });

        filterPanel.addEventListener('beforetoggle', function (e) {
            if (e.newState !== 'open') return;
            placeFilterPanel();
            // 编辑书籍会产生新的分类和标签，每次打开都取最新的
            loadFilters();
        });
        $(filterPanel).find('input')[0].addEventListener('input', renderFilterPanel);

        $('#filterGroups').on('click', '[data-key]', function () {
            var pressed = $(this).attr('aria-pressed') === 'true';
            setFilter($(this).attr('data-key'), pressed ? '' : $(this).attr('data-value'));
        });
        $('#filterGroups').on('click', '[data-expand]', function () {
            expandedFilters[$(this).attr('data-expand')] = true;
            renderFilterPanel();
        });

        $('#sortMenu').on('click', '[data-sort]', function () {
            sort = $(this).attr('data-sort');
            localStorage.setItem('book-sort', sort);
            renderSort();
            onFilterChange();
        });

        $('#btnView').on('click', function () {
            setView(!$('#bookTable').hasClass('list'));
        });

        $('#btnPickAll').on('click', function () { cardView.selectAll(); });
        $('#btnPickNone').on('click', function () { cardView.clearSelection(); });
        $('#btnPickedEdit').on('click', function () { editBook(cardView.getSelectedRows()[0]); });
        $('#btnPickedDownload').on('click', function () { downloadBook(cardView.getSelectedRows()[0]); });
        $('#btnPickedSync').on('click', function () { syncCover(cardView.getSelectedRows()[0]); });

        $('#btnAdd').on('click', function () {
            var input = document.createElement('input');
            input.type = 'file';
            input.multiple = true;
            input.accept = BOOK_EXTENSIONS.join(',');
            input.onchange = function (e) {
                if (e.target.files && e.target.files.length) uploadBatch(DragUpload.filterFiles(e.target.files, BOOK_EXTENSIONS));
            };
            input.click();
        });

        $('#btnZlib').on('click', function () {
            if (!$zlibPicker.length || typeof $zlibPicker[0].open !== 'function') {
                return $.toaster.error('Z站组件未加载');
            }
            $zlibPicker[0].open(searchInput.value.trim());
        });
        $('#btnSync').on('click', syncWebdav);

        $('#btnCleanAllAuthors').on('click', function () { cleanAuthors(null); });
        $('#btnBatchCleanAuthors').on('click', function () { cleanAuthors(cardView.getSelectedRows()); });

        $('#btnRemoveDuplicates').on('click', function () {
            confirm(
                '确定要删除重复书籍吗？<br><small class="text-on-surface-variant">将保留相同书名+作者中最早导入的版本，其余版本连同文件一起删除</small>',
                '删除重复书籍',
                function () {
                    $("body").showLoading("正在查找并删除重复书籍...");
                    $.request.postForm('/index/book/removeDuplicates', {}, function (res) {
                        $("body").closeLoading();
                        if (res.code === 200) {
                            $.toaster.success(res.msg);
                            cardView.reload(true);
                        } else {
                            $.toaster.error(res.msg || '删除失败');
                        }
                    }, function () {
                        $("body").closeLoading();
                    });
                }
            );
        });

        $('#btnBatchEdit').on('click', function () {
            if (requireSelected('请先选择要操作的书籍')) batchDialog.open();
        });

        $('#btnBatchAiIdentify').on('click', function () {
            var selected = requireSelected('请先选择要识别的书籍');
            if (!selected) return;
            confirm('确定让 AI 自动识别并直接修改选中的 ' + selected.length + ' 本书籍信息吗？此操作无需人工核对、会直接保存。', 'AI 识别', function () {
                aiIdentifyRun(selected, false);
            });
        });

        $('#btnBatchAiFillMissing').on('click', function () {
            var selected = cardView.getSelectedRows();
            confirm(
                '将对选中的 ' + selected.length + ' 本仅补全空字段（作者、简介、分类、标签），已有内容不覆盖。',
                'AI 填充缺失',
                function () { aiIdentifyRun(selected, true); }
            );
        });

        $('#btnFillAll').on('click', function () {
            confirm(
                '将对书库中全部「缺失详情」的书执行 AI 填充（仅补空字段）。可在任务面板查看进度。',
                'AI 填充缺失',
                aiFillIncompleteAll
            );
        });

        $('#btnBatchAiClassify').on('click', function () {
            var selected = requireSelected('请先选择要分类的书籍');
            if (!selected) return;
            confirm('确定让 AI 自动判断选中的 ' + selected.length + ' 本书籍的分类和标签吗？此操作会直接保存。', 'AI 分类', function () {
                aiClassifyRun(selected);
            });
        });

        $('#btnBatchSetCategory').on('click', function () {
            var selected = requireSelected('请先选择要设置分类的书籍');
            if (selected) openSetCategory(selected);
        });

        setCategoryDialog.submit(null, function () {
            var input = document.getElementById('setCategoryFavorite');
            var name = String((input && (input.text || input.value)) || '').trim();
            if (!name) return $.toaster.warn('请输入或选择分类；如需移除请点「清空分类」');
            applyCategory(name);
        });

        $(setCategoryDialog).on('click', '#btnClearCategory', function () {
            applyCategory('');
        });

        $('#btnBatchDelete').on('click', function () {
            var selected = requireSelected('请先选择要删除的书籍');
            if (!selected) return;
            confirm(
                '确定要删除选中的 ' + selected.length + ' 本书籍吗？<br><small class="text-on-surface-variant">此操作不可恢复</small>',
                '批量删除',
                function () { batchDelete(selected); }
            );
        });

        $('#btnBatchScrape').on('click', function () {
            var selected = requireSelected('请先选择要刮削的书籍');
            if (selected) batchScrape(selected);
        });

        $('#btnBatchMarkRead, #btnBatchMarkUnread').on('click', function () {
            var selected = requireSelected('请先选择要标记的书籍');
            if (selected) batchReadState(selected, this.id === 'btnBatchMarkRead');
        });

        $('#btnOrganize').on('click', function () {
            var selected = requireSelected('请先选择要整理的书籍');
            if (!selected) return;
            $("body").showLoading('正在预览整理方案…');
            $.request.postForm('/index/book/organizePreview', { ids: bookIds(selected) }, function (res) {
                $("body").closeLoading();
                if (res.code !== 200) {
                    return $.toaster.error(res.msg || '预览失败');
                }
                var data = res.data || {};
                var items = data.items || [];
                var changed = data.changed || 0;
                if (!changed) {
                    return $.toaster.info('选中书籍已在目标路径，无需整理');
                }
                var lines = items.filter(function (it) { return it.changed; }).slice(0, 30).map(function (it) {
                    return '<div style="margin:4px 0;font-size:12px;word-break:break-all;">'
                        + '<div style="opacity:.7;">' + $('<div>').text(it.from).html() + '</div>'
                        + '<div>→ ' + $('<div>').text(it.to).html() + '</div></div>';
                }).join('');
                if (changed > 30) {
                    lines += '<div style="margin-top:8px;opacity:.7;">…还有 ' + (changed - 30) + ' 本未列出</div>';
                }
                confirm(
                    '将按分类分子目录并重命名 <b>' + changed + '</b> 本（共选 ' + items.length + ' 本）。'
                    + '<br><small class="text-on-surface-variant">会改动 WebDAV 上的文件路径，请确认静读天下能识别子目录后再执行。</small>'
                    + '<div style="max-height:240px;overflow:auto;margin-top:10px;text-align:left;">' + lines + '</div>',
                    '整理源文件',
                    function () {
                        $.request.postForm('/index/book/organize', { ids: bookIds(selected) }, function (r) {
                            if (r.code === 200) {
                                $.toaster.success(r.msg || '已提交整理任务');
                            } else {
                                $.toaster.error(r.msg || '提交失败');
                            }
                        }, function () {
                            $.toaster.error('提交失败');
                        });
                    }
                );
            }, function () {
                $("body").closeLoading();
                $.toaster.error('预览请求失败');
            });
        });

        $dragUpload.on('files', function (e) {
            uploadBatch((e.originalEvent || e).detail);
        });

        $metaFill.on('apply', function (e) {
            var data = (e.originalEvent || e).detail || {};
            $.form.val('#bookEditForm', data);
            syncEditFormExtras();
        });

        editDialog.submit('/index/book/update', function () { cardView.reload(false); });

        initEditFormExtras();

        $(editDialog).on('click', '#metaFillBtn', function (e) {
            e.preventDefault();
            e.stopPropagation();
            openMetaFill();
        });

        batchDialog.submit(null, function (formData) {
            var selected = requireSelected('没有选中的书籍');
            if (!selected) return;

            var batchData = {};
            ['author', 'category', 'favorite', 'series'].forEach(function (key) {
                if (formData[key]) batchData[key] = formData[key];
            });
            if (!Object.keys(batchData).length) {
                return $.toaster.warn('请至少填写一个要批量设置的字段');
            }

            batchDialog.close();
            batchData.ids = bookIds(selected);
            batchRequest('/index/book/batchUpdate', batchData, '正在批量更新 ' + selected.length + ' 本书籍...');
        });

        function openMetaFill() {
            var bookName = $('#bookName').val().trim();
            if (!bookName) return $.toaster.error('请先输入书名');
            if (!$metaFill.length || typeof $metaFill[0].open !== 'function') return;
            var cur = $.form.val('#bookEditForm') || {};
            $metaFill[0].open(bookName, cur);
        }
    }

    class BookShelf extends CardView {
        renderCards() {
            super.renderCards();
            $('#bookCount').text(this.totalRecords + ' 本');
            this.page.style.display = this.totalRecords > this.config.pageSizes[0] ? '' : 'none';
        }

        buildCard(row, index) {
            var card = super.buildCard(row, index);
            card.tabIndex = 0;
            card.setAttribute('aria-label', row.bookName + '，' + row.author);
            card.querySelector('mdui-checkbox').setAttribute('aria-label', '选择《' + row.bookName + '》');
            return card;
        }

        renderEmpty() {
            var filtered = Object.keys($.url.getAllParams()).some(function (key) { return key !== 'page' && key !== 'size'; });
            this.cardsContainer.innerHTML = filtered
                ? '<div class="book-empty"><b>没有找到这样的书</b>换个关键词，或者清掉筛选条件<br><button type="button">清除条件</button></div>'
                : '<div class="book-empty"><b>书库还是空的</b>点右上角「添加」，或者把文件拖进来</div>';
            $(this.cardsContainer).find('button').on('click', clearFilters);
        }

        // CardView 每次选中变化都会调用
        updateSelectionBarState() {
            var count = this.selectData.length;
            this.cardsContainer.classList.toggle('picking', count > 0);
            var dock = $('#bookDock')[0].classList;
            dock.toggle('show', count > 0);
            dock.toggle('single', count === 1);
            // 收起动画期间保留原来的数字
            if (count) $('#pickedCount').text('已选 ' + count + ' 本');
        }
    }

    cardView = new BookShelf('#bookTable');
    cardView.load({
        params: listParams(),
        uri: '/index/book/list',
        template: '{{bookCard}}',
        columns: [{
            field: 'bookCard',
            formatter: function (value, row) { return bookCardHtml(row); }
        }],
        events: {
            onCardClick: function (row) {
                cardView.getSelectedRows().length ? togglePick(row) : openReader(row);
            }
        },
        pageSizes: [24, 48, 96, 192, 384, 768],
        selectable: true
    });

    searchInput.value = $.url.getParam('search') || '';
    setView(localStorage.getItem('book-view') === 'list');
    renderSort();
    renderFilters();
    loadFilters();
    initBookGestures();
    bindEvents();

    // 点侧栏「书库」不会重载页面，只会清掉地址栏参数
    $.emitter.on('pjax:prevented', onFilterChange);

    window.pageOnUnLoad = function () {
        $.emitter.off('pjax:prevented', onFilterChange);
        debouncedSearch.cancel();
        pageEvents.abort();
        // 只关菜单，不 destroy 全局单例：pjax 回来时 ContextMenu.js 不会重跑
        window.contextMenuInstance.hide();
        cardView.destroy();
        if ($dragUpload.length) $dragUpload[0].destroy();
        if ($metaFill.length && $metaFill[0].destroy) $metaFill[0].destroy();
        if ($zlibPicker.length && $zlibPicker[0].destroy) $zlibPicker[0].destroy();
        $('#readTabs').off();
        $('[id^="btn"]').off();
        $(editDialog).off();
        $(setCategoryDialog).off();
        $metaFill.off();
        $zlibPicker.off();
    };
};
