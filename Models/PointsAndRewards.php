<?php
/**
 * Points and Rewards Model
 *
 * Handles points history storage and queries.
 *
 * @package FME_PAR
 * @subpackage Models
 */

namespace FME_PAR\Models;

use FME_PAR\Core\CoreServices;
use FME_PAR\Services\PointsService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PointsAndRewards
 *
 * Manages user points balance and transaction history.
 */
class PointsAndRewards extends CoreServices {

	const HISTORY_TABLE_SUFFIX    = 'fme_par_points_history';
	const HISTORY_META_TABLE_SUFFIX = 'fme_par_points_history_meta';

	/**
	 * Ensure points history table exists (self-healing).
	 *
	 * @return void
	 */
	private function ensureHistoryTableExists() {
		global $wpdb;
		$table_name = $wpdb->prefix . self::HISTORY_TABLE_SUFFIX;

		// Fast path: table exists.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $exists === $table_name ) {
			$this->ensureHistoryMetaTableExists( $table_name );
			return;
		}

		$charset_collate = $wpdb->get_charset_collate();
		$sql = "CREATE TABLE IF NOT EXISTS $table_name (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			points int(11) NOT NULL,
			balance_after int(11) NOT NULL DEFAULT 0,
			type varchar(50) NOT NULL,
			reference varchar(255) DEFAULT NULL,
			reference_id bigint(20) DEFAULT NULL,
			note text DEFAULT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY user_id (user_id),
			KEY type (type),
			KEY created_at (created_at)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		$this->ensureHistoryMetaTableExists( $table_name );
	}

	/**
	 * Ensure points history meta table exists (for additional key-value data per history row).
	 *
	 * @param string $history_table_name Full name of the history table (with prefix).
	 * @return void
	 */
	private function ensureHistoryMetaTableExists( $history_table_name ) {
		global $wpdb;
		$meta_table_name = $wpdb->prefix . self::HISTORY_META_TABLE_SUFFIX;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $meta_table_name ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $exists === $meta_table_name ) {
			return;
		}

		$charset_collate = $wpdb->get_charset_collate();
		$sql = "CREATE TABLE IF NOT EXISTS $meta_table_name (
			meta_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			history_id bigint(20) unsigned NOT NULL,
			meta_key varchar(255) DEFAULT NULL,
			meta_value longtext DEFAULT NULL,
			PRIMARY KEY (meta_id),
			KEY history_id (history_id),
			KEY meta_key (meta_key(191))
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Singleton instance
	 *
	 * @var PointsAndRewards|null
	 */
	private static $instance = null;

	/**
	 * Constructor
	 */
	private function __construct() {}

	/**
	 * Get the singleton instance
	 *
	 * @return PointsAndRewards
	 */
	public static function boot() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Public entry point to ensure the history table exists.
	 *
	 * Can be safely called on plugin activation or runtime.
	 *
	 * @return void
	 */
	public static function installHistoryTable() {
		$instance = self::boot();
		$instance->ensureHistoryTableExists();
	}

	// User balance operations have moved to the UserPoints model.

	/**
	 * Log points transaction to history
	 *
	 * @param int    $user_id       User ID
	 * @param int    $points        Points delta (positive or negative)
	 * @param int    $balance_after Balance after transaction
	 * @param string $type          Transaction type
	 * @param string $reference    Reference
	 * @param int    $reference_id  Reference ID
	 * @param string $note          Optional note
	 * @return int Inserted history row ID, or 0 on failure (use this to store meta via addHistoryMeta).
	 */
	public function logPointsHistory( $user_id, $points, $balance_after, $type = 'manual', $reference = '', $reference_id = 0, $note = '' ) {
		$this->ensureHistoryTableExists();
		global $wpdb;
		$table = $wpdb->prefix . self::HISTORY_TABLE_SUFFIX;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->insert(
			$table,
			array(
				'user_id'       => $user_id,
				'points'        => $points,
				'balance_after' => $balance_after,
				'type'          => $type,
				'reference'     => $reference,
				'reference_id'  => $reference_id,
				'note'          => $note,
			),
			array( '%d', '%d', '%d', '%s', '%s', '%d', '%s' )
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->insert_id ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Get points history for user
	 *
	 * @param int $user_id User ID
	 * @param int $limit   Number of records
	 * @return array
	 */
	public function getPointsHistory( $user_id = 0, $limit = 50 ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return array();
		}
		$this->ensureHistoryTableExists();
		global $wpdb;
		
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}fme_par_points_history WHERE user_id = %d ORDER BY created_at DESC LIMIT %d",
				$user_id,
				$limit
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return is_array( $results ) ? $results : array();
	}

	/**
	 * Get overview of customer points (earned/redeemed) for all users with history.
	 *
	 * Used by the admin "Manage Points" table.
	 *
	 * @return array[]
	 */
	public function getCustomersPointsOverview() {
		$this->ensureHistoryTableExists();
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names are internal constants, no user input.
		$rows = $wpdb->get_results(
			"SELECT
				u.ID          AS user_id,
				u.display_name,
				u.user_email,
				SUM(CASE WHEN h.points > 0 THEN h.points ELSE 0 END)  AS total_earned,
				SUM(CASE WHEN h.points < 0 THEN -h.points ELSE 0 END) AS total_redeemed
			FROM {$wpdb->users} u
			INNER JOIN {$wpdb->prefix}fme_par_points_history h ON u.ID = h.user_id
			GROUP BY u.ID, u.display_name, u.user_email
			ORDER BY u.user_email ASC",
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Get lifetime earned points (sum of positive history rows) for a user.
	 *
	 * @param int $user_id User ID.
	 * @return int
	 */
	public function getLifetimeEarnedPoints( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return 0;
		}

		$this->ensureHistoryTableExists();
		global $wpdb;
		// $table = $wpdb->prefix . self::HISTORY_TABLE_SUFFIX;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(points), 0) FROM {$wpdb->prefix}fme_par_points_history WHERE user_id = %d AND points > 0",
				$user_id
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return max( 0, (int) $total );
	}

	/**
	 * Get all user IDs that have points history (earned or spent).
	 *
	 * @return int[]
	 */
	public function getUsersWithHistory() {
		$this->ensureHistoryTableExists();
		global $wpdb;
		// $table = $wpdb->prefix . self::HISTORY_TABLE_SUFFIX;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col( "SELECT DISTINCT user_id FROM {$wpdb->prefix}fme_par_points_history WHERE user_id > 0" );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( ! is_array( $ids ) ) {
			return array();
		}

		return array_map( 'intval', $ids );
	}

	/**
	 * Get full points history for a user, ascending by time.
	 *
	 * @param int $user_id User ID.
	 * @return array<int, array<string, mixed>>
	 */
	public function getUserHistoryAsc( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return array();
		}

		$this->ensureHistoryTableExists();
		global $wpdb;
		// $table = $wpdb->prefix . self::HISTORY_TABLE_SUFFIX;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT points, type, created_at FROM {$wpdb->prefix}fme_par_points_history WHERE user_id = %d ORDER BY created_at ASC, id ASC",
				$user_id
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Get meta value(s) for a points history row.
	 *
	 * @param int    $history_id History row ID (from fme_par_points_history.id).
	 * @param string $meta_key   Optional. Meta key. If empty, returns all meta for the row.
	 * @param bool   $single     Optional. If true, return only the first value. Default true.
	 * @return mixed Single value, array of values, or empty string/array.
	 */
	public function getHistoryMeta( $history_id, $meta_key = '', $single = true ) {
		$this->ensureHistoryTableExists();
		global $wpdb;
		// $meta_table = $wpdb->prefix . self::HISTORY_META_TABLE_SUFFIX;
		$history_id = (int) $history_id;
		if ( $history_id <= 0 ) {
			return $single ? '' : array();
		}
		if ( $meta_key ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $single ) {
				$value = $wpdb->get_var( $wpdb->prepare(
					"SELECT meta_value FROM {$wpdb->prefix}fme_par_points_history_meta WHERE history_id = %d AND meta_key = %s LIMIT 1",
					$history_id,
					$meta_key
				) );
				return null !== $value ? $value : '';
			}
			$results = $wpdb->get_col( $wpdb->prepare(
				"SELECT meta_value FROM {$wpdb->prefix}fme_par_points_history_meta WHERE history_id = %d AND meta_key = %s",
				$history_id,
				$meta_key
			) );
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return is_array( $results ) ? $results : array();
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results( $wpdb->prepare(
			"SELECT meta_key, meta_value FROM {$wpdb->prefix}fme_par_points_history_meta WHERE history_id = %d",
			$history_id
		), ARRAY_A );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( ! is_array( $results ) || empty( $results ) ) {
			return $single ? '' : array();
		}
		$meta = array();
		foreach ( $results as $row ) {
			$key = $row['meta_key'];
			if ( ! isset( $meta[ $key ] ) ) {
				$meta[ $key ] = $row['meta_value'];
			} else {
				if ( ! is_array( $meta[ $key ] ) ) {
					$meta[ $key ] = array( $meta[ $key ] );
				}
				$meta[ $key ][] = $row['meta_value'];
			}
		}
		return $single ? '' : $meta;
	}

	/**
	 * Add meta for a points history row (allows multiple values per key).
	 *
	 * @param int    $history_id History row ID.
	 * @param string $meta_key   Meta key.
	 * @param mixed  $meta_value Meta value (will be serialized if non-scalar).
	 * @return bool True on success.
	 */
	public function addHistoryMeta( $history_id, $meta_key, $meta_value ) {
		$this->ensureHistoryTableExists();
		global $wpdb;
		$meta_table = $wpdb->prefix . self::HISTORY_META_TABLE_SUFFIX;
		$history_id = (int) $history_id;
		if ( $history_id <= 0 || '' === $meta_key ) {
			return false;
		}
		$meta_value = maybe_serialize( $meta_value );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->insert(
			$meta_table,
			array(
				'history_id'  => $history_id,
				'meta_key'    => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $meta_value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			),
			array( '%d', '%s', '%s' )
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return false !== $result;
	}

	/**
	 * Update meta for a points history row (replaces first matching key, or adds if not exists).
	 *
	 * @param int    $history_id History row ID.
	 * @param string $meta_key   Meta key.
	 * @param mixed  $meta_value Meta value (will be serialized if non-scalar).
	 * @return bool True on success.
	 */
	public function updateHistoryMeta( $history_id, $meta_key, $meta_value ) {
		$this->ensureHistoryTableExists();
		global $wpdb;
		$meta_table = $wpdb->prefix . self::HISTORY_META_TABLE_SUFFIX;
		$history_id = (int) $history_id;
		if ( $history_id <= 0 ||  '' === $meta_key ) {
			return false;
		}
		$existing = $this->getHistoryMeta( $history_id, $meta_key, true );
		$meta_value = maybe_serialize( $meta_value );
		if ( '' === $existing || null === $existing ) {
			return $this->addHistoryMeta( $history_id, $meta_key, $meta_value );
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->update(
			$meta_table,
			array( 'meta_value' => $meta_value ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			array(
				'history_id' => $history_id,
				'meta_key'   => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			),
			array( '%s' ),
			array( '%d', '%s' )
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return false !== $result;
	}

	/**
	 * Delete meta for a points history row.
	 *
	 * @param int    $history_id History row ID.
	 * @param string $meta_key   Optional. If provided, only delete this key; otherwise delete all meta for the row.
	 * @return bool True on success.
	 */
	public function deleteHistoryMeta( $history_id, $meta_key = '' ) {
		$this->ensureHistoryTableExists();
		global $wpdb;
		$meta_table = $wpdb->prefix . self::HISTORY_META_TABLE_SUFFIX;
		$history_id = (int) $history_id;
		if ( $history_id <= 0 ) {
			return false;
		}
		$where = array( 'history_id' => $history_id );
		$where_format = array( '%d' );
		if ( '' !== $meta_key ) {
			$where['meta_key'] = $meta_key; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$where_format[] = '%s';
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->delete( $meta_table, $where, $where_format );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return false !== $result;
	}

	// Cart redemption operations have moved to the CartRedemption model.
}
