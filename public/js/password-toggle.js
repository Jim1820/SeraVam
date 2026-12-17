document.querySelectorAll('[data-password-toggle]').forEach((button) => {
  const input = button.parentElement.querySelector('input[type="password"], input[type="text"]');
  if (!input) return;

  button.addEventListener('click', () => {
    const isVisible = input.type === 'text';
    input.type = isVisible ? 'password' : 'text';
    button.setAttribute('aria-pressed', String(!isVisible));
    button.setAttribute('aria-label', isVisible ? button.dataset.showLabel : button.dataset.hideLabel);
  });
});
