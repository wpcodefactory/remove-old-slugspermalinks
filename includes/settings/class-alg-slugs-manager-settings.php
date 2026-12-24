<?php
/**
 * Slugs Manager - Settings Class
 *
 * @version 2.10.0
 * @since   2.4.0
 *
 * @author WPFactory
 *
 * @package WPFactory\Slugs_Manager\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_Slugs_Manager_Settings' ) ) :

	/**
	 * Alg_Slugs_Manager_Settings class.
	 *
	 * @version 2.10.0
	 * @since   2.4.0
	 */
	class Alg_Slugs_Manager_Settings {

		/**
		 * Old slugs shown on one page of the table.
		 *
		 * More rows than this do not fit in the memory and form limits (`max_input_vars`) of many servers.
		 *
		 * @version 2.10.0
		 * @since   2.10.0
		 *
		 * @var int
		 */
		const OLD_SLUGS_PER_PAGE = 500;

		/**
		 * Hook suffix of the plugin page.
		 *
		 * @version 2.10.0
		 * @since   2.10.0
		 *
		 * @var string
		 */
		private $page_hook = '';

		/**
		 * Constructor.
		 *
		 * @version 2.10.0
		 * @since   2.4.0
		 *
		 * @todo (dev) Code refactoring?
		 */
		public function __construct() {
			add_action( 'admin_menu', array( $this, 'add_plugin_options_page' ), 11 );
			add_action( 'admin_enqueue_scripts', array( $this, 'add_select_all_script' ), PHP_INT_MAX );
		}

		/**
		 * Add select all script, and the style of the page.
		 *
		 * @version 2.10.0
		 * @since   2.5.0
		 *
		 * @param string $hook_suffix Current admin page.
		 *
		 * @todo (dev) Make it better, like the standard WP checkbox.
		 */
		public function add_select_all_script( $hook_suffix = '' ) {
			if ( '' === $this->page_hook || $this->page_hook !== $hook_suffix ) {
				return;
			}
			$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
			wp_enqueue_script(
				'alg-slugs-manager-admin',
				plugins_url( 'assets/js/alg-slugs-manager-admin' . $min . '.js', ALG_SLUGS_MANAGER_FILE ),
				array( 'jquery' ),
				ALG_SLUGS_MANAGER_VERSION,
				true
			);
			$css_file = 'assets/css/alg-slugs-manager-admin.css';
			wp_enqueue_style(
				'alg-slugs-manager-admin',
				plugins_url( $css_file, ALG_SLUGS_MANAGER_FILE ),
				array(),
				ALG_SLUGS_MANAGER_VERSION . '.' . filemtime( plugin_dir_path( ALG_SLUGS_MANAGER_FILE ) . $css_file ) // Caches must not serve an older file.
			);
		}

		/**
		 * Add plugin options page.
		 *
		 * @version 2.10.0
		 * @since   1.0.0
		 */
		public function add_plugin_options_page() {
			if ( ! class_exists( 'WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu' ) ) {
				return;
			}

			$admin_menu = WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu::get_instance();

			$this->page_hook = (string) add_submenu_page(
				$admin_menu->get_menu_slug(),
				esc_html__( 'Slugs Manager', 'remove-old-slugspermalinks' ),
				esc_html__( 'Slugs Manager', 'remove-old-slugspermalinks' ),
				'manage_options',
				'alg-slugs-manager',
				array( $this, 'create_admin_page' )
			);
		}

		/**
		 * Get plugin icon.
		 *
		 * @version 2.10.0
		 * @since   2.9.0
		 */
		public function get_plugin_icon() {
			$plugin_icon = new WPFactory\WPFactory_Admin_Menu\Plugin_Icon();
			$plugin_icon->set_args(
				array(
					'get_url_method' => 'manual',
					'url'            => plugins_url( 'assets/images/icon.svg', ALG_SLUGS_MANAGER_FILE ),
					'height'         => 40,
				)
			);
			return $plugin_icon->get_plugin_icon_img_html();
		}

		/**
		 * Get the bar at the top of the plugin's page: logo, name, version and links.
		 *
		 * @version 2.10.0
		 * @since   2.10.0
		 */
		private function get_header_html() {
			return '<div class="alg-sm-header">' .
				$this->get_plugin_icon() .
				'<div class="alg-sm-header__name">' .
					'<h1>' . esc_html__( 'Slugs Manager', 'remove-old-slugspermalinks' ) . '</h1>' .
					'<span>' .
						sprintf(
							/* Translators: %s: Version number. */
							esc_html__( 'Version %s', 'remove-old-slugspermalinks' ),
							esc_html( ALG_SLUGS_MANAGER_VERSION )
						) .
					'</span>' .
				'</div>' .
				'<div class="alg-sm-header__links">' .
					'<a href="https://wpfactory.com/docs/slugs-manager-delete-old-permalinks/" target="_blank">' .
						esc_html__( 'Documentation', 'remove-old-slugspermalinks' ) .
					'</a>' .
					'<a href="https://wpfactory.com/contact-us/" target="_blank">' .
						esc_html__( 'Support', 'remove-old-slugspermalinks' ) .
					'</a>' .
				'</div>' .
			'</div>';
		}

		/**
		 * Create admin page.
		 *
		 * @version 2.10.0
		 * @since   1.0.0
		 *
		 * @todo (dev) Split it into a separate sections.
		 */
		public function create_admin_page() {
			$html = '';

			// Header.
			$html .= $this->get_header_html();

			// The page. WordPress moves its notices under the line, so they do not cover the header.
			$html .= '<div class="wrap alg-sm">';
			$html .= '<hr class="wp-header-end">';

			// "Do more with Pro" box, next to the tools. Empty in Pro.
			$pro_box = apply_filters( 'alg_slugs_manager_core_settings', $this->get_pro_box_html() );
			$html   .= '<div class="alg-sm-layout' . ( '' !== $pro_box ? ' has-pro-box' : '' ) . '">' . $pro_box . '<div class="alg-sm-main">';

			// Old slugs.
			$html .= $this->display_old_slugs_table();

			// Old slugs: Automatic clean ups.
			$html .= $this->display_automatic_clean_ups_options();

			// Regenerate slugs.
			$html .= $this->display_regenerate_slugs_options();

			// Extra tools.
			$html .= $this->display_extra_tools_options();

			// The end.
			$html .= '</div></div></div>';

			echo wp_kses( $html, $this->get_allowed_html() );
		}

		/**
		 * Get allowed HTML tags for the plugin's admin pages.
		 *
		 * @version 2.10.0
		 * @since   2.9.0
		 */
		public function get_allowed_html() {
			$allowed_html = wp_kses_allowed_html( 'post' ); // Allowed in the `wp_kses_post()`.

			$allowed_html['form'] = array(
				'method' => true,
				'action' => true,
			);

			$allowed_html['option'] = array(
				'value'    => true,
				'selected' => true,
			);

			$allowed_html['select'] = array(
				'multiple' => true,
				'class'    => true,
				'style'    => true,
				'id'       => true,
				'name'     => true,
				'disabled' => true,
			);

			$allowed_html['input'] = array(
				'class'    => true,
				'style'    => true,
				'type'     => true,
				'id'       => true,
				'name'     => true,
				'value'    => true,
				'min'      => true,
				'max'      => true,
				'disabled' => true,
				'checked'  => true,
				'onclick'  => true,
			);

			return $allowed_html;
		}

		/**
		 * Get Pro URL.
		 *
		 * @version 2.10.0
		 * @since   2.10.0
		 *
		 * @return string
		 */
		private function get_pro_url() {
			return 'https://wpfactory.com/item/slugs-manager-wordpress-plugin/';
		}

		/**
		 * Get "Do more with Pro" box HTML.
		 *
		 * @version 2.10.0
		 * @since   2.10.0
		 *
		 * @return string
		 */
		private function get_pro_box_html() {
			$features = array(
				esc_html__( 'Clean up old slugs on a schedule, from every minute to once a week', 'remove-old-slugspermalinks' ),
				esc_html__( 'Clean up the old slugs of a post each time it is saved', 'remove-old-slugspermalinks' ),
				esc_html__( 'Regenerate slugs from titles, for the post types you choose', 'remove-old-slugspermalinks' ),
			);
			return (
				'<div class="alg-sm-card alg-sm-pro-box">' .
					'<h2>' . esc_html__( 'Do more with Pro', 'remove-old-slugspermalinks' ) . '</h2>' .
					'<ul><li>' . implode( '</li><li>', $features ) . '</li></ul>' .
					'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' .
						esc_html__( 'Get the Pro version', 'remove-old-slugspermalinks' ) .
					'</a>' .
				'</div>'
			);
		}

		/**
		 * Get card start HTML. The card is closed with `</div>`.
		 *
		 * @version 2.10.0
		 * @since   2.10.0
		 *
		 * @param string $icon     Dashicon name.
		 * @param string $title    Title.
		 * @param string $desc     Description HTML.
		 * @param string $id       Title ID.
		 * @param string $pro_note For the sections that are only in Pro: note for the free version, HTML.
		 *
		 * @return string
		 */
		private function get_card_start_html( $icon, $title, $desc = '', $id = '', $pro_note = '' ) {
			$badge  = '';
			$button = '';
			if ( '' !== $pro_note ) {
				$pro_note = apply_filters( 'alg_slugs_manager_core_settings', '<p>' . $pro_note . '</p>' );
			}
			if ( '' !== $pro_note ) {
				$badge  = ' <a class="alg-sm-pro-badge" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Pro', 'remove-old-slugspermalinks' ) . '</a>';
				$button = '<a class="button alg-sm-pro-button" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Unlock with Pro', 'remove-old-slugspermalinks' ) . '</a>';
			}
			return (
				'<div class="alg-sm-card' . ( '' !== $pro_note ? ' is-pro' : '' ) . '">' .
				'<div class="alg-sm-card__head">' .
					'<h2' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>' .
						'<span class="dashicons dashicons-' . esc_attr( $icon ) . '"></span> ' . esc_html( $title ) . $badge .
					'</h2>' .
					( '' !== $desc ? '<p>' . $desc . '</p>' : '' ) .
					$pro_note .
					$button .
				'</div>'
			);
		}

		/**
		 * Display old slugs table.
		 *
		 * @version 2.10.0
		 * @since   2.4.0
		 */
		public function display_old_slugs_table() {
			$html = '';

			$html .= $this->get_card_start_html(
				'search',
				__( 'Old Slugs', 'remove-old-slugspermalinks' ),
				esc_html__( 'This tool removes old slugs (permalinks) from database.', 'remove-old-slugspermalinks' )
			);
			$html .= '<div class="alg-sm-card__body">';

			$num_old_slugs = alg_slugs_manager()->core->count_old_slugs();

			if ( $num_old_slugs > 0 ) {
				// Page.
				$num_pages = (int) ceil( $num_old_slugs / self::OLD_SLUGS_PER_PAGE );
				$page      = ( isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$page      = min( max( 1, $page ), $num_pages );
				$offset    = ( $page - 1 ) * self::OLD_SLUGS_PER_PAGE;
				$old_slugs = alg_slugs_manager()->core->get_old_slugs_page( self::OLD_SLUGS_PER_PAGE, $offset );

				// Load all posts of the page at once, instead of one by one.
				_prime_post_caches( array_unique( array_map( 'intval', wp_list_pluck( $old_slugs, 'post_id' ) ) ), true, false );

				$table_data = array();

				$table_data[] = array(
					'<input type="checkbox" id="alg-slugs-manager-select-all">',
					'#',
					__( 'Old Slug', 'remove-old-slugspermalinks' ),
					__( 'Post ID', 'remove-old-slugspermalinks' ),
					__( 'Post Title', 'remove-old-slugspermalinks' ),
					__( 'Post Type', 'remove-old-slugspermalinks' ),
					__( 'Current Slug', 'remove-old-slugspermalinks' ),
				);

				$i = $offset;
				foreach ( $old_slugs as $old_slug ) {
					++$i;
					$post         = get_post( $old_slug->post_id );
					$table_data[] = array(
						'<input type="checkbox" class="alg-slugs-manager-post-checkbox" name="alg_slugs_manager_meta_ids[]" value="' . esc_attr( $old_slug->meta_id ) . '">',
						$i,
						esc_html( $old_slug->meta_value ),
						(
							$post ?
							'<a href="' . admin_url( 'post.php?post=' . $old_slug->post_id . '&action=edit' ) . '" target="_blank">' . $old_slug->post_id . '</a>' :
							esc_html( $old_slug->post_id )
						),
						(
							$post ?
							'<a href="' . get_the_permalink( $post ) . '" target="_blank">' . get_the_title( $post ) . '</a>' :
							'<em>' . esc_html__( 'This post no longer exists', 'remove-old-slugspermalinks' ) . '</em>'
						),
						( $post ? $post->post_type : '' ),
						( $post ? $post->post_name : '' ),
					);
				}

				$buttons = (
					'<p>' .
						'<input
							class="button-primary"
							type="submit"
							name="alg_slugs_manager_remove_selected_old_slugs"
							onclick="return confirm(\'' . esc_js( __( 'Are you sure?', 'remove-old-slugspermalinks' ) ) . '\')"
							value="' . esc_attr__( 'Remove selected old slugs', 'remove-old-slugspermalinks' ) . '"
						/>' .
						' ' .
						'<input
							class="button-primary"
							type="submit"
							name="alg_slugs_manager_remove_old_slugs"
							onclick="return confirm(\'' . esc_js( __( 'Are you sure?', 'remove-old-slugspermalinks' ) ) . '\')"
							value="' . esc_attr__( 'Remove all old slugs', 'remove-old-slugspermalinks' ) . '"
						/>' .
						' ' .
						'<a class="button" href="' . admin_url( 'admin.php?page=alg-slugs-manager' ) . '">' .
							__( 'Refresh list', 'remove-old-slugspermalinks' ) .
						'</a>' .
						' ' .
						'<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?page=alg-slugs-manager&alg_slugs_manager_download_old_slugs=1' ), 'alg-sm-download-old-slugs' ) ) . '">' .
							esc_html__( 'Download CSV', 'remove-old-slugspermalinks' ) .
						'</a>' .
					'</p>'
				);

				// Pages, only when there are too many old slugs for one page.
				$pagination = (
					$num_pages > 1 ?
					'<p>' . paginate_links(
						array(
							'base'    => admin_url( 'admin.php?page=alg-slugs-manager&paged=%#%' ),
							'format'  => '',
							'current' => $page,
							'total'   => $num_pages,
						)
					) . '</p>' :
					''
				);

				$html .= (
					'<p>' . sprintf(
						/* Translators: %s: Number of slugs. */
						_n( '%s old slug found.', '%s old slugs found.', $num_old_slugs, 'remove-old-slugspermalinks' ),
						'<strong>' . $num_old_slugs . '</strong>'
					) . '</p>' .
					$pagination .
					'<form method="post" action="">' .
						$buttons .
						'<div class="alg-sm-table">' .
							$this->get_table_html(
								$table_data,
								array(
									'table_class'        => 'widefat striped',
									'table_heading_type' => 'none',
								)
							) .
						'</div>' .
						$buttons .
						'<input type="hidden" name="alg_sm_remove_old_slugs_nonce" value="' . esc_attr( wp_create_nonce( 'alg-sm-remove-old-slugs' ) ) . '">' .
					'</form>'
				);
			} else {
				// No old slugs found.
				$html .= (
					'<p><strong>' .
						__( 'No old slugs found in database.', 'remove-old-slugspermalinks' ) .
					'</strong></p>' .
					'<p>' .
						'<a class="button" href="' . admin_url( 'admin.php?page=alg-slugs-manager' ) . '">' .
							__( 'Refresh list', 'remove-old-slugspermalinks' ) .
						'</a>' .
					'</p>'
				);
			}

			$html .= '</div></div>';

			return $html;
		}

		/**
		 * Display automatic clean ups options.
		 *
		 * @version 2.10.0
		 * @since   2.4.0
		 */
		public function display_automatic_clean_ups_options() {
			$html = '';

			// Header.
			$html .= $this->get_card_start_html(
				'clock',
				__( 'Automatic Clean Ups', 'remove-old-slugspermalinks' ),
				'',
				'',
				sprintf(
					/* Translators: %s: Plugin link. */
					__( 'You will need %s plugin to enable automatic old slugs clean ups.', 'remove-old-slugspermalinks' ),
					'<a href="' . esc_url( $this->get_pro_url() ) . '" target="_blank">' .
						__( 'Slugs Manager Pro', 'remove-old-slugspermalinks' ) .
					'</a>'
				)
			);
			if (
				isset( $_GET['alg_debug'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				defined( 'DISABLE_WP_CRON' ) &&
				DISABLE_WP_CRON
			) {
				$html .= '<p class="alg-sm-note">' .
				sprintf(
					/* Translators: %1$s: Constant name, %2$s: Constant value, %3$s: File name. */
					__( '%1$s is set to %2$s in your %3$s file - "Scheduled Clean Ups" won\'t work.', 'remove-old-slugspermalinks' ),
					'<code>DISABLE_WP_CRON</code>',
					'<code>true</code>',
					'<code>wp-config.php</code>'
				) .
				'</p>';
			}

			// Scheduled clean ups.
			$form_crons  = '';
			$form_crons .= '<form method="post" action="">';
			$intervals   = array(
				'disabled'   => __( 'Disabled', 'remove-old-slugspermalinks' ),
				'minutely'   => __( 'Every minute', 'remove-old-slugspermalinks' ),
				'hourly'     => __( 'Hourly', 'remove-old-slugspermalinks' ),
				'twicedaily' => __( 'Twice daily', 'remove-old-slugspermalinks' ),
				'daily'      => __( 'Daily', 'remove-old-slugspermalinks' ),
				'weekly'     => __( 'Weekly', 'remove-old-slugspermalinks' ),
			);
			$form_crons .= '<select
				style="width:150px;"
				name="alg_remove_old_slugs_crons_interval"
				id="alg_remove_old_slugs_crons_interval"' .
				apply_filters( 'alg_slugs_manager_core_settings', 'disabled' ) .
			'>';
			$selected    = esc_attr( get_option( 'alg_remove_old_slugs_cron_interval', 'disabled' ) );
			foreach ( $intervals as $interval_id => $interval_desc ) {
				$form_crons .= '<option value="' . $interval_id . '" ' . selected( $selected, $interval_id, false ) . '>' .
					$interval_desc .
				'</option>';
			}
			$form_crons .= '</select> ';
			$form_crons .= '<input
				class="button-primary"
				type="submit"
				name="alg_remove_old_slugs_crons"
				value="' . esc_attr__( 'Save', 'remove-old-slugspermalinks' ) . '"' .
				apply_filters( 'alg_slugs_manager_core_settings', 'disabled' ) .
			'/>';
			$form_crons .= '<input type="hidden" name="alg_sm_crons_nonce" value="' . esc_attr( wp_create_nonce( 'alg-sm-crons' ) ) . '">';
			$form_crons .= '</form>';
			$cron_info   = '';
			if ( wp_next_scheduled( 'alg_remove_old_slugs_cron' ) ) {
				$cron_info .= '<br><em>' .
				sprintf(
					/* Translators: %1$s: Date and time, %2$s: Date and time. */
					__( 'Next old slugs clean up is scheduled on %1$s. Current time is %2$s.', 'remove-old-slugspermalinks' ),
					'<code>' .
						get_date_from_gmt( gmdate( 'Y-m-d H:i:s', wp_next_scheduled( 'alg_remove_old_slugs_cron' ) ) ) .
					'</code>',
					'<code>' .
						current_time( 'mysql' ) .
					'</code>'
				) .
				'</em>';
			} elseif (
				'disabled' !== $selected &&
				'' === apply_filters( 'alg_slugs_manager_core_settings', 'disabled' )
			) {
				$cron_info .= '<br><em>' .
					esc_html__( 'Scheduled clean ups are not running. Click "Save" to start them.', 'remove-old-slugspermalinks' ) .
				'</em>';
			}

			// Clean up on save post.
			$form_on_save_post  = '';
			$form_on_save_post .= '<form method="post" action="">';
			$form_on_save_post .= '<input type="hidden" name="alg_remove_old_slugs_on_save_post_enabled" value="no"' .
				apply_filters( 'alg_slugs_manager_core_settings', 'disabled' ) .
			'>';
			$form_on_save_post .= '<input
				type="checkbox"
				class="alg-sm-switch"
				name="alg_remove_old_slugs_on_save_post_enabled"
				id="alg_remove_old_slugs_on_save_post_enabled"
				value="yes" ' .
				checked( get_option( 'alg_remove_old_slugs_on_save_post_enabled', 'no' ), 'yes', false ) . ' ' .
				apply_filters( 'alg_slugs_manager_core_settings', 'disabled' ) .
			'> ';
			$form_on_save_post .= '<input
				class="button-primary"
				type="submit"
				name="alg_remove_old_slugs_on_save_post"
				value="' . esc_attr__( 'Save', 'remove-old-slugspermalinks' ) . '"' .
				apply_filters( 'alg_slugs_manager_core_settings', 'disabled' ) .
			'/>';
			$form_on_save_post .= '<input type="hidden" name="alg_sm_on_save_post_nonce" value="' . esc_attr( wp_create_nonce( 'alg-sm-on-save-post' ) ) . '">';
			$form_on_save_post .= '</form>';

			// Final output.
			$table_data = array(
				array(
					'<label for="alg_remove_old_slugs_crons_interval">' . __( 'Scheduled Clean Ups', 'remove-old-slugspermalinks' ) . '</label>',
					'<em>' .
						sprintf(
							/* Translators: %s: Interval list. */
							__( 'Set old slugs to be cleared periodically (%s).', 'remove-old-slugspermalinks' ),
							implode( ', ', $intervals )
						) .
					'</em>' . $cron_info,
					$form_crons,
				),
				array(
					'<label for="alg_remove_old_slugs_on_save_post_enabled">' . __( 'Clean Up on Save Post', 'remove-old-slugspermalinks' ) . '</label>',
					'<em>' . __( 'Set old slugs to be cleared automatically, when post is saved.', 'remove-old-slugspermalinks' ) . '</em>',
					$form_on_save_post,
				),
			);
			$html      .= $this->get_table_html(
				$table_data,
				array(
					'table_class'        => 'alg-sm-rows',
					'table_heading_type' => 'none',
				)
			);

			$html .= '</div>';

			return $html;
		}

		/**
		 * Display regenerate slugs options.
		 *
		 * @version 2.10.0
		 * @since   2.4.0
		 *
		 * @todo (desc) `$post_types`: Better description, styling?
		 */
		public function display_regenerate_slugs_options() {
			$html = '';

			// Header.
			$html .= $this->get_card_start_html(
				'image-rotate',
				__( 'Regenerate Slugs', 'remove-old-slugspermalinks' ),
				'',
				'',
				sprintf(
					/* Translators: %s: Plugin link. */
					__( 'You will need %s plugin to enable slugs regeneration.', 'remove-old-slugspermalinks' ),
					'<a href="' . esc_url( $this->get_pro_url() ) . '" target="_blank">' .
						__( 'Slugs Manager Pro', 'remove-old-slugspermalinks' ) .
					'</a>'
				)
			);

			// Post types.
			$post_types_value   = get_option( 'alg_sm_regenerate_slugs_post_types', array( 'post' ) );
			$post_types_options = '';
			foreach ( get_post_types( array( 'exclude_from_search' => false ) ) as $post_type ) {
				$post_types_options .= '<option value="' . $post_type . '"' . selected( in_array( $post_type, $post_types_value, true ), true, false ) . '>' .
					$post_type .
				'</option>';
			}
			$post_types = '<select style="width:150px;" multiple id="alg_sm_regenerate_slugs_post_types" name="alg_sm_regenerate_slugs_post_types[]" ' .
				apply_filters( 'alg_slugs_manager_core_settings', 'disabled' ) .
			'>' .
				$post_types_options .
			'</select>';

			// Form.
			$form_regenerate  = '';
			$form_regenerate .= '<form method="post" action="">';
			$form_regenerate .= $post_types . ' ';
			$form_regenerate .= '<input
				class="button-primary"
				type="submit"
				name="alg_remove_old_slugs_regenerate_slugs"
				onclick="return confirm(\'' .
					esc_js(
						__( 'There is no undo for this action.', 'remove-old-slugspermalinks' ) . ' ' .
						__( 'Are you sure?', 'remove-old-slugspermalinks' )
					) . '\')"
				value="' . esc_attr__( 'Regenerate', 'remove-old-slugspermalinks' ) . '"' .
				apply_filters( 'alg_slugs_manager_core_settings', 'disabled' ) .
			'/>';
			$form_regenerate .= '<input type="hidden" name="alg_sm_regenerate_slugs_nonce" value="' . esc_attr( wp_create_nonce( 'alg-sm-regenerate-slugs' ) ) . '">';
			$form_regenerate .= '</form>';

			// Final output.
			$table_data = array(
				array(
					'<label for="alg_sm_regenerate_slugs_post_types">' . __( 'Regenerate Slugs', 'remove-old-slugspermalinks' ) . '</label>',
					'<em>' . __( 'Regenerate slug from <strong>title</strong> for all posts.', 'remove-old-slugspermalinks' ) . '</em>',
					$form_regenerate,
				),
			);
			$html      .= $this->get_table_html(
				$table_data,
				array(
					'table_class'        => 'alg-sm-rows',
					'table_heading_type' => 'none',
				)
			);
			$html .= '</div>';

			return $html;
		}

		/**
		 * Display extra tools options.
		 *
		 * @version 2.10.0
		 * @since   2.5.1
		 *
		 * @todo (desc) Flush rewrite rules: Better desc, e.g., "what is a rewrite rule?", "why do we need to flush them?", etc.
		 */
		public function display_extra_tools_options() {
			// Slug to find. Nothing is changed, so there is no nonce, and the address of the results can be shared.
			// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in `get_slug_from_text()`.
			$find_slug = (
				isset( $_GET['alg_sm_find_slug'] ) && is_string( $_GET['alg_sm_find_slug'] ) ?
				alg_slugs_manager()->core->get_slug_from_text( wp_unslash( $_GET['alg_sm_find_slug'] ) ) :
				false
			);
			// phpcs:enable

			$html = $this->get_card_start_html(
				'admin-tools',
				__( 'Extra Tools', 'remove-old-slugspermalinks' ),
				'',
				'alg-slugs-manager-extra-tools'
			);

			$table_data = array(
				array(
					'<strong>' . esc_html__( 'Flush Rewrite Rules', 'remove-old-slugspermalinks' ) . '</strong>',
					'<em>' . esc_html__( 'Remove rewrite rules and then recreate rewrite rules.', 'remove-old-slugspermalinks' ) . '</em>',
					'<form method="post" action="">' .
						'<input class="button-primary" type="submit" name="alg_sm_flush_rewrite_rules" value="' . esc_html__( 'Flush', 'remove-old-slugspermalinks' ) . '">' .
						'<input type="hidden" name="alg_sm_flush_rewrite_rules_nonce" value="' . esc_attr( wp_create_nonce( 'alg-sm-flush-rewrite-rules' ) ) . '">' .
					'</form>',
				),
				array(
					'<label for="alg_sm_find_slug">' . esc_html__( 'Find Slug', 'remove-old-slugspermalinks' ) . '</label>',
					'<em>' . esc_html__( 'Find what uses a slug: posts, pages, products, media files, categories, tags, items in the trash and old slugs. Enter the slug or the full URL.', 'remove-old-slugspermalinks' ) . '</em>',
					'<form method="get" action="' . esc_url( admin_url( 'admin.php#alg-slugs-manager-extra-tools' ) ) . '">' .
						'<input type="hidden" name="page" value="alg-slugs-manager">' .
						'<input type="text" style="width:150px;" id="alg_sm_find_slug" name="alg_sm_find_slug" value="' . esc_attr( rawurldecode( (string) $find_slug ) ) . '"> ' .
						'<input class="button-primary" type="submit" value="' . esc_attr__( 'Find', 'remove-old-slugspermalinks' ) . '">' .
					'</form>',
				),
			);

			$html .= $this->get_table_html(
				$table_data,
				array(
					'table_class'        => 'alg-sm-rows',
					'table_heading_type' => 'none',
				)
			);

			if ( false !== $find_slug ) {
				$html .= $this->display_find_slug_results( $find_slug );
			}

			$html .= '</div>';

			return $html;
		}

		/**
		 * Display the results of the "Find Slug" tool.
		 *
		 * @version 2.10.0
		 * @since   2.10.0
		 *
		 * @param string $slug Slug.
		 *
		 * @return string
		 */
		private function display_find_slug_results( $slug ) {
			if ( '' === $slug ) {
				return '<p><strong>' . esc_html__( 'Please enter a slug.', 'remove-old-slugspermalinks' ) . '</strong></p>';
			}

			$found = alg_slugs_manager()->core->find_slug( $slug );
			$rows  = array();

			foreach ( $found['posts'] as $row ) {
				$post = get_post( $row->ID );
				if ( $post ) {
					$status = get_post_status_object( $post->post_status );
					$rows[] = $this->get_find_slug_post_row(
						$post,
						( 'attachment' !== $post->post_type && $status ? $status->label : '' )
					);
				}
			}

			foreach ( $found['terms'] as $term ) {
				$taxonomy  = get_taxonomy( $term->taxonomy );
				$edit_link = ( $taxonomy ? get_edit_term_link( (int) $term->term_id, $term->taxonomy ) : '' );
				$rows[]    = array(
					$this->get_link_html( $edit_link, $term->term_id ),
					esc_html( $term->name ),
					esc_html( $taxonomy ? $taxonomy->labels->singular_name : $term->taxonomy ),
					'',
				);
			}

			foreach ( $found['old_slugs'] as $row ) {
				$post   = get_post( $row->post_id );
				$label  = __( 'Old slug of this post', 'remove-old-slugspermalinks' );
				$rows[] = (
					$post ?
					$this->get_find_slug_post_row( $post, $label ) :
					array(
						esc_html( $row->post_id ),
						'<em>' . esc_html__( 'This post no longer exists', 'remove-old-slugspermalinks' ) . '</em>',
						'',
						esc_html__( 'Old slug', 'remove-old-slugspermalinks' ),
					)
				);
			}

			$slug_html = '<code>' . esc_html( rawurldecode( $slug ) ) . '</code>';

			if ( empty( $rows ) ) {
				return '<p><strong>' .
					sprintf(
						/* Translators: %s: Slug. */
						esc_html__( 'No post, page, media file, category, tag or old slug uses %s.', 'remove-old-slugspermalinks' ),
						$slug_html
					) .
				'</strong></p>';
			}

			array_unshift(
				$rows,
				array(
					esc_html__( 'ID', 'remove-old-slugspermalinks' ),
					esc_html__( 'Title', 'remove-old-slugspermalinks' ),
					esc_html__( 'Type', 'remove-old-slugspermalinks' ),
					esc_html__( 'Status', 'remove-old-slugspermalinks' ),
				)
			);

			return (
				'<p><strong>' .
					/* Translators: %s: Slug. */
					sprintf( esc_html__( '%s is used by:', 'remove-old-slugspermalinks' ), $slug_html ) .
				'</strong></p>' .
				$this->get_table_html(
					$rows,
					array(
						'table_class'        => 'widefat striped',
						'table_heading_type' => 'none',
					)
				)
			);
		}

		/**
		 * Get a post row for the "Find Slug" results.
		 *
		 * @version 2.10.0
		 * @since   2.10.0
		 *
		 * @param WP_Post $post   Post.
		 * @param string  $status Text for the "Status" column.
		 *
		 * @return array
		 */
		private function get_find_slug_post_row( $post, $status ) {
			$post_type = get_post_type_object( $post->post_type );

			// Posts in the trash cannot be edited, so the link goes to the trash.
			if ( 'trash' !== $post->post_status ) {
				$link = get_edit_post_link( $post->ID, 'raw' );
			} elseif ( 'attachment' === $post->post_type ) {
				$link = admin_url( 'upload.php?mode=list&attachment-filter=trash' );
			} else {
				$link = ( $post_type && $post_type->show_ui ? admin_url( 'edit.php?post_status=trash&post_type=' . $post->post_type ) : '' );
			}

			$title = ( '' !== $post->post_title ? $post->post_title : __( '(no title)', 'remove-old-slugspermalinks' ) );

			return array(
				$this->get_link_html( $link, $post->ID ),
				$this->get_link_html( ( 'publish' === $post->post_status ? get_permalink( $post ) : '' ), wp_strip_all_tags( $title ) ),
				esc_html( $post_type ? $post_type->labels->singular_name : $post->post_type ),
				esc_html( $status ),
			);
		}

		/**
		 * Get link HTML, or the text only when there is no link.
		 *
		 * @version 2.10.0
		 * @since   2.10.0
		 *
		 * @param string $url  URL.
		 * @param string $text Text.
		 *
		 * @return string
		 */
		private function get_link_html( $url, $text ) {
			return ( $url ? '<a href="' . esc_url( $url ) . '" target="_blank">' . esc_html( $text ) . '</a>' : esc_html( $text ) );
		}

		/**
		 * Get table HTML.
		 *
		 * @version 2.9.0
		 * @since   2.0.0
		 *
		 * @param array $data Table data.
		 * @param array $args Table arguments.
		 *
		 * @return string Table HTML.
		 */
		public function get_table_html( $data, $args = array() ) {
			$defaults = array(
				'table_class'        => '',
				'table_style'        => '',
				'table_heading_type' => 'horizontal',
				'columns_classes'    => array(),
				'columns_styles'     => array(),
			);

			$args = array_merge( $defaults, $args );

			$table_class = ( '' === $args['table_class'] ) ? '' : ' class="' . $args['table_class'] . '"';
			$table_style = ( '' === $args['table_style'] ) ? '' : ' style="' . $args['table_style'] . '"';

			$html = '';

			$html .= '<table' . $table_class . $table_style . '>';
			$html .= '<tbody>';

			foreach ( $data as $row_number => $row ) {
				$html .= '<tr>';

				foreach ( $row as $column_number => $value ) {
					$th_or_td     = (
						(
							( 0 === $row_number && 'horizontal' === $args['table_heading_type'] ) ||
							( 0 === $column_number && 'vertical' === $args['table_heading_type'] )
						) ?
						'th' :
						'td'
					);
					$column_class = (
						(
							! empty( $args['columns_classes'] ) &&
							isset( $args['columns_classes'][ $column_number ] )
						) ?
						' class="' . $args['columns_classes'][ $column_number ] . '"' :
						''
					);
					$column_style = (
						(
							! empty( $args['columns_styles'] ) &&
							isset( $args['columns_styles'][ $column_number ] )
						) ?
						' style="' . $args['columns_styles'][ $column_number ] . '"' :
						''
					);

					$html .= "<{$th_or_td}{$column_class}{$column_style}>{$value}</{$th_or_td}>";
				}

				$html .= '</tr>';
			}

			$html .= '</tbody>';
			$html .= '</table>';

			return $html;
		}
	}

endif;

return new Alg_Slugs_Manager_Settings();
