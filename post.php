<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<div class="container post-details" id="post-details">
    <div class="post-content">
        <div class="post-title"><?php $this->title(); ?></div>
        
        <?php if ($this->hidden): ?>
        <form method="post" action="<?php echo $this->security->getTokenUrl($this->permalink); ?>" class="post-password-form">
            <p class="post-password-notice"><?php _e('该文章需要密码访问'); ?></p>
            <p class="comment-form-item">
                <label for="protectPassword"><?php _e('请输入密码'); ?></label>
                <input type="hidden" name="protectCID" value="<?php echo $this->cid; ?>" />
                <input type="password" name="protectPassword" id="protectPassword" class="text" required />
                <button type="submit" class="submit"><?php _e('提交'); ?></button>
            </p>
        </form>
        <?php else: ?>
        <div class="post-attach">
            <span class="post-pubtime">
                <i class="iconfont icon-updatetime mr-10" title="更新时间"></i>
                <?php echo (new Typecho\Date($this->modified))->format($this->options->postDateFormat ? $this->options->postDateFormat : 'Y-m-d H:i:s'); ?>
            </span>
            <span class="post-categories">
                <i class="iconfont icon-bookmark mr-10" title="分类"></i>
                <?php $this->category(','); ?>
            </span>
            <span class="post-tags">
                <i class="iconfont icon-tags mr-10" title="标签"></i>
                <?php $this->tags(',', true, '无标签'); ?>
            </span>
        </div>
        
        <div class="markdown-body">
            <?php $this->content(); ?>
        </div>
        
        <?php if ($this->options->siteFeatures && in_array('enablePrevNext', $this->options->siteFeatures)): ?>
        <div class="prev-or-next">
            <div class="post-foot-next">
                <?php $this->thePrev('%s', '', ['title' => '<i class="iconfont icon-chevronleft"></i><span>上一篇</span>']); ?>
            </div>
            <div class="post-attach-center">
                <span class="post-pubtime">
                    <i class="iconfont icon-updatetime mr-10" title="更新时间"></i>
                    <?php echo (new Typecho\Date($this->modified))->format($this->options->postDateFormat ? $this->options->postDateFormat : 'Y-m-d H:i:s'); ?>
                </span>
                <span class="post-categories">
                    <i class="iconfont icon-bookmark mr-10" title="分类"></i>
                    <?php $this->category(','); ?>
                </span>
                <span class="post-tags">
                    <i class="iconfont icon-tags mr-10" title="标签"></i>
                    <?php $this->tags(',', true, '无标签'); ?>
                </span>
            </div>
            <div class="post-foot-prev">
                <?php $this->theNext('%s', '', ['title' => '<span>下一篇</span><i class="iconfont icon-chevronright"></i>']); ?>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <?php if (!$this->hidden && $this->options->siteFeatures && in_array('enableCatalog', $this->options->siteFeatures)): ?>
    <div class="post-<div id="btn-catalog" class="btn-catalog"><i class="iconfont icon-catalog"></i></div>
<div class="post-catalog hidden" id="post-catalog">catalog" id="post-catalog">
        <div class="title">目录</div>
        <div class="catalog-content" id="catalog-content"></div>
    </div>
    <?php endif; ?>
    
    <?php if (!$this->hidden && $this->allow('comment')): ?>
    <?php $this->need('comments.php'); ?>
    <?php endif; ?>
</div>

<?php $this->need('footer.php'); ?>
