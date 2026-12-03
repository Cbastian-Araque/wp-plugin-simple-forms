(() => {
  const pending = new WeakMap();
  const errorFor = (form) => form.querySelector('.simpleforms-recaptcha-error');
  const reset = (form) => {
    const button = pending.get(form);
    pending.delete(form);
    if (button) button.disabled = false;
  };

  window.addEventListener('pageshow', (event) => {
    if (event.persisted) document.querySelectorAll('form.simple-form[data-recaptcha="v3"]').forEach(reset);
  });

  window.simpleFormsRenderRecaptcha = () => {
    document.querySelectorAll('form.simple-form[data-recaptcha="v2"]').forEach((form) => {
      const widget = form.querySelector('.simpleforms-recaptcha-widget');
      if (!widget || widget.hasChildNodes()) return;

      try {
        window.grecaptcha.render(widget, {
          sitekey: form.dataset.recaptchaSiteKey,
          callback: () => { errorFor(form).hidden = true; },
          'error-callback': () => { errorFor(form).hidden = false; },
        });
      } catch {
        errorFor(form).hidden = false;
      }
    });
  };

  document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (event.defaultPrevented || !form.matches('form.simple-form[data-recaptcha]')) return;

    const response = form.querySelector('[name="g-recaptcha-response"]');
    if (form.dataset.recaptcha === 'v2') {
      if (!response?.value) {
        event.preventDefault();
        errorFor(form).hidden = false;
      }
      return;
    }

    event.preventDefault();
    if (pending.has(form)) return;

    const button = event.submitter || form.querySelector('[type="submit"]');
    pending.set(form, button);
    if (button) button.disabled = true;
    errorFor(form).hidden = true;

    let timer;
    try {
      const token = await Promise.race([
        new Promise((resolve, reject) => {
          window.grecaptcha.ready(() => {
            Promise.resolve()
              .then(() => window.grecaptcha.execute(form.dataset.recaptchaSiteKey, { action: form.dataset.recaptchaAction }))
              .then(resolve, reject);
          });
        }),
        new Promise((_, reject) => { timer = setTimeout(reject, 10000); }),
      ]);
      if (!token) throw new Error('reCAPTCHA returned no token');
      response.value = token;
      HTMLFormElement.prototype.submit.call(form);
    } catch {
      errorFor(form).hidden = false;
      reset(form);
    } finally {
      clearTimeout(timer);
    }
  });
})();
