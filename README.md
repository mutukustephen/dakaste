Dakaste Autoparts

A vehicle and machinery parts storefront with product search, customer accounts, cart and checkout, order tracking, and an admin portal for managing products, orders, users, and store settings.

Team

This project is a collaboration of six members.

Screenshots

| Storefront | Product catalog |
| --- | --- |
| ![Storefront homepage](docs/screenshots/home.png) | ![Product catalog](docs/screenshots/catalog.png) |

| Checkout | Admin sign-in |
| --- | --- |
| ![Cart and checkout](docs/screenshots/checkout.png) | ![Admin sign-in](docs/screenshots/admin-login.png) |

Workflow screenshots use a temporary demo order. No payment was processed, and the test records were removed after capture.

| Cart contents | Payment |
| --- | --- |
| ![Items in the cart](docs/screenshots/cart-items.png) | ![Checkout payment method](docs/screenshots/payment.png) |

| Order review | Order placed |
| --- | --- |
| ![Order review](docs/screenshots/order-review.png) | ![Order confirmation](docs/screenshots/order-confirmation.png) |

| Order tracking | Receipt |
| --- | --- |
| ![Order tracking timeline](docs/screenshots/order-tracking.png) | ![Order receipt](docs/screenshots/receipt.png) |

Requirements

- PHP 8.0 or newer with PDO MySQL (`pdo_mysql`)
- MySQL or MariaDB
- Node.js for the JavaScript tests

Local setup

1. Configure database access using `SPEEDPARTS_DB_HOST`, `SPEEDPARTS_DB_NAME`, `SPEEDPARTS_DB_USER`, and `SPEEDPARTS_DB_PASS`, or create `~/.config/speedparts/database.php` that returns an array with `host`, `name`, `user`, and `pass`. Keep credentials out of source control.
2. Create the database and base tables by importing `database/schema.sql`. Use a MySQL account with permission to create the database and tables:

   ```sh
   mysql -u root -p < database/schema.sql
   ```

3. Apply the enhancements migration, which creates the promo, store settings, and audit tables used by the admin portal:

   ```sh
   mysql -u root -p < database/migrate_enhancements.sql
   ```

4. Start the customer storefront:

   ```sh
   php -S 127.0.0.1:8000 customer-router.php
   ```

   Open `http://127.0.0.1:8000`.

5. In a separate terminal, start the admin portal:

   ```sh
   php -S 127.0.0.1:8001 -t .
   ```

   Create the first owner account with `php database/create_owner.php`, then open `http://127.0.0.1:8001/admin/index.html`.

The customer and admin commands use separate, valid local ports: 8000 and 8001. Both ports must be free; if either is occupied, choose another port and use it in the matching URL. The customer router intentionally blocks the admin path.

For an existing/legacy database, review the applicable upgrade scripts in `database/` before running them.

Tests

Run from the project root:

```sh
node tests/cart-safety.test.js
node tests/checkout-delivery.test.js
node tests/order-confirmation.test.js
php tests/product-flags.test.php
```
