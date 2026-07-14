(function () {
    function formatTime(seconds) {
        var safeSeconds = Math.max(0, seconds);
        var minutes = Math.floor(safeSeconds / 60);
        var remainder = safeSeconds % 60;
        return String(minutes).padStart(2, '0') + ':' + String(remainder).padStart(2, '0');
    }

    function setupExam(form) {
        if (form.dataset.submitted === 'true') {
            return;
        }

        var remaining = parseInt(form.dataset.remainingSeconds || '0', 10);
        var timer = document.querySelector('[data-exam-timer]');
        var status = document.querySelector('[data-exam-save-status]');
        var fullscreenButton = document.querySelector('[data-exam-fullscreen]');
        var autosaveUrl = form.dataset.autosaveUrl;
        var submitUrl = form.dataset.submitUrl;
        var saving = false;
        var submitted = false;
        var warnedFiveMinutes = false;
        var warnedOneMinute = false;
        var liveNotice = null;

        function setStatus(message) {
            if (status) {
                status.textContent = message;
            }
        }

        function showNotice(title, message, tone) {
            if (!liveNotice) {
                liveNotice = document.createElement('div');
                liveNotice.className = 'exam-live-notice';
                liveNotice.setAttribute('role', 'status');
                liveNotice.setAttribute('aria-live', 'polite');
                form.parentNode.insertBefore(liveNotice, form);
            }

            liveNotice.className = 'exam-live-notice exam-live-notice-' + (tone || 'info');
            liveNotice.innerHTML = '<strong></strong><small></small>';
            liveNotice.querySelector('strong').textContent = title;
            liveNotice.querySelector('small').textContent = message;
        }

        function autosaveFormData() {
            var data = new FormData();

            Array.from(form.elements).forEach(function (field) {
                if (!field.name || field.disabled || field.type === 'file') {
                    return;
                }

                if ((field.type === 'checkbox' || field.type === 'radio') && !field.checked) {
                    return;
                }

                data.append(field.name, field.value);
            });

            return data;
        }

        function save() {
            if (saving || submitted || !autosaveUrl) {
                return Promise.resolve();
            }

            saving = true;
            setStatus('Saving...');

            return fetch(autosaveUrl, {
                method: 'POST',
                body: autosaveFormData(),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json'
                }
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (payload) {
                    if (payload.remaining_seconds !== undefined) {
                        remaining = parseInt(payload.remaining_seconds, 10);
                    }

                    if (payload.submitted) {
                        submitted = true;
                        setStatus('Submitted');
                        window.location.reload();
                        return;
                    }

                    setStatus('Saved ' + new Date().toLocaleTimeString());
                })
                .catch(function () {
                    setStatus('Offline: will retry');
                })
                .finally(function () {
                    saving = false;
                });
        }

        function submit() {
            if (submitted) {
                return;
            }

            submitted = true;
            showNotice('Time finished', 'Your exam is being submitted for teacher review.', 'danger');
            setStatus('Submitting for teacher review...');
            form.action = submitUrl || form.action;
            form.submit();
        }

        function updateTimer() {
            if (timer) {
                timer.textContent = formatTime(remaining);
                timer.classList.toggle('danger', remaining <= 60);
                timer.classList.toggle('warning', remaining > 60 && remaining <= 300);
            }

            if (remaining <= 300 && remaining > 60 && !warnedFiveMinutes) {
                warnedFiveMinutes = true;
                showNotice('Five minutes remaining', 'Review your answers and save progress before the timer ends.', 'warning');
            }

            if (remaining <= 60 && remaining > 0 && !warnedOneMinute) {
                warnedOneMinute = true;
                showNotice('One minute remaining', 'The exam will auto-submit when the countdown reaches zero.', 'danger');
            }
        }

        function tick() {
            remaining -= 1;
            updateTimer();

            if (remaining <= 0) {
                save().finally(submit);
            }
        }

        updateTimer();

        if (fullscreenButton) {
            fullscreenButton.addEventListener('click', function () {
                var target = document.documentElement;
                if (target.requestFullscreen) {
                    target.requestFullscreen();
                }
            });
        }

        form.addEventListener('submit', function () {
            submitted = true;
        });

        form.addEventListener('input', function () {
            setStatus('Unsaved changes');
        });

        window.addEventListener('offline', function () {
            setStatus('Offline: autosave will retry');
            showNotice('Connection lost', 'Keep working. The system will retry autosave when the connection returns.', 'warning');
        });

        window.addEventListener('online', function () {
            setStatus('Back online: saving...');
            showNotice('Back online', 'Saving your latest exam progress now.', 'info');
            save();
        });

        setInterval(save, 15000);
        setInterval(tick, 1000);
        window.addEventListener('beforeunload', function () {
            if (!submitted && navigator.sendBeacon && autosaveUrl) {
                navigator.sendBeacon(autosaveUrl, autosaveFormData());
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-exam-workspace]').forEach(setupExam);
    });
}());
