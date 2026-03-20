<?php
/**
 * Transient-based cache helper for event queries.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_Cache {

	private const CACHE_GROUP  = 'wem_events';
	private const CACHE_TTL    = HOUR_IN_SECONDS * 6;

	public static function get( string $key ): mixed {
		return get_transient( self::make_key( $key ) );
	}

	public static function set( string $key, mixed $value ): void {
		set_transient( self::make_key( $key ), $value, self::CACHE_TTL );
	}

	public static function delete( string $key ): void {
		delete_transient( self::make_key( $key ) );
	}

	/**
	 * Deletes all cached event query transients related to the given post.
	 * We cannot enumerate transient keys easily, so we use a version-bump approach.
	 */
	public static function bust_event_cache( int $post_id = 0 ): void {
		$version = (int) get_option( 'wem_cache_version', 0 );
		update_option( 'wem_cache_version', $version + 1, false );
	}

	/**
	 * Prefixes the key with the current cache version so old transients are
	 * effectively ignored without requiring deletion loops.
	 */
	private static function make_key( string $key ): string {
		$version = (int) get_option( 'wem_cache_version', 0 );
		return 'wem_' . $version . '_' . md5( $key );
	}
}
