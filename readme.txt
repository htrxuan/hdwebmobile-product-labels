=== HDWebmobile Product Labels ===
Contributors: htrxuan
Donate link: https://paypal.me/htrxuan/20
Tags: product labels, product badges, sale badge, new badge, bestseller badge
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
Requires Plugins: woocommerce
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add sale, new, bestseller, featured and custom labels to product images, shown automatically by simple rules on shop, category and product pages.

== Description ==

HDWebmobile Product Labels puts small labels on your product images, such as "-25%", "New", "Bestseller" or "Sold out", and keeps them up to date for you. A sale label appears only while a product is on sale, a "New" label only for recently added products, a "Bestseller" label only on your current top sellers.

= Label types =
* **On sale**, with the discount as a percentage: "-{percent}%" becomes "-25%" (for variable products, the biggest discount)
* **New arrival**, for products added in the last X days
* **Featured product**
* **Out of stock**
* **Bestseller**, for your top N products by sales
* **Chosen products, categories or tags**, with your own text, for campaigns such as "Black Friday" or "Eco"

= Style and placement =
* Your own text, background and text colour
* Four shapes: rounded, pill, square, circle
* Four corners: top left, top right, bottom left, bottom right; several labels in one corner stack neatly
* Show in shop and category lists, on the product page, or both
* Optional start and end dates for seasonal labels
* Option to hide WooCommerce's own "Sale!" badge while your sale label is active

Works with block themes (labels sit inside WooCommerce's product image blocks) and with classic themes.

= Technical & Security Highlights =
* Only users who can manage WooCommerce can change labels, and every change is protected by a nonce.
* Label text is plain text, colours must be valid hex colours, and shapes, positions and types come from fixed lists, so nothing entered can add scripts or markup to your storefront.
* Every category, tag and product you choose is checked to exist.
* **HPOS compatible.** Declared compatible with WooCommerce High-Performance Order Storage. Order data, where used, goes through the WooCommerce order API.

= Scope & Limitations =
* Labels are shown on product images; they are not added to cart, checkout or emails.
* On the product page the labels sit on the main image.
* Up to 50 labels.

== External services ==

This plugin can connect to the WordPress.org Plugin Directory API (api.wordpress.org), but only after an administrator clicks "Look up on WordPress.org" on the WooCommerce > HDWebmobile page. The lookup asks which plugins by the author "htrxuan" are listed on WordPress.org, so newly released HDWebmobile plugins can be installed from that page. It runs at most twice a day, only while an administrator who can install plugins views that page, and it can be turned off again with "Stop looking up". The request contains only the author name, plus the information WordPress sends with every request (your site's address and WordPress version in the user agent). No store, order or customer data is sent. WordPress.org privacy policy: https://wordpress.org/about/privacy/

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/hdwebmobile-product-labels` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress. WooCommerce must already be installed and active.
3. Go to **WooCommerce > HDWebmobile > Product Labels** to add your first label.

== How to Use ==

= 1. Add a label =
Click **Add label**, give it a name and choose when it is shown (for example "On sale").

= 2. Style it =
Enter the text (or leave it empty for the default), pick colours, a shape and a corner.

= 3. Choose where it appears =
Tick shop lists, the product page, or both. Add start and end dates if it is a seasonal label.

== Frequently Asked Questions ==

= Can a product have several labels? =
Yes. Every matching label is shown; labels in the same corner stack.

= How is "Bestseller" decided? =
By WooCommerce's total sales count. The list is refreshed every few hours.

= Will it show WooCommerce's "Sale!" badge as well? =
Not while an "On sale" label is enabled, unless you untick that option.

== Screenshots ==

1. Labels on the shop page.
2. Labels on a product page.
3. The label editor.

== Changelog ==

= 1.0.0 =
* Initial release: sale (with percentage), new, featured, out-of-stock, bestseller and custom labels with colours, shapes, positions and scheduling.
