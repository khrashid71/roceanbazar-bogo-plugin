# Custom WooCommerce BOGO Discounts ('rb-bogo-discounts')

A lightweight, custom-built WordPress & WooCommerce plugin that applies dynamic **Buy 2 Get 1 Free (B2G1)** and **Buy 1 Get 2nd 50% Off (B1G1 50%)** cart discounts. 

Built and QA-tested by **Kazi Harunar Rashid** ([RoceanIT](https://roceanit.com)) for the **RoceanBazar** WooCommerce demo store (running on a **Twenty Twenty-Five (TT5) Child Theme**).

---

## Key Features

* **Two Automated Promotion Rules:**
  * **Buy 2 Get 1 Free (B2G1):** For every 3 eligible items in the cart, the cheapest item is discounted by 100%.
  * **Buy 1 Get 2nd 50% Off:** For every 2 eligible items in the cart, the cheapest item is discounted by 50%.
* **wp-admin Configuration Panel:** Manage rule toggles and comma-separated WooCommerce Product IDs directly under **WooCommerce → BOGO Discounts**.
* **Role-Based Access Control (RBAC):** Supports both **Administrator** and **Shop Manager** roles ('manage_woocommerce' capability) for viewing and saving promotion rules, with server-side 'wp_die()' authorization guards for unauthorized roles (e.g., Customer, Subscriber).
* **AJAX-Safe Cart Recalculations:** Hooks cleanly into 'woocommerce_cart_calculate_fees' so discounts persist accurately when shipping methods or item quantities update dynamically in the cart and checkout.
* **Input Sanitization & Escaping:** Uses 'absint', 'array_unique', 'esc_html', and 'esc_attr' to prevent malformed IDs and XSS vulnerabilities.
* **Theme-Independent Architecture:** Built as a standalone plugin so promotional business logic remains decoupled from the **Twenty Twenty-Five Child Theme** ('roceanbazar') presentation layer.

---

## Requirements

* **WordPress:** 6.0 or higher
* **WooCommerce:** 8.0 or higher (enforced via `Requires Plugins: woocommerce`)
* **PHP:** 7.4 or higher
* **Theme Compatibility:** Tested with **Twenty Twenty-Five (TT5) Child Theme** (Block Theme) and standard WooCommerce Cart/Checkout blocks & shortcodes.

---

## Installation (RoceanBazar Demo / LocalWP)

1. Navigate to your WordPress plugins directory:
   
   wp-content/plugins/
2. Create a folder named rb-bogo-discounts and place rb-bogo-discounts.php (along with this README.md) inside it.
3. Log in to wp-admin and go to Plugins → Installed Plugins.
4. Ensure WooCommerce is active, then click Activate under Custom WooCommerce BOGO Discounts.

Configuration & Usage

1. In wp-admin, go to WooCommerce → BOGO Discounts.
2. Buy 2 Get 1 Free:
	 #Check Enable Buy 2 Get 1 Free.
	 #Enter comma-separated numeric Product IDs (e.g., 91, 102, 105).
1. Buy 1 Get 2nd 50% Off:
	#Check Enable Buy 1 Get 2nd 50% Off.
	# Enter comma-separated numeric Product IDs (e.g., 201, 202).
2. Click Save BOGO Settings.
Note: Use numeric WooCommerce Product IDs (found under Products  All Products when hovering over a product row), not SKUs.

Discount Calculation Logic

#Cheapest-Item Priority: Eligible item prices in the cart are sorted in ascending order (sort()), ensuring discounts always apply to the lowest-priced qualifying items first.
#Multi-Quantity Scaling: Uses integer division (intdiv()) so promotions scale automatically (e.g., buying 6 eligible B2G1 items grants 2 free items; buying 4 eligible B1G1 50% items grants two 50% discounts).

#Tax-Aware Negative Fees: Discounts are applied as negative cart fees ($cart->add_fee(..., -$discount, true)), allowing WooCommerce to recalculate taxes accurately.


QA Verification & Test Coverage

This plugin was validated using enterprise QA test scenarios across functional, AJAX, and RBAC boundaries:
#Functional Cart Math: Verified B2G1 (qty 2 vs. qty 3 vs. qty 6) and B1G1 50% Off (qty 1 vs. qty 2 vs. qty 4) with single and mixed eligible Product IDs.
# AJAX & Shipping State Persistence: Verified discounts remain intact during live cart quantity updates and shipping rate toggles.
##Security & RBAC Testing:
	# Positive Tests: Confirmed Administrator and Shop Manager accounts can open WooCommerce → BOGO Discounts and save updates via options.php.
	# Negative Tests: Confirmed Customer accounts receive a 403 permission error (You do not have permission to access this page.) when attempting direct URL access to admin.php?page=rb-bogo-settings.
 # Input Validation: Tested spaces, duplicate IDs, letters, and negative numbers in ID fields—confirmed sanitizer normalizes input to clean, unique positive integers.


Changelog


1.2.0

• Added option_page_capability_rb_bogo_options_group filter so Shop Manager users (manage_woocommerce) can save settings via options.php.
• Added explicit current_user_can( 'manage_woocommerce' ) wp_die() guard in rb_bogo_settings_page_html().
• Fixed AJAX cart fee recalculation persistence when switching shipping methods.

1.0.0
Initial release with wp-admin settings page, input sanitization, B2G1 Free, and B1G1 50% Off cart fee calculations.

Author

Kazi Harunar Rashid — QA-Driven WordPress Developer & Senior QA Consultant
• Portfolio & Consulting: roceanit.com
• Demo Store: RoceanBazar (roceanbazar.com)
