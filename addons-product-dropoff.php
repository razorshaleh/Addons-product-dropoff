<?php
/**
 * Plugin Name: Addons Product for Drop-off
 * Description: Per-product addons with choice (No, thank you / Yes) + quantity (max 10).
 * Version:     1.2.0
 * Author:      Razor Shaleh
 * Text Domain: ATNAN SHALEH
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RS_Addons_Product_Dropoff {

	const META_ENABLED        = '_rs_addon_enabled';
	const META_SECTION_TITLE  = '_rs_addon_section_title';
	const META_NO_LABEL       = '_rs_addon_no_label';
	const META_IMG_URL        = '_rs_addon_image_url';
	const META_DEFAULT_QTY    = '_rs_addon_default_qty';
	const META_ADDON_NAME     = '_rs_addon_name';
	const META_DESC           = '_rs_addon_desc';
	const META_PRICE          = '_rs_addon_price';

	public function __construct() {
		// Admin: product data tab & fields.
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'add_product_data_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_data' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );

		// Frontend UI.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render_addon_fields' ) );

		// Cart meta.
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 3 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display_addon_on_cart' ), 10, 2 );

		add_action( 'woocommerce_before_calculate_totals', array( $this, 'add_addon_price_to_cart_items' ), 20, 1 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_order_item_meta_from_cart' ), 10, 4 );
	}

	/* -------------------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------------------- */

	protected function is_addon_enabled_product( $product_id ) {
		$enabled = get_post_meta( $product_id, self::META_ENABLED, true );
		return ( $enabled === 'yes' );
	}

	protected function get_addon_settings( $product_id ) {

		$addon_name = get_post_meta( $product_id, self::META_ADDON_NAME, true );
		if ( ! $addon_name ) {
			$addon_name = __( 'Addon', 'rs-addons-dropoff' );
		}

		$section_title = get_post_meta( $product_id, self::META_SECTION_TITLE, true );
		if ( ! $section_title ) {
			$section_title = $addon_name;
		}

		$no_label = get_post_meta( $product_id, self::META_NO_LABEL, true );
		if ( ! $no_label ) {
			$no_label = __( 'No, thank you', 'rs-addons-dropoff' );
		}

		$img_url   = get_post_meta( $product_id, self::META_IMG_URL, true );
		$thumb_url = $img_url;

		$default_qty = (int) get_post_meta( $product_id, self::META_DEFAULT_QTY, true );
		if ( $default_qty <= 0 ) {
			$default_qty = 1;
		}
		if ( $default_qty > 10 ) {
			$default_qty = 10;
		}

		$desc  = get_post_meta( $product_id, self::META_DESC, true );
		$price = get_post_meta( $product_id, self::META_PRICE, true );

		return array(
			'section_title' => $section_title,
			'no_label'      => $no_label,
			'image_url'     => $img_url,
			'thumb_url'     => $thumb_url,
			'default_qty'   => $default_qty,
			'desc'          => $desc,
			'addon_name'    => $addon_name,
			'addon_price'   => $price,
		);
	}

	/* -------------------------------------------------------------------------
	 * Admin: Product data tab
	 * ---------------------------------------------------------------------- */

	public function add_product_data_tab( $tabs ) {

		$tabs['rs_addons_dropoff'] = array(
			'label'    => __( 'Addons product for drop-off', 'rs-addons-dropoff' ),
			'target'   => 'rs_addons_dropoff_panel',
			'class'    => array(),
			'priority' => 80,
		);

		return $tabs;
	}

	public function add_product_data_panel() {
		global $post;

		$img_url    = get_post_meta( $post->ID, self::META_IMG_URL, true );
		$addon_desc = get_post_meta( $post->ID, self::META_DESC, true );
		?>
		<div id="rs_addons_dropoff_panel" class="panel woocommerce_options_panel">
			<div class="options_group">

				<?php
				woocommerce_wp_checkbox(
					array(
						'id'          => self::META_ENABLED,
						'label'       => __( 'Enable addons product', 'rs-addons-dropoff' ),
						'description' => __( 'Enable drop-off addons for this product.', 'rs-addons-dropoff' ),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'          => self::META_SECTION_TITLE,
						'label'       => __( 'Section title', 'rs-addons-dropoff' ),
						'description' => __( 'Title shown above the addons block. Leave empty to use addon title.', 'rs-addons-dropoff' ),
						'desc_tip'    => true,
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'          => self::META_ADDON_NAME,
						'label'       => __( 'Addon title', 'rs-addons-dropoff' ),
						'description' => __( 'Title of the addon (for example: Self-Heating Tray).', 'rs-addons-dropoff' ),
						'desc_tip'    => true,
					)
				);

				woocommerce_wp_textarea_input(
					array(
						'id'          => self::META_DESC,
						'label'       => __( 'Addon description', 'rs-addons-dropoff' ),
						'placeholder' => __( 'put description here', 'rs-addons-dropoff' ),
						'description' => __( 'Optional description shown under the section title.', 'rs-addons-dropoff' ),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'          => self::META_NO_LABEL,
						'label'       => __( '"No, thank you" label', 'rs-addons-dropoff' ),
						'description' => __( 'Label for the option that means no addon will be added.', 'rs-addons-dropoff' ),
						'desc_tip'    => true,
					)
				);
				?>

				<p class="form-field">
					<label for="<?php echo esc_attr( self::META_IMG_URL ); ?>">
						<?php esc_html_e( 'Addon image', 'rs-addons-dropoff' ); ?>
					</label>

					<button type="button" class="button rs-addon-image-upload">
						<?php esc_html_e( 'Choose / Upload', 'rs-addons-dropoff' ); ?>
					</button>

					<input type="hidden"
					       class="rs-addon-image-url"
					       name="<?php echo esc_attr( self::META_IMG_URL ); ?>"
					       id="<?php echo esc_attr( self::META_IMG_URL ); ?>"
					       value="<?php echo esc_attr( $img_url ); ?>" />

					<span class="rs-addon-image-filename" style="margin-left:8px;">
						<?php
						if ( $img_url ) {
							echo esc_html( wp_basename( $img_url ) );
						}
						?>
					</span>

					<span class="description">
						<?php esc_html_e( 'Select an image from the media library. It will be displayed as 50×50px.', 'rs-addons-dropoff' ); ?>
					</span>
				</p>

				<?php
				woocommerce_wp_text_input(
					array(
						'id'          => self::META_DEFAULT_QTY,
						'label'       => __( 'Default addon quantity', 'rs-addons-dropoff' ),
						'description' => __( 'Initial quantity for the addon option (1–10).', 'rs-addons-dropoff' ),
						'type'        => 'number',
						'desc_tip'    => true,
						'custom_attributes' => array(
							'min' => '1',
							'max' => '10',
							'step' => '1',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'          => self::META_PRICE,
						'label'       => __( 'Addon price', 'rs-addons-dropoff' ),
						'description' => __( 'Price per addon unit. Example: 5 or 5.50', 'rs-addons-dropoff' ),
						'type'        => 'number',
						'desc_tip'    => true,
						'custom_attributes' => array(
							'min'  => '0',
							'step' => '0.01',
						),
					)
				);
				?>

			</div>
		</div>
		<?php
	}

	public function save_product_data( $post_id, $post ) {

		$enabled = isset( $_POST[ self::META_ENABLED ] ) ? 'yes' : 'no';
		update_post_meta( $post_id, self::META_ENABLED, $enabled );

		$section_title = isset( $_POST[ self::META_SECTION_TITLE ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::META_SECTION_TITLE ] ) ) : '';
		update_post_meta( $post_id, self::META_SECTION_TITLE, $section_title );

		$addon_name = isset( $_POST[ self::META_ADDON_NAME ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::META_ADDON_NAME ] ) ) : '';
		update_post_meta( $post_id, self::META_ADDON_NAME, $addon_name );

		$desc = isset( $_POST[ self::META_DESC ] ) ? wp_kses_post( wp_unslash( $_POST[ self::META_DESC ] ) ) : '';
		update_post_meta( $post_id, self::META_DESC, $desc );

		$no_label = isset( $_POST[ self::META_NO_LABEL ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::META_NO_LABEL ] ) ) : '';
		update_post_meta( $post_id, self::META_NO_LABEL, $no_label );

		$img_url = isset( $_POST[ self::META_IMG_URL ] ) ? esc_url_raw( wp_unslash( $_POST[ self::META_IMG_URL ] ) ) : '';
		update_post_meta( $post_id, self::META_IMG_URL, $img_url );

		$default_qty = isset( $_POST[ self::META_DEFAULT_QTY ] ) ? (int) $_POST[ self::META_DEFAULT_QTY ] : 1;
		if ( $default_qty < 1 ) {
			$default_qty = 1;
		}
		if ( $default_qty > 10 ) {
			$default_qty = 10;
		}
		update_post_meta( $post_id, self::META_DEFAULT_QTY, $default_qty );

		if ( isset( $_POST[ self::META_PRICE ] ) ) {
			$raw = wp_unslash( $_POST[ self::META_PRICE ] );
			if ( function_exists( 'wc_format_decimal' ) ) {
				$price = wc_format_decimal( $raw );
			} else {
				$price = floatval( $raw );
			}
			update_post_meta( $post_id, self::META_PRICE, $price );
		}
	}

	/* -------------------------------------------------------------------------
	 * Admin: media uploader for image field
	 * ---------------------------------------------------------------------- */

	public function admin_assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();

		wp_register_script( 'rs-addons-dropoff-admin', '', array( 'jquery' ), '1.2.0', true );
		$js = "
		jQuery(function($){
			$(document).on('click', '.rs-addon-image-upload', function(e){
				e.preventDefault();

				var \$button   = $(this);
				var \$field    = \$button.closest('.form-field');
				var \$input    = \$field.find('.rs-addon-image-url');
				var \$filename = \$field.find('.rs-addon-image-filename');

				var frame = wp.media({
					title: '" . esc_js( __( 'Select or upload image', 'rs-addons-dropoff' ) ) . "',
					button: { text: '" . esc_js( __( 'Use this image', 'rs-addons-dropoff' ) ) . "' },
					multiple: false
				});

				frame.on('select', function(){
					var attachment = frame.state().get('selection').first().toJSON();
					\$input.val(attachment.url);
					if (attachment.filename) {
						\$filename.text(attachment.filename);
					} else if (attachment.url) {
						\$filename.text(attachment.url.split('/').pop());
					}
				});

				frame.open();
			});
		});
		";
		wp_add_inline_script( 'rs-addons-dropoff-admin', $js );
		wp_enqueue_script( 'rs-addons-dropoff-admin' );
	}

	/* -------------------------------------------------------------------------
	 * Frontend assets
	 * ---------------------------------------------------------------------- */

	public function enqueue_assets() {
		if ( ! is_product() ) {
			return;
		}

		global $post;
		if ( ! $post || ! $this->is_addon_enabled_product( $post->ID ) ) {
			return;
		}

		wp_register_style( 'rs-addons-dropoff', false, array(), '1.2.0' );
		wp_enqueue_style( 'rs-addons-dropoff' );

		$css = '
			.rs-addons-dropoff-block {
				border: 1px solid #eee;
				padding: 15px;
				margin-bottom: 20px;
			}
			.rs-addons-dropoff-title {
				font-weight: 600;
				margin-bottom: 4px;
				font-family: "Glacial Indifference";
				font-size: 20px;
			}
			.rs-addons-dropoff-desc {
				font-family: "Glacial Indifference";
				font-size: 16px;
				margin-bottom: 10px;
				font-weight: 400;
			}
			.rs-addons-options {
				display: grid;
				grid-template-columns: 1fr 1fr;
				column-gap: 20px;
				row-gap: 8px;
				align-items: center;
			}
			.rs-addon-option {
				display: flex;
				align-items: center;
				gap: 8px;
				font-size: 0.95em;
				cursor: pointer;
			}

			.rs-addons-dropoff-block input[type="radio"][name="rs_addon_choice"] {
				position: static;
				opacity: 1;
				pointer-events: auto;
				margin-right: 6px;
				accent-color: #e48700;
			}

			.rs-addon-option-inner {
				display: inline-flex;
				align-items: center;
				gap: 8px;
				border: 0;
				border-radius: 0;
				padding: 0;
				background: transparent;
				box-shadow: none;
			}

			.rs-addon-option input[type="radio"]:checked + .rs-addon-option-inner {
				border: 0;
				box-shadow: none;
				background: transparent;
			}

			.rs-addon-qty input[type="number"] {
				width: 60px;
				text-align: center;
			}
			.rs-addon-image {
				position: relative;
			}
			.rs-addon-image img {
				display: block;
				width: 50px;
				height: 50px;
				object-fit: cover;
				border-radius: 4px;
				cursor: pointer;
				transition: opacity 0.2s;
			}
			.rs-addon-image img:hover {
				opacity: 0.8;
			}
			.rs-addon-title-text {
				font-weight: 600;
				font-family: "Glacial Indifference";
				font-size: 16px;
			}
			
			span.rs-addon-label {
				font-family: "Glacial Indifference";
				font-size: 16px;
				font-weight: 600;
			}

			/* Modal Popup Styles */
			.rs-addon-image-modal {
				display: none;
				position: fixed;
				top: 0;
				left: 0;
				width: 100%;
				height: 100%;
				background: rgba(0, 0, 0, 0.85);
				z-index: 999999;
				justify-content: center;
				align-items: center;
				cursor: pointer;
			}
			.rs-addon-image-modal.active {
				display: flex;
			}
			.rs-addon-image-modal img {
				max-width: 90%;
				max-height: 90%;
				object-fit: contain;
				border-radius: 8px;
				box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);
			}
			
			@media (max-width: 768px) {
				.rs-addons-options {
					grid-template-columns: 1fr;
				}
			}
		';

		wp_add_inline_style( 'rs-addons-dropoff', $css );

		wp_register_script( 'rs-addons-dropoff', '', array( 'jquery' ), '1.2.0', true );
		wp_enqueue_script( 'rs-addons-dropoff' );

		$js = '
		jQuery(function($){
			// Quantity validation
			$(document)
				.off("change.rsAddon keyup.rsAddon", "input[name=\'rs_addon_qty\']")
				.on("change.rsAddon keyup.rsAddon", "input[name=\'rs_addon_qty\']", function(){
					var v = parseInt($(this).val(), 10);
					if (isNaN(v) || v < 1) v = 1;
					if (v > 10) v = 10;
					$(this).val(v);
				});

			// Image popup handler
			$(document).on("click", ".rs-addon-image img", function(e){
				e.preventDefault();
				e.stopPropagation();
				
				var imgSrc = $(this).attr("src");
				var imgAlt = $(this).attr("alt");
				
				var modal = $("<div>", {
					"class": "rs-addon-image-modal active",
					html: $("<img>", {
						src: imgSrc,
						alt: imgAlt
					})
				});
				
				$("body").append(modal);
			});

			// Close modal on click
			$(document).on("click", ".rs-addon-image-modal", function(){
				$(this).remove();
			});

			// Close modal on ESC key
			$(document).on("keydown", function(e){
				if (e.key === "Escape" || e.keyCode === 27) {
					$(".rs-addon-image-modal").remove();
				}
			});
		});
		';
		wp_add_inline_script( 'rs-addons-dropoff', $js );
	}

	/* -------------------------------------------------------------------------
	 * Frontend: render block
	 * ---------------------------------------------------------------------- */

	public function render_addon_fields() {
		if ( ! is_product() ) {
			return;
		}

		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		$product_id = $product->get_id();

		if ( ! $this->is_addon_enabled_product( $product_id ) ) {
			return;
		}

		$settings = $this->get_addon_settings( $product_id );
		if ( ! $settings ) {
			return;
		}

		$section_title = $settings['section_title'];
		$no_label      = $settings['no_label'];
		$thumb_url     = $settings['thumb_url'];
		$image_url     = $settings['image_url'] ? $settings['image_url'] : $thumb_url;
		$default_qty   = $settings['default_qty'];
		$desc          = $settings['desc'];
		$addon_name    = $settings['addon_name'];
		$addon_price   = $settings['addon_price'];

		?>
		<div class="rs-addons-dropoff-block">
			<div class="rs-addons-dropoff-title">
				<?php echo esc_html( $section_title ); ?>
			</div>

			<?php if ( $desc ) : ?>
				<div class="rs-addons-dropoff-desc">
					<?php echo wp_kses_post( wpautop( $desc ) ); ?>
				</div>
			<?php endif; ?>

			<div class="rs-addons-options">
				<label class="rs-addon-option rs-addon-option-none">
					<input type="radio" name="rs_addon_choice" value="none" checked="checked" />
					<span class="rs-addon-option-inner">
						<span class="rs-addon-label"><?php echo esc_html( $no_label ); ?></span>
					</span>
				</label>

				<label class="rs-addon-option rs-addon-option-product">
					<input type="radio" name="rs_addon_choice" value="addon" />
					<span class="rs-addon-option-inner">
						<span class="rs-addon-qty">
							<input type="number"
							       name="rs_addon_qty"
							       value="<?php echo esc_attr( $default_qty ); ?>"
							       min="1"
							       max="10"
							       step="1" />
						</span>

						<?php if ( $image_url ) : ?>
							<span class="rs-addon-image">
								<img src="<?php echo esc_url( $thumb_url ? $thumb_url : $image_url ); ?>" 
								     alt="<?php echo esc_attr( $addon_name ); ?>" 
								     title="<?php esc_attr_e( 'Click to view larger image', 'rs-addons-dropoff' ); ?>" />
							</span>
						<?php endif; ?>

						<span class="rs-addon-title-text">
							<?php
							echo esc_html( $addon_name );
							if ( $addon_price !== '' && $addon_price !== null ) {
								echo ' – ' . wc_price( $addon_price ) . ' / set';
							}
							?>
						</span>
					</span>
				</label>
			</div>
		</div>
		<?php
	}

	/* -------------------------------------------------------------------------
	 * Cart meta (cart / checkout display)
	 * ---------------------------------------------------------------------- */

	public function add_cart_item_data( $cart_item_data, $product_id, $variation_id ) {

		if ( ! $this->is_addon_enabled_product( $product_id ) ) {
			return $cart_item_data;
		}

		if ( empty( $_POST['rs_addon_choice'] ) || 'addon' !== sanitize_text_field( wp_unslash( $_POST['rs_addon_choice'] ) ) ) {
			return $cart_item_data;
		}

		$settings = $this->get_addon_settings( $product_id );
		if ( ! $settings ) {
			return $cart_item_data;
		}

		$addon_qty = isset( $_POST['rs_addon_qty'] ) ? (int) $_POST['rs_addon_qty'] : 1;
		if ( $addon_qty < 1 ) {
			$addon_qty = 1;
		}
		if ( $addon_qty > 10 ) {
			$addon_qty = 10;
		}

		$cart_item_data['rs_addon_dropoff'] = array(
			'name'  => $settings['addon_name'],
			'qty'   => $addon_qty,
			'price' => $settings['addon_price'],
		);

		return $cart_item_data;
	}

	public function display_addon_on_cart( $item_data, $cart_item ) {

		if ( empty( $cart_item['rs_addon_dropoff'] ) ) {
			return $item_data;
		}

		$addon = $cart_item['rs_addon_dropoff'];

		$label = isset( $addon['name'] ) ? $addon['name'] : __( 'Addon', 'rs-addons-dropoff' );
		$qty   = isset( $addon['qty'] ) ? (int) $addon['qty'] : 1;
		$price = isset( $addon['price'] ) ? (float) $addon['price'] : 0;

		$value_str = '× ' . $qty;
		if ( $price > 0 && function_exists( 'wc_price' ) ) {
			$value_str .= ' – ' . wc_price( $price * $qty );
		}

		$item_data[] = array(
			'key'   => $label,
			'value' => $value_str,
		);

		return $item_data;
	}

	/* -------------------------------------------------------------------------
	 * Add addon price to cart items
	 * ---------------------------------------------------------------------- */

	public function add_addon_price_to_cart_items( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		if ( ! $cart || ! did_action( 'woocommerce_before_calculate_totals' ) ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {

			if ( empty( $cart_item['rs_addon_dropoff'] ) ) {
				continue;
			}

			$addon = $cart_item['rs_addon_dropoff'];

			$addon_price = isset( $addon['price'] ) ? (float) $addon['price'] : 0;
			if ( $addon_price <= 0 ) {
				continue;
			}

			$addon_qty = isset( $addon['qty'] ) ? (int) $addon['qty'] : 1;
			if ( $addon_qty < 1 ) {
				$addon_qty = 1;
			}
			if ( $addon_qty > 10 ) {
				$addon_qty = 10;
			}

			$product = $cart_item['data'];
			if ( ! $product instanceof WC_Product ) {
				continue;
			}

			if ( isset( $cart_item['_rs_base_price'] ) ) {
				$base_price = (float) $cart_item['_rs_base_price'];
			} else {
				$base_price = (float) $product->get_price();
				$cart->cart_contents[ $cart_item_key ]['_rs_base_price'] = $base_price;
			}

			$extra_per_unit = $addon_price * $addon_qty;
			$new_price      = $base_price + $extra_per_unit;

			$product->set_price( $new_price );

			$line_qty = isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 1;
			$cart->cart_contents[ $cart_item_key ]['rs_addon_dropoff']['extra_total'] = $extra_per_unit * $line_qty;
		}
	}

	/* -------------------------------------------------------------------------
	 * Add order item meta from cart
	 * ---------------------------------------------------------------------- */

	public function add_order_item_meta_from_cart( $item, $cart_item_key, $values, $order ) {

		if ( empty( $values['rs_addon_dropoff'] ) ) {
			return;
		}

		$addon      = $values['rs_addon_dropoff'];
		$name       = isset( $addon['name'] ) ? $addon['name'] : __( 'Addon', 'rs-addons-dropoff' );
		$addon_qty  = isset( $addon['qty'] ) ? (int) $addon['qty'] : 1;
		$addon_price= isset( $addon['price'] ) ? (float) $addon['price'] : 0;
		$line_qty   = isset( $values['quantity'] ) ? (int) $values['quantity'] : 1;

		if ( $addon_qty < 1 ) {
			$addon_qty = 1;
		}
		if ( $line_qty < 1 ) {
			$line_qty = 1;
		}

		$extra_total = max( 0, $addon_price ) * $addon_qty * $line_qty;

		$meta_label = sprintf( '%s addon', $name );

		if ( function_exists( 'wc_price' ) ) {
			$meta_value = sprintf(
				'× %d (extra %s)',
				$addon_qty * $line_qty,
				wc_price( $extra_total )
			);
		} else {
			$meta_value = sprintf(
				'× %d (extra %.2f)',
				$addon_qty * $line_qty,
				$extra_total
			);
		}

		$item->add_meta_data( $meta_label, $meta_value, true );
	}
}

new RS_Addons_Product_Dropoff();