// Auth shared behavior: flags and password eye toggle

function setupFlagSelects(){
  const selects = document.querySelectorAll('[data-flag-select]');
  selects.forEach(sel => {
    const row = sel.closest('.phone-row');
    const icon = row ? row.querySelector('[data-flag-icon]') : null;
    const update = () => {
      const opt = sel.options[sel.selectedIndex];
      const code = (opt && opt.dataset.code ? String(opt.dataset.code) : 'BO').toLowerCase();
      if(icon){ icon.className = 'fi fi-' + code; }
    };
    sel.addEventListener('change', update);
    update();
  });
}

function setupPasswordToggles(){
  const buttons = document.querySelectorAll('.toggle-eye');
  buttons.forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-target');
      const inp = id ? document.getElementById(id) : null;
      if(!inp) return;
      const show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      btn.classList.toggle('is-visible', show);
      btn.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
      btn.setAttribute('title', show ? 'Ocultar' : 'Mostrar');
    });
  });
}

document.addEventListener('DOMContentLoaded', () => {
  setupFlagSelects();
  setupPasswordToggles();
});
