const photo = document.querySelector('#photo');
const menu = document.querySelector('#menu');
const appShell = document.querySelector('.app-shell');
const menuOpenButton = document.querySelector('#mopen');
const menuCloseButton = document.querySelector('#mclose');
const menuBackdrop = document.querySelector('#menu-backdrop');
const mobileMenu = window.matchMedia('(max-width: 900px)');

function setMenuOpen(open, restoreFocus = false) {
  if (!menu || !appShell) return;

  const isOpen = mobileMenu.matches && open;
  appShell.classList.toggle('menu-open', isOpen);
  menu.inert = mobileMenu.matches && !isOpen;

  if (mobileMenu.matches) {
    menu.setAttribute('aria-hidden', String(!isOpen));
  } else {
    menu.removeAttribute('aria-hidden');
  }

  if (menuOpenButton) menuOpenButton.setAttribute('aria-expanded', String(isOpen));
  if (menuCloseButton) menuCloseButton.setAttribute('aria-expanded', String(isOpen));
  if (menuBackdrop) menuBackdrop.hidden = !isOpen;

  if (isOpen) {
    menu.querySelector('.sidebar-nav a')?.focus();
  } else if (restoreFocus && mobileMenu.matches) {
    menuOpenButton?.focus();
  }
}

menuOpenButton?.addEventListener('click', () => setMenuOpen(true));
menuCloseButton?.addEventListener('click', () => setMenuOpen(false, true));
menuBackdrop?.addEventListener('click', () => setMenuOpen(false, true));
menu?.querySelectorAll('.sidebar-nav a').forEach(link => {
  link.addEventListener('click', () => setMenuOpen(false));
});
window.addEventListener('resize', () => setMenuOpen(false));
document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && mobileMenu.matches && appShell?.classList.contains('menu-open')) {
    setMenuOpen(false, true);
  }
});
setMenuOpen(false);

document.addEventListener('click', event => {
  if (!(event.target instanceof Element)) return;

  const openPhoto = event.target.closest('[data-photo]');
  if (openPhoto && photo) {
    photo.querySelector('img').src = openPhoto.dataset.photo;
    photo.showModal();
  }

  if (event.target === photo) photo.close();

  document.querySelectorAll('details[open]').forEach(details => {
    if (!details.contains(event.target) || openPhoto) details.open = false;
  });
});

document.addEventListener('submit', event => {
  const form = event.target;
  if (!(form instanceof HTMLFormElement)) return;

  if (form.dataset.submitting === 'true') {
    event.preventDefault();
    return;
  }

  const question = form.dataset.confirm;
  if (question && !window.confirm(question)) {
    event.preventDefault();
    return;
  }

  if (form.method.toLowerCase() === 'post') {
    form.dataset.submitting = 'true';
  }
});

window.addEventListener('pageshow', event => {
  if (!event.persisted) return;
  document.querySelectorAll('form[data-submitting="true"]').forEach(form => {
    delete form.dataset.submitting;
  });
});
