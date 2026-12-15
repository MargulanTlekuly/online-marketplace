// main.js — барлық беттерге ортақ: тақырып (dark/light), бургер мәзір, toast

// Toast хабарлама (type: 'success' | 'error' | 'loading')
function showToast(message, type) {
  const container = document.getElementById('toast-container');
  if (!container) return null;
  const toast = document.createElement('div');
  toast.className = 'toast ' + (type || '');
  toast.textContent = message;
  container.appendChild(toast);
  if (type !== 'loading') {
    setTimeout(function () { toast.remove(); }, 3000);
  }
  return toast;
}

document.addEventListener('DOMContentLoaded', function () {
  const html = document.documentElement;
  const themeBtn = document.getElementById('themeToggle');
  const burgerBtn = document.getElementById('burgerBtn');
  const navLinks = document.getElementById('navLinks');

  // Сақталған тақырыпты қою
  html.setAttribute('data-theme', localStorage.getItem('theme') || 'dark');

  // Dark/Light ауыстырғыш
  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      html.setAttribute('data-theme', next);
      localStorage.setItem('theme', next);
    });
  }

  // Мобильді бургер мәзір
  if (burgerBtn && navLinks) {
    burgerBtn.addEventListener('click', function () { navLinks.classList.toggle('open'); });
  }

  // Себет санын жаңарту (функция data.js ішінде)
  if (typeof updateCartBadge === 'function') updateCartBadge();
});
