<?php
defined( 'ABSPATH' ) || exit;

class SPP_Admin {
	/** Cached definitions passed from plugin when needed (not strictly required) */
	private static $definitions = [];

	public static function maybe_init() {
		// Load definitions (fresh)
		self::$definitions = get_option( SPP_Plugin::OPTION_KEY, [] );

		// Menu + pages
		add_action( 'admin_menu', [ __CLASS__, 'spp_register_admin_menu' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'spp_enqueue_assets' ] );

		// Admin messages
		add_action( 'admin_init', [ __CLASS__, 'spp_show_admin_messages' ] );

		// Form handlers
		add_action( 'admin_post_spp_save_definition', [ __CLASS__, 'spp_handle_save_definition' ] );
		add_action( 'admin_post_spp_delete_definition', [ __CLASS__, 'spp_handle_delete_definition' ] );
	}

	public static function spp_register_admin_menu() {
		add_menu_page(
			esc_html__( 'Post Type Builder', 'spp-taxonomy-post-builder' ),
			esc_html__( 'SPP Taxonomy & Post Builder ', 'spp-taxonomy-post-builder' ),
			'manage_options',
			'spp_builder',
			[ __CLASS__, 'render_admin_page' ],
			'dashicons-admin-post',
			60
		);
	}

	public static function spp_enqueue_assets( $hook ) {
		if ( $hook !== 'toplevel_page_spp_builder' ) {
			return;
		}

		$version = defined( 'SPP_PLUGIN_VERSION' ) ? SPP_PLUGIN_VERSION : '1.1.0';

		wp_enqueue_style(
			'spp-admin',
			SPP_PLUGIN_URL . 'assets/css/spp-admin.css',
			[],
			$version
		);

		wp_enqueue_script(
			'spp-admin',
			SPP_PLUGIN_URL . 'assets/js/spp-admin.js',
			[ 'jquery' ],
			$version,
			true
		);
	}

	/** show admin messages based on query var */
	public static function spp_show_admin_messages() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$msg = '';
if ( isset( $_GET['spp_msg'], $_GET['_spp_nonce'] ) ) {
    $nonce = sanitize_text_field( wp_unslash( $_GET['_spp_nonce'] ) );
    if ( wp_verify_nonce( $nonce, 'spp_admin_notice' ) ) {
        $msg = sanitize_text_field( wp_unslash( $_GET['spp_msg'] ) );
    }
}



		if ( ! $msg ) {
			return;
		}

		add_action( 'admin_notices', function() use ( $msg ) {
			switch ( $msg ) {
				case 'saved':
					echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Definition saved.', 'spp-taxonomy-post-builder' ) . '</p></div>';
					break;
				case 'deleted':
					echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Definition deleted.', 'spp-taxonomy-post-builder' ) . '</p></div>';
					break;
				case 'missing_slug':
					echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Slug is required.', 'spp-taxonomy-post-builder' ) . '</p></div>';
					break;
			}
		} );
	}

	/** Render admin UI page */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$definitions = get_option( SPP_Plugin::OPTION_KEY, [] );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'SPP Taxonomy & Post Builder ', 'spp-taxonomy-post-builder' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Create custom post types and taxonomies without writing code. Choose labels, settings and associations.', 'spp-taxonomy-post-builder' ); ?></p>
			
			<?php self::spp_render_cpt_form(); ?>
			<hr>
			<?php self::spp_render_tax_form(); ?>
			<hr>
			<?php self::spp_render_existing_definitions( $definitions ); ?>
		</div>
		<?php
	}

	/** Render CPT form */
	private static function spp_render_cpt_form() {
		?>
		<h2><?php esc_html_e( 'Create New Custom Post Type', 'spp-taxonomy-post-builder' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'spp_save_definition', 'spp_nonce' ); ?>
			<input type="hidden" name="action" value="spp_save_definition">
			<input type="hidden" name="def_type" value="post_type">

			<table class="form-table" role="presentation">
				<tr>
					<th><label for="cpt_singular"><?php esc_html_e( 'Singular Label', 'spp-taxonomy-post-builder' ); ?></label></th>
					<td><input name="labels[singular]" type="text" id="cpt_singular" class="regular-text" required></td>
				</tr>
				<tr>
					<th><label for="cpt_plural"><?php esc_html_e( 'Plural Label', 'spp-taxonomy-post-builder' ); ?></label></th>
					<td><input name="labels[plural]" type="text" id="cpt_plural" class="regular-text" required></td>
				</tr>
				<tr>
					<th><label for="cpt_slug"><?php esc_html_e( 'Slug', 'spp-taxonomy-post-builder' ); ?></label></th>
					<td><input name="slug" type="text" id="cpt_slug" class="regular-text" placeholder="<?php echo esc_attr_x( 'e.g. book', 'example slug', 'spp-taxonomy-post-builder' ); ?>" required></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Supports', 'spp-taxonomy-post-builder' ); ?></th>
					<td>
						<?php $default_supports = [ 'title', 'editor', 'thumbnail', 'excerpt', 'comments' ];
						foreach ( $default_supports as $s ) : ?>
							<label><input type="checkbox" name="supports[]" value="<?php echo esc_attr( $s ); ?>"> <?php echo esc_html( ucfirst( $s ) ); ?></label>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Visibility & REST', 'spp-taxonomy-post-builder' ); ?></th>
					<td>
						<label><input type="checkbox" name="public" value="1"> <?php esc_html_e( 'Public', 'spp-taxonomy-post-builder' ); ?></label><br>
						<label><input type="checkbox" name="has_archive" value="1"> <?php esc_html_e( 'Has archive', 'spp-taxonomy-post-builder' ); ?></label><br>
						<label><input type="checkbox" name="show_in_rest" value="1"> <?php esc_html_e( 'Enable REST (Gutenberg / API)', 'spp-taxonomy-post-builder' ); ?></label>
					</td>
				</tr>
			</table>
			<?php submit_button( esc_html__( 'Create Post Type', 'spp-taxonomy-post-builder' ) ); ?>
		</form>
		<?php
	}

	/** Render Taxonomy form */
	private static function spp_render_tax_form() {
		?>
		<h2><?php esc_html_e( 'Create New Taxonomy', 'spp-taxonomy-post-builder' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'spp_save_definition', 'spp_nonce' ); ?>
			<input type="hidden" name="action" value="spp_save_definition">
			<input type="hidden" name="def_type" value="taxonomy">

			<table class="form-table" role="presentation">
				<tr>
					<th><label for="tax_singular"><?php esc_html_e( 'Singular Label', 'spp-taxonomy-post-builder' ); ?></label></th>
					<td><input name="labels[singular]" type="text" id="tax_singular" class="regular-text" required></td>
				</tr>
				<tr>
					<th><label for="tax_plural"><?php esc_html_e( 'Plural Label', 'spp-taxonomy-post-builder' ); ?></label></th>
					<td><input name="labels[plural]" type="text" id="tax_plural" class="regular-text" required></td>
				</tr>
				<tr>
					<th><label for="tax_slug"><?php esc_html_e( 'Slug', 'spp-taxonomy-post-builder' ); ?></label></th>
					<td><input name="slug" type="text" id="tax_slug" class="regular-text" placeholder="<?php echo esc_attr_x( 'e.g. genre', 'example slug', 'spp-taxonomy-post-builder' ); ?>" required></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Associate With', 'spp-taxonomy-post-builder' ); ?></th>
					<td>
						<?php
						$builtin     = get_post_types( [ 'public' => true ] );
						$custom_list = array_values( $builtin );

						$defs = get_option( SPP_Plugin::OPTION_KEY, [] );
						foreach ( $defs as $k => $d ) {
							if ( ! empty( $d['type'] ) && 'post_type' === $d['type'] && ! in_array( $d['slug'], $custom_list, true ) ) {
								$custom_list[] = $d['slug'];
							}
						}

						foreach ( $custom_list as $cpt ) : ?>
							<label><input type="checkbox" name="object_type[]" value="<?php echo esc_attr( $cpt ); ?>"> <?php echo esc_html( ucfirst( $cpt ) ); ?></label>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Type & REST', 'spp-taxonomy-post-builder' ); ?></th>
					<td>
						<label><input type="checkbox" name="hierarchical" value="1"> <?php esc_html_e( 'Hierarchical (categories)', 'spp-taxonomy-post-builder' ); ?></label><br>
						<label><input type="checkbox" name="show_in_rest" value="1"> <?php esc_html_e( 'Enable REST', 'spp-taxonomy-post-builder' ); ?></label>
					</td>
				</tr>
			</table>
			<?php submit_button( esc_html__( 'Create Taxonomy', 'spp-taxonomy-post-builder' ) ); ?>
		</form>
		<?php
	}

	/** Render existing definitions */
	private static function spp_render_existing_definitions( $definitions ) {
		?>
		<h2><?php esc_html_e( 'Existing Definitions', 'spp-taxonomy-post-builder' ); ?></h2>
		<table class="widefat fixed" cellspacing="0">
			<thead>
				<tr>
					<th><?php esc_html_e( 'ID', 'spp-taxonomy-post-builder' ); ?></th>
					<th><?php esc_html_e( 'Type', 'spp-taxonomy-post-builder' ); ?></th>
					<th><?php esc_html_e( 'Slug', 'spp-taxonomy-post-builder' ); ?></th>
					<th><?php esc_html_e( 'Labels', 'spp-taxonomy-post-builder' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'spp-taxonomy-post-builder' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( empty( $definitions ) ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No definitions yet.', 'spp-taxonomy-post-builder' ); ?></td></tr>
			<?php else : foreach ( $definitions as $id => $d ) : ?>
				<tr>
					<td><?php echo esc_html( $id ); ?></td>
					<td><?php echo esc_html( $d['type'] ?? '—' ); ?></td>
					<td><?php echo esc_html( $d['slug'] ?? '—' ); ?></td>
					<td><?php echo esc_html( ( $d['labels']['singular'] ?? '' ) . ' / ' . ( $d['labels']['plural'] ?? '' ) ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
							<?php wp_nonce_field( 'spp_delete_definition', 'spp_delete_nonce' ); ?>
							<input type="hidden" name="action" value="spp_delete_definition">
							<input type="hidden" name="definition_id" value="<?php echo esc_attr( $id ); ?>">
							<?php submit_button( esc_html__( 'Delete', 'spp-taxonomy-post-builder' ), 'delete', 'submit', false, [ 'onclick' => "return confirm('" . esc_js( __( 'Are you sure?', 'spp-taxonomy-post-builder' ) ) . "')" ] ); ?>
						</form>
					</td>
				</tr>
			<?php endforeach; endif; ?>
			</tbody>
		</table>
		<?php
	}

	/** Handle save (create CPT/Taxonomy) */
	public static function spp_handle_save_definition() {
		if ( ! isset( $_POST['spp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['spp_nonce'] ) ), 'spp_save_definition' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'spp-taxonomy-post-builder' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'spp-taxonomy-post-builder' ) );
		}

		$slug = sanitize_key( wp_unslash( $_POST['slug'] ?? '' ) );
		if ( empty( $slug ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=spp_builder&spp_msg=missing_slug' ) );
			exit;
		}

		$type = sanitize_key( wp_unslash( $_POST['def_type'] ?? 'post_type' ) );

		$labels = [
			'singular' => sanitize_text_field( wp_unslash( $_POST['labels']['singular'] ?? '' ) ),
			'plural'   => sanitize_text_field( wp_unslash( $_POST['labels']['plural'] ?? '' ) ),
		];

		$new_def = [
			'type'        => $type,
			'slug'        => $slug,
			'labels'      => $labels,
			'supports'    => array_map( 'sanitize_key', wp_unslash( $_POST['supports'] ?? [] ) ),
			'public'      => ! empty( $_POST['public'] ),
			'has_archive' => ! empty( $_POST['has_archive'] ),
			'show_in_rest'=> ! empty( $_POST['show_in_rest'] ),
			'object_type' => array_map( 'sanitize_key', wp_unslash( $_POST['object_type'] ?? [] ) ),
			'hierarchical'=> ! empty( $_POST['hierarchical'] ),
		];

		$definitions = get_option( SPP_Plugin::OPTION_KEY, [] );
		$definitions[ $slug ] = $new_def;
		update_option( SPP_Plugin::OPTION_KEY, $definitions );

		wp_safe_redirect( admin_url( 'admin.php?page=spp_builder&spp_msg=saved' ) );
		exit;
	}

	/** Handle delete definition */
	public static function spp_handle_delete_definition() {
		if ( ! isset( $_POST['spp_delete_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['spp_delete_nonce'] ) ), 'spp_delete_definition' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'spp-taxonomy-post-builder' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'spp-taxonomy-post-builder' ) );
		}

		$id = sanitize_key( wp_unslash( $_POST['definition_id'] ?? '' ) );
		if ( $id ) {
			$definitions = get_option( SPP_Plugin::OPTION_KEY, [] );
			if ( isset( $definitions[ $id ] ) ) {
				unset( $definitions[ $id ] );
				update_option( SPP_Plugin::OPTION_KEY, $definitions );
			}
		}

		wp_safe_redirect( admin_url( 'admin.php?page=spp_builder&spp_msg=deleted' ) );
		exit;
	}
}
