document.addEventListener('DOMContentLoaded', () => {
    const panel = document.querySelector('[data-admin-flow-url]');
    if (!panel) return;
    const doctors = panel.querySelector('[data-flow-doctors]');

    const update = async () => {
        if (document.hidden) return;
        try {
            const response = await fetch(panel.dataset.adminFlowUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) return;
            const data = await response.json();
            panel.querySelector('[data-flow-consulted]').textContent = data.consulted;
            panel.querySelector('[data-flow-waiting]').textContent = data.waiting;
            panel.querySelector('[data-flow-consulting]').textContent = data.consulting.length;
            doctors.replaceChildren();
            if (!data.consulting.length) {
                const empty = document.createElement('p');
                empty.className = 'muted';
                empty.textContent = 'No consultation is active at the moment.';
                doctors.append(empty);
                return;
            }
            data.consulting.forEach((visit) => {
                const row = document.createElement('div');
                const number = document.createElement('strong');
                const patient = document.createElement('span');
                const clinician = document.createElement('small');
                number.textContent = visit.number;
                patient.textContent = visit.patient;
                clinician.textContent = visit.doctor + ' · ' + visit.room;
                row.append(number, patient, clinician);
                doctors.append(row);
            });
        } catch (_) {
            // Keep the last successful snapshot if the clinic connection pauses.
        }
    };
    const poll = async () => {
        await update();
        window.setTimeout(poll, 15000);
    };
    poll();
});
