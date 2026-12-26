document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-live-vitals]').forEach(card => {
    const part = name => card.querySelector('[data-vitals-' + name + ']');
    async function update() {
      if (document.hidden) return;
      try {
        const response = await fetch(card.dataset.url, {headers: {Accept: 'application/json'}, cache: 'no-store'});
        if (!response.ok) return;
        const visit = (await response.json()).appointment;
        const merged = card.dataset.summaryMode === 'merged';
        const demo = visit?.height_source === 'prototype_scaled' ||
          (visit?.height_source !== 'measured' && visit?.prototype_demo_height_cm != null);
        if (merged) {
          const heightEl = part('height');
          const weightEl = part('weight');
          const bmiEl = part('bmi');
          if (heightEl && (visit?.height_cm || visit?.prototype_demo_height_cm)) {
            heightEl.textContent = (demo ? (visit.prototype_demo_height_cm ?? visit.height_cm) : visit.height_cm) + ' cm';
          }
          if (weightEl && visit?.weight_kg != null) {
            weightEl.textContent = Number(visit.weight_kg).toFixed(1) + ' kg';
          }
          if (bmiEl && !demo && visit?.bmi != null) {
            bmiEl.textContent = String(visit.bmi);
          }
          return;
        }
        part('state').textContent = visit?.recorded_at ? 'Height saved' : 'Awaiting measurement';
        part('state').classList.toggle('success', !demo && !!visit?.recorded_at);
        part('state').classList.toggle('warning', demo || !visit?.recorded_at);
        part('person').textContent = visit ? 'Visit #' + visit.id + (visit.patient_name ? ' · ' + visit.patient_name : '') : 'No visit measurement yet';
        part('height').textContent = demo ? (visit.prototype_demo_height_cm ?? visit.height_cm) + ' cm' : visit?.height_cm ? visit.height_cm + ' cm' : 'Awaiting';
        part('weight').textContent = visit?.weight_kg ? visit.weight_kg + ' kg' : 'Awaiting weight sensor';
        part('bmi').textContent = demo ? 'Not calculated' : visit?.bmi ?? 'Awaiting';
        part('note').textContent = demo
          ? 'Prototype reading · weight and BMI pending.'
          : 'Updates automatically after the station saves stable readings.';
      } catch (_) { /* Keep the last confirmed values while offline. */ }
    }
    async function poll() {
      await update();
      setTimeout(poll, 10000);
    }
    poll();
  });
});
