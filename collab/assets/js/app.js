/* =========================================================================
   Talabalita — interactions
   HTMX swaps partials, Alpine owns menus/flash state, Lucide renders icons,
   Motion One handles scroll reveals. Everything degrades without JS.
   ========================================================================= */
(function () {
    'use strict';

    var doc = document;
    var body = doc.body;
    var bound = new Set();
    var revealed = new WeakSet();
    var listeners = new WeakMap();
    var handlerIds = new WeakMap();
    var nextHandlerId = 0;

    function handlerId(handler) {
        if (!handlerIds.has(handler)) {
            handlerIds.set(handler, ++nextHandlerId);
        }
        return handlerIds.get(handler);
    }

    /* ---------- Helpers ------------------------------------------------- */

    function $(selector, scope) {
        return (scope || doc).querySelector(selector);
    }

    function $$(selector, scope) {
        return Array.prototype.slice.call((scope || doc).querySelectorAll(selector));
    }

    function on(target, event, handler, options) {
        if (!target) {
            return;
        }
        var events = listeners.get(target);
        if (!events) {
            events = new Set();
            listeners.set(target, events);
        }
        var key = event + ':' + handlerId(handler);
        if (events.has(key)) {
            return;
        }
        events.add(key);
        target.addEventListener(event, handler, options);
    }

    function once(target, event, handler) {
        if (!target) {
            return;
        }
        var events = listeners.get(target);
        if (!events) {
            events = new Set();
            listeners.set(target, events);
        }
        var key = event + ':once:' + handlerId(handler);
        if (events.has(key)) {
            return;
        }
        events.add(key);
        target.addEventListener(event, handler, { once: true });
    }

    function focusableIn(container) {
        if (!container) {
            return [];
        }
        var selector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
        return $$(selector, container).filter(function (el) {
            return !el.hidden && el.offsetParent !== null;
        });
    }

    function trapFocus(event, container) {
        if (event.key !== 'Tab') {
            return;
        }
        var items = focusableIn(container);
        if (!items.length) {
            return;
        }
        var first = items[0];
        var last = items[items.length - 1];
        if (event.shiftKey && doc.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && doc.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    var toastRegion = null;

    function toast(message, type) {
        if (!message) {
            return;
        }

        if (!toastRegion) {
            toastRegion = doc.createElement('div');
            toastRegion.className = 'toast-region';
            toastRegion.setAttribute('role', 'status');
            toastRegion.setAttribute('aria-live', 'polite');
            body.appendChild(toastRegion);
        }

        var el = doc.createElement('div');
        el.className = 'toast' + (type === 'error' ? ' is-error' : '');
        el.textContent = message;
        toastRegion.appendChild(el);

        window.setTimeout(function () {
            el.classList.add('is-leaving');
            window.setTimeout(function () {
                if (el.parentNode) {
                    el.parentNode.removeChild(el);
                }
            }, 240);
        }, 2700);
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function (resolve, reject) {
            var field = doc.createElement('textarea');
            field.value = text;
            field.setAttribute('readonly', 'readonly');
            field.style.position = 'fixed';
            field.style.top = '-1000px';
            field.style.opacity = '0';
            body.appendChild(field);
            field.select();

            try {
                var ok = doc.execCommand('copy');
                body.removeChild(field);
                ok ? resolve() : reject(new Error('Copy failed'));
            } catch (error) {
                body.removeChild(field);
                reject(error);
            }
        });
    }

    /* ---------- Alpine component --------------------------------------- */

    doc.addEventListener('alpine:init', function () {
        if (!window.Alpine) {
            return;
        }
        window.Alpine.data('flashMessage', function () {
            return {
                open: true
            };
        });

    });

    /* ---------- Pricing estimator -------------------------------------- */

    window.pricingCalculator = function (dataId, contactUrl) {
        var config = {};
        try {
            config = JSON.parse(document.getElementById(dataId).textContent);
        } catch (error) {
            config = {};
        }
        var services = (config && config.services) || [];
        var addons = (config && config.addons) || [];

        return {
            services: services,
            addons: addons,
            contactUrl: contactUrl || '/contact',
            serviceKey: services.length ? services[0].key : '',
            packageIndex: 1,
            selectedAddons: [],

            get service() {
                var key = this.serviceKey;
                var match = this.services.filter(function (item) { return item.key === key; })[0];
                return match || this.services[0] || null;
            },
            get packages() {
                var svc = this.service;
                return svc ? svc.packages : [];
            },
            get currentPackage() {
                var list = this.packages;
                if (!list.length) { return null; }
                var index = Math.max(0, Math.min(this.packageIndex, list.length - 1));
                return list[index];
            },
            get unitLabel() {
                var svc = this.service;
                return svc && svc.unit === 'month' ? '/month' : '';
            },
            get addonRate() {
                var self = this;
                return this.addons.reduce(function (sum, addon) {
                    return sum + (self.selectedAddons.indexOf(addon.key) !== -1 ? addon.multiplier : 0);
                }, 0);
            },
            get addonLabels() {
                var self = this;
                return this.addons
                    .filter(function (addon) { return self.selectedAddons.indexOf(addon.key) !== -1; })
                    .map(function (addon) { return addon.label; });
            },
            get total() {
                var base = this.currentPackage ? this.currentPackage.price : 0;
                return Math.round((base * (1 + this.addonRate)) / 1000) * 1000;
            },
            formatPrice: function (value) {
                return '₱' + Number(value || 0).toLocaleString('en-PH');
            },
            get formattedTotal() {
                return this.formatPrice(this.total);
            },
            get proposalUrl() {
                var params = new URLSearchParams();
                if (this.service) {
                    params.set('service', this.service.label);
                }
                if (this.currentPackage) {
                    params.set('package', this.currentPackage.label);
                }
                if (this.total) {
                    params.set('estimate', String(this.total));
                }
                if (this.service && this.service.unit === 'month') {
                    params.set('unit', 'month');
                }
                if (this.addonLabels.length) {
                    params.set('addons', this.addonLabels.join(', '));
                }
                var query = params.toString();
                return query ? this.contactUrl + '?' + query : this.contactUrl;
            },
            selectService: function (key) {
                this.serviceKey = key;
                this.packageIndex = Math.min(1, Math.max(0, this.packages.length - 1));
            },
            isAddonSelected: function (key) {
                return this.selectedAddons.indexOf(key) !== -1;
            }
        };
    };

    /* ---------- Lucide icons ------------------------------------------- */

    function renderIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons({ attrs: { 'stroke-width': 1.8 } });
        }
    }

    /* ---------- Motion One scroll reveals ------------------------------ */

    function initReveals() {
        if (!window.Motion || !window.Motion.inView || !window.Motion.animate) {
            return;
        }
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        doc.documentElement.classList.add('motion-ready');

        $$('[data-reveal]').forEach(function (element) {
            if (revealed.has(element)) {
                return;
            }
            revealed.add(element);

            window.Motion.inView(element, function (entry) {
                var target = (entry && (entry.target || entry.element)) || element;
                window.Motion.animate(
                    target,
                    { opacity: [0, 1], transform: ['translateY(14px)', 'translateY(0)'] },
                    { duration: 0.55, easing: 'ease-out' }
                );
            }, { margin: '0px 0px -40px 0px' });
        });
    }

    /* ---------- Focus trapping for Alpine-driven menus ----------------- */

    on(doc, 'keydown', function (event) {
        var nav = doc.getElementById('site-nav');
        var sidebar = doc.getElementById('dash-sidebar');
        if (nav && nav.classList.contains('is-open')) {
            trapFocus(event, nav);
        }
        if (sidebar && body.classList.contains('dash-open')) {
            trapFocus(event, sidebar);
        }
    });

    /* ---------- HTMX integration --------------------------------------- */

    function updateShortlistUI(profileId, saved, count) {
        $$('[data-shortlist-count]').forEach(function (counter) {
            counter.textContent = String(count);
            counter.classList.toggle('has-items', count > 0);
            counter.setAttribute('aria-label', count + (count === 1 ? ' saved profile' : ' saved profiles'));
        });

        $$('.js-save[data-profile-id="' + profileId + '"]').forEach(function (button) {
            button.classList.toggle('is-saved', saved);
            button.setAttribute('aria-pressed', saved ? 'true' : 'false');
            button.setAttribute('aria-label', saved ? 'Remove from shortlist' : 'Save to shortlist');

            var label = $('.js-save-label', button);
            if (label) {
                label.textContent = saved ? 'Saved' : 'Save';
            }
        });
    }

    on(body, 'shortlist:updated', function (event) {
        var detail = event.detail || {};
        updateShortlistUI(Number(detail.profileId), !!detail.saved, Number(detail.count) || 0);
        toast(detail.message || 'Shortlist updated');

        if (!detail.saved && window.location.pathname.indexOf('/shortlist') !== -1) {
            window.setTimeout(function () {
                window.location.reload();
            }, 800);
        }
    });

    on(body, 'htmx:afterSwap', function () {
        renderIcons();
        initReveals();
        initHeroTyping();
    });

    on(body, 'htmx:responseError', function () {
        toast('That update could not be loaded. Please try again.', 'error');
    });

    /* ---------- Copy buttons ------------------------------------------- */

    on(doc, 'click', function (event) {
        var button = event.target.closest && event.target.closest('[data-copy]');
        if (!button) {
            return;
        }

        var value = button.getAttribute('data-copy') || '';
        var original = button.innerHTML;

        copyText(value)
            .then(function () {
                button.textContent = 'Copied!';
                toast('Link copied to your clipboard');
                window.setTimeout(function () {
                    button.innerHTML = original;
                    renderIcons();
                }, 1700);
            })
            .catch(function () {
                toast('Copy failed. Select the link and copy it manually.', 'error');
            });
    });

    /* ---------- Auto-submit selects ------------------------------------ */

    on(doc, 'change', function (event) {
        var control = event.target.closest && event.target.closest('[data-auto-submit]');
        if (!control) {
            return;
        }
        var form = control.form || control.closest('form');
        if (!form) {
            return;
        }
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    });

    /* ---------- Confirmation dialog (progressive enhancement) ---------- */

    var confirmDialog = null;
    var pendingForm = null;
    var confirmMessage = null;

    function buildConfirmDialog() {
        if (confirmDialog) {
            return confirmDialog;
        }
        if (!doc.createElement('dialog') || typeof doc.createElement('dialog').showModal !== 'function') {
            return null;
        }

        confirmDialog = doc.createElement('dialog');
        confirmDialog.className = 'confirm-dialog';
        confirmDialog.setAttribute('aria-labelledby', 'confirm-dialog-title');
        confirmDialog.setAttribute('aria-describedby', 'confirm-dialog-message');

        var icon = doc.createElement('span');
        icon.className = 'confirm-dialog-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.innerHTML = '<i data-lucide="circle-alert" class="icon" style="width:22px;height:22px"></i>';

        var title = doc.createElement('h2');
        title.id = 'confirm-dialog-title';
        title.textContent = 'Please confirm';

        confirmMessage = doc.createElement('p');
        confirmMessage.id = 'confirm-dialog-message';
        confirmMessage.className = 'confirm-dialog-message';

        var actions = doc.createElement('div');
        actions.className = 'confirm-dialog-actions';

        var cancel = doc.createElement('button');
        cancel.type = 'button';
        cancel.className = 'btn btn-outline';
        cancel.textContent = 'Cancel';
        on(cancel, 'click', function () {
            pendingForm = null;
            confirmDialog.close();
        });

        var ok = doc.createElement('button');
        ok.type = 'button';
        ok.className = 'btn btn-danger';
        ok.textContent = 'Yes, continue';
        on(ok, 'click', function () {
            var form = pendingForm;
            pendingForm = null;
            confirmDialog.close();
            if (form) {
                form.setAttribute('data-confirmed', '1');
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }
        });

        actions.appendChild(cancel);
        actions.appendChild(ok);
        confirmDialog.appendChild(icon);
        confirmDialog.appendChild(title);
        confirmDialog.appendChild(confirmMessage);
        confirmDialog.appendChild(actions);
        body.appendChild(confirmDialog);
        renderIcons();

        on(confirmDialog, 'cancel', function () {
            pendingForm = null;
        });

        return confirmDialog;
    }

    on(doc, 'submit', function (event) {
        var form = event.target;
        if (!form || !form.matches || !form.matches('form[data-confirm]')) {
            return;
        }
        if (form.getAttribute('data-confirmed') === '1') {
            form.removeAttribute('data-confirmed');
            return;
        }

        event.preventDefault();
        var message = form.getAttribute('data-confirm') || 'Are you sure?';
        var dialog = buildConfirmDialog();

        if (!dialog) {
            if (window.confirm(message)) {
                form.setAttribute('data-confirmed', '1');
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }
            return;
        }

        confirmMessage.textContent = message;
        pendingForm = form;
        dialog.showModal();
    });

    /* ---------- Character counters ------------------------------------- */

    function initCounters() {
        $$('[data-counter]').forEach(function (input) {
            if (bound.has(input)) {
                return;
            }
            bound.add(input);

            var scope = input.closest('.field') || input.parentNode;
            var output = $('[data-counter-output]', scope);
            var max = parseInt(input.getAttribute('data-counter-max') || input.getAttribute('maxlength') || '0', 10);

            if (!output) {
                return;
            }

            function render() {
                var value = input.value || '';
                if (max >= 20000) {
                    var words = value.trim() === '' ? 0 : value.trim().split(/\s+/).length;
                    output.textContent = words.toLocaleString() + ' words';
                } else if (max > 0) {
                    output.textContent = value.length.toLocaleString() + ' / ' + max.toLocaleString();
                } else {
                    output.textContent = value.length.toLocaleString() + ' characters';
                }
                output.style.color = max > 0 && value.length > max ? 'var(--red)' : '';
            }

            on(input, 'input', render);
            render();
        });
    }

    /* ---------- Profile photo preview ---------------------------------- */

    on(doc, 'change', function (event) {
        var input = event.target.closest && event.target.closest('[data-photo-input]');
        if (!input) {
            return;
        }
        var file = input.files && input.files[0];
        if (!file) {
            return;
        }

        if (file.size > 3 * 1024 * 1024) {
            toast('That photo is larger than 3 MB. Please choose a smaller file.', 'error');
            input.value = '';
            return;
        }

        var preview = $('[data-photo-preview]');
        var fallback = $('[data-photo-fallback]');
        if (!preview || !window.FileReader) {
            return;
        }

        var reader = new FileReader();
        reader.onload = function (loadEvent) {
            preview.src = String(loadEvent.target.result);
            preview.hidden = false;
            if (fallback) {
                fallback.hidden = true;
            }
        };
        reader.readAsDataURL(file);
    });

    /* ---------- Generic cover/photo previews --------------------------- */

    on(doc, 'change', function (event) {
        var input = event.target.closest && event.target.closest('[data-image-upload]');
        if (!input) {
            return;
        }

        var kind = input.getAttribute('data-image-upload');
        var scope = input.closest('.image-upload') || doc;
        var preview = $('[data-image-preview="' + kind + '"]', scope);
        var fallback = $('[data-image-fallback="' + kind + '"]', scope);
        var file = input.files && input.files[0];

        if (!preview) {
            return;
        }
        if (!file) {
            preview.hidden = true;
            if (fallback) {
                fallback.hidden = false;
            }
            return;
        }
        if (file.size > 3 * 1024 * 1024) {
            toast('That image is larger than 3 MB. Please choose a smaller file.', 'error');
            input.value = '';
            return;
        }
        if (!window.FileReader) {
            return;
        }

        var reader = new FileReader();
        reader.onload = function (loadEvent) {
            preview.src = String(loadEvent.target.result);
            preview.hidden = false;
            if (fallback) {
                fallback.hidden = true;
            }
        };
        reader.readAsDataURL(file);
    });

    /* ---------- Skill picker ------------------------------------------- */

    function initSkillPicker() {
        var filter = $('[data-skill-filter]');
        var rows = $$('[data-skill-row]');
        var count = $('[data-skill-count]');
        var empty = $('[data-skills-empty]');
        var boxes = $$('[data-skill-checkbox]');
        var maxSkills = 20;

        function checked() {
            return boxes.filter(function (box) {
                return box.checked;
            });
        }

        function refreshCount() {
            if (count) {
                count.textContent = checked().length + ' / ' + maxSkills;
            }
        }

        boxes.forEach(function (box) {
            if (bound.has(box)) {
                return;
            }
            bound.add(box);

            var row = box.closest('[data-skill-row]');
            var level = row ? $('[data-skill-level]', row) : null;

            function paint() {
                if (row) {
                    row.classList.toggle('is-checked', box.checked);
                }
                if (level) {
                    level.disabled = !box.checked;
                }
            }

            paint();
            on(box, 'change', function () {
                if (box.checked && checked().length > maxSkills) {
                    box.checked = false;
                    paint();
                    toast('You can feature up to ' + maxSkills + ' skills.', 'error');
                    return;
                }
                paint();
                refreshCount();
            });
        });

        refreshCount();

        if (filter && rows.length && !bound.has(filter)) {
            bound.add(filter);
            on(filter, 'input', function () {
                var query = filter.value.trim().toLowerCase();
                var visible = 0;
                rows.forEach(function (row) {
                    var name = (row.getAttribute('data-name') || row.textContent || '').toLowerCase();
                    var match = query === '' || name.indexOf(query) !== -1;
                    row.hidden = !match;
                    if (match) {
                        visible++;
                    }
                });
                if (empty) {
                    empty.hidden = visible !== 0;
                }
            });
        }
    }

    /* ---------- Select-on-focus, go back, back to top ------------------- */

    on(doc, 'focusin', function (event) {
        var input = event.target.closest && event.target.closest('[data-select-on-focus]');
        if (input) {
            input.select();
        }
    });

    on(doc, 'click', function (event) {
        var target = event.target;
        if (!target || !target.closest) {
            return;
        }

        var goBack = target.closest('[data-go-back]');
        if (goBack) {
            if (window.history.length > 1) {
                window.history.back();
            } else {
                window.location.href = '/';
            }
            return;
        }

        var top = target.closest('[data-back-to-top]');
        if (top) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });

    (function () {
        var button = $('[data-back-to-top]');
        if (!button) {
            return;
        }
        function update() {
            button.classList.toggle('is-visible', window.scrollY > 300);
        }
        on(window, 'scroll', update, { passive: true });
        update();
    })();

    /* ---------- Flash tidy-up ------------------------------------------ */

    once(window, 'load', function () {
        window.setTimeout(function () {
            $$('.flash-wrap .alert-success, .flash-wrap .alert-info').forEach(function (alert) {
                alert.style.transition = 'opacity .35s ease, transform .35s ease, margin .35s ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-4px)';
                window.setTimeout(function () {
                    alert.style.display = 'none';
                }, 360);
            });
        }, 7000);
    });

    /* ---------- Sponsor hover preview ---------------------------------- */

    function initSponsorPreview() {
        var band = $('[data-sponsor-band]');
        if (!band) {
            return;
        }

        var preview = $('[data-sponsor-preview]', band);
        var shot = $('[data-sponsor-preview-shot]', preview || band);
        var image = $('[data-sponsor-preview-image]', preview || band);
        var clone = $('[data-sponsor-preview-image-clone]', preview || band);
        var name = $('[data-sponsor-preview-name]', preview || band);
        var fallback = $('[data-sponsor-preview-fallback]', preview || band);

        if (!preview || !shot || !image || !clone || !name) {
            return;
        }

        var base = band.getAttribute('data-sponsor-endpoint-base') || '/sponsor-image/';
        var cache = Object.create(null);
        var activeId = null;
        var autoFrame = null;
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function stopAutoScroll() {
            if (autoFrame) {
                cancelAnimationFrame(autoFrame);
                autoFrame = null;
            }
            shot.scrollTop = 0;
        }

        function startAutoScroll() {
            stopAutoScroll();
            if (reduceMotion || typeof requestAnimationFrame !== 'function') {
                return;
            }

            var started = null;
            var duration = 9000;

            function step(time) {
                if (started === null) {
                    started = time;
                }
                var progress = Math.min((time - started) / duration, 1);
                var designHeight = image.offsetHeight;
                if (designHeight > 0) {
                    shot.scrollTop = designHeight * progress;
                }
                if (progress < 1) {
                    autoFrame = requestAnimationFrame(step);
                }
            }

            autoFrame = requestAnimationFrame(step);
        }

        function apply(src) {
            stopAutoScroll();

            if (src) {
                image.src = src;
                clone.src = src;
                image.hidden = false;
                clone.hidden = false;
                image.onerror = function () {
                    image.hidden = true;
                    clone.hidden = true;
                    if (fallback) {
                        fallback.hidden = false;
                    }
                };
                image.onload = function () {
                    if (!image.hidden) {
                        startAutoScroll();
                    }
                };
                if (fallback) {
                    fallback.hidden = true;
                }
                if (image.complete && image.naturalWidth > 0) {
                    startAutoScroll();
                }
            } else {
                image.hidden = true;
                clone.hidden = true;
                image.removeAttribute('src');
                clone.removeAttribute('src');
                if (fallback) {
                    fallback.hidden = false;
                }
            }
        }

        function show(link) {
            var id = link.getAttribute('data-sponsor-id') || '';
            if (!id) {
                return;
            }

            activeId = id;
            stopAutoScroll();
            name.textContent = link.getAttribute('data-sponsor-name') || '';
            image.hidden = true;
            clone.hidden = true;
            image.removeAttribute('src');
            clone.removeAttribute('src');
            if (fallback) {
                fallback.hidden = false;
            }
            preview.setAttribute('data-visible', 'true');
            preview.setAttribute('aria-hidden', 'false');

            if (Object.prototype.hasOwnProperty.call(cache, id)) {
                apply(cache[id]);
                return;
            }

            cache[id] = null;
            fetch(base + encodeURIComponent(id), { credentials: 'same-origin' })
                .then(function (response) {
                    return response.ok ? response.json() : null;
                })
                .then(function (data) {
                    if (activeId !== id) {
                        return;
                    }
                    var src = data && data.image ? data.image : null;
                    cache[id] = src;
                    apply(src);
                })
                .catch(function () {});
        }

        function hide() {
            activeId = null;
            stopAutoScroll();
            preview.setAttribute('data-visible', 'false');
            preview.setAttribute('aria-hidden', 'true');
        }

        on(band, 'mouseover', function (event) {
            var link = event.target.closest && event.target.closest('[data-sponsor-link]');
            if (link && band.contains(link)) {
                show(link);
            }
        });

        on(band, 'focusin', function (event) {
            var link = event.target.closest && event.target.closest('[data-sponsor-link]');
            if (link && band.contains(link)) {
                show(link);
            }
        });

        on(band, 'mouseout', function (event) {
            var link = event.target.closest && event.target.closest('[data-sponsor-link]');
            if (!link) {
                return;
            }
            var next = event.relatedTarget;
            if (next && link.contains(next)) {
                return;
            }
            hide();
        });

        on(band, 'focusout', function (event) {
            var link = event.target.closest && event.target.closest('[data-sponsor-link]');
            if (!link) {
                return;
            }
            var next = event.relatedTarget;
            if (next && link.contains(next)) {
                return;
            }
            hide();
        });
    }

    /* ---------- Boot --------------------------------------------------- */

    /* ---------- Sponsor carousel ---------------------------------------- */

    function initSponsorCarousel() {
        var root = $('[data-sponsor-carousel]');
        if (!root) { return; }
        var track = $('.sponsor-carousel-track', root);
        var allSlides = $$('[data-sponsor-slide]', root);
        var dotWrap = $('.sponsor-carousel-dots', root);
        var base = root.getAttribute('data-sponsor-endpoint-base') || '/sponsor-image/';
        var cache = Object.create(null);
        var batchSize = Math.min(6, allSlides.length);
        var order = [];
        var active = 0;
        var timer = null;

        if (!track || !dotWrap || !allSlides.length) { return; }

        function shuffled() {
            var idx = allSlides.map(function (_, i) { return i; });
            for (var i = idx.length - 1; i > 0; i--) {
                var j = Math.floor(Math.random() * (i + 1));
                var tmp = idx[i]; idx[i] = idx[j]; idx[j] = tmp;
            }
            return idx.slice(0, batchSize);
        }

        function slideAt(pos) { return allSlides[order[pos]]; }

        function apply(slide, src) {
            var img = $('[data-sponsor-slide-image]', slide);
            var fallback = $('[data-sponsor-slide-fallback]', slide);
            if (!img) { return; }
            if (!src) { img.hidden = true; if (fallback) { fallback.hidden = false; } return; }
            img.onload = function () { img.hidden = false; if (fallback) { fallback.hidden = true; } };
            img.onerror = function () { img.hidden = true; if (fallback) { fallback.hidden = false; } };
            img.src = src;
        }

        function load(pos) {
            var slide = slideAt(pos);
            var id = slide.getAttribute('data-sponsor-id');
            if (!id || Object.prototype.hasOwnProperty.call(cache, id)) { return; }
            cache[id] = null;
            fetch(base + encodeURIComponent(id), { credentials: 'same-origin' })
                .then(function (response) { return response.ok ? response.json() : null; })
                .then(function (data) {
                    var src = data && data.image ? data.image : null;
                    cache[id] = src;
                    if (active === pos) { apply(slide, src); }
                })
                .catch(function () {});
        }

        function renderDots() {
            dotWrap.innerHTML = '';
            order.forEach(function (_, i) {
                var dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'sponsor-dot' + (i === active ? ' is-active' : '');
                var heading = slideAt(i).querySelector('h3');
                dot.setAttribute('aria-label', 'Show ' + (heading ? heading.textContent.trim() : 'sponsor'));
                dot.setAttribute('aria-selected', i === active ? 'true' : 'false');
                on(dot, 'click', function () { show(i); });
                dotWrap.appendChild(dot);
            });
        }

        function newBatch() {
            order = shuffled();
            active = 0;
            // Put the chosen batch first so translateX() shows the active slide.
            order.forEach(function (idx) { track.appendChild(allSlides[idx]); });
            allSlides.forEach(function (slide, i) {
                if (order.indexOf(i) === -1) { track.appendChild(slide); }
            });
            allSlides.forEach(function (slide, i) {
                var visible = order.indexOf(i) !== -1;
                slide.hidden = !visible;
                slide.classList.toggle('is-active', i === order[0]);
                slide.setAttribute('aria-hidden', i === order[0] ? 'false' : 'true');
            });
            renderDots();
            track.style.transform = 'translateX(0%)';
            load(0);
        }

        function show(index) {
            if (index >= order.length) { newBatch(); return; }
            active = (index + order.length) % order.length;
            track.style.transform = 'translateX(-' + (active * 100) + '%)';
            order.forEach(function (slideIdx, pos) {
                var slide = allSlides[slideIdx];
                slide.classList.toggle('is-active', pos === active);
                slide.setAttribute('aria-hidden', pos === active ? 'false' : 'true');
            });
            Array.prototype.forEach.call(dotWrap.children, function (dot, i) {
                dot.classList.toggle('is-active', i === active);
                dot.setAttribute('aria-selected', i === active ? 'true' : 'false');
            });
            load(active);
        }

        function start() {
            if (order.length < 2 || timer) { return; }
            timer = window.setInterval(function () { show(active + 1); }, 7000);
        }
        function stop() { if (timer) { window.clearInterval(timer); timer = null; } }

        on($('[data-sponsor-prev]', root), 'click', function () { show(active - 1); });
        on($('[data-sponsor-next]', root), 'click', function () { show(active + 1); });
        on(root, 'mouseenter', stop);
        on(root, 'focusin', stop);
        on(root, 'mouseleave', start);
        on(root, 'focusout', start);

        newBatch();
        start();
    }
    function initHeroScroll() {
        var button = $('[data-scroll-to]');
        if (!button) { return; }
        on(button, 'click', function () {
            var target = $(button.getAttribute('data-scroll-to'));
            if (target) { target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
        });
    }
    function initHeroTyping() {
        var target = $('[data-hero-typed]');
        if (!target || bound.has(target)) { return; }
        bound.add(target);

        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduceMotion) { return; }

        var phrases = [
            'gets it done.',
            'gets results.',
            'makes it happen.',
            'builds with care.'
        ];
        var phraseIndex = 0;
        var position = phrases[0].length;
        var deleting = true;
        var timer = null;

        function schedule(delay) {
            timer = window.setTimeout(typeNext, delay);
        }

        function typeNext() {
            timer = null;
            if (doc.hidden) { return; }

            var phrase = phrases[phraseIndex];
            if (deleting) {
                position -= 1;
                target.textContent = phrase.slice(0, position);
                if (position === 0) {
                    deleting = false;
                    phraseIndex = (phraseIndex + 1) % phrases.length;
                    schedule(180);
                } else {
                    schedule(38);
                }
                return;
            }

            position += 1;
            target.textContent = phrase.slice(0, position);
            if (position === phrase.length) {
                deleting = true;
                schedule(5000);
            } else {
                schedule(68);
            }
        }

        on(doc, 'visibilitychange', function () {
            if (doc.hidden && timer) {
                window.clearTimeout(timer);
                timer = null;
            } else if (!doc.hidden && !timer) {
                schedule(500);
            }
        });

        schedule(5000);
    }
    function initSpecialtyDetails() {
        var stage = $('[data-specialty-stage]');
        if (!stage) { return; }

        var options = $$('[data-specialty-option]', stage);
        var panel = $('.specialty-detail', stage);
        var title = $('[data-specialty-title]', panel);
        var description = $('[data-specialty-description]', panel);
        var salary = $('[data-specialty-salary]', panel);
        var link = $('[data-specialty-link]', panel);
        var announcement = $('[data-specialty-announcement]', panel);

        if (!options.length || !panel || !title || !description || !salary || !link) { return; }

        var currentOption = options[0];
        var timers = [];
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function stopTyping() {
            timers.forEach(function (timer) { window.clearTimeout(timer); });
            timers = [];
            panel.classList.remove('is-typing');
        }

        function typeText(element, text, delay, onComplete) {
            var position = 0;
            element.textContent = '';

            function writeNext() {
                position += 1;
                element.textContent = text.slice(0, position);
                if (position < text.length) {
                    timers.push(window.setTimeout(writeNext, delay));
                } else if (onComplete) {
                    onComplete();
                }
            }

            if (!text) {
                if (onComplete) { onComplete(); }
                return;
            }
            writeNext();
        }

        function activate(option) {
            if (option === currentOption) { return; }
            currentOption = option;
            stopTyping();

            var nextTitle = option.getAttribute('data-specialty-title') || '';
            var nextDescription = option.getAttribute('data-specialty-description') || '';
            var nextSalary = option.getAttribute('data-specialty-salary') || '';

            options.forEach(function (item) {
                var selected = item === option;
                item.classList.toggle('is-selected', selected);
                item.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });

            salary.textContent = nextSalary;
            link.href = option.getAttribute('data-specialty-url') || link.href;
            if (announcement) {
                announcement.textContent = nextTitle + '. ' + nextDescription + ' Estimated monthly pay: ' + nextSalary + ' PHP per month.';
            }

            if (reduceMotion) {
                title.textContent = nextTitle;
                description.textContent = nextDescription;
                return;
            }

            panel.classList.add('is-typing');
            typeText(title, nextTitle, 18, function () {
                typeText(description, nextDescription, 13, function () {
                    panel.classList.remove('is-typing');
                });
            });
        }

        function activateFromEvent(event) {
            var option = event.target.closest && event.target.closest('[data-specialty-option]');
            if (option && stage.contains(option)) {
                activate(option);
            }
        }

        on(stage, 'pointerover', activateFromEvent);
        on(stage, 'focusin', activateFromEvent);
        on(stage, 'click', activateFromEvent);
    }
    function initServiceViewToggle() {
        var grid = $('[data-service-grid]');
        var controls = $('[data-service-view-controls]');
        if (!grid || !controls) { return; }

        var buttons = $$('[data-service-view]', controls);
        if (!buttons.length) { return; }

        function setView(view) {
            if (view !== 'grid' && view !== 'list') { return; }
            grid.setAttribute('data-view', view);
            buttons.forEach(function (button) {
                button.setAttribute('aria-pressed', button.getAttribute('data-service-view') === view ? 'true' : 'false');
            });
        }

        buttons.forEach(function (button) {
            on(button, 'click', function () {
                setView(button.getAttribute('data-service-view'));
            });
        });

        setView(grid.getAttribute('data-view') || 'grid');
        controls.hidden = false;
    }
    function initPricingParallax() {
        var layers = $$('.pricing-section-bg');
        if (!layers.length) { return; }
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }

        var ticking = false;
        function update() {
            ticking = false;
            layers.forEach(function (layer) {
                var section = layer.closest('.pricing-section');
                if (!section) { return; }
                var rect = section.getBoundingClientRect();
                var progress = (rect.top + rect.height / 2 - window.innerHeight / 2) / window.innerHeight;
                var shift = Math.max(-30, Math.min(30, progress * -32));
                layer.style.transform = 'translate3d(0,' + shift.toFixed(2) + 'px,0) scale(1.1)';
            });
        }
        function request() {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        }
        on(window, 'scroll', request, { passive: true });
        on(window, 'resize', request);
        update();
    }

    function initHeroMedia() {
        var audio = $('[data-hero-audio]');
        if (!audio) { return; }
        var toggle = $('[data-hero-audio-toggle]');
        var playIcon = toggle ? toggle.querySelector('[data-icon-play]') : null;
        var pauseIcon = toggle ? toggle.querySelector('[data-icon-pause]') : null;

        function sync() {
            var playing = !audio.paused && !audio.ended;
            if (!toggle) { return; }
            toggle.setAttribute('aria-pressed', playing ? 'true' : 'false');
            toggle.setAttribute('aria-label', playing ? 'Pause founder message' : 'Play founder message');
            if (playIcon) { playIcon.hidden = playing; }
            if (pauseIcon) { pauseIcon.hidden = !playing; }
        }

        function attempt() {
            var result = audio.play();
            if (result && typeof result.catch === 'function') {
                // Browsers may block autoplay with sound until the visitor interacts.
                result.catch(function () {});
            }
        }

        on(audio, 'play', sync);
        on(audio, 'pause', sync);
        on(audio, 'ended', sync);

        if (toggle) {
            on(toggle, 'click', function () {
                if (audio.paused || audio.ended) { attempt(); } else { audio.pause(); }
            });
        }

        attempt();
    }

    function boot() {
        renderIcons();
        initCounters();
        initSkillPicker();
        initReveals();
        initSponsorPreview();
        initSponsorCarousel();
        initHeroScroll();
        initHeroTyping();
        initSpecialtyDetails();
        initServiceViewToggle();
        initPricingParallax();
        initHeroMedia();
    }

    // Deferred scripts run while readyState is "interactive", before the
    // remaining deferred scripts (Lucide, Motion) finish loading. Only boot
    // immediately when the document is fully complete.
    if (doc.readyState === 'complete') {
        boot();
    } else {
        once(doc, 'DOMContentLoaded', boot);
    }
})();
