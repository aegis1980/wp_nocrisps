=== WP Links Page ===
Contributors: Robert Macchi
Tags: links page, link screenshots, link directory, link gallery, link thumbnails
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable Tag: 5.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

This plugin allows you to create a dynamic link gallery with screenshots of each link.

== Description ==

= Dynamic Links with Live Screenshots for your WordPress Website =

A WordPress plugin that allows you to create a dynamic link gallery with screenshots of each link. It will automatically create screenshots of each link and save you from creating a hardcoded links page or finding images for each site. It allows sites to create link displays with several different views. The screenshots for the links can be updated on a set schedule or with the click of a button. Links can be added and edited in the same way you add and edit posts.

* Create a dynamic link gallery with screenshots of each link.
* Links can be displayed in a grid or list with title and description.
* Screenshots can be updated on schedule or on command.
* A shortcode is provided to showcase your links anywhere on your site.
* A block for the block editor, with a live preview of your links.
* Group links into categories and choose which categories each display shows.

= Build Awesome Websites =

* Links can be added, and edited in the same way you add posts or pages.
* The link sceenshots give you the opportunity to showcase your content.
* The shortcode options gives you a way to display your links wherever you want them.
* Set the number of columns for your grid from two to six columns.
* Your choice of the screenshot refresh rate: Never, Daily, Every Three Days, Weekly, Every Two Weeks, Monthly.
* Customize your link titles.

We are here help answer any questions. Please contact us at [http://www.wplinkspage.com/contact/](http://www.wplinkspage.com/contact/)

== Installation ==

Installation
Uploading via WordPress Dashboard

1. Navigate to the ‘Add New’ in the plugins dashboard
2. Navigate to the ‘Upload’ area
3. Select wp-links-page.zip from your computer
4. Click ‘Install Now’
5. Activate the plugin in the Plugin dashboard

Using FTP

1. Download wp-links-page.zip
2. Extract the wp-links-page.zip directory to your computer
3. Upload the wp-links-page.zip directory to the /wp-content/plugins/ directory
4. Activate the plugin in the Plugin dashboard

== Usage ==

= Adding and Editing Links =

Visit the All Links section of the dashboard to add and edit the links.

Add links by entering the Link URL, description, and generating a screenshot. Click Publish to create your link.

You may edit the link or description with the edit button, make sure you click save to keep your changes.

Clicking the ‘Update Screenshots’ button on the this page can take several minutes depending on your connection. Please be patient while it retrieves new images. If for some reason it does not automatically refresh when completed, simply refresh the page to see the new images.

= Settings =

Visit the Settings page in the WP Links Page section to set the timeframe to retrieve new screenshots and set the screenshot size.

You can also import links from previous versions on this screen.

Options:

* Screenshot refresh rate: Never, Daily, Every Three Days, Weekly, Every Two Weeks, Monthly.
* Screenshot Size: 500px or 1200px.

= Shortcode =

Use this shortcode to add your links anywhere shortcode is accepted:

    [wp_links_page]

This displays all links with the default settings.

For more detailed documentation there is a help page included with this plugin found under the WP Links Page section in your dashboard.

= Pro Version Available =

* Link Categories and Tags
* Automatic Metadata Import
* Carousel and Compact List Displays.
* Pagination, Load More, and Infinite Scroll

Please visit [http://www.wplinkspage.com/](http://www.wplinkspage.com/) for more information on WP Links Page Pro.

Click here to view a demo of the pro version: [http://www.wplinkspage.com/grid-3-columns/](http://www.wplinkspage.com/grid-3-columns/)

== Screenshots ==

1. An example of the 3 column Grid Display.

2. An example of the List Display.

3. Adding a New Link is a lot like adding a new Wordpress post.

4. Managing your links is also a lot like managing Wordpress posts.

5. The Settings Page will be where you update links, set your screenshot size, and screenshot refresh rate.

6. The Shortcode Builder helps you create the shortcode for displaying your links.

== ChangeLog ==

= Version 0.1 =

* Initial version of this plugin.

= Version 2.13 =

* Updates and bug fixes
* Addressed 404 errors

= Version 2.16 =

* Various bug fixes
* Added option to flush cron. If updating from version 2.13, flush your cron after updating the plugin.

= Version 3.0 =

* Various bug fixes including apostrophe stripslashing, image caching, and ajax 404 response
* Added display input field

= Version 3.2 =

* Various bug fixes and removing link limit

= Version 4.0 =

* Major Release: The backend interface for WP Links Page is completely different. When upgrading you will need to visit the settings page to update your links before proceeding. We strongly recommend you backup your site before updating.

= Version 4.1 =

* Various bug fixes

= Version 4.2 =

* Bug fix Support issue Error / Warning after update

= Version 4.3 =

* Error Log issue fix

* Column sort after upgrade from 3.x version fixed

* Various bug fixes

= Version 4.4 =

* Added shortcode features

* Various bug fixes

= Version 4.4.1

* Fixed the amount of links that can be displayed

= Version 4.5

* * Various bug fixes

= Version 4.5.3

* * Bug fix for screenshot

= Version 4.5.4

* * Bug fix for screenshot, changed 320px images to 500px

= Version 4.6

Updated for compatibility with WordPress 5.6 release

= Version 4.6

Tested compatibility with WordPress 5.7 release

= Version 4.7

* Tested compatibility with WordPress 5.9 release

* Added input for a Google API key for smaller screenshots

* Various bug fixes

* Tested compatibility with WordPress 6.0 release

= Version 4.8

*Fixed error updating large screenshots

= Version 4.9

*Fixed CSS for images with twenty twenty-three

* Tested compatibility with WordPress 6.1 release

= Version 4.9.1

*Fixed compatibility issue with NextGen Gallery

= Version 4.9.3

*Fixed Security issue for Cross Site Scripting

= Version 4.9.4

*Fixed Security issue for Cross Site Scripting

*Tested for compatibility with WordPress 6.3

= Version 4.9.6

*Fixed Security authorization issues

*Tested for compatibility with WordPress 6.5


= Version 5.0

* Security fixes

* Updated to latest Wordpress Standards

* Tested for compatibility with WordPress 6.9

= Version 5.1.0

* Compatibility with WordPress 7.0, 7.1 and 7.2 (tested up to 7.2). Requires WordPress 6.5 and PHP 7.4 or newer.

* Fixed the "translation loading was triggered too early" notice logged on every page load since WordPress 6.7.

* Fixed the scheduled screenshot refresh, which ran but never fetched a screenshot. Links are now refreshed one at a time in the background.

* Screenshots are now fetched by the server from one place for the edit screen, the "Update Screenshots" button and the schedule. A screenshot that is still being generated is retried instead of a placeholder being saved, and errors are shown with their reason.

* Link URLs containing a query string are now sent to the screenshot service correctly.

* Quick Edit: the Link Display field is saved again, the status no longer shows "Scheduled" for published links, and the description is edited as entered.

* "Update Screenshots" now works through the list two links at a time and reports how many were updated, kept or failed.

* Shortcode: fixed the PHP warning and empty output for an unknown display type, sort="random", and links without a display name; the link URL and name are escaped; the stylesheet no longer affects other galleries on the page; the unused front-end script was removed.

* Security: removed the unused legacy import endpoint, which had no permission check; all AJAX actions now check both a plugin-specific nonce and the user's permission; the Google API key is no longer sent to the browser.

* Fixed a broken image on the Help page and the unclosed form on the Settings page. Removed a multisite hook that pointed at a function that does not exist.

* Removed jQuery UI and deprecated jQuery calls ahead of the move to jQuery 4.

* New filters: wplf_pre_fetch_screenshot (use another screenshot provider), wplf_mshots_width, wplf_cron_stagger_seconds.

* New: Link Categories. Group links into categories (with sub-categories), assign them on the edit screen, in Quick Edit or with Bulk Edit, and filter the links list by category.

* New: shortcode option category="slug,slug" (slugs, names or IDs; sub-categories included), also available on the Shortcode page. Each displayed link carries a wplf-cat-{slug} class per category.

* Updates come from GitHub through the Git Updater plugin (GitHub Plugin URI and Primary Branch headers); the plugin installs in a folder named wp_nocrisps.

* New: "WP Links Page" block for the block editor, with a live preview and sidebar settings for layout, columns, categories, order, image and text styles. It renders exactly like the shortcode.
