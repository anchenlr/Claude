<?php
/**
 * Plugin Name:       Summit Speaker Manager
 * Description:       Bulk tools for summit speaker posts: create speakers, match featured images by file name, assign categories and days, apply the schedule and update custom fields (embed codes included). Every bulk change previews first. Configure under Settings → Summit Speaker Manager. Requires the MCP Adapter plugin and WordPress 6.9+.
 * Version:           2.0.0
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * Text Domain:       summit-speaker-manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin settings, merged with defaults.
 *
 * @return array{post_type:string,taxonomy:string,current_term:string,name_field:string,time_field:string,title_suffix:string,day_prefix:string,show_in_admin:bool,example_term:string}
 */
function ssm_settings() {
	$defaults = array(
		'post_type'     => 'speaker',
		'taxonomy'      => 'speaker_categories',
		'current_term'  => '',
		'name_field'    => 'speaker_name',
		'time_field'    => 'scheduled_time',
		'title_suffix'  => '-' . gmdate( 'Y' ),
		'day_prefix'    => 'Day',
		'show_in_admin' => true,
	);
	$settings                 = wp_parse_args( (array) get_option( 'ssm_settings', array() ), $defaults );
	$settings['show_in_admin'] = (bool) $settings['show_in_admin'];
	$settings['example_term']  = $settings['current_term'] ? $settings['current_term'] : 'summit-' . gmdate( 'Y' );
	return $settings;
}

add_action( 'admin_init', function () {
	register_setting(
		'ssm_settings',
		'ssm_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => function ( $input ) {
				$input = (array) $input;
				return array(
					'post_type'     => sanitize_key( $input['post_type'] ?? 'speaker' ),
					'taxonomy'      => sanitize_key( $input['taxonomy'] ?? 'speaker_categories' ),
					'current_term'  => sanitize_text_field( $input['current_term'] ?? '' ),
					'name_field'    => ssm_clean_field_name( $input['name_field'] ?? 'speaker_name' ),
					'time_field'    => ssm_clean_field_name( $input['time_field'] ?? 'scheduled_time' ),
					'title_suffix'  => sanitize_text_field( $input['title_suffix'] ?? '' ),
					'day_prefix'    => sanitize_text_field( $input['day_prefix'] ?? '' ),
					'show_in_admin' => ! empty( $input['show_in_admin'] ),
				);
			},
		)
	);
} );

add_action( 'admin_menu', function () {
	add_options_page( 'Summit Speaker Manager', 'Summit Speaker Manager', 'manage_options', 'summit-speaker-manager', 'ssm_render_settings_page' );
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=summit-speaker-manager' ) ) . '">Settings</a>' );
	return $links;
} );

/**
 * Settings page.
 */
function ssm_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s          = ssm_settings();
	$post_types = get_post_types( array( 'show_ui' => true ), 'objects' );
	$taxonomies = get_taxonomies( array( 'show_ui' => true ), 'objects' );
	$terms      = taxonomy_exists( $s['taxonomy'] ) ? get_terms( array( 'taxonomy' => $s['taxonomy'], 'hide_empty' => false ) ) : array();
	$mcp_active = class_exists( 'WP\MCP\Core\McpAdapter' );
	?>
	<div class="wrap">
		<h1>Summit Speaker Manager</h1>
		<p>Set these once per site. They become the defaults for every speaker tool, so requests only need the speaker details.</p>
		<?php if ( ! $mcp_active ) : ?>
			<div class="notice notice-warning inline"><p>The <strong>MCP Adapter</strong> plugin isn't active, so these tools can't be reached yet.</p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'ssm_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ssm-post-type">Speaker post type</label></th>
					<td>
						<select id="ssm-post-type" name="ssm_settings[post_type]">
							<?php foreach ( $post_types as $type ) : ?>
								<option value="<?php echo esc_attr( $type->name ); ?>" <?php selected( $s['post_type'], $type->name ); ?>><?php echo esc_html( $type->labels->name . ' (' . $type->name . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ssm-taxonomy">Speaker categories</label></th>
					<td>
						<select id="ssm-taxonomy" name="ssm_settings[taxonomy]">
							<?php foreach ( $taxonomies as $tax ) : ?>
								<option value="<?php echo esc_attr( $tax->name ); ?>" <?php selected( $s['taxonomy'], $tax->name ); ?>><?php echo esc_html( $tax->labels->name . ' (' . $tax->name . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description">The taxonomy holding the summit and day categories.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ssm-current-term">Current summit category</label></th>
					<td>
						<input id="ssm-current-term" name="ssm_settings[current_term]" type="text" class="regular-text" value="<?php echo esc_attr( $s['current_term'] ); ?>" list="ssm-terms">
						<datalist id="ssm-terms">
							<?php foreach ( is_array( $terms ) ? $terms : array() as $term ) : ?>
								<option value="<?php echo esc_attr( $term->slug ); ?>"><?php echo esc_html( $term->name ); ?></option>
							<?php endforeach; ?>
						</datalist>
						<p class="description">Slug of this year's summit category, e.g. <code>summit-2026</code>. New speakers get it, and lookups stay within it so last year's speakers aren't matched. Save after changing the categories taxonomy to see its terms here.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ssm-title-suffix">Title suffix</label></th>
					<td>
						<input id="ssm-title-suffix" name="ssm_settings[title_suffix]" type="text" class="small-text" value="<?php echo esc_attr( $s['title_suffix'] ); ?>">
						<p class="description">Added after the speaker name in new post titles, e.g. <code>-2026</code> makes "Jane Smith-2026". Leave empty for just the name.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ssm-name-field">Speaker name field</label></th>
					<td><input id="ssm-name-field" name="ssm_settings[name_field]" type="text" class="regular-text" value="<?php echo esc_attr( $s['name_field'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ssm-time-field">Scheduled time field</label></th>
					<td>
						<input id="ssm-time-field" name="ssm_settings[time_field]" type="text" class="regular-text" value="<?php echo esc_attr( $s['time_field'] ); ?>">
						<p class="description">Custom field names (the ACF "Field Name", not the label).</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ssm-day-prefix">Day category prefix</label></th>
					<td>
						<input id="ssm-day-prefix" name="ssm_settings[day_prefix]" type="text" class="small-text" value="<?php echo esc_attr( $s['day_prefix'] ); ?>">
						<p class="description">Categories starting with this (e.g. "Day 1", "Day 2") count as days: setting a new day removes the old one. Leave empty to never remove.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Admin display</th>
					<td>
						<label><input name="ssm_settings[show_in_admin]" type="checkbox" value="1" <?php checked( $s['show_in_admin'] ); ?>> Show speaker categories in the posts list, Quick Edit, Bulk Edit and the editor</label>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

add_action( 'wp_abilities_api_categories_init', function () {
	wp_register_ability_category(
		'ssm-speakers',
		array(
			'label'       => 'Summit Speakers',
			'description' => 'Create and update summit speaker posts, featured images, categories, schedule and custom fields.',
		)
	);
} );

// Optionally show the speaker taxonomy like normal categories: admin list column, Quick/Bulk Edit checkboxes and the block editor panel.
add_filter( 'register_taxonomy_args', function ( $args, $taxonomy ) {
	$settings = ssm_settings();
	if ( $settings['show_in_admin'] && $settings['taxonomy'] === $taxonomy ) {
		$args['show_ui']            = true;
		$args['show_admin_column']  = true;
		$args['show_in_quick_edit'] = true;
		$args['show_in_rest']       = true;
	}
	return $args;
}, 99, 2 );

add_action( 'wp_abilities_api_init', function () {
	$s = ssm_settings();

	// 1. Find posts by title/keyword, showing each post's current featured image.
	wp_register_ability(
		'ssm/find-posts',
		array(
			'label'               => 'Find Posts',
			'description'         => 'Search posts by keyword in the title or content. Returns post ID, title, status, link and current featured image. Use this to get the post_id before setting a featured image.',
			'category'            => 'ssm-speakers',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => array(
					'search'    => array(
						'type'        => 'string',
						'description' => 'Keyword to search for. Leave empty to list the most recent posts.',
						'default'     => '',
					),
					'post_type' => array(
						'type'        => 'string',
						'description' => 'Post type to search, e.g. post or page.',
						'default'     => $s['post_type'],
					),
					'category'  => array(
						'type'        => 'string',
						'description' => 'Optional term name, slug or ID to filter by, e.g. ' . $s['example_term'] . '.',
						'default'     => '',
					),
					'taxonomy'  => array(
						'type'        => 'string',
						'description' => 'Taxonomy the term belongs to, e.g. category or ' . $s['taxonomy'] . '. Leave empty to search every taxonomy of the post type.',
						'default'     => '',
					),
					'limit'     => array(
						'type'        => 'integer',
						'description' => 'Max results (1-50).',
						'default'     => 10,
					),
				),
			),
			'execute_callback'    => function ( $input ) use ( $s ) {
				$post_type = sanitize_key( $input['post_type'] ?? $s['post_type'] );
				$category  = ssm_resolve_category( $input['category'] ?? '', $input['taxonomy'] ?? '', $post_type );
				if ( is_wp_error( $category ) ) {
					return $category;
				}
				$query = new WP_Query(
					array(
						'tax_query'      => ssm_term_tax_query( $category ),
						'post_type'      => $post_type,
						'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
						's'              => sanitize_text_field( $input['search'] ?? '' ),
						'posts_per_page' => max( 1, min( 50, (int) ( $input['limit'] ?? 10 ) ) ),
						'no_found_rows'  => true,
					)
				);

				$posts = array();
				foreach ( $query->posts as $post ) {
					$thumb_id = get_post_thumbnail_id( $post );
					$posts[]  = array(
						'post_id'        => $post->ID,
						'title'          => get_the_title( $post ),
						'status'         => $post->post_status,
						'link'           => get_permalink( $post ),
						'featured_image' => $thumb_id ? array(
							'attachment_id' => $thumb_id,
							'url'           => wp_get_attachment_url( $thumb_id ),
						) : null,
					);
				}
				return array( 'posts' => $posts );
			},
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => array(
				'public'       => true,
				'show_in_rest' => true,
				'annotations'  => array(
					'readOnlyHint'    => true,
					'destructiveHint' => false,
				),
			),
		)
	);

	// 2. Find images already in the media library.
	wp_register_ability(
		'ssm/find-media',
		array(
			'label'               => 'Find Media',
			'description'         => 'Search images in the media library by file name or title. Returns attachment ID, title, URL and alt text.',
			'category'            => 'ssm-speakers',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => array(
					'search' => array(
						'type'        => 'string',
						'description' => 'Keyword to search for. Leave empty to list the most recent images.',
						'default'     => '',
					),
					'limit'  => array(
						'type'        => 'integer',
						'description' => 'Max results (1-50).',
						'default'     => 10,
					),
				),
			),
			'execute_callback'    => function ( $input ) use ( $s ) {
				$query = new WP_Query(
					array(
						'post_type'      => 'attachment',
						'post_status'    => 'inherit',
						'post_mime_type' => 'image',
						's'              => sanitize_text_field( $input['search'] ?? '' ),
						'posts_per_page' => max( 1, min( 50, (int) ( $input['limit'] ?? 10 ) ) ),
						'no_found_rows'  => true,
					)
				);

				$images = array();
				foreach ( $query->posts as $attachment ) {
					$images[] = array(
						'attachment_id' => $attachment->ID,
						'title'         => get_the_title( $attachment ),
						'url'           => wp_get_attachment_url( $attachment->ID ),
						'alt'           => get_post_meta( $attachment->ID, '_wp_attachment_image_alt', true ),
					);
				}
				return array( 'images' => $images );
			},
			'permission_callback' => function () {
				return current_user_can( 'upload_files' );
			},
			'meta'                => array(
				'public'       => true,
				'show_in_rest' => true,
				'annotations'  => array(
					'readOnlyHint'    => true,
					'destructiveHint' => false,
				),
			),
		)
	);

	// 3. Set a post's featured image, from the media library or a public image URL.
	wp_register_ability(
		'ssm/set-featured-image',
		array(
			'label'               => 'Set Featured Image',
			'description'         => 'Set the featured image of a post. Provide either attachment_id (an image already in the media library) or image_url (a public image URL, which is downloaded into the media library first). Optionally sets alt text.',
			'category'            => 'ssm-speakers',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => array(
					'post_id'       => array(
						'type'        => 'integer',
						'description' => 'ID of the post to update.',
					),
					'attachment_id' => array(
						'type'        => 'integer',
						'description' => 'ID of an existing image in the media library.',
						'default'     => 0,
					),
					'image_url'     => array(
						'type'        => 'string',
						'description' => 'Public URL of an image to import (jpg, jpeg, png, gif, webp).',
						'default'     => '',
					),
					'alt_text'      => array(
						'type'        => 'string',
						'description' => 'Optional alt text to save on the image.',
						'default'     => '',
					),
				),
				'required'   => array( 'post_id' ),
			),
			'execute_callback'    => function ( $input ) use ( $s ) {
				$post_id = (int) ( $input['post_id'] ?? 0 );
				$post    = get_post( $post_id );
				if ( ! $post ) {
					return new WP_Error( 'ssm_post_not_found', 'No post found with that ID.' );
				}
				if ( ! current_user_can( 'edit_post', $post_id ) ) {
					return new WP_Error( 'ssm_forbidden', 'You are not allowed to edit this post.' );
				}

				$attachment_id = (int) ( $input['attachment_id'] ?? 0 );
				$image_url     = esc_url_raw( $input['image_url'] ?? '' );

				if ( ! $attachment_id && ! $image_url ) {
					return new WP_Error( 'ssm_no_image', 'Provide either attachment_id or image_url.' );
				}

				if ( ! $attachment_id ) {
					if ( ! current_user_can( 'upload_files' ) ) {
						return new WP_Error( 'ssm_forbidden', 'You are not allowed to upload files.' );
					}
					require_once ABSPATH . 'wp-admin/includes/media.php';
					require_once ABSPATH . 'wp-admin/includes/file.php';
					require_once ABSPATH . 'wp-admin/includes/image.php';

					$attachment_id = media_sideload_image( $image_url, $post_id, get_the_title( $post ), 'id' );
					if ( is_wp_error( $attachment_id ) ) {
						return new WP_Error( 'ssm_import_failed', 'Could not import the image: ' . $attachment_id->get_error_message() );
					}
				}

				if ( ! wp_attachment_is_image( $attachment_id ) ) {
					return new WP_Error( 'ssm_not_image', 'That attachment is not an image.' );
				}

				if ( ! empty( $input['alt_text'] ) ) {
					update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $input['alt_text'] ) );
				}

				set_post_thumbnail( $post_id, $attachment_id );

				return array(
					'post_id'       => $post_id,
					'post_title'    => get_the_title( $post ),
					'attachment_id' => $attachment_id,
					'image_url'     => wp_get_attachment_url( $attachment_id ),
					'edit_link'     => get_edit_post_link( $post_id, 'raw' ),
				);
			},
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => array(
				'public'       => true,
				'show_in_rest' => true,
				'annotations'  => array(
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => true,
				),
			),
		)
	);
	// 4. Bulk: set featured images for every post in a category by matching image file names.
	wp_register_ability(
		'ssm/bulk-featured-images-by-name',
		array(
			'label'               => 'Bulk Set Featured Images by Name',
			'description'         => 'For every post in a category or custom taxonomy term (e.g. speaker posts in ' . $s['taxonomy'] . '), find the media library image whose file name (or title) matches the post\'s name, and set it as the featured image. The name comes from a custom field (e.g. Speaker Name) and falls back to the post title with a trailing year like "' . $s['title_suffix'] . '" removed. Runs as a preview by default (dry_run = true): review the matches, then run again with dry_run = false to apply.',
			'category'            => 'ssm-speakers',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => array(
					'category'  => array(
						'type'        => 'string',
						'description' => 'Term name, slug or ID, e.g. ' . $s['example_term'] . '. Defaults to the current summit term from the settings.',
						'default'     => $s['current_term'],
					),
					'taxonomy'  => array(
						'type'        => 'string',
						'description' => 'Taxonomy the term belongs to, e.g. ' . $s['taxonomy'] . '. Leave empty to search every taxonomy of the post type.',
						'default'     => '',
					),
					'meta_key'  => array(
						'type'        => 'string',
						'description' => 'Custom field key holding the name, e.g. ' . $s['name_field'] . '. If empty or blank on a post, the post title (minus a trailing year) is used.',
						'default'     => $s['name_field'],
					),
					'post_type' => array(
						'type'        => 'string',
						'description' => 'Post type, e.g. post or speaker.',
						'default'     => $s['post_type'],
					),
					'overwrite' => array(
						'type'        => 'boolean',
						'description' => 'Replace featured images that are already set. Default false (skip them).',
						'default'     => false,
					),
					'dry_run'   => array(
						'type'        => 'boolean',
						'description' => 'Preview only, change nothing. Default true.',
						'default'     => true,
					),
				),
				'required'   => array(),
			),
			'execute_callback'    => function ( $input ) use ( $s ) {
				$post_type = sanitize_key( $input['post_type'] ?? $s['post_type'] );
				$category  = ssm_resolve_category( $input['category'] ?? $s['current_term'], $input['taxonomy'] ?? '', $post_type );
				if ( is_wp_error( $category ) ) {
					return $category;
				}
				if ( ! $category ) {
					return new WP_Error( 'ssm_no_category', 'Please provide a category.' );
				}

				$meta_key  = sanitize_text_field( $input['meta_key'] ?? $s['name_field'] );
				$overwrite = ! empty( $input['overwrite'] );
				$dry_run   = ! isset( $input['dry_run'] ) || (bool) $input['dry_run'];

				$post_ids = get_posts(
					array(
						'tax_query'      => ssm_term_tax_query( $category ),
						'post_type'      => $post_type,
						'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
						'posts_per_page' => -1,
						'fields'         => 'ids',
					)
				);

				$media   = ssm_media_name_index();
				$results = array(
					'category'   => $category->name . ' (' . $category->taxonomy . ', ID ' . $category->term_id . ')',
					'dry_run'    => $dry_run,
					'total'      => count( $post_ids ),
					'updated'    => array(),
					'skipped'    => array(),
					'no_match'   => array(),
				);

				foreach ( $post_ids as $post_id ) {
					$title      = get_the_title( $post_id );
					$meta_value = $meta_key ? trim( (string) get_post_meta( $post_id, $meta_key, true ) ) : '';
					$names      = array_filter( array_unique( array( $meta_value, ssm_strip_year( $title ) ) ) );

					$row = array(
						'post_id' => $post_id,
						'title'   => $title,
						'name'    => $meta_value ? $meta_value : ssm_strip_year( $title ),
					);

					if ( has_post_thumbnail( $post_id ) && ! $overwrite ) {
						$row['reason']          = 'Already has a featured image';
						$results['skipped'][] = $row;
						continue;
					}

					$attachment_id = 0;
					foreach ( $names as $name ) {
						$key = ssm_normalize_name( $name );
						if ( isset( $media[ $key ] ) ) {
							$attachment_id = $media[ $key ];
							break;
						}
					}

					if ( ! $attachment_id ) {
						$row['looked_for']       = array_values( array_map( 'ssm_normalize_name', $names ) );
						$results['no_match'][] = $row;
						continue;
					}

					$row['attachment_id'] = $attachment_id;
					$row['image_file']    = wp_basename( (string) get_attached_file( $attachment_id ) );

					if ( ! current_user_can( 'edit_post', $post_id ) ) {
						$row['reason']          = 'No permission to edit this post';
						$results['skipped'][] = $row;
						continue;
					}

					if ( ! $dry_run ) {
						set_post_thumbnail( $post_id, $attachment_id );
					}
					$results['updated'][] = $row;
				}

				$results['summary'] = sprintf(
					'%s%d of %d posts %s, %d skipped, %d with no matching image.',
					$dry_run ? 'PREVIEW: ' : '',
					count( $results['updated'] ),
					$results['total'],
					$dry_run ? 'would be updated' : 'updated',
					count( $results['skipped'] ),
					count( $results['no_match'] )
				);

				return $results;
			},
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => array(
				'public'       => true,
				'show_in_rest' => true,
				'annotations'  => array(
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => true,
				),
			),
		)
	);

	// 5. Bulk-assign taxonomy terms (e.g. speaker categories) to posts.
	wp_register_ability(
		'ssm/assign-terms',
		array(
			'label'               => 'Assign Terms to Posts',
			'description'         => 'Add, replace or remove taxonomy terms (e.g. ' . $s['taxonomy'] . ' like ' . $s['example_term'] . ') on a list of posts. Pick posts by post_ids, or by search keyword and/or an existing term via from_term. Runs as a preview by default (dry_run = true): review, then run again with dry_run = false.',
			'category'            => 'ssm-speakers',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => array(
					'taxonomy'  => array(
						'type'        => 'string',
						'description' => 'Taxonomy to change, e.g. ' . $s['taxonomy'] . ' or category.',
					),
					'terms'     => array(
						'type'        => 'array',
						'items'       => array( 'type' => 'string' ),
						'description' => 'Term names, slugs or IDs to apply, e.g. ["' . $s['example_term'] . '"]. Terms must already exist.',
					),
					'mode'      => array(
						'type'        => 'string',
						'enum'        => array( 'add', 'replace', 'remove' ),
						'description' => 'add = keep existing terms and add these; replace = set exactly these; remove = take these off.',
						'default'     => 'add',
					),
					'post_type' => array(
						'type'        => 'string',
						'description' => 'Post type, e.g. speaker or post.',
						'default'     => $s['post_type'],
					),
					'post_ids'  => array(
						'type'        => 'array',
						'items'       => array( 'type' => 'integer' ),
						'description' => 'Exact post IDs to change. If given, search and from_term are ignored.',
						'default'     => array(),
					),
					'search'    => array(
						'type'        => 'string',
						'description' => 'Keyword to select posts by title/content, e.g. ' . $s['title_suffix'] . '.',
						'default'     => '',
					),
					'from_term' => array(
						'type'        => 'string',
						'description' => 'Only posts that already have this term (in the same taxonomy), e.g. last year\'s summit term.',
						'default'     => '',
					),
					'dry_run'   => array(
						'type'        => 'boolean',
						'description' => 'Preview only, change nothing. Default true.',
						'default'     => true,
					),
				),
				'required'   => array( 'taxonomy', 'terms' ),
			),
			'execute_callback'    => function ( $input ) use ( $s ) {
				$taxonomy  = sanitize_key( $input['taxonomy'] ?? '' );
				$post_type = sanitize_key( $input['post_type'] ?? $s['post_type'] );
				$mode      = in_array( $input['mode'] ?? 'add', array( 'add', 'replace', 'remove' ), true ) ? $input['mode'] : 'add';
				$dry_run   = ! isset( $input['dry_run'] ) || (bool) $input['dry_run'];

				if ( ! taxonomy_exists( $taxonomy ) ) {
					return new WP_Error( 'ssm_taxonomy_not_found', sprintf( 'No taxonomy called "%s".', $taxonomy ) );
				}

				$term_ids = array();
				foreach ( (array) ( $input['terms'] ?? array() ) as $value ) {
					$term = ssm_resolve_category( $value, $taxonomy );
					if ( is_wp_error( $term ) || ! $term ) {
						return is_wp_error( $term ) ? $term : new WP_Error( 'ssm_no_terms', 'Provide at least one term.' );
					}
					$term_ids[] = (int) $term->term_id;
				}
				if ( ! $term_ids ) {
					return new WP_Error( 'ssm_no_terms', 'Provide at least one term.' );
				}

				$post_ids = array_filter( array_map( 'intval', (array) ( $input['post_ids'] ?? array() ) ) );
				if ( ! $post_ids ) {
					$from_term = ssm_resolve_category( $input['from_term'] ?? '', $taxonomy );
					if ( is_wp_error( $from_term ) ) {
						return $from_term;
					}
					$search = sanitize_text_field( $input['search'] ?? '' );
					if ( ! $from_term && '' === $search ) {
						return new WP_Error( 'ssm_no_selection', 'Choose posts with post_ids, search or from_term.' );
					}
					$post_ids = get_posts(
						array(
							'post_type'      => $post_type,
							'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
							's'              => $search,
							'tax_query'      => ssm_term_tax_query( $from_term ),
							'posts_per_page' => -1,
							'fields'         => 'ids',
						)
					);
				}

				$changed = array();
				$skipped = array();
				foreach ( $post_ids as $post_id ) {
					$post = get_post( $post_id );
					if ( ! $post || ! is_object_in_taxonomy( $post->post_type, $taxonomy ) ) {
						$skipped[] = array( 'post_id' => $post_id, 'reason' => 'Post not found or does not use this taxonomy' );
						continue;
					}
					if ( ! current_user_can( 'edit_post', $post_id ) ) {
						$skipped[] = array( 'post_id' => $post_id, 'reason' => 'No permission to edit this post' );
						continue;
					}

					$before = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
					$before = is_wp_error( $before ) ? array() : array_map( 'intval', $before );
					if ( 'replace' === $mode ) {
						$after = $term_ids;
					} elseif ( 'remove' === $mode ) {
						$after = array_values( array_diff( $before, $term_ids ) );
					} else {
						$after = array_values( array_unique( array_merge( $before, $term_ids ) ) );
					}

					$row = array(
						'post_id' => $post_id,
						'title'   => get_the_title( $post_id ),
						'before'  => ssm_term_names( $before, $taxonomy ),
						'after'   => ssm_term_names( $after, $taxonomy ),
					);

					sort( $before );
					$sorted_after = $after;
					sort( $sorted_after );
					if ( $before === $sorted_after ) {
						$row['reason'] = 'No change needed';
						$skipped[]     = $row;
						continue;
					}

					if ( ! $dry_run ) {
						$result = wp_set_object_terms( $post_id, $after, $taxonomy );
						if ( is_wp_error( $result ) ) {
							$row['reason'] = $result->get_error_message();
							$skipped[]     = $row;
							continue;
						}
					}
					$changed[] = $row;
				}

				return array(
					'dry_run' => $dry_run,
					'summary' => sprintf(
						'%s%d posts %s, %d skipped.',
						$dry_run ? 'PREVIEW: ' : '',
						count( $changed ),
						$dry_run ? 'would change' : 'changed',
						count( $skipped )
					),
					'changed' => $changed,
					'skipped' => $skipped,
				);
			},
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => array(
				'public'       => true,
				'show_in_rest' => true,
				'annotations'  => array(
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => true,
				),
			),
		)
	);

	// 6. Apply a speaker schedule: set each speaker's Day term and scheduled_time field.
	wp_register_ability(
		'ssm/apply-schedule',
		array(
			'label'               => 'Apply Speaker Schedule',
			'description'         => 'Apply a schedule to speaker posts. For each row (speaker, day, time) it finds the speaker post by name (Speaker Name field or title without the trailing year) or post ID, sets the Day term (removing any other Day term) and saves the time as text in the time field (' . $s['time_field'] . '). only_term defaults to the current summit term so speakers from previous years are not matched. Runs as a preview by default (dry_run = true): review, then run again with dry_run = false.',
			'category'            => 'ssm-speakers',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => array(
					'schedule'   => array(
						'type'        => 'array',
						'description' => 'One row per speaker.',
						'items'       => array(
							'type'       => 'object',
							'properties' => array(
								'speaker' => array(
									'type'        => 'string',
									'description' => 'Speaker name (e.g. Tim Strifler) or post ID.',
								),
								'day'     => array(
									'type'        => 'string',
									'description' => 'Day term name, slug or ID (e.g. Day 1). Leave empty to leave the day unchanged.',
									'default'     => '',
								),
								'time'    => array(
									'type'        => 'string',
									'description' => 'Scheduled time, saved exactly as given (e.g. 10:00am EST). Leave empty to leave it unchanged.',
									'default'     => '',
								),
							),
							'required'   => array( 'speaker' ),
						),
					),
					'only_term'  => array(
						'type'        => 'string',
						'description' => 'Only match speakers that have this term, e.g. ' . $s['example_term'] . '. Defaults to the current summit term from the settings.',
						'default'     => $s['current_term'],
					),
					'taxonomy'   => array(
						'type'        => 'string',
						'description' => 'Taxonomy holding the Day terms (and only_term).',
						'default'     => $s['taxonomy'],
					),
					'day_prefix' => array(
						'type'        => 'string',
						'description' => 'Other terms on the speaker whose name starts with this are treated as days and removed when a new day is set. Empty = never remove.',
						'default'     => $s['day_prefix'],
					),
					'time_field' => array(
						'type'        => 'string',
						'description' => 'Custom field name for the time.',
						'default'     => $s['time_field'],
					),
					'name_field' => array(
						'type'        => 'string',
						'description' => 'Custom field holding the speaker name.',
						'default'     => $s['name_field'],
					),
					'post_type'  => array(
						'type'        => 'string',
						'description' => 'Post type of speakers.',
						'default'     => $s['post_type'],
					),
					'dry_run'    => array(
						'type'        => 'boolean',
						'description' => 'Preview only, change nothing. Default true.',
						'default'     => true,
					),
				),
				'required'   => array( 'schedule' ),
			),
			'execute_callback'    => function ( $input ) use ( $s ) {
				$taxonomy   = sanitize_key( $input['taxonomy'] ?? $s['taxonomy'] );
				$post_type  = sanitize_key( $input['post_type'] ?? $s['post_type'] );
				$day_prefix = trim( (string) ( $input['day_prefix'] ?? $s['day_prefix'] ) );
				$time_field = ssm_clean_field_name( $input['time_field'] ?? $s['time_field'] );
				$name_field = ssm_clean_field_name( $input['name_field'] ?? $s['name_field'] );
				$dry_run    = ! isset( $input['dry_run'] ) || (bool) $input['dry_run'];

				if ( ! taxonomy_exists( $taxonomy ) ) {
					return new WP_Error( 'ssm_taxonomy_not_found', sprintf( 'No taxonomy called "%s".', $taxonomy ) );
				}
				$only_term = ssm_resolve_category( $input['only_term'] ?? $s['current_term'], $taxonomy );
				if ( is_wp_error( $only_term ) ) {
					return $only_term;
				}

				// Index candidate speakers by normalised name.
				$candidates = get_posts(
					array(
						'post_type'      => $post_type,
						'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
						'tax_query'      => ssm_term_tax_query( $only_term ),
						'posts_per_page' => -1,
						'fields'         => 'ids',
					)
				);
				$by_name = array();
				foreach ( $candidates as $id ) {
					$keys = array(
						ssm_normalize_name( (string) get_post_meta( $id, $name_field, true ) ),
						ssm_normalize_name( ssm_strip_year( get_the_title( $id ) ) ),
					);
					foreach ( array_unique( array_filter( $keys ) ) as $key ) {
						$by_name[ $key ][] = $id;
					}
				}

				$changed   = array();
				$unchanged = array();
				$problems  = array();
				$day_cache = array();

				foreach ( (array) ( $input['schedule'] ?? array() ) as $row ) {
					$speaker = trim( (string) ( $row['speaker'] ?? '' ) );
					$day     = trim( (string) ( $row['day'] ?? '' ) );
					$time    = sanitize_text_field( (string) ( $row['time'] ?? '' ) );

					// Find the speaker post.
					if ( ctype_digit( $speaker ) ) {
						$matches = in_array( (int) $speaker, $candidates, true ) ? array( (int) $speaker ) : array();
					} else {
						$matches = array_values( array_unique( $by_name[ ssm_normalize_name( $speaker ) ] ?? array() ) );
					}
					if ( 1 !== count( $matches ) ) {
						$problems[] = array(
							'speaker' => $speaker,
							'reason'  => $matches
								? 'More than one speaker matches (post IDs ' . implode( ', ', $matches ) . '). Use only_term or the post ID.'
								: 'No speaker found with this name' . ( $only_term ? ' in ' . $only_term->name : '' ) . '.',
						);
						continue;
					}
					$post_id = $matches[0];

					if ( ! current_user_can( 'edit_post', $post_id ) ) {
						$problems[] = array( 'speaker' => $speaker, 'reason' => 'No permission to edit this post.' );
						continue;
					}

					// Resolve the day term.
					$day_term = null;
					if ( '' !== $day ) {
						if ( ! isset( $day_cache[ $day ] ) ) {
							$day_cache[ $day ] = ssm_resolve_category( $day, $taxonomy );
						}
						$day_term = $day_cache[ $day ];
						if ( is_wp_error( $day_term ) ) {
							$problems[] = array( 'speaker' => $speaker, 'reason' => $day_term->get_error_message() );
							continue;
						}
					}

					$before_ids = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
					$before_ids = is_wp_error( $before_ids ) ? array() : array_map( 'intval', $before_ids );
					$after_ids  = $before_ids;
					if ( $day_term ) {
						if ( '' !== $day_prefix ) {
							$after_ids = array_values(
								array_filter(
									$after_ids,
									function ( $id ) use ( $taxonomy, $day_prefix, $day_term ) {
										$term = get_term( $id, $taxonomy );
										return $id === (int) $day_term->term_id
											|| ! $term || is_wp_error( $term )
											|| 0 !== stripos( $term->name, $day_prefix );
									}
								)
							);
						}
						if ( ! in_array( (int) $day_term->term_id, $after_ids, true ) ) {
							$after_ids[] = (int) $day_term->term_id;
						}
					}

					$time_before = (string) get_post_meta( $post_id, $time_field, true );
					$time_after  = '' !== $time ? $time : $time_before;

					$sorted_before = $before_ids;
					$sorted_after  = $after_ids;
					sort( $sorted_before );
					sort( $sorted_after );

					$result = array(
						'post_id'     => $post_id,
						'title'       => get_the_title( $post_id ),
						'day_before'  => ssm_term_names( $before_ids, $taxonomy ),
						'day_after'   => ssm_term_names( $after_ids, $taxonomy ),
						'time_before' => $time_before,
						'time_after'  => $time_after,
					);

					if ( $sorted_before === $sorted_after && $time_before === $time_after ) {
						$unchanged[] = $result;
						continue;
					}

					if ( ! $dry_run ) {
						if ( $sorted_before !== $sorted_after ) {
							$set = wp_set_object_terms( $post_id, $after_ids, $taxonomy );
							if ( is_wp_error( $set ) ) {
								$problems[] = array( 'speaker' => $speaker, 'reason' => $set->get_error_message() );
								continue;
							}
						}
						if ( $time_before !== $time_after ) {
							if ( function_exists( 'update_field' ) ) {
								update_field( $time_field, $time_after, $post_id );
							} else {
								update_post_meta( $post_id, $time_field, $time_after );
							}
						}
					}
					$changed[] = $result;
				}

				return array(
					'dry_run'  => $dry_run,
					'summary'  => sprintf(
						'%s%d speakers %s, %d already up to date, %d problems.',
						$dry_run ? 'PREVIEW: ' : '',
						count( $changed ),
						$dry_run ? 'would be updated' : 'updated',
						count( $unchanged ),
						count( $problems )
					),
					'speakers'  => $changed,
					'unchanged' => $unchanged,
					'problems'  => $problems,
				);
			},
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => array(
				'public'       => true,
				'show_in_rest' => true,
				'annotations'  => array(
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => true,
				),
			),
		)
	);

	// 7. Create new speaker posts (title, bio, custom fields, categories, featured image).
	wp_register_ability(
		'ssm/create-speakers',
		array(
			'label'               => 'Create Speakers',
			'description'         => 'Create new speaker posts. Each speaker gets the title "<name><title_suffix>" (e.g. "Jane Smith' . $s['title_suffix'] . '"), an optional bio as the post content, custom fields (' . $s['name_field'] . ' is filled automatically), speaker categories, and a featured image matched by file name from the media library. Speakers that already exist (same name within only_term, or same title) are skipped. Posts are created as drafts by default. Runs as a preview by default (dry_run = true): review, then run again with dry_run = false.',
			'category'            => 'ssm-speakers',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => array(
					'speakers'       => array(
						'type'        => 'array',
						'description' => 'One item per new speaker.',
						'items'       => array(
							'type'       => 'object',
							'properties' => array(
								'name'   => array(
									'type'        => 'string',
									'description' => 'Speaker name, e.g. Tim Strifler.',
								),
								'bio'    => array(
									'type'        => 'string',
									'description' => 'Optional bio / post content (plain text or simple HTML).',
									'default'     => '',
								),
								'fields' => array(
									'type'                 => 'object',
									'description'          => 'Optional custom fields as field_name: value, e.g. {"' . $s['time_field'] . '": "10:00am EST"}. Field names, ACF labels or ACF field keys all work. HTML such as an <iframe> embed code is kept.',
									'additionalProperties' => array( 'type' => 'string' ),
									'default'              => array(),
								),
								'terms'  => array(
									'type'        => 'array',
									'items'       => array( 'type' => 'string' ),
									'description' => 'Extra terms for this speaker only, e.g. ["Day 1"].',
									'default'     => array(),
								),
							),
							'required'   => array( 'name' ),
						),
					),
					'terms'          => array(
						'type'        => 'array',
						'items'       => array( 'type' => 'string' ),
						'description' => 'Terms for every new speaker, e.g. ["' . $s['example_term'] . '"]. Defaults to the current summit term from the settings.',
						'default'     => $s['current_term'] ? array( $s['current_term'] ) : array(),
					),
					'only_term'      => array(
						'type'        => 'string',
						'description' => 'Duplicate check: a speaker counts as existing if a post with the same name has this term (e.g. ' . $s['example_term'] . '). Defaults to the current summit term from the settings. Empty = check all speakers.',
						'default'     => $s['current_term'],
					),
					'title_suffix'   => array(
						'type'        => 'string',
						'description' => 'Added to the name to make the post title.',
						'default'     => $s['title_suffix'],
					),
					'status'         => array(
						'type'        => 'string',
						'enum'        => array( 'draft', 'publish', 'pending', 'private' ),
						'description' => 'Post status for new speakers.',
						'default'     => 'draft',
					),
					'featured_image' => array(
						'type'        => 'boolean',
						'description' => 'Set the featured image to the media library image whose file name matches the speaker name.',
						'default'     => true,
					),
					'taxonomy'       => array(
						'type'        => 'string',
						'description' => 'Taxonomy for terms.',
						'default'     => $s['taxonomy'],
					),
					'name_field'     => array(
						'type'        => 'string',
						'description' => 'Custom field to store the speaker name in.',
						'default'     => $s['name_field'],
					),
					'post_type'      => array(
						'type'        => 'string',
						'description' => 'Post type of speakers.',
						'default'     => $s['post_type'],
					),
					'dry_run'        => array(
						'type'        => 'boolean',
						'description' => 'Preview only, change nothing. Default true.',
						'default'     => true,
					),
				),
				'required'   => array( 'speakers' ),
			),
			'execute_callback'    => function ( $input ) use ( $s ) {
				$taxonomy   = sanitize_key( $input['taxonomy'] ?? $s['taxonomy'] );
				$post_type  = sanitize_key( $input['post_type'] ?? $s['post_type'] );
				$name_field = ssm_clean_field_name( $input['name_field'] ?? $s['name_field'] );
				$suffix     = sanitize_text_field( (string) ( $input['title_suffix'] ?? $s['title_suffix'] ) );
				$status     = in_array( $input['status'] ?? 'draft', array( 'draft', 'publish', 'pending', 'private' ), true ) ? $input['status'] : 'draft';
				$with_image = ! isset( $input['featured_image'] ) || (bool) $input['featured_image'];
				$dry_run    = ! isset( $input['dry_run'] ) || (bool) $input['dry_run'];

				if ( ! post_type_exists( $post_type ) ) {
					return new WP_Error( 'ssm_post_type_not_found', sprintf( 'No post type called "%s".', $post_type ) );
				}
				$post_type_object = get_post_type_object( $post_type );
				if ( ! current_user_can( $post_type_object->cap->create_posts ) ) {
					return new WP_Error( 'ssm_forbidden', 'You are not allowed to create these posts.' );
				}
				if ( 'publish' === $status && ! current_user_can( $post_type_object->cap->publish_posts ) ) {
					return new WP_Error( 'ssm_forbidden', 'You are not allowed to publish these posts.' );
				}

				$has_taxonomy = taxonomy_exists( $taxonomy );
				$only_term    = $has_taxonomy ? ssm_resolve_category( $input['only_term'] ?? $s['current_term'], $taxonomy ) : null;
				if ( is_wp_error( $only_term ) ) {
					return $only_term;
				}

				// Resolve terms once; stop early if any are missing so nothing half-applies.
				$term_cache   = array();
				$resolve_term = function ( $value ) use ( $taxonomy, $has_taxonomy, &$term_cache ) {
					if ( ! $has_taxonomy ) {
						return new WP_Error( 'ssm_taxonomy_not_found', sprintf( 'No taxonomy called "%s".', $taxonomy ) );
					}
					if ( ! isset( $term_cache[ $value ] ) ) {
						$term_cache[ $value ] = ssm_resolve_category( $value, $taxonomy );
					}
					return $term_cache[ $value ];
				};
				$common_terms = array();
				foreach ( (array) ( $input['terms'] ?? ( $s['current_term'] ? array( $s['current_term'] ) : array() ) ) as $value ) {
					$term = $resolve_term( (string) $value );
					if ( is_wp_error( $term ) ) {
						return $term;
					}
					if ( $term ) {
						$common_terms[] = (int) $term->term_id;
					}
				}

				// Existing speakers, for the duplicate check.
				$existing_ids = get_posts(
					array(
						'post_type'      => $post_type,
						'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
						'tax_query'      => ssm_term_tax_query( $only_term ),
						'posts_per_page' => -1,
						'fields'         => 'ids',
					)
				);
				$existing = array();
				foreach ( $existing_ids as $id ) {
					$existing[ ssm_normalize_name( (string) get_post_meta( $id, $name_field, true ) ) ] = $id;
					$existing[ ssm_normalize_name( ssm_strip_year( get_the_title( $id ) ) ) ]         = $id;
				}
				unset( $existing[''] );

				$media    = $with_image ? ssm_media_name_index() : array();
				$created  = array();
				$skipped  = array();
				$problems = array();

				foreach ( (array) ( $input['speakers'] ?? array() ) as $row ) {
					$name = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
					if ( '' === $name ) {
						$problems[] = array( 'speaker' => '', 'reason' => 'Missing name.' );
						continue;
					}
					$key   = ssm_normalize_name( $name );
					$title = $name . $suffix;

					if ( isset( $existing[ $key ] ) ) {
						$skipped[] = array(
							'speaker' => $name,
							'reason'  => 'Already exists',
							'post_id' => $existing[ $key ],
							'title'   => get_the_title( $existing[ $key ] ),
						);
						continue;
					}

					$term_ids = $common_terms;
					$bad_term = null;
					foreach ( (array) ( $row['terms'] ?? array() ) as $value ) {
						$term = $resolve_term( (string) $value );
						if ( is_wp_error( $term ) ) {
							$bad_term = $term;
							break;
						}
						if ( $term ) {
							$term_ids[] = (int) $term->term_id;
						}
					}
					if ( $bad_term ) {
						$problems[] = array( 'speaker' => $name, 'reason' => $bad_term->get_error_message() );
						continue;
					}
					$term_ids = array_values( array_unique( $term_ids ) );

					$fields = array( $name_field => $name );
					foreach ( (array) ( $row['fields'] ?? array() ) as $field => $value ) {
						$field = ssm_clean_field_name( $field );
						if ( '' !== $field ) {
							$fields[ $field ] = ssm_clean_field_value( $value );
						}
					}

					$image_id = $with_image && isset( $media[ $key ] ) ? $media[ $key ] : 0;

					$result = array(
						'speaker'        => $name,
						'title'          => $title,
						'status'         => $status,
						'terms'          => $has_taxonomy ? ssm_term_names( $term_ids, $taxonomy ) : array(),
						'fields'         => $fields,
						'featured_image' => $image_id ? wp_basename( (string) get_attached_file( $image_id ) ) : ( $with_image ? 'No matching image found' : 'Not requested' ),
					);

					if ( ! $dry_run ) {
						$post_id = wp_insert_post(
							array(
								'post_type'    => $post_type,
								'post_status'  => $status,
								'post_title'   => $title,
								'post_content' => wp_kses_post( (string) ( $row['bio'] ?? '' ) ),
							),
							true
						);
						if ( is_wp_error( $post_id ) ) {
							$problems[] = array( 'speaker' => $name, 'reason' => $post_id->get_error_message() );
							continue;
						}
						if ( $term_ids ) {
							wp_set_object_terms( $post_id, $term_ids, $taxonomy );
						}
						foreach ( $fields as $field => $value ) {
							$saved = ssm_save_field( $post_id, $field, $value );
							if ( ! $saved['saved'] ) {
								$problems[] = array( 'speaker' => $name, 'reason' => sprintf( 'Field "%s" did not save (stored as "%s").', $field, $saved['field_name'] ) );
							}
						}
						if ( $image_id ) {
							set_post_thumbnail( $post_id, $image_id );
						}
						$result['post_id']   = $post_id;
						$result['edit_link'] = get_edit_post_link( $post_id, 'raw' );
					}

					// Guard against the same name twice in one request.
					$existing[ $key ] = $result['post_id'] ?? 0;
					$created[]        = $result;
				}

				return array(
					'dry_run'  => $dry_run,
					'summary'  => sprintf(
						'%s%d speakers %s, %d already existed, %d problems.',
						$dry_run ? 'PREVIEW: ' : '',
						count( $created ),
						$dry_run ? 'would be created' : 'created',
						count( $skipped ),
						count( $problems )
					),
					'created'  => $created,
					'skipped'  => $skipped,
					'problems' => $problems,
				);
			},
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => array(
				'public'       => true,
				'show_in_rest' => true,
				'annotations'  => array(
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => false,
				),
			),
		)
	);

	// 8. Read a post's custom fields (names, labels, types and current values).
	wp_register_ability(
		'ssm/get-fields',
		array(
			'label'               => 'Get Custom Fields',
			'description'         => 'List the custom fields of a post: ACF field name, label, key and type, plus the current value. Use this to find the exact field name (e.g. q_a_video_embed) before updating it.',
			'category'            => 'ssm-speakers',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => array(
					'post_id' => array(
						'type'        => 'integer',
						'description' => 'ID of the post.',
					),
				),
				'required'   => array( 'post_id' ),
			),
			'execute_callback'    => function ( $input ) use ( $s ) {
				$post_id = (int) ( $input['post_id'] ?? 0 );
				if ( ! get_post( $post_id ) ) {
					return new WP_Error( 'ssm_post_not_found', 'No post found with that ID.' );
				}
				if ( ! current_user_can( 'edit_post', $post_id ) ) {
					return new WP_Error( 'ssm_forbidden', 'You are not allowed to edit this post.' );
				}

				$fields = array();
				$seen   = array();
				foreach ( ssm_acf_fields_for_post( $post_id ) as $field ) {
					$seen[ $field['name'] ] = true;
					$fields[]               = array(
						'name'  => $field['name'],
						'label' => $field['label'],
						'key'   => $field['key'],
						'type'  => $field['type'],
						'value' => ssm_preview_value( get_post_meta( $post_id, $field['name'], true ) ),
					);
				}

				// Plain (non-ACF) custom fields, skipping hidden/internal ones.
				foreach ( get_post_meta( $post_id ) as $meta_key => $values ) {
					if ( '_' === $meta_key[0] || isset( $seen[ $meta_key ] ) ) {
						continue;
					}
					$fields[] = array(
						'name'  => $meta_key,
						'label' => '',
						'key'   => '',
						'type'  => 'meta',
						'value' => ssm_preview_value( maybe_unserialize( $values[0] ?? '' ) ),
					);
				}

				return array(
					'post_id' => $post_id,
					'title'   => get_the_title( $post_id ),
					'fields'  => $fields,
				);
			},
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => array(
				'public'       => true,
				'show_in_rest' => true,
				'annotations'  => array(
					'readOnlyHint'    => true,
					'destructiveHint' => false,
				),
			),
		)
	);

	// 9. Update custom fields on a post, keeping HTML such as embed codes.
	wp_register_ability(
		'ssm/update-fields',
		array(
			'label'               => 'Update Custom Fields',
			'description'         => 'Set custom field values on a post. Field names, ACF labels (e.g. "Q&A Video Embed") or ACF field keys all work. HTML such as an <iframe> video embed code is saved as-is for administrators. Each field is read back after saving and the result shows exactly what was stored.',
			'category'            => 'ssm-speakers',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => array(
					'post_id' => array(
						'type'        => 'integer',
						'description' => 'ID of the post.',
					),
					'fields'  => array(
						'type'                 => 'object',
						'description'          => 'field: value pairs, e.g. {"q_a_video_embed": "<iframe ...></iframe>"}.',
						'additionalProperties' => array( 'type' => 'string' ),
					),
				),
				'required'   => array( 'post_id', 'fields' ),
			),
			'execute_callback'    => function ( $input ) use ( $s ) {
				$post_id = (int) ( $input['post_id'] ?? 0 );
				if ( ! get_post( $post_id ) ) {
					return new WP_Error( 'ssm_post_not_found', 'No post found with that ID.' );
				}
				if ( ! current_user_can( 'edit_post', $post_id ) ) {
					return new WP_Error( 'ssm_forbidden', 'You are not allowed to edit this post.' );
				}

				$results = array();
				foreach ( (array) ( $input['fields'] ?? array() ) as $field => $value ) {
					$field = ssm_clean_field_name( $field );
					if ( '' === $field ) {
						continue;
					}
					$before = ssm_preview_value( get_post_meta( $post_id, ssm_resolve_field( $post_id, $field )['name'], true ) );
					$saved  = ssm_save_field( $post_id, $field, ssm_clean_field_value( $value ) );

					$results[] = array(
						'requested'  => $field,
						'field_name' => $saved['field_name'],
						'acf_key'    => $saved['acf_key'],
						'saved'      => $saved['saved'],
						'before'     => $before,
						'after'      => ssm_preview_value( $saved['stored'] ),
						'note'       => $saved['note'],
					);
				}

				return array(
					'post_id' => $post_id,
					'title'   => get_the_title( $post_id ),
					'fields'  => $results,
				);
			},
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => array(
				'public'       => true,
				'show_in_rest' => true,
				'annotations'  => array(
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => true,
				),
			),
		)
	);
} );

/**
 * Resolve a term from a name, slug or numeric ID. Returns null when empty.
 *
 * Looks in $taxonomy when given, otherwise in every taxonomy registered for
 * $post_type (so a speaker term in speaker_categories is found automatically).
 *
 * @param string|int $value     Term name, slug or ID.
 * @param string     $taxonomy  Optional taxonomy.
 * @param string     $post_type Post type whose taxonomies to search.
 * @return WP_Term|WP_Error|null
 */
function ssm_resolve_category( $value, $taxonomy = '', $post_type = 'post' ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return null;
	}

	$taxonomy   = sanitize_key( (string) $taxonomy );
	$taxonomies = $taxonomy ? array( $taxonomy ) : get_object_taxonomies( $post_type ? $post_type : 'post' );
	if ( $taxonomy && ! taxonomy_exists( $taxonomy ) ) {
		return new WP_Error( 'ssm_taxonomy_not_found', sprintf( 'No taxonomy called "%s".', $taxonomy ) );
	}

	foreach ( $taxonomies as $tax ) {
		$term = ctype_digit( $value ) ? get_term( (int) $value, $tax ) : null;
		if ( ! $term || is_wp_error( $term ) ) {
			$term = get_term_by( 'name', $value, $tax );
		}
		if ( ! $term ) {
			$term = get_term_by( 'slug', sanitize_title( $value ), $tax );
		}
		if ( $term ) {
			return $term;
		}
	}

	return new WP_Error(
		'ssm_category_not_found',
		sprintf( 'No term matching "%s" in: %s.', $value, implode( ', ', $taxonomies ) )
	);
}

/**
 * Build a tax_query for a resolved term (or none).
 *
 * @param WP_Term|null $term Term to filter by.
 * @return array
 */
function ssm_term_tax_query( $term ) {
	if ( ! $term ) {
		return array();
	}
	return array(
		array(
			'taxonomy' => $term->taxonomy,
			'field'    => 'term_id',
			'terms'    => $term->term_id,
		),
	);
}

/**
 * Remove a trailing year such as "-2026" or " – 2026" from a title.
 *
 * @param string $title Post title.
 * @return string
 */
function ssm_strip_year( $title ) {
	$title = html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( '/\s*[-–—]\s*(19|20)\d{2}\s*$/u', '', $title ) );
}

/**
 * Normalise a name or file name for matching: "Jane O'Brien" and "jane-obrien.jpg" both become "jane-obrien".
 *
 * @param string $name Name or file name.
 * @return string
 */
function ssm_normalize_name( $name ) {
	$name = preg_replace( '/\.(jpe?g|png|gif|webp|avif)$/i', '', (string) $name );
	return sanitize_title( remove_accents( $name ) );
}

/**
 * Map normalised image file names and titles to attachment IDs.
 *
 * @return array<string,int>
 */
function ssm_media_name_index() {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
		)
	);

	$index    = array();
	$fallback = array();
	foreach ( $ids as $id ) {
		$file = ssm_normalize_name( wp_basename( (string) get_post_meta( $id, '_wp_attached_file', true ) ) );
		$file = preg_replace( '/-scaled$/', '', $file );

		// Exact file name wins; newest upload wins on ties.
		if ( $file ) {
			$index[ $file ] = $id;
			// "jane-smith-1" (a duplicate upload) also answers for "jane-smith" if nothing else does.
			$fallback[ preg_replace( '/-\d+$/', '', $file ) ] = $id;
		}
		$title = ssm_normalize_name( get_the_title( $id ) );
		if ( $title ) {
			$fallback[ $title ] = $id;
		}
	}

	return $index + $fallback;
}

/**
 * Turn term IDs into readable names.
 *
 * @param int[]  $ids      Term IDs.
 * @param string $taxonomy Taxonomy.
 * @return string[]
 */
function ssm_term_names( $ids, $taxonomy ) {
	$names = array();
	foreach ( $ids as $id ) {
		$term    = get_term( $id, $taxonomy );
		$names[] = ( $term && ! is_wp_error( $term ) ) ? $term->name : (string) $id;
	}
	return $names;
}

/**
 * Tidy a field name without changing it: keeps characters like "&" so q&a_video_embed stays intact.
 *
 * @param string $name Field name, ACF label or ACF key.
 * @return string
 */
function ssm_clean_field_name( $name ) {
	return trim( wp_strip_all_tags( (string) $name ) );
}

/**
 * Clean a field value. Administrators (unfiltered_html) keep any HTML, like a
 * normal custom field box; everyone else keeps safe post HTML plus iframes.
 *
 * @param mixed $value Value.
 * @return string
 */
function ssm_clean_field_value( $value ) {
	$value = (string) $value;
	if ( current_user_can( 'unfiltered_html' ) ) {
		return $value;
	}

	$allowed           = wp_kses_allowed_html( 'post' );
	$allowed['iframe'] = array(
		'src'             => true,
		'width'           => true,
		'height'          => true,
		'title'           => true,
		'frameborder'     => true,
		'allow'           => true,
		'allowfullscreen' => true,
		'loading'         => true,
		'referrerpolicy'  => true,
		'style'           => true,
		'class'           => true,
	);
	return wp_kses( $value, $allowed );
}

/**
 * All top-level ACF fields that apply to a post.
 *
 * @param int $post_id Post ID.
 * @return array[]
 */
function ssm_acf_fields_for_post( $post_id ) {
	if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
		return array();
	}
	$fields = array();
	foreach ( acf_get_field_groups( array( 'post_id' => $post_id, 'post_type' => get_post_type( $post_id ) ) ) as $group ) {
		foreach ( (array) acf_get_fields( $group ) as $field ) {
			$fields[] = $field;
		}
	}
	return $fields;
}

/**
 * Work out which field is meant: exact ACF name, ACF key, ACF label, or a loose
 * match ignoring punctuation (so "q&a_video_embed" finds "q_a_video_embed").
 * Falls back to the name as given for plain custom fields.
 *
 * @param int    $post_id  Post ID.
 * @param string $selector Field name, label or key.
 * @return array{name:string,key:string}
 */
function ssm_resolve_field( $post_id, $selector ) {
	$fields = ssm_acf_fields_for_post( $post_id );
	$loose  = function ( $text ) {
		return preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $text ) );
	};

	foreach ( array( 'name', 'key' ) as $prop ) {
		foreach ( $fields as $field ) {
			if ( $field[ $prop ] === $selector ) {
				return array( 'name' => $field['name'], 'key' => $field['key'] );
			}
		}
	}
	foreach ( $fields as $field ) {
		if ( 0 === strcasecmp( $field['label'], $selector ) ) {
			return array( 'name' => $field['name'], 'key' => $field['key'] );
		}
	}
	foreach ( $fields as $field ) {
		if ( '' !== $loose( $selector ) && ( $loose( $field['name'] ) === $loose( $selector ) || $loose( $field['label'] ) === $loose( $selector ) ) ) {
			return array( 'name' => $field['name'], 'key' => $field['key'] );
		}
	}

	return array( 'name' => $selector, 'key' => '' );
}

/**
 * Save a field (through ACF when it is an ACF field) and read it back.
 *
 * @param int    $post_id  Post ID.
 * @param string $selector Field name, label or key.
 * @param string $value    Cleaned value.
 * @return array{field_name:string,acf_key:string,saved:bool,stored:mixed,note:string}
 */
function ssm_save_field( $post_id, $selector, $value ) {
	$field = ssm_resolve_field( $post_id, $selector );

	if ( $field['key'] && function_exists( 'update_field' ) ) {
		update_field( $field['key'], $value, $post_id );
	} else {
		update_post_meta( $post_id, $field['name'], wp_slash( $value ) );
	}

	$stored = get_post_meta( $post_id, $field['name'], true );
	$note   = '';
	if ( $field['name'] !== $selector ) {
		$note = sprintf( 'Matched "%s" to the field "%s".', $selector, $field['name'] );
	} elseif ( ! $field['key'] ) {
		$note = 'Not an ACF field on this post, saved as a plain custom field.';
	}

	return array(
		'field_name' => $field['name'],
		'acf_key'    => $field['key'],
		'saved'      => (string) $stored === (string) $value,
		'stored'     => $stored,
		'note'       => $note,
	);
}

/**
 * Shorten long values for display.
 *
 * @param mixed $value Value.
 * @return string
 */
function ssm_preview_value( $value ) {
	if ( is_array( $value ) || is_object( $value ) ) {
		$value = wp_json_encode( $value );
	}
	$value = (string) $value;
	return strlen( $value ) > 300 ? substr( $value, 0, 300 ) . '…' : $value;
}
