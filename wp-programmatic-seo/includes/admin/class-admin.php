<?php
/**
 * Admin UI registration.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Admin;

/**
 * Class Admin
 */
class Admin {

	/**
	 * Register admin hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_pages' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'cron_schedules', array( $this, 'add_cron_schedules' ) );
	}

	/**
	 * Add admin menu pages.
	 */
	public function add_menu_pages(): void {
		add_menu_page(
			__( 'Programmatic SEO', 'wp-programmatic-seo' ),
			__( 'pSEO', 'wp-programmatic-seo' ),
			'manage_options',
			'wp-pseo',
			array( $this, 'render_dashboard' ),
			'dashicons-networking',
			30
		);

		add_submenu_page(
			'wp-pseo',
			__( 'Data Sources', 'wp-programmatic-seo' ),
			__( 'Data Sources', 'wp-programmatic-seo' ),
			'manage_options',
			'wp-pseo-sources',
			array( $this, 'render_sources' )
		);

		add_submenu_page(
			'wp-pseo',
			__( 'Templates', 'wp-programmatic-seo' ),
			__( 'Templates', 'wp-programmatic-seo' ),
			'manage_options',
			'wp-pseo-templates',
			array( $this, 'render_templates' )
		);

		add_submenu_page(
			'wp-pseo',
			__( 'Generation Queue', 'wp-programmatic-seo' ),
			__( 'Queue', 'wp-programmatic-seo' ),
			'manage_options',
			'wp-pseo-queue',
			array( $this, 'render_queue' )
		);

		add_submenu_page(
			'wp-pseo',
			__( 'SEO Audit', 'wp-programmatic-seo' ),
			__( 'SEO Audit', 'wp-programmatic-seo' ),
			'manage_options',
			'wp-pseo-audit',
			array( $this, 'render_audit' )
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( string $hook ): void {
		if ( ! str_contains( $hook, 'wp-pseo' ) ) {
			return;
		}

		wp_enqueue_style(
			'wp-pseo-admin',
			WP_PSEO_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			WP_PSEO_VERSION
		);

		$asset_deps = array( 'wp-element', 'wp-components', 'wp-api-fetch', 'wp-i18n' );
		wp_enqueue_script(
			'wp-pseo-admin',
			WP_PSEO_PLUGIN_URL . 'admin/js/admin-app.js',
			$asset_deps,
			WP_PSEO_VERSION,
			true
		);

		wp_localize_script( 'wp-pseo-admin', 'wpPseoAdmin', array(
			'apiUrl'  => rest_url( 'wp-pseo/v1' ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'strings' => array(
				'spamWarning' => __( 'Mass-publishing templated pages with minimal unique value may violate Google\'s spam policies. Review the best practices guide before publishing.', 'wp-programmatic-seo' ),
				'spamLink'    => 'https://developers.google.com/search/docs/essentials/spam-policies',
			),
		) );
	}

	/**
	 * @param array<string, array<string, int|string>> $schedules Cron schedules.
	 * @return array<string, array<string, int|string>>
	 */
	public function add_cron_schedules( array $schedules ): array {
		$schedules['every_minute'] = array(
			'interval' => 60,
			'display'  => __( 'Every Minute', 'wp-programmatic-seo' ),
		);
		return $schedules;
	}

	/**
	 * Render dashboard page.
	 */
	public function render_dashboard(): void {
		$this->render_app_shell( 'dashboard' );
	}

	/**
	 * Render data sources page.
	 */
	public function render_sources(): void {
		$this->render_app_shell( 'sources' );
	}

	/**
	 * Render templates page.
	 */
	public function render_templates(): void {
		$this->render_app_shell( 'templates' );
	}

	/**
	 * Render queue monitor page.
	 */
	public function render_queue(): void {
		$this->render_app_shell( 'queue' );
	}

	/**
	 * Render SEO audit page.
	 */
	public function render_audit(): void {
		$this->render_app_shell( 'audit' );
	}

	/**
	 * @param string $view Current view.
	 */
	private function render_app_shell( string $view ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Programmatic SEO', 'wp-programmatic-seo' ); ?></h1>
			<div class="wp-pseo-spam-notice notice notice-warning">
				<p>
					<?php esc_html_e( 'Mass-publishing templated pages with minimal unique value may violate Google\'s spam policies on scaled content abuse.', 'wp-programmatic-seo' ); ?>
					<a href="https://developers.google.com/search/docs/essentials/spam-policies" target="_blank" rel="noopener">
						<?php esc_html_e( 'Read Google\'s guidance', 'wp-programmatic-seo' ); ?>
					</a>
				</p>
			</div>
			<div id="wp-pseo-admin-app" data-view="<?php echo esc_attr( $view ); ?>"></div>
		</div>
		<?php
	}
}
