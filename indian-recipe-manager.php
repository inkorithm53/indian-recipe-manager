<?php
/**
 * Plugin Name: Indian Recipe Manager
 * Plugin URI: https://github.com/inkorithm53/indian-recipe-manager
 * Description: Recipe post type, recipe cards, FAQs, structured data, sharing, likes, and CSV imports.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Sourabh Singh
 * Author URI: https://github.com/inkorithm53
 * Text Domain: indian-recipe-manager
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Indian_Recipe_Manager {
	const POST_TYPE = 'irm_recipe';
	const VERSION   = '1.0.0';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_content' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_recipe_fields' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'add_import_page' ) );
		add_action( 'admin_post_irm_import_recipes', array( __CLASS__, 'handle_import' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'include_in_blog' ) );
		add_filter( 'the_content', array( __CLASS__, 'append_recipe_content' ) );
		add_shortcode( 'recipe_card', array( __CLASS__, 'card_shortcode' ) );
		add_shortcode( 'recipe_faq', array( __CLASS__, 'faq_shortcode' ) );
		add_action( 'wp_head', array( __CLASS__, 'print_schema' ), 30 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_ajax_irm_like_recipe', array( __CLASS__, 'like_recipe' ) );
		add_action( 'wp_ajax_nopriv_irm_like_recipe', array( __CLASS__, 'like_recipe' ) );
	}

	public static function activate() {
		self::register_content();
		flush_rewrite_rules();
		if ( false === get_option( 'irm_options' ) ) {
			add_option( 'irm_options', array( 'include_in_blog' => 1, 'show_likes' => 1, 'show_shares' => 1, 'schema' => 1 ) );
		}
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	private static function options() {
		$defaults = array( 'include_in_blog' => 1, 'show_likes' => 1, 'show_shares' => 1, 'schema' => 1 );
		return wp_parse_args( get_option( 'irm_options', array() ), $defaults );
	}

	public static function register_content() {
		$labels = array(
			'name'                  => __( 'Recipes', 'indian-recipe-manager' ),
			'singular_name'         => __( 'Recipe', 'indian-recipe-manager' ),
			'menu_name'             => __( 'Recipes', 'indian-recipe-manager' ),
			'name_admin_bar'        => __( 'Recipe', 'indian-recipe-manager' ),
			'add_new_item'          => __( 'Add New Recipe', 'indian-recipe-manager' ),
			'edit_item'             => __( 'Edit Recipe', 'indian-recipe-manager' ),
			'view_item'             => __( 'View Recipe', 'indian-recipe-manager' ),
			'all_items'             => __( 'All Recipes', 'indian-recipe-manager' ),
			'search_items'          => __( 'Search Recipes', 'indian-recipe-manager' ),
			'not_found'             => __( 'No recipes found.', 'indian-recipe-manager' ),
			'not_found_in_trash'    => __( 'No recipes found in Trash.', 'indian-recipe-manager' ),
			'featured_image'        => __( 'Recipe Image', 'indian-recipe-manager' ),
			'set_featured_image'    => __( 'Set recipe image', 'indian-recipe-manager' ),
			'remove_featured_image' => __( 'Remove recipe image', 'indian-recipe-manager' ),
		);
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'             => $labels,
				'public'             => true,
				'publicly_queryable' => true,
				'show_in_rest'       => true,
				'menu_icon'          => 'dashicons-food',
				'menu_position'      => 6,
				'has_archive'        => 'recipes',
				'rewrite'            => array( 'slug' => 'recipes', 'with_front' => false ),
				'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'revisions' ),
				'taxonomies'         => array( 'category', 'post_tag' ),
				'show_in_nav_menus'  => true,
			)
		);
		register_taxonomy_for_object_type( 'category', self::POST_TYPE );
		register_taxonomy_for_object_type( 'post_tag', self::POST_TYPE );
		register_taxonomy(
			'irm_recipe_cuisine',
			self::POST_TYPE,
			array(
				'labels'       => array( 'name' => __( 'Regional Cuisine', 'indian-recipe-manager' ), 'singular_name' => __( 'Cuisine', 'indian-recipe-manager' ) ),
				'public'       => true,
				'hierarchical' => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'recipe-cuisine' ),
			)
		);
		register_taxonomy(
			'irm_recipe_meal',
			self::POST_TYPE,
			array(
				'labels'       => array( 'name' => __( 'Meal Types', 'indian-recipe-manager' ), 'singular_name' => __( 'Meal Type', 'indian-recipe-manager' ) ),
				'public'       => true,
				'hierarchical' => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'recipe-meal' ),
			)
		);
	}

	public static function add_meta_boxes() {
		add_meta_box( 'irm_recipe_card', __( 'Recipe Card Details', 'indian-recipe-manager' ), array( __CLASS__, 'render_meta_box' ), self::POST_TYPE, 'normal', 'high' );
	}

	public static function render_meta_box( $post ) {
		wp_nonce_field( 'irm_save_recipe', 'irm_recipe_nonce' );
		$fields = array(
			'prep_time' => array( 'Preparation time (minutes)', 'number' ),
			'cook_time' => array( 'Cooking time (minutes)', 'number' ),
			'total_time' => array( 'Total time (minutes)', 'number' ),
			'servings' => array( 'Servings', 'text' ),
			'yield' => array( 'Yield text', 'text' ),
			'cuisine' => array( 'Regional cuisine', 'text' ),
			'meal_type' => array( 'Meal type', 'text' ),
			'dietary_labels' => array( 'Dietary labels (comma separated)', 'text' ),
			'calories' => array( 'Calories per serving', 'number' ),
			'protein' => array( 'Protein (g)', 'number' ),
			'carbs' => array( 'Carbohydrates (g)', 'number' ),
			'fat' => array( 'Fat (g)', 'number' ),
			'video_url' => array( 'Recipe video URL', 'url' ),
			'image_url' => array( 'Recipe image URL (optional)', 'url' ),
			'gallery_urls' => array( 'Gallery image URLs, one per line', 'textarea' ),
			'ingredients' => array( 'Ingredients, one per line', 'textarea' ),
			'instructions' => array( 'Instructions, one step per line', 'textarea' ),
			'faqs' => array( 'FAQs, one Question | Answer pair per line', 'textarea' ),
			'keywords' => array( 'Recipe keywords, comma separated', 'text' ),
			'source_url' => array( 'Editorial source URL (not displayed)', 'url' ),
		);
		echo '<div class="irm-admin-fields">';
		foreach ( $fields as $key => $config ) {
			$value = get_post_meta( $post->ID, '_irm_' . $key, true );
			if ( 'faqs' === $key && is_array( $value ) ) {
				$value = array_map(
					function ( $faq ) {
						return isset( $faq['question'], $faq['answer'] ) ? $faq['question'] . ' | ' . $faq['answer'] : '';
					},
					$value
				);
				$value = implode( "\n", array_filter( $value ) );
			} elseif ( is_array( $value ) ) {
				$value = implode( "\n", $value );
			}
			echo '<p><label for="irm_' . esc_attr( $key ) . '"><strong>' . esc_html( $config[0] ) . '</strong></label><br>';
			if ( 'textarea' === $config[1] ) {
				echo '<textarea class="widefat" rows="4" id="irm_' . esc_attr( $key ) . '" name="irm_fields[' . esc_attr( $key ) . ']">' . esc_textarea( $value ) . '</textarea>';
			} else {
				echo '<input class="widefat" type="' . esc_attr( $config[1] ) . '" id="irm_' . esc_attr( $key ) . '" name="irm_fields[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '">';
			}
			echo '</p>';
		}
		echo '<p class="description">Set the main dish image with the standard Recipe Image box. Recipe JSON-LD is generated when an image is available.</p></div>';
	}

	public static function save_recipe_fields( $post_id, $post ) {
		if ( ! isset( $_POST['irm_recipe_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['irm_recipe_nonce'] ) ), 'irm_save_recipe' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['irm_fields'] ) ) {
			return;
		}
		$fields = wp_unslash( $_POST['irm_fields'] );
		$text_keys = array( 'servings', 'yield', 'cuisine', 'meal_type', 'dietary_labels', 'keywords', 'recipe_id' );
		$url_keys  = array( 'video_url', 'image_url', 'source_url' );
		$numeric   = array( 'prep_time', 'cook_time', 'total_time', 'calories', 'protein', 'carbs', 'fat' );
		$array_keys = array( 'ingredients', 'instructions', 'faqs', 'gallery_urls' );
		foreach ( $fields as $key => $value ) {
			if ( 'faqs' === $key ) {
				$clean = array();
				foreach ( self::lines( $value ) as $line ) {
					$separator = strpos( $line, '|' );
					if ( false !== $separator ) {
						$question = trim( substr( $line, 0, $separator ) );
						$answer   = trim( substr( $line, $separator + 1 ) );
						if ( $question && $answer ) {
							$clean[] = array( 'question' => $question, 'answer' => $answer );
						}
					}
				}
			} elseif ( in_array( $key, $array_keys, true ) ) {
				$clean = self::lines( $value );
			} elseif ( in_array( $key, $url_keys, true ) ) {
				$clean = esc_url_raw( $value );
			} elseif ( in_array( $key, $numeric, true ) ) {
				$clean = '' === $value ? '' : max( 0, floatval( $value ) );
			} elseif ( in_array( $key, $text_keys, true ) ) {
				$clean = sanitize_text_field( $value );
			} else {
				$clean = sanitize_textarea_field( $value );
			}
			update_post_meta( $post_id, '_irm_' . sanitize_key( $key ), $clean );
		}
	}

	private static function lines( $value ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $value );
		$lines = array_map( 'sanitize_textarea_field', $lines );
		return array_values( array_filter( $lines, 'strlen' ) );
	}

	public static function add_import_page() {
		add_submenu_page( 'edit.php?post_type=' . self::POST_TYPE, __( 'Import Recipes', 'indian-recipe-manager' ), __( 'Import Recipes', 'indian-recipe-manager' ), 'manage_options', 'irm-import', array( __CLASS__, 'render_import_page' ) );
	}

	public static function render_import_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$result = get_transient( 'irm_import_result_' . get_current_user_id() );
		if ( $result ) {
			delete_transient( 'irm_import_result_' . get_current_user_id() );
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( 'Import complete. %1$d recipes added or updated. %2$d rows skipped.', $result['imported'], $result['skipped'] ) ) . '</p></div>';
			if ( ! empty( $result['errors'] ) ) {
				echo '<div class="notice notice-warning"><p>' . esc_html( implode( ' ', array_slice( $result['errors'], 0, 8 ) ) ) . '</p></div>';
			}
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Import Recipes from CSV', 'indian-recipe-manager' ) . '</h1>';
		echo '<p>' . esc_html__( 'Upload the Recipe CSV sheet saved as UTF-8 CSV. Existing recipes with the same recipe_id will be updated. Imported rows follow the post_status column. Review drafts before publishing.', 'indian-recipe-manager' ) . '</p>';
		echo '<p>' . esc_html__( 'Required headers: recipe_id and post_title. Keep the workbook column names unchanged. Ingredients and instructions use one item or step per line. FAQ pairs use Question | Answer, one per line.', 'indian-recipe-manager' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" enctype="multipart/form-data">';
		wp_nonce_field( 'irm_import_recipes', 'irm_import_nonce' );
		echo '<input type="hidden" name="action" value="irm_import_recipes"><input type="file" name="irm_csv" accept=".csv,text/csv" required> ';
		submit_button( __( 'Import CSV', 'indian-recipe-manager' ), 'primary', 'submit', false );
		echo '</form></div>';
	}

	public static function handle_import() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['irm_import_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['irm_import_nonce'] ) ), 'irm_import_recipes' ) ) {
			wp_die( esc_html__( 'You are not allowed to import recipes.', 'indian-recipe-manager' ) );
		}
		if ( empty( $_FILES['irm_csv']['tmp_name'] ) || ! is_uploaded_file( $_FILES['irm_csv']['tmp_name'] ) ) {
			wp_die( esc_html__( 'Choose a CSV file to import.', 'indian-recipe-manager' ) );
		}
		$handle = fopen( $_FILES['irm_csv']['tmp_name'], 'r' );
		if ( ! $handle ) {
			wp_die( esc_html__( 'The CSV file could not be opened.', 'indian-recipe-manager' ) );
		}
		$headers = fgetcsv( $handle, 0, ',', '"', '\\' );
		if ( ! is_array( $headers ) ) {
			fclose( $handle );
			wp_die( esc_html__( 'The CSV file is empty.', 'indian-recipe-manager' ) );
		}
		$headers[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $headers[0] );
		$headers = array_map( 'sanitize_key', $headers );
		if ( ! in_array( 'recipe_id', $headers, true ) || ! in_array( 'post_title', $headers, true ) ) {
			fclose( $handle );
			wp_die( esc_html__( 'Required headers recipe_id and post_title were not found.', 'indian-recipe-manager' ) );
		}
		$imported = 0;
		$skipped  = 0;
		$errors   = array();
		$row_num  = 1;
		while ( false !== ( $cells = fgetcsv( $handle, 0, ',', '"', '\\' ) ) ) {
			$row_num++;
			if ( 1 === count( $cells ) && '' === trim( (string) $cells[0] ) ) {
				continue;
			}
			if ( count( $cells ) !== count( $headers ) ) {
				$skipped++;
				$errors[] = sprintf( 'Row %d has a different number of columns.', $row_num );
				continue;
			}
			$row = array_combine( $headers, $cells );
			$title = sanitize_text_field( $row['post_title'] );
			if ( '' === $title ) {
				$skipped++;
				$errors[] = sprintf( 'Row %d has no post_title.', $row_num );
				continue;
			}
			$recipe_id = sanitize_text_field( $row['recipe_id'] );
			$status = isset( $row['post_status'] ) ? sanitize_key( $row['post_status'] ) : 'draft';
			if ( ! in_array( $status, array( 'draft', 'pending', 'publish' ), true ) ) {
				$status = 'draft';
			}
			$existing = $recipe_id ? get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_key' => '_irm_recipe_id', 'meta_value' => $recipe_id ) ) : array();
			$post_data = array(
				'post_type'    => self::POST_TYPE,
				'post_status'  => $status,
				'post_title'   => $title,
				'post_name'    => ! empty( $row['slug'] ) ? sanitize_title( $row['slug'] ) : '',
				'post_excerpt' => isset( $row['excerpt'] ) ? sanitize_textarea_field( $row['excerpt'] ) : '',
				'post_content' => isset( $row['article_content'] ) ? wp_kses_post( $row['article_content'] ) : '',
			);
			if ( $existing ) {
				$post_data['ID'] = (int) $existing[0];
				$post_id = wp_update_post( wp_slash( $post_data ), true );
			} else {
				$post_id = wp_insert_post( wp_slash( $post_data ), true );
			}
			if ( is_wp_error( $post_id ) ) {
				$skipped++;
				$errors[] = sprintf( 'Row %d: %s', $row_num, $post_id->get_error_message() );
				continue;
			}
			if ( $recipe_id ) {
				update_post_meta( $post_id, '_irm_recipe_id', $recipe_id );
			}
			self::import_meta( $post_id, $row );
			if ( ! empty( $row['recipe_category'] ) ) {
				wp_set_object_terms( $post_id, array_map( 'trim', explode( ',', $row['recipe_category'] ) ), 'category', false );
			}
			if ( ! empty( $row['regional_cuisine'] ) ) {
				wp_set_object_terms( $post_id, array_map( 'trim', explode( ',', $row['regional_cuisine'] ) ), 'irm_recipe_cuisine', false );
			}
			if ( ! empty( $row['meal_type'] ) ) {
				wp_set_object_terms( $post_id, array_map( 'trim', explode( ',', $row['meal_type'] ) ), 'irm_recipe_meal', false );
			}
			if ( ! empty( $row['keywords'] ) ) {
				wp_set_object_terms( $post_id, array_map( 'trim', explode( ',', $row['keywords'] ) ), 'post_tag', false );
			}
			$image_url = isset( $row['featured_image_url'] ) ? esc_url_raw( $row['featured_image_url'] ) : '';
			if ( $image_url ) {
				update_post_meta( $post_id, '_irm_image_url', $image_url );
				self::sideload_featured_image( $image_url, $post_id, isset( $row['featured_image_alt'] ) ? $row['featured_image_alt'] : '' );
			}
			$imported++;
		}
		fclose( $handle );
		set_transient( 'irm_import_result_' . get_current_user_id(), array( 'imported' => $imported, 'skipped' => $skipped, 'errors' => $errors ), 120 );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . self::POST_TYPE . '&page=irm-import' ) );
		exit;
	}

	private static function import_meta( $post_id, $row ) {
		$map = array(
			'prep_time_minutes' => 'prep_time', 'cook_time_minutes' => 'cook_time', 'total_time_minutes' => 'total_time',
			'servings' => 'servings', 'recipe_yield' => 'yield', 'regional_cuisine' => 'cuisine', 'meal_type' => 'meal_type',
			'dietary_labels' => 'dietary_labels', 'calories_per_serving' => 'calories', 'protein_g' => 'protein',
			'carbohydrates_g' => 'carbs', 'fat_g' => 'fat', 'video_url' => 'video_url', 'featured_image_url' => 'image_url',
			'gallery_image_urls' => 'gallery_urls', 'keywords' => 'keywords', 'source_url' => 'source_url',
		);
		foreach ( $map as $column => $meta_key ) {
			if ( ! isset( $row[ $column ] ) ) {
				continue;
			}
			$value = $row[ $column ];
			if ( in_array( $meta_key, array( 'gallery_urls' ), true ) ) {
				$value = array_filter( array_map( 'esc_url_raw', array_map( 'trim', explode( '|', $value ) ) ) );
			} elseif ( in_array( $meta_key, array( 'video_url', 'image_url', 'source_url' ), true ) ) {
				$value = esc_url_raw( $value );
			} elseif ( in_array( $meta_key, array( 'prep_time', 'cook_time', 'total_time', 'calories', 'protein', 'carbs', 'fat' ), true ) ) {
				$value = '' === trim( $value ) ? '' : max( 0, floatval( $value ) );
			} else {
				$value = sanitize_text_field( $value );
			}
			update_post_meta( $post_id, '_irm_' . $meta_key, $value );
		}
		foreach ( array( 'ingredients', 'instructions' ) as $column ) {
			if ( isset( $row[ $column ] ) ) {
				update_post_meta( $post_id, '_irm_' . $column, self::lines( $row[ $column ] ) );
			}
		}
		if ( isset( $row['faq_pairs'] ) ) {
			$faqs = array();
			foreach ( self::lines( $row['faq_pairs'] ) as $line ) {
				$separator = strpos( $line, '|' );
				if ( false !== $separator ) {
					$q = trim( substr( $line, 0, $separator ) );
					$a = trim( substr( $line, $separator + 1 ) );
					if ( $q && $a ) {
						$faqs[] = array( 'question' => $q, 'answer' => $a );
					}
				}
			}
			update_post_meta( $post_id, '_irm_faqs', $faqs );
		}
	}

	private static function sideload_featured_image( $url, $post_id, $alt = '' ) {
		if ( has_post_thumbnail( $post_id ) || ! current_user_can( 'upload_files' ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$attachment_id = media_sideload_image( $url, $post_id, null, 'id' );
		if ( ! is_wp_error( $attachment_id ) ) {
			set_post_thumbnail( $post_id, $attachment_id );
			if ( $alt ) {
				update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
			}
		}
	}

	public static function add_settings_page() {
		add_submenu_page( 'edit.php?post_type=' . self::POST_TYPE, __( 'Recipe Settings', 'indian-recipe-manager' ), __( 'Settings', 'indian-recipe-manager' ), 'manage_options', 'irm-settings', array( __CLASS__, 'render_settings_page' ) );
	}

	public static function register_settings() {
		register_setting( 'irm_settings_group', 'irm_options', array( __CLASS__, 'sanitize_options' ) );
	}

	public static function sanitize_options( $input ) {
		return array(
			'include_in_blog' => empty( $input['include_in_blog'] ) ? 0 : 1,
			'show_likes'      => empty( $input['show_likes'] ) ? 0 : 1,
			'show_shares'     => empty( $input['show_shares'] ) ? 0 : 1,
			'schema'          => empty( $input['schema'] ) ? 0 : 1,
		);
	}

	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = self::options();
		echo '<div class="wrap"><h1>' . esc_html__( 'Recipe Settings', 'indian-recipe-manager' ) . '</h1><form method="post" action="options.php">';
		settings_fields( 'irm_settings_group' );
		$items = array(
			'include_in_blog' => 'Include recipes in the main blog feed',
			'show_likes'      => 'Show a like button on recipe cards',
			'show_shares'     => 'Show share links on recipe cards',
			'schema'          => 'Output Recipe and visible FAQ structured data',
		);
		foreach ( $items as $key => $label ) {
			echo '<p><label><input type="checkbox" name="irm_options[' . esc_attr( $key ) . ']" value="1" ' . checked( 1, $o[ $key ], false ) . '> ' . esc_html( $label ) . '</label></p>';
		}
		echo '<p class="description">If another plugin already outputs Recipe schema for these recipes, turn off this plugin setting to avoid duplicate markup.</p>';
		submit_button();
		echo '</form></div>';
	}

	public static function include_in_blog( $query ) {
		$o = self::options();
		if ( ! is_admin() && $query->is_main_query() && $query->is_home() && $o['include_in_blog'] ) {
			$query->set( 'post_type', array( 'post', self::POST_TYPE ) );
		}
	}

	public static function append_recipe_content( $content ) {
		if ( is_singular( self::POST_TYPE ) && in_the_loop() && is_main_query() ) {
			return $content . self::render_card( get_the_ID(), true );
		}
		return $content;
	}

	public static function card_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => get_the_ID() ), $atts, 'recipe_card' );
		return self::render_card( absint( $atts['id'] ), false );
	}

	public static function faq_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => get_the_ID() ), $atts, 'recipe_faq' );
		return self::render_faq( absint( $atts['id'] ) );
	}

	private static function render_card( $post_id, $include_faq ) {
		if ( self::POST_TYPE !== get_post_type( $post_id ) ) {
			return '';
		}
		$ingredients = (array) get_post_meta( $post_id, '_irm_ingredients', true );
		$steps       = (array) get_post_meta( $post_id, '_irm_instructions', true );
		if ( ! $ingredients && ! $steps ) {
			return '';
		}
		$o = self::options();
		$minutes = array(
			'Prep'  => get_post_meta( $post_id, '_irm_prep_time', true ),
			'Cook'  => get_post_meta( $post_id, '_irm_cook_time', true ),
			'Total' => get_post_meta( $post_id, '_irm_total_time', true ),
		);
		$servings = get_post_meta( $post_id, '_irm_yield', true );
		if ( ! $servings ) {
			$servings = get_post_meta( $post_id, '_irm_servings', true );
		}
		$html = '<section class="irm-recipe-card" id="recipe-card"><h2>' . esc_html( get_the_title( $post_id ) ) . '</h2><div class="irm-recipe-meta">';
		$thumbnail = get_the_post_thumbnail( $post_id, 'large', array( 'class' => 'irm-recipe-image' ) );
		if ( $thumbnail ) {
			$html = '<section class="irm-recipe-card" id="recipe-card">' . $thumbnail . '<h2>' . esc_html( get_the_title( $post_id ) ) . '</h2><div class="irm-recipe-meta">';
		}
		foreach ( $minutes as $label => $value ) {
			if ( '' !== (string) $value ) {
				$html .= '<span><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $value ) . ' min</span>';
			}
		}
		if ( $servings ) {
			$html .= '<span><strong>Servings:</strong> ' . esc_html( $servings ) . '</span>';
		}
		$html .= '</div>';
		if ( $ingredients ) {
			$html .= '<h3>Ingredients</h3><ul class="irm-ingredients">';
			foreach ( $ingredients as $ingredient ) {
				$html .= '<li>' . esc_html( $ingredient ) . '</li>';
			}
			$html .= '</ul>';
		}
		if ( $steps ) {
			$html .= '<h3>Instructions</h3><ol class="irm-instructions">';
			foreach ( $steps as $step ) {
				$html .= '<li>' . esc_html( $step ) . '</li>';
			}
			$html .= '</ol>';
		}
		$video = get_post_meta( $post_id, '_irm_video_url', true );
		if ( $video ) {
			$html .= '<p><a href="' . esc_url( $video ) . '" rel="noopener">Watch the recipe video</a></p>';
		}
		$html .= '<div class="irm-recipe-actions">';
		if ( $o['show_likes'] ) {
			$count = absint( get_post_meta( $post_id, '_irm_like_count', true ) );
			$html .= '<button class="irm-like-button" type="button" data-recipe="' . esc_attr( $post_id ) . '"><span class="irm-like-label">Like</span> <span class="irm-like-count">' . esc_html( $count ) . '</span></button>';
		}
		if ( $o['show_shares'] ) {
			$url = get_permalink( $post_id );
			$html .= '<a class="irm-share-link" target="_blank" rel="noopener" href="' . esc_url( 'https://wa.me/?text=' . rawurlencode( get_the_title( $post_id ) . ' ' . $url ) ) . '">Share on WhatsApp</a>';
			$html .= '<button class="irm-copy-link" type="button" data-url="' . esc_url( $url ) . '">Copy link</button>';
		}
		$html .= '<button class="irm-print-button" type="button" onclick="window.print()">Print recipe</button></div></section>';
		if ( $include_faq ) {
			$html .= self::render_faq( $post_id );
		}
		return $html;
	}

	private static function render_faq( $post_id ) {
		$faqs = get_post_meta( $post_id, '_irm_faqs', true );
		if ( ! is_array( $faqs ) || ! $faqs ) {
			return '';
		}
		$html = '<section class="irm-recipe-faq"><h2>Frequently Asked Questions</h2>';
		foreach ( $faqs as $faq ) {
			if ( empty( $faq['question'] ) || empty( $faq['answer'] ) ) {
				continue;
			}
			$html .= '<details><summary>' . esc_html( $faq['question'] ) . '</summary><p>' . esc_html( $faq['answer'] ) . '</p></details>';
		}
		return $html . '</section>';
	}

	public static function print_schema() {
		if ( ! is_singular( self::POST_TYPE ) || ! self::options()['schema'] ) {
			return;
		}
		$id          = get_queried_object_id();
		$ingredients = (array) get_post_meta( $id, '_irm_ingredients', true );
		$steps       = (array) get_post_meta( $id, '_irm_instructions', true );
		$image       = get_the_post_thumbnail_url( $id, 'full' );
		if ( ! $image ) {
			$image = get_post_meta( $id, '_irm_image_url', true );
		}
		$data = array( '@context' => 'https://schema.org', '@type' => 'Recipe', 'name' => get_the_title( $id ), 'url' => get_permalink( $id ) );
		if ( $image ) {
			$data['image'] = array( esc_url_raw( $image ) );
		}
		if ( has_excerpt( $id ) ) {
			$data['description'] = get_the_excerpt( $id );
		}
		$data['author'] = array( '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $id ) ) );
		$data['datePublished'] = get_the_date( DATE_W3C, $id );
		foreach ( array( 'prep_time' => 'prepTime', 'cook_time' => 'cookTime', 'total_time' => 'totalTime' ) as $key => $schema_key ) {
			$value = get_post_meta( $id, '_irm_' . $key, true );
			if ( '' !== (string) $value ) {
				$data[ $schema_key ] = 'PT' . absint( $value ) . 'M';
			}
		}
		$yield = get_post_meta( $id, '_irm_yield', true );
		if ( ! $yield ) {
			$yield = get_post_meta( $id, '_irm_servings', true );
		}
		if ( $yield ) {
			$data['recipeYield'] = $yield;
		}
		$cuisine = get_post_meta( $id, '_irm_cuisine', true );
		if ( $cuisine ) {
			$data['recipeCuisine'] = $cuisine;
		}
		$meal = get_post_meta( $id, '_irm_meal_type', true );
		if ( $meal ) {
			$data['recipeCategory'] = $meal;
		}
		$keywords = get_post_meta( $id, '_irm_keywords', true );
		if ( $keywords ) {
			$data['keywords'] = $keywords;
		}
		if ( $ingredients ) {
			$data['recipeIngredient'] = array_values( $ingredients );
		}
		if ( $steps ) {
			$data['recipeInstructions'] = array();
			foreach ( $steps as $index => $step ) {
				$data['recipeInstructions'][] = array( '@type' => 'HowToStep', 'position' => $index + 1, 'text' => $step );
			}
		}
		$calories = get_post_meta( $id, '_irm_calories', true );
		if ( '' !== (string) $calories && $yield ) {
			$data['nutrition'] = array( '@type' => 'NutritionInformation', 'calories' => $calories . ' calories' );
		}
		if ( $image ) {
			echo "\n<script type=\"application/ld+json\">" . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
		}
		$faqs = get_post_meta( $id, '_irm_faqs', true );
		if ( is_array( $faqs ) && $faqs ) {
			$faq_schema = array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array() );
			foreach ( $faqs as $faq ) {
				if ( ! empty( $faq['question'] ) && ! empty( $faq['answer'] ) ) {
					$faq_schema['mainEntity'][] = array( '@type' => 'Question', 'name' => $faq['question'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $faq['answer'] ) );
				}
			}
			if ( $faq_schema['mainEntity'] ) {
				echo "\n<script type=\"application/ld+json\">" . wp_json_encode( $faq_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
			}
		}
	}

	public static function enqueue_assets() {
		if ( ! is_singular( self::POST_TYPE ) && ! ( is_singular() && ( has_shortcode( get_post_field( 'post_content', get_queried_object_id() ), 'recipe_card' ) || has_shortcode( get_post_field( 'post_content', get_queried_object_id() ), 'recipe_faq' ) ) ) ) {
			return;
		}
		wp_enqueue_style( 'irm-recipe', plugin_dir_url( __FILE__ ) . 'assets/recipe.css', array(), self::VERSION );
		wp_enqueue_script( 'irm-recipe', plugin_dir_url( __FILE__ ) . 'assets/recipe.js', array(), self::VERSION, true );
		wp_localize_script( 'irm-recipe', 'irmRecipe', array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'irm_like_recipe' ), 'liked' => __( 'Liked', 'indian-recipe-manager' ), 'like' => __( 'Like', 'indian-recipe-manager' ), 'error' => __( 'Could not save your like. Try again.', 'indian-recipe-manager' ), 'copied' => __( 'Link copied', 'indian-recipe-manager' ) ) );
	}

	public static function like_recipe() {
		check_ajax_referer( 'irm_like_recipe', 'nonce' );
		$id = isset( $_POST['recipe_id'] ) ? absint( $_POST['recipe_id'] ) : 0;
		if ( ! $id || self::POST_TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Recipe not found.', 'indian-recipe-manager' ) ), 404 );
		}
		$count = absint( get_post_meta( $id, '_irm_like_count', true ) ) + 1;
		update_post_meta( $id, '_irm_like_count', $count );
		wp_send_json_success( array( 'count' => $count ) );
	}
}

Indian_Recipe_Manager::init();
register_activation_hook( __FILE__, array( 'Indian_Recipe_Manager', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Indian_Recipe_Manager', 'deactivate' ) );
