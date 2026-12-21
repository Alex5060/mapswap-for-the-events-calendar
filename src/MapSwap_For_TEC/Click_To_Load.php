<?php

namespace AGU\MapSwap_For_TEC;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Loads the map only after the visitor clicks.
 *
 * Until then, the page makes no request to a third-party server for the map:
 * the Leaflet library and stylesheet, which the Leaflet Map plugin loads from a
 * CDN by default, and the OpenStreetMap tiles. Useful where a consent is
 * required before sending the visitor's IP address to them (GDPR).
 *
 * The map is rendered as usual, then kept in a <template> element. The assets
 * the shortcode enqueued are dequeued and loaded by a small script on click.
 *
 * @since TBD
 */
class Click_To_Load {
	/**
	 * Handle of the script and the stylesheet of the placeholder.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	const HANDLE = 'mapswap-for-tec-click-to-load';

	/**
	 * Hook the actions.
	 *
	 * @since TBD
	 *
	 * @return void
	 */
	public function hook(): void {
		add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ] );
	}

	/**
	 * Tells whether the maps load on click.
	 *
	 * @since TBD
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {
		$enabled = tribe_is_truthy( mapswap_get_option( Settings::OPTION_PREFIX . 'click_to_load_single', false ) );

		/**
		 * Filters whether the map of single events and venues loads on click.
		 *
		 * @since TBD
		 *
		 * @param bool $enabled Whether the map loads on click. Default from the settings.
		 */
		return (bool) apply_filters( 'mapswap_for_tec_click_to_load', $enabled );
	}

	/**
	 * Registers the placeholder assets, and loads the stylesheet in the head of
	 * single events and venues to avoid a flash of unstyled placeholder.
	 *
	 * @since TBD
	 *
	 * @return void
	 */
	public function register_assets(): void {
		$plugin = Plugin::get();

		wp_register_style(
			self::HANDLE,
			$plugin->plugin_url . 'src/resources/css/click-to-load.css',
			[],
			(string) filemtime( $plugin->plugin_path . 'src/resources/css/click-to-load.css' )
		);

		wp_register_script(
			self::HANDLE,
			$plugin->plugin_url . 'src/resources/js/click-to-load.js',
			[],
			(string) filemtime( $plugin->plugin_path . 'src/resources/js/click-to-load.js' ),
			true
		);

		if ( self::is_enabled() && is_singular( [ 'tribe_events', 'tribe_venue' ] ) ) {
			wp_enqueue_style( self::HANDLE );
		}
	}

	/**
	 * Renders the map shortcode behind a "Show the map" button.
	 *
	 * @since TBD
	 *
	 * @param string $shortcode The Leaflet Map shortcode.
	 * @param string $width     Map width, in pixels or with a unit.
	 * @param string $height    Map height, in pixels or with a unit.
	 *
	 * @return string
	 */
	public static function render( string $shortcode, string $width, string $height ): string {
		$scripts_before = wp_scripts()->queue;
		$styles_before  = wp_styles()->queue;

		$map = do_shortcode( $shortcode );

		$assets = [
			'scripts' => self::take_assets( wp_scripts(), $scripts_before ),
			'styles'  => self::take_assets( wp_styles(), $styles_before ),
		];

		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );

		/**
		 * Filters the text shown before the map is loaded.
		 *
		 * @since TBD
		 *
		 * @param string $text The text.
		 */
		$text = (string) apply_filters(
			'mapswap_for_tec_click_to_load_text',
			__( 'The map is provided by OpenStreetMap. Showing it sends your IP address to their servers.', 'mapswap-for-the-events-calendar' )
		);

		/**
		 * Filters the label of the button that loads the map.
		 *
		 * @since TBD
		 *
		 * @param string $label The label.
		 */
		$label = (string) apply_filters(
			'mapswap_for_tec_click_to_load_button',
			__( 'Show the map', 'mapswap-for-the-events-calendar' )
		);

		return sprintf(
			'<div class="mapswap-click-to-load" style="%1$s" data-mapswap-assets="%2$s" data-mapswap-error="%3$s">' .
				'<div class="mapswap-click-to-load__notice">' .
					'<p class="mapswap-click-to-load__text">%4$s</p>' .
					'<button type="button" class="mapswap-click-to-load__button">%5$s</button>' .
				'</div>' .
				'<template class="mapswap-click-to-load__map">%6$s</template>' .
			'</div>',
			esc_attr( 'width:' . self::css_length( $width ) . ';min-height:' . self::css_length( $height ) ),
			esc_attr( (string) wp_json_encode( $assets ) ),
			esc_attr__( 'The map could not be loaded.', 'mapswap-for-the-events-calendar' ),
			esc_html( $text ),
			esc_html( $label ),
			$map
		);
	}

	/**
	 * Dequeues the assets enqueued since a snapshot of the queue, and returns
	 * them with their missing dependencies, in loading order.
	 *
	 * @since TBD
	 *
	 * @param \WP_Dependencies $dependencies Scripts or styles.
	 * @param string[]         $before       Queue before the map was rendered.
	 *
	 * @return array<int, array<string, string>>
	 */
	private static function take_assets( \WP_Dependencies $dependencies, array $before ): array {
		$new     = array_values( array_diff( $dependencies->queue, $before ) );
		$ordered = [];

		foreach ( $new as $handle ) {
			self::add_asset( $dependencies, $handle, $before, $ordered );
		}

		foreach ( $new as $handle ) {
			$dependencies->dequeue( $handle );
		}

		return array_values( $ordered );
	}

	/**
	 * Adds an asset after its dependencies, unless the page loads it anyway.
	 *
	 * @since TBD
	 *
	 * @param \WP_Dependencies                      $dependencies Scripts or styles.
	 * @param string                                $handle       Handle.
	 * @param string[]                              $before       Queue before the map was rendered.
	 * @param array<string, array<string, string>> $ordered      Assets, keyed by handle.
	 *
	 * @return void
	 */
	private static function add_asset( \WP_Dependencies $dependencies, string $handle, array $before, array &$ordered ): void {
		if (
			isset( $ordered[ $handle ] )
			|| in_array( $handle, $before, true )
			|| $dependencies->query( $handle, 'done' )
			|| ! isset( $dependencies->registered[ $handle ] )
		) {
			return;
		}

		$item = $dependencies->registered[ $handle ];

		foreach ( (array) $item->deps as $dependency ) {
			self::add_asset( $dependencies, $dependency, $before, $ordered );
		}

		$is_style = $dependencies instanceof \WP_Styles;
		$after    = $dependencies->get_data( $handle, 'after' );

		$ordered[ $handle ] = [
			'handle' => $handle,
			'src'    => self::get_src( $dependencies, $item ),
			'after'  => is_array( $after ) ? implode( "\n", array_filter( $after, 'is_string' ) ) : '',
		];

		if ( ! $is_style ) {
			$data   = $dependencies->get_data( $handle, 'data' );
			$inline = $dependencies->get_data( $handle, 'before' );

			$ordered[ $handle ]['before'] = trim(
				( is_string( $data ) ? $data : '' ) . "\n" .
				( is_array( $inline ) ? implode( "\n", array_filter( $inline, 'is_string' ) ) : '' )
			);
		}
	}

	/**
	 * Returns the full URL of an asset, as WordPress would print it.
	 *
	 * @since TBD
	 *
	 * @param \WP_Dependencies    $dependencies Scripts or styles.
	 * @param \_WP_Dependency     $item         Asset.
	 *
	 * @return string Empty for a handle that only groups dependencies.
	 */
	private static function get_src( \WP_Dependencies $dependencies, \_WP_Dependency $item ): string {
		if ( ! $item->src ) {
			return '';
		}

		$src = (string) $item->src;

		if ( ! preg_match( '|^(https?:)?//|', $src ) && ! ( $dependencies->content_url && str_starts_with( $src, $dependencies->content_url ) ) ) {
			$src = $dependencies->base_url . $src;
		}

		$version = false === $item->ver ? $dependencies->default_version : $item->ver;

		if ( $version ) {
			$src = add_query_arg( 'ver', $version, $src );
		}

		$filter = $dependencies instanceof \WP_Styles ? 'style_loader_src' : 'script_loader_src';

		/** This filter is documented in wp-includes/class-wp-scripts.php and class-wp-styles.php */
		return esc_url_raw( (string) apply_filters( $filter, $src, $item->handle ) );
	}

	/**
	 * Adds `px` to a number.
	 *
	 * @since TBD
	 *
	 * @param string $length Length from the settings.
	 *
	 * @return string
	 */
	private static function css_length( string $length ): string {
		$length = trim( $length );

		return is_numeric( $length ) ? $length . 'px' : $length;
	}
}
