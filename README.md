# HDWebmobile Product Labels

Add sale, new, bestseller, featured and custom labels to product images, shown automatically by simple rules.

- **WordPress.org:** https://wordpress.org/plugins/hdwebmobile-product-labels/
- **Requires:** WordPress 6.9+, WooCommerce, PHP 7.4+
- **License:** GPLv2 or later

## Description

HDWebmobile Product Labels puts small labels on your product images, such as "-25%", "New", "Bestseller" or "Sold out", and keeps them up to date for you. A sale label appears only while a product is on sale, a "New" label only for recently added products, a "Bestseller" label only on your current top sellers.

### Label types
* **On sale**, with the discount as a percentage: "-{percent}%" becomes "-25%" (for variable products, the biggest discount)
* **New arrival**, for products added in the last X days
* **Featured product**
* **Out of stock**
* **Bestseller**, for your top N products by sales
* **Chosen products, categories or tags**, with your own text, for campaigns such as "Black Friday" or "Eco"

### Style and placement
* Your own text, background and text colour
* Four shapes: rounded, pill, square, circle
* Four corners: top left, top right, bottom left, bottom right; several labels in one corner stack neatly
* Show in shop and category lists, on the product page, or both
* Optional start and end dates for seasonal labels
* Option to hide WooCommerce's own "Sale!" badge while your sale label is active

Works with block themes (labels sit inside WooCommerce's product image blocks) and with classic themes.

### Security by design
* Only users who can manage WooCommerce can change labels, and every change is protected by a nonce.
* Label text is plain text, colours must be valid hex colours, and shapes, positions and types come from fixed lists, so nothing entered can add scripts or markup to your storefront.
* Every category, tag and product you choose is checked to exist.

## Limitations

* Labels are shown on product images; they are not added to cart, checkout or emails.
* On the product page the labels sit on the main image.
* Up to 50 labels.

## License

GPLv2 or later.
