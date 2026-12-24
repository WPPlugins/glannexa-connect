=== Glannexa Connect ===
Contributors: afriquetoday
Tags: booking, appointments, salon, hair braiding, online booking
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show online booking, services and photos from your Glannexa salon account on your WordPress website.

== Description ==

Keep your website. Add Glannexa. Grow your beauty business.

Glannexa Connect adds your Glannexa online booking to the WordPress website you already have. Hair braiders, hairstylists, barbers and beauty professionals keep their own website and domain, and clients book right on it.

Your services, prices, availability, bookings and plan stay in your Glannexa account. The plugin only shows them, so there is nothing to copy and nothing to keep in sync.

**Four widgets**

* **Online booking**: clients pick a style, a day and a time, and book. All Glannexa plans, Free included ("Powered by Glannexa" on Free).
* **Book Now button**: a button that opens your Glannexa booking page. All plans.
* **Services and prices**: your service menu as a list or cards. Glannexa Professional and Premium.
* **Hairstyle gallery**: photos of your work in 2, 3 or 4 columns. Glannexa Professional and Premium.

**Works the way you build pages**

* Block editor (Gutenberg): four Glannexa blocks with a live preview and options in the sidebar.
* Elementor: four widgets in a "Glannexa Connect" category (Elementor 3.20 or newer; tested with the free edition).
* Shortcodes: for the classic editor, widgets and page builders.

**Built to be safe and light**

* No Glannexa password, account token or secret key is ever stored in WordPress.
* Nothing loads from Glannexa until you add your salon address, and only on pages that show a widget.
* Each widget resizes itself to fit, on phones and computers.
* If a widget can't load, visitors still get a link to your Glannexa booking page.

= Free to use with a Free Glannexa account =

The plugin is free. You need a Glannexa salon account to manage your salon (services, prices, hours, bookings). A Free Glannexa account is enough for the booking widget and the Book Now button. Your clients never need a Glannexa account to book.

= Keep your own website and domain =

The booking widget and Book Now button work on your existing WordPress website and its own domain (for example www.royalbraids.com) on every Glannexa plan, Free included. You don't move your website and you don't change DNS. Your free Glannexa address (for example royalbraids.glannexa.com) is only used to find your salon. Glannexa's paid "own domain" option is a different thing: it puts a website hosted by Glannexa on your domain.

= Shortcodes =

* `[glannexa_booking]`
* `[glannexa_book_now label="Book Now"]` (label: up to 40 characters)
* `[glannexa_services layout="list|cards" photos="yes|no" book="yes|no"]`
* `[glannexa_gallery columns="2|3|4" limit="1-60" book="yes|no"]`

Full guide: https://glannexa.com/wordpress/docs

= External service =

This plugin shows content from Glannexa (https://glannexa.com), an online booking and salon management service run by Afrique Today LLC. A Glannexa account is needed.

* What is sent and when: on pages where you add a Glannexa widget, your visitor's browser loads that widget from glannexa.com. Like any web page, Glannexa receives the visitor's IP address and browser details. When a visitor books, the details they type (such as name, phone and email) are sent to Glannexa to make the booking.
* Nothing is loaded from Glannexa until you save your salon address, and nothing on pages without a widget.
* Your WordPress server contacts Glannexa only when an administrator clicks "Check my salon address" in Settings → Glannexa Connect. That single request sends only the salon address (in the page address) and the plugin version.
* The plugin sets no cookies, does no tracking, and stores no account tokens or secrets.
* Terms of Service: https://glannexa.com/terms
* Privacy Policy: https://glannexa.com/privacy

== Installation ==

1. In WordPress, go to Plugins → Add New, search for "Glannexa Connect", then click Install and Activate. (Or upload the plugin zip in Plugins → Add New → Upload Plugin.)
2. New to Glannexa? In Settings → Glannexa Connect, click "Create a Free Glannexa Account" (https://glannexa.com/signup). Set up your salon, turn on online booking and note your salon address (yourname.glannexa.com).
3. Type your salon address in Settings → Glannexa Connect and click Save. Click "Check my salon address", then look at the preview.
4. Add a widget: in the block editor, add a Glannexa block (search "Glannexa"). In Elementor, drag a widget from the Glannexa Connect category. In the classic editor, paste a shortcode.

Step-by-step guide with pictures: https://glannexa.com/wordpress/docs

== Frequently Asked Questions ==

= Do I have to pay to use this plugin? =

No. The plugin is free, and a Free Glannexa account shows the booking widget and the Book Now button. The services and gallery widgets need Glannexa Professional or Premium.

= Do I have to move my website to Glannexa or change my DNS? =

No. Keep your WordPress website and domain as they are. Using your own domain here does not need Glannexa's paid "own domain" option.

= Do my clients need a Glannexa account to book? =

No. Clients book directly in the widget.

= Can my web designer set this up? =

Yes. They only need your public Glannexa salon address. Your Glannexa password is never asked for in WordPress.

= Does entering a salon address connect or sign in to my account? =

No. The salon address is public, like a link to your booking page. The plugin doesn't sign in to Glannexa and doesn't check who owns the salon.

= What do visitors see if a widget is not on my plan? =

Glannexa shows a short message with a button to the matching page of your Glannexa website, so visitors can still book.

= What happens if Glannexa can't be reached? =

The widget keeps a link to your Glannexa booking page. If a widget has not loaded after about 10 seconds, its empty space is folded away so only that link shows, and the widget opens again by itself if it loads later. During a full Glannexa outage the link can't help either, because it points to Glannexa too; bookings work again as soon as Glannexa is back.

= Which versions are supported? =

WordPress 6.3 or newer (tested on 6.3, 6.5, 6.8 and 7.2), PHP 8.2 or newer (tested on 8.2, 8.3 and 8.4), MySQL 8.0 or MariaDB 11. Elementor is optional: version 3.20 or newer (tested on 3.20.0 and 4.4.3, Free edition).

= Does the plugin store client data? =

No. Bookings and client details are handled and stored by Glannexa. The plugin only stores your salon address.

= Where can I get help? =

Read the guide at https://glannexa.com/wordpress/docs or email support@afriquetoday.com.

== Screenshots ==

1. Online booking widget on a WordPress page.
2. Booking on a phone.
3. Services and prices widget (Professional and Premium).
4. Hairstyle gallery widget (Professional and Premium).
5. Glannexa blocks in the block editor.
6. Glannexa widgets in Elementor.
7. Settings → Glannexa Connect: salon address, check and preview.

== Changelog ==

= 1.0.0 =
* First public release: online booking, Book Now button, services and prices, and hairstyle gallery widgets, as shortcodes, block editor blocks and Elementor widgets.
* Settings page with salon address check, preview and a link to create a Free Glannexa account.

= 0.5.0-dev =
* If a widget can't load, its empty space folds away after about 10 seconds and only the link to your booking page shows. It opens again if the widget loads later.
* Uninstall now also removes the temporary "Check my salon address" result.
* The Glannexa staging server is no longer offered in public installs.
* Readme: full description, FAQ, supported versions and Elementor 3.20+.

= 0.4.0-dev =
* Elementor widgets for booking, Book Now, services and gallery (Elementor is optional).

= 0.3.0-dev =
* Gutenberg blocks for booking, Book Now, services and gallery.

= 0.2.0-dev =
* Services, gallery and Book Now shortcodes; salon address check; widget preview; shortcode list with copy buttons.

= 0.1.0-dev =
* Settings page and [glannexa_booking] shortcode.

== Upgrade Notice ==

= 1.0.0 =
First public release.
