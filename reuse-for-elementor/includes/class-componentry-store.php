<?php
/**
 * Spacing preset storage and CSS generation.
 *
 * @package Componentry
 */

namespace Componentry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Store {

	const OPTION_PRESETS = 'elementor_reuse_spacing_presets';
	const LEGACY_OPTION_PRESETS = 'componentry_spacing_presets';

	/**
	 * Singleton instance.
	 *
	 * @var Store|null
	 */
	private static $instance = null;

	/**
	 * Supported measurement units.
	 *
	 * @var array
	 */
	private $units = array( 'px', '%', 'em', 'rem', 'vw', 'vh', 'ch', 'auto', 'custom' );

	/**
	 * Get the store instance.
	 *
	 * @return Store
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register runtime styles.
	 */
	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 30 );
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'enqueue_styles' ), 30 );
	}

	/**
	 * Return saved presets.
	 *
	 * @return array
	 */
	public function get_presets() {
		$presets = get_option( self::OPTION_PRESETS, null );

		if ( null === $presets ) {
			$presets = get_option( self::LEGACY_OPTION_PRESETS, array() );
		}

		return is_array( $presets ) ? $presets : array();
	}

	/**
	 * Save sanitized spacing presets.
	 *
	 * @param array $rows Submitted rows.
	 * @return void
	 */
	public function save_presets( $rows ) {
		$clean = array();

		foreach ( $rows as $row ) {
			$name = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
			$slug = isset( $row['slug'] ) ? sanitize_title( $row['slug'] ) : sanitize_title( $name );
			$id   = isset( $row['id'] ) ? sanitize_key( $row['id'] ) : '';

			if ( ! $name || ! $slug ) {
				continue;
			}

			if ( ! $id ) {
				$id = substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 12 );
			}

			$preset = array(
				'name'    => $name,
				'slug'    => $slug,
				'id'      => $id,
				'devices' => array(),
			);

			foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) {
				foreach ( array( 'margin', 'padding' ) as $property ) {
					$submitted = isset( $row['devices'][ $device ][ $property ] ) && is_array( $row['devices'][ $device ][ $property ] )
						? $row['devices'][ $device ][ $property ]
						: array();

					$unit = isset( $submitted['unit'] ) ? strtolower( sanitize_text_field( $submitted['unit'] ) ) : 'px';
					if ( ! in_array( $unit, $this->units, true ) ) {
						$unit = 'px';
					}

					$values = array(
						'unit'   => $unit,
						'linked' => ! empty( $submitted['linked'] ) ? '1' : '',
					);

					foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
						$values[ $side ] = isset( $submitted[ $side ] )
							? $this->sanitize_spacing_value( $submitted[ $side ], $unit )
							: '';
					}

					$preset['devices'][ $device ][ $property ] = $values;
				}
			}

			$clean[ $id ] = $preset;
		}

		update_option( self::OPTION_PRESETS, $clean, false );
	}

	/**
	 * Sanitize one spacing input.
	 *
	 * @param string $value Submitted value.
	 * @param string $unit Selected unit.
	 * @return string
	 */
	private function sanitize_spacing_value( $value, $unit ) {
		$value = trim( wp_strip_all_tags( (string) $value ) );

		if ( '' === $value ) {
			return '';
		}

		if ( 'auto' === $unit ) {
			return 'auto';
		}

		if ( 'custom' === $unit ) {
			$value = preg_replace( '/[{};<>]/', '', $value );
			$value = preg_replace( '/url\s*\(|expression\s*\(|@import/i', '', $value );
			return trim( $value );
		}

		return preg_match( '/^-?(?:\d+|\d*\.\d+)$/', $value ) ? $value : '';
	}

	/**
	 * Register generated preset CSS.
	 *
	 * @return void
	 */
	public function enqueue_styles() {
		wp_register_style( 'componentry-spacing', false, array(), COMPONENTRY_VERSION );
		wp_enqueue_style( 'componentry-spacing' );
		wp_add_inline_style( 'componentry-spacing', $this->generate_css() );
	}

	/**
	 * Compile all presets.
	 *
	 * @return string
	 */
	public function generate_css() {
		$css = '';

		foreach ( $this->get_presets() as $slug => $preset ) {
			$preset_id = isset( $preset['id'] ) ? $preset['id'] : $slug;
			$class    = '.reuse-' . sanitize_html_class( $preset_id );
			$selector = $class . $class;
			$devices  = isset( $preset['devices'] ) ? $preset['devices'] : array();
			$desktop  = isset( $devices['desktop'] ) ? $this->compile_device( $devices['desktop'] ) : '';
			$tablet   = isset( $devices['tablet'] ) ? $this->compile_device( $devices['tablet'] ) : '';
			$mobile   = isset( $devices['mobile'] ) ? $this->compile_device( $devices['mobile'] ) : '';

			if ( $desktop ) {
				$css .= $selector . '{' . $desktop . '}';
			}
			if ( $tablet ) {
				$css .= '@media(max-width:1024px){' . $selector . '{' . $tablet . '}}';
			}
			if ( $mobile ) {
				$css .= '@media(max-width:767px){' . $selector . '{' . $mobile . '}}';
			}
		}

		return $css;
	}

	/**
	 * Compile margin and padding for one breakpoint.
	 *
	 * @param array $device Device settings.
	 * @return string
	 */
	private function compile_device( $device ) {
		$css = '';

		foreach ( array( 'margin', 'padding' ) as $property ) {
			if ( empty( $device[ $property ] ) ) {
				continue;
			}

			$settings = $device[ $property ];
			$unit     = isset( $settings['unit'] ) ? $settings['unit'] : 'px';

			foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
				if ( ! isset( $settings[ $side ] ) || '' === $settings[ $side ] ) {
					continue;
				}

				if ( 'auto' === $unit ) {
					if ( 'margin' === $property ) {
						$value = 'auto';
					} else {
						continue;
					}
				} elseif ( 'custom' === $unit ) {
					$value = $settings[ $side ];
				} else {
					$value = $settings[ $side ] . $unit;
				}

				$css .= $property . '-' . $side . ':' . $value . ';';
			}
		}

		return $css;
	}
}
