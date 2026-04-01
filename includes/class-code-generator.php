<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WP_Plugin_Builder_Code_Generator {

	/**
	 * Generate or refine a plugin.
	 *
	 * @param string $message The current user message.
	 * @param array  $history Previous turns: [ ['role' => 'user'|'model', 'content' => '...'], … ]
	 */
	public function generate( string $message, array $history = [] ) {
		$schema = [
			'type'                 => 'object',
			'additionalProperties' => false,
			'properties'           => [
				'message'     => [ 'type' => 'string' ],
				'plugin_name' => [ 'type' => 'string' ],
				'plugin_slug' => [ 'type' => 'string' ],
				'description' => [ 'type' => 'string' ],
				'php_code'    => [ 'type' => 'string' ],
			],
			// Only 'message' is always required. Plugin fields are omitted
			// when the AI is clarifying, asking a question, or explaining.
			'required'             => [ 'message' ],
		];

		$full_message = $this->build_prompt( $message, $history );

		$result = wp_ai_client_prompt( $full_message )
			->using_system_instruction( $this->get_system_instruction() )
			->using_temperature( 0.2 )
			->as_json_response( $schema )
			->generate_text();

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$data = json_decode( $result, true );

		if ( json_last_error() !== JSON_ERROR_NONE || empty( $data['message'] ) ) {
			return new WP_Error(
				'parse_error',
				__( 'Failed to parse the AI response. Please try again.', 'wp-plugin-builder' )
			);
		}

		if ( ! empty( $data['plugin_slug'] ) ) {
			$data['plugin_slug'] = sanitize_title( $data['plugin_slug'] );
		}

		return $data;
	}

	/**
	 * Embed conversation history directly into the prompt text.
	 *
	 * Using with_history() proved unreliable when combined with
	 * as_json_response() — the model would lose context between turns.
	 * Embedding the transcript as plain text is more robust.
	 */
	private function build_prompt( string $message, array $history ): string {
		if ( empty( $history ) ) {
			return $message;
		}

		$transcript = "Conversation so far:\n\n";

		foreach ( $history as $turn ) {
			$role         = $turn['role'] === 'user' ? 'User' : 'Assistant';
			$transcript  .= "{$role}: {$turn['content']}\n\n";
		}

		return $transcript . "User: " . $message;
	}

	private function get_system_instruction(): string {
		$file = WP_PLUGIN_BUILDER_DIR . 'system-prompt.md';

		if ( file_exists( $file ) ) {
			return file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		}

		// Fallback if the file is missing.
		return 'You are an expert WordPress plugin developer. Generate single-file WordPress plugins following WordPress Coding Standards. Always include a proper plugin header and return valid PHP starting with <?php.';
	}
}
