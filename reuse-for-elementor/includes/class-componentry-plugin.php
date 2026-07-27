<?php
/**
 * Main plugin bootstrap.
 *
 * @package Componentry
 */

namespace Componentry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	/**
	 * Plugin singleton.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the plugin instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Start the plugin.
	 */
	private function __construct() {
		require_once COMPONENTRY_PATH . 'includes/class-componentry-store.php';
		require_once COMPONENTRY_PATH . 'includes/class-componentry-admin.php';
		require_once COMPONENTRY_PATH . 'includes/class-componentry-editor.php';

		Store::instance();
		Admin::instance();
		Editor::instance();
	}

}
