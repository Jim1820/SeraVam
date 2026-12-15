(() => {
  const banner = document.createElement('div');
  banner.id = 'network-resilience-banner';
  banner.className = 'ts-network-banner';
  banner.hidden = true;
  banner.innerHTML = '<span>Connexion perdue. Vos données ont été conservées.</span><button type="button">Réessayer</button>';
  document.addEventListener('DOMContentLoaded', () => {
    document.body.append(banner);
    if (!navigator.onLine) banner.hidden = false;
    const retry = banner.querySelector('button');
    retry.addEventListener('click', retryPending);
  });

  const pendingKey = 'seravam.pending-form';

  function requestId() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
      return window.crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
      const random = Math.random() * 16 | 0;
      const value = char === 'x' ? random : (random & 0x3) | 0x8;
      return value.toString(16);
    });
  }

  function ensureRequestId(form) {
    let field = form.querySelector('input[name="request_id"]');
    if (!field) {
      field = document.createElement('input');
      field.type = 'hidden';
      field.name = 'request_id';
      form.append(field);
    }
    if (!field.value) field.value = requestId();
    return field.value;
  }

  function formEntries(form) {
    return [...new FormData(form).entries()].map(([name, value]) => [
      name,
      typeof value === 'string' ? value : value.name,
    ]);
  }

  function savePending(form) {
    localStorage.setItem(pendingKey, JSON.stringify({
      action: form.action,
      entries: formEntries(form),
    }));
    banner.hidden = false;
  }

  function formDataFrom(entries) {
    const formData = new FormData();
    entries.forEach(([name, value]) => formData.append(name, value));
    return formData;
  }

  async function submitData(action, entries) {
    const response = await fetch(action, {
      method: 'POST',
      body: formDataFrom(entries),
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    });
    if (response.redirected) {
      window.location.href = response.url;
      return;
    }
    const html = await response.text();
    document.open();
    document.write(html);
    document.close();
  }

  async function retryPending() {
    const raw = localStorage.getItem(pendingKey);
    if (!raw) return;
    const pending = JSON.parse(raw);
    try {
      await submitData(pending.action, pending.entries);
      localStorage.removeItem(pendingKey);
      banner.hidden = true;
    } catch (error) {
      banner.hidden = false;
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[method="post"]').forEach((form) => {
      ensureRequestId(form);
      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submitter = event.submitter;
        if (submitter) submitter.disabled = true;
        const entries = formEntries(form);
        try {
          await submitData(form.action, entries);
          localStorage.removeItem(pendingKey);
        } catch (error) {
          savePending(form);
        } finally {
          if (submitter) submitter.disabled = false;
        }
      });
    });
  });

  window.addEventListener('online', retryPending);
  window.addEventListener('offline', () => {
    banner.hidden = false;
  });
})();
