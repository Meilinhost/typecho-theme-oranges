<?php
/**
 * Oranges主题 - 极简博客主题
 * 移植自 hexo-theme-oranges
 * 
 * @package Oranges Theme
 * @author hanzhe
 * @version 1.0
 * @link https://github.com/z-hanzhe/typecho-theme-oranges
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<div class="container index">
    <?php if (!$this->is('index') && !$this->is('post')): ?>
    <div class="content-title">
        <h2><?php $this->archiveTitle([
            'category' => _t('分类 %s 下的文章'),
            'tag'      => _t('标签 %s 下的文章'),
            'search'   => _t('包含关键字 %s 的文章'),
            'author'   => _t('%s 发布的文章')
        ], '', ''); ?></h2>
    </div>
    <?php endif; ?>
    <div class="post-list">
        <?php if ($this->have()): ?>
            <?php while ($this->next()): ?>
                <div class="post-item" title="<?php $this->title(); ?>">
                    <div class="time-m-d"><?php $this->date('Y-m-d'); ?></div>
                    <div class="title">
                        <a href="<?php $this->permalink(); ?>">
                            <span><?php $this->title(); ?></span>
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="post-item">
                <div class="title">暂无文章</div>
            </div>
        <?php endif; ?>
    </div>
    
    <nav class="post-navigation">
        <?php $this->pageLink('<i class="iconfont icon-angleleft"></i>'); ?>
        <span class="page-num"><?php echo $this->getCurrentPage(); ?> / <?php echo ceil($this->getTotal() / $this->parameter->pageSize); ?></span>
        <?php $this->pageLink('<i class="iconfont icon-angleright"></i>', 'next'); ?>
    </nav>
</div>

<?php $this->need('footer.php'); ?>