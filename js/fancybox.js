/**
 * Fancybox Image Lightbox
 */
$(document).ready(function() {
    // 为文章中的图片添加 fancybox 支持
    $('.markdown-body img').each(function() {
        var img = $(this);
        var src = img.attr('src');
        var alt = img.attr('alt') || '';
        
        // 如果图片已经被 a 标签包裹，则跳过
        if (img.parent().is('a')) {
            img.parent().attr('data-fancybox', 'images');
            return;
        }
        
        // 用 a 标签包裹图片
        img.wrap('<a href="' + src + '" data-fancybox="images" data-caption="' + alt + '"></a>');
    });
    
    // 初始化 Fancybox
    if (typeof $.fancybox !== 'undefined') {
        $('[data-fancybox="images"]').fancybox({
            buttons: [
                'zoom',
                'close'
            ],
            loop: true,
            protect: true,
            animationEffect: 'zoom',
            transitionEffect: 'slide'
        });
    }
});
