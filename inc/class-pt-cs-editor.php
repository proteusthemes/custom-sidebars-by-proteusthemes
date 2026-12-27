<?php
/**
 * Provides all the functionality for editing sidebars on the widgets page. *Singleton*
 *
 * @package pt-cs
 */

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

// Initialize this class in the main plugin class.
add_action( 'pt-cs/init', array( 'PT_CS_Editor', 'get_instance' ) );

/**
 * Provides all the functionality for editing sidebars on the widgets page.
 */
class PT_CS_Editor extends PT_CS_Main {
	/**
	 * Reference to Singleton instance of this class.
	 *
	 * @var Singleton The reference to *Singleton* instance of this class
	 */
	private static $instance;

	/**
	 * Returns the *Singleton* instance of this class.
	 *
	 * @return PT_CS_Editor the *Singleton* instance.
	 */
	public static function get_instance() {
		if ( null === static::$instance ) {
			static::$instance = new static();
		}

		return static::$instance;
	}

	/**
	 * Protected constructor to prevent creating a new instance of the
	 * *Singleton* via the `new` operator from outside of this class.
	 */
	protected function __construct() {
		if ( is_admin() ) {

			// Add the sidebar metabox to posts.
			add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );

			// Save the options from the sidebars-metabox.
			add_action( 'save_post', array( $this, 'store_replacements' ) );

			// Handle ajax requests.
			add_action( 'pt-cs/ajax_request', array( $this, 'handle_ajax' ) );
		}
	}

	/**
	 * Handles the ajax requests.
	 *
	 * @param string $action String for the appropriate action.
	 */
	public function handle_ajax( $action ) {

		// Prepare the response.
		$response = $this->prepare_ajax_response( $action );

		// Make the ajax response as JSON.
		self::json_response( $response );
	}

	/**
	 * Handles the ajax request. Prepare the ajax response.
	 *
	 * @param string $action String for the appropriate action.
	 */
	public function prepare_ajax_response( $action ) {
		$response = (object) array(
			'status' => 'ERR',
		);
		$handle_it = false;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in PT_CS_Main::ajax_handler().
		$sb_id     = isset( $_POST['sb'] ) ? wp_strip_all_tags( wp_unslash( $_POST['sb'] ) ) : null;

		switch ( $action ) {
			case 'get':
			case 'save':
			case 'delete':
			case 'replaceable':
				$handle_it = true;
				$response->status = 'OK';
				$response->action = $action;
				$response->id = $sb_id;
				break;
		}

		// The ajax request was not meant for us...
		if ( ! $handle_it ) {
			return false;
		}

		$sb_data = self::get_sidebar( $sb_id );

		if ( ! current_user_can( self::$cap_required ) ) {
			$response = self::req_err(
				$response,
				esc_html__( 'You do not have permission for this', 'custom-sidebars-by-proteusthemes' )
			);
		}
		else {
			switch ( $action ) {

				// Return details for the specified sidebar.
				case 'get':
					$response->sidebar = $sb_data;
					break;

				// Save or insert the specified sidebar.
				case 'save':
					// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in PT_CS_Main::ajax_handler().
					$response = $this->save_item( $response, $_POST );
					break;

				// Delete the specified sidebar.
				case 'delete':
					$response = $this->delete_item( $response );
					break;

				// Toggle theme sidebar replaceable-flag.
				case 'replaceable':
					// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in PT_CS_Main::ajax_handler().
					$response->state = isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '';
					$response = $this->set_replaceable( $response );
					break;
			}
		}

		return $response;
	}

	/**
	 * Saves the item specified by $data array and populates the response
	 * object. When $req->id is empty a new sidebar will be created. Otherwise
	 * the existing sidebar is updated.
	 *
	 * @param  object $req Initial response object.
	 * @param  array  $data Sidebar data to save (typically this is $_POST).
	 * @return object Updated response object.
	 */
	private function save_item( $req, $data ) {
		$sidebars = self::get_custom_sidebars();
		$sb_id    = $req->id;
		$sb_desc  = isset( $data['description'] ) ? stripslashes( trim( $data['description'] ) ) : '';

		if ( function_exists( 'mb_substr' ) ) {
			$sb_name = isset( $data['name'] ) ? mb_substr( stripslashes( trim( $data['name'] ) ), 0, 40 ) : '';
		} else {
			$sb_name = isset( $data['name'] ) ? substr( stripslashes( trim( $data['name'] ) ), 0, 40 ) : '';
		}

		if ( empty( $sb_name ) ) {
			return self::req_err(
				$req,
				esc_html__( 'Sidebar-name cannot be empty', 'custom-sidebars-by-proteusthemes' )
			);
		}

		if ( empty( $sb_id ) ) {

			// Create a new sidebar.
			$action = 'insert';
			$num    = count( $sidebars );
			do {
				$num += 1;
				$sb_id = self::$sidebar_prefix . $num;
			} while ( self::get_sidebar( $sb_id, 'cust' ) );

			$sidebar = array(
				'id' => $sb_id,
			);
		} else {

			// Update existing sidebar.
			$action = 'update';
			$sidebar = self::get_sidebar( $sb_id, 'cust' );

			if ( ! $sidebar ) {
				return self::req_err(
					$req,
					esc_html__( 'The sidebar does not exist', 'custom-sidebars-by-proteusthemes' )
				);
			}
		}

		if ( function_exists( 'mb_strlen' ) ) {
			if ( mb_strlen( $sb_desc ) > 200 ) {
				$sb_desc = mb_substr( $sb_desc, 0, 200 );
			}
		} else {
			if ( strlen( $sb_desc ) > 200 ) {
				$sb_desc = substr( $sb_desc, 0, 200 );
			}
		}

		// Populate the sidebar object.
		$sidebar['name']          = $sb_name;
		$sidebar['description']   = $sb_desc;
		$sidebar['class']         = '';
		$sidebar['before_widget'] = isset( $data['before_widget'] ) ? stripslashes( trim( $data['before_widget'] ) ) : '';
		$sidebar['after_widget']  = isset( $data['after_widget'] ) ? stripslashes( trim( $data['after_widget'] ) ) : '';
		$sidebar['before_title']  = isset( $data['before_title'] ) ? stripslashes( trim( $data['before_title'] ) ) : '';
		$sidebar['after_title']   = isset( $data['after_title'] ) ? stripslashes( trim( $data['after_title'] ) ) : '';

		if ( ! current_user_can( 'unfiltered_html' ) ) {
			foreach ( array( 'before_widget', 'after_widget', 'before_title', 'after_title' ) as $wrapper ) {
				$sidebar[ $wrapper ] = wp_kses_post( $sidebar[ $wrapper ] );
			}
		}

		if ( 'insert' === $action ) {
			$sidebars[]   = $sidebar;
			$req->message = sprintf(
				/* translators: %1$s: Sidebar name. */
				esc_html__( 'Created new sidebar %1$s', 'custom-sidebars-by-proteusthemes' ),
				'<strong>' . esc_html( $sidebar['name'] ) . '</strong>'
			);
		}
		else {
			$found = false;
			foreach ( $sidebars as $ind => $item ) {
				if ( $item['id'] === $sb_id ) {
					$req->message = sprintf(
						/* translators: %1$s: Sidebar name. */
						esc_html__( 'Updated sidebar %1$s', 'custom-sidebars-by-proteusthemes' ),
						'<strong>' . esc_html( $sidebar['name'] ) . '</strong>'
					);
					$sidebars[ $ind ] = $sidebar;
					$found = true;
					break;
				}
			}
			if ( ! $found ) {
				return self::req_err(
					$req,
					esc_html__( 'The sidebar was not found', 'custom-sidebars-by-proteusthemes' )
				);
			}
		}

		// Save the changes.
		self::set_custom_sidebars( $sidebars );
		self::refresh_sidebar_widgets();

		$req->action = $action;
		$req->data   = $sidebar;

		return $req;
	}

	/**
	 * Delete the specified sidebar and update the response object.
	 *
	 * @param  object $req Initial response object.
	 * @return object Updated response object.
	 */
	private function delete_item( $req ) {
		$sidebars = self::get_custom_sidebars();
		$sidebar  = self::get_sidebar( $req->id, 'cust' );

		if ( ! $sidebar ) {
			return self::req_err(
				$req,
				esc_html__( 'The sidebar does not exist', 'custom-sidebars-by-proteusthemes' )
			);
		}

		$found = false;
		foreach ( $sidebars as $ind => $item ) {
			if ( $item['id'] == $req->id ) {
				$found = true;
				$req->message = sprintf(
					/* translators: %1$s: Sidebar name. */
					esc_html__( 'Deleted sidebar %1$s', 'custom-sidebars-by-proteusthemes' ),
					'<strong>' . esc_html( $sidebar['name'] ) . '</strong>'
				);
				unset( $sidebars[ $ind ] );
				break;
			}
		}

		if ( ! $found ) {
			return self::req_err(
				$req,
				esc_html__( 'The sidebar was not found', 'custom-sidebars-by-proteusthemes' )
			);
		}

		// Remove assignments only on explicit deletion, not when a sidebar is temporarily unregistered.
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WP_Query cannot search post meta across every post type and status, and this cleanup needs uncached data.
		$post_ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s",
			'_pt_cs_replacements',
			'%' . $wpdb->esc_like( serialize( $req->id ) ) . '%'
		) );
		foreach ( $post_ids as $post_id ) {
			$replacements = self::get_post_meta( $post_id );
			if ( ! is_array( $replacements ) ) {
				continue;
			}
			$remaining = array_filter( $replacements, function ( $replacement ) use ( $req ) {
				return $replacement !== $req->id;
			} );
			if ( $remaining !== $replacements ) {
				self::set_post_meta( $post_id, $remaining );
			}
		}

		// Save the changes.
		self::set_custom_sidebars( $sidebars );
		self::refresh_sidebar_widgets();

		return $req;
	}

	/**
	 * Save the replaceable flag of a theme sidebar.
	 *
	 * @param  object $req Initial response object.
	 * @return object Updated response object.
	 */
	private function set_replaceable( $req ) {
		$options = self::get_options();

		if ( 'true' === $req->state ) {
			$req->status = true;
			if ( ! in_array( $req->id, $options['modifiable'] ) ) {
				$options['modifiable'][] = $req->id;
			}
		}
		else {
			$req->status = false;
			foreach ( $options['modifiable'] as $i => $sb_id ) {
				if ( $sb_id == $req->id ) {
					unset( $options['modifiable'][ $i ] );
					break;
				}
			}
		}
		$options['modifiable'] = array_values( $options['modifiable'] );
		self::set_options( $options );
		$req->replaceable = (object) $options['modifiable'];

		return $req;
	}

	/**
	 * Registers the "Sidebars" meta box in the post-editor.
	 */
	public function add_meta_box() {

		if ( ! current_user_can( self::$cap_required ) ) {
			return false;
		}

		$post_type = get_post_type();
		if ( ! $post_type ) { return false; }
		if ( ! self::supported_post_type( $post_type ) ) { return false; }

		$pt_obj = get_post_type_object( $post_type );
		if ( $pt_obj->publicly_queryable || $pt_obj->public ) {
			add_meta_box(
				'pt-customsidebars-mb',
				esc_html__( 'Sidebars', 'custom-sidebars-by-proteusthemes' ),
				array( $this, 'print_metabox_editor' ),
				$post_type,
				'side'
			);
		}
	}

	/**
	 * Renders the Custom Sidebars meta box in the post-editor.
	 */
	public function print_metabox_editor() {
		global $post;
		$this->print_sidebars_form( $post->ID, 'metabox' );
	}

	/**
	 * Renders the Custom Sidebars form.
	 *
	 * @param int    $post_id The post-ID to display.
	 * @param string $type Which form to display. 'metabox/quick-edit/col-sidebars'.
	 */
	protected function print_sidebars_form( $post_id, $type = 'metabox' ) {
		global $wp_registered_sidebars;

		$replacements = self::get_replacements( $post_id );

		$available = $wp_registered_sidebars;
		ksort( $available );
		$sidebars = self::get_options( 'modifiable' );
		$selected = array();
		if ( ! empty( $sidebars ) ) {
			foreach ( $sidebars as $s ) {
				if ( isset( $replacements[ $s ] ) ) {
					$selected[ $s ] = $replacements[ $s ];
				} else {
					$selected[ $s ] = '';
				}
			}
		}

		include PT_CS_VIEWS_DIR . 'metabox.php';
	}

	/**
	 * Saves the options from the metabox.
	 *
	 * @param int $post_id The post-ID to display.
	 */
	public function store_replacements( $post_id ) {
		global $action;

		if ( ! current_user_can( self::$cap_required ) ) {
			return;
		}

		/*
		 * Verify if this is an auto save routine. If it is our form has not
		 * been submitted, so we don't want to do anything
		 * (Copied and pasted from wordpress add_metabox_tutorial)
		 */
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return $post_id;
		}

		/*
		 * 'editpost' .. Saved from full Post-Editor screen.
		 * 'inline-save' .. Saved via the quick-edit form.
		 * We do not (yet) offer a bulk-editing option for custom sidebars.
		 */
		if ( 'editpost' !== $action ) {
			return $post_id;
		}

		// Make sure meta is added to the post, not a revision.
		if ( $the_post = wp_is_post_revision( $post_id ) ) {
			$post_id = $the_post;
		}

		$sidebars = self::get_options( 'modifiable' );
		$data = self::get_post_meta( $post_id );
		if ( ! empty( $sidebars ) ) {
			foreach ( $sidebars as $sb_id ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core verifies the update-post nonce before the editpost action saves.
				if ( isset( $_POST[ 'pt_cs_replacement_' . $sb_id ] ) ) {
					// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core verifies the update-post nonce before the editpost action saves.
					$replacement = wp_strip_all_tags( wp_unslash( $_POST[ 'pt_cs_replacement_' . $sb_id ] ) );
					if ( ! empty( $replacement ) && '' != $replacement ) {
						$data[ $sb_id ] = $replacement;
					} else {
						unset( $data[ $sb_id ] );
					}
				}
			}
		}

		self::set_post_meta( $post_id, $data );
	}
}
