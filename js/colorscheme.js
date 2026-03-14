/**
 * Color Scheme Switcher (Dark/Light Mode)
 */
$(document).ready(function() {
    var colorSchemeBtn = $('#color-scheme');
    var html = document.documentElement;
    
    // 点击切换
    colorSchemeBtn.on('click', function() {
        var currentMode = html.getAttribute('color-mode');
        var newMode = currentMode === 'light' ? 'dark' : 'light';
        
        html.setAttribute('color-mode', newMode);
        localStorage.setItem('color-mode', newMode);
        
        // 更新图标
        var icon = $(this).find('i');
        if (newMode === 'dark') {
            icon.removeClass('icon-moon').addClass('icon-sun');
        } else {
            icon.removeClass('icon-sun').addClass('icon-moon');
        }
    });
    
    // 初始化图标状态
    var savedMode = localStorage.getItem('color-mode');
    if (savedMode === 'dark') {
        var icon = colorSchemeBtn.find('i');
        icon.removeClass('icon-moon').addClass('icon-sun');
    }
});
