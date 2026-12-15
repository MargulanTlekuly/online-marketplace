// validation.js — барлық формаларға ортақ тексеру функциялары
// Әр validate... функциясы: қате болса қызыл хабарлама шығарып false, дұрыс болса true қайтарады.

// ---------- Қатені көрсету / жасыру ----------
function showError(input, message) {
  input.classList.add('invalid');
  const group = input.closest('.form-group');
  const err = group ? group.querySelector('.error-msg') : null;
  if (err) {
    err.textContent = message;
    err.classList.add('show');
  }
}

function clearError(input) {
  input.classList.remove('invalid');
  const group = input.closest('.form-group');
  const err = group ? group.querySelector('.error-msg') : null;
  if (err) {
    err.textContent = '';
    err.classList.remove('show');
  }
}

// ---------- Қарапайым тексеру функциялары (true/false) ----------
function isEmpty(value) {
  return value.trim() === '';
}

function isValidEmail(email) {
  // name@domain.xx форматы
  return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email);
}

function isValidPhone(phone) {
  // Бос орындар мен жақшаларды алып тастап, 10-12 цифр (+ болуы мүмкін) тексереміз
  const clean = phone.replace(/[\s()-]/g, '');
  return /^\+?[0-9]{10,12}$/.test(clean);
}

function isValidName(name) {
  // Тек әріптер (латын, кирилл, қазақ әріптері), бос орын, дефис; кемінде 2 таңба
  return /^[A-Za-zА-Яа-яЁёӘәІіҢңҒғҮүҰұҚқӨөҺһ\s'-]{2,}$/.test(name.trim());
}

// ---------- Өріс бойынша тексерулер ----------
function validateName(input, label) {
  const value = input.value;
  if (isEmpty(value)) {
    showError(input, label + ' өрісін толтырыңыз');
    return false;
  }
  if (!isValidName(value)) {
    showError(input, label + ' тек әріптерден тұруы керек (кемінде 2 әріп)');
    return false;
  }
  clearError(input);
  return true;
}

function validateEmail(input) {
  const value = input.value;
  if (isEmpty(value)) {
    showError(input, 'Email өрісін толтырыңыз');
    return false;
  }
  if (!isValidEmail(value.trim())) {
    showError(input, 'Дұрыс email енгізіңіз (мысалы: student@email.com)');
    return false;
  }
  clearError(input);
  return true;
}

function validatePassword(input) {
  const value = input.value;
  if (isEmpty(value)) {
    showError(input, 'Құпиясөзді енгізіңіз');
    return false;
  }
  if (value.length < 6) {
    showError(input, 'Құпиясөз кемінде 6 таңбадан тұруы керек');
    return false;
  }
  clearError(input);
  return true;
}

function validateConfirm(passwordInput, confirmInput) {
  if (isEmpty(confirmInput.value)) {
    showError(confirmInput, 'Құпиясөзді қайталап енгізіңіз');
    return false;
  }
  if (passwordInput.value !== confirmInput.value) {
    showError(confirmInput, 'Құпиясөздер сәйкес келмейді');
    return false;
  }
  clearError(confirmInput);
  return true;
}

// Телефон — міндетті емес: бос болса қате емес, бірақ толтырылса форматы дұрыс болуы керек
function validatePhone(input) {
  if (isEmpty(input.value)) {
    clearError(input);
    return true;
  }
  if (!isValidPhone(input.value)) {
    showError(input, 'Телефон нөмірі қате (мысалы: +77011234567)');
    return false;
  }
  clearError(input);
  return true;
}

// Туған күн — міндетті емес: болашақ күн болмауы керек, жасы кемінде 14
function validateBirthDate(input) {
  if (isEmpty(input.value)) {
    clearError(input);
    return true;
  }
  const birth = new Date(input.value);
  const today = new Date();
  if (birth > today) {
    showError(input, 'Туған күн болашақта бола алмайды');
    return false;
  }
  const age = today.getFullYear() - birth.getFullYear();
  if (age < 14 || age > 120) {
    showError(input, 'Жасыңыз 14-тен 120-ға дейін болуы керек');
    return false;
  }
  clearError(input);
  return true;
}

// Профиль фотосы — міндетті емес: тек сурет, көлемі 500 КБ-тан аспауы керек
function validatePhoto(input) {
  if (!input.files || input.files.length === 0) {
    clearError(input);
    return true;
  }
  const file = input.files[0];
  const allowed = ['image/jpeg', 'image/png', 'image/webp'];
  if (allowed.indexOf(file.type) === -1) {
    showError(input, 'Тек JPG, PNG немесе WEBP сурет жүктеңіз');
    return false;
  }
  if (file.size > 500 * 1024) {
    showError(input, 'Сурет көлемі 500 КБ-тан аспауы керек');
    return false;
  }
  clearError(input);
  return true;
}

// Шарттармен келісу (checkbox)
function validateTerms(input) {
  if (!input.checked) {
    showError(input, 'Жалғастыру үшін шарттармен келісіңіз');
    return false;
  }
  clearError(input);
  return true;
}

// ---------- Live валидация: өрістен шыққанда (blur) тексереді, түзеткенде (input) қатені жояды ----------
function liveValidate(input, validator) {
  input.addEventListener('blur', function () {
    validator(input);
  });
  input.addEventListener('input', function () {
    if (input.classList.contains('invalid')) {
      validator(input);
    }
  });
}

// ---------- Қосымша валидаторлар (checkout, admin, пікір формалары үшін) ----------
// Міндетті телефон (checkout-та бос болмауы керек)
function validatePhoneRequired(input) {
  if (isEmpty(input.value)) { showError(input, 'Телефон нөмірін енгізіңіз'); return false; }
  if (!isValidPhone(input.value)) { showError(input, 'Телефон нөмірі қате (мысалы: +77011234567)'); return false; }
  clearError(input);
  return true;
}

// Мәтін: бос емес және ең аз ұзындық
function validateText(input, label, minLength) {
  if (isEmpty(input.value)) { showError(input, label + ' өрісін толтырыңыз'); return false; }
  if (input.value.trim().length < minLength) {
    showError(input, label + ' кемінде ' + minLength + ' таңбадан тұруы керек');
    return false;
  }
  clearError(input);
  return true;
}

// Select: бірдеңе таңдалуы керек
function validateSelect(input, label) {
  if (input.value === '') { showError(input, label + ' таңдаңыз'); return false; }
  clearError(input);
  return true;
}

// Сан: диапазон және бүтін сан тексеруі (саны, баға, қор)
function validateNumber(input, label, min, max, integerOnly) {
  if (isEmpty(input.value)) { showError(input, label + ' енгізіңіз'); return false; }
  const n = Number(input.value);
  if (isNaN(n)) { showError(input, label + ' сан болуы керек'); return false; }
  if (integerOnly && !Number.isInteger(n)) { showError(input, label + ' бүтін сан болуы керек'); return false; }
  if (n < min || n > max) { showError(input, label + ' ' + min + ' мен ' + max + ' аралығында болуы керек'); return false; }
  clearError(input);
  return true;
}

// Банк картасы: 16 цифр
function validateCard(input) {
  const digits = input.value.replace(/\s/g, '');
  if (digits === '') { showError(input, 'Карта нөмірін енгізіңіз'); return false; }
  if (!/^[0-9]{16}$/.test(digits)) { showError(input, 'Карта нөмірі 16 цифрдан тұруы керек'); return false; }
  clearError(input);
  return true;
}

// Сурет жолы: .jpg / .jpeg / .png / .webp
function validateImagePath(input) {
  if (isEmpty(input.value)) { showError(input, 'Сурет жолын енгізіңіз'); return false; }
  if (!/\.(jpg|jpeg|png|webp)$/i.test(input.value.trim())) {
    showError(input, 'Сурет жолы .jpg, .png немесе .webp-пен аяқталуы керек');
    return false;
  }
  clearError(input);
  return true;
}
