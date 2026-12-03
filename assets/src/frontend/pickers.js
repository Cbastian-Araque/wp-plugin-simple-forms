document.addEventListener('click', (event) => {
  const input = event.target;
  if (event.defaultPrevented || !(input instanceof HTMLInputElement)
    || typeof input.showPicker !== 'function' || input.readOnly
    || input.matches(':disabled') || !input.closest('form.simple-form')) {
    return;
  }

  const pickerTypes = ['date', 'time', 'datetime-local', 'month', 'week', 'color', 'file'];
  if (!pickerTypes.includes(input.type) && !input.list) {
    return;
  }

  try {
    input.showPicker();
  } catch {
    // Dejar que el navegador maneje el clic si bloquea la apertura programática.
  }
});
