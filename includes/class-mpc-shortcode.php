<?php
/**
 * Table add to cart functions
 *
 * @package    WordPress
 * @subpackage Multiple Products to Cart for WooCommerce
 * @since      9.0.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'MPC_Shortcode' ) ) {

	/**
	 * Table add to cart class
	 */
	class MPC_Shortcode {

		/**
		 * Class initialization function
		 */
		public static function init() {
			add_filter( 'mpc_template_loader', array( __CLASS__, 'template_loader' ), 10, 1 );
			add_shortcode( 'woo-multi-cart', array( __CLASS__, 'product_table' ) );
		}

		/**
		 * Product table shortcode loader
		 *
		 * @param array $atts product table shortcode attributes.
		 */
		public static function product_table( $atts ) {
			global $mpc_table__;

			$atts = self::extract_shortcode_atts( $atts );
			if ( empty( $atts ) ) {
				return;
			}

			$data = MPC_Product_Data::get_products( $atts, 1 );
			if ( empty( $data ) || empty( $data['products'] ) ) {
				return;
			}

			MPC_Front_Data::setup_frontend_data( $atts, $data );

			ob_start();

			// Load main table template file.
			include apply_filters( 'mpc_template_loader', MPC_PATH . 'templates/listing-list.php' );

			$content = ob_get_contents();
			ob_get_clean();

			return do_shortcode( $content );
		}

		/**
		 * Process shortcode to array
		 *
		 * @param array $atts table shortcode.
		 */
		private static function extract_shortcode_atts( $atts ) {
			if ( ! isset( $atts['table'] ) || empty( $atts['table'] ) ) {
				return $atts;
			}

			$shortcode = self::get_shortcode_meta( $atts );

			$reference_atts = apply_filters(
				'mpc_filter_attributes',
				array(
					'table'         => '',
					'limit'         => 10,
					'orderby'       => '',
					'order'         => 'DESC',
					'ids'           => '',
					'skip_products' => '',
					'cats'          => '',
					'tags'          => '',
					'type'          => 'all',
					'link'          => 'true',
					'description'   => 'false',
					'selected'      => '',
					'pagination'    => 'true',
					'columns'       => '',
					'variation'     => '',
				)
			);

			return shortcode_atts( $reference_atts, $shortcode, 'woo-multi-cart' );
		}

		/**
		 * Get shortcode meta
		 *
		 * @param array $atts Shortcode attributes.
		 * @return array
		 */
		private static function get_shortcode_meta( $atts ) {
			global $wpdb;

			$table_id = isset( $atts['table'] ) && ! empty( $atts['table'] ) ? $atts['table'] : '';
			if ( empty( $table_id ) ) {
				return array();
			}

			$cpt_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT post_id
					FROM {$wpdb->postmeta}
					WHERE meta_key = %s
					AND meta_value = %s",
					'table_id',
					$table_id
				)
			);

			if ( ! $cpt_id ) {
				return array();
			}

			$shortcode = get_post_meta( (int) $cpt_id, 'shortcode', true );
			if ( empty( $shortcode ) ) {
				return array();
			}

			// strip shortcode to extract only the attributes.
			$shortcode = str_replace( '[', '', $shortcode );
			$shortcode = str_replace( ']', '', $shortcode );
			$shortcode = str_replace( 'woo-multi-cart', '', $shortcode );
			$shortcode = empty( $shortcode ) ? array() : shortcode_parse_atts( $shortcode );

			// recovery of missing attribute values.
			foreach( $atts as $key => $val ){
				if( ! isset( $shortcode[ $key ] ) || empty( $shortcode[ $key ] ) ){
					$shortcode[ $key ] = $val;
				}
			}

			return $shortcode;
		}

		/**
		 * Override default product table template
		 *
		 * @param string $path override if given, else use default template file.
		 */
		public static function template_loader( $path = '' ) {
			// Extract the filename from the path.
			$filename = basename( $path );

			// Construct the path to the file in the theme directory.
			$path_override = get_stylesheet_directory() . '/templates/' . $filename;

			// Check if the file exists in the theme directory.
			if ( file_exists( $path_override ) ) {
				// Return the path to the file in the theme directory.
				return $path_override;
			}

			// If the file doesn't exist in the theme directory, return the original path.
			return $path;
		}
	}
}
