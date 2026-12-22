<?php
/**
 * Classic widget for sidebars and footer widget areas.
 *
 * @package Linkora
 */

namespace Linkora\Integrations;

use Linkora\Data\Store;
use Linkora\Frontend\Shortcode;

defined( 'ABSPATH' ) || exit;

final class ClassicWidget extends \WP_Widget {

	public static function register(): void {
		add_action(
			'widgets_init',
			static function () {
				register_widget( self::class );
			}
		);
	}

	public function __construct() {
		parent::__construct(
			'linkora_widget',
			__( 'Linkora Links', 'linkora-smart-contact-social-links' ),
			array(
				'description'                 => __( 'Your Linkora contact and social links.', 'linkora-smart-contact-social-links' ),
				'customize_selective_refresh' => true,
				'show_instance_in_rest'       => true,
			)
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array $args     Sidebar arguments.
	 * @param array $instance Settings.
	 */
	public function widget( $args, $instance ): void {
		$html = Shortcode::render(
			array(
				'id'      => (int) ( $instance['widget_id'] ?? 0 ),
				'layout'  => (string) ( $instance['layout'] ?? '' ),
				'display' => (string) ( $instance['display'] ?? '' ),
			)
		);
		if ( '' === $html ) {
			return;
		}
		$title = apply_filters( 'widget_title', (string) ( $instance['title'] ?? '' ), $instance, $this->id_base );

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.
		if ( '' !== $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Renderer.
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Settings.
	 */
	public function form( $instance ): string {
		$title   = (string) ( $instance['title'] ?? '' );
		$current = (int) ( $instance['widget_id'] ?? 0 );
		$layout  = (string) ( $instance['layout'] ?? '' );
		$display = (string) ( $instance['display'] ?? '' );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'linkora-smart-contact-social-links' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'widget_id' ) ); ?>"><?php esc_html_e( 'Linkora widget', 'linkora-smart-contact-social-links' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'widget_id' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'widget_id' ) ); ?>">
				<?php foreach ( Store::widgets() as $w ) : ?>
					<option value="<?php echo (int) $w['id']; ?>" <?php selected( $current, (int) $w['id'] ); ?>><?php echo esc_html( $w['name'] . ' (#' . $w['id'] . ')' ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'layout' ) ); ?>"><?php esc_html_e( 'Layout', 'linkora-smart-contact-social-links' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'layout' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'layout' ) ); ?>">
				<option value="" <?php selected( $layout, '' ); ?>><?php esc_html_e( 'Widget default', 'linkora-smart-contact-social-links' ); ?></option>
				<option value="row" <?php selected( $layout, 'row' ); ?>><?php esc_html_e( 'Row', 'linkora-smart-contact-social-links' ); ?></option>
				<option value="column" <?php selected( $layout, 'column' ); ?>><?php esc_html_e( 'Column', 'linkora-smart-contact-social-links' ); ?></option>
				<option value="grid" <?php selected( $layout, 'grid' ); ?>><?php esc_html_e( 'Grid', 'linkora-smart-contact-social-links' ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'display' ) ); ?>"><?php esc_html_e( 'Show', 'linkora-smart-contact-social-links' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'display' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'display' ) ); ?>">
				<option value="" <?php selected( $display, '' ); ?>><?php esc_html_e( 'Widget default', 'linkora-smart-contact-social-links' ); ?></option>
				<option value="icon" <?php selected( $display, 'icon' ); ?>><?php esc_html_e( 'Icons only', 'linkora-smart-contact-social-links' ); ?></option>
				<option value="icon_label" <?php selected( $display, 'icon_label' ); ?>><?php esc_html_e( 'Icons with labels', 'linkora-smart-contact-social-links' ); ?></option>
			</select>
		</p>
		<?php
		return '';
	}

	/**
	 * Sanitises settings.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 */
	public function update( $new_instance, $old_instance ): array {
		return array(
			'title'     => sanitize_text_field( (string) ( $new_instance['title'] ?? '' ) ),
			'widget_id' => absint( $new_instance['widget_id'] ?? 0 ),
			'layout'    => in_array( $new_instance['layout'] ?? '', array( 'row', 'column', 'grid' ), true ) ? $new_instance['layout'] : '',
			'display'   => in_array( $new_instance['display'] ?? '', array( 'icon', 'icon_label' ), true ) ? $new_instance['display'] : '',
		);
	}
}
