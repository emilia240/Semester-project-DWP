/*
app.js  =  the little bit of JavaScript the site needs. Plain JS, no library.
Loaded at the end of every page (defer). Each block says which data-attribute in the views switches it on.
Nothing here is a security measure: JavaScript can be switched off or changed by the visitor,
so every check that matters is repeated in PHP.
*/
(function () {
    'use strict';

    var $  = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    // localStorage can throw (private mode), so every use goes through these two.
    function saved(key)        { try { return localStorage.getItem(key); } catch (e) { return null; } }
    function save(key, value)  { try { localStorage.setItem(key, value); } catch (e) {} }

    /* ---------- dark / light button: <button data-theme-toggle> ---------- */
    $$('[data-theme-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var html = document.documentElement;
            var next = html.getAttribute('data-theme') === 'tobehuman-dark' ? 'tobehuman' : 'tobehuman-dark';
            html.setAttribute('data-theme', next);
            save('tbh-theme', next);
        });
    });

    /* ---------- Edit profile: badge ideas (views/profile/edit.php) ----------
       <div data-badge-ideas hidden> holds buttons <button data-fill="badge-input" data-value="Potter">.
       A click copies the word into the field whose id is in data-fill. The ideas are hidden in the HTML and shown here,
       so a visitor without JavaScript does not see buttons that do nothing. */
    $$('[data-badge-ideas]').forEach(function (box) { box.hidden = false; });
    $$('[data-fill]').forEach(function (button) {
        button.addEventListener('click', function () {
            var field = document.getElementById(button.getAttribute('data-fill'));
            if (!field) { return; }
            field.value = button.getAttribute('data-value');
            field.focus();
        });
    });

    /* ---------- Edit profile: add and remove link rows (views/profile/edit.php) ----------
       The form has 6 link rows (data-link-row). Rows with no link in them are hidden. "Add another link" shows the
       next hidden row. The x button clears its row and hides it (an empty field is skipped when the form is saved).
       The buttons are hidden in the HTML and shown here, so without JavaScript the 3 plain fields still work. */
    var addLinkButton = $('[data-link-add]');
    if (addLinkButton) {
        // Show or hide "Add another link": it is only useful while there is a hidden row left.
        var updateAddButton = function () {
            var hiddenRows = $$('[data-link-row][hidden]');
            addLinkButton.hidden = (hiddenRows.length === 0);
        };

        $$('[data-link-remove]').forEach(function (button) {
            button.hidden = false;
            button.addEventListener('click', function () {
                var row = button.closest('[data-link-row]');
                var input = row.querySelector('input');
                input.value = '';
                row.hidden = true;
                updateAddButton();
            });
        });

        addLinkButton.addEventListener('click', function () {
            var nextRow = $('[data-link-row][hidden]');
            if (nextRow) {
                nextRow.hidden = false;
                nextRow.querySelector('input').focus();
            }
            updateAddButton();
        });

        updateAddButton();
    }

    /* ---------- Settings > Appearance (views/account/appearance.php) ----------
       Three choices, all kept in THIS browser (localStorage), nothing goes to the server:
       theme (data-theme-choice), text size (data-text-size) and reduce animations (data-motion-toggle).
       theme.js reads the same keys when a page opens, so the choice stays after a reload. */
    function forget(key) { try { localStorage.removeItem(key); } catch (e) {} }

    // Theme: light, dark, or "like my device" (an empty value: forget the choice and follow the device).
    $$('[data-theme-choice]').forEach(function (radio) {
        // On load: tick the radio whose value is the saved theme ('' when nothing is saved).
        var savedTheme = saved('tbh-theme');
        if (savedTheme === null) { savedTheme = ''; }
        radio.checked = (radio.value === savedTheme);

        radio.addEventListener('change', function () {
            var name = radio.value;
            if (name === '') {
                forget('tbh-theme');
                if (matchMedia('(prefers-color-scheme: dark)').matches) { name = 'tobehuman-dark'; } else { name = 'tobehuman'; }
            } else {
                save('tbh-theme', name);
            }
            document.documentElement.setAttribute('data-theme', name);
        });
    });

    // Text size: 90%, 100%, 115% or 130%. theme.js puts it in --tbh-text-size, and the CSS makes the page text that big.
    $$('[data-text-size]').forEach(function (radio) {
        var savedSize = saved('tbh-text');
        if (savedSize === null) { savedSize = '100%'; }
        radio.checked = (radio.value === savedSize);

        radio.addEventListener('change', function () {
            save('tbh-text', radio.value);
            document.documentElement.style.setProperty('--tbh-text-size', radio.value);
        });
    });

    // Reduce animations: the switch is on when 'off' is saved for tbh-motion. The class on <html> stops the animations.
    $$('[data-motion-toggle]').forEach(function (toggle) {
        toggle.checked = (saved('tbh-motion') === 'off');

        toggle.addEventListener('change', function () {
            if (toggle.checked) {
                save('tbh-motion', 'off');
                document.documentElement.classList.add('reduce-motion');
            } else {
                save('tbh-motion', 'on');
                document.documentElement.classList.remove('reduce-motion');
            }
        });
    });

    /* ---------- show / hide password: <button data-pw-toggle> next to <input data-pw> ---------- */
    $$('[data-pw-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = button.parentElement.querySelector('[data-pw]');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    /* ---------- New-password checklist: the list stays readable without JavaScript ----------
       These checks only guide the visitor. PHP checks the password again when it is submitted. */
    $$('[data-password-rules]').forEach(function (input) {
        var checklist = $('[data-password-checklist]', input.form);
        if (!checklist || !window.TextEncoder) { return; }
        var encoder = new TextEncoder();

        // A check mark shows a completed rule. Screen readers also get the status in words.
        function showRule(name, passed) {
            var item = $('[data-password-rule="' + name + '"]', checklist);
            var mark = $('[data-password-mark]', item);
            var status = $('[data-password-status]', item);
            mark.hidden = !passed;
            mark.textContent = '\u2713 ';
            status.hidden = false;
            status.textContent = passed ? ' (met)' : ' (not met)';
            item.classList.toggle('text-success', passed);
        }

        function updatePasswordRules() {
            var password = input.value;
            // PHP counts bytes for bcrypt, so warn if the password would be too long.
            var bytes = encoder.encode(password).length;
            var tooLong = $('[data-password-too-long]', checklist);
            tooLong.hidden = (bytes <= 72);
            showRule('length', password.length >= 8);
            showRule('lower', /[a-z]/.test(password));
            showRule('upper', /[A-Z]/.test(password));
            showRule('number', /[0-9]/.test(password));
            // Unicode P and S are punctuation and symbols, the same groups PHP checks.
            showRule('symbol', /[\p{P}\p{S}]/u.test(password));
        }

        input.addEventListener('input', updatePasswordRules);
        updatePasswordRules();
    });

    /* ---------- Birthdate: show age guidance while the visitor chooses a date ----------
       The picker has the allowed dates. PHP still checks the date when the form is submitted. */
    var birthdate = $('[data-birthdate]');
    if (birthdate) {
        var birthdateFeedback = $('#birthdate-feedback');

        function updateBirthdate() {
            // Once the visitor changes the date, the previous server error is no longer current.
            var oldError = $('#error-birthdate');
            if (oldError) {
                oldError.hidden = true;
                birthdate.classList.remove('input-error');
                birthdate.setAttribute('aria-describedby', 'birthdate-hint birthdate-feedback');
            }

            var message = '';
            var invalid = false;
            if (birthdate.validity.badInput) {
                message = 'Please enter a valid birthdate.';
                invalid = true;
            } else if (birthdate.value !== '') {
                if (birthdate.validity.rangeUnderflow) {
                    message = 'Please enter a birthdate for someone aged 105 or younger.';
                    invalid = true;
                } else if (birthdate.validity.rangeOverflow) {
                    message = 'You need to be at least ' + birthdate.getAttribute('data-min-age') + '.';
                    invalid = true;
                } else {
                    message = '\u2713 Birthdate is within the allowed range.';
                }
            }

            birthdateFeedback.textContent = message;
            birthdateFeedback.classList.toggle('text-error', invalid);
            birthdateFeedback.classList.toggle('text-success', message !== '' && !invalid);
            if (invalid) {
                birthdate.setAttribute('aria-invalid', 'true');
            } else {
                birthdate.removeAttribute('aria-invalid');
            }
        }

        birthdate.addEventListener('input', updateBirthdate);
        birthdate.addEventListener('change', updateBirthdate);
    }

    /* ---------- friendly check that the two new passwords match: <form data-validate> ----------
       This only saves the visitor a round trip. PHP checks it again (signup, reset and password pages). */
    $$('[data-validate]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var first = form.elements.password, second = form.elements.password2;
            if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); return; }
            if (first && second && first.value !== second.value) {
                event.preventDefault();
                second.setCustomValidity('The two passwords are not the same.');
                second.reportValidity();
                second.addEventListener('input', function () { second.setCustomValidity(''); }, { once: true });
            }
        });
    });

    /* ---------- cookie notice, shown once: <div id="cookie-note"> ---------- */
    var note = $('#cookie-note');
    if (note && !saved('tbh-cookies')) {
        setTimeout(function () { note.classList.remove('hidden'); }, 800);
        $('[data-cookie-ok]', note).addEventListener('click', function () {
            save('tbh-cookies', 'ok');
            note.classList.add('hidden');
        });
    }

    /* ---------- craft doodles in the page margins: <div data-decor> (views/partials/decor.php) ----------
       The PHP file only says WHAT and roughly WHERE (data-side, data-x, data-top, data-rot, data-drift).
       This code puts each doodle in place and makes it slide a little against the scroll.
       Why not write style="left: ..." in the PHP? The Content-Security-Policy forbids inline style attributes.
       Setting styles from a script file is allowed. */
    var decor = $('[data-decor]');
    if (decor) {
        var items = $$('[data-drift]', decor);
        var reduceMotion = function () {
            return document.documentElement.classList.contains('reduce-motion') || matchMedia('(prefers-reduced-motion: reduce)').matches;
        };

        // On a short page 14 doodles would sit on top of each other, so every second one stays hidden.
        var short = decor.offsetHeight < 2400;
        items.forEach(function (item, index) {
            if (short && index % 2 === 1) { item.classList.add('hidden'); return; }
            item.style[item.getAttribute('data-side') === 'l' ? 'left' : 'right'] = item.getAttribute('data-x') + 'px';
            item.style.top = item.getAttribute('data-top') + '%';
            item.style.setProperty('--r', item.getAttribute('data-rot') + 'deg');
            item.classList.add('is-ready');
        });

        var waiting = false;
        var drift = function () {
            waiting = false;
            if (reduceMotion()) { return; }
            var top = decor.getBoundingClientRect().top, middle = window.innerHeight / 2;
            items.forEach(function (item) {
                var centre = top + item.offsetTop + item.offsetHeight / 2;
                item.style.setProperty('--y', Math.round((middle - centre) * parseFloat(item.getAttribute('data-drift'))) + 'px');
            });
        };
        window.addEventListener('scroll', function () {
            if (!waiting) { waiting = true; requestAnimationFrame(drift); }   // at most once per frame
        }, { passive: true });
        window.addEventListener('resize', drift);
        drift();
    }
    /* Join step 2: update the hint and button as crafts are selected.
       The server still checks the choices, and the form works without JavaScript. */
    var craftForm = $('[data-min-select]');
    if (craftForm) {
        var craftButton = $('[data-needs-select]', craftForm);
        var craftBoxes = $$('input[name="crafts[]"]', craftForm);
        var craftHint = $('[data-hint]', craftForm);
        var updateCrafts = function () {
            var count = craftBoxes.filter(function (box) { return box.checked; }).length;
            craftButton.disabled = count < 1;
            craftHint.textContent = count < 1 ? 'Choose at least one to continue.' : count + ' picked. You can change this later.';
        };
        craftBoxes.forEach(function (box) { box.addEventListener('change', updateCrafts); });
        updateCrafts();
    }

    /* Join step 3: enable the button after the checkbox is ticked.
       The server checks the agreement again when the form is submitted. */
    var guidelinesForm = $('[data-require-check]');
    if (guidelinesForm) {
        var agreeButton = $('[data-needs-check]', guidelinesForm);
        var agreeBox = $('[data-pledge]', guidelinesForm);
        var updateAgree = function () { agreeButton.disabled = !agreeBox.checked; };
        agreeBox.addEventListener('change', updateAgree);
        updateAgree();
    }

    /* ---------- small toast message at the bottom ---------- */
    var toastTimer;
    function toast(text) {
        var box = $('#toast'); if (!box) { return; }
        $('#toast-text').textContent = text;
        box.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { box.classList.add('hidden'); }, 2600);
    }

    /* ---------- messages from PHP (views/partials/flash.php): Close button and hiding by themselves ----------
       Every message is a <div data-flash="success"> (or error, warning, info) with a <button data-flash-close> inside.
       Without JavaScript the message just stays until the next page. */
    $$('[data-flash]').forEach(function (message) {
        // The Close button starts hidden in the HTML, because it needs JavaScript. Show it here.
        var closeButton = $('[data-flash-close]', message);
        closeButton.classList.remove('hidden');

        // A click on the button removes the message.
        closeButton.addEventListener('click', function () { message.remove(); });

        // Success and info messages go away by themselves after 6 seconds.
        // Errors and warnings stay until they are closed, so nobody misses what went wrong.
        var kind = message.getAttribute('data-flash');
        if (kind === 'success' || kind === 'info') {
            setTimeout(function () { message.remove(); }, 6000);
        }
    });

    /* ---------- "do you trust this link?": any link with data-ext opens the warning first ---------- */
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[data-ext]');
        if (!a) { return; }
        e.preventDefault();
        $('#ext-url').textContent = a.href;
        $('#ext-go').href = a.href;
        $('#modal-ext').showModal();
    });


    /* ---------- confirm before deleting: data-confirm="Title" data-confirm-text="..." [data-confirm-form="formId"] ---------- */
    var pendingForm = null;
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-confirm]');
        if (!b) { return; }
        var dialog = $('#modal-confirm');
        if (!dialog || typeof dialog.showModal !== 'function') { return; }
        // Keep the normal confirmation link as a fallback when JavaScript cannot show a dialog.
        e.preventDefault();
        $('#confirm-title').textContent = b.getAttribute('data-confirm');
        $('#confirm-text').textContent = b.getAttribute('data-confirm-text') || '';
        // The text of the Yes button: data-confirm-yes="Yes, ban" changes it. Without it the button says "Yes, delete".
        $('#confirm-yes').textContent = b.getAttribute('data-confirm-yes') || 'Yes, delete';
        pendingForm = b.getAttribute('data-confirm-form');
        if (document.activeElement && document.activeElement.blur) { document.activeElement.blur(); }
        dialog.showModal();
    });
    var yes = $('#confirm-yes');
    if (yes) {
        yes.addEventListener('click', function () {
            $('#modal-confirm').close();
            if (pendingForm) { document.getElementById(pendingForm).requestSubmit(); pendingForm = null; }
        });
    }


    /* ---------- Reply box ----------
       A fragment in the address can stop autofocus, so focus the reply box after loading.
       Do not move focus if the visitor already chose another control. */
    var replyBox = $('textarea[autofocus]');
    if (replyBox) {
        var focusReply = function () {
            if (document.activeElement === document.body) { replyBox.focus(); }
        };
        if (document.readyState === 'complete') { focusReply(); }
        else { window.addEventListener('load', focusReply, { once: true }); }
    }

    /* ---------- Report a comment ----------
       JavaScript opens the dialog; without it the same link opens the report page. */
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-report]');
        if (!b) { return; }
        var dialog = $('#modal-report');
        if (!dialog || typeof dialog.showModal !== 'function') { return; }
        e.preventDefault();
        var form = $('form', dialog);
        form.reset();
        $('#report-id').value = b.getAttribute('data-report');
        if (document.activeElement && document.activeElement.blur) { document.activeElement.blur(); }
        dialog.showModal();
    });

    /* ---------- New board ----------
       The normal link opens the form page; JavaScript opens the same form in a window instead. */
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-new-board]');
        if (!b) { return; }
        var dialog = $('#modal-board');
        if (!dialog || typeof dialog.showModal !== 'function') { return; }
        e.preventDefault();
        var form = $('form', dialog);
        form.reset();
        form.action = b.getAttribute('data-action');
        form.elements['post_id'].value = b.getAttribute('data-post') || '0';
        form.elements['back'].value = b.getAttribute('data-back') || 'post';
        if (document.activeElement && document.activeElement.blur) { document.activeElement.blur(); }
        dialog.showModal();
    });

    /* ---------- the heart for members: send the form without reloading ----------
       The normal form still works without JavaScript. While waiting, prevent a double click. */
    document.addEventListener('submit', function (e) {
        var form = e.target.closest('[data-like-form]');
        if (!form || !window.fetch) { return; }
        e.preventDefault();
        var button = form.querySelector('button');
        if (button.disabled) { return; }
        button.disabled = true;
        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (r) {
            var type = r.headers.get('Content-Type') || '';
            if (type.indexOf('application/json') === -1) { throw new Error('not json'); }
            return r.json().then(function (data) { return { ok: r.ok, status: r.status, data: data }; });
        }).then(function (res) {
            // These errors happen before the like is changed, so the member can try again.
            if (!res.ok && (res.status === 403 || res.status === 404)) {
                toast(res.data.error || 'Could not like this post. Please try again.');
                button.disabled = false;
                return;
            }
            // A broken answer cannot tell us whether the server saved the change.
            if (!res.ok || !res.data || res.data.ok !== true || typeof res.data.liked !== 'boolean'
                || (res.data.count !== null && (!Number.isInteger(res.data.count) || res.data.count < 0))) {
                throw new Error('unexpected like answer');
            }
            button.setAttribute('aria-pressed', res.data.liked ? 'true' : 'false');
            var number = button.querySelector('[data-like-count]');
            // A comment heart (data-hide-zero) shows nothing instead of 0, like the page does when it loads.
            if (number && res.data.count !== null) { number.textContent = (res.data.count === 0 && number.hasAttribute('data-hide-zero')) ? '' : res.data.count; }
            button.disabled = false;
        }).catch(function () {
            // Never resend: the first request may have succeeded even if its answer was lost.
            var message = document.createElement('span');
            message.setAttribute('role', 'alert');
            form.appendChild(message);
            message.textContent = 'Could not confirm the like. Refresh to check, and log in again if needed.';
        });
    });

    /* ---------- the heart for visitors: open the join window instead of going straight to login ---------- */
    document.addEventListener('click', function (e) {
        var link = e.target.closest('[data-like-guest]');
        var dialog = $('#modal-join');
        if (!link || !dialog || !dialog.showModal) { return; }  // without a dialog the link still works
        e.preventDefault();
        var login = $('#join-login');
        if (login) { login.href = link.href; }                  // keep the post to return to after login
        dialog.showModal();
    });

    /* ---------- copy link (data-copy="relative url") ---------- */
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-copy]');
        if (!b) { return; }
        var full = new URL(b.getAttribute('data-copy'), location.href).href;
        // Only say it worked after the browser confirms it could write to the clipboard.
        if (!navigator.clipboard) { toast('Could not copy the link. Please try again.'); return; }
        navigator.clipboard.writeText(full).then(function () {
            toast('Link copied.');
        }).catch(function () {
            toast('Could not copy the link. Please try again.');
        });
    });

    /* ---------- Grid / Single view on the front page ----------
       "single" puts a class on <html>; the CSS (.view-single .tbh-feed) then makes the feed one wide column.
       The choice is only a convenience, so it is kept in this browser (localStorage), and the page works without it. */
    var viewGroup = $('[data-view-group]');
    if (viewGroup) {
        var viewButtons = $$('[data-view]', viewGroup);
        var setView = function (view) {
            document.documentElement.classList.toggle('view-single', view === 'single');
            viewButtons.forEach(function (button) {
                var on = button.getAttribute('data-view') === view;
                button.setAttribute('aria-pressed', on ? 'true' : 'false');
                button.classList.toggle('btn-neutral', on);
            });
        };
        var savedView = 'grid';
        try { savedView = localStorage.getItem('tbh-view') === 'single' ? 'single' : 'grid'; } catch (err) { /* storage blocked: start with the grid */ }
        setView(savedView);
        viewGroup.classList.remove('hidden');
        viewButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var view = button.getAttribute('data-view');
                setView(view);
                try { localStorage.setItem('tbh-view', view); } catch (err) { /* ignore */ }
            });
        });
    }

    /* ---------- Lazy loading on the feed and on Explore: <a data-load-more> inside <div data-feed-footer> ----------
       Without JavaScript the Previous / Next page links work like before.
       With JavaScript the Next link becomes "Show more": it asks the server for the next page (the same page the link points to),
       takes the new posts out of that answer and adds them under the posts we already have (<div data-feed-cards>).
       It does the same by itself when the link comes into view while scrolling.
       If anything goes wrong we do what the link would do: go to the next page. */
    var loadingMore = false;      // true while we wait for the server, so a double click cannot load the same page twice
    var scrollWatcher = null;     // watches the Show more link and tells us when it comes into view

    // Tidy the footer (page number gone, "Show more" text) and start watching the link.
    function setUpLoadMore() {
        var footer = $('[data-feed-footer]');
        if (!footer) { return; }

        // "Page 2" makes no sense when the posts are added under each other.
        var pageLabel = $('[data-pager-label]', footer);
        if (pageLabel) { pageLabel.hidden = true; }

        var moreLink = $('[data-load-more]', footer);
        if (!moreLink) { return; }   // no more posts: only the friendly end text is shown
        var moreText = $('[data-load-more-text]', moreLink);
        if (moreText) { moreText.textContent = 'Show more'; }

        if (scrollWatcher) { scrollWatcher.observe(moreLink); }
    }

    function loadMore(link) {
        var feedCards = $('[data-feed-cards]');
        if (!feedCards || loadingMore) { return; }
        loadingMore = true;
        var moreText = $('[data-load-more-text]', link);
        if (moreText) { moreText.textContent = 'Loading...'; }

        fetch(link.href, { credentials: 'same-origin' })
            .then(function (response) { return response.text(); })
            .then(function (html) {
                // Turn the answer into a page we can search. It is only searched, never shown.
                var answer = new DOMParser().parseFromString(html, 'text/html');
                var newCards = $('[data-feed-cards]', answer);
                var newFooter = $('[data-feed-footer]', answer);
                if (!newCards || !newFooter) { window.location.href = link.href; return; }

                // Remember the first new post, so keyboard focus has somewhere to go.
                var firstNewLink = null;
                // Copy each new post into our page, under the old ones.
                $$('[data-feed-cards] > *', answer).forEach(function (card) {
                    var cardCopy = document.importNode(card, true);
                    feedCards.appendChild(cardCopy);
                    if (!firstNewLink) { firstNewLink = $('a[aria-label^="Open "]', cardCopy); }
                });

                // Only move focus if the old link is still focused when loading finishes.
                var linkHadFocus = document.activeElement === link;
                // The new footer says if there is a next page again, or shows the friendly end text.
                var oldFooter = $('[data-feed-footer]');
                var footerCopy = document.importNode(newFooter, true);
                // The posts before are already on the page, so there is no Previous link. The Show more link stands in the middle.
                var prevLink = $('[data-pager-prev]', footerCopy);
                if (prevLink) { prevLink.hidden = true; }
                var pager = $('nav', footerCopy);
                if (pager) { pager.classList.remove('justify-between'); pager.classList.add('justify-center'); }
                oldFooter.parentNode.replaceChild(footerCopy, oldFooter);
                if (linkHadFocus && firstNewLink) { firstNewLink.focus(); }

                loadingMore = false;
                setUpLoadMore();
            })
            .catch(function () { window.location.href = link.href; });
    }

    if ($('[data-feed-cards]')) {
        // "in view" = the link is on the screen, or 300 pixels below it.
        if ('IntersectionObserver' in window) {
            scrollWatcher = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) { loadMore(entry.target); }
                });
            }, { rootMargin: '300px' });
        }
        // One click handler on the whole page, so it also works for the footer we put in later.
        document.addEventListener('click', function (event) {
            var link = event.target.closest('[data-load-more]');
            if (!link) { return; }
            // Ctrl / Cmd / Shift + click still opens the next page the normal way (new tab).
            if (event.ctrlKey || event.metaKey || event.shiftKey) { return; }
            event.preventDefault();
            loadMore(link);
        });
        setUpLoadMore();
    }

    /* ---------- Visitor hero: change pictures, with a way to stop the movement ----------
       Play overrides the current hover and focus until each one leaves the card.
       A new hover or focus then stops the pictures again. Reduced motion is always respected. */
    var hero = $('[data-hero]');
    if (hero) {
        var slides = $$('[data-slide]', hero), shown = 0, paused = false;
        var ignoreHover = false, ignoreFocus = false, heroTimer;
        var pauseButton = $('[data-hero-pause]', hero);
        var heroStep = parseInt(hero.getAttribute('data-interval'), 10) || 1500;
        var lessMotion = function () {
            return document.documentElement.classList.contains('reduce-motion') || matchMedia('(prefers-reduced-motion: reduce)').matches;
        };
        var nextHeroSlide = function () {
            slides[shown].classList.remove('is-active'); slides[shown].setAttribute('aria-hidden', 'true');
            shown = (shown + 1) % slides.length;
            slides[shown].classList.add('is-active'); slides[shown].removeAttribute('aria-hidden');
        };
        var startHeroTimer = function () {
            // Restart the timer after Play, so two pictures cannot change almost at once.
            clearInterval(heroTimer);
            heroTimer = setInterval(function () {
                if (paused || (hero.matches(':hover') && !ignoreHover)
                    || (hero.contains(document.activeElement) && !ignoreFocus)
                    || document.hidden || lessMotion()) { return; }
                nextHeroSlide();
            }, heroStep);
        };
        if (slides.length > 1) {
            startHeroTimer();
            hero.addEventListener('mouseleave', function () { ignoreHover = false; });
            hero.addEventListener('focusout', function (event) {
                if (!hero.contains(event.relatedTarget)) { ignoreFocus = false; }
            });
        }
        if (pauseButton) {
            pauseButton.hidden = false;
            pauseButton.addEventListener('click', function () {
                paused = !paused;
                pauseButton.setAttribute('aria-pressed', paused ? 'true' : 'false');
                pauseButton.setAttribute('aria-label', paused ? 'Play the pictures' : 'Pause the pictures');
                $('[data-hero-pause-icon]', pauseButton).hidden = paused;
                $('[data-hero-play-icon]', pauseButton).hidden = !paused;
                if (!paused) {
                    // This explicit Play choice applies to the hover and focus already on the card.
                    ignoreHover = hero.matches(':hover');
                    ignoreFocus = hero.contains(document.activeElement);
                    if (!document.hidden && !lessMotion()) { nextHeroSlide(); }
                    startHeroTimer();
                }
            });
        }
    }

    /* ---------- Maker card: the newest comments fade in one after another ----------
       Stop changing them while the tab is hidden or the visitor asks for less motion. */
    $$('[data-comments]').forEach(function (box) {
        var items = $$('[data-comment]', box), now = 0;
        var interval = parseInt(box.getAttribute('data-interval'), 10) || 5000;
        if (items.length < 2) { return; }
        var calm = function () {
            return document.documentElement.classList.contains('reduce-motion') || matchMedia('(prefers-reduced-motion: reduce)').matches;
        };
        setInterval(function () {
            if (document.hidden || calm()) { return; }
            items[now].classList.remove('is-active'); items[now].setAttribute('aria-hidden', 'true');
            now = (now + 1) % items.length;
            items[now].classList.add('is-active'); items[now].removeAttribute('aria-hidden');
        }, interval);
    });

    /* ---------- post page: click a step photo to show it large ---------- */
    $$('[data-thumb]').forEach(function (t) {
        t.addEventListener('click', function () {
            $('#post-main').src = t.getAttribute('data-thumb');
            $$('[data-thumb]').forEach(function (o) { o.classList.replace('border-primary', 'border-transparent'); });
            t.classList.replace('border-transparent', 'border-primary');
        });
    });



    /* ---------- dialogs: a button with data-close closes the dialog it sits in ---------- */
    document.addEventListener('click', function (e) {
        var closer = e.target.closest('[data-close]');
        if (closer) { var d = closer.closest('dialog'); if (d) { d.close(); } }
    });

    /* ---------- visual editor for post stories and comments ----------
       The original text box stays in the form. JavaScript shows the formatted editor and puts
       the matching text with stars in the text box, so PHP can use the existing format_text().
       This is now a named function (setupRichText), so it can also be used for a Reply or Edit box that is opened later. */
    function setupRichText(box) {
        var field = $('textarea', box);
        var editor = $('[data-rich-editor]', box);
        var error = $('[data-rich-error]', box);
        var form = field.form;
        var wasRequired = field.required;
        var savedSelection = null;
        var changed = false;
        var boldButton = $('[data-wrap="**"]', box);
        var italicButton = $('[data-wrap="*"]', box);

        // A screen reader can find the validation message from the editor.
        error.id = field.id + '-editor-error';
        var describedBy = editor.getAttribute('aria-describedby');
        if (describedBy) {
            editor.setAttribute('aria-describedby', describedBy + ' ' + error.id);
        } else {
            editor.setAttribute('aria-describedby', error.id);
        }

        // Tell keyboard and screen-reader users whether the current selection is bold or italic.
        function updateButtons() {
            boldButton.setAttribute('aria-pressed', document.queryCommandState('bold') ? 'true' : 'false');
            italicButton.setAttribute('aria-pressed', document.queryCommandState('italic') ? 'true' : 'false');
        }

        // Read text from the editor. Only bold, italic and line breaks are kept, never pasted HTML.
        function editorText(node, includeMarks) {
            if (node.nodeType === Node.TEXT_NODE) {
                return node.nodeValue.replace(/\u00a0/g, ' ');
            }
            if (node.nodeType !== Node.ELEMENT_NODE) { return ''; }
            if (node.tagName === 'BR') { return '\n'; }

            var text = '';
            Array.prototype.forEach.call(node.childNodes, function (child) {
                var isBlock = child.nodeType === Node.ELEMENT_NODE && (child.tagName === 'DIV' || child.tagName === 'P');
                if (isBlock && text !== '' && !text.endsWith('\n')) { text += '\n'; }
                text += editorText(child, includeMarks);
            });

            var mark = '';
            if (node.tagName === 'B' || node.tagName === 'STRONG') { mark = '**'; }
            if (node.tagName === 'I' || node.tagName === 'EM') { mark = '*'; }
            if (mark !== '' && includeMarks) {
                // Leave spaces outside the marks, so the existing formatter recognises the words.
                var parts = text.match(/^(\s*)([\s\S]*?\S)(\s*)$/);
                if (parts) { text = parts[1] + mark + parts[2] + mark + parts[3]; }
            }
            return text;
        }

        // Keep the text box up to date. The server still checks the length and all other rules.
        function syncEditor() {
            if (changed) { field.value = editorText(editor, true); }
            var message = '';
            if (wasRequired && field.value.trim() === '') {
                message = 'Please write something first.';
            } else if (Array.from(field.value).length > field.maxLength) {
                message = 'Please keep this text to ' + field.maxLength + ' characters, including formatting.';
            } else {
                // Check that the existing formatter will remove the marks we added.
                var displayed = field.value.replace(/\*\*\*([\s\S]+?)\*\*\*/g, '$1');
                displayed = displayed.replace(/\*\*([\s\S]+?)\*\*/g, '$1');
                displayed = displayed.replace(/(?<![\w*])\*(?!\s)([\s\S]+?)\*(?![\w*])/g, '$1');
                displayed = displayed.replace(/\u00a0/g, ' ');
                if (displayed !== editorText(editor, false)) {
                    message = 'This formatting cannot be saved as shown. Try formatting complete words separately.';
                }
            }
            error.textContent = message;
            error.hidden = message === '';
            if (message !== '') {
                editor.setAttribute('aria-invalid', 'true');
            } else {
                editor.removeAttribute('aria-invalid');
            }
            return message === '';
        }

        // Remember the selection even when the member uses the keyboard to reach a toolbar button.
        document.addEventListener('selectionchange', function () {
            var selection = window.getSelection();
            if (selection.rangeCount && editor.contains(selection.anchorNode) && editor.contains(selection.focusNode)) {
                savedSelection = selection.getRangeAt(0).cloneRange();
                updateButtons();
            }
        });

        function useEditorCommand(command, value) {
            editor.focus();
            if (savedSelection !== null) {
                var selection = window.getSelection();
                selection.removeAllRanges();
                selection.addRange(savedSelection);
            }
            if (!document.execCommand(command, false, value)) {
                error.textContent = 'That action could not be completed. Please try again.';
                error.hidden = false;
                return;
            }
            changed = true;
            syncEditor();
            updateButtons();
        }

        $$('[data-wrap], [data-insert]', box).forEach(function (button) {
            // A mouse click should not take the selection away from the editor.
            button.addEventListener('mousedown', function (event) { event.preventDefault(); });
            button.addEventListener('click', function (event) {
                event.stopPropagation();
                var mark = button.getAttribute('data-wrap');
                if (mark === '**') {
                    useEditorCommand('bold', null);
                } else if (mark === '*') {
                    useEditorCommand('italic', null);
                } else {
                    useEditorCommand('insertText', button.getAttribute('data-insert'));
                }
            });
        });

        /* The emoji button opens the box with emojis.
           Each emoji button has data-insert, so the loop above already puts it into the editor.
           Here we only open and close the box. */
        var emojiToggle = $('[data-emoji-toggle]', box);
        var emojiPanel = $('[data-emoji-panel]', box);
        if (emojiToggle && emojiPanel) {
            emojiToggle.hidden = false;   // the button was hidden in the HTML, because without JavaScript it would do nothing

            function closeEmojiPanel() {
                emojiPanel.hidden = true;
                emojiToggle.setAttribute('aria-expanded', 'false');
            }

            // Open the box if it is closed, close it if it is open.
            emojiToggle.addEventListener('click', function () {
                if (emojiPanel.hidden) {
                    emojiPanel.hidden = false;
                    emojiToggle.setAttribute('aria-expanded', 'true');
                } else {
                    closeEmojiPanel();
                }
            });

            // After choosing an emoji, close the box. The first click listener inserts the emoji.
            $$('[data-insert]', emojiPanel).forEach(function (emojiButton) {
                emojiButton.addEventListener('click', closeEmojiPanel);
            });

            // Escape works from the button as well as inside the box, and returns focus to the button.
            box.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !emojiPanel.hidden) {
                    closeEmojiPanel();
                    emojiToggle.focus();
                }
            });

            // A click anywhere outside this comment box closes it too.
            document.addEventListener('click', function (event) {
                if (!box.contains(event.target)) { closeEmojiPanel(); }
            });
        }

        editor.addEventListener('input', function () { changed = true; syncEditor(); });
        editor.addEventListener('paste', function (event) {
            // Pasted text must not bring HTML or styles from another website into the editor.
            event.preventDefault();
            if (!event.clipboardData) {
                error.textContent = 'Could not paste the text. Please try again.';
                error.hidden = false;
                return;
            }
            var text = event.clipboardData.getData('text/plain');
            useEditorCommand('insertText', text);
        });
        editor.addEventListener('drop', function (event) {
            // Dragging from another page can insert HTML. Ask for plain-text paste instead.
            event.preventDefault();
            error.textContent = 'Please paste text instead of dragging it here.';
            error.hidden = false;
        });
        editor.addEventListener('click', function (event) {
            // Links in older text are for editing here, not for opening another page.
            if (event.target.closest('a')) { event.preventDefault(); event.stopPropagation(); }
        });
        form.addEventListener('submit', function (event) {
            if (!syncEditor()) { event.preventDefault(); editor.focus(); }
        });

        // Without JavaScript the original text box remains visible and keeps its normal validation.
        field.required = false;
        field.classList.add('hidden');
        editor.hidden = false;
        if (field.hasAttribute('autofocus')) { editor.focus(); }
    }
    // Set up every editor that is on the page when it loads.
    $$('[data-rich-text]').forEach(setupRichText);

    /* ---------- Reply and Edit open in place, so the Back button stays clean ----------
       The Reply and Edit links are normal links: without JavaScript the page loads again with the box open.
       With JavaScript the page is NOT loaded again. We ask the server for the same page in the background,
       take the box out of the answer and put it under the comment. So nothing new is added to the Back button's list.
       Only one box is open at a time. */
    var openBox = null;       // the box that is open now, or null when none is open
    var undoOpenBox = null;   // a small function that puts the comment back the way it was
    var loadingBox = false;   // true while we wait for the server, so a double click cannot open two boxes

    // Close the open box and put the comment back the way it was.
    function closeOpenBox() {
        if (openBox) { openBox.remove(); }
        if (undoOpenBox) { undoOpenBox(); }
        openBox = null;
        undoOpenBox = null;
    }

    document.addEventListener('click', function (event) {
        // Cancel inside an open box: close the box and stay on the page.
        var cancelLink = event.target.closest('[data-cancel-box]');
        if (cancelLink && openBox && openBox.contains(cancelLink)) {
            event.preventDefault();
            closeOpenBox();
            return;
        }

        // Is it a Reply or Edit link? If not, this click is not for us.
        var link = event.target.closest('[data-open-box]');
        if (!link) { return; }

        // Ctrl, Shift, Alt or Cmd + click means "open in a new tab": let the browser do that.
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) { return; }
        event.preventDefault();

        // The id of the box we want, for example "reply-5" or "edit-5".
        var boxId = link.getAttribute('data-open-box');

        // The box is already on the page (the page was opened with it): only put the cursor in it.
        var alreadyThere = document.getElementById(boxId);
        if (alreadyThere) {
            var alreadyField = $('[data-rich-editor]', alreadyThere) || $('textarea', alreadyThere);
            alreadyField.focus();
            return;
        }

        // Wait for the answer of the last click first.
        if (loadingBox) { return; }
        loadingBox = true;

        // If anything goes wrong we do what the link would do: go to the page.
        var goToPage = function () { window.location.href = link.href; };

        // Ask the server for the same page that the link points to.
        fetch(link.href, { credentials: 'same-origin' })
            .then(function (response) { return response.text(); })
            .then(function (html) {
                // Turn the answer into a page we can search. It is only searched, never shown.
                var answer = new DOMParser().parseFromString(html, 'text/html');
                var found = answer.getElementById(boxId);
                if (!found) { goToPage(); return; }

                // Copy the box into our page and close the box that was open before.
                var newBox = document.importNode(found, true);
                closeOpenBox();

                var item = link.closest('li');   // the comment that this link belongs to
                if (boxId.indexOf('edit-') === 0) {
                    // Edit: the box takes the place of the text, and the Reply / Edit / Delete buttons are hidden meanwhile.
                    var commentText = $('[data-comment-text]', item);
                    var commentActions = link.closest('[data-comment-actions]');
                    commentText.parentNode.insertBefore(newBox, commentText);
                    commentText.hidden = true;
                    commentActions.hidden = true;
                    undoOpenBox = function () { commentText.hidden = false; commentActions.hidden = false; };
                } else {
                    // Reply: the box goes at the end of the comment, under the buttons.
                    link.closest('.min-w-0').appendChild(newBox);
                }
                openBox = newBox;

                // Switch on the bold / italic editor in the new box. It also puts the cursor in it.
                var richBox = $('[data-rich-text]', newBox);
                if (richBox) { setupRichText(richBox); }
            })
            .catch(goToPage)
            .then(function () { loadingBox = false; });
    });

    /* ---------- text box helpers for the plain-text fallback ---------- */
    function wrap(textarea, mark) {
        var s = textarea.selectionStart, e = textarea.selectionEnd, v = textarea.value;
        // A double click often selects the space after the word too. The marks must touch the words, or they stay visible as * on the page.
        while (s < e && /\s/.test(v.charAt(s))) { s++; }
        while (e > s && /\s/.test(v.charAt(e - 1))) { e--; }
        textarea.value = v.slice(0, s) + mark + v.slice(s, e) + mark + v.slice(e);
        textarea.focus();
        textarea.setSelectionRange(s + mark.length, e + mark.length);
    }
    document.addEventListener('click', function (e) {
        var w = e.target.closest('[data-wrap]');
        if (w) {
            var ta = w.getAttribute('data-target') ? document.getElementById(w.getAttribute('data-target')) : $('textarea', w.closest('form'));
            wrap(ta, w.getAttribute('data-wrap'));
            return;
        }
        var ins = e.target.closest('[data-insert]');
        if (ins) {
            var t2 = document.getElementById(ins.getAttribute('data-target'));
            t2.value += (t2.value && !/\s$/.test(t2.value) ? ' ' : '') + ins.getAttribute('data-insert'); t2.focus();
        }
    });

    /* ---------- Back after saving a post ----------
       The post page gets this marker only after PHP has saved successfully. sessionStorage belongs to this tab. */
    var savedPostForm = $('[data-saved-post-form]');
    if (savedPostForm) {
        try {
            sessionStorage.setItem('tbhSavedPostForm', savedPostForm.getAttribute('data-saved-post-form'));
        } catch (err) {
            console.warn('Back shortcut unavailable: this browser blocked session storage.');
        }
        // Remove the one-use marker from the address, so it is not included when the address is copied.
        var cleanPostUrl = new URL(location.href);
        cleanPostUrl.searchParams.delete('saved');
        history.replaceState(history.state, '', cleanPostUrl.href);
    }

    /* ---------- CREATE POST form ---------- */
    var pf = $('[data-post-form]');
    if (pf) {
        // Skip this form on Back only when the post page confirmed that this form was saved.
        var formKey = pf.getAttribute('data-form-key');
        var leaveTo = pf.getAttribute('data-leave-to');
        var navigation = performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
        function leaveSavedForm(persisted) {
            var cameBack = persisted || (navigation && navigation.type === 'back_forward');
            try {
                if (sessionStorage.getItem('tbhSavedPostForm') !== formKey) { return; }
                sessionStorage.removeItem('tbhSavedPostForm');
            } catch (err) {
                console.warn('Back shortcut unavailable: this browser blocked session storage.');
                return;
            }
            if (cameBack) { location.replace(leaveTo); }
        }
        leaveSavedForm(false);
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) { leaveSavedForm(true); }
        });

        var maxBytes = parseInt(pf.getAttribute('data-max-bytes'), 10) || 5 * 1024 * 1024;
        var maxSteps = parseInt(pf.getAttribute('data-max-steps'), 10) || 6;
        var photo = $('[data-photo]', pf), pimg = $('[data-photo-preview]', pf), pempty = $('[data-photo-empty]', pf);
        photo.addEventListener('change', function () {
            var f = photo.files[0]; if (!f) { return; }
            if (f.size > maxBytes) { toast('That photo is bigger than ' + Math.round(maxBytes / 1048576) + ' MB. Try a smaller one.'); photo.value = ''; return; }
            pimg.src = URL.createObjectURL(f); pimg.classList.remove('hidden'); pempty.classList.add('hidden');
        });
        var steps = $('[data-steps]', pf), list = $('[data-steps-list]', pf);

        // Step photos ADD UP. A file box forgets the old files every time you choose again (that is how the browser works),
        // so we keep our own list here (stepFiles) and put it back into the box after every change.
        var stepFiles = [];
        var simpleSteps = false;

        // How many step photos may still be added? (the maximum, minus the old step photos of this post that are not ticked "remove")
        function stepsLeft() {
            var kept = 0;
            $$('input[name="remove[]"]', pf).forEach(function (box) { if (!box.checked) { kept++; } });
            return maxSteps - kept - stepFiles.length;
        }

        // Without DataTransfer, show only the files actually in the box. A new choice replaces the old one.
        function showSimpleSteps() {
            list.innerHTML = '';
            if (steps.files.length > maxSteps) { toast('At most ' + maxSteps + ' step photos, please.'); steps.value = ''; list.classList.add('hidden'); return; }
            var tooBig = Array.prototype.some.call(steps.files, function (f) { return f.size > maxBytes; });
            if (tooBig) { toast('A step photo is bigger than ' + Math.round(maxBytes / 1048576) + ' MB. Try a smaller one.'); steps.value = ''; list.classList.add('hidden'); return; }
            Array.prototype.forEach.call(steps.files, function (f) {
                var i = document.createElement('img'); i.src = URL.createObjectURL(f); i.alt = ''; i.className = 'h-16 w-16 rounded-field object-cover'; list.appendChild(i);
            });
            list.classList.toggle('hidden', !steps.files.length); list.classList.toggle('flex', !!steps.files.length);
        }

        // Put our list back into the file box, and draw the small pictures with an x to take one away.
        function showSteps() {
            try {
                var transfer = new DataTransfer();
                stepFiles.forEach(function (f) { transfer.items.add(f); });
                steps.files = transfer.files;
            } catch (err) {
                // This browser cannot combine selections. Keep its real files and explain the limitation on the page.
                console.warn('This browser cannot keep step photos together: only the last choice is sent.');
                simpleSteps = true;
                var notice = document.createElement('p');
                notice.textContent = 'Your browser replaces earlier step photos. Please choose all step photos at once.';
                steps.parentElement.insertAdjacentElement('afterend', notice);
                showSimpleSteps();
                return;
            }
            list.innerHTML = '';
            stepFiles.forEach(function (f, index) {
                var wrap = document.createElement('span'); wrap.className = 'relative';
                var i = document.createElement('img'); i.src = URL.createObjectURL(f); i.alt = ''; i.className = 'h-16 w-16 rounded-field object-cover';
                var x = document.createElement('button'); x.type = 'button'; x.textContent = '×'; x.setAttribute('aria-label', 'Remove this step photo');
                x.className = 'absolute left-0 top-0 rounded-full bg-base-100 px-1 text-sm font-bold';
                x.addEventListener('click', function () { stepFiles.splice(index, 1); showSteps(); });
                wrap.appendChild(i); wrap.appendChild(x); list.appendChild(wrap);
            });
            list.classList.toggle('hidden', !stepFiles.length); list.classList.toggle('flex', !!stepFiles.length);
        }

        steps.addEventListener('change', function () {
            if (simpleSteps) { showSimpleSteps(); return; }
            var tooMany = false, tooBig = false;
            Array.prototype.forEach.call(steps.files, function (f) {
                // the same file twice? skip it
                var same = stepFiles.some(function (g) { return g.name === f.name && g.size === f.size && g.lastModified === f.lastModified; });
                if (same) { return; }
                if (f.size > maxBytes) { tooBig = true; return; }
                if (stepsLeft() <= 0) { tooMany = true; return; }
                stepFiles.push(f);
            });
            if (tooBig) { toast('A step photo is bigger than ' + Math.round(maxBytes / 1048576) + ' MB. It was not added.'); }
            if (tooMany) { toast('At most ' + maxSteps + ' step photos, please. The extra ones were not added.'); }
            showSteps();
        });

        // A NEW post has the Cloudflare human check. If the form is sent before the check is finished, the server refuses it and
        // the chosen photos are lost. So we wait here until the check has written its answer into the form.
        if ($('.cf-turnstile', pf)) {
            pf.addEventListener('submit', function (event) {
                var humanAnswer = pf.querySelector('[name="cf-turnstile-response"]');
                if (!humanAnswer || humanAnswer.value === '') {
                    event.preventDefault();
                    // Close Preview first, so its dialog does not hide the warning.
                    var preview = $('#modal-preview');
                    if (preview.open) { preview.close(); }
                    toast('One moment, the human check is still running. Please try again in a second.');
                }
            });
        }

        // the Post button only works after the human-made box is ticked
        var pledge = $('[data-pledge]', pf), post = $('[data-post-btn]', pf);
        var sync = function () { post.disabled = !pledge.checked; };
        pledge.addEventListener('change', sync); sync();

        // tags: Enter or comma adds a tag, the little x removes it, suggestions add with one click
        var tagsBox = $('[data-tags]', pf), tagIn = $('[data-tag-input]', pf), tagVal = $('[data-tags-value]', pf);
        function tagList() { return $$('[data-tag]', tagsBox).map(function (t) { return t.getAttribute('data-tag'); }); }
        function saveTags() { tagVal.value = tagList().join(','); }
        function addTag(raw) {
            var t = raw.toLowerCase().replace(/^#/, '').replace(/[^a-z0-9\-_æøå]/g, '').slice(0, 30);
            if (!t || tagList().indexOf(t) !== -1 || tagList().length >= 8) { return; }
            var s = document.createElement('span'); s.className = 'badge badge-lg gap-1 bg-base-300 border-0'; s.setAttribute('data-tag', t);
            // Text nodes keep a member's tag as text, not HTML the browser could execute.
            s.textContent = '#' + t + ' ';
            var remove = document.createElement('button');
            remove.type = 'button'; remove.setAttribute('aria-label', 'Remove tag ' + t);
            remove.setAttribute('data-tag-x', ''); remove.textContent = '×';
            s.appendChild(remove);
            tagsBox.insertBefore(s, tagIn); saveTags();
        }
        tagIn.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); addTag(tagIn.value); tagIn.value = ''; }
            if (e.key === 'Backspace' && !tagIn.value) { var l = $$('[data-tag]', tagsBox).pop(); if (l) { l.remove(); saveTags(); } }
        });
        tagIn.addEventListener('blur', function () { if (tagIn.value) { addTag(tagIn.value); tagIn.value = ''; } });
        pf.addEventListener('click', function (e) {
            var x = e.target.closest('[data-tag-x]'); if (x) { x.parentElement.remove(); saveTags(); }
            var a = e.target.closest('[data-tag-add]'); if (a) { addTag(a.getAttribute('data-tag-add')); }
        });

        // categories: at most 3 (the rest grey out)
        var catBox = $('[data-cats]', pf);
        if (catBox) {
            var max = parseInt(catBox.getAttribute('data-max'), 10) || 3, cats = $$('input[type=checkbox]', catBox), chint = $('[data-cats-hint]', catBox);
            var syncCats = function () {
                var n = cats.filter(function (c) { return c.checked; }).length;
                cats.forEach(function (c) { c.disabled = !c.checked && n >= max; });
                chint.textContent = n >= max ? 'That is the maximum (' + max + '). Untick one to pick another.' : (n ? n + ' of ' + max + ' picked.' : 'Where should people find this? Up to ' + max + '.');
            };
            cats.forEach(function (c) { c.addEventListener('change', syncCats); }); syncCats();
        }

        // preview: copy what is typed into the feed-card preview
        $('[data-preview]', pf).addEventListener('click', function () {
            if (!pf.reportValidity()) { return; }
            if (catBox && !$$('input:checked', catBox).length) { toast('Pick at least one category.'); catBox.scrollIntoView({ block: 'center', behavior: 'smooth' }); return; }
            var d = $('#modal-preview');
            // Build formatting elements ourselves. Member text always stays in text nodes.
            var description = $('[data-pv=description]', d);
            var text = pf.elements.description.value || pf.elements.title.value;
            // Match the same bold and italic markers as format_text() in PHP, including text across lines.
            var pattern = /\*\*\*([\s\S]+?)\*\*\*|\*\*([\s\S]+?)\*\*|(?<![\w*])\*(?!\s)([\s\S]+?)\*(?![\w*])|#([a-z0-9_-]+)/gi;
            var match, previous = 0;
            description.replaceChildren();
            while ((match = pattern.exec(text)) !== null) {
                description.appendChild(document.createTextNode(text.slice(previous, match.index)));
                var part = document.createElement(match[1] || match[2] ? 'strong' : (match[3] ? 'em' : 'span'));
                if (match[1]) {
                    // Nest italic inside bold when the text has three stars on each side.
                    var italic = document.createElement('em');
                    italic.textContent = match[1];
                    part.appendChild(italic);
                } else {
                    if (match[4]) { part.className = 'font-bold text-primary'; }
                    part.textContent = match[2] || match[3] || '#' + match[4];
                }
                description.appendChild(part);
                previous = pattern.lastIndex;
            }
            description.appendChild(document.createTextNode(text.slice(previous)));
            $('[data-pv=title]', d).textContent = pf.elements.title.value;
            var categoryPreview = $('[data-pv=category]', d);
            categoryPreview.replaceChildren();
            $$('input:checked', catBox).forEach(function (c) {
                var badge = document.createElement('span');
                badge.className = 'badge badge-ghost'; badge.textContent = c.parentElement.textContent.trim();
                categoryPreview.appendChild(badge);
            });
            var tagPreview = $('[data-pv=tags]', d);
            tagPreview.replaceChildren();
            tagList().forEach(function (t) {
                var tag = document.createElement('span');
                tag.className = 'font-bold text-primary'; tag.textContent = '#' + t;
                if (tagPreview.childNodes.length) { tagPreview.appendChild(document.createTextNode(' ')); }
                tagPreview.appendChild(tag);
            });
            var im = $('[data-pv-img]', d); im.src = pimg.src || ''; im.alt = pf.elements.alt.value;
            d.showModal();
        });
        $$('[data-submit-as]').forEach(function (b) {
            b.addEventListener('click', function () {
                var real = pf.querySelector('button[name=action][value=' + b.getAttribute('data-submit-as') + ']');
                if (b.getAttribute('data-submit-as') === 'publish' && !pledge.checked) { $('#modal-preview').close(); pledge.focus(); toast('Please tick the human-made box first.'); return; }
                pf.requestSubmit(real);
            });
        });
    }


    /* ---------- Prepare large pictures before upload ----------
       The browser makes a smaller JPEG for the cover, step photos or avatar.
       PHP still checks the uploaded files. Without JavaScript, the usual upload works as before. */
    var SHRINK_TO_SIDE = 2000;

    // Prepare one picture. The callback receives the file and whether preparation failed.
    function shrinkOne(file, maxBytes, done) {
        // Other file types stay untouched, so PHP can refuse them as before.
        var allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (allowed.indexOf(file.type) === -1) {
            done(file, false);
            return;
        }
        var picture = new Image();
        var address;
        try {
            address = URL.createObjectURL(file);
        } catch (error) {
            console.warn('Could not open the selected picture.', error);
            done(file, true);
            return;
        }

        picture.onerror = function () {
            URL.revokeObjectURL(address);
            done(file, true);
        };
        picture.onload = function () {
            URL.revokeObjectURL(address);
            var width = picture.naturalWidth;
            var height = picture.naturalHeight;
            var longest = Math.max(width, height);
            if (longest <= SHRINK_TO_SIDE && file.size <= maxBytes) {
                done(file, false);
                return;
            }

            // Both sides use the same scale, so the picture keeps its shape.
            var scale = Math.min(1, SHRINK_TO_SIDE / longest);
            var newWidth = Math.max(1, Math.round(width * scale));
            var newHeight = Math.max(1, Math.round(height * scale));
            var quality = 0.9;
            var canvas = document.createElement('canvas');

            function makeCopy() {
                try {
                    canvas.width = newWidth;
                    canvas.height = newHeight;
                    var pen = canvas.getContext('2d');
                    if (!pen || !canvas.toBlob) {
                        done(file, true);
                        return;
                    }
                    // A white background keeps transparent parts from turning black in JPEG.
                    pen.fillStyle = '#ffffff';
                    pen.fillRect(0, 0, newWidth, newHeight);
                    pen.drawImage(picture, 0, 0, newWidth, newHeight);
                    canvas.toBlob(function (blob) {
                        if (!blob) {
                            done(file, true);
                            return;
                        }
                        if (blob.size <= maxBytes) {
                            var newName = file.name.replace(/\.[^.]*$/, '') + '.jpg';
                            var smaller;
                            try {
                                smaller = new File([blob], newName, { type: 'image/jpeg', lastModified: file.lastModified });
                            } catch (error) {
                                console.warn('Could not create the smaller picture.', error);
                                done(file, true);
                                return;
                            }
                            done(smaller, false);
                            return;
                        }

                        // Try a little more compression, then a smaller picture if it is still too large.
                        if (quality > 0.6) {
                            quality = Math.round((quality - 0.1) * 10) / 10;
                        } else {
                            newWidth = Math.round(newWidth * 0.8);
                            newHeight = Math.round(newHeight * 0.8);
                            if (Math.min(newWidth, newHeight) < 200) {
                                done(file, true);
                                return;
                            }
                            quality = 0.9;
                        }
                        makeCopy();
                    }, 'image/jpeg', quality);
                } catch (error) {
                    console.warn('Could not prepare the selected picture.', error);
                    done(file, true);
                }
            }
            makeCopy();
        };
        picture.src = address;
    }

    // Each form waits for its selected pictures before it sends the form.
    $$('form').forEach(function (form) {
        var inputs = $$('input[type="file"][data-shrink]', form);
        if (inputs.length === 0) { return; }
        var statuses = $$('[data-shrink-status]', form);
        var maxBytes = parseInt(form.getAttribute('data-max-bytes'), 10);
        var pending = 0;
        var queued = false;
        var submitter = null;
        var failed = false;
        var latest = new WeakMap();

        // Show the same message beside the pictures and the form buttons.
        function showShrinkStatus(message) {
            statuses.forEach(function (status) { status.textContent = message; });
        }

        // The original files remain available if this browser cannot replace a file selection.
        if (statuses.length === 0 || !maxBytes || typeof DataTransfer !== 'function') {
            showShrinkStatus('Your browser cannot prepare pictures. The usual upload limits still apply.');
            return;
        }

        // Update the message, then send a waiting form only after every picture is ready.
        function finished() {
            pending = pending - 1;
            if (pending > 0) { return; }
            if (failed) {
                showShrinkStatus('Could not prepare a picture. Please try another picture or try saving again.');
                queued = false;
                return;
            }
            showShrinkStatus('');
            if (queued) {
                queued = false;
                if (submitter) {
                    form.requestSubmit(submitter);
                } else {
                    form.requestSubmit();
                }
            }
        }

        // Capture runs before the existing photo preview and step-photo listeners.
        form.addEventListener('change', function (event) {
            var input = event.target;
            if (!input.matches || !input.matches('input[type="file"][data-shrink]')) { return; }
            if (input.getAttribute('data-shrunk') === 'yes') {
                input.removeAttribute('data-shrunk');
                return;
            }

            // Ignore an older result if the visitor chooses or clears a file while it is being prepared.
            var job = {};
            latest.set(input, job);
            if (!input.files || input.files.length === 0) { return; }
            event.stopImmediatePropagation();
            if (pending === 0) { failed = false; }
            pending = pending + 1;
            showShrinkStatus('Preparing pictures...');
            var chosen = Array.prototype.slice.call(input.files);
            var ready = [];
            var position = 0;
            var jobFailed = false;

            // Prepare step photos one at a time to avoid opening them all at once.
            function nextPicture() {
                if (position < chosen.length) {
                    shrinkOne(chosen[position], maxBytes, function (file, didFail) {
                        if (latest.get(input) !== job) {
                            finished();
                            return;
                        }
                        ready.push(file);
                        if (didFail) { jobFailed = true; }
                        position = position + 1;
                        nextPicture();
                    });
                    return;
                }

                if (latest.get(input) === job) {
                    try {
                        var box = new DataTransfer();
                        ready.forEach(function (file) { box.items.add(file); });
                        input.files = box.files;
                    } catch (error) {
                        console.warn('Could not replace the selected pictures.', error);
                        jobFailed = true;
                    }
                    if (jobFailed) { failed = true; }
                    input.setAttribute('data-shrunk', 'yes');
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }
                finished();
            }
            nextPicture();
        }, true);

        // Keep the clicked button, so Save draft and Publish still do their own jobs.
        form.addEventListener('submit', function (event) {
            if (pending === 0) { return; }
            event.preventDefault();
            event.stopImmediatePropagation();
            queued = true;
            submitter = event.submitter;
            showShrinkStatus('Preparing pictures. Your form will be sent when they are ready.');
        }, true);
    });

})();
