// js/endterm_app.js — Client-side logic for NeoCraft Market (Dark/Light theme, Toast notifications, AJAX Search, AJAX Cart, AJAX Admin)

function showToast(message, type) {
  const container = document.getElementById('toast-container');
  if (!container) return null;

  const toast = document.createElement('div');
  toast.className = 'toast ' + (type || 'success');
  toast.textContent = message;
  container.appendChild(toast);

  if (type !== 'loading') {
    setTimeout(function () {
      toast.remove();
    }, 3200);
  }
  return toast;
}

function escapeHtml(value) {
  return String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

document.addEventListener('DOMContentLoaded', function () {
  const html = document.documentElement;
  const themeBtn = document.getElementById('themeToggle');
  const burgerBtn = document.getElementById('burgerBtn');
  const navLinks = document.getElementById('navLinks');

  // 1. Dark / Light theme toggle
  const savedTheme = localStorage.getItem('theme') || 'dark';
  html.setAttribute('data-theme', savedTheme);

  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      html.setAttribute('data-theme', next);
      localStorage.setItem('theme', next);
    });
  }

  // 2. Mobile burger navigation
  if (burgerBtn && navLinks) {
    burgerBtn.addEventListener('click', function () {
      navLinks.classList.toggle('open');
    });
  }

  // 3. Display server flash message if present
  const serverFlash = document.getElementById('server-flash');
  if (serverFlash) {
    showToast(serverFlash.dataset.message, serverFlash.dataset.type);
  }

  // 4. AJAX: Add to Cart buttons
  function bindAddToCartButtons() {
    const buttons = document.querySelectorAll('.js-add-cart');
    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const productId = btn.getAttribute('data-id');
        addToCartAjax(productId, 1);
      });
    });
  }
  bindAddToCartButtons();

  const detailsCartBtn = document.querySelector('.js-add-cart-details');
  if (detailsCartBtn) {
    detailsCartBtn.addEventListener('click', function () {
      const productId = detailsCartBtn.getAttribute('data-id');
      const qtyInput = document.getElementById('detailsQty');
      const qty = qtyInput ? parseInt(qtyInput.value, 10) || 1 : 1;
      addToCartAjax(productId, qty);
    });
  }

  function addToCartAjax(productId, quantity) {
    const loadingToast = showToast('Adding to cart...', 'loading');
    fetch('api/ajax_cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'add', product_id: productId, quantity: quantity })
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (loadingToast) loadingToast.remove();
        if (data.success) {
          const cartCountEl = document.getElementById('cartCount');
          if (cartCountEl) cartCountEl.textContent = data.cart_count;
          showToast(data.message, 'success');
        } else {
          showToast(data.message || 'Could not add item', 'error');
        }
      })
      .catch(function () {
        if (loadingToast) loadingToast.remove();
        showToast('Network error occurred', 'error');
      });
  }

  // 5. AJAX: Live search, filtering, and sorting on Catalog page
  const filterForm = document.getElementById('filterForm');
  const searchInput = document.getElementById('searchInput');
  const categoryFilter = document.getElementById('categoryFilter');
  const priceFilter = document.getElementById('priceFilter');
  const sortSelect = document.getElementById('sortSelect');
  const resetBtn = document.getElementById('resetBtn');
  const productGrid = document.getElementById('productGrid');
  const resultCount = document.getElementById('resultCount');
  const emptyMsg = document.getElementById('emptyMsg');

  function fetchCatalogProducts() {
    if (!productGrid) return;

    const params = new URLSearchParams({
      search: searchInput ? searchInput.value.trim() : '',
      category: categoryFilter ? categoryFilter.value : 'all',
      price: priceFilter ? priceFilter.value : 'all',
      sort: sortSelect ? sortSelect.value : 'default'
    });

    fetch('api/ajax_search_filter.php?' + params.toString())
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (!data.success) return;

        productGrid.innerHTML = '';
        if (resultCount) resultCount.textContent = 'Showing ' + data.count + ' products';

        if (data.products.length === 0) {
          if (emptyMsg) emptyMsg.style.display = 'block';
          return;
        }
        if (emptyMsg) emptyMsg.style.display = 'none';

        data.products.forEach(function (p) {
          const card = document.createElement('article');
          card.className = 'glass product-card';
          card.innerHTML =
            '<div class="product-img"><img src="' + escapeHtml(p.image) + '" alt="' + escapeHtml(p.name) + '"></div>' +
            '<div class="product-body">' +
              '<span class="tag">' + escapeHtml(p.category_name) + '</span>' +
              '<h3>' + escapeHtml(p.name) + '</h3>' +
              '<div class="stars">★ ' + escapeHtml(p.avg_rating) + '</div>' +
              '<div class="price">$' + parseFloat(p.price).toFixed(2) + '</div>' +
              '<div class="actions">' +
                '<a href="details.php?id=' + encodeURIComponent(p.id) + '" class="btn btn-sm">View Details</a>' +
                '<button type="button" class="btn btn-outline btn-sm js-add-cart" data-id="' + encodeURIComponent(p.id) + '">+ Add to Cart</button>' +
              '</div>' +
            '</div>';
          productGrid.appendChild(card);
        });

        bindAddToCartButtons();
      });
  }

  if (filterForm) {
    filterForm.addEventListener('submit', function (e) { e.preventDefault(); });
    if (searchInput) searchInput.addEventListener('input', fetchCatalogProducts);
    if (categoryFilter) categoryFilter.addEventListener('change', fetchCatalogProducts);
    if (priceFilter) priceFilter.addEventListener('change', fetchCatalogProducts);
    if (sortSelect) sortSelect.addEventListener('change', fetchCatalogProducts);

    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        if (searchInput) searchInput.value = '';
        if (categoryFilter) categoryFilter.value = 'all';
        if (priceFilter) priceFilter.value = 'all';
        if (sortSelect) sortSelect.value = 'default';
        fetchCatalogProducts();
      });
    }
  }

  // 6. Checkout page: AJAX quantity update, remove item, and delivery fee calculation
  const deliverySelect = document.getElementById('deliveryMethod');
  const paymentSelect = document.getElementById('paymentMethod');
  const cardGroup = document.getElementById('cardGroup');
  const subtotalEl = document.getElementById('subtotalVal');
  const deliveryEl = document.getElementById('deliveryVal');
  const totalEl = document.getElementById('totalVal');

  function updateCheckoutSummary(newSubtotal) {
    if (!subtotalEl) return;
    const sub = (typeof newSubtotal === 'number') ? newSubtotal : parseFloat(subtotalEl.dataset.subtotal || '0');
    subtotalEl.dataset.subtotal = sub;
    subtotalEl.textContent = '$' + sub.toFixed(2);

    const fee = (deliverySelect && deliverySelect.value === 'pickup') ? 0 : (sub > 0 ? 5 : 0);
    if (deliveryEl) deliveryEl.textContent = '$' + fee.toFixed(2);
    if (totalEl) totalEl.textContent = '$' + (sub + fee).toFixed(2);
  }

  if (deliverySelect) {
    deliverySelect.addEventListener('change', function () { updateCheckoutSummary(); });
  }
  if (paymentSelect && cardGroup) {
    function toggleCardInput() {
      cardGroup.style.display = paymentSelect.value === 'card' ? 'block' : 'none';
    }
    toggleCardInput();
    paymentSelect.addEventListener('change', toggleCardInput);
  }

  document.querySelectorAll('.js-cart-qty').forEach(function (input) {
    input.addEventListener('change', function () {
      const productId = input.getAttribute('data-id');
      const qty = Math.max(1, parseInt(input.value, 10) || 1);
      fetch('api/ajax_cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'update', product_id: productId, quantity: qty })
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (data.success) {
            const cartCountEl = document.getElementById('cartCount');
            if (cartCountEl) cartCountEl.textContent = data.cart_count;
            updateCheckoutSummary(data.subtotal);
            showToast(data.message, 'success');
          }
        });
    });
  });

  document.querySelectorAll('.js-cart-remove').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const productId = btn.getAttribute('data-id');
      fetch('api/ajax_cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'remove', product_id: productId })
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (data.success) {
            const row = btn.closest('.cart-item-row');
            if (row) row.remove();
            const cartCountEl = document.getElementById('cartCount');
            if (cartCountEl) cartCountEl.textContent = data.cart_count;
            updateCheckoutSummary(data.subtotal);
            showToast(data.message, 'success');
          }
        });
    });
  });

  // 7. Admin Panel: Tab switching, delete confirmation, and live AJAX order status update
  document.querySelectorAll('.side-menu a[data-panel]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      e.preventDefault();
      const target = link.getAttribute('data-panel');
      document.querySelectorAll('.side-menu a').forEach(function (a) { a.classList.remove('active'); });
      document.querySelectorAll('.panel').forEach(function (p) { p.classList.remove('active'); });
      link.classList.add('active');
      const panelEl = document.getElementById('panel-' + target);
      if (panelEl) panelEl.classList.add('active');
    });
  });

  document.querySelectorAll('.js-confirm-delete').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!confirm('Are you sure you want to delete this product from the database?')) {
        e.preventDefault();
      }
    });
  });

  document.querySelectorAll('.js-order-status').forEach(function (select) {
    select.addEventListener('change', function () {
      const orderId = select.getAttribute('data-order-id');
      const newStatus = select.value;
      const loading = showToast('Updating order status...', 'loading');

      fetch('api/ajax_order_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ order_id: orderId, status: newStatus })
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (loading) loading.remove();
          if (data.success) {
            showToast(data.message, 'success');
            if (newStatus === 'cancelled') select.disabled = true;
          } else {
            showToast(data.message || 'Failed to update status', 'error');
          }
        });
    });
  });
});