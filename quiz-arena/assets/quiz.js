// Quiz Arena — countdown timer, auto-submit, answer autosave
(function () {
    const form = document.getElementById('quizForm');
    if (!form) return;

    const total      = parseInt(form.dataset.total, 10);
    const startLeft  = parseInt(form.dataset.remaining, 10);
    const storageKey = 'quizArena_attempt_' + form.dataset.attempt;
    const deadline   = Date.now() + startLeft * 1000; // based on server-reported remaining time

    const timerEl    = document.getElementById('timer');
    const timerBox   = document.getElementById('timerBox');
    const progress   = document.getElementById('timerProgress');
    const answeredEl = document.getElementById('answeredCount');
    const submitBtn  = document.getElementById('submitBtn');
    const overlay    = document.getElementById('timeUp');
    const autoFlag   = document.getElementById('autoFlag');

    let submitting = false;

    // ---------- Autosave answers (survive a refresh) ----------
    function loadSaved() {
        try {
            const saved = JSON.parse(localStorage.getItem(storageKey) || '{}');
            Object.entries(saved).forEach(([name, value]) => {
                const input = form.querySelector(`input[name="${CSS.escape(name)}"][value="${CSS.escape(value)}"]`);
                if (input) input.checked = true;
            });
        } catch (e) { /* storage unavailable — ignore */ }
    }

    function save() {
        const data = {};
        form.querySelectorAll('input[type=radio]:checked').forEach(r => { data[r.name] = r.value; });
        try { localStorage.setItem(storageKey, JSON.stringify(data)); } catch (e) {}
        answeredEl.textContent = Object.keys(data).length;
    }

    loadSaved();
    save();
    form.addEventListener('change', save);

    // ---------- Countdown ----------
    function fmt(sec) {
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        return m + ':' + String(s).padStart(2, '0');
    }

    function tick() {
        const left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
        timerEl.textContent = fmt(left);
        progress.style.width = (total > 0 ? (left / total) * 100 : 0) + '%';

        timerBox.classList.toggle('bg-stone-900', left > 60);
        timerBox.classList.toggle('bg-amber-500', left <= 60 && left > 15);
        timerBox.classList.toggle('bg-red-600', left <= 15);
        timerBox.classList.toggle('animate-pulse', left <= 10 && left > 0);
        progress.classList.toggle('bg-red-500', left <= 15);

        if (left <= 0) {
            clearInterval(timerId);
            autoSubmit();
        }
    }

    function autoSubmit() {
        if (submitting) return;
        autoFlag.value = '1';
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
        doSubmit();
    }

    function doSubmit() {
        submitting = true;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Submitting…';
        try { localStorage.removeItem(storageKey); } catch (e) {}
        form.submit(); // native submit: skips the submit event / confirm dialog
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (submitting) return;
        const unanswered = form.querySelectorAll('fieldset').length - form.querySelectorAll('input[type=radio]:checked').length;
        if (unanswered > 0 && !confirm(unanswered + ' question(s) unanswered. Submit anyway?')) return;
        doSubmit();
    });

    // Warn before leaving mid-quiz (the clock keeps running on the server)
    window.addEventListener('beforeunload', function (e) {
        if (!submitting) { e.preventDefault(); e.returnValue = ''; }
    });

    const timerId = setInterval(tick, 250);
    tick();
})();
