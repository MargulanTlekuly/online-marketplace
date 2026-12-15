// auth.js — тіркелу, кіру, шығу және профиль логикасы
// Midterm-де backend жоқ, сондықтан деректер браузердің localStorage-ында сақталады.
// End-term-де осының бәрі PHP + MySQL-ге ауысады (password_hash, сессия).

// ---------- localStorage көмекші функциялары ----------
function getUsers() {
  return JSON.parse(localStorage.getItem('users') || '[]');
}

function saveUsers(users) {
  localStorage.setItem('users', JSON.stringify(users));
}

function getOrders() {
  return JSON.parse(localStorage.getItem('orders') || '[]');
}

// Қазіргі кірген пайдаланушыны қайтарады (кірмеген болса null)
function getCurrentUser() {
  const email = localStorage.getItem('currentUser');
  if (!email) return null;
  return getUsers().find(function (u) { return u.email === email; }) || null;
}

// Алғашқы іске қосқанда админ және демо пайдаланушыны жасау
function ensureDefaultUsers() {
  if (getUsers().length > 0) return;
  saveUsers([
    { id: 1, firstName: 'Admin', lastName: 'NeoCraft', email: 'admin@neocraft.kz', password: 'admin123',
      phone: '', birthDate: '', photo: '', role: 'admin', createdAt: '2026-09-01' },
    { id: 2, firstName: 'Demo', lastName: 'Student', email: 'student@email.com', password: '123456',
      phone: '+77011234567', birthDate: '2004-05-20', photo: '', role: 'user', createdAt: '2026-09-02' }
  ]);
}

function logout() {
  localStorage.removeItem('currentUser');
  window.location.href = 'login.html';
}

// ---------- Навбар: пайдаланушы аты, Шығу/Кіру батырмасы, админ сілтемесі ----------
function updateNavbar() {
  const user = getCurrentUser();
  const userName = document.getElementById('userName');
  const logoutBtn = document.getElementById('logoutBtn');
  const adminLink = document.querySelector('.nav-links a[href="admin.html"]');

  if (userName) {
    userName.textContent = user ? user.firstName : 'Қонақ';
    const navAvatar = document.getElementById('navAvatar');
    if (navAvatar) navAvatar.src = (user && user.photo) ? user.photo : 'images/avatar.jpg';
  }
  if (logoutBtn) {
    if (user) {
      logoutBtn.textContent = 'Шығу';
      logoutBtn.addEventListener('click', function (e) {
        e.preventDefault();
        logout();
      });
    } else {
      logoutBtn.textContent = 'Кіру';
    }
  }
  // Админ сілтемесі тек админге көрінеді
  if (adminLink && (!user || user.role !== 'admin')) {
    adminLink.parentElement.style.display = 'none';
  }
}

// ---------- ТІРКЕЛУ ----------
function initRegister() {
  const form = document.getElementById('registerForm');
  if (!form) return;

  const firstName = document.getElementById('firstName');
  const lastName = document.getElementById('lastName');
  const email = document.getElementById('email');
  const password = document.getElementById('password');
  const confirm = document.getElementById('confirmPassword');
  const phone = document.getElementById('phone');
  const birthDate = document.getElementById('birthDate');
  const photo = document.getElementById('photo');
  const terms = document.getElementById('terms');

  // Live валидация
  liveValidate(firstName, function (i) { return validateName(i, 'Аты'); });
  liveValidate(lastName, function (i) { return validateName(i, 'Тегі'); });
  liveValidate(email, validateEmail);
  liveValidate(password, validatePassword);
  liveValidate(confirm, function () { return validateConfirm(password, confirm); });
  liveValidate(phone, validatePhone);
  liveValidate(birthDate, validateBirthDate);
  const preview = document.getElementById('photoPreview');
  photo.addEventListener('change', function () {
    // Сурет дұрыс болса, алдын ала қарау көрсетеміз
    if (validatePhoto(photo) && photo.files.length > 0) {
      preview.src = URL.createObjectURL(photo.files[0]);
    } else {
      preview.src = 'images/avatar.jpg';
    }
  });
  terms.addEventListener('change', function () { validateTerms(terms); });

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    // Қате 1: толығымен бос форма
    const requiredEmpty = [firstName, lastName, email, password, confirm].every(function (i) {
      return isEmpty(i.value);
    });
    if (requiredEmpty) {
      showToast('Форма бос! Міндетті өрістерді толтырыңыз', 'error');
    }

    // Барлық өрістерді тексереміз (бәрінің қатесі бірден шығуы үшін массив қолданамыз)
    const results = [
      validateName(firstName, 'Аты'),
      validateName(lastName, 'Тегі'),
      validateEmail(email),
      validatePassword(password),
      validateConfirm(password, confirm),
      validatePhone(phone),
      validateBirthDate(birthDate),
      validatePhoto(photo),
      validateTerms(terms)
    ];
    if (results.indexOf(false) !== -1) {
      if (!requiredEmpty) showToast('Қателерді түзетіңіз', 'error');
      return;
    }

    // Қате: email бұрын тіркелген бе (unique email)
    const emailValue = email.value.trim().toLowerCase();
    const exists = getUsers().some(function (u) { return u.email === emailValue; });
    if (exists) {
      showError(email, 'Бұл email бұрын тіркелген');
      showToast('Мұндай email бар, кіру бетіне өтіңіз', 'error');
      return;
    }

    // Пайдаланушыны сақтау (фото болса алдымен оқимыз)
    function finish(photoData) {
      const users = getUsers();
      users.push({
        id: Date.now(),
        firstName: firstName.value.trim(),
        lastName: lastName.value.trim(),
        email: emailValue,
        password: password.value,
        phone: phone.value.trim(),
        birthDate: birthDate.value,
        photo: photoData,
        role: 'user',
        createdAt: new Date().toISOString().slice(0, 10)
      });
      saveUsers(users);
      showToast('Тіркелу сәтті өтті! Енді кіріңіз', 'success');
      setTimeout(function () { window.location.href = 'login.html'; }, 1200);
    }

    if (photo.files.length > 0) {
      const reader = new FileReader();
      reader.addEventListener('load', function () { finish(reader.result); });
      reader.readAsDataURL(photo.files[0]);
    } else {
      finish('');
    }
  });
}

// ---------- КІРУ ----------
function initLogin() {
  const form = document.getElementById('loginForm');
  if (!form) return;

  const email = document.getElementById('email');
  const password = document.getElementById('password');
  const forgot = document.getElementById('forgotLink');

  liveValidate(email, validateEmail);
  liveValidate(password, function (i) {
    // Кіруде тек бос емес екенін тексереміз
    if (isEmpty(i.value)) { showError(i, 'Құпиясөзді енгізіңіз'); return false; }
    clearError(i);
    return true;
  });

  forgot.addEventListener('click', function (e) {
    e.preventDefault();
    showToast('Құпиясөзді қалпына келтіру функциясы end-term-де болады', 'loading');
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    const okEmail = validateEmail(email);
    let okPass = true;
    if (isEmpty(password.value)) {
      showError(password, 'Құпиясөзді енгізіңіз');
      okPass = false;
    } else {
      clearError(password);
    }
    if (!okEmail || !okPass) return;

    // Қате: мұндай пайдаланушы жоқ
    const user = getUsers().find(function (u) { return u.email === email.value.trim().toLowerCase(); });
    if (!user) {
      showError(email, 'Мұндай пайдаланушы табылмады');
      showToast('Email қате немесе тіркелмеген', 'error');
      return;
    }
    // Қате: құпиясөз дұрыс емес
    if (user.password !== password.value) {
      showError(password, 'Құпиясөз қате');
      showToast('Құпиясөз қате', 'error');
      return;
    }

    localStorage.setItem('currentUser', user.email);
    showToast('Қош келдіңіз, ' + user.firstName + '!', 'success');
    setTimeout(function () { window.location.href = 'index.html'; }, 900);
  });
}

// ---------- ПРОФИЛЬ ----------
// Демо тапсырыстар (checkout кейін осы 'orders' тізіміне нақты тапсырыс қосады)
function seedDemoOrders(email) {
  const flag = 'ordersSeeded_' + email;
  if (localStorage.getItem(flag)) return;
  const orders = getOrders();
  const base = 10200 + orders.length;
  orders.push(
    { id: base + 1, email: email, date: '2026-09-15', items: 'Custom Mechanical Keyboard', total: 89, status: 'confirmed' },
    { id: base + 2, email: email, date: '2026-10-02', items: 'Neon Streetwear Hoodie', total: 55, status: 'pending' },
    { id: base + 3, email: email, date: '2026-10-20', items: 'Pixel Art Asset Pack', total: 12, status: 'cancelled' }
  );
  localStorage.setItem('orders', JSON.stringify(orders));
  localStorage.setItem(flag, '1');
}

const statusLabels = { pending: 'Күтуде', confirmed: 'Расталды', cancelled: 'Бас тартылды' };

// Кестеге қауіпсіз түрде (textContent) ұяшық қосу
function addCell(row, text) {
  const td = document.createElement('td');
  td.textContent = text;
  row.appendChild(td);
  return td;
}

function renderProfileInfo(user) {
  document.getElementById('profileName').textContent = user.firstName + ' ' + user.lastName;
  document.getElementById('profileEmail').textContent = user.email;
  document.getElementById('infoPhone').textContent = user.phone || '—';
  document.getElementById('infoBirth').textContent = user.birthDate || '—';
  document.getElementById('infoRole').textContent = user.role === 'admin' ? 'Әкімші' : 'Сатып алушы';
  document.getElementById('infoDate').textContent = user.createdAt || '—';

  // Аватар: жүктелген сурет болмаса images/avatar.jpg көрсетіледі
  document.getElementById('profileAvatarImg').src = user.photo || 'images/avatar.jpg';
}

function renderOrders(user) {
  const body = document.getElementById('ordersBody');
  const empty = document.getElementById('ordersEmpty');
  const myOrders = getOrders().filter(function (o) { return o.email === user.email; });

  body.textContent = '';
  empty.style.display = myOrders.length === 0 ? 'block' : 'none';

  myOrders.forEach(function (o) {
    const row = document.createElement('tr');
    addCell(row, '#' + o.id);
    addCell(row, o.date);
    addCell(row, o.items);
    addCell(row, '$' + o.total);
    const statusCell = document.createElement('td');
    const badge = document.createElement('span');
    badge.className = 'status ' + o.status;
    badge.textContent = statusLabels[o.status] || o.status;
    statusCell.appendChild(badge);
    row.appendChild(statusCell);
    body.appendChild(row);
  });
}

function initProfile() {
  const form = document.getElementById('profileForm');
  if (!form) return;

  // Кірмеген пайдаланушыны login бетіне жібереміз
  const user = getCurrentUser();
  if (!user) {
    window.location.href = 'login.html';
    return;
  }

  seedDemoOrders(user.email);
  renderProfileInfo(user);
  renderOrders(user);

  const firstName = document.getElementById('firstName');
  const lastName = document.getElementById('lastName');
  const email = document.getElementById('email');
  const phone = document.getElementById('phone');
  const birthDate = document.getElementById('birthDate');

  firstName.value = user.firstName;
  lastName.value = user.lastName;
  email.value = user.email; // email өзгертілмейді (disabled)
  phone.value = user.phone;
  birthDate.value = user.birthDate;

  liveValidate(firstName, function (i) { return validateName(i, 'Аты'); });
  liveValidate(lastName, function (i) { return validateName(i, 'Тегі'); });
  liveValidate(phone, validatePhone);
  liveValidate(birthDate, validateBirthDate);

  document.getElementById('profileLogoutBtn').addEventListener('click', logout);

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    const results = [
      validateName(firstName, 'Аты'),
      validateName(lastName, 'Тегі'),
      validatePhone(phone),
      validateBirthDate(birthDate)
    ];
    if (results.indexOf(false) !== -1) {
      showToast('Қателерді түзетіңіз', 'error');
      return;
    }

    // Растау диалогы
    if (!confirm('Өзгерістерді сақтайсыз ба?')) return;

    const users = getUsers();
    const index = users.findIndex(function (u) { return u.email === user.email; });
    users[index].firstName = firstName.value.trim();
    users[index].lastName = lastName.value.trim();
    users[index].phone = phone.value.trim();
    users[index].birthDate = birthDate.value;
    saveUsers(users);

    renderProfileInfo(users[index]);
    updateNavbar();
    showToast('Профиль сәтті жаңартылды', 'success');
  });
}

// ---------- Бет жүктелгенде ----------
document.addEventListener('DOMContentLoaded', function () {
  ensureDefaultUsers();
  updateNavbar();
  initRegister();
  initLogin();
  initProfile();
});
