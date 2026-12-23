<?php
/**
 * Slugs Manager - Core Class
 *
 * @version 2.9.1
 * @since   2.4.0
 *
 * @author WPFactory
 *
 * @package WPFactory\Slugs_Manager
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_Slugs_Manager_Core' ) ) :

	/**
	 * Alg_Slugs_Manager_Core class.
	 *
	 * @version 2.9.1
	 * @since   2.4.0
	 */
	class Alg_Slugs_Manager_Core {

		/**
		 * Old slugs deleted number.
		 *
		 * @version 2.6.5
		 * @since   2.6.5
		 *
		 * @var int
		 */
		public $old_slugs_deleted_num;

		/**
		 * Constructor.
		 *
		 * @version 2.5.1
		 * @since   2.4.0
		 */
		public function __construct() {
			add_action( 'admin_init', array( $this, 'manage_old_slugs' ) );
			add_action( 'admin_init', array( $this, 'maybe_flush_rewrite_rules' ) );
		}

		/**
		 * Maybe flush rewrite rules.
		 *
		 * @version 2.8.0
		 * @since   2.5.1
		 */
		public function maybe_flush_rewrite_rules() {
			if ( isset( $_REQUEST['alg_sm_flush_rewrite_rules'] ) ) {
				// Check nonce.
				if (
					! isset( $_REQUEST['alg_sm_flush_rewrite_rules_nonce'] ) ||
					! wp_verify_nonce(
						sanitize_text_field( wp_unslash( $_REQUEST['alg_sm_flush_rewrite_rules_nonce'] ) ),
						'alg-sm-flush-rewrite-rules'
					)
				) {
					add_action( 'admin_notices', array( $this, 'admin_notice_invalid_nonce' ) );
					return;
				}

				// Check user permissions.
				if ( ! current_user_can( 'manage_options' ) ) {
					add_action( 'admin_notices', array( $this, 'admin_notice_invalid_user' ) );
					return;
				}

				// Flush rewrite rules.
				flush_rewrite_rules();
				add_action( 'admin_notices', array( $this, 'admin_notice_rewrite_rules_flushed' ) );
			}
		}

		/**
		 * Delete old slugs.
		 *
		 * @version 2.9.1
		 * @since   2.2.0
		 *
		 * @param array|false $post_ids Post IDs to delete old slugs for. Default false (all posts).
		 *
		 * @return int Number of deleted old slugs.
		 */
		public function delete_old_slugs( $post_ids = false ) {
			return $this->delete_old_slugs_where( ( false === $post_ids ? false : 'post_id' ), $post_ids );
		}

		/**
		 * Delete selected old slugs, i.e., single rows. A post can have more than one old slug.
		 *
		 * @version 2.9.1
		 * @since   2.9.1
		 *
		 * @param array $meta_ids Post meta IDs.
		 *
		 * @return int Number of deleted old slugs.
		 */
		public function delete_old_slugs_by_meta_ids( $meta_ids ) {
			return $this->delete_old_slugs_where( 'meta_id', $meta_ids );
		}

		/**
		 * Delete old slugs from the database, and reset the WordPress cache for them.
		 *
		 * @version 2.9.1
		 * @since   2.9.1
		 *
		 * @param string|false $column `post_id`, `meta_id`, or false for all old slugs.
		 * @param array|false  $ids    IDs for the column.
		 *
		 * @return int Number of deleted old slugs.
		 */
		private function delete_old_slugs_where( $column, $ids ) {
			global $wpdb;

			$where = "WHERE meta_key = '_wp_old_slug'";
			if ( false !== $column ) {
				$ids = array_filter( array_map( 'intval', (array) $ids ) );
				if ( empty( $ids ) ) {
					return 0;
				}
				$where .= ( 'meta_id' === $column ? ' AND meta_id' : ' AND post_id' ) . ' IN (' . implode( ',', $ids ) . ')';
			}

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- `$where` has fixed text and integers only.
			$post_ids = $wpdb->get_col( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} {$where}" );
			if ( empty( $post_ids ) ) {
				return 0;
			}
			$deleted = (int) $wpdb->query( "DELETE FROM {$wpdb->postmeta} {$where}" );
			// phpcs:enable

			// Without this, the deleted old slugs keep redirecting on sites with a persistent object cache.
			$post_ids = array_map( 'intval', $post_ids );
			if ( function_exists( 'wp_cache_delete_multiple' ) ) {
				wp_cache_delete_multiple( $post_ids, 'post_meta' );
			} else {
				foreach ( $post_ids as $post_id ) {
					wp_cache_delete( $post_id, 'post_meta' );
				}
			}
			wp_cache_set( 'last_changed', microtime(), 'posts' );

			return $deleted;
		}

		/**
		 * Get old slugs.
		 *
		 * @version 2.5.0
		 * @since   2.4.0
		 */
		public function get_old_slugs() {
			global $wpdb;
			$query = "SELECT * FROM {$wpdb->prefix}postmeta WHERE meta_key = '_wp_old_slug' ORDER BY post_id";
			return $wpdb->get_results( $query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		}

		/**
		 * Count old slugs.
		 *
		 * @version 2.9.1
		 * @since   2.9.1
		 *
		 * @return int
		 */
		public function count_old_slugs() {
			global $wpdb;
			return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_wp_old_slug'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		/**
		 * Get one page of old slugs.
		 *
		 * @version 2.9.1
		 * @since   2.9.1
		 *
		 * @param int $per_page Rows per page.
		 * @param int $offset   Rows to skip.
		 *
		 * @return array
		 */
		public function get_old_slugs_page( $per_page, $offset ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->postmeta} WHERE meta_key = '_wp_old_slug' ORDER BY post_id, meta_id LIMIT %d OFFSET %d",
					$per_page,
					$offset
				)
			);
		}

		/**
		 * Manage old slugs.
		 *
		 * @version 2.9.1
		 * @since   2.0.0
		 *
		 * @todo (dev) `$_POST` to `$_REQUEST`?
		 */
		public function manage_old_slugs() {
			if (
				isset( $_POST['alg_slugs_manager_remove_old_slugs'] ) ||
				isset( $_POST['alg_slugs_manager_remove_selected_old_slugs'] )
			) {
				// Check nonce.
				if (
					! isset( $_REQUEST['alg_sm_remove_old_slugs_nonce'] ) ||
					! wp_verify_nonce(
						sanitize_text_field( wp_unslash( $_REQUEST['alg_sm_remove_old_slugs_nonce'] ) ),
						'alg-sm-remove-old-slugs'
					)
				) {
					add_action( 'admin_notices', array( $this, 'admin_notice_invalid_nonce' ) );
					return;
				}

				// Check user permissions.
				if ( ! current_user_can( 'manage_options' ) ) {
					add_action( 'admin_notices', array( $this, 'admin_notice_invalid_user' ) );
					return;
				}
			}

			if ( isset( $_POST['alg_slugs_manager_remove_old_slugs'] ) ) {

				// Remove *all* old slugs.
				if ( $this->count_old_slugs() > 0 ) {
					// Old slugs found.
					$this->old_slugs_deleted_num = $this->delete_old_slugs();
					add_action( 'admin_notices', array( $this, 'admin_notice_old_slugs_deleted' ) );
				}
			} elseif ( isset( $_POST['alg_slugs_manager_remove_selected_old_slugs'] ) ) {

				// Remove *selected* old slugs.
				if ( ! empty( $_POST['alg_slugs_manager_meta_ids'] ) && is_array( $_POST['alg_slugs_manager_meta_ids'] ) ) {
					$this->old_slugs_deleted_num = $this->delete_old_slugs_by_meta_ids(
						array_map( 'intval', wp_unslash( $_POST['alg_slugs_manager_meta_ids'] ) )
					);
					add_action( 'admin_notices', array( $this, 'admin_notice_old_slugs_deleted' ) );
				} elseif ( ! empty( $_POST['alg_slugs_manager_post_ids'] ) && is_array( $_POST['alg_slugs_manager_post_ids'] ) ) {
					// Page that was opened before the plugin was updated to v2.9.1.
					$this->old_slugs_deleted_num = $this->delete_old_slugs(
						array_map( 'intval', wp_unslash( $_POST['alg_slugs_manager_post_ids'] ) )
					);
					add_action( 'admin_notices', array( $this, 'admin_notice_old_slugs_deleted' ) );
				} else {
					add_action( 'admin_notices', array( $this, 'admin_notice_old_slugs_none_selected' ) );
				}
			}
		}

		/**
		 * Admin notice invalid user.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		public function admin_notice_invalid_user() {
			?>
			<div class="notice notice-error is-dismissible">
				<p><?php echo esc_html__( 'Invalid user.', 'remove-old-slugspermalinks' ); ?></p>
			</div>
			<?php
		}

		/**
		 * Admin notice invalid nonce.
		 *
		 * @version 2.7.0
		 * @since   2.7.0
		 */
		public function admin_notice_invalid_nonce() {
			?>
			<div class="notice notice-error is-dismissible">
				<p><?php echo esc_html__( 'Invalid nonce.', 'remove-old-slugspermalinks' ); ?></p>
			</div>
			<?php
		}

		/**
		 * Admin notice rewrite rules flushed.
		 *
		 * @version 2.7.0
		 * @since   2.5.1
		 */
		public function admin_notice_rewrite_rules_flushed() {
			?>
			<div class="notice notice-success is-dismissible">
				<p><?php echo esc_html__( 'Rewrite rules flushed.', 'remove-old-slugspermalinks' ); ?></p>
			</div>
			<?php
		}

		/**
		 * Admin notice old slugs deleted.
		 *
		 * @version 2.9.1
		 * @since   2.4.0
		 */
		public function admin_notice_old_slugs_deleted() {
			?>
			<div class="notice notice-success is-dismissible">
				<p>
					<?php
					printf(
						esc_html(
							/* Translators: %s: Number of slugs. */
							_n(
								'Removing old slugs from database finished! %s old slug deleted.',
								'Removing old slugs from database finished! %s old slugs deleted.',
								$this->old_slugs_deleted_num,
								'remove-old-slugspermalinks'
							)
						),
						'<strong>' . esc_html( $this->old_slugs_deleted_num ) . '</strong>'
					);
					?>
				</p>
			</div>
			<?php
		}

		/**
		 * Admin notice old slugs none selected.
		 *
		 * @version 2.7.0
		 * @since   2.5.0
		 */
		public function admin_notice_old_slugs_none_selected() {
			?>
			<div class="notice notice-warning is-dismissible">
				<p><?php echo esc_html__( 'No slugs selected.', 'remove-old-slugspermalinks' ); ?></p>
			</div>
			<?php
		}
	}

endif;

return new Alg_Slugs_Manager_Core();
