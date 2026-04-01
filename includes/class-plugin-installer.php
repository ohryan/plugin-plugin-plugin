<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WP_Plugin_Builder_Plugin_Installer {

	public function install_and_activate( string $plugin_name, string $plugin_slug, string $php_code ) {
		$plugin_slug = sanitize_title( $plugin_slug );

		if ( empty( $plugin_slug ) ) {
			return new WP_Error( 'invalid_slug', __( 'Invalid plugin slug.', 'wp-plugin-builder' ) );
		}

		if ( strpos( ltrim( $php_code ), '<?php' ) !== 0 ) {
			return new WP_Error( 'invalid_code', __( 'Generated code does not appear to be valid PHP.', 'wp-plugin-builder' ) );
		}

		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		global $wp_filesystem;
		WP_Filesystem();

		if ( ! function_exists( 'activate_plugin' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugin_dir      = WP_CONTENT_DIR . '/plugins/' . $plugin_slug;
		$plugin_file     = $plugin_dir . '/' . $plugin_slug . '.php';
		$plugin_rel_file = $plugin_slug . '/' . $plugin_slug . '.php';
		$is_update       = $wp_filesystem->exists( $plugin_file );

		if ( $is_update ) {
			return $this->update( $plugin_name, $plugin_rel_file, $plugin_file, $php_code );
		}

		return $this->install( $plugin_name, $plugin_dir, $plugin_file, $plugin_rel_file, $php_code );
	}

	// -------------------------------------------------------------------------

	private function install( string $plugin_name, string $plugin_dir, string $plugin_file, string $plugin_rel_file, string $php_code ) {
		global $wp_filesystem;

		if ( ! $wp_filesystem->is_dir( $plugin_dir ) ) {
			if ( ! $wp_filesystem->mkdir( $plugin_dir, FS_CHMOD_DIR ) ) {
				return new WP_Error( 'mkdir_failed', __( 'Could not create plugin directory. Check filesystem permissions.', 'wp-plugin-builder' ) );
			}
		}

		if ( ! $wp_filesystem->put_contents( $plugin_file, $php_code, FS_CHMOD_FILE ) ) {
			$wp_filesystem->rmdir( $plugin_dir );
			return new WP_Error( 'write_failed', __( 'Could not write plugin file. Check filesystem permissions.', 'wp-plugin-builder' ) );
		}

		$activate = activate_plugin( $plugin_rel_file );

		if ( is_wp_error( $activate ) ) {
			$wp_filesystem->delete( $plugin_file );
			$wp_filesystem->rmdir( $plugin_dir );
			return $activate;
		}

		return [
			'success'     => true,
			'updated'     => false,
			'plugin_file' => $plugin_rel_file,
			'message'     => sprintf(
				/* translators: %s: plugin name */
				__( '"%s" has been installed and activated successfully.', 'wp-plugin-builder' ),
				$plugin_name
			),
		];
	}

	private function update( string $plugin_name, string $plugin_rel_file, string $plugin_file, string $php_code ) {
		global $wp_filesystem;

		// Deactivate before overwriting so WordPress doesn't run stale code.
		if ( is_plugin_active( $plugin_rel_file ) ) {
			deactivate_plugins( $plugin_rel_file );
		}

		if ( ! $wp_filesystem->put_contents( $plugin_file, $php_code, FS_CHMOD_FILE ) ) {
			return new WP_Error( 'write_failed', __( 'Could not update plugin file. Check filesystem permissions.', 'wp-plugin-builder' ) );
		}

		$activate = activate_plugin( $plugin_rel_file );

		if ( is_wp_error( $activate ) ) {
			return $activate;
		}

		return [
			'success'     => true,
			'updated'     => true,
			'plugin_file' => $plugin_rel_file,
			'message'     => sprintf(
				/* translators: %s: plugin name */
				__( '"%s" has been updated and reactivated successfully.', 'wp-plugin-builder' ),
				$plugin_name
			),
		];
	}
}
