document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-live-vitals]').forEach(card => {
    const part = name => card.querySelector('[data-vitals-' + name + ']');
    async function update() {
      if (document.hidden) return;
      try {
        const response = await fetch(card.dataset.url, {headers: {Accept: 'application/json'}, cache: 'no-store'});
        if (!response.ok) return;
        const visit = (await response.json()).appointment;
        part('state').textContent = visit?.recorded_at ? 'Recorded' : 'Awaiting measurement';
        part('state').classList.toggle('success', !!visit?.recorded_at);
        part('state').classList.toggle('warning', !visit?.recorded_at);
        part('person').textContent = visit ? 'Visit #' + visit.id + (visit.patient_name ? ' · ' + visit.patient_name : '') : 'No visit measurement yet';
        part('height').textContent = visit?.height_cm ? visit.height_cm + ' cm' : 'Awaiting';
        part('weight').textContent = visit?.weight_kg ? visit.weight_kg + ' kg' : 'Awaiting';
        part('bmi').textContent = visit?.bmi ?? 'Awaiting';
      } catch (_) { /* Keep the last confirmed values while offline. */ }
    }
    update(); setInterval(update, 5000);
  });
});
