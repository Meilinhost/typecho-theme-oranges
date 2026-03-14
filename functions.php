<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 覆盖 Typecho 默认评论渲染
 * Typecho 在 threadedCommentsCallback() 中优先调用此函数（如果存在）
 *
 * 头像优先级：
 *   - 站长评论：优先使用后台配置的「站长头像」，否则使用主题默认图
 *   - 其他用户：若配置了「头像源地址」则拼接 URL；否则使用「用户默认头像」；都没有则用主题默认图
 *
 * @param \Widget\Comments\Archive $comment 评论对象
 * @param \Typecho\Config          $options listComments 选项
 */
function threadedComments($comment, $options)
{
    $themeUrl = \Typecho\Widget::widget('Widget_Options')->themeUrl;
    $themeUrl = rtrim($themeUrl, '/');
    $defaultImg = $themeUrl . '/images/avatar.png';

    $opts = \Typecho\Widget::widget('Widget_Options');
    $avatarSource  = isset($opts->avatarSource)  ? trim((string) $opts->avatarSource)  : '';
    $ownerAvatar   = isset($opts->ownerAvatar)   ? trim((string) $opts->ownerAvatar)   : '';
    $defaultAvatar = isset($opts->defaultAvatar) ? trim((string) $opts->defaultAvatar) : '';

    // 判断是否是站长：评论者已登录且用户组为 administrator（静态缓存避免重复查询）
    $authorId = (int) $comment->authorId;
    $ownerId  = (int) $comment->ownerId;

    $isAdmin = false;
    if ($authorId > 0) {
        static $groupCache = [];
        if (!isset($groupCache[$authorId])) {
            try {
                $db  = \Typecho\Db::get();
                $row = $db->fetchRow(
                    $db->select()->from('table.users')->where('uid = ?', $authorId)->limit(1)
                );
                $groupCache[$authorId] = isset($row['group']) ? $row['group'] : '';
            } catch (\Exception $e) {
                $groupCache[$authorId] = '';
            }
        }
        $isAdmin = ($groupCache[$authorId] === 'administrator');
    }

    // 判断是否是文章作者：评论者已登录且是本文作者
    $isPostAuthor = $authorId > 0 && $authorId === $ownerId;

    // 兼容旧逻辑（头像/CSS类仍用站长判断）
    $isOwner = $isAdmin;

    if ($isOwner) {
        // 站长头像：优先后台配置，否则主题默认
        $avatarSrc = $ownerAvatar !== '' ? $ownerAvatar : $defaultImg;
    } elseif ($avatarSource !== '') {
        // 配置了头像源：拼接邮箱 hash
        $mail = trim((string) $comment->mail);
        $hash = $mail !== '' ? md5(strtolower($mail)) : str_repeat('0', 32);
        $base = rtrim($avatarSource, '/');
        $size = (int) $options->avatarSize;
        // 兼容 Gravatar 风格的头像源（含 ?）和纯路径风格
        if (strpos($base, '?') !== false) {
            $avatarSrc = $base . '&hash=' . $hash . '&s=' . $size;
        } else {
            $avatarSrc = $base . '/' . $hash . '?s=' . $size . '&d=mp';
        }
    } elseif ($defaultAvatar !== '') {
        // 无头像源，使用用户默认头像
        $avatarSrc = $defaultAvatar;
    } else {
        // 都没配置，使用主题默认用户头像
        $avatarSrc = $themeUrl . '/images/default_avatar.png';
    }

    $size = (int) $options->avatarSize;
    $defaultAvatarUrl = $defaultAvatar !== '' ? $defaultAvatar : ($themeUrl . '/images/default_avatar.png');
    $avatarHtml = '<img class="avatar" src="' . htmlspecialchars($avatarSrc) . '"'
        . ' onerror="this.onerror=null;this.src=\'' . htmlspecialchars($defaultAvatarUrl, ENT_QUOTES) . '\'"'
        . ' alt="' . htmlspecialchars($comment->author) . '"'
        . ' width="' . $size . '" height="' . $size . '" />';

    // CSS 类
    $commentClass = '';
    if ($comment->authorId) {
        $commentClass = $isOwner ? ' comment-by-author' : ' comment-by-user';
    }
    if ($comment->levels > 0) {
        $levelClass = ' comment-child';
        $levelClass .= ($comment->levels % 2 === 1) ? ' comment-level-odd' : ' comment-level-even';
    } else {
        $levelClass = ' comment-parent';
    }
    $seq = $comment->levels <= 0 ? $comment->sequence : $comment->order;
    $altClass = ($seq % 2 === 1) ? ' comment-odd' : ' comment-even';
    static $commentAuthorCache = [];
    $currentCommentId = isset($comment->coid) ? (int) $comment->coid : 0;
    if ($currentCommentId > 0 && !isset($commentAuthorCache[$currentCommentId])) {
        $commentAuthorCache[$currentCommentId] = (string) ($comment->author ?? '');
    }
    $replyToAuthor = '';
    if ((int) $comment->levels > 0) {
        $parentId = isset($comment->parent) ? (int) $comment->parent : 0;
        if ($parentId > 0) {
            static $parentAuthorCache = [];
            if (isset($commentAuthorCache[$parentId])) {
                $parentAuthorCache[$parentId] = $commentAuthorCache[$parentId];
            } elseif (!array_key_exists($parentId, $parentAuthorCache)) {
                try {
                    $db = \Typecho\Db::get();
                    $parentComment = $db->fetchRow(
                        $db->select('author')->from('table.comments')->where('coid = ?', $parentId)->limit(1)
                    );
                    $parentAuthorCache[$parentId] = isset($parentComment['author']) ? (string) $parentComment['author'] : '';
                } catch (\Throwable $e) {
                    $parentAuthorCache[$parentId] = '';
                }
            }
            $replyToAuthor = $parentAuthorCache[$parentId];
        }
    }
    ob_start();
    $comment->content();
    $commentContentHtml = (string) ob_get_clean();
    if ($replyToAuthor !== '') {
        $replyPrefix = '<span class="comment-reply-target">@'
            . htmlspecialchars($replyToAuthor, ENT_QUOTES, 'UTF-8')
            . '</span> ';
        $replacedCount = 0;
        $replacedHtml = preg_replace('/(<p\b[^>]*>)/i', '$1' . $replyPrefix, $commentContentHtml, 1, $replacedCount);
        if (is_string($replacedHtml)) {
            $commentContentHtml = $replacedCount > 0 ? $replacedHtml : ($replyPrefix . $commentContentHtml);
        } else {
            $commentContentHtml = $replyPrefix . $commentContentHtml;
        }
    }
    ?>
    <li itemscope itemtype="http://schema.org/UserComments" id="<?php $comment->theId(); ?>"
        class="comment-body<?php echo $levelClass . $altClass . $commentClass; ?>">
        <div class="comment-author" itemprop="creator" itemscope itemtype="http://schema.org/Person">
            <span itemprop="image"><?php echo $avatarHtml; ?></span>
            <cite class="fn" itemprop="name"><?php $comment->author(); ?></cite>
            <?php if ($isAdmin): ?><span class="comment-badge badge-owner">站长</span><?php endif; ?>
            <?php if ($isPostAuthor): ?><span class="comment-badge badge-author">作者</span><?php endif; ?>
        </div>
        <div class="comment-meta">
            <a href="<?php $comment->permalink(); ?>">
                <time itemprop="commentTime" datetime="<?php $comment->date('c'); ?>">
                    <?php $comment->date($options->dateFormat); ?>
                </time>
            </a>
            <?php if ('approved' !== $comment->status): ?>
                <em class="comment-awaiting-moderation"><?php $options->commentStatus(); ?></em>
            <?php endif; ?>
        </div>
        <div class="comment-content" itemprop="commentText">
            <?php echo $commentContentHtml; ?>
        </div>
        <div class="comment-reply">
            <?php $comment->reply($options->replyWord); ?>
        </div>
        <?php if ($comment->children): ?>
            <div class="comment-children" itemprop="discusses">
                <?php $comment->threadedComments(); ?>
            </div>
        <?php endif; ?>
    </li>
    <?php
}

function themeConfig($form)
{
    // ── 1. 站点 Favicon ──────────────────────────────────────────────────
    $faviconUrl = new \Typecho\Widget\Helper\Form\Element\Text(
        'faviconUrl',
        null,
        null,
        _t('站点 Favicon'),
        _t('浏览器 TAB 左侧小图标，支持图片 URL 或 base64 字符串。'
            . '留空使用主题默认图 <code>images/favicon.png</code>')
    );
    $form->addInput($faviconUrl);

    // ── 2. 站点 LOGO ─────────────────────────────────────────────────────
    $logoUrl = new \Typecho\Widget\Helper\Form\Element\Text(
        'logoUrl',
        null,
        null,
        _t('站点 LOGO'),
        _t('页面头部中央图片，支持图片 URL 或 base64 字符串。'
            . '留空使用主题默认图 <code>images/logo.png</code>')
    );
    $form->addInput($logoUrl);

    // ── 3. 头像源地址 ─────────────────────────────────────────────────────
    $avatarSource = new \Typecho\Widget\Helper\Form\Element\Text(
        'avatarSource',
        null,
        null,
        _t('头像源地址'),
        _t('评论头像的来源地址，留空则不使用头像源。'
            . '填写 Gravatar 兼容的镜像根地址即可，例如：<br>'
            . '<code>https://cravatar.cn/avatar</code>（国内推荐）<br>'
            . '<code>https://www.gravatar.com/avatar</code>（Gravatar 官方，国内不可用）')
    );
    $form->addInput($avatarSource);

    // ── 4. 站长头像 ───────────────────────────────────────────────────────
    $ownerAvatar = new \Typecho\Widget\Helper\Form\Element\Text(
        'ownerAvatar',
        null,
        null,
        _t('站长头像'),
        _t('站长在评论区显示的头像，支持图片 URL 或 base64 字符串。'
            . '留空使用主题默认图 <code>images/avatar.png</code>')
    );
    $form->addInput($ownerAvatar);

    // ── 5. 用户默认头像 ───────────────────────────────────────────────────
    $defaultAvatar = new \Typecho\Widget\Helper\Form\Element\Text(
        'defaultAvatar',
        null,
        null,
        _t('用户默认头像'),
        _t('其他用户在评论区显示的默认头像，支持图片 URL 或 base64 字符串。'
            . '配置了头像源时优先使用头像源，头像源也未配置时才使用此图。'
            . '留空使用主题默认图 <code>images/default_avatar.png</code>')
    );
    $form->addInput($defaultAvatar);

    // ── 代码高亮样式 ──────────────────────────────────────────────────────
    $hljsLightTheme = new \Typecho\Widget\Helper\Form\Element\Select(
        'hljsLightTheme',
        [
            'github'          => 'GitHub（默认）',
            'atom-one-light'  => 'Atom One Light',
            'vs'              => 'Visual Studio',
            'xcode'           => 'Xcode',
            'googlecode'      => 'Google Code',
            'idea'            => 'IntelliJ IDEA',
            'intellij-light'  => 'IntelliJ Light',
            'rainbow'         => 'Rainbow',
            'solarized-light' => 'Solarized Light',
            'gruvbox-light'   => 'Gruvbox Light',
            'base16/one-light'=> 'Base16 One Light',
            'base16/atelier-dune-light' => 'Base16 Atelier Dune Light',
        ],
        'github',
        _t('代码高亮样式（亮色模式）'),
        null
    );
    $form->addInput($hljsLightTheme);

    $hljsDarkTheme = new \Typecho\Widget\Helper\Form\Element\Select(
        'hljsDarkTheme',
        [
            'github-dark'         => 'GitHub Dark（默认）',
            'atom-one-dark'       => 'Atom One Dark',
            'monokai'             => 'Monokai',
            'nord'                => 'Nord',
            'tokyo-night-dark'    => 'Tokyo Night Dark',
            'dracula'             => 'Dracula',
            'gruvbox-dark'        => 'Gruvbox Dark',
            'agate'               => 'Agate',
            'androidstudio'       => 'Android Studio',
            'solarized-dark'      => 'Solarized Dark',
            'base16/one-dark-pro' => 'Base16 One Dark Pro',
            'base16/monokai'      => 'Base16 Monokai',
            'a11y-dark'           => 'A11y Dark（无障碍高对比）',
        ],
        'github-dark',
        _t('代码高亮样式（暗色模式）'),
        _t('可在 <a href="https://highlightjs.org/demo" target="_blank" rel="noopener">highlight.js 官方演示页</a> 预览所有主题效果。')
    );
    $form->addInput($hljsDarkTheme);

    $codeCollapseThreshold = new \Typecho\Widget\Helper\Form\Element\Number(
        'codeCollapseThreshold',
        null,
        40,
        _t('代码折叠阈值（行）'),
        _t('代码行数超过此值时自动折叠，设为 0 则禁用折叠功能。')
    );
    $form->addInput($codeCollapseThreshold);

    $codeCollapseLines = new \Typecho\Widget\Helper\Form\Element\Number(
        'codeCollapseLines',
        null,
        10,
        _t('折叠后显示行数'),
        _t('折叠状态下保留显示的行数。')
    );
    $form->addInput($codeCollapseLines);

    // ── 功能开关 ──────────────────────────────────────────────────────────
    $siteFeatures = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'siteFeatures',
        [
            'enableSearch'      => _t('启用搜索功能'),
            'enableColorSwitch' => _t('启用深/浅模式切换'),
            'enableCatalog'     => _t('启用文章目录'),
            'enablePrevNext'    => _t('启用上一篇/下一篇导航'),
        ],
        ['enableSearch', 'enableColorSwitch', 'enableCatalog', 'enablePrevNext'],
        _t('功能开关')
    );
    $form->addInput($siteFeatures->multiMode());

    // ── 社交 / 页脚 / 友链 ────────────────────────────────────────────────
    $socialLinks = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'socialLinks',
        null,
        null,
        _t('社交链接'),
        _t('图标示例：Github[icon-github]、QQ[icon-qq]、微信[icon-wechat]、Email[icon-envelope]。')
    );
    $socialLinks->input->setAttribute(
        'placeholder',
        "Github|icon-github|https://github.com"
    );
    $form->addInput($socialLinks);

    $footerInfo = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'footerInfo',
        null,
        null,
        _t('页脚信息'),
        _t('页脚显示的额外信息，支持 HTML')
    );
    $form->addInput($footerInfo);

    $friends = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'friends',
        null,
        null,
        _t('友情链接'),
        _t('格式：昵称|链接|描述，每行一个')
    );
    $friends->input->setAttribute(
        'placeholder',
        "Oranges 原作者|https://github.com/zchengsite/hexo-theme-oranges|Hexo Oranges 原主题作者"
    );
    $form->addInput($friends);

    // ── SMTP 配置 ────────────────────────────────────────────────────────
    $enableCommentMailNotify = new \Typecho\Widget\Helper\Form\Element\Radio(
        'enableCommentMailNotify',
        ['0' => _t('关闭'), '1' => _t('开启')],
        '0',
        _t('是否开启评论邮件通知'),
        _t('开启后可使用下方 SMTP 配置发送评论邮件通知')
    );
    $form->addInput($enableCommentMailNotify);

    $smtpHost = new \Typecho\Widget\Helper\Form\Element\Text(
        'smtpHost',
        null,
        null,
        _t('邮件服务器地址'),
        _t('SMTP 服务器地址，例如：smtp.qq.com')
    );
    $form->addInput($smtpHost);

    $smtpSecure = new \Typecho\Widget\Helper\Form\Element\Select(
        'smtpSecure',
        [
            'none' => _t('不加密'),
            'ssl'  => _t('SSL'),
            'tls'  => _t('TLS'),
        ],
        'ssl',
        _t('加密方式'),
        _t('根据邮箱服务商要求选择加密方式')
    );
    $form->addInput($smtpSecure);

    $smtpPort = new \Typecho\Widget\Helper\Form\Element\Number(
        'smtpPort',
        null,
        465,
        _t('邮件服务器端口号'),
        _t('常见端口：SSL 为 465，TLS 为 587')
    );
    $form->addInput($smtpPort);

    $smtpFromEmail = new \Typecho\Widget\Helper\Form\Element\Text(
        'smtpFromEmail',
        null,
        null,
        _t('发信人邮箱'),
        _t('用于 SMTP 登录与发信的邮箱地址')
    );
    $form->addInput($smtpFromEmail);

    $smtpAuthCode = new \Typecho\Widget\Helper\Form\Element\Password(
        'smtpAuthCode',
        null,
        null,
        _t('邮箱授权码'),
        _t('填写邮箱服务商提供的 SMTP 授权码')
    );
    $form->addInput($smtpAuthCode);

    $commentMailQueueScanInterval = new \Typecho\Widget\Helper\Form\Element\Number(
        'commentMailQueueScanInterval',
        null,
        60,
        _t('队列扫描频率（秒）'),
        _t('发信队列扫描频率，未审核的评论不会进行邮件通知，每隔默认 60 秒（1 分钟）向已审核未通知的评论进行邮件通知')
    );
    $form->addInput($commentMailQueueScanInterval);

    $commentMailRetryCooldown = new \Typecho\Widget\Helper\Form\Element\Number(
        'commentMailRetryCooldown',
        null,
        1800,
        _t('发送失败冷却（秒）'),
        _t('发送失败后再次重试的等待时长，默认 1800 秒（30 分钟）')
    );
    $form->addInput($commentMailRetryCooldown);

    $commentMailMaxRetryCount = new \Typecho\Widget\Helper\Form\Element\Number(
        'commentMailMaxRetryCount',
        null,
        10,
        _t('失败最大重试次数'),
        _t('同一任务失败次数超过该值后将自动丢弃，默认 10 次')
    );
    $form->addInput($commentMailMaxRetryCount);

    // ── 分组导航注入 ─────────────────────────────────────────────────────
    // 各分组配置项的 name 列表（顺序决定分组归属）
    $groups = [
        'site'  => ['label' => '网站管理',   'icon' => '<svg viewBox="0 0 16 16" fill="currentColor" width="15" height="15"><path d="M8 0a8 8 0 1 0 0 16A8 8 0 0 0 8 0zm0 1.5a6.5 6.5 0 1 1 0 13A6.5 6.5 0 0 1 8 1.5zm0 2a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9zm0 1.5a3 3 0 1 1 0 6 3 3 0 0 1 0-6z"/></svg>', 'names' => ['siteFeatures','socialLinks','footerInfo','friends']],
        'media' => ['label' => '图片管理',   'icon' => '<svg viewBox="0 0 16 16" fill="currentColor" width="15" height="15"><path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h11A1.5 1.5 0 0 1 15 2.5v11a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 1 13.5v-11zM2.5 2a.5.5 0 0 0-.5.5v11a.5.5 0 0 0 .5.5h11a.5.5 0 0 0 .5-.5V2.5a.5.5 0 0 0-.5-.5h-11zM5.5 5a.5.5 0 1 0 1 0 .5.5 0 0 0-1 0zm2.5 0a.5.5 0 1 0 1 0 .5.5 0 0 0-1 0zm-5 2.5 3-3 3 3 2-2 2 2v4H3V7.5z"/></svg>', 'names' => ['faviconUrl','logoUrl','avatarSource','ownerAvatar','defaultAvatar']],
        'code'  => ['label' => '代码块样式', 'icon' => '<svg viewBox="0 0 16 16" fill="currentColor" width="15" height="15"><path d="M5.854 4.146a.5.5 0 0 1 0 .708L2.707 8l3.147 3.146a.5.5 0 0 1-.708.708l-3.5-3.5a.5.5 0 0 1 0-.708l3.5-3.5a.5.5 0 0 1 .708 0zm4.292 0a.5.5 0 0 0 0 .708L13.293 8l-3.147 3.146a.5.5 0 0 0 .708.708l3.5-3.5a.5.5 0 0 0 0-.708l-3.5-3.5a.5.5 0 0 0-.708 0z"/></svg>', 'names' => ['hljsLightTheme','hljsDarkTheme','codeCollapseThreshold','codeCollapseLines']],
        'smtp'  => ['label' => 'SMTP配置',  'icon' => '<svg viewBox="0 0 16 16" fill="currentColor" width="15" height="15"><path d="M1.75 3A1.75 1.75 0 0 0 0 4.75v6.5C0 12.216.784 13 1.75 13h12.5A1.75 1.75 0 0 0 16 11.25v-6.5A1.75 1.75 0 0 0 14.25 3H1.75zm0 1h12.5a.75.75 0 0 1 .75.75v.445L8.26 8.958a.5.5 0 0 1-.52 0L1 5.195V4.75A.75.75 0 0 1 1.75 4zm-.75 2.326 6.26 3.58a1.5 1.5 0 0 0 1.48 0L15 6.326v4.924a.75.75 0 0 1-.75.75H1.75a.75.75 0 0 1-.75-.75V6.326z"/></svg>', 'names' => ['enableCommentMailNotify','smtpHost','smtpSecure','smtpPort','smtpFromEmail','smtpAuthCode','commentMailQueueScanInterval','commentMailRetryCooldown','commentMailMaxRetryCount']],
    ];

    // 将分组数据序列化为 JSON，供 JS 消费
    $groupsJson = json_encode($groups, JSON_UNESCAPED_UNICODE);

    $script = new \Typecho\Widget\Helper\Layout('script');
    $script->html(<<<JS
(function () {
    var groups = {$groupsJson};

    // 找到表单容器（所有 .typecho-option 的公共父级）
    var form = document.querySelector('.typecho-config-form, form[method="post"]');
    if (!form) return;

    // ── 1. 构建 name→element 映射 ──
    var nameMap = {};
    document.querySelectorAll('[id^="typecho-option-item-"]').forEach(function (el) {
        // id 格式: typecho-option-item-{name}-{n}
        var m = el.id.match(/^typecho-option-item-(.+)-\d+\$/);
        if (m) nameMap[m[1]] = el;
    });

    // ── 2. 找提交按钮行（保持在最后）──
    var submitRow = form.querySelector('.typecho-option-fix, .typecho-option:last-child');

    // ── 3. 外层布局：左导航 + 右内容区 ──
    var layout = document.createElement('div');
    layout.id = 'oranges-settings-layout';

    var nav = document.createElement('ul');
    nav.id = 'oranges-settings-nav';

    var content = document.createElement('div');
    content.id = 'oranges-settings-content';

    layout.appendChild(nav);
    layout.appendChild(content);

    // 父列容器全宽（消除 col-tb-8 col-tb-offset-2 的两侧空白）
    var col = form.closest('[class*="col-tb-"]') || form.parentElement;
    if (col) {
        col.style.cssText = 'width:100%;margin-left:0;max-width:none;float:none;';
    }

    // 将 layout 插入到 form 内（在提交按钮前）
    var allOptions = form.querySelectorAll('[id^="typecho-option-item-"]');
    var firstOption = allOptions[0];
    form.insertBefore(layout, firstOption);

    // ── 4. 按分组构建面板并移动节点 ──
    var firstGroup = true;
    Object.keys(groups).forEach(function (key) {
        var g = groups[key];

        // 导航项
        var li = document.createElement('li');
        li.className = 'oranges-nav-item' + (firstGroup ? ' active' : '');
        li.dataset.group = key;
        li.innerHTML = '<span class="oranges-nav-icon">' + g.icon + '</span>' + g.label;
        nav.appendChild(li);

        // 面板
        var panel = document.createElement('div');
        panel.className = 'oranges-settings-panel' + (firstGroup ? ' active' : '');
        panel.id = 'oranges-panel-' + key;
        content.appendChild(panel);

        g.names.forEach(function (name) {
            var el = nameMap[name];
            if (el) panel.appendChild(el);
        });

        firstGroup = false;
    });

    // ── 5. 导航点击切换 ──
    nav.addEventListener('click', function (e) {
        var li = e.target.closest('.oranges-nav-item');
        if (!li) return;
        nav.querySelectorAll('.oranges-nav-item').forEach(function (n) { n.classList.remove('active'); });
        content.querySelectorAll('.oranges-settings-panel').forEach(function (p) { p.classList.remove('active'); });
        li.classList.add('active');
        document.getElementById('oranges-panel-' + li.dataset.group).classList.add('active');
    });
})();
JS
    );
    $form->addItem($script);

    $style = new \Typecho\Widget\Helper\Layout('style');
    $style->html(<<<CSS
/* ── Oranges 主题设置页分组导航 ── */
#oranges-settings-layout {
    display: flex;
    gap: 0;
    align-items: flex-start;
    margin-top: 10px;
}
#oranges-settings-nav {
    flex: 0 0 200px;
    list-style: none;
    margin: 0;
    padding: 0;
    border-right: 1px solid #e5e7eb;
    position: sticky;
    top: 60px;
}
.oranges-nav-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 11px 16px;
    font-size: 13px;
    color: #555;
    cursor: pointer;
    border-left: 3px solid transparent;
    transition: background .15s, color .15s, border-color .15s;
    white-space: nowrap;
    margin: 0;
}
.oranges-nav-item:hover {
    background: #f5f5f5;
    color: #333;
}
.oranges-nav-item.active {
    border-left-color: #f60;
    background: #fff7f0;
    color: #f60;
    font-weight: 600;
}
.oranges-nav-icon {
    display: flex;
    align-items: center;
    flex-shrink: 0;
    opacity: .75;
}
#oranges-settings-content {
    flex: 1;
    min-width: 0;
    padding-left: 24px;
}
.oranges-settings-panel {
    display: none;
}
.oranges-settings-panel.active {
    display: block;
}
CSS
    );
    $form->addItem($style);
}

function themePageFields($layout)
{
    $pageType = new \Typecho\Widget\Helper\Form\Element\Select(
        'pageType',
        [
            ''           => _t('普通文章'),
            'about'      => _t('关于页'),
            'friends'    => _t('友链页'),
            'archives'   => _t('归档页'),
            'tags'       => _t('标签页'),
            'categories' => _t('分类页'),
        ],
        '',
        _t('页面类型'),
        _t('选择页面类型用于特殊页面展示')
    );
    $layout->addItem($pageType);
}

function getFriends()
{
    $options = \Typecho\Widget::widget('Widget_Options');
    $friends = isset($options->friends) ? $options->friends : '';
    if (empty($friends)) {
        return [];
    }
    $result = [];
    foreach (explode("\n", trim($friends)) as $line) {
        $parts = explode('|', trim($line));
        if (count($parts) >= 2) {
            $result[] = [
                'nickname' => trim($parts[0]),
                'site'     => trim($parts[1]),
                'meta'     => isset($parts[2]) ? trim($parts[2]) : '',
            ];
        }
    }
    return $result;
}

function getSocialLinks()
{
    $options = \Typecho\Widget::widget('Widget_Options');
    $links = isset($options->socialLinks) ? $options->socialLinks : '';
    if (empty($links)) {
        return [];
    }
    $result = [];
    foreach (explode("\n", trim($links)) as $line) {
        $parts = explode('|', trim($line));
        if (count($parts) >= 3) {
            $result[] = [
                'name' => trim($parts[0]),
                'icon' => trim($parts[1]),
                'path' => trim($parts[2]),
            ];
        }
    }
    return $result;
}

function themeInit($archive)
{
    orangesMaybeProcessPendingCommentMailQueue();
}

const ORANGES_COMMENT_MAIL_QUEUE_SCAN_INTERVAL = 60;
const ORANGES_COMMENT_MAIL_RETRY_COOLDOWN = 1800;
const ORANGES_COMMENT_MAIL_MAX_RETRY_COUNT = 10;

function orangesMaybeProcessPendingCommentMailQueue()
{
    if (!orangesIsCommentMailNotifyEnabled()) {
        return;
    }

    $now = time();
    $nextRunAt = orangesLoadPendingCommentMailNextRunAt();
    if ($nextRunAt > $now) {
        return;
    }

    orangesSavePendingCommentMailNextRunAt($now + orangesGetCommentMailQueueScanInterval());
    orangesProcessPendingCommentMailQueue();
}

function orangesHandleFinishCommentMail($commentWidget)
{
    if (!orangesIsCommentMailNotifyEnabled()) {
        return;
    }

    try {
        $coid = (int) ($commentWidget->coid ?? 0);
        if ($coid <= 0) {
            return;
        }

        $comment = orangesGetCommentById($coid);
        if (empty($comment)) {
            return;
        }

        orangesNotifyOwnerByComment($comment);

        if (($comment['status'] ?? '') === 'approved') {
            orangesTrySendReplyNotify($comment);
            return;
        }

        if (($comment['status'] ?? '') === 'waiting' && orangesCanReplyNotify($comment)) {
            orangesEnqueuePendingCommentMail((int) $comment['coid']);
        }
    } catch (\Throwable $e) {
        // 发信逻辑异常不影响评论流程
    }
}

function orangesProcessPendingCommentMailQueue()
{
    if (!orangesIsCommentMailNotifyEnabled()) {
        return;
    }

    $queue = orangesLoadPendingCommentMailQueue();
    if (empty($queue)) {
        return;
    }

    $changed = false;
    $processed = 0;
    $now = time();

    foreach (array_keys($queue) as $coid) {
        if ($processed >= 20) {
            break;
        }
        $processed++;

        $item = orangesNormalizePendingCommentMailQueueItem($queue[$coid] ?? null);
        $nextRetryAt = (int) ($item['nextRetryAt'] ?? 0);
        $retryCount = (int) ($item['retryCount'] ?? 0);

        if ($nextRetryAt > $now) {
            continue;
        }

        $comment = orangesGetCommentById((int) $coid);
        if (empty($comment)) {
            unset($queue[$coid]);
            $changed = true;
            continue;
        }

        $status = (string) ($comment['status'] ?? '');
        if ($status === 'approved') {
            $result = orangesTrySendReplyNotify($comment);
            if ($result === 'retry') {
                $retryCount++;
                if ($retryCount > orangesGetCommentMailMaxRetryCount()) {
                    unset($queue[$coid]);
                    $changed = true;
                } else {
                    $queue[$coid] = [
                        'nextRetryAt' => $now + orangesGetCommentMailRetryCooldown(),
                        'retryCount' => $retryCount,
                    ];
                    $changed = true;
                }
            } else {
                unset($queue[$coid]);
                $changed = true;
            }
        } elseif ($status !== 'waiting') {
            unset($queue[$coid]);
            $changed = true;
        }
    }

    if ($changed) {
        orangesSavePendingCommentMailQueue($queue);
    }
}

function orangesIsCommentMailNotifyEnabled()
{
    $options = \Typecho\Widget::widget('Widget_Options');
    return isset($options->enableCommentMailNotify) && (string) $options->enableCommentMailNotify === '1';
}

function orangesGetCommentById(int $coid): array
{
    if ($coid <= 0) {
        return [];
    }

    try {
        $db = \Typecho\Db::get();
        $comment = $db->fetchRow(
            $db->select()->from('table.comments')->where('coid = ?', $coid)->limit(1)
        );
        if (empty($comment)) {
            return [];
        }

        $post = $db->fetchRow(
            $db->select('title')->from('table.contents')->where('cid = ?', (int) $comment['cid'])->limit(1)
        );
        $comment['postTitle'] = isset($post['title']) ? (string) $post['title'] : '';

        return $comment;
    } catch (\Throwable $e) {
        return [];
    }
}

function orangesGetCommentPermalink(array $comment): string
{
    $options = \Typecho\Widget::widget('Widget_Options');
    $fallbackUrl = (string) ($options->index ?? $options->siteUrl ?? '');

    $coid = isset($comment['coid']) ? (int) $comment['coid'] : 0;
    $cid = isset($comment['cid']) ? (int) $comment['cid'] : 0;
    if ($coid <= 0 || $cid <= 0) {
        return $fallbackUrl;
    }

    try {
        $path = '';
        $articleUrl = '';

        // 优先走 Typecho 核心 Archive 的 permalink/path 计算逻辑
        try {
            $archive = \Widget\Archive::alloc('type=single', ['cid' => $cid], false);
            if ($archive && $archive->have()) {
                $articleUrl = trim((string) $archive->permalink);
                $path = trim((string) $archive->path);
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // Archive 获取失败时再回退到 table.contents.path
        if ($articleUrl === '' || $path === '') {
            $db = \Typecho\Db::get();
            $content = $db->fetchRow(
                $db->select('path')->from('table.contents')->where('cid = ?', $cid)->limit(1)
            );
            $dbPath = isset($content['path']) ? trim((string) $content['path']) : '';
            if ($path === '') {
                $path = $dbPath;
            }
            if ($articleUrl === '' && $dbPath !== '') {
                $articleUrl = \Typecho\Common::url($dbPath, $options->index);
            }
        }

        if ($articleUrl === '') {
            return $fallbackUrl;
        }

        // 第一层：文章地址
        $resultUrl = $articleUrl;

        $commentsPageBreak = !empty($options->commentsPageBreak);
        $commentPage = orangesGetCommentPageNumber($comment, $options);

        // 第二层：评论页地址
        if ($commentsPageBreak && $commentPage > 0 && $path !== '') {
            try {
                $pageUrl = \Typecho\Router::url('comment_page', [
                    'permalink' => $path,
                    'commentPage' => $commentPage
                ], $options->index);
                if (is_string($pageUrl) && $pageUrl !== '') {
                    $resultUrl = $pageUrl;
                }
            } catch (\Throwable $e) {
                // 回退文章地址
            }
        }

        // 第三层：精确评论位置（分页开启时需先拿到页码）
        if ($coid > 0 && (!$commentsPageBreak || $commentPage > 0)) {
            return $resultUrl . '#comment-' . $coid;
        }

        return $resultUrl;
    } catch (\Throwable $e) {
        return $fallbackUrl;
    }
}

function orangesGetCommentPageNumber(array $comment, $options): int
{
    $cid = isset($comment['cid']) ? (int) $comment['cid'] : 0;
    $coid = isset($comment['coid']) ? (int) $comment['coid'] : 0;
    if ($cid <= 0 || $coid <= 0) {
        return 0;
    }

    if (empty($options->commentsPageBreak)) {
        return 1;
    }

    $pageSize = (int) ($options->commentsPageSize ?? 0);
    if ($pageSize <= 0) {
        return 0;
    }

    $order = strtoupper((string) ($options->commentsOrder ?? 'ASC'));
    $order = $order === 'DESC' ? 'DESC' : 'ASC';

    $showCommentOnly = !empty($options->commentsShowCommentOnly);
    $threaded = !empty($options->commentsThreaded);

    try {
        $db = \Typecho\Db::get();
        $targetCoid = $threaded ? orangesGetCommentThreadRootId($comment) : $coid;
        if ($targetCoid <= 0) {
            return 0;
        }

        $select = $db->select(['COUNT(coid)' => 'num'])
            ->from('table.comments')
            ->where('cid = ? AND status = ?', $cid, 'approved');

        if ($threaded) {
            $select->where('parent = ?', 0);
        }

        if ($showCommentOnly) {
            $select->where('type = ?', 'comment');
        }

        if ($order === 'DESC') {
            $select->where('coid >= ?', $targetCoid);
        } else {
            $select->where('coid <= ?', $targetCoid);
        }

        $countRow = $db->fetchObject($select);
        $count = isset($countRow->num) ? (int) $countRow->num : 0;
        if ($count <= 0) {
            return 0;
        }

        return (int) ceil($count / $pageSize);
    } catch (\Throwable $e) {
        return 0;
    }
}

function orangesGetCommentThreadRootId(array $comment): int
{
    $cid = isset($comment['cid']) ? (int) $comment['cid'] : 0;
    $coid = isset($comment['coid']) ? (int) $comment['coid'] : 0;
    $parent = isset($comment['parent']) ? (int) $comment['parent'] : 0;

    if ($cid <= 0 || $coid <= 0) {
        return 0;
    }

    if ($parent <= 0) {
        return $coid;
    }

    try {
        $db = \Typecho\Db::get();
        $current = $coid;
        $maxDepth = 20;

        while ($parent > 0 && $maxDepth > 0) {
            $row = $db->fetchRow(
                $db->select('coid', 'cid', 'parent')
                    ->from('table.comments')
                    ->where('coid = ?', $parent)
                    ->limit(1)
            );

            if (empty($row)) {
                break;
            }

            if ((int) ($row['cid'] ?? 0) !== $cid) {
                break;
            }

            $current = (int) ($row['coid'] ?? $current);
            $parent = (int) ($row['parent'] ?? 0);
            $maxDepth--;
        }

        return $current;
    } catch (\Throwable $e) {
        return $coid;
    }
}

function orangesGetCommentOwner(array $comment): array
{
    $ownerId = isset($comment['ownerId']) ? (int) $comment['ownerId'] : 0;
    $owner = ['uid' => 0, 'screenName' => '', 'mail' => ''];

    if ($ownerId > 0) {
        try {
            $db = \Typecho\Db::get();
            $row = $db->fetchRow(
                $db->select('uid', 'screenName', 'mail')->from('table.users')->where('uid = ?', $ownerId)->limit(1)
            );
            if (!empty($row)) {
                $owner = [
                    'uid' => (int) ($row['uid'] ?? 0),
                    'screenName' => (string) ($row['screenName'] ?? ''),
                    'mail' => (string) ($row['mail'] ?? ''),
                ];
            }
        } catch (\Throwable $e) {
            // ignore
        }
    }

    $options = \Typecho\Widget::widget('Widget_Options');
    if ($owner['screenName'] === '') {
        $owner['screenName'] = (string) ($options->title ?? '站长');
    }
    if ($owner['mail'] === '') {
        $owner['mail'] = (string) ($options->smtpFromEmail ?? '');
    }

    return $owner;
}

function orangesGetParentComment(array $comment): array
{
    $parentId = isset($comment['parent']) ? (int) $comment['parent'] : 0;
    if ($parentId <= 0) {
        return [];
    }

    try {
        $db = \Typecho\Db::get();
        $parent = $db->fetchRow(
            $db->select('coid', 'author', 'mail')->from('table.comments')->where('coid = ?', $parentId)->limit(1)
        );
        if (empty($parent)) {
            return [];
        }
        return $parent;
    } catch (\Throwable $e) {
        return [];
    }
}

function orangesCanReplyNotify(array $comment): bool
{
    $parent = orangesGetParentComment($comment);
    if (empty($parent)) {
        return false;
    }

    $targetMail = orangesNormalizeMail($parent['mail'] ?? '');
    if ($targetMail === '') {
        return false;
    }

    $authorMail = orangesNormalizeMail($comment['mail'] ?? '');
    if ($authorMail !== '' && $authorMail === $targetMail) {
        return false;
    }

    $owner = orangesGetCommentOwner($comment);
    $ownerMail = orangesNormalizeMail($owner['mail'] ?? '');
    if ($ownerMail !== '' && $ownerMail === $targetMail) {
        return false;
    }

    return true;
}

function orangesNotifyOwnerByComment(array $comment)
{
    $owner = orangesGetCommentOwner($comment);
    $ownerMail = orangesNormalizeMail($owner['mail'] ?? '');
    if ($ownerMail === '') {
        return;
    }

    $authorMail = orangesNormalizeMail($comment['mail'] ?? '');
    if ($authorMail !== '' && $authorMail === $ownerMail) {
        return;
    }

    $postTitle = (string) ($comment['postTitle'] ?? '');
    if ($postTitle === '') {
        $postTitle = '未命名文章';
    }

    $subject = '【评论提醒】《' . $postTitle . '》收到新评论';
    $body = "您好，站长：\r\n\r\n"
        . "你的文章收到了新评论。\r\n"
        . "文章标题：{$postTitle}\r\n"
        . "评论作者：" . (string) ($comment['author'] ?? '') . "\r\n"
        . "评论邮箱：" . (string) ($comment['mail'] ?? '') . "\r\n"
        . "评论时间：" . date('Y-m-d H:i:s', (int) ($comment['created'] ?? time())) . "\r\n"
        . "评论内容：" . orangesBuildMailCommentText((string) ($comment['text'] ?? '')) . "\r\n"
        . "评论编号：#" . (int) ($comment['coid'] ?? 0) . "\r\n\r\n"
        . "此邮件由 Typecho 主题自动发送。";

    orangesSendMailSafe($ownerMail, (string) ($owner['screenName'] ?? '站长'), $subject, $body);
}

function orangesTrySendReplyNotify(array $comment): string
{
    if (!orangesCanReplyNotify($comment)) {
        return 'skip';
    }

    $parent = orangesGetParentComment($comment);
    if (empty($parent)) {
        return 'skip';
    }

    $targetMail = orangesNormalizeMail($parent['mail'] ?? '');
    if ($targetMail === '') {
        return 'skip';
    }

    $targetName = (string) ($parent['author'] ?? '用户');
    $postTitle = (string) ($comment['postTitle'] ?? '');
    if ($postTitle === '') {
        $postTitle = '未命名文章';
    }

    $subject = '【评论回复提醒】你在《' . $postTitle . '》的评论有新回复';
    $permalink = orangesGetCommentPermalink($comment);
    $permalinkText = $permalink;
    $body = "您好，{$targetName}：\r\n\r\n"
        . "你在文章《{$postTitle}》下的评论收到了新回复。\r\n"
        . "原文地址：{$permalinkText}\r\n"
        . "回复作者：" . (string) ($comment['author'] ?? '') . "\r\n"
        . "回复时间：" . date('Y-m-d H:i:s', (int) ($comment['created'] ?? time())) . "\r\n"
        . "回复内容：" . orangesBuildMailCommentText((string) ($comment['text'] ?? '')) . "\r\n"
        . "\r\n"
        . "此邮件由 Typecho 主题自动发送。";

    $ok = orangesSendMailSafe($targetMail, $targetName, $subject, $body);
    return $ok ? 'sent' : 'retry';
}

function orangesGetSmtpConfig(): array
{
    $options = \Typecho\Widget::widget('Widget_Options');

    $secure = strtolower(trim((string) ($options->smtpSecure ?? 'ssl')));
    if (!in_array($secure, ['none', 'ssl', 'tls'], true)) {
        $secure = 'ssl';
    }

    $port = (int) ($options->smtpPort ?? 0);
    if ($port <= 0) {
        $port = $secure === 'tls' ? 587 : ($secure === 'none' ? 25 : 465);
    }

    $fromName = trim((string) ($options->title ?? ''));
    if ($fromName === '') {
        $fromName = '站点';
    }

    return [
        'host' => trim((string) ($options->smtpHost ?? '')),
        'secure' => $secure,
        'port' => $port,
        'fromName' => $fromName,
        'fromEmail' => trim((string) ($options->smtpFromEmail ?? '')),
        'authCode' => (string) ($options->smtpAuthCode ?? ''),
        'siteUrl' => trim((string) ($options->siteUrl ?? '')),
    ];
}

function orangesSendMailSafe(string $toEmail, string $toName, string $subject, string $body): bool
{
    try {
        return orangesSendMailBySmtp($toEmail, $toName, $subject, $body);
    } catch (\Throwable $e) {
        return false;
    }
}

function orangesSendMailBySmtp(string $toEmail, string $toName, string $subject, string $body): bool
{
    $toEmail = trim($toEmail);
    if ($toEmail === '') {
        return false;
    }

    $config = orangesGetSmtpConfig();
    if (
        $config['host'] === ''
        || $config['fromEmail'] === ''
        || $config['authCode'] === ''
    ) {
        return false;
    }

    $remote = $config['secure'] === 'ssl'
        ? 'ssl://' . $config['host'] . ':' . (int) $config['port']
        : $config['host'] . ':' . (int) $config['port'];

    $fp = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        return false;
    }

    stream_set_timeout($fp, 10);

    if (!orangesSmtpExpect(orangesSmtpRead($fp), [220])) {
        fclose($fp);
        return false;
    }

    $siteHost = parse_url($config['siteUrl'], PHP_URL_HOST);
    if (!$siteHost) {
        $siteHost = 'localhost';
    }

    if (!orangesSmtpCommand($fp, 'EHLO ' . $siteHost, [250])) {
        if (!orangesSmtpCommand($fp, 'HELO ' . $siteHost, [250])) {
            fclose($fp);
            return false;
        }
    }

    if ($config['secure'] === 'tls') {
        if (!orangesSmtpCommand($fp, 'STARTTLS', [220])) {
            fclose($fp);
            return false;
        }
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($fp);
            return false;
        }
        if (!orangesSmtpCommand($fp, 'EHLO ' . $siteHost, [250])) {
            fclose($fp);
            return false;
        }
    }

    if (!orangesSmtpCommand($fp, 'AUTH LOGIN', [334])) {
        fclose($fp);
        return false;
    }
    if (!orangesSmtpCommand($fp, base64_encode($config['fromEmail']), [334])) {
        fclose($fp);
        return false;
    }
    if (!orangesSmtpCommand($fp, base64_encode($config['authCode']), [235])) {
        fclose($fp);
        return false;
    }

    if (!orangesSmtpCommand($fp, 'MAIL FROM:<' . $config['fromEmail'] . '>', [250])) {
        fclose($fp);
        return false;
    }
    if (!orangesSmtpCommand($fp, 'RCPT TO:<' . $toEmail . '>', [250, 251])) {
        fclose($fp);
        return false;
    }
    if (!orangesSmtpCommand($fp, 'DATA', [354])) {
        fclose($fp);
        return false;
    }

    $fromName = orangesMimeHeader($config['fromName']);
    $toName = orangesMimeHeader($toName);
    $subject = orangesMimeHeader($subject);
    $encodedBody = orangesNormalizeMailBody($body);

    $headers = [];
    $headers[] = 'Date: ' . date('r');
    $headers[] = 'From: ' . $fromName . ' <' . $config['fromEmail'] . '>';
    $headers[] = 'To: ' . $toName . ' <' . $toEmail . '>';
    $headers[] = 'Subject: ' . $subject;
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/plain; charset=UTF-8';
    $headers[] = 'Content-Transfer-Encoding: 8bit';

    $raw = implode("\r\n", $headers) . "\r\n\r\n" . $encodedBody . "\r\n.";
    fwrite($fp, $raw . "\r\n");

    $ok = orangesSmtpExpect(orangesSmtpRead($fp), [250]);
    orangesSmtpCommand($fp, 'QUIT', [221, 250]);
    fclose($fp);

    return $ok;
}

function orangesSmtpCommand($fp, string $command, array $expectCodes): bool
{
    fwrite($fp, $command . "\r\n");
    return orangesSmtpExpect(orangesSmtpRead($fp), $expectCodes);
}

function orangesSmtpRead($fp): string
{
    $result = '';
    while (($line = fgets($fp, 515)) !== false) {
        $result .= $line;
        if (strlen($line) >= 4 && $line[3] === ' ') {
            break;
        }
    }
    return $result;
}

function orangesSmtpExpect(string $response, array $expectCodes): bool
{
    $code = (int) substr(trim($response), 0, 3);
    return $code > 0 && in_array($code, $expectCodes, true);
}

function orangesMimeHeader(string $text): string
{
    return '=?UTF-8?B?' . base64_encode($text) . '?=';
}

function orangesNormalizeMailBody(string $body): string
{
    $body = str_replace(["\r\n", "\r"], "\n", $body);
    $lines = explode("\n", $body);
    foreach ($lines as &$line) {
        if (isset($line[0]) && $line[0] === '.') {
            $line = '.' . $line;
        }
    }
    return implode("\r\n", $lines);
}

function orangesBuildMailCommentText(string $text): string
{
    $text = trim(strip_tags($text));
    $text = preg_replace('/\s+/', ' ', $text);
    if ($text === '') {
        return '(无内容)';
    }

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text, 'UTF-8') > 160) {
            return mb_substr($text, 0, 160, 'UTF-8') . '...';
        }
        return $text;
    }

    if (strlen($text) > 160) {
        return substr($text, 0, 160) . '...';
    }

    return $text;
}

function orangesNormalizeMail($mail): string
{
    return strtolower(trim((string) $mail));
}

function orangesLoadPendingCommentMailQueue(): array
{
    try {
        $db = \Typecho\Db::get();
        $row = $db->fetchRow(
            $db->select('value')->from('table.options')->where('name = ? AND user = ?', 'oranges_comment_mail_queue', 0)->limit(1)
        );
        if (empty($row['value'])) {
            return [];
        }

        $data = json_decode((string) $row['value'], true);
        if (!is_array($data)) {
            return [];
        }

        $queue = [];
        foreach ($data as $coid => $item) {
            $id = (int) $coid;
            if ($id > 0) {
                $queue[(string) $id] = orangesNormalizePendingCommentMailQueueItem($item);
            }
        }
        return $queue;
    } catch (\Throwable $e) {
        return [];
    }
}

function orangesSavePendingCommentMailQueue(array $queue)
{
    try {
        $db = \Typecho\Db::get();
        $normalizedQueue = [];
        foreach ($queue as $coid => $item) {
            $id = (int) $coid;
            if ($id <= 0) {
                continue;
            }
            $normalizedQueue[(string) $id] = orangesNormalizePendingCommentMailQueueItem($item);
        }
        $value = json_encode($normalizedQueue, JSON_UNESCAPED_UNICODE);

        $exists = $db->fetchRow(
            $db->select('name')->from('table.options')->where('name = ? AND user = ?', 'oranges_comment_mail_queue', 0)->limit(1)
        );

        if ($exists) {
            $db->query(
                $db->update('table.options')->rows(['value' => $value])->where('name = ? AND user = ?', 'oranges_comment_mail_queue', 0)
            );
        } else {
            $db->query(
                $db->insert('table.options')->rows([
                    'name'  => 'oranges_comment_mail_queue',
                    'user'  => 0,
                    'value' => $value,
                ])
            );
        }
    } catch (\Throwable $e) {
        // ignore
    }
}

function orangesNormalizePendingCommentMailQueueItem($item): array
{
    if (is_array($item)) {
        $nextRetryAt = (int) ($item['nextRetryAt'] ?? 0);
        $retryCount = (int) ($item['retryCount'] ?? 0);
    } else {
        $nextRetryAt = (int) $item;
        $retryCount = 0;
    }

    return [
        'nextRetryAt' => max(0, $nextRetryAt),
        'retryCount' => max(0, $retryCount),
    ];
}

function orangesGetCommentMailQueueScanInterval(): int
{
    $options = \Typecho\Widget::widget('Widget_Options');
    $value = (int) ($options->commentMailQueueScanInterval ?? ORANGES_COMMENT_MAIL_QUEUE_SCAN_INTERVAL);
    return max(60, $value);
}

function orangesGetCommentMailRetryCooldown(): int
{
    $options = \Typecho\Widget::widget('Widget_Options');
    $value = (int) ($options->commentMailRetryCooldown ?? ORANGES_COMMENT_MAIL_RETRY_COOLDOWN);
    return max(60, $value);
}

function orangesGetCommentMailMaxRetryCount(): int
{
    $options = \Typecho\Widget::widget('Widget_Options');
    $value = (int) ($options->commentMailMaxRetryCount ?? ORANGES_COMMENT_MAIL_MAX_RETRY_COUNT);
    return max(1, $value);
}

function orangesLoadPendingCommentMailNextRunAt(): int
{
    try {
        $db = \Typecho\Db::get();
        $row = $db->fetchRow(
            $db->select('value')->from('table.options')->where('name = ? AND user = ?', 'oranges_comment_mail_queue_next_run_at', 0)->limit(1)
        );
        if (empty($row['value'])) {
            return 0;
        }
        return max(0, (int) $row['value']);
    } catch (\Throwable $e) {
        return 0;
    }
}

function orangesSavePendingCommentMailNextRunAt(int $nextRunAt)
{
    try {
        $db = \Typecho\Db::get();
        $value = (string) max(0, $nextRunAt);

        $exists = $db->fetchRow(
            $db->select('name')->from('table.options')->where('name = ? AND user = ?', 'oranges_comment_mail_queue_next_run_at', 0)->limit(1)
        );

        if ($exists) {
            $db->query(
                $db->update('table.options')->rows(['value' => $value])->where('name = ? AND user = ?', 'oranges_comment_mail_queue_next_run_at', 0)
            );
        } else {
            $db->query(
                $db->insert('table.options')->rows([
                    'name'  => 'oranges_comment_mail_queue_next_run_at',
                    'user'  => 0,
                    'value' => $value,
                ])
            );
        }
    } catch (\Throwable $e) {
        // ignore
    }
}

function orangesEnqueuePendingCommentMail(int $coid)
{
    if ($coid <= 0) {
        return;
    }

    $queue = orangesLoadPendingCommentMailQueue();
    $key = (string) $coid;
    if (!isset($queue[$key])) {
        $queue[$key] = [
            'nextRetryAt' => time(),
            'retryCount' => 0,
        ];
        orangesSavePendingCommentMailQueue($queue);
    }
}

\Typecho\Plugin::factory('Widget\\Feedback')->finishComment = 'orangesHandleFinishCommentMail';
