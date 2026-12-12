<?php
/**
 * Classic widget: today's prayer times.
 *
 * @package Salat_Times
 */

defined( 'ABSPATH' ) || exit;

/**
 * Salat Times widget.
 */
class Salat_Times_Widget extends WP_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'salat_times_widget',
			__( 'Salat Times', 'salat-times' ),
			array(
				'description'                 => __( "Today's prayer times, with the next prayer highlighted.", 'salat-times' ),
				'customize_selective_refresh' => true,
				'show_instance_in_rest'       => true,
			)
		);
	}

	/**
	 * Widget defaults.
	 *
	 * @return array
	 */
	private static function defaults() {
		return array(
			'title'  => __( 'Salat Times', 'salat-times' ),
			'layout' => '',
			'scheme' => '',
			'lang'   => '',
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array $args     Sidebar arguments.
	 * @param array $instance Widget settings.
	 */
	public function widget( $args, $instance ) {
		$instance = array_merge( self::defaults(), (array) $instance );
		$title    = apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base );

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		if ( '' !== (string) $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		}
		echo Salat_Times::instance()->render_times( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
			array(
				'layout' => $instance['layout'],
				'scheme' => $instance['scheme'],
				'lang'   => $instance['lang'],
			)
		);
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Widget settings.
	 * @return string
	 */
	public function form( $instance ) {
		$instance = array_merge( self::defaults(), (array) $instance );
		$fields   = array(
			'layout' => array( __( 'Layout:', 'salat-times' ), salat_times_layout_names() ),
			'scheme' => array( __( 'Colours:', 'salat-times' ), salat_times_scheme_names() ),
			'lang'   => array( __( 'Language:', 'salat-times' ), wp_list_pluck( salat_times_language_presets(), 'name' ) ),
		);
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'salat-times' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['title'] ); ?>">
		</p>
		<?php foreach ( $fields as $key => $field ) : ?>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( $key ) ); ?>"><?php echo esc_html( $field[0] ); ?></label>
				<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( $key ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( $key ) ); ?>">
					<option value="" <?php selected( $instance[ $key ], '' ); ?>><?php esc_html_e( 'As in settings', 'salat-times' ); ?></option>
					<?php foreach ( $field[1] as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $instance[ $key ], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
		<?php endforeach; ?>
		<p class="description">
			<?php
			printf(
				/* translators: %s: link to the settings page */
				esc_html__( 'Location and calculation: %s.', 'salat-times' ),
				'<a href="' . esc_url( admin_url( 'options-general.php?page=salat-times' ) ) . '">' . esc_html__( 'Settings > Salat Times', 'salat-times' ) . '</a>'
			);
			?>
		</p>
		<?php
		return '';
	}

	/**
	 * Save settings.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$lang = isset( $new_instance['lang'] ) ? sanitize_key( $new_instance['lang'] ) : '';
		return array(
			'title'  => isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '',
			'layout' => isset( $new_instance['layout'] ) && in_array( $new_instance['layout'], Salat_Times::LAYOUTS, true ) ? $new_instance['layout'] : '',
			'scheme' => isset( $new_instance['scheme'] ) && in_array( $new_instance['scheme'], Salat_Times::SCHEMES, true ) ? $new_instance['scheme'] : '',
			'lang'   => isset( salat_times_language_presets()[ $lang ] ) ? $lang : '',
		);
	}
}
