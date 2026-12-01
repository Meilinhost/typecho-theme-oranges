/**
 * Table of Contents for Articles
 */
$(document).ready(function() {
    var postContent = document.querySelector('.post-content .markdown-body');
    var catalogContent = document.getElementById('catalog-content');
    var postCatalog = document.querySelector('.post-catalog');
    var btnCatalog = document.querySelector('.btn-catalog');
    
    if (!postContent || !catalogContent) return;
    
    // 生成目录
    var headings = postContent.querySelectorAll('h1, h2, h3, h4, h5, h6');
    
    if (headings.length === 0) {
        if (postCatalog) postCatalog.style.display = 'none';
        return;
    }
    
    var tocHTML = '<ul class="toc">';
    
    headings.forEach(function(heading, index) {
        var level = parseInt(heading.tagName.charAt(1));
        var id = 'heading-' + index;
        
        // 为标题添加 ID
        heading.id = id;
        
        var title = heading.textContent.trim();
        var className = 'toc-link';
        
        // 处理层级
        if (level === 3) {
            tocHTML += '<li class="toc-child"><a href="#' + id + '" class="' + className + '">' + title + '</a></li>';
        } else {
            tocHTML += '<li><a href="#' + id + '" class="' + className + '">' + title + '</a></li>';
        }
    });
    
    tocHTML += '</ul>';
    catalogContent.innerHTML = tocHTML;
    
    // 目录链接
    var tocLinks = document.querySelectorAll('.toc-link');
    
    // 缓存标题位置信息
    var headingPositions = [];
    
    function updateHeadingPositions() {
        headingPositions = [];
        headings.forEach(function(heading, index) {
            headingPositions.push({
                index: index,
                top: heading.offsetTop,
                bottom: heading.offsetTop + heading.offsetHeight
            });
        });
    }
    
    // 目录高亮当前章节 - 优化版本
    var currentActiveIndex = -1;
    
    function highlightToc() {
        var scrollPos = window.scrollY + 150; // 偏移量加大一点
        
        // 找到当前滚动位置对应的标题
        var newActiveIndex = -1;
        
        for (var i = headingPositions.length - 1; i >= 0; i--) {
            if (scrollPos >= headingPositions[i].top) {
                newActiveIndex = i;
                break;
            }
        }
        
        // 只有当高亮索引变化时才更新 DOM
        if (newActiveIndex !== currentActiveIndex) {
            // 移除所有 active
            tocLinks.forEach(function(link) {
                link.classList.remove('active');
            });
            
            // 添加新的 active
            if (newActiveIndex >= 0 && tocLinks[newActiveIndex]) {
                tocLinks[newActiveIndex].classList.add('active');
            }
            
            currentActiveIndex = newActiveIndex;
        }
    }
    
    // 目录滚动固定在顶部
    var catalogOriginalTop = 0;
    var catalogOffsetTop = 20;
    var isCatalogFixed = false;
    
    function initCatalogPosition() {
        if (postCatalog) {
            // 先重置为 absolute，确保测量的是文档原始坐标而非 fixed 后的视口坐标
            postCatalog.style.position = 'absolute';
            postCatalog.style.top = 'calc(290px + 88px + 30px)';
            isCatalogFixed = false;
            catalogOriginalTop = postCatalog.getBoundingClientRect().top + window.scrollY;
        }
        updateHeadingPositions();
        // 重新计算后立即判断当前滚动位置是否需要 fixed
        fixCatalogOnScroll();
    }
    
    function fixCatalogOnScroll() {
        if (!postCatalog) return;
        
        var scrollY = window.scrollY;
        var catalogShouldFixed = scrollY > (catalogOriginalTop - catalogOffsetTop);
        
        if (catalogShouldFixed && !isCatalogFixed) {
            postCatalog.style.position = 'fixed';
            postCatalog.style.top = catalogOffsetTop + 'px';
            postCatalog.style.bottom = 'auto';
            isCatalogFixed = true;
        } else if (!catalogShouldFixed && isCatalogFixed) {
            postCatalog.style.position = 'absolute';
            postCatalog.style.top = 'calc(290px + 88px + 30px)';
            postCatalog.style.bottom = 'auto';
            isCatalogFixed = false;
        }
    }
    
    // 滚动事件处理 - 使用 requestAnimationFrame 优化
    var ticking = false;
    
    function onScroll() {
        if (!ticking) {
            requestAnimationFrame(function() {
                highlightToc();
                fixCatalogOnScroll();
                ticking = false;
            });
            ticking = true;
        }
    }
    
    // 初始化
    initCatalogPosition();
    
    // 使用 passive 模式监听滚动，提高性能
    window.addEventListener('scroll', onScroll, { passive: true });
    
    // 窗口大小改变时重新计算
    var resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            initCatalogPosition();
            highlightToc();
        }, 100);
    });
    
    // 初始高亮
    highlightToc();
    
    // 点击目录项滚动
    tocLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            var targetId = this.getAttribute('href').slice(1);
            var target = document.getElementById(targetId);
            if (target) {
                var offsetTop = target.offsetTop - 20;
                window.scrollTo({
                    top: offsetTop,
                    behavior: 'smooth'
                });
            }
        });
    });
    
   // 移动端目录按钮
if (btnCatalog && postCatalog) {
    btnCatalog.addEventListener('click', function(e) {
        e.stopPropagation();
        postCatalog.classList.toggle('hidden');
    });

    // 1. 点菜单外面关闭
    document.addEventListener('click', function(e) {
        if (window.innerWidth > 888) return;
        if (postCatalog.classList.contains('hidden')) return;
        if (postCatalog.contains(e.target) || btnCatalog.contains(e.target)) return;
        postCatalog.classList.add('hidden');
    });

    // 2. 点目录里某一条，跳转后关闭
    document.getElementById('catalog-content').addEventListener('click', function(e) {
        if (!e.target.closest('.toc-link')) return;
        if (window.innerWidth <= 888) postCatalog.classList.add('hidden');
    });
}
});
