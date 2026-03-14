/**
 * Search Functionality for Typecho
 */
$(document).ready(function() {
    var searchOverlay = $('#search-overlay');
    var searchIcon = $('#search-icon');
    var searchClose = $('#search-close');
    var searchInput = $('#search-input');
    var searchResult = $('#search-result');
    var searchResultList = searchResult.find('.search-result-list');
    
    // 搜索数据
    var searchData = [];
    
    // 打开搜索
    searchIcon.on('click', function() {
        searchOverlay.removeClass('hidden');
        $('body').addClass('hidden');
        setTimeout(function() {
            searchInput.focus();
        }, 100);
    });
    
    // 关闭搜索
    function closeSearch() {
        searchOverlay.addClass('hidden');
        $('body').removeClass('hidden');
        searchInput.val('');
        searchResultList.empty();
    }
    
    searchClose.on('click', closeSearch);
    
    searchOverlay.on('click', function(e) {
        if (e.target === searchOverlay[0]) {
            closeSearch();
        }
    });
    
    // ESC 键关闭
    $(document).keydown(function(e) {
        if (e.key === 'Escape' && !searchOverlay.hasClass('hidden')) {
            closeSearch();
        }
    });
    
    // 搜索输入
    var searchTimer;
    searchInput.on('input', function() {
        clearTimeout(searchTimer);
        var keyword = $(this).val().trim();
        
        if (keyword.length === 0) {
            searchResultList.empty();
            return;
        }
        
        searchTimer = setTimeout(function() {
            performSearch(keyword);
        }, 300);
    });
    
    // 执行搜索
    function performSearch(keyword) {
        // 发送请求到 Typecho 搜索 API
        $.ajax({
            url: window.location.origin + '/',
            type: 'POST',
            data: {
                s: keyword
            },
            success: function(response) {
                parseSearchResults(response, keyword);
            },
            error: function() {
                searchResultList.html('<li class="local-search-empty">搜索出错，请稍后重试</li>');
            }
        });
    }
    
    // 解析搜索结果
    function parseSearchResults(html, keyword) {
        var results = [];
        var parser = new DOMParser();
        var doc = parser.parseFromString(html, 'text/html');
        
        // 尝试从返回的 HTML 中提取文章列表
        var articles = doc.querySelectorAll('.post-item');
        
        if (articles.length === 0) {
            searchResultList.html('<li class="local-search-empty">未找到相关内容</li>');
            return;
        }
        
        var html = '';
        articles.forEach(function(item, index) {
            if (index >= 10) return; // 限制结果数量
            
            var titleEl = item.querySelector('.title a');
            var dateEl = item.querySelector('.time-m-d');
            
            if (titleEl) {
                var title = titleEl.textContent.trim();
                var link = titleEl.getAttribute('href');
                var date = dateEl ? dateEl.textContent.trim() : '';
                
                // 高亮关键词
                var highlightedTitle = highlightKeyword(title, keyword);
                
                html += '<li>' +
                    '<a href="' + link + '">' + highlightedTitle + '</a>' +
                    (date ? '<div class="search-result-abstract">' + date + '</div>' : '') +
                    '</li>';
            }
        });
        
        if (html === '') {
            searchResultList.html('<li class="local-search-empty">未找到相关内容</li>');
        } else {
            searchResultList.html(html);
        }
    }
    
    // 高亮关键词
    function highlightKeyword(text, keyword) {
        var regex = new RegExp('(' + escapeRegExp(keyword) + ')', 'gi');
        return text.replace(regex, '<span class="search-keyword">$1</span>');
    }
    
    // 转义正则表达式特殊字符
    function escapeRegExp(string) {
        return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }
});
