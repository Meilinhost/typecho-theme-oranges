/**
 * Oranges Theme Main JavaScript
 */

$(document).ready(function() {
    // 初始化
    initActiveNav();
    initSmoothScroll();
});

/**
 * 激活当前导航项
 */
function initActiveNav() {
    var currentPath = window.location.pathname;
    var navItems = document.querySelectorAll('.nav-item');
    
    navItems.forEach(function(item) {
        var link = item.querySelector('a');
        if (link) {
            var href = link.getAttribute('href');
            // 检查是否匹配当前路径
            if (currentPath === href || 
                (href !== '/' && currentPath.indexOf(href) === 0)) {
                item.classList.add('active');
            }
            // 首页特殊处理
            if (href === '/' && currentPath === '/') {
                item.classList.add('active');
            }
        }
    });
}

/**
 * 平滑滚动
 */
function initSmoothScroll() {
    $('a[href^="#"]').on('click', function(e) {
        var target = $(this.getAttribute('href'));
        if (target.length) {
            e.preventDefault();
            $('html, body').animate({
                scrollTop: target.offset().top - 50
            }, 500);
        }
    });
}
