<?php
/**
 * Plugin admin new shortcode table functions
 *
 * @package    WordPress
 * @subpackage Multiple Products to Cart for WooCommerce
 * @since      8.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'MPC_Admin_New_Shortcode' ) ) {

	/**
	 * Plugin admin new shortcode table class
	 */
	class MPC_Admin_New_Shortcode {

		/**
		 * Pro plugin status
		 *
		 * @var string
		 */
		private static $pro_state;

		/**
		 * Saved shortcode attributes
		 *
		 * @var array
		 */
		private static $atts = array();

		/**
		 * Current CPT post id
		 *
		 * @var int
		 */
		private static $cpt_id;

		/**
		 * Admin notice available right now.
		 *
		 * @var array
		 */
		private static $notice = array();

		/**
		 * Initialize shortcode form
		 *
		 * @param string $pro_state Pro state.
		 * @param string $notice    Current notice.
		 */
		public static function init_new_table( $pro_state, $notice ) {
			self::$pro_state = $pro_state;
			self::$notice    = $notice;

			self::setup_table();
			error_log( 'setting up table ' . self::$cpt_id );
			error_log( print_r( $_GET, true ) );

			$title = empty( self::$cpt_id ) ? MPC_Core_Data::get_new_table()[0]['section'] : __( 'Edit Product Table', 'multiple-products-to-cart-for-woocommerce' );
			?>
			<div class="mpcdp_settings_section">
				<div class="mpcdp_settings_section_title">
					<?php echo esc_html( $title ); ?>
				</div>
				<?php self::display_shotcode_section(); ?>
				<?php self::render_fields(); ?>
			</div>
			<?php
		}

		/**
		 * Display shortcode with action buttons inside of the edit table page
		 */
		private static function display_shotcode_section() {
			$table_id = isset( self::$notice['table_id'] ) && ! empty( self::$notice['table_id'] ) ? self::$notice['table_id'] : self::$cpt_id;
			if ( empty( $table_id ) ) {
				error_log( 'new shortcode, empty table id' );
				return;
			}
			
			$table_id = get_post_meta( $table_id, 'table_id', true );
			$table    = empty( $table_id ) ? '' : " table=\"{$table_id}\"";

			error_log( 'table id ' . $table . ', cpt id ' . self::$cpt_id . ', final table id ' . $table_id );
			
			$delete = admin_url( 'admin.php?page=mpc-shortcodes' );
			$nonce  = wp_create_nonce( 'mpc_option_tab' );
			?>
			<div class="mpcdp_settings_toggle mpcdp_container mpc-shortcode">
				<div class="mpcdp_settings_option visible">
					<div class="mpcdp_row">
						<div class="mpcdp_settings_option_description col-md-12">
							<div class="mpcdp_option_label"><?php echo esc_html__( 'Shortcode', 'multiple-products-to-cart-for-woocommerce' ); ?></div>
						</div>
					</div>
					<div class="mpcdp_row">
						<div class="mpcdp_settings_option_description col-md-12">
							<textarea class="mpc-opt-sc" readonly >[woo-multi-cart<?php echo esc_html( $table ); ?>]</textarea>
						</div>
						<div class="mpcdp_settings_option_field mpcdp_settings_option_field_text col-md-4 mpc-sc-btns">
							<span class="mpc-opt-sc-btn copy">
								<span class="dashicons dashicons-admin-page"></span>
								<span class="mpc-sc-label"><?php echo esc_html__( 'Copy', 'multiple-products-to-cart-for-woocommerce' ); ?></span>
							</span>
							<a class="mpc-opt-sc-btn delete" href="<?php echo esc_url( $delete . '&tab=all-tables&mpcscdlt=' . esc_attr( self::$cpt_id ) . '&nonce=' . $nonce ); ?>">
								<span class="dashicons dashicons-trash"></span>
								<span class="mpc-sc-label"><?php echo esc_html__( 'Delete', 'multiple-products-to-cart-for-woocommerce' ); ?></span>
							</a>
						</div>
					</div>
				</div>
			</div>
			<?php
		}

		/**
		 * Prepare shortcode ready for displaying all fields
		 */
		private static function setup_table() {
			self::$cpt_id = isset( $_GET['mpctable'] ) && isset( $_GET['nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['nonce'] ) ), 'mpc_option_tab' ) ? sanitize_key( wp_unslash( $_GET['mpctable'] ) ) : '';

			error_log( '[setup] cpt id ' . self::$cpt_id );
			if ( empty( self::$cpt_id ) ) {
				return;
			}

			// support for legacy code added here too.
			$shortcode = get_post_status( (int) self::$cpt_id ) ? get_post_meta( (int) self::$cpt_id, 'shortcode', true ) : get_option( 'mpcasc_code' . self::$cpt_id );
			if ( empty( $shortcode ) ) {
				return;
			}

			$shortcode = str_replace( '[', '', $shortcode );
			$shortcode = str_replace( ']', '', $shortcode );
			$shortcode = str_replace( 'woo-multi-cart', '', $shortcode );

			self::$atts = ! empty( $shortcode ) && strlen( $shortcode ) > 10 ? shortcode_parse_atts( $shortcode ) : array();
			self::$atts = is_array( self::$atts ) ? self::$atts : array();
		}

		/**
		 * Display all shortcode fields
		 */
		private static function render_fields() {
			foreach ( MPC_Core_Data::get_new_table()[0]['fields'] as $field ) {
				?>
				<div class="mpcdp_settings_toggle mpcdp_container">
					<div class="mpcdp_settings_option visible">
						<?php self::render_field( $field ); ?>
					</div>
				</div>
				<?php
			}
		}

		/**
		 * Dislay shortcode field
		 *
		 * @param array $field Field data.
		 */
		private static function render_field( $field ) {
			if ( in_array( $field['key'], array( 'ids', 'selected', 'skip_products', 'cats', 'columns' ), true ) ) {
				self::render_full_width_field( $field );
			} else {
				self::render_half_width_field( $field );
			}
		}

		/**
		 * Display full width fields
		 *
		 * @param array $field Field data.
		 */
		private static function render_full_width_field( $field ) {
			?>
			<div class="mpcdp_row">
				<div class="mpcdp_settings_option_description col-md-12">
					<?php self::field_title( $field ); ?>
				</div>
			</div>
			<div class="mpcdp_row row-<?php echo esc_attr( $field['key'] ); ?>">
				<div class="mpcdp_settings_option_field mpcdp_settings_option_field_text col-md-12">
					<?php self::navigate_field( $field ); ?>
				</div>
			</div>
			<?php
		}

		/**
		 * Display fields with half width
		 *
		 * @param array $field Field data.
		 */
		private static function render_half_width_field( $field ) {
			self::pro_ribbon( $field );
			?>
			<div class="mpcdp_row row-<?php echo esc_attr( $field['key'] ); ?>">
				<div class="mpcdp_settings_option_description col-md-6">
					<?php self::field_title( $field ); ?>
				</div>
				<div class="mpcdp_settings_option_field mpcdp_settings_option_field_text col-md-6">
					<?php self::navigate_field( $field ); ?>
				</div>
			</div>
			<?php
		}

		/**
		 * Display field title
		 *
		 * @param array $field Field data.
		 */
		private static function field_title( $field ) {
			?>
			<div class="mpcdp_option_label"><?php echo esc_html( $field['label'] ); ?></div>
			<div class="mpcdp_option_description">
				<?php
				if ( 'sortable' === $field['type'] ) {
					self::field_desc_sorted_columns();
				} elseif ( isset( $field['desc'] ) && ! empty( $field['desc'] ) ) {
					echo esc_html( $field['desc'] );
				}
				?>
			</div>
			<?php
		}

		/**
		 * Sorted table column special description
		 */
		private static function field_desc_sorted_columns() {
			echo esc_html__( 'Update table columns with easy drag and drop option. Drop columns on the Active Columns list to show those on the table. To disable any column, put it on the Inactive Columns list. Remember: Variation column can not be removed.', 'multiple-products-to-cart-for-woocommerce' );
			?>
			<div class="mpc-info">
				<?php
				echo esc_html__( 'Please note: PRO columns are only available with our Premium plugin.', 'multiple-products-to-cart-for-woocommerce' );
				?>
			</div>
			<?php
		}

		/**
		 * Navigate shortcode field based on type
		 *
		 * @param array $field Field data.
		 */
		private static function navigate_field( $field ) {
			if ( 'sortable' === $field['type'] ) {
				MPC_Modules_Column_Sort::render( self::$cpt_id, self::$atts, self::$pro_state );
			} elseif ( 'selectbox' === $field['type'] ) {
				self::render_field_selectbox( $field );
			} elseif ( 'checkbox' === $field['type'] ) {
				self::render_field_checkbox( $field );
			} else {
				self::render_field_text( $field );
			}
		}

		/**
		 * Display selectbox field
		 *
		 * @param array $field Field data.
		 */
		private static function render_field_selectbox( $field ) {
			$key = $field['key'];
			?>
			<div class="choicesdp <?php echo esc_html( $key ); ?>">
				<input
					type="hidden"
					class="choicesdp-field"
					name="<?php echo esc_html( $key ); ?>"
					value="<?php echo isset( self::$atts[ $key ] ) ? esc_html( self::$atts[ $key ] ) : ( isset( $field['default'] ) ? esc_html( $field['default'] ) : '' ); ?>">
				<select
					id="<?php echo esc_html( $key ); ?>"
					class="mpc-sc-itembox"
					<?php echo isset( $field['multiple'] ) && $field['multiple'] ? 'multiple' : ''; ?>>
					<?php self::render_selectbox_options( $field ); ?>
				</select>
			</div>
			<?php
		}

		/**
		 * Display selectbox options
		 *
		 * @param array $field Field data.
		 */
		private static function render_selectbox_options( $field ) {
			$key   = $field['key'];
			$saved = isset( self::$atts[ $key ] ) && ! empty( self::$atts[ $key ] ) ? self::$atts[ $key ] : (
				isset( $field['default'] ) && ! empty( $field['default'] ) ? $field['default'] : ''
			);
			$saved = is_array( $saved ) ? $saved : ( ! empty( $saved ) ? explode( ',', str_replace( ' ', '', $saved ) ) : array() );

			$pro_options = 'static' === $field['content_type'] && empty( self::$pro_state ) && isset( $field['pro_options'] ) ? $field['pro_options'] : array(); // pro options, which aren't allowed in free.

			$options = 'static' === $field['content_type'] ? $field['options'] : $saved;
			if ( empty( $options ) ) {
				return;
			}

			foreach ( $options as $slug => $label ) {
				$classes  = 'static' === $field['content_type'] && in_array( $slug, $pro_options, true ) ? 'disabled' : '';
				$classes .= 'static' !== $field['content_type'] || in_array( $slug, $saved, true ) ? ( empty( $classes ) ? 'selected' : ' selected' ) : '';
				?>
				<option
					value="<?php echo 'static' === $field['content_type'] ? esc_attr( $slug ) : esc_attr( $label ); ?>"
					<?php echo esc_html( $classes ); ?>><?php echo 'static' === $field['content_type'] ? esc_html( $label ) : esc_html( self::get_selectbox_option_label( $field, $label ) ); ?></option>
				<?php
			}
		}

		/**
		 * Display selectbox option label
		 *
		 * @param array  $field  Field data.
		 * @param string $option Selectbox item value.
		 */
		private static function get_selectbox_option_label( $field, $option ) {
			if ( empty( $option ) ) {
				return;
			}

			if ( 'cats' !== $field['key'] ) {
				return get_the_title( (int) $option );
			}

			$term = get_term( (int) $option );
			return $term->name;
		}

		/**
		 * Display checkbox field
		 *
		 * @param array $field Field data.
		 */
		private static function render_field_checkbox( $field ) {
			$key   = $field['key'];
			$value = ! isset( self::$atts[ $key ] ) && isset( $field['default'] ) ? $field['default'] : self::$atts[ $key ];
			?>
			<div class="input-field" style="display:none;">
				<input
					type="checkbox"
					name="<?php echo esc_attr( $key ); ?>"
					id="<?php echo esc_attr( $key ); ?>"
					class="<?php echo isset( $field['pro'] ) && $field['pro'] && empty( self::$pro_state ) ? 'mpcex-disabled' : ''; ?>"
					data-off-title="<?php echo esc_attr( $field['switch_text']['off'] ); ?>"
					data-on-title="<?php echo esc_attr( $field['switch_text']['on'] ); ?>"
					title="<?php echo isset( $field['pro_label'] ) ? esc_html( $field['pro_label'] ) : esc_html( $field['label'] ); ?>"
					<?php echo 'true' === $value ? 'checked' : ''; ?>>
			</div>
			<?php
			self::display_switch( $field, 'true' === $value );
		}

		/**
		 * Settings field PRO ribbon
		 *
		 * @param array $field Field data.
		 */
		private static function pro_ribbon( $field ) {
			// is pro field but has no pro plugin.
			if ( ! isset( $field['pro'] ) || ! empty( self::$pro_state ) ) {
				return;
			}
			?>
			<div class="mpcdp_settings_option_ribbon mpcdp_settings_option_ribbon_new">
				<?php echo esc_html__( 'PRO', 'multiple-products-to-cart-for-woocommerce' ); ?>
			</div>
			<?php
		}

		/**
		 * Display checkbox field switch
		 *
		 * @param array $field   Field data.
		 * @param bool  $checked Is it checked.
		 */
		private static function display_switch( $field, $checked ) {
			?>
			<div class="mpc-switch">
				<div class="mpc-switch-state switched-on <?php echo $checked ? 'active' : ''; ?>">
					<span class="lbl"><?php echo esc_html( $field['switch_text']['on'] ); ?></span>
					<span class="mpc-switch-tip"></span>
				</div>
				<div class="mpc-switch-state switched-off <?php echo ! $checked ? 'active' : ''; ?>">
					<span class="lbl"><?php echo esc_html( $field['switch_text']['off'] ); ?></span>
					<span class="mpc-switch-tip"></span>
				</div>
			</div>
			<?php
		}

		/**
		 * Display text field
		 *
		 * @param array $field Field data.
		 */
		private static function render_field_text( $field ) {
			$key = $field['key'];
			?>
			<input
				type="text"
				name="<?php echo esc_attr( $key ); ?>"
				id="<?php echo esc_attr( $key ); ?>"
				value="<?php echo isset( self::$atts[ $key ] ) ? esc_html( self::$atts[ $key ] ) : ( isset( $field['default'] ) ? esc_html( $field['default'] ) : '' ); ?>"
				class="<?php echo isset( $field['class'] ) ? esc_attr( $field['class'] ) : ''; ?>"
				placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
				<?php echo isset( $field['min'] ) ? 'min="' . esc_attr( $field['min'] ) . '"' : ''; ?>
				<?php echo isset( $field['max'] ) ? 'max="' . esc_attr( $field['max'] ) . '"' : ''; ?>>
			<?php
		}
	}
}
