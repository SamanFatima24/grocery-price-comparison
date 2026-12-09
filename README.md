# Grocery Price Comparison System

A web-based platform for comparing grocery prices across multiple stores in Pakistan.
Customers search a product, see every store's price side by side with the **lowest price highlighted**,
build **shopping lists** and see their **estimated total and remaining budget**.
Store owners maintain their own prices, administrators manage everything, and prices from
online supermarkets are collected automatically by **web scraping**.

Built with **Laravel 13 (PHP 8.3+)**, **MySQL 8.4**, **Bootstrap 5**, HTML, CSS and JavaScript,
as described in the project proposal (Software Engineering, SMIU).

---

## Features (mapped to the proposal)

| Proposal feature | Where it is |
|---|---|
| User registration and login | `/register`, `/login`; roles *customer*, *store owner*, *administrator*; profile and password change at `/profile` |
| Product search | Search bar on every page; `/products` filters by name, category, store, "sold by 2+ stores", and sorts by price |
| Price comparison | Product page (`/products/{id}`): every store's price sorted lowest → highest, with the difference from the cheapest |
| Lowest price finder | Cheapest available listing is highlighted with a **Lowest price** badge; product cards show "save Rs. X" |
| Shopping list | `/lists`: create lists, add products (with quantity) from any product page, update quantities, remove items |
| Budget calculator | Each list shows the estimated total (cheapest store per item), the budget, the remaining/over-budget amount, and the total if you buy everything at one store |
| Store management | Store owner module at `/owner`: store details, add products (existing or new), update prices and availability |
| Admin dashboard | `/admin`: users, stores (with scraper settings), categories, products (with *merge duplicates*), price reports, scraping runs |
| Price update date | Every price shows the date it was last updated or checked |
| **Web scraping (change to the proposal)** | `php artisan prices:scrape`: collects prices from store websites (see below) |
| Price reports | Customers report a wrong price (flag button); the admin resolves it and can correct the price |

---

## Requirements

- PHP **8.3 or newer** with the `pdo_mysql`, `mbstring`, `dom`, `curl` and `intl` extensions
- Composer 2
- MySQL 8.x (8.4 recommended), or MariaDB 10.6+
- Internet access only for scraping (the site itself, including Bootstrap, works offline)

On Windows the easiest option is **Laragon** or **XAMPP** (PHP 8.3+). On Linux/macOS use your package manager.

## Installation

```bash
git clone <your-repository-url> grocery-price-comparison
cd grocery-price-comparison
composer install
cp .env.example .env          # on Windows: copy .env.example .env
php artisan key:generate
```

Create an empty MySQL database (e.g. in phpMyAdmin) called `grocery_compare`, then check
the `DB_*` lines in `.env` (XAMPP defaults: user `root`, empty password):

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=grocery_compare
DB_USERNAME=root
DB_PASSWORD=
```

Create the tables and load the starting data (takes about a minute, because it imports ~8,000 real prices):

```bash
php artisan migrate --seed
```

Start the website:

```bash
php artisan serve
```

Open <http://localhost:8000>.

### Demo accounts

All passwords are `password` (change them before putting the site online).

| Role | Email |
|---|---|
| Administrator | `admin@grocery.test` |
| Store owner (owns *Demo Mart*) | `owner@grocery.test` |
| Customer | `customer@grocery.test` |

### What the seeders load

- **14 categories** (Rice, Flour & Atta, Cooking Oil & Ghee, Sugar & Salt, Pulses, Spices, Tea & Coffee, Milk & Dairy, …).
- **Al-Fatah** and **Naheed Supermarket**, configured for scraping.
- `database/data/price_snapshot.json`: **real prices scraped from alfatah.pk on 9 Dec 2026**, so the site has data
  straight after installation. Each price keeps its real scrape date. Run the scraper to get today's prices.
- **Demo Mart**: a store owned by the demo store owner, with **illustrative** prices (clearly labelled on the site),
  so the store-owner module and the comparison can be demonstrated.

---

## Web scraping

Prices are collected automatically from the stores' own websites.

```bash
php artisan prices:scrape                 # every store that has a scraper
php artisan prices:scrape al-fatah        # one store (id or slug)
php artisan prices:scrape naheed --limit=50   # quick test: stop after 50 products
```

What happens in a run (`app/Services/ScrapeService.php`):

1. The store's **scraper driver** downloads its category pages (`app/Scrapers`).
2. Each scraped item is matched to an existing product, so the same item from different stores ends up on one
   comparison page (`app/Services/ProductMatcher.php`), or a new product is created.
3. The store's price, availability, product link and **update date** are saved in `store_products`.
4. Products that the store no longer shows are marked *not available* (only after a complete, successful run).
5. A summary and log are stored in `scrape_runs` and shown in **Admin → Scraping**.

The admin can also press **Scrape now** in the admin panel. That runs in the background, so keep a queue worker running:

```bash
php artisan queue:work
```

To refresh prices **automatically every night at 03:00**, keep the scheduler running (or add the usual cron entry
`* * * * * php /path/to/artisan schedule:run`):

```bash
php artisan schedule:work
```

### Scraper drivers

| Driver | Works for | How it reads prices |
|---|---|---|
| `shopify` | Shopify shops, e.g. **Al-Fatah** (alfatah.pk) | The public `/collections/<handle>/products.json` feed (or the whole `/products.json` catalogue, filtered by tags) |
| `magento` | Magento 2 shops, e.g. **Naheed** (naheed.pk) | Parses the product cards (name, price, image, link, SKU) in category listing pages, page by page |

Each store's settings are JSON in `stores.scraper_config`, editable in **Admin → Stores → Edit**. Examples:

```json
{ "base_url": "https://alfatah.pk", "max_pages": 10,
  "collections": { "Rice": ["rice-price-in-pakistan"], "Cooking Oil & Ghee": ["oil-ghee"] } }
```

```json
{ "base_url": "https://www.naheed.pk", "max_pages": 10,
  "categories": { "Rice": ["groceries-pets/baking-cooking/rice"] } }
```

The keys (`"Rice"`, …) are this site's category names; new names create new categories automatically.
**To add another store** that runs on Shopify or Magento, add it in Admin → Stores with the matching driver and its
category/collection paths. For a different platform, write a class implementing `App\Scrapers\Contracts\Scraper`
and register it in `config/scraper.php`.

### Scraping responsibly

The scraper is deliberately polite (`config/scraper.php`, overridable in `.env`):

- identifies itself with an honest User-Agent (`SCRAPER_USER_AGENT`),
- waits 2 seconds between requests (`SCRAPER_DELAY_MS`),
- reads and obeys each site's **robots.txt**, and only reads public category pages,
- retries temporary errors and **stops** when a site refuses access (HTTP 401/403), keeping the old prices.

Check each store's terms of use before scraping it, and keep the delay generous.

### Product matching and fixing mistakes

Stores name products differently ("GUARD SUPREME BASMATI RICE 5KG" vs "Guard Supreme Basmati Rice, Extra Long Grain, 5 KG").
The matcher normalises names (case, punctuation, word order, kg/g/L/ml/pack sizes) and treats two items as the same
product only if **the pack size is identical**, **the brand is the same**, and **every word of the shorter name appears
in the longer one**. That rules out wrong matches like *Guard Ultimate* vs *Guard Supreme*.

When it misses a match, an administrator opens the product in **Admin → Products → Edit** and uses **Merge a duplicate**.
Merges are remembered: future scrapes recognise the listing by the store's own product id.

---

## Running the tests

```bash
php artisan test
```

66 tests (unit, integration and feature) cover the name normaliser, product matching, robots.txt rules, both scrapers
(against real pages saved from the stores' websites in `tests/Fixtures`), scrape runs (price changes, unavailable items,
blocked sites), authentication and roles, price comparison and the lowest price, shopping lists and budget calculation,
the store-owner module, admin functions and authorisation. The tests use an in-memory SQLite database. To run them on MySQL:

```bash
DB_CONNECTION=mysql DB_DATABASE=grocery_compare_test php artisan test
```

---

## Project structure

```
app/
  Console/Commands/      prices:scrape, prices:snapshot
  Http/Controllers/      public pages, Auth/, Owner/ (store owner), Admin/
  Http/Middleware/       EnsureRole (role:admin …), EnsureUserIsActive
  Jobs/ScrapeStoreJob    background scraping from the admin panel
  Models/                User, Store, Category, Product, StoreProduct, ShoppingList(Item), PriceReport, ScrapeRun
  Scrapers/              HttpFetcher (polite HTTP + robots.txt), ShopifyScraper, MagentoCategoryScraper
  Services/              ScrapeService, ProductMatcher, ProductNameNormalizer, ShoppingListCalculator
config/scraper.php       scraping settings and drivers
database/migrations/     tables from the proposal (+ scrape_runs)
database/seeders/        users, categories, stores, price snapshot, demo store
resources/views/         Blade templates (Bootstrap 5)
public/css, public/js    custom styles and scripts; public/vendor = Bootstrap & icons (offline)
routes/web.php           all routes; routes/console.php = nightly scrape schedule
tests/                   Unit and Feature tests
```

## Database

| Table | Main fields |
|---|---|
| users | id, name, email, password (hashed), role, phone, is_active |
| stores | id, owner_id, store_name, slug, address, contact, website, is_active, scraper, scraper_config, last_scraped_at |
| categories | id, category_name, slug, icon |
| products | id, category_id, product_name, brand, unit, size_value, size_unit, match_key, image_url |
| store_products | id, store_id, product_id, price, availability, source, source_name, source_url, external_id, updated_at |
| shopping_lists | id, user_id, list_name, budget |
| shopping_list_items | id, list_id, product_id, quantity |
| price_reports | id, user_id, store_product_id, description, reported_price, status, admin_note |
| scrape_runs | id, store_id, status, items_found, products_created, prices_changed, marked_unavailable, log |

`store_products` links products and stores (many-to-many) and stores each store's price; its `updated_at` is the
**price update date** shown to customers.

## Known limitations

- Store websites change their layout over time; if a scraper stops finding products, update its configuration
  (category paths / collection handles) or the parser.
- Some sites block automated requests. Naheed's server rejected requests from our test environment, while
  Al-Fatah allowed them. The scraper reports this in the run log and keeps the previous prices. Try again later,
  from another network, or ask the store for permission.
- Product matching is automatic and conservative. Some identical products may appear twice until an admin merges them.
- Prices shown are online prices; in-store prices can differ. Customers can report differences.
