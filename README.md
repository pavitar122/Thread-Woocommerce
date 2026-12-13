# Thread-Woocommerce

A custom WordPress theme (**Thread Elementor**) for the Thread clothing store. **WooCommerce** runs the shop and every page is built in **Elementor** (the free version). The design is called "One thread": one red thread leaves the logo and runs down the home page past the clothes.

The original build guide is in [docs/Thread-Website-Build-Guide.pdf](docs/Thread-Website-Build-Guide.pdf). It describes the first version of the site, before this design.

## Requirements

- WordPress, WooCommerce, Elementor (free)
- Ultimate Addons – Header & Footer Builder (holds the Elementor header, footer and product page template)

## Everyday jobs

### Add a product

**Dashboard → Thread → Add a product.** Fill in the name, price, category, colour, sizes with stock, and photos, then save. The product appears by itself in the shop, its category, the filters and the search, and on the home page while "Show it on the home page" is ticked. New categories, colours and sizes can be typed into the same form.

Change or remove it later under **Thread → All products**.

### Change the logo

**Dashboard → Thread → Logo.** "Try it first" shows a logo on the site without saving it. "Use …" changes it everywhere: header, menu, footer, browser tab and phone icon.

### Change words and photos

Open a page and choose **Edit with Elementor**. The theme adds its own widgets under the name "Thread":

| Widget | What it shows |
|---|---|
| Thread: header, logo, link list | Top of the site and the footer |
| Thread: home banner | The large photo with the headline |
| Thread: washing line | Categories (automatic) or your own photos, pegged to the thread |
| Thread: product grid | Newest, on sale or chosen products |
| Thread: notes with icons | Short facts such as delivery and returns |
| Thread: journal stories | Blog posts |
| Thread: shop, Thread: product | The shop page and the product page |
| Thread: contact form | Saves each message under **Thread → Messages** and emails it |

## How the code works

`functions.php` loads the files in `inc/`, the styles and the scripts. Raise `THREAD_ASSET_VERSION` after editing CSS or JavaScript so browsers load the new files.

| File | Job |
|---|---|
| `inc/widgets.php` | The Thread widgets for Elementor |
| `inc/parts.php` | Icons, buttons, header, search and page banner |
| `inc/catalogue.php` | Colour dots, category photos and order, product photos |
| `inc/shop.php` | Shop page, filters, quick add and product page |
| `inc/add-product.php` | The "Add a product" form |
| `inc/brand.php` | The logo options and the Logo screen |
| `inc/contact.php` | The contact form |
| `inc/cart.php` | Slide-out bag, free delivery bar (`THREAD_FREE_SHIP = 1999`), checkout |
| `inc/account.php` | My account pages |
| `inc/speed.php`, `inc/page-cache.php` | Speed, see below |
| `assets/css/thread.css` | The design of the whole site; colours are at the top |
| `assets/css/cart.css`, `checkout.css`, `account.css`, `admin.css` | Bag, checkout, account and dashboard screens |
| `assets/js/thread.js` | Animation, the red thread, menu, search, filters, quick add |
| `assets/js/shop.js`, `cart.js`, `account.js`, `admin.js` | Size buttons, bag, account and the product form |
| `assets/fonts/` | The Jost font and the ₹ sign, served from the site itself |
| `assets/logos/` | Logo files and `options.json` (the list of logos) |
| `woocommerce/` | The theme's versions of WooCommerce's bag, account and product card templates |

### Speed

- **Page cache.** Finished pages are kept in `wp-content/cache/thread` and sent to visitors before WordPress starts. They are cleared when a product, story, page, price, stock level or setting changes, and after 6 hours. Signed-in people, the bag, checkout and account pages always get a fresh page. **Refresh site** in the admin bar clears it by hand.
- **Photos.** Each upload gets a lighter WebP copy next to it (`photo.jpg.webp`), which pages use when it exists.
- **Styles and scripts.** Plugin styles a page does not use are left out, the rest is joined into two files in `uploads/thread-cache`, and the bag scripts load after the page is visible. Elementor's own script loads only when a widget needs it.

To switch the page cache on for a new installation, copy `server/advanced-cache.php` to `wp-content/` and add `define( 'WP_CACHE', true );` to `wp-config.php`.

PHP's code cache should have room for WordPress, WooCommerce and Elementor together: `opcache.memory_consumption=256` and `opcache.interned_strings_buffer=32` in `php.ini`.

### Page designs

The pages themselves live in the database. `content/elementor/` holds a copy of each one, taken on 14 December 2026. To bring one back, open **Templates → Saved Templates → Import Templates** in the dashboard and insert it into a page. Photos have to be in the media library already; products, orders and customers are not in this repository.

### Animation

- Visitors who ask their device for less motion get a still site.
- Nothing moves inside the Elementor editor.
- The path of the red thread is set per section and screen size in `thread.js` (`WAY`).

### Saved settings

Colour dots use the shade saved on each colour (term meta `thread_hex`). The chosen logo is saved in the option `thread_logo`.
