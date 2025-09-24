<?php
defined('ABSPATH') || exit;

final class SPP_Plugin
{
	const OPTION_KEY = 'spp_definitions';

	/** Singleton instance */
	private static $instance = null;

	/** Cached definitions */
	private $definitions = [];

	/** Admin page slug */
	private $admin_page = 'spp_builder';

	/** Get singleton instance */
	public static function get_instance()
	{
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/** Constructor (private) */
	private function __construct()
	{
		$this->definitions = get_option(self::OPTION_KEY, []);

		// Register CPTs and taxonomies early
		add_action('init', [$this, 'spp_register_from_definitions'], 5);

		// Template loader: serve plugin templates only when theme doesn't provide them
		add_filter('template_include', [$this, 'spp_load_custom_templates'], 20);

		// Initialize admin
		if (is_admin()) {
			require_once SPP_PLUGIN_PATH . 'includes/class-SPP_Admin.php';
			SPP_Admin::maybe_init();
		}
	}

	/** Register CPTs and taxonomies stored in options */
	public function spp_register_from_definitions()
	{
		$this->definitions = get_option(self::OPTION_KEY, []);
		if (empty($this->definitions) || !is_array($this->definitions)) {
			return;
		}

		// Register post types first
		foreach ($this->definitions as $id => $def) {
			if (!empty($def['type']) && 'post_type' === $def['type']) {
				SPP_CPT::spp_register_from_definition($id, $def);

				// Create template file
				$this->spp_create_templates_for_definition($def);
			}
		}

		// Then taxonomies
		foreach ($this->definitions as $id => $def) {
			if (!empty($def['type']) && 'taxonomy' === $def['type']) {
				SPP_Taxonomy::spp_register_from_definition($id, $def);

				// Create template file
				$this->spp_create_templates_for_definition($def);
			}
		}
	}


	/**
	 * Create plugin template files for definition when needed.
	 *
	 * @param array $def
	 */
	public function spp_create_templates_for_definition(array $def)
	{
		if (empty($def) || empty($def['slug']) || empty($def['type'])) {
			return;
		}

		// Determine file content
		if ('post_type' === $def['type']) {
			$content = $this->spp_get_default_single_template_content($def['slug'], $def['labels'] ?? []);
			$filename = 'single-' . $def['slug'] . '.php';
		} elseif ('taxonomy' === $def['type']) {
			$content = $this->spp_get_default_taxonomy_template_content($def['slug'], $def['labels'] ?? []);
			$filename = 'taxonomy-' . $def['slug'] . '.php';
		} else {
			return;
		}

		// Plugin folder
		$plugin_dir = SPP_PLUGIN_PATH . 'templates/';
		if (!file_exists($plugin_dir)) {
			wp_mkdir_p($plugin_dir);
		}
		if (!file_exists($plugin_dir . $filename)) {
			$this->spp_write_file($plugin_dir . $filename, $content);
		}

		// Active theme folder (child theme)
		$theme_templates_dir = get_stylesheet_directory() . '/templates/';
		if (!file_exists($theme_templates_dir)) {
			wp_mkdir_p($theme_templates_dir);
		}
		if (!file_exists($theme_templates_dir . $filename)) {
			$this->spp_write_file($theme_templates_dir . $filename, $content);
		}
	}



	/**
	 * Remove generated template files when definition is deleted
	 *
	 * @param array $def
	 */
	public function spp_remove_templates_for_definition(array $def)
	{
		if (empty($def) || empty($def['slug']) || empty($def['type'])) {
			return;
		}

		$templates_dir = SPP_PLUGIN_PATH . 'templates/';

		if ('post_type' === $def['type']) {
			$filename = $templates_dir . 'single-' . $def['slug'] . '.php';
			$this->spp_delete_file_if_exists($filename);
		}

		if ('taxonomy' === $def['type']) {
			$filename = $templates_dir . 'taxonomy-' . $def['slug'] . '.php';
			$this->spp_delete_file_if_exists($filename);
		}
	}

	/**
	 * Generate the HTML for a single post template
	 */
	private function spp_generate_single_template_html()
	{
		ob_start();
		?>
		<main id="main" class="spp-site-main">
			<div class="spp-wrap">
				<?php if (have_posts()):
					while (have_posts()):
						the_post(); ?>
						<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
							<header class="spp-entry-header">
								<h1 class="spp-entry-title"><?php the_title(); ?></h1>
							</header>
							<div class="spp-entry-content"><?php the_content(); ?></div>
							<?php if (comments_open() || get_comments_number()): ?>
								<div class="spp-comments-area"><?php comments_template(); ?></div>
							<?php endif; ?>
						</article>
					<?php endwhile; else: ?>
					<p><?php esc_html_e('No content found.', 'spp-taxonomy-post-builder'); ?></p>
				<?php endif; ?>
			</div>
		</main>
		<?php
		return ob_get_clean();
	}

	/**
	 * Generate the HTML for a taxonomy template
	 */
	private function spp_generate_taxonomy_template_html()
	{
		ob_start();
		?>
		<main id="main" class="spp-site-main">
			<div class="spp-wrap">
				<header class="spp-archive-header">
					<h1 class="spp-archive-title"><?php single_term_title(); ?></h1>
					<div class="spp-taxonomy-description"><?php echo term_description(); ?></div>
				</header>

				<?php if (have_posts()): ?>
					<div class="spp-taxonomy-posts">
						<?php while (have_posts()):
							the_post(); ?>
							<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
								<header class="spp-entry-header">
									<h2 class="spp-entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
								</header>
								<div class="spp-entry-summary"><?php the_excerpt(); ?></div>
							</article>
						<?php endwhile; ?>
					</div>

					<?php the_posts_pagination(); ?>

				<?php else: ?>
					<p><?php esc_html_e('No posts found in this taxonomy.', 'spp-taxonomy-post-builder'); ?></p>
				<?php endif; ?>
			</div>
		</main>
		<?php
		return ob_get_clean();
	}

	/**
	 * Default single template content
	 */
	private function spp_get_default_single_template_content($slug, $labels = [])
	{
		$singular = !empty($labels['singular']) ? $labels['singular'] : ucfirst($slug);
		return $this->spp_generate_single_template_html();
	}

	/**
	 * Default taxonomy template content
	 */
	private function spp_get_default_taxonomy_template_content($taxonomy, $labels = [])
	{
		$plural = !empty($labels['plural']) ? $labels['plural'] : ucfirst($taxonomy);
		return $this->spp_generate_taxonomy_template_html();
	}


	/**
	 * Write file using WP_Filesystem.
	 */
	private function spp_write_file($path, $content)
	{
		if (!function_exists('WP_Filesystem')) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$dir = dirname($path);
		if (!file_exists($dir)) {
			wp_mkdir_p($dir);
		}

		$creds = request_filesystem_credentials(site_url() . '/wp-admin/', '', false, $dir, []);
		if (false === $creds) {
			return false;
		}

		if (!WP_Filesystem($creds)) {
			return false;
		}

		global $wp_filesystem;
		if ($wp_filesystem && method_exists($wp_filesystem, 'put_contents')) {
			return $wp_filesystem->put_contents($path, $content, FS_CHMOD_FILE);
		}

		return false;
	}

	/**
	 * Delete file using WP_Filesystem.
	 */
	private function spp_delete_file_if_exists($path)
	{
		if (!function_exists('WP_Filesystem')) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$creds = request_filesystem_credentials(site_url() . '/wp-admin/', '', false, dirname($path), []);
		if (false === $creds) {
			return false;
		}

		if (!WP_Filesystem($creds)) {
			return false;
		}

		global $wp_filesystem;
		if ($wp_filesystem && method_exists($wp_filesystem, 'exists') && method_exists($wp_filesystem, 'delete')) {
			if ($wp_filesystem->exists($path)) {
				return $wp_filesystem->delete($path);
			}
		}

		return false;
	}

	/**
	 * Serve plugin templates when theme doesn't provide them.
	 *
	 * @param string $template
	 * @return string
	 */
	public function spp_load_custom_templates($template)
	{
		// For singular posts (CPT)
		if (is_singular()) {
			global $post;
			if ($post) {
				$post_type = get_post_type($post);
				if (!empty($post_type) && !locate_template("single-{$post_type}.php", false, false)) {
					$plugin_template = SPP_PLUGIN_PATH . "templates/single-{$post_type}.php";
					if (file_exists($plugin_template)) {
						return $plugin_template;
					}
				}
			}
		}

		// For taxonomy archives
		if (is_tax() || is_category() || is_tag()) {
			$term = get_queried_object();
			if ($term && !empty($term->taxonomy)) {
				$taxonomy = $term->taxonomy;
				if (!locate_template("taxonomy-{$taxonomy}.php", false, false)) {
					$plugin_template = SPP_PLUGIN_PATH . "templates/taxonomy-{$taxonomy}.php";
					if (file_exists($plugin_template)) {
						return $plugin_template;
					}
				}
			}
		}

		return $template;
	}
}
