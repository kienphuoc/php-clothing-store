# Clothing Store

A PHP and MySQL storefront for browsing apparel, choosing a size, managing a cart and tracking orders. A separate dashboard lets staff review sales and low stock.

**Academic project · PHP, PDO, MySQL, Bootstrap, JavaScript**

## How the cart handles sizes

A shirt in size M and the same shirt in size L need separate cart lines. [Cart.php](classes/Cart.php) uses a product ID and size as the session key. Before adding another line it sums the quantities across sizes and compares the result with the product’s available stock.

## Explore the source

- [Product catalog](classes/Product.php) — category filters, keyword searches and pagination.
- [AJAX cart](add_to_cart_ajax.php) — add items from a product page.
- [Checkout](thanhtoan.php) — save an invoice and line items in a PDO transaction.
- [Product reviews](classes/Review.php) — ratings and comments linked to customers and products.
- [Admin dashboard](admin/dashboard.php) — revenue from completed orders, order status and items with fewer than five units remaining.

## Local setup

1. Enable PDO MySQL in PHP 8 and create an empty MySQL 8 database named `clothingshop`.
2. Import [schema.sql](database/schema.sql) and then [compatibility.sql](database/compatibility.sql) once. The first file contains the seven original tables. The second is a proposed extension inferred from PHP queries for sizes, stock, reviews and order details. It has not been verified against the original running site.
3. Set `DB_HOST`, `DB_USER`, `DB_PASSWORD` and `DB_NAME` for the local PHP process. Alternatively, create a private `config/database.local.php` that returns the same array keys as [database.php](config/database.php).
4. Run `php -S localhost:8000` from the repository root and open `http://localhost:8000/`.
5. Add demo categories, manufacturers and products locally. The public copy omits real accounts, uploaded images and the bank QR code.

The invoice workflow uses `hoadon` and `ct_hoadon`. A separate confirmation page references `donhang` and `chitietdonhang`. The two paths still need end-to-end validation.
