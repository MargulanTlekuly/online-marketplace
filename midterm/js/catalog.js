// catalog.js — каталог: 16 тауар карточкасы, іздеу, санат, баға сүзгісі және сұрыптау

// Бір тауар карточкасын жасайды (<img> тегімен)
function createProductCard(p) {
  const card = el('article', 'glass product-card');

  const imgBox = el('div', 'product-img');
  const img = document.createElement('img');
  img.src = p.image;
  img.alt = p.name;
  imgBox.appendChild(img);

  const body = el('div', 'product-body');
  body.appendChild(el('span', 'tag', p.category));
  body.appendChild(el('h3', '', p.name));
  body.appendChild(el('div', 'stars', stars(p.rating)));
  body.appendChild(el('div', 'price', '$' + p.price));

  const actions = el('div', 'actions');
  const link = el('a', 'btn btn-outline btn-sm', 'Толығырақ');
  link.href = 'details.html?id=' + p.id;
  const addBtn = el('button', 'btn btn-sm add-cart-btn', 'Себетке');
  addBtn.type = 'button';
  addBtn.dataset.id = p.id;
  actions.appendChild(link);
  actions.appendChild(addBtn);
  body.appendChild(actions);

  card.appendChild(imgBox);
  card.appendChild(body);
  return card;
}

// Баға диапазонына сәйкес келе ме ("25-60")
function priceMatch(price, range) {
  if (range === 'all') return true;
  const parts = range.split('-').map(Number);
  return price >= parts[0] && price <= parts[1];
}

document.addEventListener('DOMContentLoaded', function () {
  const grid = document.getElementById('productGrid');
  if (!grid) return; // басқа бетте жұмыс істемейді

  const search = document.getElementById('searchInput');
  const category = document.getElementById('categoryFilter');
  const price = document.getElementById('priceFilter');
  const sort = document.getElementById('sortSelect');
  const count = document.getElementById('resultCount');
  const emptyMsg = document.getElementById('emptyMsg');
  const products = getProducts();

  // Басты беттегі санат сілтемесінен келсе (?category=...) таңдап қою
  const urlCategory = new URLSearchParams(window.location.search).get('category');
  if (urlCategory) category.value = urlCategory;

  function applyFilters() {
    const q = search.value.trim().toLowerCase();

    // 1) Сүзу: іздеу + санат + баға
    const list = products.filter(function (p) {
      const matchText = p.name.toLowerCase().includes(q) || p.description.toLowerCase().includes(q);
      const matchCat = category.value === 'all' || p.category === category.value;
      return matchText && matchCat && priceMatch(p.price, price.value);
    });

    // 2) Сұрыптау
    if (sort.value === 'price-asc') list.sort(function (a, b) { return a.price - b.price; });
    if (sort.value === 'price-desc') list.sort(function (a, b) { return b.price - a.price; });
    if (sort.value === 'rating') list.sort(function (a, b) { return b.rating - a.rating; });

    // 3) Көрсету (бет жаңартылмайды)
    grid.textContent = '';
    list.forEach(function (p) { grid.appendChild(createProductCard(p)); });
    count.textContent = 'Табылған тауар: ' + list.length + ' / ' + products.length;
    emptyMsg.style.display = list.length === 0 ? 'block' : 'none';
  }

  // Оқиғалар
  search.addEventListener('input', applyFilters);
  category.addEventListener('change', applyFilters);
  price.addEventListener('change', applyFilters);
  sort.addEventListener('change', applyFilters);
  document.getElementById('filterForm').addEventListener('submit', function (e) { e.preventDefault(); });
  document.getElementById('resetBtn').addEventListener('click', function () {
    search.value = '';
    category.value = 'all';
    price.value = 'all';
    sort.value = 'default';
    applyFilters();
  });

  // Себетке қосу (event delegation: бір listener барлық карточкаға)
  grid.addEventListener('click', function (e) {
    const btn = e.target.closest('.add-cart-btn');
    if (!btn) return;
    if (addToCart(Number(btn.dataset.id), 1)) showToast('Себетке қосылды', 'success');
  });

  applyFilters();
});
