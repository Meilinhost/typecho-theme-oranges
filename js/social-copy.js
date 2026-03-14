(function () {
    var buttons = document.querySelectorAll('.social-copy-btn');
    if (!buttons.length) {
        return;
    }

    function fallbackCopy(text) {
        return new Promise(function (resolve, reject) {
            var textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', 'readonly');
            textarea.style.cssText = 'position:fixed;opacity:0;top:0;left:0;';
            document.body.appendChild(textarea);
            textarea.select();

            try {
                var ok = document.execCommand('copy');
                document.body.removeChild(textarea);
                if (ok) {
                    resolve();
                } else {
                    reject(new Error('copy command failed'));
                }
            } catch (err) {
                document.body.removeChild(textarea);
                reject(err);
            }
        });
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        return fallbackCopy(text);
    }

    function setFeedback(button, message, isError) {
        var tooltip = button.querySelector('.social-tooltip');
        if (!tooltip) {
            return;
        }

        if (button._copyFeedbackTimer) {
            clearTimeout(button._copyFeedbackTimer);
        }

        tooltip.textContent = message;
        button.classList.add('is-copy-feedback');
        button.classList.toggle('copy-error', Boolean(isError));

        button._copyFeedbackTimer = setTimeout(function () {
            tooltip.textContent = button.getAttribute('data-tooltip-text') || '';
            button.classList.remove('is-copy-feedback');
            button.classList.remove('copy-error');
        }, 1500);
    }

    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            var text = button.getAttribute('data-copy-value') || '';
            if (!text) {
                return;
            }

            copyText(text).then(function () {
                setFeedback(button, '已复制');
            }).catch(function () {
                setFeedback(button, '复制失败', true);
            });
        });
    });
})();
