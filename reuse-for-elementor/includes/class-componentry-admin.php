<?php
/**
 * Visual spacing preset manager.
 *
 * @package Componentry
 */

namespace Componentry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Admin {

	/**
	 * Singleton instance.
	 *
	 * @var Admin|null
	 */
	private static $instance = null;

	/**
	 * Get the admin instance.
	 *
	 * @return Admin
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
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_componentry_save_spacing', array( $this, 'save' ) );
		add_action( 'wp_ajax_componentry_save_spacing_ajax', array( $this, 'ajax_save' ) );
	}

	/**
	 * Register the WordPress page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_menu_page(
			__( 'ReUse', 'reuse-styles-for-elementor' ),
			__( 'ReUse', 'reuse-styles-for-elementor' ),
			'edit_posts',
			'reuse-styles-for-elementor',
			array( $this, 'render_page' ),
			'dashicons-editor-expand',
			58
		);
	}

	/**
	 * Load page assets.
	 *
	 * @param string $hook Current admin hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_reuse-styles-for-elementor' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'componentry-admin', COMPONENTRY_URL . 'assets/css/admin.css', array(), COMPONENTRY_VERSION );
		wp_enqueue_script( 'componentry-admin', COMPONENTRY_URL . 'assets/js/admin.js', array(), COMPONENTRY_VERSION, true );
		wp_localize_script(
			'componentry-admin',
			'ComponentryAdmin',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'saveAction'    => 'componentry_save_spacing_ajax',
				'confirmCancel' => __( 'Cancel your unsaved changes?', 'reuse-styles-for-elementor' ),
				'confirmDelete' => __( 'Delete this preset?', 'reuse-styles-for-elementor' ),
				'savedText'     => __( 'Saved.', 'reuse-styles-for-elementor' ),
				'savingText'    => __( 'Saving…', 'reuse-styles-for-elementor' ),
				'errorText'     => __( 'Could not save. Please try again.', 'reuse-styles-for-elementor' ),
			)
		);
	}

	/**
	 * Save submitted presets.
	 *
	 * @return void
	 */
	public function save() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage spacing presets.', 'reuse-styles-for-elementor' ) );
		}

		check_admin_referer( 'componentry_save_spacing' );

		Store::instance()->save_presets( $this->get_submitted_presets() );

		wp_safe_redirect( add_query_arg( 'componentry-updated', '1', admin_url( 'admin.php?page=reuse-styles-for-elementor' ) ) );
		exit;
	}

	/**
	 * Save submitted presets without a full page reload.
	 *
	 * @return void
	 */
	public function ajax_save() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You are not allowed to manage spacing presets.', 'reuse-styles-for-elementor' ) ),
				403
			);
		}

		check_ajax_referer( 'componentry_save_spacing' );

		Store::instance()->save_presets( $this->get_submitted_presets() );

		wp_send_json_success(
			array( 'message' => __( 'Saved.', 'reuse-styles-for-elementor' ) )
		);
	}

	/**
	 * Return sanitized submitted preset rows.
	 *
	 * @return array
	 */
	private function get_submitted_presets() {
		$submitted = filter_input( INPUT_POST, 'componentry_presets', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY );

		if ( ! is_array( $submitted ) ) {
			return array();
		}

		$presets = map_deep(
			$submitted,
			'sanitize_text_field'
		);

		return is_array( $presets ) ? $presets : array();
	}

	/**
	 * Render the spacing library.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$presets = array_values( Store::instance()->get_presets() );
		?>
		<div class="wrap componentry-app">
			<header class="componentry-hero">
				<div>
					<h1><?php esc_html_e( 'ReUse', 'reuse-styles-for-elementor' ); ?></h1>
					<p><?php esc_html_e( 'Create reusable Elementor spacing presets, apply them from Style → Layout, and update linked layouts from one place.', 'reuse-styles-for-elementor' ); ?></p>
					<p class="componentry-built-by">
						<?php esc_html_e( 'Built by', 'reuse-styles-for-elementor' ); ?>
						<a href="https://tekupja.com" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'TekUpJA', 'reuse-styles-for-elementor' ); ?></a>
					</p>
				</div>
				<span class="componentry-version"><?php echo esc_html( 'v' . COMPONENTRY_VERSION ); ?></span>
			</header>

			<nav class="componentry-modules" aria-label="<?php esc_attr_e( 'ReUse modules', 'reuse-styles-for-elementor' ); ?>">
				<span class="is-active"><?php esc_html_e( 'Presets', 'reuse-styles-for-elementor' ); ?></span>
				<span><?php esc_html_e( 'Components', 'reuse-styles-for-elementor' ); ?> <small><?php esc_html_e( 'Coming later', 'reuse-styles-for-elementor' ); ?></small></span>
				<span><?php esc_html_e( 'Variables', 'reuse-styles-for-elementor' ); ?> <small><?php esc_html_e( 'Coming later', 'reuse-styles-for-elementor' ); ?></small></span>
			</nav>

			<?php if ( isset( $_GET['componentry-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Spacing presets saved. Existing uses update immediately.', 'reuse-styles-for-elementor' ); ?></p>
				</div>
			<?php endif; ?>

			<section class="componentry-howto">
				<span class="componentry-step">1</span>
				<p><?php esc_html_e( 'Create a preset', 'reuse-styles-for-elementor' ); ?></p>
				<span class="componentry-arrow">→</span>
				<span class="componentry-step">2</span>
				<p><?php esc_html_e( 'In Elementor: Style → Layout, apply your preset', 'reuse-styles-for-elementor' ); ?></p>
				<span class="componentry-arrow">→</span>
				<span class="componentry-step">3</span>
				<p><?php esc_html_e( 'Reuse!', 'reuse-styles-for-elementor' ); ?></p>
			</section>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="componentry_save_spacing">
				<?php wp_nonce_field( 'componentry_save_spacing' ); ?>

				<div class="componentry-panel-heading">
					<div>
						<h2><?php esc_html_e( 'Spacing presets', 'reuse-styles-for-elementor' ); ?></h2>
						<p><?php esc_html_e( 'The first ReUse module. Blank tablet or mobile fields inherit from the larger screen.', 'reuse-styles-for-elementor' ); ?></p>
					</div>
					<button type="button" class="button button-secondary" data-add-preset><?php esc_html_e( '+ Add New', 'reuse-styles-for-elementor' ); ?></button>
				</div>

				<div class="componentry-rows" data-preset-rows>
					<?php foreach ( $presets as $index => $preset ) : ?>
						<?php $this->render_preset( $index, $preset ); ?>
					<?php endforeach; ?>
				</div>

				<div class="componentry-empty" data-empty>
					<p><?php esc_html_e( 'No spacing presets yet. Add one to create your first reusable margin and padding preset.', 'reuse-styles-for-elementor' ); ?></p>
				</div>

				<div class="componentry-savebar">
					<span><?php esc_html_e( 'A saved change affects every element linked to the preset.', 'reuse-styles-for-elementor' ); ?></span>
					<div class="componentry-save-actions">
						<button type="button" class="button button-large componentry-cancel" data-cancel><?php esc_html_e( 'Cancel', 'reuse-styles-for-elementor' ); ?></button>
						<button type="submit" class="button button-primary button-large" data-save><?php esc_html_e( 'Save', 'reuse-styles-for-elementor' ); ?></button>
					</div>
				</div>
			</form>
		</div>

		<template id="componentry-preset-template"><?php $this->render_preset( '__INDEX__', array() ); ?></template>
		<?php
	}

	/**
	 * Render one preset.
	 *
	 * @param int|string $index Row key.
	 * @param array      $preset Preset data.
	 * @return void
	 */
	private function render_preset( $index, $preset ) {
		$name    = isset( $preset['name'] ) ? $preset['name'] : '';
		$slug    = isset( $preset['slug'] ) ? $preset['slug'] : '';
		$id      = isset( $preset['id'] ) ? $preset['id'] : $slug;
		$devices = isset( $preset['devices'] ) ? $preset['devices'] : array();
		?>
		<details class="componentry-row componentry-preset" <?php echo '' === $name ? 'open' : ''; ?>>
			<summary>
				<div>
					<strong data-preset-title><?php echo esc_html( $name ? $name : __( 'New spacing preset', 'reuse-styles-for-elementor' ) ); ?></strong>
					<span class="componentry-preset-kind"><?php esc_html_e( 'Spacing', 'reuse-styles-for-elementor' ); ?></span>
				</div>
				<span class="componentry-chevron">⌄</span>
			</summary>

			<div class="componentry-preset-body">
				<div class="componentry-preset-meta">
					<label>
						<span><?php esc_html_e( 'Preset name', 'reuse-styles-for-elementor' ); ?></span>
						<input type="text" data-preset-name name="componentry_presets[<?php echo esc_attr( $index ); ?>][name]" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php esc_attr_e( 'Section Space Large', 'reuse-styles-for-elementor' ); ?>">
					</label>
					<input type="hidden" data-preset-slug name="componentry_presets[<?php echo esc_attr( $index ); ?>][slug]" value="<?php echo esc_attr( $slug ); ?>">
					<input type="hidden" name="componentry_presets[<?php echo esc_attr( $index ); ?>][id]" value="<?php echo esc_attr( $id ); ?>">
					<button type="button" class="componentry-trash" data-remove-preset aria-label="<?php esc_attr_e( 'Delete preset', 'reuse-styles-for-elementor' ); ?>" title="<?php esc_attr_e( 'Delete preset', 'reuse-styles-for-elementor' ); ?>">🗑</button>
				</div>

				<div class="componentry-device-tabs" role="tablist">
					<button type="button" class="is-active" data-device-tab="desktop">▰ <?php esc_html_e( 'Desktop', 'reuse-styles-for-elementor' ); ?></button>
					<button type="button" data-device-tab="tablet">▯ <?php esc_html_e( 'Tablet', 'reuse-styles-for-elementor' ); ?></button>
					<button type="button" data-device-tab="mobile">▯ <?php esc_html_e( 'Mobile', 'reuse-styles-for-elementor' ); ?></button>
				</div>

				<?php foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) : ?>
					<div class="componentry-device-panel <?php echo 'desktop' === $device ? 'is-active' : ''; ?>" data-device-panel="<?php echo esc_attr( $device ); ?>">
						<?php
						$device_values = isset( $devices[ $device ] ) ? $devices[ $device ] : array();
						$this->render_dimension(
							$index,
							$device,
							'margin',
							isset( $device_values['margin'] ) ? $device_values['margin'] : array()
						);
						$this->render_dimension(
							$index,
							$device,
							'padding',
							isset( $device_values['padding'] ) ? $device_values['padding'] : array()
						);
						?>
					</div>
				<?php endforeach; ?>

				<p class="componentry-unit-note">
					<?php esc_html_e( 'FX / Custom accepts values such as clamp(1rem, 4vw, 5rem). Auto is available for margin only. fr is a Grid track unit and is not valid for margin or padding.', 'reuse-styles-for-elementor' ); ?>
				</p>
			</div>
		</details>
		<?php
	}

	/**
	 * Render Elementor-style four-side controls.
	 *
	 * @param int|string $index Preset key.
	 * @param string     $device Device.
	 * @param string     $property Margin or padding.
	 * @param array      $values Saved values.
	 * @return void
	 */
	private function render_dimension( $index, $device, $property, $values ) {
		$unit   = isset( $values['unit'] ) ? $values['unit'] : 'px';
		$linked = ! empty( $values['linked'] );
		$label  = 'margin' === $property ? __( 'Margin', 'reuse-styles-for-elementor' ) : __( 'Padding', 'reuse-styles-for-elementor' );
		?>
		<div class="componentry-dimension" data-dimension>
			<div class="componentry-dimension-head">
				<strong><?php echo esc_html( $label ); ?></strong>
				<select name="componentry_presets[<?php echo esc_attr( $index ); ?>][devices][<?php echo esc_attr( $device ); ?>][<?php echo esc_attr( $property ); ?>][unit]" data-unit>
					<?php foreach ( $this->get_unit_options( $property ) as $value => $unit_label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $unit, $value ); ?>><?php echo esc_html( $unit_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="componentry-side-controls">
				<?php foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) : ?>
					<label>
						<input
							type="text"
							inputmode="<?php echo 'custom' === $unit ? 'text' : 'decimal'; ?>"
							data-side="<?php echo esc_attr( $side ); ?>"
							name="componentry_presets[<?php echo esc_attr( $index ); ?>][devices][<?php echo esc_attr( $device ); ?>][<?php echo esc_attr( $property ); ?>][<?php echo esc_attr( $side ); ?>]"
							value="<?php echo esc_attr( isset( $values[ $side ] ) ? $values[ $side ] : '' ); ?>"
							placeholder="—"
						>
						<span><?php echo esc_html( ucfirst( $side ) ); ?></span>
					</label>
				<?php endforeach; ?>
				<input type="hidden" data-linked-value name="componentry_presets[<?php echo esc_attr( $index ); ?>][devices][<?php echo esc_attr( $device ); ?>][<?php echo esc_attr( $property ); ?>][linked]" value="<?php echo $linked ? '1' : ''; ?>">
				<button type="button" class="componentry-link <?php echo $linked ? 'is-linked' : ''; ?>" data-link-sides aria-pressed="<?php echo $linked ? 'true' : 'false'; ?>" title="<?php esc_attr_e( 'Link all four values', 'reuse-styles-for-elementor' ); ?>">⛓</button>
			</div>
		</div>
		<?php
	}

	/**
	 * Units valid for each property.
	 *
	 * @param string $property Margin or padding.
	 * @return array
	 */
	private function get_unit_options( $property ) {
		$options = array(
			'px'     => 'PX',
			'%'      => '%',
			'em'     => 'EM',
			'rem'    => 'REM',
			'vw'     => 'VW',
			'vh'     => 'VH',
			'ch'     => 'CH',
			'custom' => __( 'FX / Custom', 'reuse-styles-for-elementor' ),
		);

		if ( 'margin' === $property ) {
			$options['auto'] = __( 'Auto', 'reuse-styles-for-elementor' );
		}

		return $options;
	}
}
