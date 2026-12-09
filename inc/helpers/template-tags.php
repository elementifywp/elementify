<?php
/**
 * Custom template tags for the theme.
 *
 * @package Elementify
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'elementify_get_the_post_thumbnail' ) ) {

	/**
	 * Gets the post thumbnail.
	 * Should be called in the WordPress Loop.
	 *
	 * No `loading` attribute is forced: WordPress decides, leaving the first
	 * images of the main loop (likely above the fold, often the page's
	 * largest paint) eager with `fetchpriority="high"` on the first, and lazy
	 * loading the rest. Pass `loading` in $additional_attributes to override.
	 *
	 * @param int|null $post_id               Post ID.
	 * @param string   $size                  The registered image size.
	 * @param array    $additional_attributes Additional attributes.
	 *
	 * @return string
	 */
	function elementify_get_the_post_thumbnail( $post_id, $size = 'medium', $additional_attributes = [] ) {
		$custom_thumbnail = '';

		if ( null === $post_id ) {
			$post_id = get_the_ID();
		}

		if ( has_post_thumbnail( $post_id ) ) {
			$custom_thumbnail = wp_get_attachment_image(
				get_post_thumbnail_id( $post_id ),
				$size,
				false,
				$additional_attributes
			);
		}

		return $custom_thumbnail;
	}
}

if ( ! function_exists( 'elementify_the_post_thumbnail' ) ) {

	/**
	 * Renders the post thumbnail (see elementify_get_the_post_thumbnail()).
	 *
	 * @param int    $post_id               Post ID.
	 * @param string $size                  The registered image size.
	 * @param array  $additional_attributes Additional attributes.
	 * @return void
	 */
	function elementify_the_post_thumbnail( $post_id, $size = 'medium', $additional_attributes = [] ) {
		echo elementify_get_the_post_thumbnail( $post_id, $size, $additional_attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Image markup from core's get_the_post_thumbnail().
	}
}

if ( ! function_exists( 'elementify_posted_on' ) ) {

	/**
	 * Prints HTML with meta information for the current post-date/time.
	 *
	 * @return void
	 */
	function elementify_posted_on() {
		$year                        = get_the_date( 'Y' );
		$month                       = get_the_date( 'n' );
		$day                         = get_the_date( 'j' );
		$post_date_archive_permalink = get_day_link( $year, $month, $day );

		$time_string = '<time class="entry-date published updated" datetime="%1$s">%2$s</time>';

		// Post is modified (when the published time differs from the modified time).
		if ( get_the_time( 'U' ) !== get_the_modified_time( 'U' ) ) {
			$time_string = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated" datetime="%3$s">%4$s</time>';
		}

		$time_string = sprintf(
			$time_string,
			esc_attr( get_the_date( DATE_W3C ) ),
			esc_attr( get_the_date() ),
			esc_attr( get_the_modified_date( DATE_W3C ) ),
			esc_attr( get_the_modified_date() )
		);

		$posted_on = sprintf(
			/* translators: %s: Post date. */
			esc_html_x( 'Posted on %s', 'post date', 'elementify' ),
			'<a href="' . esc_url( $post_date_archive_permalink ) . '" rel="bookmark">' . $time_string . '</a>'
		);

		echo '<span class="posted-on text-secondary">' . $posted_on . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
	}
}

if ( ! function_exists( 'elementify_posted_by' ) ) {

	/**
	 * Prints HTML with meta information for the current author.
	 *
	 * @return void
	 */
	function elementify_posted_by() {
		$byline = sprintf(
			/* translators: %s: Post author. */
			esc_html_x( ' by %s', 'post author', 'elementify' ),
			'<span class="author vcard"><a href="' . esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ) . '">' . esc_html( get_the_author() ) . '</a></span>'
		);

		echo '<span class="byline text-secondary">' . $byline . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
	}
}

if ( ! function_exists( 'elementify_the_excerpt' ) ) {

	/**
	 * Output a trimmed excerpt for the current post.
	 *
	 * Prints a manually entered excerpt when one exists. Otherwise builds an
	 * excerpt from the post content and truncates it to at most
	 * $trim_character_count characters, cutting on the nearest word boundary so
	 * words are never split. The tail (optionally a "read more" link) is appended
	 * only when the text is actually shortened.
	 *
	 * Requires the mbstring extension for correct multibyte handling.
	 *
	 * @param int    $trim_character_count Maximum characters. Less than 1 falls back to the_excerpt().
	 * @param string $tail                 Appended after truncation (e.g. '…').
	 * @param bool   $link                 Whether to wrap $tail in a link to the post.
	 *
	 * @return void
	 */
	function elementify_the_excerpt( $trim_character_count = 0, $tail = '...', $link = false ) {
		$post = get_post();

		if ( ! $post ) {
			return;
		}

		$trim_character_count = (int) $trim_character_count;

		// Respect a manually entered excerpt, and the "no trimming" case.
		if ( has_excerpt( $post ) || $trim_character_count < 1 ) {
			the_excerpt();
			return;
		}

		// Reduce the content to its text-bearing blocks before rendering, as
		// core's wp_trim_excerpt() does. Rendering the full post_content would
		// run Query Loops, embeds, galleries etc. for every card in a listing,
		// only to strip their markup below.
		$text = strip_shortcodes( $post->post_content );
		$text = excerpt_remove_blocks( $text );
		if ( function_exists( 'excerpt_remove_footnotes' ) ) {
			$text = excerpt_remove_footnotes( $text );
		}

		// excerpt_remove_blocks() already rendered the blocks it kept, and the
		// image attributes added by wp_filter_content_tags() are stripped below.
		$filter_block_removed = remove_filter( 'the_content', 'do_blocks', 9 );
		$filter_image_removed = remove_filter( 'the_content', 'wp_filter_content_tags', 12 );

		$text = apply_filters( 'the_content', $text ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.

		if ( $filter_block_removed ) {
			add_filter( 'the_content', 'do_blocks', 9 );
		}
		if ( $filter_image_removed ) {
			add_filter( 'the_content', 'wp_filter_content_tags', 12 );
		}

		$text = str_replace( ']]>', ']]&gt;', $text );
		$text = wp_strip_all_tags( $text, true ); // Strips tags + <script>/<style>, breaks to spaces.
		$text = trim( preg_replace( '/\s+/', ' ', $text ) );

		if ( '' === $text ) {
			return;
		}

		// Only truncate — and only append the tail — when the text exceeds the limit.
		$more = '';

		if ( mb_strlen( $text ) > $trim_character_count ) {
			$text = mb_substr( $text, 0, $trim_character_count );

			// Step back to the last whole word, but keep the hard cut when there
			// are no spaces (single long word, or a language without word spaces).
			$last_space = mb_strrpos( $text, ' ' );
			if ( $last_space > 0 ) {
				$text = mb_substr( $text, 0, $last_space );
			}

			$text = rtrim( $text );

			$more = $link
				? sprintf(
					' <a class="ele-link" href="%1$s">%2$s</a>',
					esc_url( get_the_permalink( $post ) ),
					esc_html( $tail )
				)
				: esc_html( $tail );
		}

		echo wpautop( esc_html( $text ) . $more ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Text and tail escaped here, the link when built; wpautop() only adds <p>.
	}
}

if ( ! function_exists( 'elementify_excerpt_more' ) ) {

	/**
	 * Filter the "read more" excerpt string link to the post.
	 *
	 * @param string $more "Read more" excerpt string.
	 *
	 * @return string (Maybe) modified "read more" excerpt string.
	 */
	function elementify_excerpt_more( $more = '' ) {
		$more = sprintf(
			'<div class="ele-read-more-wrap"><a class="ele-read-more ele-button" href="%1$s">%2$s</a></div><!-- .ele-read-more-wrap -->',
			get_permalink( get_the_ID() ),
			__( 'Read more', 'elementify' )
		);

		return apply_filters( 'elementify_excerpt_more', $more );
	}
}

if ( ! function_exists( 'elementify_the_post_pagination' ) ) {

	/**
	 * Display Post pagination with prev next, first last, to, from
	 *
	 * Prints a "Showing X - Y Of Z" summary and First/Last links only when the
	 * corresponding URL is non-empty; the core paginate_links() output is
	 * always printed. Set $is_query_param_structure to false for pretty
	 * permalinks, which changes both the base and the URL format.
	 *
	 * @param int      $current_page_no Current page number.
	 * @param int      $posts_per_page Posts per page.
	 * @param WP_Query $article_query The query object.
	 * @param string   $first_page_url First page URL.
	 * @param string   $last_page_url Last page URL.
	 * @param bool     $is_query_param_structure Whether to use query parameter structure.
	 * @return void
	 */
	function elementify_the_post_pagination(
		$current_page_no,
		$posts_per_page,
		$article_query,
		$first_page_url,
		$last_page_url,
		bool $is_query_param_structure = true
	) {
		$prev_posts  = ( $current_page_no - 1 ) * $posts_per_page;
		$from        = 1 + $prev_posts;
		$to          = count( $article_query->posts ) + $prev_posts;
		$of          = $article_query->found_posts;
		$total_pages = $article_query->max_num_pages;

		$base   = ! empty( $is_query_param_structure ) ? add_query_arg( 'page', '%#%' ) : get_pagenum_link( 1 ) . '%_%';
		$format = ! empty( $is_query_param_structure ) ? '?page=%#%' : 'page/%#%';

		?>
		<div class="mt-0 md:mt-10 mb-10 lg:my-5 flex items-center justify-end posts-navigation">
			<?php
			if ( 1 < $total_pages && ! empty( $first_page_url ) ) {
				printf(
					'<span class="mr-2">Showing %1$s - %2$s Of %3$s</span>',
					absint( $from ),
					absint( $to ),
					absint( $of )
				);
			}

			// First page.
			if ( 1 !== $current_page_no && ! empty( $first_page_url ) ) {
				printf( '<a class="first-pagination-link btn border border-secondary mr-2" href="%1$s" title="first-pagination-link">%2$s</a>', esc_url( $first_page_url ), esc_html__( 'First', 'elementify' ) );
			}

			echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links() returns safe HTML.
				[
					'base'      => $base,
					'format'    => $format,
					'current'   => $current_page_no,
					'total'     => $total_pages,
					'prev_text' => __( 'Prev', 'elementify' ),
					'next_text' => __( 'Next', 'elementify' ),
				]
			);

			// Last page.
			if ( $current_page_no < $total_pages && ! empty( $last_page_url ) ) {
				printf( '<a class="last-pagination-link btn border border-secondary ml-2" href="%1$s" title="last-pagination-link">%2$s</a>', esc_url( $last_page_url ), esc_html__( 'Last', 'elementify' ) );
			}
			?>
		</div>
		<?php
	}
}

if ( ! function_exists( 'elementify_is_uploaded_via_wp_admin' ) ) {

	/**
	 * Checks to see if the specified user id has a uploaded the image via wp_admin.
	 *
	 * @param string $gravatar_url The gravatar URL.
	 * @return bool True when the URL has no query string, which means the avatar
	 *              is a locally uploaded file rather than a Gravatar request.
	 */
	function elementify_is_uploaded_via_wp_admin( $gravatar_url ) {
		$parsed_url = wp_parse_url( $gravatar_url );
		$query_args = ! empty( $parsed_url['query'] ) ? $parsed_url['query'] : '';
		// If query args is empty means, user has uploaded gravatar.
		return empty( $query_args );
	}
}

if ( ! function_exists( 'elementify_has_gravatar' ) ) {

	/**
	 * If the gravatar is uploaded returns true.
	 *
	 * There are two things we need to check, If user has uploaded the gravatar:
	 * 1. from WP Dashboard, or
	 * 2. or gravatar site.
	 *
	 * If any of the above condition is true, user has valid gravatar,
	 * and the function will return true.
	 *
	 * 1. For Scenario 1: Upload from WP Dashboard:
	 * We check if the query args is present or not.
	 *
	 * 2. For Scenario 2: Upload on Gravatar site:
	 * When constructing the URL, use the parameter d=404.
	 * This will cause Gravatar to return a 404 error rather than an image if the user hasn't set a picture.
	 *
	 * The second path makes a remote request via wp_remote_head(), so its
	 * answer is cached per address for a day (an hour after a failed
	 * request): listings would otherwise make one request per card.
	 *
	 * @param string $user_email User email.
	 * @return bool Whether the avatar exists.
	 */
	function elementify_has_gravatar( $user_email ) {
		$gravatar_url = get_avatar_url( $user_email );

		if ( ! $gravatar_url ) {
			return false;
		}

		if ( elementify_is_uploaded_via_wp_admin( $gravatar_url ) ) {
			return true;
		}

		$cache_key = 'elementify_gravatar_' . md5( strtolower( trim( (string) $user_email ) ) );
		$cached    = get_transient( $cache_key );

		if ( 'yes' === $cached || 'no' === $cached ) {
			return 'yes' === $cached;
		}

		// Make a request to the Gravatar URL and inspect the response status.
		$response = wp_remote_head( add_query_arg( 'd', '404', $gravatar_url ), [ 'timeout' => 3 ] );

		if ( is_wp_error( $response ) ) {
			set_transient( $cache_key, 'no', HOUR_IN_SECONDS );
			return false;
		}

		// A 200 status means the user has uploaded the avatar on the Gravatar site.
		$has_avatar = 200 === wp_remote_retrieve_response_code( $response );

		set_transient( $cache_key, $has_avatar ? 'yes' : 'no', DAY_IN_SECONDS );

		return $has_avatar;
	}
}

if ( ! function_exists( 'elementify_entry_footer' ) ) :

	/**
	 * Prints HTML with meta information for the categories, tags and comments.
	 *
	 * Only runs on single posts. Prints category and tag links for the 'post'
	 * post type, then the edit link. Returns early on any other view.
	 *
	 * @return void
	 */
	function elementify_entry_footer() {
		if ( ! is_single() ) {
			return;
		}

		// Hide category and tag text for pages.
		if ( 'post' === get_post_type() ) {
			/* translators: used between list items, there is a space after the comma */
			$categories_list = get_the_category_list( esc_html__( ', ', 'elementify' ) );
			if ( $categories_list ) {
				/* translators: 1: list of categories. */
				printf( '<span class="cat-links">' . esc_html__( 'Posted in %1$s', 'elementify' ) . '</span>', $categories_list ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Term links escaped by core's get_the_category_list().
			}

			/* translators: used between list items, there is a space after the comma */
			$tags_list = get_the_tag_list( '', esc_html_x( ', ', 'list item separator', 'elementify' ) );
			if ( $tags_list ) {
				/* translators: 1: list of tags. */
				printf( '<span class="tags-links">' . esc_html__( 'Tagged %1$s', 'elementify' ) . '</span>', $tags_list ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Term links escaped by core's get_the_tag_list().
			}
		}

		edit_post_link(
			sprintf(
				wp_kses(
					/* translators: %s: Name of current post. Only visible to screen readers */
					__( 'Edit <span class="screen-reader-text">%s</span>', 'elementify' ),
					[
						'span' => [
							'class' => [],
						],
					]
				),
				wp_kses_post( get_the_title() )
			),
			'<span class="edit-link">',
			'</span>'
		);
	}
endif;

if ( ! function_exists( 'elementify_post_thumbnail' ) ) :
	/**
	 * Displays an optional post thumbnail.
	 *
	 * Wraps the post thumbnail in an anchor element on index views, or a div
	 * element when on single views. Returns early for password-protected posts,
	 * attachments, and posts without a featured image.
	 *
	 * @return void
	 */
	function elementify_post_thumbnail() {
		if ( post_password_required() || is_attachment() || ! has_post_thumbnail() ) {
			return;
		}

		if ( is_singular() ) :
			?>

			<div class="post-thumbnail">
				<?php the_post_thumbnail(); ?>
			</div><!-- .post-thumbnail -->

		<?php else : ?>

			<a class="post-thumbnail" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
				<?php
				the_post_thumbnail(
					'post-thumbnail',
					[
						'alt' => the_title_attribute(
							[
								'echo' => false,
							]
						),
					]
				);
				?>
			</a>

			<?php
		endif; // End is_singular().
	}
endif;
