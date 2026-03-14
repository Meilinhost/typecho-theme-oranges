        </div><!-- end .flex-container -->

        <!-- Tools Bar -->
        <div class="tools-bar">
            <!-- Back to Top -->
            <div class="tools-bar-item back-to-top hidden" id="back-to-top">
                <i class="iconfont icon-chevronup"></i>
            </div>

            <?php if ($this->options->siteFeatures && in_array('enableSearch', $this->options->siteFeatures)): ?>
            <!-- Search -->
            <div class="tools-bar-item search-icon" id="search-icon">
                <i class="iconfont icon-search"></i>
            </div>
            <?php endif; ?>

            <?php if ($this->options->siteFeatures && in_array('enableColorSwitch', $this->options->siteFeatures)): ?>
            <!-- Color Scheme -->
            <div class="tools-bar-item color-scheme" id="color-scheme">
                <i class="iconfont icon-moon"></i>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($this->options->siteFeatures && in_array('enableSearch', $this->options->siteFeatures)): ?>
        <!-- Search Overlay -->
        <div class="search-overlay hidden" id="search-overlay">
            <div class="search-content">
                <div class="search-title">
                    <input type="text" class="search-input" id="search-input" placeholder="搜索文章...">
                    <i class="iconfont icon-close" id="search-close"></i>
                </div>
                <div class="search-result" id="search-result">
                    <ul class="search-result-list"></ul>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Footer -->
        <footer class="footer">
            <div class="social">
                <ul>
                    <?php $socialLinks = getSocialLinks(); ?>
                    <?php foreach ($socialLinks as $item): ?>
                        <?php
                        $socialName = htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8');
                        $socialIcon = htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8');
                        $socialPath = htmlspecialchars($item['path'], ENT_QUOTES, 'UTF-8');
                        ?>
                        <li class="social-item">
                            <button
                                type="button"
                                class="social-copy-btn"
                                aria-label="<?php echo $socialName; ?>"
                                data-copy-value="<?php echo $socialPath; ?>"
                                data-tooltip-text="<?php echo $socialPath; ?>">
                                <i class="iconfont <?php echo $socialIcon; ?>"></i>
                                <span class="social-tooltip"><?php echo $socialPath; ?></span>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="footer-more">
                Copyright © <?php echo date('Y'); ?> <a href="<?php $this->options->siteUrl(); ?>"><?php $this->options->title(); ?></a>
            </div>
            <div class="footer-more">
                Theme by <a href="https://github.com/z-hanzhe/typecho-theme-oranges" target="_blank">Oranges</a> | Powered by <a href="https://typecho.org" target="_blank">Typecho</a>
            </div>
            <?php if ($this->options->footerInfo): ?>
                <div class="footer-more">
                    <?php $this->options->footerInfo(); ?>
                </div>
            <?php endif; ?>
        </footer>

        <!-- Scripts -->
        <script src="<?php $this->options->themeUrl('js/main.js'); ?>"></script>
        <?php if ($this->options->siteFeatures && in_array('enableSearch', $this->options->siteFeatures)): ?>
        <script src="<?php $this->options->themeUrl('js/search.js'); ?>"></script>
        <?php endif; ?>
        <?php if ($this->options->siteFeatures && in_array('enableColorSwitch', $this->options->siteFeatures)): ?>
        <script src="<?php $this->options->themeUrl('js/colorscheme.js'); ?>"></script>
        <?php endif; ?>
        <script src="<?php $this->options->themeUrl('js/social-copy.js'); ?>"></script>
        <script src="<?php $this->options->themeUrl('js/backtotop.js'); ?>"></script>
        <script src="<?php $this->options->themeUrl('js/fancybox.js'); ?>"></script>
        <?php if ($this->options->siteFeatures && in_array('enableCatalog', $this->options->siteFeatures) && $this->is('post')): ?>
        <script src="<?php $this->options->themeUrl('js/catalog.js'); ?>"></script>
        <?php endif; ?>
        
        <!-- Comment Reply Script (Typecho standard TypechoComment API) -->
        <script>
        var TypechoComment = {
            _respondId: null,
            _respond: null,
            _originalParent: null,
            _responseTitle: null,
            _defaultResponseTitle: '',
            _cancelLink: null,

            _setResponseTitle: function(titleText) {
                var responseTitle = this._responseTitle || document.getElementById('response');
                if (!responseTitle) return;
                this._responseTitle = responseTitle;
                var cancelLink = this._cancelLink || document.getElementById('cancel-comment-reply-link');
                if (cancelLink) {
                    this._cancelLink = cancelLink;
                }
                responseTitle.textContent = titleText;

                if (cancelLink) {
                    responseTitle.appendChild(document.createTextNode(' '));
                    responseTitle.appendChild(cancelLink);
                }
            },

            _getCommentAuthor: function(commentId, link) {
                var commentEl = document.getElementById(commentId);
                if (!commentEl && link) {
                    var node = link;
                    while (node && node.nodeType === 1) {
                        if (node.id && node.id.indexOf('comment-') === 0) {
                            commentEl = node;
                            break;
                        }
                        node = node.parentNode;
                    }
                }
                if (!commentEl) return '';

                var authorEl = commentEl.querySelector('.comment-author .fn');
                if (!authorEl) return '';
                return authorEl.textContent.replace(/\s+/g, ' ').trim();
            },

            init: function() {
                var respond = document.getElementById('<?php $this->respondId(); ?>')
                    || document.querySelector('.respond');
                if (!respond) return;
                this._respond = respond;
                this._originalParent = respond.parentNode;
                this._respondId = respond.id;
                this._responseTitle = document.getElementById('response');
                if (this._responseTitle) {
                    this._defaultResponseTitle = this._responseTitle.textContent.replace(/\s+/g, ' ').trim();
                }

                var cancelLink = document.getElementById('cancel-comment-reply-link');
                if (cancelLink) {
                    this._cancelLink = cancelLink;
                    var cancelWrapper = cancelLink.parentNode;
                    cancelLink.style.display = 'none';
                    if (this._responseTitle && cancelWrapper !== this._responseTitle) {
                        this._responseTitle.appendChild(cancelLink);
                    }
                    if (cancelWrapper
                        && cancelWrapper !== this._responseTitle
                        && cancelWrapper.classList
                        && cancelWrapper.classList.contains('cancel-comment-reply')
                        && cancelWrapper.parentNode) {
                        cancelWrapper.parentNode.removeChild(cancelWrapper);
                    }
                }

                if (this._defaultResponseTitle) {
                    this._setResponseTitle(this._defaultResponseTitle);
                }
            },

            reply: function(commentId, parentId, link) {
                var respond = this._respond;
                if (!respond) {
                    this.init();
                    respond = this._respond;
                }
                if (!respond) return true;

                var parentInput = document.getElementById('comment-parent');
                if (!parentInput) {
                    parentInput = document.createElement('input');
                    parentInput.type = 'hidden';
                    parentInput.name = 'parent';
                    parentInput.id = 'comment-parent';
                    var form = respond.querySelector('form');
                    if (!form) return true;
                    form.appendChild(parentInput);
                }
                parentInput.value = parentId;

                var commentEl = document.getElementById(commentId);
                if (commentEl) {
                    commentEl.appendChild(respond);
                }

                var cancelLink = document.getElementById('cancel-comment-reply-link');
                if (cancelLink) {
                    cancelLink.style.display = '';
                }
                var author = this._getCommentAuthor(commentId, link);
                this._setResponseTitle(author ? ('正在回复 @' + author) : '正在回复');

                var textarea = document.getElementById('textarea');
                if (textarea) textarea.focus();

                return false;
            },

            cancelReply: function() {
                var respond = this._respond;
                if (!respond) {
                    this.init();
                    respond = this._respond;
                }
                if (!respond) return true;

                var parentInput = document.getElementById('comment-parent');
                if (parentInput) parentInput.value = '';

                if (this._originalParent) {
                    this._originalParent.appendChild(respond);
                }

                var cancelLink = document.getElementById('cancel-comment-reply-link');
                if (cancelLink) {
                    cancelLink.style.display = 'none';
                }
                if (this._defaultResponseTitle) {
                    this._setResponseTitle(this._defaultResponseTitle);
                }

                return false;
            }
        };

        TypechoComment.init();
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
        <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
        <script>
        (function() {
            var LIGHT_THEME = '<?php echo $hljsLightUrl; ?>';
            var DARK_THEME  = '<?php echo $hljsDarkUrl; ?>';
            var COLLAPSE_THRESHOLD = <?php echo max(0, (int)($this->options->codeCollapseThreshold ?? 40)); ?>;
            var COLLAPSE_SHOW_LINES = <?php echo max(1, (int)($this->options->codeCollapseLines ?? 10)); ?>;
            var LINE_HEIGHT = 20;  // 与 CSS 中 line-height:20px 保持一致
            var CODE_PADDING_V = 8; // 与 CSS 中 padding:8px 0 保持一致

            /* ── 1. 语法高亮 ── */
            document.querySelectorAll('pre code').forEach(function(block) {
                hljs.highlightElement(block);
            });

            /* ── 2. 增强每个代码块 ── */
            document.querySelectorAll('pre').forEach(function(pre) {
                var code = pre.querySelector('code');
                if (!code) return;

                // 获取语言名
                var lang = '';
                code.classList.forEach(function(cls) {
                    if (cls.startsWith('language-')) lang = cls.replace('language-', '');
                });

                // 把 hljs 高亮后的 innerHTML 按换行拆成 .code-line span。
                // 不能直接 split('\n')：hljs 会把多行注释包在同一个 <span> 里，
                // 硬拆会破坏标签结构。需要追踪标签栈，在断行处先关闭再重开。
                var html = code.innerHTML;
                if (html.charAt(html.length - 1) === '\n') html = html.slice(0, -1);

                var lineHtmls = (function splitHtmlLines(src) {
                    var lines = [], line = '', stack = [], i = 0;
                    while (i < src.length) {
                        if (src[i] === '<') {
                            var end = src.indexOf('>', i);
                            if (end === -1) { line += src[i++]; continue; }
                            var tag = src.slice(i, end + 1);
                            line += tag;
                            if (tag[1] === '/') {
                                stack.pop();
                            } else if (tag[tag.length - 2] !== '/') {
                                stack.push(tag); // 记录开标签，供断行后重开
                            }
                            i = end + 1;
                        } else if (src[i] === '\n') {
                            // 关闭所有开着的标签，保存当前行
                            line += stack.slice().reverse().map(function(t) {
                                return '</' + t.match(/^<([a-z][a-z0-9]*)/i)[1] + '>';
                            }).join('');
                            lines.push(line);
                            // 下一行重新打开这些标签
                            line = stack.join('');
                            i++;
                        } else {
                            line += src[i++];
                        }
                    }
                    if (line) lines.push(line);
                    return lines;
                })(html);

                code.innerHTML = lineHtmls.map(function(lineHtml) {
                    return '<span class="code-line">' + (lineHtml || ' ') + '</span>';
                }).join('');

                var lineCount = lineHtmls.length;
                var collapsible = lineCount > COLLAPSE_THRESHOLD;

                /* ── 2a. 外层 wrapper ── */
                var wrapper = document.createElement('div');
                wrapper.className = 'code-block-wrapper';

                /* ── 2b. 操作栏 ── */
                var toolbar = document.createElement('div');
                toolbar.className = 'code-toolbar';

                var left = document.createElement('div');
                left.className = 'code-toolbar-left';
                left.innerHTML =
                    '<div class="code-dots">' +
                        '<span class="dot-red"></span>' +
                        '<span class="dot-yellow"></span>' +
                        '<span class="dot-green"></span>' +
                    '</div>' +
                    (lang ? '<span class="code-lang-label">' + lang + '</span>' : '');

                var right = document.createElement('div');
                right.className = 'code-toolbar-right';

                var expandBtn = null;
                if (collapsible) {
                    expandBtn = document.createElement('button');
                    expandBtn.className = 'code-toolbar-btn code-expand-btn';
                    expandBtn.innerHTML = '展开 <svg width="10" height="10" viewBox="0 0 10 10" fill="currentColor"><path d="M5 7L1 3h8z"/></svg>';
                    right.appendChild(expandBtn);
                }

                var copyBtn = document.createElement('button');
                copyBtn.className = 'code-toolbar-btn code-copy-btn';
                copyBtn.textContent = '复制';
                right.appendChild(copyBtn);

                toolbar.appendChild(left);
                toolbar.appendChild(right);

                /* ── 2c. 代码主体 ── */
                var bodyWrap = document.createElement('div');
                bodyWrap.className = 'code-body-wrap' + (collapsible ? ' is-collapsed' : '');

                /* ── 2d. 组装 DOM ── */
                pre.parentNode.insertBefore(wrapper, pre);
                bodyWrap.appendChild(pre);
                wrapper.appendChild(toolbar);
                wrapper.appendChild(bodyWrap);

                /* ── 2d-1. 从 hljs <code> 读取实际背景色，注入为 --code-num-bg ── */
                function syncCodeBg() {
                    var bg = window.getComputedStyle(code).backgroundColor;
                    // 行号列背景跟随代码块背景（略微加深/减淡由 CSS 变量负责）
                    wrapper.style.setProperty('--code-num-bg', bg);
                }
                syncCodeBg();

                /* ── 2e. 折叠限高 ── */
                if (collapsible) {
                    var collapsedH = COLLAPSE_SHOW_LINES * LINE_HEIGHT + CODE_PADDING_V * 2;
                    bodyWrap.style.setProperty('--collapsed-height', collapsedH + 'px');
                    bodyWrap.style.maxHeight = collapsedH + 'px';

                    expandBtn.addEventListener('click', function() {
                        var collapsed = bodyWrap.classList.contains('is-collapsed');
                        if (collapsed) {
                            bodyWrap.classList.remove('is-collapsed');
                            bodyWrap.style.maxHeight = 'none';
                            expandBtn.innerHTML = '收起 <svg width="10" height="10" viewBox="0 0 10 10" fill="currentColor"><path d="M5 3l4 4H1z"/></svg>';
                        } else {
                            bodyWrap.classList.add('is-collapsed');
                            bodyWrap.style.maxHeight = collapsedH + 'px';
                            expandBtn.innerHTML = '展开 <svg width="10" height="10" viewBox="0 0 10 10" fill="currentColor"><path d="M5 7L1 3h8z"/></svg>';
                        }
                    });
                }

                /* ── 2f. 复制（取原始文本，不含行号）── */
                copyBtn.addEventListener('click', function() {
                    var text = Array.from(code.querySelectorAll('.code-line'))
                        .map(function(el) { return el.textContent === ' ' ? '' : el.textContent; })
                        .join('\n');
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(text).then(function() { showCopySuccess(copyBtn); });
                    } else {
                        var ta = document.createElement('textarea');
                        ta.value = text;
                        ta.style.cssText = 'position:fixed;opacity:0;top:0;left:0';
                        document.body.appendChild(ta);
                        ta.select();
                        try { document.execCommand('copy'); showCopySuccess(copyBtn); } catch(e) {}
                        document.body.removeChild(ta);
                    }
                });
            });

            function showCopySuccess(btn) {
                btn.textContent = '已复制';
                btn.classList.add('copy-success');
                setTimeout(function() {
                    btn.textContent = '复制';
                    btn.classList.remove('copy-success');
                }, 2000);
            }

            /* ── 3. 监听深色模式切换 ── */
            var hljsLink = document.getElementById('hljs-theme');
            var observer = new MutationObserver(function() {
                if (!hljsLink) return;
                var mode = document.documentElement.getAttribute('color-mode');
                hljsLink.href = (mode === 'dark') ? DARK_THEME : LIGHT_THEME;
                // 等新 stylesheet 加载完成后重新同步各代码块背景色
                hljsLink.onload = function() {
                    document.querySelectorAll('.code-block-wrapper').forEach(function(wrapper) {
                        var code = wrapper.querySelector('pre code');
                        if (!code) return;
                        var bg = window.getComputedStyle(code).backgroundColor;
                        wrapper.style.setProperty('--code-num-bg', bg);
                    });
                    hljsLink.onload = null;
                };
            });
            observer.observe(document.documentElement, { attributes: true, attributeFilter: ['color-mode'] });
        })();
        </script>
        <?php endif; ?>

        <?php $this->footer(); ?>
    </div><!-- end #app -->
</body>
</html>
