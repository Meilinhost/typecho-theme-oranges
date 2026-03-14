/**
 * Back to Top Button
 */
$(document).ready(function() {
    var backToTop = $('#back-to-top');
    var threshold = 300;
    
    // 监听滚动事件
    $(window).scroll(function() {
        if ($(this).scrollTop() > threshold) {
            backToTop.removeClass('hidden');
        } else {
            backToTop.addClass('hidden');
        }
    });
    
    // 点击回到顶部
    backToTop.on('click', function() {
        $('html, body').animate({
            scrollTop: 0
        }, 400);
        return false;
    });
});
