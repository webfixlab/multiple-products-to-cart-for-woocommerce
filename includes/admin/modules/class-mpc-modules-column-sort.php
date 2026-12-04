<?php
/**
 * Plugin admin modules to handle table column sorting
 *
 * @package    WordPress
 * @subpackage Multiple Products to Cart for WooCommerce
 * @since      9.1.2
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'MPC_Modules_Column_Sort' ) ) {

	/**
	 * Plugin admin new shortcode table class
	 */
	class MPC_Modules_Column_Sort {

		/**
		 * Shortcode CPT table id
		 *
		 * @var int
		 */
		private static $cpt_id;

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
		 * Initialize shortcode form
		 *
		 * @param int    $cpt_id    CPT shortcode table id.
		 * @param array  $atts      Shortcode attributes.
		 * @param string $pro_state Pro state.
		 */
		public static function render( $cpt_id, $atts, $pro_state ) {
			self::$cpt_id    = $cpt_id;
			self::$atts      = $atts;
			self::$pro_state = $pro_state;

			// saved active columns.
			$value = ! isset( self::$atts[ 'columns' ] ) || empty( self::$atts[ 'columns' ] ) ? get_option( 'wmc_sorted_columns' ) : self::$atts[ 'columns' ];
			error_log( 'given att columns' );
			error_log( print_r( $value, true ) );
			// error_log( print_r( $atts['columns'], true ) );


			$cols = empty( $value ) ? array( 'image', 'product', 'price', 'variation', 'quantity', 'buy' ) : $value;
			// create array.
			$cols = ! is_array( $cols ) ? explode( ',', str_replace( ' ', ',', $cols ) ) : $cols;
			// strip extenstion.
			$cols = str_replace( 'wmc_ct_', '', $cols );
			// filter out pro colums.
			$cols = empty( $pro_state ) ? array_diff( $cols, array( 'category', 'stock', 'tag', 'sku', 'rating' ) ) : $cols;



			// strip keys prefix.
			// $cols = ! empty( $value ) && ! is_array( $value ) ? explode( ',', str_replace( array( ' ', 'wmc_ct_' ), '', $value ) ) : array( 'image', 'product', 'price', 'variation', 'quantity', 'buy' );
			
			// remove pro columns on free version.
			// $cols = empty( self::$pro_state ) ? array_diff( $cols, array( 'category', 'stock', 'tag', 'sku', 'rating' ) ) : $cols;
			
			// get default column labels.
			$all_labels = MPC_Core_Data::get_columns();

			error_log( 'final active columns' );
			error_log( print_r( $cols, true ) );
			?>
			<div class="mpcdp_row row-column-sorting">
				<input
					type="hidden"
					class="mpc-sorted-cols"
					name="columns"
					value="<?php echo esc_html( $value ); ?>">
				<div class="col-md-6 mpc-widget-sorting">
					<div class="mpcdp_option_label"><?php echo esc_html__( 'Active Columns', 'multiple-products-to-cart-for-woocommerce' ); ?></div>
					<ul class="mpc-sortable mpc-sortable-active">
						<?php self::display_columns( $cols, $all_labels ); ?>
					</ul>
				</div>
				<div class="col-md-6 mpc-widget-sorting">
					<div class="mpcdp_option_label"><?php echo esc_html__( 'Inactive Columns', 'multiple-products-to-cart-for-woocommerce' ); ?></div>
					<ul class="mpc-sortable mpc-sortable-inactive">
						<?php self::display_columns( array_diff( array_keys( $all_labels ), $cols ), $all_labels ); ?>
					</ul>
				</div>
			</div>
			<div class="row-grid-selection">
                <?php self::grid_section( $cpt_id, $atts ); ?>
            </div>
			<?php
		}

		/**
		 * Display table sortable columns
		 *
		 * @param array $columns    All selected columns.
		 * @param array $all_labels All column names.
		 */
		private static function display_columns( $columns, $all_labels ) {
			foreach ( $columns as $column ) {
				$label  = get_option( 'wmc_ct_' . esc_attr( $column ), $all_labels[ $column ] );
				$no_pro = empty( self::$pro_state ) && in_array( $column, array( 'category', 'stock', 'tag', 'sku', 'rating' ), true );
				?>
				<li
					class="ui-sortable-handle <?php echo 'variation' === $column ? 'mpc-stone-col' : 'ui-state-default'; ?>"
					data-meta_key="wmc_ct_<?php echo esc_attr( $column ); ?>">
					<?php if ( $no_pro ) : ?>
						<span><?php echo esc_html__( 'PRO', 'multiple-products-to-cart-for-woocommerce' ); ?></span>
					<?php endif; ?>
					<?php echo esc_html( $label ); ?>
				</li>
				<?php
			}
		}

		/**
		 * Display grid selection for the table
		 *
		 * @param int   $cpt_id CPT shortcode table id.
		 * @param array $atts   Shortcode attributes.
		 */
		private static function grid_section( $cpt_id, $atts ){
			?>
			<div class="mpcdp_row">
				<div class="col-md-12">
					<?php self::grid_description(); ?>
				</div>
			</div>
			<div class="mpcdp_row">
                <div class="col-md-9">
                    <div class="mpc-input-group">
                        <input type="number" name="grid_column_count" value="3" min="1" max="4">
                        <button class="mpc-col-grid mpc-create-grids"><?php echo esc_html__( 'Create', 'multiple-products-to-cart-for-woocommerce' ); ?></button>
                        <button class="mpc-col-grid mpc-delete-grids"><?php echo esc_html__( 'Delete', 'multiple-products-to-cart-for-woocommerce' ); ?></button>
                    </div>
					<input type="hidden" name="mpc_grid_data" value="">
				</div>
			</div>
			<div class="mpcdp_row">
                <div class="mpc-columns-grid col-md-12">
					<?php do_action( 'mpc_admin_get_grids', $cpt_id, $atts ); ?>
				</div>
			</div>
			<?php
		}

		/**
		 * Grid section description
		 */
		private static function grid_description(){
			if ( empty( self::$pro_state ) ) {
				?>
				<div class="mpcdp_settings_option_ribbon mpcdp_settings_option_ribbon_new">
					<?php echo esc_html__( 'PRO', 'multiple-products-to-cart-for-woocommerce' ); ?>
				</div>
				<?php
			}
			?>
			<div class="mpcdp_option_label"><?php echo esc_html__( 'Group columns into sections', 'multiple-products-to-cart-for-woocommerce' ); ?></div>
			<div class="mpcdp_option_description">
				<?php
				echo esc_html__( 'Want to display all columns without breaking the layout? Meet column merge. Like grouping all product details in a single section.', 'multiple-products-to-cart-for-woocommerce' );

				if( empty( self::$pro_state ) ) :
				?>
					<div class="mpc-warn">
						<?php echo esc_html__( 'Please note: You can explore this but it only works with our Premium plugin.', 'multiple-products-to-cart-for-woocommerce' ); ?>
					</div>
				<?php endif; ?>
			</div>
			<?php
		}
	}
}
