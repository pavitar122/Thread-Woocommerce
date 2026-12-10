# Thread-Woocommerce

A custom WordPress theme (**Thread Elementor**) for the Thread clothing store, built on **WooCommerce** (shop) and **Elementor** (page builder).

The full step-by-step build guide is in [docs/Thread-Website-Build-Guide.pdf](docs/Thread-Website-Build-Guide.pdf).

## Requirements

- WordPress
- WooCommerce
- Elementor
- Ultimate Addons – Header & Footer Builder (optional, for an Elementor-built header/footer)

## Installation

1. Copy this folder to `wp-content/themes/thread-elementor`.
2. In WordPress go to **Appearance → Themes** and activate **Thread Elementor**.
3. Install and activate WooCommerce and Elementor.

## How the code works

### 1. `functions.php` (the starting point)

WordPress loads this file first. It:

- **Turns on theme features:** page titles, featured images, WooCommerce support (gallery zoom, lightbox, slider) and two menus (Primary, Footer).
- **Supports an Elementor header/footer** through the Header & Footer Builder plugin. If none is set, `header.php` and `footer.php` show the theme's built-in versions.
- **Loads the files in `inc/`:** `cart.php` and `account.php` (only when WooCommerce is active) and `home.php`.
- **Adds the CSS and JS files.** They are versioned with `THREAD_ASSET_VERSION`; raise this number after editing CSS or JS so browsers load the new files.
- **Shop settings:**
  - 3 products per row, 12 per page, 4 "You may also like" products.
  - The button says "Choose size" on products that come in sizes.
  - `thread_discount_percent()` works out the biggest discount for the "−X%" label.
  - `thread_colour_hex()` turns colour names into swatch dots in the colour filter.
  - `?on_sale=1` and `?in_stock=1` in the shop URL filter the product list.
- **Headings** above the bag and checkout pages ("Your bag.", "One last step.").

### 2. Page templates

| File | Page |
|---|---|
| `front-page.php` | Home page. Uses the Elementor design if the page is built in Elementor; otherwise the theme's own hero and product grid. |
| `page.php`, `single.php` | Normal pages and blog posts (Elementor design when there is one). |
| `archive-product.php` | Shop page: category buttons, filter sidebar, product grid. |
| `single-product.php` | Single product page. |
| `woocommerce/content-product.php` | One product card in the grid. |
| `woocommerce/cart/*`, `woocommerce/myaccount/*` | Custom designs for WooCommerce's bag and My Account pages. |

WooCommerce checks the theme's `woocommerce/` folder first and uses those files instead of its own, so its pages can be changed without editing the plugin.

### 3. Bag and checkout: `inc/cart.php` + `assets/js/cart.js`

- **Free delivery progress bar:** limit set by `THREAD_FREE_SHIP = 1999`. Shows "You are ₹X away from free delivery" with a filling bar.
- **Header bag icon:** the `[thread_cart_icon]` shortcode (place it in Elementor) shows the item count.
- **Slide-out mini bag:** printed on every page except checkout; `cart.js` opens and closes it.
- **Live updates:**
  - WooCommerce "fragments" refresh the bag count and mini bag after adding a product, without reloading the page.
  - The custom `?wc-ajax=thread_cart_qty` endpoint handles + / − and remove in the mini bag.
- **Suggestions under the bag:** cross-sells first, then featured products not already in the bag.
- **Delivery:** the paid standard rate is hidden when free delivery applies; rates show as "Free" or "₹199".

### 4. My Account: `inc/account.php`

- Custom menu items with icons.
- Customer initials or photo, and first name.
- Coloured order status labels and small product pictures on orders.
- Friendlier text on the forgot-password and address screens.

### 5. Home page animations: `inc/home.php` + `assets/js/home.js`

- In Elementor, sections get CSS classes (**Advanced → CSS Classes**) such as:
  - `th-reveal` – fade up on scroll
  - `th-stagger` – children appear one after another
  - `th-split` – headline words appear one by one
- `home.js` finds these classes and runs the scroll animations, scrolling text strip, product row controls and gallery motion.
- **Safety measures:**
  - No animations for visitors who prefer reduced motion.
  - No animations inside the Elementor editor.
  - If the script fails, all content is shown after 3.5 seconds.
- The hero photo is loaded first so the home page appears faster.

### 6. Other JavaScript

- `assets/js/thread-interactions.js` – header shadow on scroll, back-to-top button, hero slideshow.
- `assets/js/shop.js` – filter panel on phones and tablets, size buttons, wishlist hearts (visual only; saved items are not stored).

### 7. Styles

- `style.css` – main theme styles. The "design tokens" at the top (e.g. `--thread-ink`) are the shared colours and spacing.
- `assets/css/` – one file per area: `shop.css`, `cart.css`, `account.css`, `home.css`.

## Folder structure

```
thread-elementor/
├── functions.php          # Theme setup, assets, shop settings
├── style.css              # Main styles + theme header
├── header.php / footer.php
├── front-page.php, home.php, page.php, single.php, index.php, archive.php
├── archive-product.php    # Shop page
├── single-product.php     # Product page
├── inc/
│   ├── cart.php           # Mini bag, free delivery bar, delivery rates
│   ├── account.php        # My Account customisations
│   └── home.php           # Home page animation setup
├── woocommerce/           # WooCommerce template overrides
├── assets/
│   ├── css/               # shop, cart, account, home styles
│   ├── js/                # interactions, shop, cart, home scripts
│   └── images/
└── docs/
    └── Thread-Website-Build-Guide.pdf
```
