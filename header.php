<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<!DOCTYPE HTML>
<html lang="zh-CN" color-mode="light">
<head>
    <meta charset="<?php $this->options->charset(); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title><?php $this->archiveTitle([
            'category' => _t('分类 %s 下的文章'),
            'search'   => _t('包含关键字 %s 的文章'),
            'tag'      => _t('标签 %s 下的文章'),
            'author'   => _t('%s 发布的文章')
        ], '', ' - '); ?><?php $this->options->title(); ?></title>
    
    <!-- SEO Keywords -->
    <?php if ($this->is('post') || $this->is('page')): ?>
    <?php
        $keywords = [];
        // 获取标签
        if ($this->tags) {
            foreach ($this->tags as $tag) {
                $keywords[] = $tag['name'];
            }
        }
        // 获取分类
        if ($this->categories) {
            foreach ($this->categories as $category) {
                $keywords[] = $category['name'];
            }
        }
    ?>
    <?php if (!empty($keywords)): ?>
    <meta name="keywords" content="<?php echo implode(',', $keywords); ?>">
    <?php endif; ?>
    <meta name="description" content="<?php $this->excerpt(150, '...'); ?>">
    <?php elseif ($this->is('category')): ?>
    <meta name="description" content="<?php $this->archiveTitle(); ?> - <?php $this->options->title(); ?>">
    <?php elseif ($this->is('tag')): ?>
    <meta name="keywords" content="<?php $this->archiveTitle(); ?>">
    <meta name="description" content="标签 <?php $this->archiveTitle(); ?> 下的文章 - <?php $this->options->title(); ?>">
    <?php else: ?>
    <meta name="description" content="<?php $this->options->description(); ?>">
    <?php endif; ?>

    <link rel="icon" href="<?php echo $this->options->faviconUrl ? htmlspecialchars($this->options->faviconUrl) : $this->options->themeUrl('images/favicon.png'); ?>">
    <link rel="apple-touch-icon" href="<?php echo $this->options->faviconUrl ? htmlspecialchars($this->options->faviconUrl) : $this->options->themeUrl('images/favicon.png'); ?>">
    
    <!-- RSS Feed -->
    <?php if ($this->options->feedUrl): ?>
    <link rel="alternate" type="application/rss+xml" title="<?php $this->options->title(); ?>" href="<?php $this->options->feedUrl(); ?>">
    <?php else: ?>
    <link rel="alternate" type="application/rss+xml" title="<?php $this->options->title(); ?>" href="<?php $this->options->siteUrl(); ?>feed/">
    <?php endif; ?>
    
    <?php if ($this->is('post') && $this->allow('feed')): ?>
    <link rel="alternate" type="application/rss+xml" title="<?php $this->title(); ?>" href="<?php $this->permalink(); ?>feed/">
    <?php endif; ?>

    <!-- CSS -->
    <link rel="stylesheet" href="<?php $this->options->themeUrl('css/base.css'); ?>">
    <link rel="stylesheet" href="<?php $this->options->themeUrl('css/color-scheme.css'); ?>">
    <link rel="stylesheet" href="<?php $this->options->themeUrl('css/github-markdown.css'); ?>">
    <link rel="stylesheet" href="<?php $this->options->themeUrl('css/style.css'); ?>">
    <!-- Iconfont -->
    <link rel="stylesheet" href="//at.alicdn.com/t/font_1886449_67xjft27j1l.css">

    <!-- jQuery -->
    <script src="<?php $this->options->themeUrl('js/jquery.min.js'); ?>"></script>
    <!-- Fancybox -->
    <link href="<?php $this->options->themeUrl('css/jquery.fancybox.min.css'); ?>" rel="stylesheet">
    <script defer src="<?php $this->options->themeUrl('js/jquery.fancybox.min.js'); ?>"></script>

    <script>
        var html = document.documentElement
        const colorMode = localStorage.getItem('color-mode')
        if (colorMode) {
            document.documentElement.setAttribute('color-mode', colorMode)
        }
    </script>

    <?php if ($this->is('post') || $this->is('page')):
        $hljsBase      = 'https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/';
        $hljsLightSlug = isset($this->options->hljsLightTheme) && $this->options->hljsLightTheme
                         ? $this->options->hljsLightTheme : 'github';
        $hljsDarkSlug  = isset($this->options->hljsDarkTheme)  && $this->options->hljsDarkTheme
                         ? $this->options->hljsDarkTheme  : 'github-dark';
        $hljsLightUrl  = $hljsBase . htmlspecialchars($hljsLightSlug) . '.min.css';
        $hljsDarkUrl   = $hljsBase . htmlspecialchars($hljsDarkSlug)  . '.min.css';
    ?>
    <!-- highlight.js -->
    <link id="hljs-theme" rel="stylesheet" href="<?php echo $hljsLightUrl; ?>">
    <link rel="stylesheet" href="<?php $this->options->themeUrl('css/highlight-override.css'); ?>">
    <script>
        (function() {
            if (localStorage.getItem('color-mode') === 'dark') {
                document.getElementById('hljs-theme').href = '<?php echo $hljsDarkUrl; ?>';
            }
        })();
    </script>
    <?php endif; ?>

    <?php $this->header(); ?>
</head>
<body<?php if ($this->is('page')): ?> class="page-type"<?php endif; ?>>
    <div id="app">
        <!-- Header with Avatar and Navigation -->
        <div class="header">
            <div class="avatar">
                <a href="<?php $this->options->siteUrl(); ?>">
                    <?php if ($this->options->logoUrl): ?>
                        <img src="<?php echo htmlspecialchars($this->options->logoUrl); ?>" alt="avatar">
                    <?php else: ?>
                        <img src="<?php $this->options->themeUrl('images/logo.png'); ?>" alt="avatar">
                    <?php endif; ?>
                </a>
                <div class="nickname">
                    <a href="<?php $this->options->siteUrl(); ?>">
                        <?php $this->options->title(); ?>
                    </a>
                </div>
            </div>
            <div class="navbar">
                <ul>
                    <li class="nav-item<?php if ($this->is('index')): ?> active<?php endif; ?>">
                        <a href="<?php $this->options->siteUrl(); ?>">首页</a>
                    </li>
                    <?php \Widget\Contents\Page\Rows::alloc()->to($pages); ?>
                    <?php while ($pages->next()): ?>
                        <li class="nav-item<?php if ($this->is('page', $pages->slug)): ?> active<?php endif; ?>">
                            <a href="<?php $pages->permalink(); ?>" title="<?php $pages->title(); ?>"><?php $pages->title(); ?></a>
                        </li>
                    <?php endwhile; ?>
                </ul>
            </div>
        </div>

        <div class="flex-container">
