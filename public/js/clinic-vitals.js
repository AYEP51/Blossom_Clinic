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
        const hasWeight = visit?.weight_kg != null;
        if (merged) {
          const heightEl = part('height');
          const weightEl = part('weight');
          const bmiEl = part('bmi');
          if (heightEl && (visit?.height_cm || visit?.prototype_demo_height_cm)) {
            heightEl.textContent = (demo ? (visit.prototype_demo_height_cm ?? visit.height_cm) : visit.height_cm) + ' cm';
          }
          if (weightEl && hasWeight) {
            weightEl.textContent = Number(visit.weight_kg).toFixed(1) + ' kg';
          }
          if (bmiEl && visit?.bmi != null) {
            bmiEl.textContent = String(visit.bmi);
          }
          return;
        }
        part('state').textContent = visit?.recorded_at
          ? (hasWeight ? 'Height, weight & BMI saved' : 'Height saved')
          : 'Awaiting measurement';
        part('state').classList.toggle('success', !!visit?.recorded_at && (!demo || hasWeight));
        part('state').classList.toggle('warning', !visit?.recorded_at || (demo && !hasWeight));
        part('person').textContent = visit ? 'Visit #' + visit.id + (visit.patient_name ? ' · ' + visit.patient_name : '') : 'No visit measurement yet';
        part('height').textContent = demo ? (visit.prototype_demo_height_cm ?? visit.height_cm) + ' cm' : visit?.height_cm ? visit.height_cm + ' cm' : 'Awaiting';
        part('weight').textContent = hasWeight ? Number(visit.weight_kg).toFixed(1) + ' kg' : 'Awaiting weight sensor';
        part('bmi').textContent = visit?.bmi != null ? String(visit.bmi) : 'Awaiting';
        part('note').textContent = (demo && !hasWeight)
          ? 'Prototype reading · weight and BMI pending.'
          : 'Height, weight & BMI sync automatically from clinic sensors.';
      } catch (_) { /* Keep the last confirmed values while offline. */ }
    }
    async function poll() {
      await update();
      setTimeout(poll, 10000);
    }
    poll();
  });
});
