<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WP_Plugin_Builder_Job_Queue {

	const PREFIX = 'wpb_job_';
	const TTL    = HOUR_IN_SECONDS;

	/**
	 * Create a new pending job. Returns the job ID.
	 */
	public function create( int $user_id, string $message, ?int $conversation_id ): string {
		$job_id = bin2hex( random_bytes( 16 ) ); // 128-bit random — unguessable

		set_transient( self::PREFIX . $job_id, [
			'status'          => 'pending',
			'user_id'         => $user_id,
			'message'         => $message,
			'conversation_id' => $conversation_id,
			'created'         => time(),
		], self::TTL );

		return $job_id;
	}

	/**
	 * Retrieve a job by ID. Returns null if not found or expired.
	 */
	public function get( string $job_id ): ?array {
		$job = get_transient( self::PREFIX . $job_id );
		return is_array( $job ) ? $job : null;
	}

	/**
	 * Mark a job as complete and store the result.
	 */
	public function complete( string $job_id, array $result ): void {
		$this->update( $job_id, [
			'status'    => 'complete',
			'result'    => $result,
			'completed' => time(),
		] );
	}

	/**
	 * Mark a job as failed and store the error message.
	 */
	public function fail( string $job_id, string $message ): void {
		$this->update( $job_id, [
			'status' => 'failed',
			'error'  => $message,
		] );
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	private function update( string $job_id, array $changes ): void {
		$job = $this->get( $job_id );
		if ( $job ) {
			set_transient( self::PREFIX . $job_id, array_merge( $job, $changes ), self::TTL );
		}
	}
}
