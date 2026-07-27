<?php
/**
 * Elementor Atomic Editor integration.
 *
 * @package Componentry
 */

namespace Componentry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Editor {

	/**
	 * Singleton instance.
	 *
	 * @var Editor|null
	 */
	private static $instance = null;

	/**
	 * Get the editor instance.
	 *
	 * @return Editor
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register hooks.
	 */
	private function __construct() {
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_scripts' ), 40 );
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'enqueue_styles' ), 40 );
	}

	/**
	 * Load the ReUse Style-panel control.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		wp_enqueue_script(
			'reuse-styles-for-elementor-editor',
			COMPONENTRY_URL . 'assets/js/editor.js',
			array(),
			COMPONENTRY_VERSION,
			true
		);

		wp_localize_script(
			'reuse-styles-for-elementor-editor',
			'ElementorReuseConfig',
			array(
				'presets'  => array_values( Store::instance()->get_presets() ),
				'adminUrl' => admin_url( 'admin.php?page=reuse-styles-for-elementor' ),
				'layoutLabel' => __( 'Layout', 'reuse-styles-for-elementor' ),
				'previewCss' => Store::instance()->generate_css(),
			)
		);
	}

	/**
	 * Load Style-panel presentation.
	 *
	 * @return void
	 */
	public function enqueue_styles() {
		wp_enqueue_style(
			'reuse-styles-for-elementor-editor',
			COMPONENTRY_URL . 'assets/css/editor.css',
			array(),
			COMPONENTRY_VERSION
		);
	}
}
