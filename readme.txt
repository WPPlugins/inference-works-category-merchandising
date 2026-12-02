=== Inference Works – Category Merchandising for WooCommerce ===
Contributors: GrzegorzK
Tags: woocommerce, categories, sorting, merchandising
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.2.6
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Independent manual product ordering for each WooCommerce category, with pins and out of stock products last.

== Description ==

Choose which products shoppers see first in each WooCommerce category. Use the category editor to build a launch collection, highlight seasonal products or move sold-out items to the end of the list. A product can appear near the top in one category and farther down in another.

**Arrange each category**

* Drag products into order or select several products and move them to a numbered position.
* Pin featured products above the regular list. When **Out of stock last** is enabled, availability takes precedence over pins.
* Find products by name, undo the last change when available and open a preview of the category archive.

**Set store defaults and category overrides**

* Choose whether out-of-stock and backordered products appear last.
* Choose where newly added products appear in an arranged list.
* Select a fallback order for products without a manual position and set a pin limit.
* Export positions to CSV, import an order for the selected category or reset it to the default order.

**Where your order appears**

The order applies to default sorting on WooCommerce product category archives, Product Collection blocks that inherit the archive query, and the WooCommerce products shortcode when it displays a single category. Shoppers can still sort by price, popularity or date. Each category stores its own order, and the global product menu order stays intact.

The free edition runs on your WordPress site. It requires no account or license key and sends no data to external services. Inference Works develops this independent plugin for WooCommerce.

Terms: https://inferenceworks.eu/terms/
Privacy: https://inferenceworks.eu/en/privacy/

== Installation ==
1. Install and activate WooCommerce, then install and activate this plugin.
2. In the WordPress dashboard, open **Inference Works > Product categories**.
3. Find a category and select **Arrange products**. Drag products into order or select products, enter a position and choose **Move**. Changes save automatically.
4. Use **Preview 1** to check the category's first page with the default sorting.

== Frequently Asked Questions ==

= Can I arrange the same product differently in two categories? =

Yes. Open each category and set its order independently. Products in a child category can also appear in the parent category, where the parent category's order applies.

= Where should I look if my changes do not appear in the store? =

Open the category archive with its default sorting and clear any full-page cache. In the Site Editor, choose an inherited or default query for the Product Collection block. Custom block queries, hand-picked collections and shortcodes that combine several categories use their own order.

= Can I keep unavailable products below the rest of the category? =

Yes. Enable **Out of stock last** in Settings. You can apply the store setting or override it for one category. Backorders have their own setting.

= Can I save the current order before reorganizing a category? =

Open **Tools**, select the category and export its positions as CSV. Use the import tool to restore the saved order for that category.

== Screenshots ==

1. Category editor with a pinned product, search and controls for moving selected products.
2. Product categories overview with direct links to arrange each category.
3. Per-category settings for stock, fallback order, new products and pins.
4. CSV export, import and reset tools for the selected category.

== Changelog ==
= 0.2.6 =
* Updated the WordPress.org slug and clarified first-time setup.

= 0.2.5 =
* Fixed: uninstall cleanup could remove unrelated options, term meta and transients on sites using a database prefix starting with iwcat_

= 0.2.4 =
* All admin, editor, report and email texts use English source strings with WordPress translation functions, ready for translate.wordpress.org. The editor script loads its translations.
* The suggested privacy policy text is translatable instead of a fixed Polish and English block.

= 0.2.3 =
* Activating the Pro version now switches the free version off automatically, and only one edition runs at a time.
* Uninstalling one edition keeps shared data while the other edition is still installed; the free version cleans up its own data when it is the last one removed.

= 0.2.2 =
* Maintenance release with the corrected Freemius packaging configuration.

= 0.2.1 =
* Align the paid plugin slug and premium suffix with the Freemius product configuration.

= 0.2.0 =
* Optional Pro edition: category scoring, scheduled campaigns, global rules, category revenue and weekly merchant email.
* Free continues to work locally without licensing, tracking or external services.
= 0.1.0 =
* Initial Free version.
