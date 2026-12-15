// admin.js — әкімші панелі: статистика, тауар CRUD, тапсырыс статусы, пайдаланушылар
// Деректер localStorage-та (midterm имитациясы). End-term-де осы жұмыстың бәрін PHP + MySQL атқарады.

document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('productForm');
  if (!form) return;

  // Тек админ кіре алады
  const user = getCurrentUser();
  if (!user || user.role !== 'admin') {
    window.location.href = 'login.html';
    return;
  }

  const fields = {
    id: document.getElementById('pId'),
    name: document.getElementById('pName'),
    category: document.getElementById('pCategory'),
    price: document.getElementById('pPrice'),
    stock: document.getElementById('pStock'),
    image: document.getElementById('pImage'),
    features: document.getElementById('pFeatures'),
    desc: document.getElementById('pDesc')
  };
  const productsBody = document.getElementById('productsBody');
  const ordersBody = document.getElementById('ordersBody');
  const usersBody = document.getElementById('usersBody');
  const formTitle = document.getElementById('formTitle');
  const cancelBtn = document.getElementById('cancelEditBtn');
  const statusLabels = { pending: 'Күтуде', confirmed: 'Расталды', cancelled: 'Бас тартылды' };

  function addCell(row, text) { row.appendChild(el('td', '', text)); }

  // ---------- Статистика ----------
  function renderStats() {
    const orders = JSON.parse(localStorage.getItem('orders') || '[]');
    const revenue = orders.filter(function (o) { return o.status !== 'cancelled'; })
      .reduce(function (sum, o) { return sum + o.total; }, 0);
    document.getElementById('stUsers').textContent = getUsers().length;
    document.getElementById('stOrders').textContent = orders.length;
    document.getElementById('stProducts').textContent = getProducts().length;
    document.getElementById('stRevenue').textContent = '$' + revenue;
  }

  // ---------- Тауарлар кестесі ----------
  function renderProducts() {
    productsBody.textContent = '';
    getProducts().forEach(function (p) {
      const row = document.createElement('tr');
      const imgCell = document.createElement('td');
      const img = document.createElement('img');
      img.className = 'thumb';
      img.src = p.image;
      img.alt = p.name;
      imgCell.appendChild(img);
      row.appendChild(imgCell);
      addCell(row, p.name);
      addCell(row, p.category);
      addCell(row, '$' + p.price);
      addCell(row, p.stock);
      const actions = el('td', 'actions');
      const edit = el('button', 'btn btn-outline btn-sm edit-btn', 'Өзгерту');
      const del = el('button', 'btn btn-danger btn-sm delete-btn', 'Өшіру');
      edit.type = 'button'; edit.dataset.id = p.id;
      del.type = 'button'; del.dataset.id = p.id;
      actions.appendChild(edit);
      actions.appendChild(del);
      row.appendChild(actions);
      productsBody.appendChild(row);
    });
  }

  // ---------- Тапсырыстар кестесі (статусты select арқылы өзгерту) ----------
  function renderOrders() {
    ordersBody.textContent = '';
    JSON.parse(localStorage.getItem('orders') || '[]').forEach(function (o) {
      const row = document.createElement('tr');
      addCell(row, '#' + o.id);
      addCell(row, o.email);
      addCell(row, o.date);
      addCell(row, o.items);
      addCell(row, '$' + o.total);
      const cell = document.createElement('td');
      const select = document.createElement('select');
      select.className = 'status-select';
      select.dataset.id = o.id;
      Object.keys(statusLabels).forEach(function (key) {
        const opt = el('option', '', statusLabels[key]);
        opt.value = key;
        if (o.status === key) opt.selected = true;
        select.appendChild(opt);
      });
      cell.appendChild(select);
      row.appendChild(cell);
      ordersBody.appendChild(row);
    });
  }

  function renderUsers() {
    usersBody.textContent = '';
    getUsers().forEach(function (u) {
      const row = document.createElement('tr');
      addCell(row, u.firstName + ' ' + u.lastName);
      addCell(row, u.email);
      addCell(row, u.role === 'admin' ? 'Әкімші' : 'Сатып алушы');
      addCell(row, u.createdAt || '—');
      usersBody.appendChild(row);
    });
  }

  function renderAll() { renderStats(); renderProducts(); renderOrders(); renderUsers(); }

  // ---------- Форманы тазалау ----------
  function resetForm() {
    form.reset();
    fields.id.value = '';
    formTitle.textContent = 'Жаңа тауар қосу';
    cancelBtn.style.display = 'none';
    Object.keys(fields).forEach(function (k) { clearError(fields[k]); });
  }

  // ---------- Тауар қосу / өзгерту (Create / Update) ----------
  liveValidate(fields.name, function (i) { return validateText(i, 'Атауы', 3); });
  liveValidate(fields.category, function (i) { return validateSelect(i, 'Санатты'); });
  liveValidate(fields.price, function (i) { return validateNumber(i, 'Баға', 1, 100000, false); });
  liveValidate(fields.stock, function (i) { return validateNumber(i, 'Қор', 0, 10000, true); });
  liveValidate(fields.image, validateImagePath);
  liveValidate(fields.desc, function (i) { return validateText(i, 'Сипаттама', 10); });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const results = [
      validateText(fields.name, 'Атауы', 3),
      validateSelect(fields.category, 'Санатты'),
      validateNumber(fields.price, 'Баға', 1, 100000, false),
      validateNumber(fields.stock, 'Қор', 0, 10000, true),
      validateImagePath(fields.image),
      validateText(fields.desc, 'Сипаттама', 10)
    ];
    if (results.indexOf(false) !== -1) { showToast('Қателерді түзетіңіз', 'error'); return; }

    const products = getProducts();
    const features = fields.features.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    const data = {
      name: fields.name.value.trim(), category: fields.category.value, price: Number(fields.price.value),
      stock: Number(fields.stock.value), image: fields.image.value.trim(), description: fields.desc.value.trim(),
      features: features.length ? features : ['Жаңа тауар']
    };

    if (fields.id.value) {
      // UPDATE
      const p = products.find(function (x) { return x.id === Number(fields.id.value); });
      Object.assign(p, data);
      showToast('Тауар жаңартылды', 'success');
    } else {
      // CREATE
      const maxId = products.reduce(function (m, x) { return Math.max(m, x.id); }, 0);
      data.id = maxId + 1;
      data.rating = 4;
      products.push(data);
      showToast('Тауар қосылды', 'success');
    }
    saveProducts(products);
    resetForm();
    renderAll();
  });

  cancelBtn.addEventListener('click', resetForm);

  // ---------- Өзгерту / Өшіру батырмалары (Read → Update / Delete) ----------
  productsBody.addEventListener('click', function (e) {
    const editBtn = e.target.closest('.edit-btn');
    const delBtn = e.target.closest('.delete-btn');

    if (editBtn) {
      const p = getProductById(Number(editBtn.dataset.id));
      fields.id.value = p.id;
      fields.name.value = p.name;
      fields.category.value = p.category;
      fields.price.value = p.price;
      fields.stock.value = p.stock;
      fields.image.value = p.image;
      fields.features.value = p.features.join(', ');
      fields.desc.value = p.description;
      formTitle.textContent = 'Тауарды өзгерту (ID: ' + p.id + ')';
      cancelBtn.style.display = 'inline-block';
      form.scrollIntoView({ behavior: 'smooth' });
    }

    if (delBtn) {
      // DELETE: алдымен растау диалогы
      if (!confirm('Бұл тауарды өшіруге сенімдісіз бе?')) return;
      const id = Number(delBtn.dataset.id);
      saveProducts(getProducts().filter(function (p) { return p.id !== id; }));
      showToast('Тауар өшірілді', 'success');
      renderAll();
    }
  });

  // ---------- Тапсырыс статусын өзгерту ----------
  ordersBody.addEventListener('change', function (e) {
    if (!e.target.classList.contains('status-select')) return;
    const orders = JSON.parse(localStorage.getItem('orders') || '[]');
    const order = orders.find(function (o) { return o.id === Number(e.target.dataset.id); });
    order.status = e.target.value;
    localStorage.setItem('orders', JSON.stringify(orders));
    showToast('Тапсырыс #' + order.id + ' статусы: ' + statusLabels[order.status], 'success');
    renderStats();
  });

  // ---------- Бүйір мәзір: панельдерді ауыстыру ----------
  const menuLinks = document.querySelectorAll('.side-menu a');
  menuLinks.forEach(function (link) {
    link.addEventListener('click', function (e) {
      e.preventDefault();
      menuLinks.forEach(function (l) { l.classList.remove('active'); });
      document.querySelectorAll('.panel').forEach(function (p) { p.classList.remove('active'); });
      link.classList.add('active');
      document.getElementById('panel-' + link.dataset.panel).classList.add('active');
    });
  });

  renderAll();
});
