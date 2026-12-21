<?php

namespace AGU\MapSwap_For_TEC;

use TEC\Common\Admin\Entities\Div;
use TEC\Common\Admin\Entities\Heading;
use TEC\Common\Admin\Entities\Paragraph;
use TEC\Common\Admin\Entities\Plain_Text;
use Tribe\Utils\Element_Classes as Classes;
use Tribe\Utils\Element_Attributes as Attributes;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Settings {
	/**
	 * Option prefix for storing settings.
	 *
	 * @since 1.0.0
	 *
	 * @var string
	 */
	const OPTION_PREFIX = 'mapswap_for_tec_';

	/**
	 * Hook common actions.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function hook(): void {
		add_filter( 'tec_events_settings_display_maps_section', [ $this, 'add_settings' ], 100 );
		add_filter( 'plugin_action_links_mapswap-for-the-events-calendar/mapswap-for-the-events-calendar.php', [ $this, 'add_action_links' ] );
	}

	/**
	 * Add a "Settings" link to the plugin action links on the Plugins page.
	 *
	 * @since 1.1.0
	 *
	 * @param array $links Existing plugin action links.
	 *
	 * @return array Modified plugin action links.
	 */
	public function add_action_links( array $links ): array {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'edit.php?post_type=tribe_events&page=tec-events-settings&tab=display-maps-tab#osm-settings' ) ),
			esc_html__( 'Settings', 'mapswap-for-the-events-calendar' )
		);

		$links[] = $settings_link;

		return $links;
	}

	/**
	 * Adds a new section of fields to Events > Settings > Display tab > Maps subtab.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Added a setting to enable/disable the plugin functionality.
	 *              Added placeholders for some the settings.
	 *
	 * @return array
	 */
	public function add_new_settings_fields(): array {
		$header = [
			Settings::OPTION_PREFIX . 'osm-header-block' => ( new Div( new Classes( [
				'tec-settings-form__header-block',
				'tec-settings-form__header-block--horizontal'
			] ) ) )->add_children(
				[
					new Heading(
						_x( 'OpenStreetMap', 'OpenStreetMap settings header', 'mapswap-for-the-events-calendar' ),
						2,
						new Classes( [ 'tec-settings-form__section-header' ] ),
						new Attributes( [ 'id' => 'osm-settings' ] ),
					),
					( new Paragraph( new Classes( [ 'tec-settings-form__section-description' ] ) ) )->add_child(
						new Plain_Text(
							__(
								'These are the settings for OpenStreetMap.',
								'mapswap-for-the-events-calendar'
							)
						)
					),
				]
			)
		];

		$fields_general = [
			Settings::OPTION_PREFIX . 'title_general'  => [
				'type' => 'html',
				'html' => '<h3 class="tec-settings-form__section-header tec-settings-form__section-header--sub">' . esc_html__( 'General', 'mapswap-for-the-events-calendar' ) . '</h3>',
			],
			Settings::OPTION_PREFIX . 'general_enable' => [
				'type'            => 'checkbox_bool',
				'label'           => esc_html_x( 'Enable OpenStreetMap', 'option label', 'mapswap-for-the-events-calendar' ),
				'tooltip'         => esc_html__( 'Check to use OpenStreetMap instead of Google Maps.', 'mapswap-for-the-events-calendar' ),
				'validation_type' => 'boolean',
			],
		];

		$fields_single = [
			Settings::OPTION_PREFIX . 'title_single'                => [
				'type' => 'html',
				'html' => '<h3 class="tec-settings-form__section-header tec-settings-form__section-header--sub">' . esc_html__( 'Single Event Page', 'mapswap-for-the-events-calendar' ) . '</h3>',
			],
			Settings::OPTION_PREFIX . 'click_to_load_single'        => [
				'type'            => 'checkbox_bool',
				'label'           => esc_html_x( 'Load the map on click', 'option label', 'mapswap-for-the-events-calendar' ),
				'tooltip'         => esc_html__( 'Show a "Show the map" button instead of the map. Nothing is loaded from OpenStreetMap or the Leaflet library CDN until the visitor clicks it, so no IP address is sent to them without consent (GDPR).', 'mapswap-for-the-events-calendar' ),
				'validation_type' => 'boolean',
			],
			Settings::OPTION_PREFIX . 'zoom_control_single'         => [
				'type'            => 'checkbox_bool',
				'label'           => esc_html_x( 'Enable zoom control', 'option label', 'mapswap-for-the-events-calendar' ),
				'tooltip'         => esc_html__( 'Check to enable zoom control buttons on the map.', 'mapswap-for-the-events-calendar' ),
				'validation_type' => 'boolean',
			],
			Settings::OPTION_PREFIX . 'zoom_level_single'           => [
				'type'            => 'text',
				'label'           => esc_html_x( 'Default zoom level', 'option label', 'mapswap-for-the-events-calendar' ),
				'tooltip'         => esc_html__( '0 = zoomed out; 18 = zoomed in. Default: 15', 'mapswap-for-the-events-calendar' ),
				'size'            => 'small',
				'validation_type' => 'number_or_percent',
				'can_be_empty'    => true,
				'placeholder'     => '15',
			],
			Settings::OPTION_PREFIX . 'map_container_height_single' => [
				'type'            => 'text',
				'label'           => esc_html_x( 'Default height of map', 'option label', 'mapswap-for-the-events-calendar' ),
				'tooltip'         => esc_html__( 'Defaults to 250px when left empty.', 'mapswap-for-the-events-calendar' ) . $this->get_tooltip_note(),
				'size'            => 'small',
				'validation_type' => 'number_or_percent',
				'can_be_empty'    => true,
				'placeholder'     => '250',
			],
			Settings::OPTION_PREFIX . 'map_container_width_single'  => [
				'type'            => 'text',
				'label'           => esc_html_x( 'Default width of map', 'option label', 'mapswap-for-the-events-calendar' ),
				'tooltip'         => esc_html__( 'Defaults to 250px when left empty.', 'mapswap-for-the-events-calendar' ) . $this->get_tooltip_note(),
				'size'            => 'small',
				'validation_type' => 'number_or_percent',
				'can_be_empty'    => true,
				'placeholder'     => '250'
			],
		];

		$fields_general = tribe( 'settings' )->wrap_section_content( 'tec-events-settings-calendar-maps-osm-general', $fields_general );
		$fields_single  = tribe( 'settings' )->wrap_section_content( 'tec-events-settings-calendar-maps-osm-single', $fields_single );

		return array_merge( $header, $fields_general, $fields_single );
	}

	/**
	 * Add the plugin's settings.
	 *
	 * @param array $settings Array of settings.
	 *
	 * @return array
	 */
	public function add_settings( array $settings ): array {
		// Add a new heading to the maps settings.
		$new_maps_header = [
			'tec-settings-form__header-block' => ( new Div( new Classes( [
				'tec-settings-form__header-block',
				'tec-settings-form__header-block--horizontal'
			] ) ) )->add_children(
				[
					new Heading(
						_x( 'Maps', 'Maps display settings header', 'mapswap-for-the-events-calendar' ),
						2,
						new Classes( [ 'tec-settings-form__section-header' ] )
					),
					( new Paragraph( new Classes( [ 'tec-settings-form__section-description' ] ) ) )->add_child(
						new Plain_Text(
							__(
								'The settings below control the display of maps for your events.',
								'mapswap-for-the-events-calendar'
							)
						)
					),
				]
			),
		];

		// Change the formating of the original title. Adds the 'tec-settings-form__section-header--sub' class.
		$settings['tribe-google-maps-settings-title']['html'] = '<h3 id="tec-settings-events-settings-display-maps" class="tec-settings-form__section-header tec-settings-form__section-header--sub">General</h3>';

		// Wrap the original settings in a section.
		$settings = tribe( 'settings' )->wrap_section_content( 'tec-settings-events-settings-display-maps', $settings );

		// Merge all the settings. (New header, TEC settings, OSM settings)
		$new_settings = array_merge( $new_maps_header, $settings, $this->add_new_settings_fields() );

		return $new_settings;
	}

	/**
	 * @return string
	 */
	public static function get_tooltip_note(): string {
		$tooltip = '<br>';
		$tooltip .= '<em>';
		$tooltip .= esc_html__( 'The actual dimensions can be limited by the styling of the container.', 'mapswap-for-the-events-calendar' );
		$tooltip .= '</em>';

		return $tooltip;
	}

}
