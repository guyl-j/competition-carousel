=== Competition Carousel for Elementor ===
Stable tag: 1.2.0
Requires PHP: 7.4

== Setup ==

1. Activate WooCommerce and Elementor. Install this ZIP via Plugins > Add New > Upload Plugin and activate it.
2. Publish each competition as a WooCommerce product. Add a featured image, a short description and a price.
3. For non-lottery products, open Product data > Inventory in the classic WooCommerce product editor. Enable stock management for this product, turn off backorders, and enter the number of tickets remaining as its stock quantity. Set Total competition tickets to the original allocation. Optionally add the draw date and time as display text. Make sure WooCommerce stock management is enabled under WooCommerce > Settings > Products > Inventory.
4. In Elementor, add the Competition Carousel widget. Under Competition Products, add a slide for each product. Drag the rows to reorder them. One product displays as a static hero.
5. Under Carousel Behaviour, set navigation, autoplay, time per slide and fade duration. With navigation and autoplay both off, the first slide is displayed.
6. Under Style, set responsive minimum height, image fit and crop position, overlay, content spacing, colours and typography. Set the parent Elementor container to Full Width with no horizontal padding to reach the page edges. Use a minimum height of 100 vh to fill the viewport vertically.

== Ticket data ==

The carousel calculates sold as total allocation minus current product-level stock. Use one stock unit per ticket. The bar works with simple products or products with a single shared stock quantity. It is hidden if stock is unmanaged, backorders are enabled, or the ticket figures are incomplete or inconsistent. Stock adjustments, cancellations and restocks affect the calculation in the same way they affect WooCommerce stock. The draw field is a display label and does not schedule or close a competition.

WooCommerce product pages handle entry and checkout. If a competition extension keeps its own ticket counts or draw dates, it needs a separate integration. Stock is read during page rendering. A full-page cache may serve older figures until it refreshes.

Example: 5,999 total tickets and 2,424 in stock displays 3,575 sold and 2,424 left of 5,999.

== WooCommerce Lottery by WPGenie ==

For lottery products, the carousel uses the lottery maximum ticket allocation and participant ticket count to calculate tickets remaining. The WooCommerce inventory fields in step 3 are only needed for non-lottery products.

The scheduled lottery end date is the default draw date displayed by the carousel. If your draw takes place at a different time from the entry deadline, set Override draw date and time in that product's slide. The override only affects the carousel display.

Under Competition Products, select Static date or Flip countdown and optionally change the Draw label. The date uses your WordPress time zone and date/time settings. Once the countdown reaches zero, the scheduled date is shown. Under Style > Draw Date and Countdown, adjust the date and tile colours, radius and typography.

== Competition badges ==

Under Content > Competition Badges, edit the Live, Ending Soon and Sold Out labels. Clear a label to hide that state. Ending Soon defaults to 24 hours before entries close. Enter 0 to disable the Ending Soon state. The badge uses the Lottery entry deadline even when the draw display has an override. For non-lottery products, the slide's configured date override provides the deadline.

Sold Out takes priority once there are no tickets left. Inactive and closed competitions with tickets left have no badge. On open pages the time-based badge updates at the scheduled boundaries. Ticket counts and Sold Out status update when the page is rendered, subject to page caching.

Under Style > Competition Badges, set each state's background colour, text colour and typography. The badge corner radius applies to all three states.
