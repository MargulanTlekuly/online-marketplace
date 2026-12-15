USE neocraft_market;

-- Q1. Multi-table JOIN (4 tables): Full order line details (who bought what, category, and line total)
SELECT o.id AS order_id, CONCAT(u.first_name, ' ', u.last_name) AS buyer,
       p.name AS product, c.name AS category,
       oi.quantity, oi.unit_price, (oi.quantity * oi.unit_price) AS line_total, o.status
FROM orders o
JOIN users u        ON u.id = o.user_id
JOIN order_items oi ON oi.order_id = o.id
JOIN products p     ON p.id = oi.product_id
JOIN categories c   ON c.id = p.category_id
ORDER BY o.created_at DESC, o.id;

-- Q2. LEFT JOIN: Products that do not have any customer reviews yet
SELECT p.id, p.name, p.price, p.stock
FROM products p
LEFT JOIN reviews r ON r.product_id = p.id
WHERE r.id IS NULL
ORDER BY p.price DESC;

-- Q3. LEFT JOIN + Aggregation: All users with their order count and total amount spent (including 0)
SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.role,
       COUNT(DISTINCT o.id) AS orders_count,
       COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS total_spent
FROM users u
LEFT JOIN orders o       ON o.user_id = u.id AND o.status <> 'cancelled'
LEFT JOIN order_items oi ON oi.order_id = o.id
GROUP BY u.id, u.first_name, u.last_name, u.role
ORDER BY total_spent DESC;

-- Q4. GROUP BY + SUM + COUNT: Total revenue and units sold per category (excluding cancelled orders)
SELECT c.name AS category,
       COUNT(DISTINCT o.id)             AS orders_count,
       SUM(oi.quantity)                 AS units_sold,
       SUM(oi.quantity * oi.unit_price) AS revenue
FROM categories c
JOIN products p     ON p.category_id = c.id
JOIN order_items oi ON oi.product_id = p.id
JOIN orders o       ON o.id = oi.order_id
WHERE o.status <> 'cancelled'
GROUP BY c.id, c.name
ORDER BY revenue DESC;

-- Q5. GROUP BY + HAVING + AVG: Top-rated products with average rating >= 4.0 and at least 2 reviews
SELECT p.id, p.name, ROUND(AVG(r.rating), 2) AS avg_rating, COUNT(r.id) AS reviews_count
FROM products p
JOIN reviews r ON r.product_id = p.id
GROUP BY p.id, p.name
HAVING AVG(r.rating) >= 4 AND COUNT(r.id) >= 2
ORDER BY avg_rating DESC, reviews_count DESC;

-- Q6. Scalar Subquery: Products priced above the overall marketplace average price
SELECT id, name, price,
       ROUND(price - (SELECT AVG(price) FROM products), 2) AS above_average_by
FROM products
WHERE price > (SELECT AVG(price) FROM products)
ORDER BY price DESC;

-- Q7. Correlated Subquery (NOT EXISTS): Wishlist items that the user has not purchased yet
SELECT CONCAT(u.first_name, ' ', u.last_name) AS buyer, p.name AS wished_product, p.price
FROM wishlist w
JOIN users u    ON u.id = w.user_id
JOIN products p ON p.id = w.product_id
WHERE NOT EXISTS (
  SELECT 1 FROM orders o
  JOIN order_items oi ON oi.order_id = o.id
  WHERE o.user_id = w.user_id AND oi.product_id = w.product_id AND o.status <> 'cancelled'
)
ORDER BY buyer, p.price DESC;

-- Q8. MAX + Correlated Subquery: The most expensive product in each category
SELECT c.name AS category, p.name AS most_expensive_product, p.price
FROM products p
JOIN categories c ON c.id = p.category_id
WHERE p.price = (SELECT MAX(p2.price) FROM products p2 WHERE p2.category_id = p.category_id)
ORDER BY p.price DESC;

-- Q9. Date-based Monthly Report: Orders count, monthly revenue, average order value, and max order
SELECT DATE_FORMAT(o.created_at, '%Y-%m') AS month,
       COUNT(*)                      AS orders_count,
       SUM(o.total_amount)           AS revenue,
       ROUND(AVG(o.total_amount), 2) AS avg_order,
       MAX(o.total_amount)           AS biggest_order
FROM orders o
WHERE o.status <> 'cancelled'
GROUP BY DATE_FORMAT(o.created_at, '%Y-%m')
ORDER BY month;

-- Q10. Date-range Daily Report: Daily orders and revenue in November 2026
SELECT DATE(o.created_at) AS day, COUNT(*) AS orders_count, SUM(o.total_amount) AS revenue
FROM orders o
WHERE o.created_at BETWEEN '2026-11-01 00:00:00' AND '2026-11-30 23:59:59'
GROUP BY DATE(o.created_at)
ORDER BY day;

-- Q11. Multi-condition Filtering & Sorting: Price range, in-stock, specific categories, keyword match
SELECT p.id, p.name, c.name AS category, p.price, p.stock,
       (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating
FROM products p
JOIN categories c ON c.id = p.category_id
WHERE p.price BETWEEN 10 AND 100
  AND p.stock > 0
  AND c.name IN ('Gadgets', 'Handmade', 'Digital')
  AND (p.name LIKE '%Pack%' OR p.name LIKE '%Lamp%' OR p.description LIKE '%candle%')
ORDER BY p.price DESC, p.name ASC;

-- Q12. Seller Performance Report (5-table join + subquery + HAVING): Units sold, revenue, and avg rating
SELECT s.id, CONCAT(s.first_name, ' ', s.last_name) AS seller,
       COUNT(DISTINCT p.id)             AS products_count,
       SUM(oi.quantity)                 AS units_sold,
       SUM(oi.quantity * oi.unit_price) AS revenue,
       (SELECT ROUND(AVG(r.rating), 2) FROM reviews r JOIN products p2 ON p2.id = r.product_id
         WHERE p2.seller_id = s.id)     AS avg_rating
FROM users s
JOIN products p     ON p.seller_id = s.id
JOIN order_items oi ON oi.product_id = p.id
JOIN orders o       ON o.id = oi.order_id AND o.status <> 'cancelled'
WHERE s.role = 'seller'
GROUP BY s.id, s.first_name, s.last_name
HAVING revenue > 0
ORDER BY revenue DESC;