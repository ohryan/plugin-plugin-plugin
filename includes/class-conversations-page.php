<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WP_Plugin_Builder_Conversations_Page {

	public function init() {
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
		add_action( 'admin_post_wpb_delete_conversation', [ $this, 'handle_delete' ] );
	}

	public function register_menu() {
		add_submenu_page(
			'tools.php',
			__( 'Saved Plugins', 'wp-plugin-builder' ),
			__( 'Saved Plugins', 'wp-plugin-builder' ),
			'install_plugins',
			'wp-plugin-builder-conversations',
			[ $this, 'render_page' ]
		);
	}

	public function handle_delete() {
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'wp-plugin-builder' ) );
		}

		check_admin_referer( 'wpb_delete_conversation' );

		$id = isset( $_POST['conversation_id'] ) ? absint( $_POST['conversation_id'] ) : 0;

		if ( $id ) {
			$store = new WP_Plugin_Builder_Conversation_Store();
			$store->delete( $id );
		}

		wp_safe_redirect( admin_url( 'tools.php?page=wp-plugin-builder-conversations&deleted=1' ) );
		exit;
	}

	public function render_page() {
		$store         = new WP_Plugin_Builder_Conversation_Store();
		$conversations = $store->list();
		$new_url       = admin_url( 'tools.php?page=wp-plugin-builder' );
		$deleted       = isset( $_GET['deleted'] );
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Saved Plugins', 'wp-plugin-builder' ); ?></h1>
			<a href="<?php echo esc_url( $new_url ); ?>" class="page-title-action">
				<?php esc_html_e( '+ New Plugin', 'wp-plugin-builder' ); ?>
			</a>
			<hr class="wp-header-end">

			<?php if ( $deleted ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Conversation deleted.', 'wp-plugin-builder' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( empty( $conversations ) ) : ?>
				<p><?php esc_html_e( "You haven't created any plugins yet.", 'wp-plugin-builder' ); ?>
					<a href="<?php echo esc_url( $new_url ); ?>"><?php esc_html_e( 'Build your first one →', 'wp-plugin-builder' ); ?></a>
				</p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Conversation', 'wp-plugin-builder' ); ?></th>
							<th><?php esc_html_e( 'Plugin', 'wp-plugin-builder' ); ?></th>
							<th><?php esc_html_e( 'Last Updated', 'wp-plugin-builder' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $conversations as $convo ) :
							$resume_url = admin_url( 'tools.php?page=wp-plugin-builder&conversation_id=' . $convo['id'] );
							$is_active  = ! empty( $convo['plugin_slug'] ) && is_plugin_active( $convo['plugin_slug'] . '/' . $convo['plugin_slug'] . '.php' );
						?>
						<tr>
							<td>
								<strong>
									<a href="<?php echo esc_url( $resume_url ); ?>">
										<?php echo esc_html( $convo['title'] ); ?>
									</a>
								</strong>
							</td>
							<td>
								<?php if ( $convo['plugin_name'] ) : ?>
									<?php echo esc_html( $convo['plugin_name'] ); ?>
									<?php if ( $is_active ) : ?>
										<span class="wpb-badge wpb-badge--active"><?php esc_html_e( 'Active', 'wp-plugin-builder' ); ?></span>
									<?php endif; ?>
								<?php else : ?>
									<span class="wpb-muted"><?php esc_html_e( '—', 'wp-plugin-builder' ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( human_time_diff( strtotime( $convo['modified'] ), time() ) . ' ago' ); ?></td>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
									<input type="hidden" name="action" value="wpb_delete_conversation">
									<input type="hidden" name="conversation_id" value="<?php echo absint( $convo['id'] ); ?>">
									<?php wp_nonce_field( 'wpb_delete_conversation' ); ?>
									<button
										type="submit"
										class="button button-link-delete"
										onclick="return confirm('<?php esc_attr_e( 'Delete this conversation? This cannot be undone.', 'wp-plugin-builder' ); ?>')"
									>
										<?php esc_html_e( 'Delete', 'wp-plugin-builder' ); ?>
									</button>
								</form>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<style>
			.wpb-badge {
				display: inline-block;
				padding: 1px 7px;
				border-radius: 10px;
				font-size: 11px;
				font-weight: 600;
				vertical-align: middle;
				margin-left: 6px;
			}
			.wpb-badge--active { background: #d1fae5; color: #065f46; }
			.wpb-muted { color: #aaa; }
		</style>
		<?php
	}
}
