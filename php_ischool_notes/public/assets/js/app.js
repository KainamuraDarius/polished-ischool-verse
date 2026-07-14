$(function () {
    const mobileMenuButton = document.querySelector('[data-mobile-menu-toggle]');
    const mobileSidebar = document.querySelector('[data-mobile-sidebar]');
    const mobileBackdrop = document.querySelector('[data-mobile-sidebar-backdrop]');

    function closeMobileMenu() {
        document.body.classList.remove('nav-open');

        if (mobileMenuButton) {
            mobileMenuButton.setAttribute('aria-expanded', 'false');
            mobileMenuButton.setAttribute('aria-label', 'Open navigation');
        }
    }

    function openMobileMenu() {
        document.body.classList.add('nav-open');

        if (mobileMenuButton) {
            mobileMenuButton.setAttribute('aria-expanded', 'true');
            mobileMenuButton.setAttribute('aria-label', 'Close navigation');
        }
    }

    if (mobileMenuButton && mobileSidebar) {
        mobileMenuButton.addEventListener('click', function () {
            if (document.body.classList.contains('nav-open')) {
                closeMobileMenu();
                return;
            }

            openMobileMenu();
        });

        mobileSidebar.querySelectorAll('.side-nav a').forEach(function (link) {
            link.addEventListener('click', closeMobileMenu);
        });
    }

    if (mobileBackdrop) {
        mobileBackdrop.addEventListener('click', closeMobileMenu);
    }

    window.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeMobileMenu();
        }
    });

    window.addEventListener('resize', function () {
        if (!window.matchMedia('(max-width: 920px)').matches) {
            closeMobileMenu();
        }
    });

    $('[data-autosave]').on('input', function () {
        const indicator = $('[data-save-state]');
        indicator.text('Saving...');
        window.clearTimeout(this.saveTimer);
        this.saveTimer = window.setTimeout(function () {
            indicator.text('Saved');
        }, 800);
    });

    $(document).on('submit', 'form', function (event) {
        const submitter = event.originalEvent && event.originalEvent.submitter;
        const message = submitter ? submitter.getAttribute('data-confirm-submit') : null;
        const form = this;

        if (message && !window.confirm(message)) {
            event.preventDefault();
            return;
        }

        if (form.dataset.noBusy === 'true') {
            return;
        }

        if (form.classList.contains('is-submitting')) {
            event.preventDefault();
            return;
        }

        setFormBusy(form, submitter);
    });

    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form.is-submitting').forEach(resetFormBusy);
    });

    document.querySelectorAll('.notice').forEach(function (notice) {
        if (!notice.hasAttribute('role')) {
            notice.setAttribute('role', notice.classList.contains('error') ? 'alert' : 'status');
        }

        if (notice.classList.contains('success') && notice.closest('.floating-feedback')) {
            notice.setAttribute('data-autohide-feedback', 'true');
        }
    });

    window.setTimeout(function () {
        document.querySelectorAll('[data-autohide-feedback="true"]').forEach(function (notice) {
            notice.classList.add('is-soft-hidden');
        });
    }, 7000);

    function resizeAutogrow(textarea) {
        textarea.style.height = 'auto';
        textarea.style.height = Math.max(textarea.scrollHeight, textarea.offsetHeight) + 'px';
    }

    document.querySelectorAll('textarea[data-autogrow]').forEach(function (textarea) {
        resizeAutogrow(textarea);
        textarea.addEventListener('input', function () {
            resizeAutogrow(textarea);
        });
    });

    function busyLabel(button) {
        const explicit = button ? button.getAttribute('data-busy-label') : '';
        const text = button ? String(button.textContent || '').trim().toLowerCase() : '';

        if (explicit) {
            return explicit;
        }

        if (text.includes('sign out')) {
            return 'Signing out...';
        }

        if (text.includes('sign')) {
            return 'Signing in...';
        }

        if (text.includes('archive')) {
            return 'Archiving...';
        }

        if (text.includes('submit') || text.includes('lock')) {
            return 'Submitting...';
        }

        if (text.includes('create')) {
            return 'Creating...';
        }

        if (text.includes('save') || text.includes('mark')) {
            return 'Saving...';
        }

        return 'Working...';
    }

    function setButtonLabel(button, label) {
        const labelNode = button.querySelector('span:last-child');

        if (labelNode) {
            labelNode.textContent = label;
            return;
        }

        button.textContent = label;
    }

    function setFormBusy(form, submitter) {
        const clickedButton = submitter && submitter.matches('button, input[type="submit"]') ? submitter : null;
        const label = busyLabel(clickedButton);
        const buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');

        form.classList.add('is-submitting');
        form.setAttribute('aria-busy', 'true');

        buttons.forEach(function (button) {
            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            button.classList.add('is-busy');

            if (!clickedButton || button === clickedButton) {
                setButtonLabel(button, label);
            }
        });

        if (!form.classList.contains('inline-form')) {
            showFormFeedback(form, label);
        }
    }

    function showFormFeedback(form, message) {
        let feedback = form.querySelector('[data-form-feedback]');

        if (!feedback) {
            feedback = document.createElement('div');
            feedback.className = 'form-feedback';
            feedback.setAttribute('data-form-feedback', 'true');
            feedback.setAttribute('role', 'status');
            feedback.setAttribute('aria-live', 'polite');
            form.prepend(feedback);
        }

        feedback.textContent = message;
    }

    function resetFormBusy(form) {
        form.classList.remove('is-submitting');
        form.removeAttribute('aria-busy');

        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (button) {
            if (button.dataset.originalHtml) {
                button.innerHTML = button.dataset.originalHtml;
                delete button.dataset.originalHtml;
            }

            button.disabled = false;
            button.classList.remove('is-busy');
        });

        const feedback = form.querySelector('[data-form-feedback]');
        if (feedback) {
            feedback.remove();
        }
    }

    const classSearch = document.querySelector('[data-class-search]');
    const classLevel = document.querySelector('[data-class-level-filter]');
    const classReset = document.querySelector('[data-class-filter-reset]');
    const classCards = Array.from(document.querySelectorAll('[data-class-card]'));
    const classEmpty = document.querySelector('[data-class-empty]');
    const classResultCount = document.querySelector('[data-class-result-count]');

    function normalizeFilterText(value) {
        return String(value || '')
            .toLowerCase()
            .replace(/\s+/g, ' ')
            .trim();
    }

    function syncClassFilters() {
        if (!classSearch && !classLevel) {
            return;
        }

        const terms = normalizeFilterText(classSearch ? classSearch.value : '')
            .split(' ')
            .filter(Boolean);
        const level = String(classLevel ? classLevel.value : '');
        let visible = 0;

        classCards.forEach(function (card) {
            const searchText = normalizeFilterText(card.getAttribute('data-search'));
            const cardLevel = String(card.getAttribute('data-level') || '');
            const matchesText = terms.length === 0 || terms.every(function (term) {
                return searchText.includes(term);
            });
            const matchesLevel = !level || cardLevel === level;
            const show = matchesText && matchesLevel;

            card.classList.toggle('is-hidden', !show);
            card.setAttribute('aria-hidden', show ? 'false' : 'true');

            if (show) {
                visible += 1;
            }
        });

        if (classEmpty) {
            classEmpty.classList.toggle('is-hidden', visible !== 0 || classCards.length === 0);
        }

        if (classResultCount) {
            classResultCount.textContent = visible + ' of ' + classCards.length + ' shown';
        }
    }

    if (classSearch) {
        classSearch.addEventListener('input', syncClassFilters);
        classSearch.addEventListener('search', syncClassFilters);
    }

    if (classLevel) {
        classLevel.addEventListener('change', syncClassFilters);
    }

    if (classReset) {
        classReset.addEventListener('click', function () {
            if (classSearch) {
                classSearch.value = '';
                classSearch.focus();
            }

            if (classLevel) {
                classLevel.value = '';
            }

            syncClassFilters();
        });
    }

    syncClassFilters();

    document.querySelectorAll('[data-add-assignment-question]').forEach(function (button) {
        button.addEventListener('click', function () {
            const list = button.closest('.question-builder')?.querySelector('[data-assignment-question-list]');
            const source = list?.querySelector('[data-assignment-question-block]:last-child');

            if (!list || !source) {
                return;
            }

            const clone = source.cloneNode(true);
            const nextNumber = list.querySelectorAll('[data-assignment-question-block]').length + 1;
            const label = clone.querySelector('.field span');

            clone.querySelectorAll('input, textarea, select').forEach(function (field) {
                if (field.type === 'hidden') {
                    field.value = '';
                } else if (field.tagName === 'SELECT') {
                    field.selectedIndex = 0;
                } else if (field.type === 'number') {
                    field.value = '10';
                } else {
                    field.value = '';
                }
            });

            if (label) {
                label.textContent = 'Number ' + nextNumber;
            }

            list.appendChild(clone);
            (clone.querySelector('textarea, input:not([type="hidden"]), select') || clone).focus();
        });
    });

    $(document).on('change', 'input[type="file"][data-file-list-target]', function () {
        const target = $($(this).data('file-list-target'));
        const files = Array.from(this.files || []);
        const totalBytes = files.reduce(function (sum, file) {
            return sum + (file.size || 0);
        }, 0);

        if (!target.length) {
            return;
        }

        target.empty();

        if (files.length > 0) {
            $('<span class="selected-file-summary"></span>')
                .text(files.length + ' file' + (files.length === 1 ? '' : 's') + ' selected - ' + formatBytes(totalBytes))
                .appendTo(target);
        }

        files.forEach(function (file) {
            $('<span class="selected-file"></span>')
                .text(file.name + ' - ' + formatBytes(file.size || 0))
                .appendTo(target);
        });
    });

    function formatBytes(bytes) {
        if (bytes < 1024) {
            return bytes + ' B';
        }

        if (bytes < 1024 * 1024) {
            return (bytes / 1024).toFixed(1) + ' KB';
        }

        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    document.querySelectorAll('[data-workspace-dirty-guard]').forEach(function (form) {
        let dirty = false;
        const reminder = form.querySelector('[data-save-reminder]');
        const cleanText = reminder ? reminder.textContent : '';
        const dirtyText = form.dataset.dirtyText || 'Unsaved changes - save before leaving this page.';

        function markDirty() {
            dirty = true;
            if (reminder) {
                reminder.textContent = dirtyText;
                reminder.classList.add('is-urgent');
            }
        }

        function markClean() {
            dirty = false;
            if (reminder) {
                reminder.textContent = cleanText;
                reminder.classList.remove('is-urgent');
            }
        }

        form.addEventListener('input', markDirty);
        form.addEventListener('change', markDirty);
        form.addEventListener('submit', markClean);

        window.addEventListener('beforeunload', function (event) {
            if (!dirty) {
                return;
            }

            event.preventDefault();
            event.returnValue = '';
        });
    });

    document.querySelectorAll('[data-teacher-note-reader]').forEach(function (reader) {
        const pages = Array.from(reader.querySelectorAll('[data-reader-page]'));

        if (!pages.length || !reader.dataset.progressUrl) {
            return;
        }

        const totalPages = pages.length;
        const csrfToken = reader.dataset.csrfToken || '';
        const progressInput = document.querySelector('[data-reader-progress-input]');
        const progressText = reader.querySelector('[data-reader-progress-text]');
        const progressBar = reader.querySelector('[data-reader-progress-bar]');
        const formProgress = document.querySelector('[data-reader-form-progress]');
        const formProgressBar = document.querySelector('[data-reader-form-progress-bar]');
        const pageLabel = reader.querySelector('[data-reader-page-label]');
        const status = reader.querySelector('[data-reader-save-status]');
        const previous = reader.querySelector('[data-reader-prev]');
        const next = reader.querySelector('[data-reader-next]');
        let currentPage = Math.max(0, Math.min(totalPages - 1, Number(reader.dataset.startPage || 1) - 1));
        let furthestPage = Math.max(currentPage, Math.min(totalPages - 1, Number(reader.dataset.furthestPage || currentPage + 1) - 1));
        let activeSeconds = 0;
        let dirty = true;
        let saving = false;
        let lastActivity = Date.now();

        function completionPercent() {
            return Math.max(0, Math.min(100, Math.ceil(((furthestPage + 1) / totalPages) * 100)));
        }

        function setStatus(message) {
            if (status) {
                status.textContent = message;
            }
        }

        function render() {
            const percent = completionPercent();

            pages.forEach(function (page, index) {
                page.classList.toggle('is-active', index === currentPage);
            });

            if (progressText) {
                progressText.textContent = percent + '%';
            }

            if (progressBar) {
                progressBar.style.width = percent + '%';
            }

            if (formProgress) {
                formProgress.textContent = percent + '%';
            }

            if (formProgressBar) {
                formProgressBar.style.width = percent + '%';
            }

            if (progressInput) {
                progressInput.value = String(percent);
            }

            if (pageLabel) {
                pageLabel.textContent = 'Page ' + (currentPage + 1) + ' of ' + totalPages;
            }

            if (previous) {
                previous.disabled = currentPage === 0;
            }

            if (next) {
                next.querySelector('span').textContent = currentPage === totalPages - 1 ? 'Finish reading' : 'Next page';
            }
        }

        function markActive() {
            lastActivity = Date.now();
        }

        function saveProgress(force) {
            if (saving || (!force && !dirty && activeSeconds < 10)) {
                return;
            }

            const seconds = activeSeconds;
            activeSeconds = 0;
            saving = true;
            setStatus('Saving progress...');

            fetch(reader.dataset.progressUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    current_page: currentPage + 1,
                    furthest_page: furthestPage + 1,
                    total_pages: totalPages,
                    time_spent_seconds: seconds
                })
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (payload) {
                    if (!payload.ok) {
                        throw new Error(payload.message || 'Progress not saved');
                    }

                    if (typeof payload.completion_percent === 'number') {
                        const percent = Math.max(0, Math.min(100, payload.completion_percent));
                        if (progressInput) {
                            progressInput.value = String(percent);
                        }
                        if (progressText) {
                            progressText.textContent = percent + '%';
                        }
                        if (progressBar) {
                            progressBar.style.width = percent + '%';
                        }
                        if (formProgress) {
                            formProgress.textContent = percent + '%';
                        }
                        if (formProgressBar) {
                            formProgressBar.style.width = percent + '%';
                        }
                    }

                    dirty = false;
                    setStatus('Progress saved');
                })
                .catch(function () {
                    activeSeconds += seconds;
                    setStatus('Offline: progress will retry');
                })
                .finally(function () {
                    saving = false;
                });
        }

        if (previous) {
            previous.addEventListener('click', function () {
                markActive();
                if (currentPage > 0) {
                    currentPage -= 1;
                    dirty = true;
                    render();
                    saveProgress(true);
                }
            });
        }

        if (next) {
            next.addEventListener('click', function () {
                markActive();
                if (currentPage < totalPages - 1) {
                    currentPage += 1;
                    furthestPage = Math.max(furthestPage, currentPage);
                } else {
                    furthestPage = totalPages - 1;
                }
                dirty = true;
                render();
                saveProgress(true);
            });
        }

        ['click', 'keydown', 'mousemove', 'scroll', 'touchstart'].forEach(function (eventName) {
            reader.addEventListener(eventName, markActive, { passive: true });
        });

        window.setInterval(function () {
            if (!document.hidden && Date.now() - lastActivity < 45000) {
                activeSeconds += 1;
            }
        }, 1000);

        window.setInterval(function () {
            saveProgress(false);
        }, 15000);

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                saveProgress(true);
            }
        });

        render();
        window.setTimeout(function () {
            saveProgress(true);
        }, 1000);
    });

    $(document).on('click', '[data-editor-insert]', function () {
        const textarea = $('.guided-note-paper').get(0);
        const insert = String($(this).data('editor-insert') || '');

        if (!textarea || !insert) {
            return;
        }

        const start = textarea.selectionStart || 0;
        const end = textarea.selectionEnd || 0;
        const value = textarea.value;

        textarea.value = value.slice(0, start) + insert + value.slice(end);
        textarea.focus();
        textarea.selectionStart = textarea.selectionEnd = start + insert.length;
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
    });
});
