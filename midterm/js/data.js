// data.js — тауарлар (16 дана), себет және DOM көмекші функциялары. Барлық беттерге ортақ.
// Сурет жолдары: images/products/product-1.jpg ... product-16.jpg

const defaultProducts = [
  { id: 1, name: 'Custom Mechanical Keyboard', category: 'Гаджеттер', price: 89, rating: 5, stock: 12, image: 'images/products/product-1.jpg', description: 'Қолдан жиналған 75% механикалық пернетақта.', features: ['Hot-swap қосқыштар', 'RGB жарық', 'Bluetooth және USB-C'] },
  { id: 2, name: 'Handmade Soy Candle Set', category: 'Хендмейд', price: 24, rating: 4, stock: 30, image: 'images/products/product-2.jpg', description: 'Соя балауызынан жасалған хош иісті 3 шам.', features: ['Табиғи құрам', '40 сағат жанады', 'Сыйлық қорапта'] },
  { id: 3, name: 'Neon Streetwear Hoodie', category: 'Инди-брендтер', price: 55, rating: 5, stock: 20, image: 'images/products/product-3.jpg', description: 'Жергілікті дизайнердің лимиттелген худиі.', features: ['100% мақта', 'Unisex өлшемдер', 'Лимиттелген топтама'] },
  { id: 4, name: 'Pixel Art Asset Pack', category: 'Цифрлық', price: 12, rating: 4, stock: 99, image: 'images/products/product-4.jpg', description: 'Инди-ойындарға арналған 500+ пиксель-арт ресурс.', features: ['PNG және PSD', 'Коммерциялық лицензия', 'Тез жүктеу'] },
  { id: 5, name: 'LED Desk Lamp Pro', category: 'Гаджеттер', price: 45, rating: 4, stock: 15, image: 'images/products/product-5.jpg', description: 'Сенсорлы басқаруы бар үстел шамы.', features: ['3 түсті режим', 'Сымсыз зарядтау', 'Көз шаршамайды'] },
  { id: 6, name: '3D-Printed Phone Stand', category: 'Гаджеттер', price: 15, rating: 4, stock: 40, image: 'images/products/product-6.jpg', description: '3D принтерде басылған телефон тірегі.', features: ['Мығым пластик', 'Реттелетін бұрыш', 'Жеңіл'] },
  { id: 7, name: '3D Icon Pack Neon', category: 'Цифрлық', price: 18, rating: 5, stock: 99, image: 'images/products/product-7.jpg', description: 'UI дизайнға арналған 200 неон 3D иконка.', features: ['Figma файлы', 'PNG және SVG', 'Тегін жаңартулар'] },
  { id: 8, name: 'Handwoven Wool Scarf', category: 'Хендмейд', price: 38, rating: 5, stock: 10, image: 'images/products/product-8.jpg', description: 'Қолмен тоқылған жүн шарф.', features: ['Таза жүн', 'Қолдан тоқылған', 'Жылы әрі жұмсақ'] },
  { id: 9, name: 'Ceramic Mug Set', category: 'Хендмейд', price: 32, rating: 4, stock: 18, image: 'images/products/product-9.jpg', description: 'Қолдан боялған керамикалық 2 кесе.', features: ['Ыдыс жуғышқа жарайды', 'Бірегей өрнек', '350 мл'] },
  { id: 10, name: 'Leather Card Holder', category: 'Хендмейд', price: 27, rating: 4, stock: 25, image: 'images/products/product-10.jpg', description: 'Табиғи былғарыдан тігілген картхолдер.', features: ['Табиғи былғары', '6 карта орны', 'Қолмен тігілген'] },
  { id: 11, name: 'Indie Canvas Tote Bag', category: 'Инди-брендтер', price: 19, rating: 3, stock: 50, image: 'images/products/product-11.jpg', description: 'Принтті мақта сөмке.', features: ['Мығым мата', 'Ішкі қалта', 'Экологиялық'] },
  { id: 12, name: 'Retro Snapback Cap', category: 'Инди-брендтер', price: 22, rating: 4, stock: 35, image: 'images/products/product-12.jpg', description: 'Ретро стильдегі кепка.', features: ['Реттелетін өлшем', 'Кестелі логотип', 'Жеңіл мата'] },
  { id: 13, name: 'Neon UI Kit', category: 'Цифрлық', price: 35, rating: 5, stock: 99, image: 'images/products/product-13.jpg', description: 'Веб және мобильді дизайнға арналған UI-кит.', features: ['120 компонент', 'Dark/Light режим', 'Figma және Sketch'] },
  { id: 14, name: 'Lo-fi Music Pack', category: 'Цифрлық', price: 9, rating: 4, stock: 99, image: 'images/products/product-14.jpg', description: 'Контентке арналған авторлық құқықсыз lo-fi.', features: ['30 трек', 'WAV және MP3', 'Лицензия кіреді'] },
  { id: 15, name: 'Custom Gaming Headset', category: 'Гаджеттер', price: 199, rating: 5, stock: 5, image: 'images/products/product-15.jpg', description: 'Жеке дизайнмен жасалған ойын гарнитурасы.', features: ['7.1 дыбыс', 'Шуды басу микрофоны', '2 жыл кепілдік'] },
  { id: 16, name: 'Limited Edition Sneakers', category: 'Инди-брендтер', price: 120, rating: 5, stock: 8, image: 'images/products/product-16.jpg', description: 'Инди-бренд шығарған лимиттелген кроссовка.', features: ['Қолмен боялған', 'Нөмірленген партия', 'Ыңғайлы табан'] }
];

// ---------- Тауарлар (localStorage-та сақталады, админ өзгерте алады) ----------
function getProducts() {
  const saved = localStorage.getItem('products');
  if (saved) return JSON.parse(saved);
  localStorage.setItem('products', JSON.stringify(defaultProducts));
  return defaultProducts.slice();
}
function saveProducts(list) { localStorage.setItem('products', JSON.stringify(list)); }
function getProductById(id) { return getProducts().find(function (p) { return p.id === id; }); }

// ---------- Себет: [{id, qty}] ----------
function getCart() { return JSON.parse(localStorage.getItem('cart') || '[]'); }
function saveCart(cart) { localStorage.setItem('cart', JSON.stringify(cart)); updateCartBadge(); }

function addToCart(id, qty) {
  const cart = getCart();
  const product = getProductById(id);
  const item = cart.find(function (i) { return i.id === id; });
  const inCart = item ? item.qty : 0;
  // Қорда бар болғаннан артық қосуға болмайды
  if (inCart + qty > product.stock) {
    showToast('Қорда тек ' + product.stock + ' дана бар', 'error');
    return false;
  }
  if (item) { item.qty += qty; } else { cart.push({ id: id, qty: qty }); }
  saveCart(cart);
  return true;
}

// Навбардағы себет санын бет жаңартпай өзгерту
function updateCartBadge() {
  const badge = document.getElementById('cartCount');
  if (badge) badge.textContent = getCart().reduce(function (sum, i) { return sum + i.qty; }, 0);
}

// ---------- DOM көмекшілері ----------
function el(tag, className, text) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text !== undefined) node.textContent = text; // textContent — XSS-тен қорғайды
  return node;
}
function stars(rating) {
  const r = Math.max(0, Math.min(5, Math.round(rating)));
  return '★'.repeat(r) + '☆'.repeat(5 - r);
}
