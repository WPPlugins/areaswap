=== AreaSwap: Sidebars by Page, Category and Product ===
Contributors: guruburu
Tags: sidebar, widget areas, widgets, woocommerce, conditional sidebar
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show different widgets on different pages: one sidebar for the shop, another for the blog. Moves your WooSidebars setup over in one click.

== Description ==

Most classic themes show the same sidebar on every page. With AreaSwap you make extra widget areas and choose where each one takes the place of the theme's own: on the shop, in one product category, on the blog, or on a single page and its child pages.

You add widgets to your new areas the usual way, in Appearance > Widgets or the Customizer.

= Where an area can show =

* The front page, the posts page, search results and the 404 page
* One page, or a page and all its child pages
* All posts, all products or all entries of any public post type, or one specific entry
* Posts in a category or with a tag, products in a product category or with a product tag
* Category, tag and other archives, author and date archives
* Page templates
* WooCommerce: the shop, product category and product tag pages, cart, checkout and account pages

When two areas could replace the same theme area on one page, the one with the higher priority wins. You set the priority on each area.

= Moving from WooSidebars =

AreaSwap reads your WooSidebars widget areas and brings them across in one click:

* A scan runs first and changes nothing. It shows what it found and what the import will do.
* Your widgets stay where they are. Each area keeps its ID, so nothing has to be copied.
* The rules come across: the theme area each one replaces, and its page, category and WooCommerce conditions. If the scan finds a rule it cannot read, it lists it, so you can set it again by hand.
* WooSidebars' own data is never changed or deleted, so you can go back to it at any time.
* You can undo the import.

Import first, then deactivate WooSidebars. Your sidebars look the same as before, with two small differences:

* WooSidebars saved rules for the cart, checkout and account pages but never applied them. AreaSwap applies them, and the scan shows which areas this affects.
* On search results and archives, WooSidebars could show an area set for "a page and its child pages". AreaSwap shows it only on that page and its child pages.

= Good to know =

* Works with classic themes, the ones that have widget areas. Block themes have no widget areas, so there is nothing for AreaSwap to replace there.
* WooCommerce is optional. Without it, the shop conditions are not shown.
* No tracking, no calls to outside services, no ads.
* AreaSwap is an independent plugin. It is not made by or connected to the authors of WooSidebars or WooCommerce.

== Installation ==

1. Install and activate AreaSwap from Plugins > Add New Plugin.
2. Go to Appearance > Widget Areas and click Add New Widget Area.
3. Give the area a name, choose the theme widget area it replaces and tick where it shows.
4. Add widgets to it in Appearance > Widgets.

Moving from WooSidebars: go to Appearance > Import Widget Areas, read the scan results, then click Import widget areas.

== Frequently Asked Questions ==

= Does it work with my theme? =

Yes, if your theme has widget areas: you see them under Appearance > Widgets. Block themes, such as Twenty Twenty-Five, have none.

= What happens to my widgets when I deactivate WooSidebars? =

After the import they stay. AreaSwap registers each area with the same ID WooSidebars used, so WordPress finds the widgets right where they were.

= I deactivated WooSidebars months ago. Can I still import? =

Yes. The import reads the data WooSidebars left in your database. If WordPress has already moved some widgets away, to Inactive Widgets or another widget area, the scan marks those areas "Ready, but empty". After the import, drag the widgets back into them once.

= What happens to the widgets if I deactivate AreaSwap? =

AreaSwap moves the widgets of its areas to Inactive Widgets, so WordPress cannot mix them into your theme's sidebar. When you activate AreaSwap again, they go back to their areas.

= How do I go back to WooSidebars? =

Activate WooSidebars first, then deactivate AreaSwap or undo the import. While WooSidebars is active, its areas keep their widgets.

= Two areas are set for the same page. Which one shows? =

The one with the higher priority. With equal priority, the newest area wins. That is the same rule WooSidebars used, so imported sites behave the same.

= Does it slow my site down? =

Very little. The rules for all your areas are kept in one small setting that WordPress already loads on every page, so showing a page needs no extra database lookups for them.

= What happens when I delete the plugin? =

Nothing is removed, unless you tick "When the plugin is deleted, also delete its widget areas and settings" under Appearance > Import Widget Areas. Then deleting the plugin removes its widget areas and settings, and the widgets in them move to Inactive Widgets.

== Screenshots ==

1. The list of widget areas, with the theme area each one replaces and where it shows.
2. Choosing where an area shows.
3. The move from WooSidebars: scan results before anything changes.

== Changelog ==

= 1.0.0 =
* First release.
