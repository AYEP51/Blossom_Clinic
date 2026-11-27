document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-live-vitals]').forEach(card => {
    const part = name => card.querySelector('[data-vitals-' + name + ']');
    async function update() {
      if (document.hidden) return;
      try {
        const response = await fetch(card.dataset.url, {headers: {Accept: 'application/json'}, cache: 'no-store'});
        if (!response.ok) return;
        const visit = (await response.json()).appointment;
        const demo = visit?.height_source === 'prototype_scaled' ||
          (visit?.height_source !== 'measured' && visit?.prototype_demo_height_cm != null);
        part('state').textContent = demo ? 'Prototype demo' : visit?.recorded_at ? 'Recorded' : 'Awaiting measurement';
        part('state').classList.toggle('success', !demo && !!visit?.recorded_at);
        part('state').classList.toggle('warning', demo || !visit?.recorded_at);
        part('person').textContent = visit ? 'Visit #' + visit.id + (visit.patient_name ? ' · ' + visit.patient_name : '') : 'No visit measurement yet';
        part('height').textContent = demo ? (visit.prototype_demo_height_cm ?? visit.height_cm) + ' cm (prototype estimate)' : visit?.height_cm ? visit.height_cm + ' cm' : 'Awaiting';
        part('weight').textContent = visit?.weight_kg ? visit.weight_kg + ' kg' : 'Awaiting weight sensor';
        part('bmi').textContent = demo ? 'Not calculated' : visit?.bmi ?? 'Awaiting';
        part('note').textContent = demo
          ? 'Height is stored in centimetres with a prototype source label. Formula: 135 + 4 × object height. It is not a measured body height; BMI is unavailable until weight is measured.'
          : 'Updates automatically after the station saves stable readings. A clinician should interpret BMI with the patient’s history.';
      } catch (_) { /* Keep the last confirmed values while offline. */ }
    }
    async function poll() {
      await update();
      setTimeout(poll, 10000);
    }
    poll();
  });
});
