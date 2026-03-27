<?php 
 
namespace FME_PAR\Core;

//  require_once 'resource-interface.php';

/**
 * Abstract class Resource
 * 
 * Represents a generic resource post type and provides common methods for managing resource posts.
 * 
 * @since 1.0.0
 */
abstract class Resource implements \FME_PAR\Core\Interfaces\ResourceInterface {

	/**
	* The post ID of the resource.
	*
	* @since 1.0.0
	* @var int
	*/
	public $post_id;


	protected static $metas = array();

	 /**
	 * Array to store views for the current resource.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	protected static $views = array();


	 /**
	 * Singleton instance
	 *
	 * @var self
	 */
	private static $instance = null;

	/**
		* The slug for the resource post type.
		*
		* @since 1.0.0
		*/
	abstract public static function SLUG();

	/**
		* The Icon for the resource post type.
		*
		* @since 1.0.0
		*/
	abstract public static function ICON();
 

	  /**
	 * Get singleton instance
	 *
	 * @return self
	 */
	public static function init() {
		if (null === static::$instance) {
			static::$instance = new static();
		}
		return static::$instance;
	}


	public static $metaboxes = array();
	/**
	* Constructor for the Resource class.
	*
	* @since 1.0.0
	* @param int|null $post_id The post ID of the resource.
	*/
	 
	public function __construct( $post_id = null ) {
		if (null === $post_id) {
			global $post;
			$this->post_id = $post ? $post->ID : null;
		} else {
			$this->post_id = $post_id;
		}
		static::$views[] = static::SLUG();
	}

	public static function getInstance( $post_id = null ) {
		if (null === self::$instance) {
			self::$instance = new static($post_id);
		}
		return self::$instance;
	}

	private function __clone() {}
 
	/**
	 * Get the value of a post meta field.
	 *
	 * @param string $key The meta key to retrieve.
	 * @return mixed The meta value.
	 */
	public function get_meta( $key ) {
		if (!isset(static::$metas[$key])) {
			return get_post_meta($this->post_id, $key, true);
		}
		return static::$metas[$key];
	}

	/**
	 * Set the value of a post meta field.
	 *
	 * @param string $key The meta key to update.
	 * @param mixed $value The new value for the meta field.
	 * @return bool|int Meta ID if the key didn't exist, true on successful update, false on failure.
	 */
	public function set_meta( $key, $value ) {
		static::$metas[$key] = $value;
		return update_post_meta($this->post_id, $key, $value);
	}

	/**
	 * Get the value of a post meta field statically.
	 *
	 * @param string $key The meta key to retrieve.
	 * @param int|null $post_id The post ID. If null, uses the current post ID.
	 * @return mixed The meta value.
	 */
	public static function meta( $key, $post_id = null ) {
		if (is_null($post_id)) {
			$post_id = get_the_ID();
		}
		if (!isset(static::$metas[$key])) {
			return get_post_meta($post_id, $key, true);
		}
		return static::$metas[$key];
	}

	/**
	 * Set the value of a post meta field statically.
	 *
	 * @param string $key The meta key to update.
	 * @param mixed $value The new value for the meta field.
	 * @param int|null $post_id The post ID. If null, uses the current post ID.
	 * @return bool|int Meta ID if the key didn't exist, true on successful update, false on failure.
	 */
	public static function setMeta( $key, $value, $post_id = null ) {
		if (is_null($post_id)) {
			$post_id = get_the_ID();
		}
		static::$metas[$key] = $value;
		return update_post_meta($post_id, $key, $value);
	}

	/**
	 * Get all meta values for a post statically.
	 *
	 * @param int|null $post_id The post ID. If null, uses the current post ID.
	 * @return array An associative array of all meta values.
	 */
	public static function getMetas( $post_id = null ) {
		if (is_null($post_id)) {
			$post_id = get_the_ID();
		}
		$result = array();
		foreach (static::$metas as $index => $key) {
			$result[$key] = get_post_meta($post_id, $key, true);
		}
		return $result;
	}


	/**
	 * Get all meta values for the current post.
	 *
	 * @return array An associative array of all meta values.
	 */
	public function get_all_meta() {
		$all_meta = get_post_meta($this->post_id);
		foreach (static::$metas as $key => $value) {
			$all_meta[$key] = $value;
		}
		return $all_meta;
	}



	/**
	 * Populates the metas array with field keys from metaboxes.
	 *
	 * @since 1.0.0
	 */
	protected static function populate_metas() {
		foreach (static::$metaboxes as $metabox) {
			if (method_exists($metabox, 'get_field_keys')) {
				$field_keys = $metabox->get_field_keys();
				static::$metas = array_unique(array_merge(static::$metas, $field_keys));
			}
		}
	}

   

	/**
	 * Registers the resource post type.
	 *
	 * @since 1.0.0
	 */
	public static function registerPostType() {
	  
		$formatted_slug = ucwords(str_replace('_', ' ', static::SLUG()));
		$formatted_slug_plural = $formatted_slug . 's';

		$labels = array(
			'name'               => _x('Recommendation Rules', 'post type general name', 'reward-points-and-loyalty-program'),
			'singular_name'      => _x('Recommendation Rule', 'post type singular name', 'reward-points-and-loyalty-program'),
			'menu_name'          => _x('Recommendation Rules', 'admin menu', 'reward-points-and-loyalty-program'),
			'name_admin_bar'     => _x('Recommendation Rule', 'add new on admin bar', 'reward-points-and-loyalty-program'),
			'add_new'            => __('Add New Rule', 'reward-points-and-loyalty-program'),
			'add_new_item'       => __('Add New Rule', 'reward-points-and-loyalty-program'),
			'new_item'           => __('New Rule', 'reward-points-and-loyalty-program'),
			'edit_item'          => __('Edit Rule', 'reward-points-and-loyalty-program'),
			'view_item'          => __('View Rule', 'reward-points-and-loyalty-program'),
			'all_items'          => __('Recommendation Rules', 'reward-points-and-loyalty-program'),
			'search_items'       => __('Search Rule', 'reward-points-and-loyalty-program'),
			'parent_item_colon'  => __('Parent Hide Prices:', 'reward-points-and-loyalty-program'),
			'not_found'          => __('No Rule found.', 'reward-points-and-loyalty-program'),
			'not_found_in_trash' => __('No Rule found in Trash.', 'reward-points-and-loyalty-program'),
		);

		

		$args = array(
			'labels'              => $labels,
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => 'woocommerce',
			'capability_type'     => 'post',
			'hierarchical'        => false,
			'supports'            => array( 'title' ), 
			'has_archive'         => false,
			'rewrite'             => array( 'slug' => static::SLUG() ),
			'query_var'           => false,
			'show_in_nav_menus'   => false,
			'menu_position'       => 56,
			'menu_icon'           => 'dashicons-cart',
		);

		register_post_type(static::SLUG(), $args);
	}

	/**
	 * Adds a custom metabox with specified fields and options.
	 *
	 * @since 1.0.0
	 * @param string $id Metabox ID.
	 * @param string $title Metabox title.
	 * @param callable $callback Function to display metabox content.
	 * @param string $screen The screen or post type on which to show the metabox.
	 * @param string $context The context within the screen where the metabox should display.
	 * @param string $priority The priority within the context where the metabox should show.
	 * @param array $fields Array of field definitions for the metabox.
	 */
	public static function add_custom_metabox( $id, $title, $callback, $screen, $context = 'advanced', $priority = 'default', $fields = array() ) {
		add_meta_box(
			$id,
			$title,
			function ( $post ) use ( $callback, $fields ) {
				call_user_func($callback, $post, $fields);
			},
			$screen,
			$context,
			$priority
		);
	}

	/**
		* Gets the title of the resource.
		*
		* @since 1.0.0
		* @return string The title of the resource.
		*/
	public function get_title() {
		return get_the_title($this->post_id);
	}

	/**
		* Sets the title of the resource.
		*
		* @since 1.0.0
		* @param string $title The new title for the resource.
		*/
	public function set_title( $title ) {
		wp_update_post(array(
			'ID'         => $this->post_id,
			'post_title' => $title,
		));
	}

	/**
		* Gets the content of the resource.
		*
		* @since 1.0.0
		* @return string The content of the resource.
		*/
	public function get_content() {
		$post = get_post($this->post_id);
		return $post->post_content;
	}

	/**
		* Sets the content of the resource.
		*
		* @since 1.0.0
		* @param string $content The new content for the resource.
		*/
	public function set_content( $content ) {
		wp_update_post(array(
			'ID'           => $this->post_id,
			'post_content' => $content,
		));
	}

	/**
		* Gets all resources based on the provided arguments.
		*
		* @since 1.0.0
		* @param array $args The arguments for querying resources.
		* @return array An array of resource posts.
		*/
	public static function get_all_resources( $args = array() ) {
		$default_args = array(
			'post_type'      => static::SLUG(),
			'posts_per_page' => -1,
			'post_status'    => 'publish',
		);
		$args = wp_parse_args($args, $default_args);
		return get_posts($args);
	}

	/**
		* Deletes the resource post.
		*
		* @since 1.0.0
		*/
	public function delete() {
		wp_delete_post($this->post_id, true);
	}
	public function get_posts_by_category( $category_slug ) {
		
		$posts = get_posts(array(
		'post_type'      => static::SLUG(),
		'posts_per_page' => -1,
		'tax_query'      => array( // phpcs:ignore
			array(
				'taxonomy' => 'category', // Replace with your custom taxonomy if needed
				'field'    => 'slug',
				'terms'    => $category_slug, // Replace with your specific category slug
			),
		),
		));
		return $posts;
	}

	/**
	 * Gets the post type of the resource.
	 *
	 * @since 1.0.0
	 * @return string The post type of the resource.
	 */
	public function get_post_type() {
		return static::SLUG();
	}
 

	/**
	 * Gets all categories under this resource category.
	 *
	 * @return array An array of category objects.
	 */
	public static function get_resource_categories() {
		$category_slug = static::SLUG();
		
		$args = array(
			'taxonomy' => 'category',
			'child_of' => get_term_by('slug', $category_slug, 'category')->term_id,
			'hide_empty' => false,
		);
		return get_categories($args);
	}

 
	  /**
	 * Gets resources based on the provided filter.
	 *
	 * @since 1.0.0
	 * @param array $filter The filter criteria, which may include 'meta_query' and 'tax_query'.
	 * @return array An array of resource posts that match the filter criteria.
	 */
	public static function get_filtered( $filter = array(), $metas = array() ) {
		// Default query arguments
		$default_args = array(
			'post_type'      => static::SLUG(),
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'meta_query'     => array(), // phpcs:ignore
			'tax_query'      => array(),  // phpcs:ignore
		);

		// Merge default arguments with filter
		$args = wp_parse_args($filter, $default_args);

		// Ensure meta_query and tax_query are properly structured
		if (!isset($args['meta_query']) || !is_array($args['meta_query'])) {
			$args['meta_query'] = array();// phpcs:ignore
		}
		if (!isset($args['tax_query']) || !is_array($args['tax_query'])) {
			$args['tax_query'] = array();// phpcs:ignore
		}

		// Perform the query
		$posts = get_posts($args);

		// Add featured image, metas, post author name, and categories to each post
		foreach ($posts as $post) {
			$post->featured_image = get_the_post_thumbnail_url($post->ID, 'full');
			$post->post_author_name = get_the_author_meta('display_name', $post->post_author);
			
			if (!empty($metas)) {
				$post->metas = array();
				foreach ($metas as $meta_key) {
					$post->metas[$meta_key] = get_post_meta($post->ID, $meta_key, true);
				}
			}

			// Add post categories as array
			$categories = wp_get_post_categories($post->ID, array( 'fields' => 'all' ));
			$post->categories = array();
			foreach ($categories as $category) {
				$post->categories[$category->slug] = $category->name;
			}
		}

		return $posts;
	}
}
