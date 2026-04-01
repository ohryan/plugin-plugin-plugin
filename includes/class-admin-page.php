<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WP_Plugin_Builder_Admin_Page {

	public function init() {
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
		add_action( 'admin_notices', [ $this, 'maybe_show_first_prompt_notice' ] );
		add_action( 'wp_ajax_wpb_dismiss_first_prompt_notice', [ $this, 'dismiss_first_prompt_notice' ] );
	}

	public function register_menu() {
		add_management_page(
			__( 'Plugin! Plugin! Plugin!', 'wp-plugin-builder' ),
			__( 'Plugin! Plugin! Plugin!', 'wp-plugin-builder' ),
			'install_plugins',
			'wp-plugin-builder',
			[ $this, 'render_page' ]
		);
	}

	public function enqueue_scripts( $hook ) {
		if ( 'tools_page_wp-plugin-builder' !== $hook ) {
			return;
		}

		wp_enqueue_script(
			'wp-plugin-builder',
			WP_PLUGIN_BUILDER_URL . 'assets/builder.js',
			[],
			WP_PLUGIN_BUILDER_VERSION,
			true
		);

		wp_enqueue_style(
			'wp-plugin-builder',
			WP_PLUGIN_BUILDER_URL . 'assets/builder.css',
			[],
			WP_PLUGIN_BUILDER_VERSION
		);

		wp_localize_script( 'wp-plugin-builder', 'wpPluginBuilder', [
			'restUrl'          => rest_url( 'wp-plugin-builder/v1/' ),
			'nonce'            => wp_create_nonce( 'wp_rest' ),
			'conversationId'   => isset( $_GET['conversation_id'] ) ? absint( $_GET['conversation_id'] ) : null,
			'conversationsUrl' => admin_url( 'tools.php?page=wp-plugin-builder-conversations' ),
		] );
	}

	public function maybe_show_first_prompt_notice() {
		if ( ! current_user_can( 'install_plugins' ) ) {
			return;
		}

		if ( get_user_meta( get_current_user_id(), 'wpb_first_prompt_notice_dismissed', true ) ) {
			return;
		}

		$store         = new WP_Plugin_Builder_Conversation_Store();
		$conversations = $store->list( 1 );

		if ( ! empty( $conversations ) ) {
			// They've already made something. Leave them alone.
			return;
		}

		$url   = admin_url( 'tools.php?page=wp-plugin-builder' );
		$nonce = wp_create_nonce( 'wpb_dismiss_first_prompt_notice' );
		?>
		<div class="notice notice-info is-dismissible" id="wpb-first-prompt-notice">
			<p>
				<strong><?php esc_html_e( 'Plugin! Plugin! Plugin! is installed and waiting.', 'wp-plugin-builder' ); ?></strong>
				<?php esc_html_e( 'You could describe a plugin right now. It would take maybe 30 seconds. The AI is just sitting there.', 'wp-plugin-builder' ); ?>
				<a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Make your first plugin →', 'wp-plugin-builder' ); ?></a>
			</p>
		</div>
		<script>
		( function() {
			var notice = document.getElementById( 'wpb-first-prompt-notice' );
			if ( ! notice ) return;
			notice.addEventListener( 'click', function( e ) {
				if ( e.target.classList.contains( 'notice-dismiss' ) ) {
					fetch( ajaxurl, {
						method: 'POST',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
						body: 'action=wpb_dismiss_first_prompt_notice&nonce=<?php echo esc_js( $nonce ); ?>'
					} );
				}
			} );
		} )();
		</script>
		<?php
	}

	public function dismiss_first_prompt_notice() {
		check_ajax_referer( 'wpb_dismiss_first_prompt_notice', 'nonce' );
		update_user_meta( get_current_user_id(), 'wpb_first_prompt_notice_dismissed', true );
		wp_die();
	}

	public function render_page() {
		$ai_available = function_exists( 'wp_ai_client_prompt' )
			&& wp_ai_client_prompt()->is_supported_for_text_generation();
		?>
		<div class="wrap" id="wp-plugin-builder">

			<h1 class="wp-heading-inline"><?php esc_html_e( 'Plugin! Plugin! Plugin!', 'wp-plugin-builder' ); ?></h1>
			<a href="<?php echo esc_url( admin_url( 'tools.php?page=wp-plugin-builder-conversations' ) ); ?>" class="page-title-action">
				<?php esc_html_e( 'Saved Plugins', 'wp-plugin-builder' ); ?>
			</a>
			<hr class="wp-header-end">

			<?php if ( ! $ai_available ) : ?>
				<div class="notice notice-warning">
					<p><?php esc_html_e( 'No AI provider is configured. Please set one up under Settings > Connectors.', 'wp-plugin-builder' ); ?></p>
				</div>
			<?php else : ?>

			<div id="wpb-layout">

				<!-- Left column: chat -->
				<div id="wpb-chat-col">

					<div id="wpb-error" style="display:none;"></div>

					<div id="wpb-thread" role="log" aria-live="polite">
						<div id="wpb-thread-empty">
							<p><?php esc_html_e( 'Describe the plugin you want to build. You can ask for changes at any point.', 'wp-plugin-builder' ); ?></p>
						</div>
					</div>

					<div id="wpb-input-area">
						<textarea
							id="wpb-input"
							rows="3"
							placeholder="<?php esc_attr_e( 'Describe your plugin, or ask for changes… (Ctrl+Enter to send)', 'wp-plugin-builder' ); ?>"
						></textarea>
						<div id="wpb-input-actions">
							<button id="wpb-send-btn" class="button button-primary">
								<?php esc_html_e( 'Send', 'wp-plugin-builder' ); ?>
							</button>
							<span id="wpb-send-spinner" class="spinner"></span>
						</div>
					</div>

				</div>

				<!-- Right column: generated code -->
				<div id="wpb-code-col" style="display:none;">
					<div id="wpb-code-panel-header">
						<h2 id="wpb-code-plugin-name"></h2>
						<button id="wpb-toggle-code-btn" class="button">
							<?php esc_html_e( 'Hide Code', 'wp-plugin-builder' ); ?>
						</button>
					</div>

					<textarea id="wpb-code" spellcheck="false"></textarea>

					<div id="wpb-install-area">
						<button id="wpb-install-btn" class="button button-primary" disabled>
							<?php esc_html_e( 'Install &amp; Activate', 'wp-plugin-builder' ); ?>
						</button>
						<span id="wpb-install-spinner" class="spinner"></span>
						<div id="wpb-install-result"></div>
					</div>
				</div>

			</div>

			<?php endif; ?>
		</div>
		<?php
	}
}
