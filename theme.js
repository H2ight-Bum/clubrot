// Dark is the default; the choice is remembered in this browser.
document.documentElement.dataset.theme = localStorage.getItem('theme') || 'dark';
document.querySelectorAll('.theme').forEach(button => button.onclick = () => {
  const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
  document.documentElement.dataset.theme = next;
  localStorage.setItem('theme', next);
});
