<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<div class="container tag-index">
    <div class="tag-list">
        <?php $this->widget('Widget_Metas_Tag_Cloud', 'sort=name&ignoreZeroCount=1&desc=0')->to($tags); ?>
        <?php if ($tags->have()): ?>
            <?php while ($tags->next()): ?>
                <li class="tag-list-item">
                    <a href="<?php $tags->permalink(); ?>" class="tag-list-link">
                        <?php $tags->name(); ?>
                    </a>
                    <sup class="tag-list-count"><?php $tags->count(); ?></sup>
                </li>
            <?php endwhile; ?>
        <?php else: ?>
            <p>暂无标签</p>
        <?php endif; ?>
    </div>
</div>

<?php $this->need('footer.php'); ?>