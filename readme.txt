=== Clever Hooks Unit Pricing for WooCommerce ===
Contributors: cleverhooks
Tags: woocommerce, unit price, price per unit, net quantity, base price
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display calculated unit prices (per 100 g, 1 kg, 100 ml, 1 L, 1 m, or 1 m²) on WooCommerce product pages from a dedicated net-quantity field.

== Description ==

Clever Hooks Unit Pricing for WooCommerce calculates and displays a clear unit price beside the selling price on your WooCommerce product pages — such as **$2.40 / 100 g** or **$9.50 / 1 L** — using a dedicated **net quantity** field stored separately from WooCommerce shipping weight.

Why separate from shipping weight? Packaged products weigh more when boxed or bottled than the product inside. Shipping weight is for carriers; net quantity is what shoppers compare.

= Key features =

* **Dedicated net-quantity field:** Enter a quantity and unit (`g`, `kg`, `ml`, `L`, `m`, or `m²`) in the Unit Pricing tab on simple, variable, and external products — and on individual variations. WooCommerce shipping weight is never touched.
* **Accurate unit-price math:** Automatically converts within each measurement family (`1 kg = 1000 g`, `1 L = 1000 ml`) and never invents cross-family conversions. Uses standard half-up rounding and WooCommerce price formatting.
* **Sale price & tax aware:** Uses the active sale price when on sale (configurable) and follows your shop's tax display setting (including or excluding tax), with an optional override in settings.
* **Classic and block templates:** Works on both classic WooCommerce product templates and WooCommerce block product templates.
* **Safe variable products:** Each variation calculates its own unit price when selected; parent variable products only show a unit price when all active variations share the same unit price, preventing misleading "from" unit prices.
* **Clean fallback:** Hides the label automatically when net quantity is empty or zero, or when a product opts out.
* **Merchant-editable label:** Customize the wording with `{price}` and `{reference}` placeholders under **WooCommerce > Settings > Unit Pricing**.
* **HPOS compatible & translation ready:** Declares WooCommerce High-Performance Order Storage compatibility, includes a `.pot` template, and supports an optional clean uninstall.

= Important note =

Price-indication rules vary by country and product category. Clever Hooks Unit Pricing for WooCommerce is a unit-price calculator and editable label, not legal advice.

= Privacy =

Clever Hooks Unit Pricing for WooCommerce does not phone home, track usage, load remote assets, or send data to third-party services. Settings are stored in standard WordPress options and product net quantities in post meta.

= Optional Pro add-on =

An optional paid add-on, **Clever Hooks Unit Pricing Pro**, is sold separately at [cleverhooks.com](https://cleverhooks.com). It adds shop and category archive display, category and tag exclusions, per-product label template overrides, and a second reference unit. This free plugin is complete on its own for product pages with no locked features.

== Installation ==

1. Install and activate WooCommerce.
2. Upload the `cleverhooks-unit-pricing` folder to `/wp-content/plugins/`, or install via **Plugins > Add New > Upload Plugin**.
3. Activate **Clever Hooks Unit Pricing for WooCommerce**.
4. Configure your default reference unit, label template, and tax basis under **WooCommerce > Settings > Unit Pricing**.
5. Edit any product, open the **Unit Pricing** tab in Product Data, enter the net quantity and unit, and save.

== Frequently Asked Questions ==

= Does Clever Hooks Unit Pricing for WooCommerce change my WooCommerce shipping weight? =

No. Net quantity and unit are stored in separate product meta fields (`_unitlabel_net_quantity` and `_unitlabel_unit`). Your shipping weight and dimensions remain untouched.

= What happens if a product has no net quantity? =

Clever Hooks Unit Pricing for WooCommerce hides the label cleanly and never guesses or invents a number.

= Does it work with block themes and classic themes? =

Yes. Clever Hooks Unit Pricing for WooCommerce hooks into WooCommerce's standard price HTML so it renders on both classic product templates and WooCommerce block product templates.

= How does rounding work? =

Unit prices are rounded using PHP's standard half-up rounding (`PHP_ROUND_HALF_UP`) to your chosen decimal places (or WooCommerce's default price decimals when left blank) and formatted with `wc_price()`.

= Does Clever Hooks Unit Pricing for WooCommerce make my store legally compliant? =

No plugin can guarantee legal compliance across jurisdictions. Clever Hooks Unit Pricing for WooCommerce gives you accurate unit-price calculations and an editable label so you can configure display according to your local requirements.

== Screenshots ==

1. Unit Pricing settings screen under WooCommerce > Settings > Unit Pricing.
2. Product Data Unit Pricing tab with net quantity, unit, and opt-out checkbox.
3. Storefront product page displaying the calculated unit price beside the selling price.

== Changelog ==

= 1.0.0 =
* Initial release: dedicated net-quantity and unit fields for products and variations, accurate unit-price calculator with sale price and tax-basis support, classic and block product-page display, WooCommerce settings tab, HPOS compatibility, and clean uninstall.

== Upgrade Notice ==

= 1.0.0 =
Initial release of Clever Hooks Unit Pricing for WooCommerce.
