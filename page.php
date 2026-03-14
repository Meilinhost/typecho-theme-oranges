<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');

$pageType = $this->fields->pageType;
?>

<?php if ($pageType === 'tags'): ?>
<div class="container tag-index">
    <div class="tag-list">
        <?php $this->widget('Widget_Metas_Tag_Cloud', 'sort=name&ignoreZeroCount=0&desc=0')->to($tags); ?>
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

<?php elseif ($pageType === 'categories'): ?>
<div class="container category-index">
    <div class="category-list">
        <?php $this->widget('Widget_Metas_Category_List')->to($categories); ?>
        <?php if ($categories->have()): ?>
            <?php while ($categories->next()): ?>
                <div class="category-list-item">
                    <a href="<?php $categories->permalink(); ?>">
                        <?php $categories->name(); ?>
                    </a>
                    <sup class="category-list-count"><?php $categories->count(); ?></sup>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>暂无分类</p>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($pageType === 'friends'): ?>
<div class="container friend-index">
    <div class="friend-list">
        <?php $friends = getFriends(); ?>
        <?php foreach ($friends as $friend): ?>
            <div class="friend-list-item">
                <span class="nickname">@ <?php echo $friend['nickname']; ?></span>
                <a href="<?php echo $friend['site']; ?>" target="_blank">
                    <span class="site-path"><?php echo $friend['site']; ?></span>
                </a>
                <p class="card-meta"><?php echo $friend['meta']; ?></p>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="markdown-body">
        <?php $this->content(); ?>
    </div>
</div>

<?php elseif ($pageType === 'archives'): ?>
<?php $this->need('archive-list.php'); ?>

<?php else: ?>
<div class="container post-details" id="post-details">
    <div class="post-content">
        <?php if ($pageType !== 'about'): ?>
        <div class="post-title"><?php $this->title(); ?></div>
        <?php endif; ?>
        <div class="markdown-body">
            <?php $this->content(); ?>
        </div>
    </div>
    <?php if ($this->allow('comment')): ?>
    <?php $this->need('comments.php'); ?>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php $this->need('footer.php'); ?>
