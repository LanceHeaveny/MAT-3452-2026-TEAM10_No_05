const photo = document.querySelector('#photo');
document.addEventListener('click', event => {
  const open = event.target.closest('[data-photo]');
  if (open && photo) {
    photo.querySelector('img').src = open.dataset.photo;
    photo.showModal();
  }
  if (event.target === photo) photo.close();
  document.querySelectorAll('details[open]').forEach(el => {
    if (!el.contains(event.target) || open) el.open = false;
  });
});
document.addEventListener('submit', event => {
  const question = event.target.dataset.confirm;
  if (question && !window.confirm(question)) event.preventDefault();
});
