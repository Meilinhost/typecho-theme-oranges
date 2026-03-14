<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<div class="container">
    <div class="post-content">
        <div class="post-title">404 - Page Not Found</div>
        <div class="markdown-body">
            <p>抱歉，您访问的页面不存在。</p>
            <p><a href="<?php $this->options->siteUrl(); ?>">返回首页</a></p>
        </div>
    </div>
</div>

<?php $this->need('footer.php'); ?>
