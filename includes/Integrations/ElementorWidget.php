<?php
/**
 * Elementor widget. Loaded only when Elementor is active.
 *
 * @package Linkora
 */

namespace Linkora\Integrations;

use Linkora\Data\Platforms;
use Linkora\Data\Store;
use Linkora\Frontend\Shortcode;

defined( 'ABSPATH' ) || exit;

final class ElementorWidget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'linkora_links';
	}

	public function get_title() {
		return __( 'Linkora Links', 'linkora-smart-contact-social-links' );
	}

	public function get_icon() {
		return 'eicon-social-icons';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array( 'linkora', 'contact', 'social', 'whatsapp', 'links' );
	}

	public function get_style_depends() {
		return array( 'linkora' );
	}

	protected function register_controls() {
		$widgets = array( '0' => __( 'First widget', 'linkora-smart-contact-social-links' ) );
		foreach ( Store::widgets() as $w ) {
			$widgets[ (string) $w['id'] ] = $w['name'] . ' (#' . $w['id'] . ')';
		}
		$categories = array( '' => __( 'Widget default', 'linkora-smart-contact-social-links' ) ) + Platforms::categories();

		$this->start_controls_section( 'content', array( 'label' => __( 'Linkora', 'linkora-smart-contact-social-links' ) ) );

		$this->add_control(
			'widget_id',
			array(
				'label'   => __( 'Linkora widget', 'linkora-smart-contact-social-links' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $widgets,
				'default' => '0',
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'linkora-smart-contact-social-links' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''       => __( 'Widget default', 'linkora-smart-contact-social-links' ),
					'row'    => __( 'Row', 'linkora-smart-contact-social-links' ),
					'column' => __( 'Column', 'linkora-smart-contact-social-links' ),
					'grid'   => __( 'Grid', 'linkora-smart-contact-social-links' ),
				),
				'default' => '',
			)
		);
		$this->add_control(
			'display',
			array(
				'label'   => __( 'Show', 'linkora-smart-contact-social-links' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''           => __( 'Widget default', 'linkora-smart-contact-social-links' ),
					'icon'       => __( 'Icons only', 'linkora-smart-contact-social-links' ),
					'icon_label' => __( 'Icons with labels', 'linkora-smart-contact-social-links' ),
				),
				'default' => '',
			)
		);
		$this->add_control(
			'alignment',
			array(
				'label'   => __( 'Alignment', 'linkora-smart-contact-social-links' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''       => __( 'Widget default', 'linkora-smart-contact-social-links' ),
					'left'   => __( 'Left', 'linkora-smart-contact-social-links' ),
					'center' => __( 'Center', 'linkora-smart-contact-social-links' ),
					'right'  => __( 'Right', 'linkora-smart-contact-social-links' ),
				),
				'default' => '',
			)
		);
		$this->add_control(
			'category',
			array(
				'label'   => __( 'Only this category', 'linkora-smart-contact-social-links' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $categories,
				'default' => '',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = Shortcode::render(
			array(
				'id'       => (int) ( $s['widget_id'] ?? 0 ),
				'layout'   => (string) ( $s['layout'] ?? '' ),
				'display'  => (string) ( $s['display'] ?? '' ),
				'align'    => (string) ( $s['alignment'] ?? '' ),
				'category' => (string) ( $s['category'] ?? '' ),
			)
		);
		if ( '' === $html && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$html = '<p>' . esc_html__( 'Linkora: no enabled links to show yet.', 'linkora-smart-contact-social-links' ) . '</p>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Renderer.
	}
}
