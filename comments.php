<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>

<div class="comments-container">
    <div id="comments">
        <?php $this->comments()->to($comments); ?>

        <?php if ($comments->have()): ?>
            <h3 class="comments-title"><?php $this->commentsNum(_t('暂无评论'), _t('仅有 1 条评论'), _t('已有 %d 条评论')); ?></h3>

            <?php $comments->listComments([
                'before'        => '<ol class="comment-list">',
                'after'         => '</ol>',
                'beforeAuthor'  => '',
                'afterAuthor'   => '',
                'beforeDate'    => '',
                'afterDate'     => '',
                'dateFormat'    => $this->options->commentDateFormat,
                'replyWord'     => _t('回复'),
                'commentStatus' => _t('您的评论正等待审核!'),
                'avatarSize'    => 48,
                'defaultAvatar' => null,
            ]); ?>

            <?php $comments->pageNav('&laquo; 前一页', '后一页 &raquo;'); ?>
        <?php endif; ?>

        <?php if ($this->allow('comment')): ?>
        <div id="<?php $this->respondId(); ?>" class="respond">
            <div class="cancel-comment-reply">
                <?php $comments->cancelReply(); ?>
            </div>

            <h3 id="response"><?php _e('添加新评论'); ?></h3>
            <form method="post" action="<?php $this->commentUrl() ?>" id="comment-form" role="form">
                <?php if ($this->user->hasLogin()): ?>
                    <p class="comment-login-info"><?php _e('登录身份: '); ?><a href="<?php $this->user->permalink(); ?>"><?php $this->user->screenName(); ?></a> <a href="<?php $this->options->logoutUrl(); ?>" title="Logout"><?php _e('退出'); ?> &raquo;</a></p>
                <?php else: ?>
                    <p class="comment-form-item">
                        <label for="author" class="required"><?php _e('称呼'); ?></label>
                        <input type="text" name="author" id="author" class="text" value="<?php $this->remember('author'); ?>" required />
                    </p>
                    <p class="comment-form-item">
                        <label for="mail"<?php if ($this->options->commentsRequireMail): ?> class="required"<?php endif; ?>><?php _e('Email'); ?></label>
                        <input type="email" name="mail" id="mail" class="text" value="<?php $this->remember('mail'); ?>"<?php if ($this->options->commentsRequireMail): ?> required<?php endif; ?> />
                    </p>
                    <p class="comment-form-item">
                        <label for="url"<?php if ($this->options->commentsRequireURL): ?> class="required"<?php endif; ?>><?php _e('网站'); ?></label>
                        <input type="url" name="url" id="url" class="text" placeholder="<?php _e('http://'); ?>" value="<?php $this->remember('url'); ?>"<?php if ($this->options->commentsRequireURL): ?> required<?php endif; ?> />
                    </p>
                <?php endif; ?>
                <p class="comment-form-item">
                    <label for="textarea" class="required"><?php _e('内容'); ?></label>
                    <textarea rows="8" cols="50" name="text" id="textarea" class="textarea" required placeholder="<?php _e('您发布的评论需审核通过后才能显示。&#10;注意：当前页面仅显示最新一条未审核的评论，请不要重复发送未审核的内容。'); ?>"><?php $this->remember('text'); ?></textarea>
                </p>
                <p class="comment-form-item">
                    <button type="submit" class="submit"><?php _e('提交评论'); ?></button>
                </p>
            </form>
        </div>
        <?php else: ?>
            <p class="comment-closed"><?php _e('评论已关闭'); ?></p>
        <?php endif; ?>
    </div>
</div>
