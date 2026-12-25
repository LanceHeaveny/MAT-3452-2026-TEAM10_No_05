(() => {
    if (window.tv3Bound) return;
    window.tv3Bound = true;

    function root() {
        return document.getElementById('tv3-module');
    }

    function showMessage(text, isError) {
        const module = root();
        if (!module) return;

        const box = module.querySelector('[data-tv3-message]');
        box.replaceChildren();
        const message = document.createElement('div');
        message.className = isError ? 'tv3-error' : 'tv3-success';
        message.textContent = text;
        box.append(message);
        box.scrollIntoView({ block: 'nearest' });
    }

    function updateClock() {
        const clock = root()?.querySelector('[data-tv3-clock]');
        if (!clock) return;

        const serverTime = clock.dataset.tv3Clock;
        const offset = /([+-])(\d{2}):(\d{2})$/.exec(serverTime);
        const offsetMinutes = offset
            ? (Number(offset[2]) * 60 + Number(offset[3])) * (offset[1] === '-' ? -1 : 1)
            : 0;
        if (!clock.dataset.startedAt) clock.dataset.startedAt = String(Date.now());

        const elapsed = Date.now() - Number(clock.dataset.startedAt);
        const shifted = new Date(Date.parse(serverTime) + elapsed + offsetMinutes * 60000);
        clock.textContent = shifted.toISOString().slice(11, 19);
    }

    updateClock();
    window.setInterval(updateClock, 1000);

    document.addEventListener('click', event => {
        if (!(event.target instanceof Element)) return;

        const trigger = event.target.closest('[data-tv3-dialog]');
        if (trigger && root()?.contains(trigger)) {
            const dialog = document.getElementById(trigger.dataset.tv3Dialog);
            if (dialog) {
                if (trigger.dataset.date) {
                    for (const [field, dataKey] of [
                        ['employee_id', 'employeeId'],
                        ['work_date', 'workDate'],
                        ['check_in', 'checkIn'],
                        ['check_out', 'checkOut'],
                    ]) {
                        const input = dialog.querySelector(`[name="${field}"]`);
                        if (input) input.value = trigger.dataset[dataKey] || '';
                    }
                    dialog.querySelector('[name="edited_reason"]').value = '';
                    dialog.querySelector('[data-tv3-detail]').textContent = trigger.dataset.detail || '';
                }
                dialog.showModal();
            }
        }

        const close = event.target.closest('[data-tv3-close]');
        if (close && root()?.contains(close)) close.closest('dialog').close();
    });

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !root()?.contains(form)) return;

        if (!form.matches('[data-tv3-ajax]')) return;

        event.preventDefault();
        if (form.dataset.busy) return;

        const data = new FormData(form);
        if (event.submitter?.name) data.append(event.submitter.name, event.submitter.value);
        form.dataset.busy = '1';
        const buttons = [...form.querySelectorAll('button')];
        buttons.forEach(button => { button.disabled = true; });

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: data,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const result = await response.json();
            if (!response.ok || !result.ok) throw new Error(result.message || 'Thao tác thất bại.');

            const updated = await fetch(result.url, { credentials: 'same-origin' });
            const documentHtml = new DOMParser().parseFromString(await updated.text(), 'text/html');
            const nextModule = documentHtml.getElementById('tv3-module');
            if (!updated.ok || !nextModule) {
                window.location.href = result.url;
                return;
            }

            root().replaceWith(nextModule);
            history.replaceState(null, '', result.url);
            updateClock();
        } catch (error) {
            showMessage(error.message || 'Không thể kết nối máy chủ.', true);
            const dialog = form.closest('dialog');
            if (dialog?.open) dialog.close();
        } finally {
            delete form.dataset.busy;
            delete form.dataset.submitting;
            buttons.forEach(button => { button.disabled = false; });
        }
    });

    document.addEventListener('input', event => {
        const form = event.target.closest('#tv3-create');
        if (!form) return;

        const start = form.elements.start_date.value;
        const end = form.elements.end_date.value;
        const halfDay = Number(form.elements.half_day.value);
        const output = document.getElementById('tv3-days');
        const workingDays = JSON.parse(form.dataset.workingDays);
        if (!start || !end || start > end || start.slice(0, 4) !== end.slice(0, 4) || (halfDay && start !== end)) {
            output.textContent = '—';
            return;
        }

        let count = 0;
        for (let date = new Date(`${start}T00:00:00Z`), last = new Date(`${end}T00:00:00Z`); date <= last; date.setUTCDate(date.getUTCDate() + 1)) {
            if (workingDays.includes(date.getUTCDay() || 7)) count += 1;
        }
        output.textContent = `${String(halfDay ? count / 2 : count).replace('.', ',')} ngày`;
    });

    const createForm = document.getElementById('tv3-create');
    if (createForm) createForm.dispatchEvent(new Event('input', { bubbles: true }));
})();
