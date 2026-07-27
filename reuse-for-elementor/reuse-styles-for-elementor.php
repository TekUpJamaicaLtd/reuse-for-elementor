<?php
/**
 * Plugin Name:       TekUp ReUse - Reusable Components & Styles for Elementor
 * Description:       Reusable design presets for Elementor. The first module adds linked responsive margin and padding.
 * Version:           0.4.4
 * Requires at least: 6.4
 * Requires Plugins:  elementor
 * Requires PHP:      7.4
 * Author:            TekUp Jamaica
 * Author URI:        https://tekupja.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       reuse-styles-for-elementor
 * Domain Path:       /languages
 *
 * @package Componentry
 */

/*
ReUse is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 2 of the License, or
any later version.

ReUse is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with ReUse. If not, see https://www.gnu.org/licenses/gpl-2.0.html.
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COMPONENTRY_VERSION', '0.4.4' );
define( 'COMPONENTRY_FILE', __FILE__ );
define( 'COMPONENTRY_PATH', plugin_dir_path( __FILE__ ) );
define( 'COMPONENTRY_URL', plugin_dir_url( __FILE__ ) );

require_once COMPONENTRY_PATH . 'includes/class-componentry-plugin.php';

\Componentry\Plugin::instance();
