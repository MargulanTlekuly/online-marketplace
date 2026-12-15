// shop.js — details.html, checkout.html және confirmation.html логикасы

function todayString() { return new Date().toISOString().slice(0, 10); }

// ================= DETAILS =================
function renderReviews(productId) {
  const list = document.getElementById('reviewsList');
  const reviews = JSON.parse(localStorage.getItem('reviews') || '[]').filter(function (r) { return r.productId === productId; });
  list.textContent = '';
  if (reviews.length === 0) list.appendChild(el('p', 'muted', 'Әзірге пікір жоқ. Бірінші болыңыз!'));
  reviews.forEach(function (r) {
    const box = el('div', 'review');
    box.appendChild(el('strong', '', r.author + '  ' + stars(r.rating)));
    box.appendChild(el('p', 'muted', r.text + ' (' + r.date + ')'));
    list.appendChild(box);
  });
}

function initDetails() {
  if (!document.getElementById('detailsName')) return;
  const id = Number(new URLSearchParams(window.location.search).get('id'));
  const p = getProductById(id);

  if (!p) {
    document.getElementById('detailsBox').textContent = 'Тауар табылмады. Каталогқа оралыңыз.';
    return;
  }

  document.title = p.name + ' — NeoCraft Market';
  const img = document.getElementById('detailsImg');
  img.src = p.image;
  img.alt = p.name;
  document.getElementById('detailsCategory').textContent = p.category;
  document.getElementById('detailsName').textContent = p.name;
  document.getElementById('detailsStars').textContent = stars(p.rating);
  document.getElementById('detailsDesc').textContent = p.description;
  document.getElementById('detailsPrice').textContent = '$' + p.price;
  document.getElementById('detailsStock').textContent = p.stock > 0 ? 'Қорда: ' + p.stock + ' дана' : 'Қорда жоқ';
  p.features.forEach(function (f) { document.getElementById('detailsFeatures').appendChild(el('li', '', f)); });

  const qty = document.getElementById('detailsQty');
  qty.max = p.stock;
  liveValidate(qty, function (i) { return validateNumber(i, 'Саны', 1, p.stock, true); });

  const addBtn = document.getElementById('addCartBtn');
  const buyBtn = document.getElementById('buyNowBtn');
  if (p.stock === 0) { addBtn.disabled = true; buyBtn.disabled = true; }

  addBtn.addEventListener('click', function () {
    if (!validateNumber(qty, 'Саны', 1, p.stock, true)) return;
    if (addToCart(p.id, Number(qty.value))) showToast('Себетке қосылды', 'success');
  });
  buyBtn.addEventListener('click', function () {
    if (!validateNumber(qty, 'Саны', 1, p.stock, true)) return;
    if (addToCart(p.id, Number(qty.value))) window.location.href = 'checkout.html';
  });

  // Пікір қалдыру
  renderReviews(p.id);
  const rating = document.getElementById('reviewRating');
  const text = document.getElementById('reviewText');
  liveValidate(rating, function (i) { return validateSelect(i, 'Бағаны'); });
  liveValidate(text, function (i) { return validateText(i, 'Пікір', 10); });

  document.getElementById('reviewForm').addEventListener('submit', function (e) {
    e.preventDefault();
    const user = getCurrentUser();
    if (!user) { showToast('Пікір қалдыру үшін алдымен кіріңіз', 'error'); return; }
    const ok = [validateSelect(rating, 'Бағаны'), validateText(text, 'Пікір', 10)];
    if (ok.indexOf(false) !== -1) { showToast('Қателерді түзетіңіз', 'error'); return; }

    const reviews = JSON.parse(localStorage.getItem('reviews') || '[]');
    reviews.push({ productId: p.id, author: user.firstName, rating: Number(rating.value), text: text.value.trim(), date: todayString() });
    localStorage.setItem('reviews', JSON.stringify(reviews));
    e.target.reset();
    renderReviews(p.id);
    showToast('Пікір қосылды', 'success');
  });
}

// ================= CHECKOUT =================
function initCheckout() {
  const form = document.getElementById('checkoutForm');
  if (!form) return;

  // Кірмеген пайдаланушы тапсырыс бере алмайды
  const user = getCurrentUser();
  if (!user) { window.location.href = 'login.html'; return; }

  const fullName = document.getElementById('fullName');
  const phone = document.getElementById('phone');
  const city = document.getElementById('city');
  const address = document.getElementById('address');
  const delivery = document.getElementById('deliveryMethod');
  const payment = document.getElementById('paymentMethod');
  const card = document.getElementById('cardNumber');
  const cardGroup = document.getElementById('cardGroup');
  const box = document.getElementById('cartItems');
  fullName.value = user.firstName + ' ' + user.lastName;
  phone.value = user.phone;

  function deliveryCost() { return delivery.value === 'courier' ? 5 : 0; }

  // Себет тізімі мен жалпы соманы салу
  function renderCart() {
    const cart = getCart();
    let subtotal = 0;
    box.textContent = '';
    cart.forEach(function (item) {
      const p = getProductById(item.id);
      if (!p) return;
      subtotal += p.price * item.qty;
      const row = el('div', 'summary-row cart-row');
      const img = document.createElement('img');
      img.className = 'thumb';
      img.src = p.image;
      img.alt = p.name;
      const qty = document.createElement('input');
      qty.type = 'number';
      qty.className = 'cart-qty';
      qty.value = item.qty;
      qty.dataset.id = p.id;
      qty.setAttribute('aria-label', 'Саны');
      const del = el('button', 'btn btn-danger btn-sm remove-btn', 'Өшіру');
      del.type = 'button';
      del.dataset.id = p.id;
      row.appendChild(img);
      row.appendChild(el('span', 'cart-name', p.name + ' ($' + p.price + ')'));
      row.appendChild(qty);
      row.appendChild(del);
      box.appendChild(row);
    });
    document.getElementById('cartEmpty').style.display = cart.length === 0 ? 'block' : 'none';
    document.getElementById('subtotalVal').textContent = '$' + subtotal;
    document.getElementById('deliveryVal').textContent = '$' + deliveryCost();
    document.getElementById('totalVal').textContent = '$' + (cart.length ? subtotal + deliveryCost() : 0);
  }

  // Себеттегі санды өзгерту және өшіру (delegation)
  box.addEventListener('change', function (e) {
    if (!e.target.classList.contains('cart-qty')) return;
    const id = Number(e.target.dataset.id);
    const p = getProductById(id);
    const value = Number(e.target.value);
    if (!Number.isInteger(value) || value < 1 || value > p.stock) {
      showToast('Саны 1 мен ' + p.stock + ' аралығында болуы керек', 'error');
    } else {
      const cart = getCart();
      cart.find(function (i) { return i.id === id; }).qty = value;
      saveCart(cart);
    }
    renderCart();
  });
  box.addEventListener('click', function (e) {
    const btn = e.target.closest('.remove-btn');
    if (!btn) return;
    saveCart(getCart().filter(function (i) { return i.id !== Number(btn.dataset.id); }));
    renderCart();
    showToast('Тауар себеттен өшірілді', 'success');
  });

  delivery.addEventListener('change', renderCart);
  payment.addEventListener('change', function () {
    cardGroup.style.display = payment.value === 'card' ? 'block' : 'none';
  });

  liveValidate(fullName, function (i) { return validateName(i, 'Аты-жөні'); });
  liveValidate(phone, validatePhoneRequired);
  liveValidate(city, function (i) { return validateText(i, 'Қала', 2); });
  liveValidate(address, function (i) { return validateText(i, 'Мекенжай', 8); });
  liveValidate(delivery, function (i) { return validateSelect(i, 'Жеткізу тәсілін'); });
  liveValidate(payment, function (i) { return validateSelect(i, 'Төлем тәсілін'); });
  liveValidate(card, validateCard);

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    // Қате: себет бос
    const cart = getCart();
    if (cart.length === 0) { showToast('Себет бос! Алдымен тауар қосыңыз', 'error'); return; }

    const results = [
      validateName(fullName, 'Аты-жөні'),
      validatePhoneRequired(phone),
      validateText(city, 'Қала', 2),
      validateText(address, 'Мекенжай', 8),
      validateSelect(delivery, 'Жеткізу тәсілін'),
      validateSelect(payment, 'Төлем тәсілін')
    ];
    if (payment.value === 'card') results.push(validateCard(card));
    if (results.indexOf(false) !== -1) { showToast('Қателерді түзетіңіз', 'error'); return; }

    // Қате: қорда жеткіліксіз
    const products = getProducts();
    for (let i = 0; i < cart.length; i++) {
      const p = products.find(function (x) { return x.id === cart[i].id; });
      if (!p || p.stock < cart[i].qty) {
        showToast('"' + (p ? p.name : 'Тауар') + '" қорда жеткіліксіз', 'error');
        return;
      }
    }

    // Transaction имитациясы: бәрі дұрыс болғанда ғана қорды азайтып, тапсырысты жазамыз
    let total = deliveryCost();
    const names = [];
    cart.forEach(function (item) {
      const p = products.find(function (x) { return x.id === item.id; });
      p.stock -= item.qty;
      total += p.price * item.qty;
      names.push(p.name + ' x' + item.qty);
    });
    saveProducts(products);

    const orders = JSON.parse(localStorage.getItem('orders') || '[]');
    const maxId = orders.reduce(function (m, o) { return Math.max(m, o.id); }, 10000);
    const order = {
      id: maxId + 1, email: user.email, date: todayString(), items: names.join(', '),
      total: total, status: 'pending', address: city.value.trim() + ', ' + address.value.trim()
    };
    orders.push(order);
    localStorage.setItem('orders', JSON.stringify(orders));
    localStorage.setItem('lastOrderId', String(order.id));
    saveCart([]);

    showToast('Тапсырыс рәсімделді', 'success');
    setTimeout(function () { window.location.href = 'confirmation.html'; }, 800);
  });

  renderCart();
}

// ================= CONFIRMATION =================
function initConfirmation() {
  if (!document.getElementById('confOrderId')) return;
  const id = Number(localStorage.getItem('lastOrderId'));
  const order = JSON.parse(localStorage.getItem('orders') || '[]').find(function (o) { return o.id === id; });
  if (!order) { window.location.href = 'catalog.html'; return; }
  document.getElementById('confOrderId').textContent = '#' + order.id;
  document.getElementById('confDate').textContent = order.date;
  document.getElementById('confItems').textContent = order.items;
  document.getElementById('confAddress').textContent = order.address || '—';
  document.getElementById('confTotal').textContent = '$' + order.total;
}

document.addEventListener('DOMContentLoaded', function () {
  initDetails();
  initCheckout();
  initConfirmation();
});
