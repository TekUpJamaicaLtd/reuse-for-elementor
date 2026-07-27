=== TekUp ReUse - Reusable Components & Styles for Elementor ===
Contributors: tekupjamaica
Tags: elementor, design system, spacing, reusable styles, layout
Requires at least: 6.4
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 0.4.4
Requires Plugins: elementor
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create reusable spacing presets for Elementor layouts and update linked elements together.

== Description ==

ReUse adds a simple reusable preset workflow to Elementor's layout editing experience.

This first public-ready module focuses on reusable spacing. Create margin and padding presets once, then apply them to Elementor Atomic Editor elements from Style > Layout. When you update a preset, every linked element using that preset updates with it.

Current features:

* Reusable margin and padding presets.
* Linked or individual top, right, bottom, and left values.
* Unit support for px, %, em, rem, vw, vh, ch, auto for margin, and custom/FX values.
* Desktop, tablet, and mobile preset values.
* Elementor editor picker inside Style > Layout.
* Live preview styling while editing.
* No Elementor Pro Attributes control required.

The plugin is intentionally broader than spacing. Future versions can add reusable components, variables, and additional design-system controls.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/reuse-styles-for-elementor`, or install the plugin ZIP through Plugins > Add New > Upload Plugin.
2. Activate ReUse from the Plugins screen.
3. Make sure Elementor is installed and active.
4. Open ReUse in the WordPress admin menu.
5. Create a preset.
6. In Elementor, select a layout element, open Style > Layout, and apply your preset.

== Frequently Asked Questions ==

= Does this require Elementor Pro? =

No. This first spacing module does not use Elementor Pro's Attributes control.

= What Elementor editor does this support? =

This version targets Elementor's newer Atomic Editor layout controls, including Flexbox, Grid, Div, and similar Atomic elements.

= What happens when I edit a preset? =

Every element linked to that preset receives the updated generated spacing CSS.

= Can I detach one element? =

Yes. In Elementor, choose Detach to remove the linked ReUse preset from the selected element.

== Screenshots ==

1. ReUse preset manager in WordPress.
2. ReUse preset picker inside Elementor Style > Layout.

== Changelog ==

= 0.4.4 =

* Prepared plugin for public distribution.
* Added WordPress.org readme and GPL license metadata.
* Improved Elementor Layout panel mounting so the preset picker appears only inside Layout.
* Simplified ReUse admin page copy and save controls.
* Added no-reload saving for presets.

== Upgrade Notice ==

= 0.4.4 =

First public-prep release candidate for reusable Elementor spacing presets.
