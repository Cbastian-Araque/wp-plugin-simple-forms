(() => {
  const minutes = (value) => {
    const [hours, mins, seconds = 0] = value.split(':').map(Number);
    return hours * 60 + mins + seconds / 60;
  };
  const time = (value) => `${String(Math.floor(value / 60)).padStart(2, '0')}:${String(value % 60).padStart(2, '0')}`;

  document.querySelectorAll('form.simple-form [data-time-start]').forEach((end) => {
    const form = end.form;
    const start = form.elements.namedItem(end.dataset.timeStart);
    if (!start) return;

    const status = document.getElementById(end.getAttribute('aria-describedby')).querySelector('[data-time-status]');
    const defaultHint = status.textContent;
    const base = minutes(end.dataset.timeMin);
    const max = minutes(end.dataset.timeMax);
    const step = Number(end.dataset.timeStep);

    function updateEnd() {
      const startValue = minutes(start.value);
      const hasStart = Number.isFinite(startValue) && start.validity.valid;
      // El mínimo dinámico conserva el intervalo contado desde el mínimo configurado.
      const first = hasStart ? base + Math.max(0, Math.floor((startValue - base) / step) + 1) * step : base;
      const available = hasStart && first <= max;
      const current = end.value;
      const hint = !hasStart ? end.dataset.timeChooseStart : (!available ? end.dataset.timeUnavailable : defaultHint);

      if (end.options) {
        for (const option of end.options) {
          option.disabled = option.value !== '' && (!available || minutes(option.value) < first);
        }
      } else {
        end.min = time(available ? first : base);
      }

      const invalid = current !== '' && (!available || minutes(current) < first);
      end.setCustomValidity(invalid ? (available ? end.dataset.timeAfter : hint) : '');
      if (status.textContent !== hint) status.textContent = hint;
    }

    [start, end].forEach((input) => {
      input.addEventListener('input', updateEnd);
      input.addEventListener('change', updateEnd);
    });
    form.addEventListener('submit', (event) => {
      if (event.defaultPrevented) return;

      updateEnd();
      if (!end.reportValidity()) event.preventDefault();
    }, true);
    window.addEventListener('pageshow', updateEnd);
    updateEnd();
  });
})();
