// 1. Letters that grow when hovered (elements with class "funky").
function funk() {
  document.querySelectorAll('.funky').forEach(el => {
    if (el.querySelector('.ch')) return;
    const text = el.textContent.trim();
    el.setAttribute('aria-label', text);
    el.innerHTML = text.split(' ').map(word =>
      '<span class="word" aria-hidden="true">' + [...word].map(c => `<span class="ch">${c}</span>`).join('') + '</span>').join(' ');
  });
}
// 2. Replace the plain file input with a picture drop box.
function dress() {
  document.querySelectorAll('input[type=file]:not([data-ready])').forEach(input => {
    input.dataset.ready = 1;
    const box = document.createElement('label');
    box.className = 'drop';
    input.replaceWith(box);
    box.append(input, Object.assign(document.createElement('span'), { textContent: '📷 Add a picture' }));
    input.onchange = () => box.querySelector('span').textContent = '✅ ' + (input.files[0]?.name || 'Add a picture');
  });
}
// 3. Hearts, comments and votes without leaving the page.
document.addEventListener('submit', async event => {
  const form = event.target;
  if (!form.hasAttribute('data-stay')) return;
  event.preventDefault();
  const card = form.closest('article');
  const response = await fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form, event.submitter) });
  const html = await response.text();
  const page = new DOMParser().parseFromString(html, 'text/html');
  const fresh = page.getElementById(card.id);
  if (!fresh) {
    if (!page.querySelector('header')) alert(page.body.textContent); // server error message
    else card.remove(); // the thread was deleted
    return;
  }
  card.querySelectorAll('details[open]').forEach(d => fresh.querySelector('#' + d.id)?.setAttribute('open', ''));
  card.replaceWith(fresh);
  dress();
});
funk();
dress();
// 4. Background dots that ripple when the mouse moves over them.
if (document.querySelector('header') && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
  const canvas = Object.assign(document.createElement('canvas'), { className: 'dots' });
  document.body.prepend(canvas);
  document.body.style.backgroundImage = 'none';
  const pen = canvas.getContext('2d');
  let ripples = [], last = 0, running = false;
  const size = () => { canvas.width = innerWidth; canvas.height = innerHeight; start(); };
  function start() { if (!running) { running = true; requestAnimationFrame(draw); } }
  function draw(now) {
    ripples = ripples.filter(r => now - r.time < 900);
    pen.clearRect(0, 0, canvas.width, canvas.height);
    const styles = getComputedStyle(document.documentElement);
    const calm = styles.getPropertyValue('--line'), glow = styles.getPropertyValue('--accent');
    for (let x = 11; x < canvas.width; x += 22) {
      for (let y = 11; y < canvas.height; y += 22) {
        let power = 0; // how strongly a wave is passing through this dot
        for (const r of ripples) {
          const age = Math.max(0, now - r.time);
          const gap = Math.abs(Math.hypot(x - r.x, y - r.y) - age * 0.18);
          if (gap < 24) power = Math.max(power, (1 - gap / 24) * (1 - age / 900));
        }
        pen.fillStyle = power > 0.15 ? glow : calm;
        pen.beginPath();
        pen.arc(x, y, 1.2 + power * 2.5, 0, Math.PI * 2);
        pen.fill();
      }
    }
    running = ripples.length > 0; // rest when the water is still
    if (running) requestAnimationFrame(draw);
  }
  addEventListener('pointermove', e => {
    if (e.timeStamp - last < 120) return;
    last = e.timeStamp;
    ripples.push({ x: e.clientX, y: e.clientY, time: performance.now() });
    start();
  });
  addEventListener('resize', size);
  document.addEventListener('click', e => { if (e.target.closest('.theme')) start(); });
  size();
}
