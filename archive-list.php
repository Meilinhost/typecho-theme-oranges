<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<div class="container archives">
    <div class="post-list">
        <?php
        $currentYear = null;
        $hasPosts = false;
        $this->widget('Widget_Contents_Post_Recent', 'pageSize=10000')->to($archives);
        ?>

        <?php while ($archives->next()): ?>
            <?php
            $hasPosts = true;
            $year = date('Y', $archives->created);
            ?>
            <?php if ($year !== $currentYear): ?>
                <?php $currentYear = $year; ?>
                <div class="content-title">
                    <h2><span><?php echo $currentYear; ?></span></h2>
                </div>
            <?php endif; ?>

            <div class="post-item" title="<?php $archives->title(); ?>">
                <div class="time-m-d"><?php echo date('m-d', $archives->created); ?></div>
                <div class="title">
                    <a href="<?php $archives->permalink(); ?>">
                        <span><?php $archives->title(); ?></span>
                    </a>
                </div>
            </div>
        <?php endwhile; ?>

        <?php if (!$hasPosts): ?>
            <div class="post-item">
                <div class="title"><?php _e('暂无文章'); ?></div>
            </div>
        <?php endif; ?>
    </div>
</div>
