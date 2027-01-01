document.addEventListener('DOMContentLoaded', () => {
  const bmiClasses = ['bmi-underweight', 'bmi-normal', 'bmi-overweight', 'bmi-obese-1', 'bmi-obese-2'];
  const bmiChipClasses = ['bmi-chip-underweight', 'bmi-chip-normal', 'bmi-chip-overweight', 'bmi-chip-obese-1', 'bmi-chip-obese-2'];
  function applyBmiBadge(card, bmi, serverCat) {
    const badge = card.querySelector('[data-vitals-bmi-badge]');
    const chip = card.querySelector('[data-vitals-bmi-chip]');
    const val = Number(bmi);
    let cat = serverCat || null;
    if (!cat && bmi != null && Number.isFinite(val) && val > 0) {
      if (val < 18.5) cat = { code: 'underweight', short: 'Underweight', class: 'bmi-underweight' };
      else if (val < 25.0) cat = { code: 'normal', short: 'Normal', class: 'bmi-normal' };
      else if (val < 30.0) cat = { code: 'overweight', short: 'Overweight', class: 'bmi-overweight' };
      else if (val < 35.0) cat = { code: 'obese_1', short: 'Obese I', class: 'bmi-obese-1' };
      else cat = { code: 'obese_2', short: 'Obese II+', class: 'bmi-obese-2' };
    }
    if (badge) {
      badge.classList.remove(...bmiClasses);
      if (cat) {
        badge.textContent = cat.short || cat.label;
        badge.classList.add(cat.class);
        badge.hidden = false;
      } else {
        badge.textContent = '';
        badge.hidden = true;
      }
    }
    if (chip) {
      chip.classList.remove(...bmiChipClasses);
      if (cat && cat.code) chip.classList.add('bmi-chip-' + cat.code.replaceAll('_', '-'));
    }
  }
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
            bmiEl.textContent = Number(visit.bmi).toFixed(2);
            applyBmiBadge(card, visit.bmi, visit.bmi_category);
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
        part('bmi').textContent = visit?.bmi != null ? Number(visit.bmi).toFixed(2) : 'Awaiting';
        applyBmiBadge(card, visit?.bmi, visit?.bmi_category);
        part('note').textContent = (demo && !hasWeight)
          ? 'Weight and BMI pending.'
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
