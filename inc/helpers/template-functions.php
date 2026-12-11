<?php
/**
 * Functions which enhance the theme by hooking into WordPress
 *
 * @package Elementify
 */

add_action( 'wp_head', 'elementify_pingback_header' );
add_filter( 'body_class', 'elementify_body_classes' );

if ( ! function_exists( 'elementify_pingback_header' ) ) {
	/**
	 * Add a pingback url auto-discovery header for single posts, pages, or attachments.
	 *
	 * @return void
	 */
	function elementify_pingback_header() {
		if ( is_singular() && pings_open() ) {
			printf( '<link rel="pingback" href="%s">', esc_url( get_bloginfo( 'pingback_url' ) ) );
		}
	}
}

if ( ! function_exists( 'elementify_body_classes' ) ) {
	/**
	 * Adds custom classes to the array of body classes.
	 *
	 * @param array $classes Classes for the body element.
	 * @return array
	 */
	function elementify_body_classes( $classes ) {
		// Adds a class of hfeed to non-singular pages.
		if ( ! is_singular() ) {
			$classes[] = 'hfeed';
		}

		// Adds a class of no-sidebar when there is no sidebar present.
		if ( ! is_active_sidebar( elementify_get_sidebar_id() ) || is_404() ) {
			$classes[] = 'no-sidebar';
		}

		$classes[] = 'ele-button-fill';
		$classes[] = 'ele-link-type-1';

		// Scroll-in animation of post images (main.css "Article Image").
		if ( \Elementify\Inc\Utils::has_image_animation() ) {
			$classes[] = 'ele-image-animation';
		}

		/**
		 * Filters the custom body classes added by the theme.
		 *
		 * Allows child themes/plugins to add, remove, or alter
		 * the classes appended by elementify_body_classes().
		 *
		 * @param array $classes The array of body classes (including WP core ones).
		 */
		$classes = apply_filters( 'elementify_body_classes', $classes );

		return array_unique( $classes );
	}
}

/*
|--------------------------------------------------------------------------
| Header Hooks
|--------------------------------------------------------------------------
|
*/

add_action( 'elementify_head', 'elementify_head_meta', 10 );
add_action( 'elementify_head_bottom', 'elementify_wp_head', 10 );
add_action( 'elementify_body_attributes', 'elementify_body_attributes', 10 );
add_action( 'elementify_body_top', 'elementify_wp_body_open', 10 );
add_action( 'elementify_before_header', 'elementify_skip_link', 10 );

if ( ! function_exists( 'elementify_head_meta' ) ) {

	/**
	 * Add custom data in the head tag on the front end.
	 *
	 * Outputs the charset meta, a responsive viewport meta and an XFN profile
	 * link.
	 *
	 * @return void
	 */
	function elementify_head_meta() {
		?>
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<link rel="profile" href="https://gmpg.org/xfn/11">
		<?php
	}
}

if ( ! function_exists( 'elementify_wp_head' ) ) {

	/**
	 * Prints scripts or data in the head tag on the front end.
	 *
	 * @return void
	 */
	function elementify_wp_head() {
		wp_head();
	}
}

if ( ! function_exists( 'elementify_body_attributes' ) ) {

	/**
	 * Body tag attributes
	 *
	 * Prints the data attributes main.css keys the content layout off: a
	 * context prefix ('single-post', 'single-page' or 'blog'), the sidebar
	 * position ('right', or 'none' when the view's widget area is empty), and
	 * the default form label.
	 *
	 * @return void
	 */
	function elementify_body_attributes() {

		$prefix = 'blog';

		if ( is_singular() ) {
			$prefix = is_single() ? 'single-post' : 'single-page';
		}

		if ( ! $prefix ) {
			return; // No value.
		}
		$sidebar = is_active_sidebar( elementify_get_sidebar_id() ) && ! is_404() ? 'right' : 'none';

		print ' data-prefix="' . esc_attr( $prefix ) . '" data-sidebar="' . esc_attr( $sidebar ) . '" data-form-label="default"';
	}
}

if ( ! function_exists( 'elementify_wp_body_open' ) ) {

	/**
	 * Triggered after the opening body tag.
	 *
	 * Fires core's wp_body_open action, which plugins hook to inject markup
	 * directly after the opening <body> tag.
	 *
	 * @return void
	 */
	function elementify_wp_body_open() {
		wp_body_open();
	}
}

if ( ! function_exists( 'elementify_skip_link' ) ) {

	/**
	 * Skip to content links.
	 *
	 * Prints the visually hidden "Skip to content" link that targets #primary.
	 *
	 * @return void
	 */
	function elementify_skip_link() {
		?>
		<a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e( 'Skip to content', 'elementify' ); ?></a>
		<?php
	}
}

/*
|--------------------------------------------------------------------------
| Header Hooks
|--------------------------------------------------------------------------
|
*/
add_action( 'elementify_header', 'elementify_header', 10 );
add_action( 'elementify_after_header', 'elementify_header_separator', 10 );

if ( ! function_exists( 'elementify_header' ) ) {

	/**
	 * Site main header content.
	 *
	 * Loads template-parts/header/nav.php, which renders the branding and
	 * navigation markup.
	 *
	 * @return void
	 */
	function elementify_header() {

		get_template_part( 'template-parts/header/nav' );
	}
}

if ( ! function_exists( 'elementify_header_separator' ) ) {

	/**
	 * Add header separator div
	 *
	 * @since   1.0.0
	 * @return void
	 */
	function elementify_header_separator() {
		echo '<div class="ele-after-header"></div>';
	}
}

if ( ! function_exists( 'elementify_header_site_overlay' ) ) {

	/**
	 * Add site overlay div after header
	 *
	 * Prints the transition overlay that main.css animates on header change.
	 * Not currently hooked; the add_action() call is commented out above.
	 *
	 * @since   1.0.0
	 * @return void
	 */
	function elementify_header_site_overlay() {
		$overlay_div = [ 'ele-site-overlay' ];

		echo '<div class="' . esc_attr( implode( ' ', $overlay_div ) ) . '"></div>';
	}
}

add_filter( 'get_custom_logo_image_attributes', 'elementify_custom_logo_schema_attributes' );

if ( ! function_exists( 'elementify_custom_logo_schema_attributes' ) ) {

	/**
	 * Mark the custom logo image as the "logo" of the site's Organization item,
	 * which the header's .site-branding wrapper opens.
	 *
	 * @param array $attributes Custom logo image attributes.
	 * @return array
	 */
	function elementify_custom_logo_schema_attributes( $attributes ) {
		return array_merge( (array) $attributes, \Elementify\Inc\Utils::schema_org_attributes( 'logo-image' ) );
	}
}

/*
|--------------------------------------------------------------------------
| Site Content Hooks
|--------------------------------------------------------------------------
|
*/
add_action( 'elementify_before_content', 'elementify_site_content_start', 10 );
add_action( 'elementify_before_content', 'elementify_before_content_hero', 15 );
add_action( 'elementify_after_content', 'elementify_site_content_end', 10 );

if ( ! function_exists( 'elementify_site_content_start' ) ) {

	/**
	 * Site Content Start
	 *
	 * Opens the #content, .ele-container and #primary wrapper divs that
	 * elementify_site_content_end() closes.
	 *
	 * @return void
	 */
	function elementify_site_content_start() {
		echo '<div id="content" class="site-content ele-position-relative ele-position-absolute-after">';
		echo '<div class="ele-container ele-mx-auto">';
		echo '<div id="primary" class="content-area primary ele-position-relative ele-z-10"' . \Elementify\Inc\Utils::microdata_attr( 'content-area' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Utils::schema_org_definitions().
	}
}

if ( ! function_exists( 'elementify_before_content_hero' ) ) {

	/**
	 * Page header.
	 *
	 * Loads template-parts/components/entry-header.php above the content area.
	 *
	 * @return void
	 */
	function elementify_before_content_hero() {
		get_template_part( 'template-parts/components/entry-header' );
	}
}

if ( ! function_exists( 'elementify_archive_title_remove_prefix' ) ) {

	/**
	 * Remove archive title prefixes (Category:, Tag:, Author:, etc.)
	 *
	 * @param string $title The archive title.
	 * @return string The filtered archive title.
	 */
	function elementify_archive_title_remove_prefix( $title ) {
		$prefixes = [
			'/^Category:\s*/i',
			'/^Tag:\s*/i',
			'/^Taxonomy:\s*/i',
			'/^Author:\s*/i',
			'/^Year:\s*/i',
			'/^Month:\s*/i',
			'/^Day:\s*/i',
			'/^Archives:\s*/i',
		];
		$title    = preg_replace( $prefixes, '', $title );
		return trim( wp_strip_all_tags( $title ) );
	}
}
add_filter( 'get_the_archive_title', 'elementify_archive_title_remove_prefix' );

if ( ! function_exists( 'elementify_site_content_end' ) ) {

	/**
	 * Site Content End
	 *
	 * Closes #primary, loads the sidebar, then closes .ele-container and
	 * #content.
	 *
	 * @return void
	 */
	function elementify_site_content_end() {
		echo '</div><!-- #primary -->';
		get_sidebar();
		echo '</div><!-- .ele-container -->';
		echo '</div><!-- #content -->';
	}
}

if ( ! function_exists( 'elementify_set_post_class' ) ) {

	/**
	 * Post class
	 *
	 * Adds the theme's column and text-alignment classes to a post's class
	 * list. Not currently hooked; the add_filter() call is commented out above.
	 *
	 * @param array $classes The post's CSS classes.
	 * @return array The filtered post classes.
	 */
	function elementify_set_post_class( $classes ) {
		$classes[] = 'ele-column'; // Add a custom class to highlight this row in the table.
		$classes[] = 'ele-text-left';
		// Return the array.
		return apply_filters( 'elementify_set_post_class', $classes );
	}
}

/*
|--------------------------------------------------------------------------
| Site Sidebar Hooks
|--------------------------------------------------------------------------
|
*/
add_action( 'elementify_sidebar', 'elementify_sidebar_area', 10 );

if ( ! function_exists( 'elementify_sidebar_area' ) ) {

	/**
	 * Sidebar Area
	 *
	 * Opens the widget area, fires the elementify_sidebar_top and
	 * elementify_sidebar_bottom actions around the sidebar-1 widget area, then
	 * closes it.
	 *
	 * @return void
	 */
	function elementify_sidebar_area() {

		if ( is_404() ) {
			return;
		}

		echo '<aside class="widget-area" data-layout="1" data-title-type="1" data-link-type="1"' . \Elementify\Inc\Utils::microdata_attr( 'sidebar' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Utils::schema_org_definitions().
		echo '<div class="ele-sidebar ele-position-relative">';

		/**
		 * Functions hooked into elementify_sidebar_top action
		 */
		do_action( 'elementify_sidebar_top' );

		dynamic_sidebar( elementify_get_sidebar_id() );

		/**
		 * Functions hooked into elementify_sidebar_bottom action
		 */
		do_action( 'elementify_sidebar_bottom' );

		echo '</div><!-- .ele-sidebar -->';
		echo '</aside><!-- .widget-area -->';
	}
}


/*
|--------------------------------------------------------------------------
| Blog Page Hooks
|--------------------------------------------------------------------------
|
*/
add_action( 'elementify_content_top', 'elementify_posts_wrapper_start', 10 );
add_action( 'elementify_content_bottom', 'elementify_posts_wrapper_end', 10 );
add_action( 'elementify_content_bottom', 'elementify_posts_pagination', 15 );
add_action( 'elementify_loop_entry_content', 'elementify_loop_entry_post_card', 20 );

if ( ! function_exists( 'elementify_posts_wrapper_start' ) ) {

	/**
	 * Posts wrapper Start
	 *
	 * Opens the #main element that holds the loop's entry cards.
	 *
	 * @return void
	 */
	function elementify_posts_wrapper_start() {
		echo '<main id="main" class="site-main ele-posts-wrap ele-d-grid ele-align-items-initial" data-layout="3" data-cards="simple">';
	}
}

if ( ! function_exists( 'elementify_posts_wrapper_end' ) ) {

	/**
	 * Posts wrapper End
	 *
	 * Closes the #main element opened by elementify_posts_wrapper_start().
	 *
	 * @return void
	 */
	function elementify_posts_wrapper_end() {
		echo '</main><!-- #main -->';
	}
}

if ( ! function_exists( 'elementify_posts_pagination' ) ) {

	/**
	 * Posts navigation
	 *
	 * Renders the archive pagination via elementify_pagination().
	 *
	 * @return void
	 */
	function elementify_posts_pagination() {
		elementify_pagination();
	}
}

if ( ! function_exists( 'elementify_loop_entry_thumbnail' ) ) {

	/**
	 * Entry Thumbnail
	 *
	 * Loads template-parts/components/entry-image.php for the loop entry.
	 *
	 * @return void
	 */
	function elementify_loop_entry_thumbnail() {

		get_template_part( 'template-parts/components/entry-image' );
	}
}

if ( ! function_exists( 'elementify_loop_entry_post_card' ) ) {

	/**
	 * Entry Post Card
	 *
	 * Renders a loop entry as a card by walking an ordered list of component
	 * keys and loading the matching template part for each:
	 *
	 *   thumbnail - entry-image.php, printed outside the card content wrapper
	 *   title     - entry-title.php
	 *   metas     - entry-meta.php
	 *   excerpt   - entry-content.php
	 *   more      - entry-read-more.php
	 *   cats      - entry-cats.php
	 *   tags      - entry-tags.php
	 *   div1      - an inline entry divider
	 *   ghost     - an inline spacer element
	 *
	 * The list is hard-coded and a 'ghost' spacer is spliced in before the last
	 * component. Everything after 'thumbnail' is wrapped in a single card
	 * content div.
	 *
	 * @return void
	 */
	function elementify_loop_entry_post_card() {

		$elements = [ 'thumbnail', 'title', 'metas', 'excerpt', 'more' ];

		if ( ! empty( $elements ) ) {

			$last_component = count( $elements ) - 1;

			$inserted = [ 'ghost' ]; // Not necessarily an array; see manual quote.

			array_splice( $elements, $last_component, 0, $inserted ); // Splice in at position n.

			echo '<div class="ele-d-flex ele-flex-column ele-column-content ele-position-relative ele-h-100 ele-w-100">';

			$content_open = false;

			foreach ( $elements as $key => $value ) {

				// Thumbnail.
				if ( 'thumbnail' === $value ) {
					if ( $content_open ) {
						$content_open = false;
						echo '</div>';
					}
					get_template_part( 'template-parts/components/entry-image' );
				} elseif ( ! $content_open ) {
					$content_open = true;
					echo '<div class="ele-card-content ele-d-flex ele-flex-column ele-justify-content-inherit">';
				}
				// Categories.
				if ( 'cats' === $value ) {
					get_template_part( 'template-parts/components/entry-cats' );
				}
				// Title.
				if ( 'title' === $value ) {
					get_template_part( 'template-parts/components/entry-title' );
				}
				// Metas.
				if ( 'metas' === $value ) {
					get_template_part( 'template-parts/components/entry-meta' );
				}
				// Excerpt.
				if ( 'excerpt' === $value ) {
					get_template_part( 'template-parts/components/entry-content' );
				}
				// Read More.
				if ( 'more' === $value ) {
					get_template_part( 'template-parts/components/entry-read-more' );
				}
				// Tags.
				if ( 'tags' === $value ) {
					get_template_part( 'template-parts/components/entry-tags' );
				}
				// Divider.
				if ( 'div1' === $value ) {
					echo '<div class="ele-entry-divider ele-boundless"></div><!-- .ele-entry-divider -->';
				}
				// Ghost.
				if ( 'ghost' === $value ) {
					echo '<div class="ele-ghost"></div><!-- .ele-ghost -->';
				}
			}

			echo '</div><!-- .ele-column-content -->';
		}
	}
}

/*
|--------------------------------------------------------------------------
| Single Post Hooks
|--------------------------------------------------------------------------
|
*/
add_action( 'elementify_loop_post_entry_content', 'elementify_single_post_content', 15 );
add_action( 'elementify_post_after_content', 'elementify_post_after_content_elements', 10 );
if ( ! function_exists( 'elementify_single_post_title_elements' ) ) {

	/**
	 * Post Title
	 *
	 * Loads template-parts/components/entry-header.php for the single post.
	 * Not currently hooked; the add_action() call is commented out above.
	 *
	 * @return void
	 */
	function elementify_single_post_title_elements() {
		get_template_part( 'template-parts/components/entry-header' );
	}
}
if ( ! function_exists( 'elementify_single_post_content' ) ) {

	/**
	 * Post Content
	 *
	 * Loads template-parts/components/entry-content.php, which prints the post
	 * body through the_content().
	 *
	 * @return void
	 */
	function elementify_single_post_content() {
		get_template_part( 'template-parts/components/entry-content' );
	}
}

if ( ! function_exists( 'elementify_post_after_content_elements' ) ) {

	/**
	 * Single post after content
	 *
	 * Prints previous/next post navigation, then loads the comments template
	 * when comments are open or the post already has comments.
	 *
	 * @return void
	 */
	function elementify_post_after_content_elements() {
		echo '<div class="ele-post-navigation-wrap" data-layout="1">';
		the_post_navigation(
			[
				'prev_text' => '<span class="nav-title">%title</span>',
				'next_text' => '<span class="nav-title">%title</span>',
			]
		);
		echo '</div>';

		// If comments are open or we have at least one comment, load up the comment template.
		if ( comments_open() || get_comments_number() ) :
			echo '<div class="ele-comments-wrap" data-module="default">';
			comments_template();
			echo '</div>';
		endif;
	}
}


/*
|--------------------------------------------------------------------------
| Single Page Hooks
|--------------------------------------------------------------------------
|
*/
add_action( 'elementify_page_after_content', 'elementify_page_after_content_elements', 10 );

if ( ! function_exists( 'elementify_page_after_content_elements' ) ) {

	/**
	 * Single page after content
	 *
	 * Loads the comments template when comments are open or the page already
	 * has comments.
	 *
	 * @return void
	 */
	function elementify_page_after_content_elements() {

		// If comments are open or we have at least one comment, load up the comment template.
		if ( comments_open() || get_comments_number() ) :
			comments_template();
		endif;
	}
}


/*
|--------------------------------------------------------------------------
| Search Page Hooks
|--------------------------------------------------------------------------
|
*/

/*
|--------------------------------------------------------------------------
| Comment Hooks
|--------------------------------------------------------------------------
|
*/
add_action( 'elementify_comments', 'elementify_comments_element', 10 );
if ( ! function_exists( 'elementify_comments_element' ) ) {

	/**
	 * Comment section elements.
	 *
	 * Prints the comment count, comment navigation and comment list. The
	 * comment form's position (above or below the list) is read from the
	 * elementify_framework_single_{post,page}_comments_form_position theme
	 * mod, which is a per-breakpoint array; only its 'desktop' value is used
	 * here. With no comments at all, only the form is printed.
	 *
	 * @return void
	 */
	function elementify_comments_element() {

		// You can start editing here -- including this comment!
		if ( have_comments() ) {
			$position = is_single()
				? get_theme_mod( 'elementify_framework_single_post_comments_form_position', [ 'desktop' => 'default' ] )
				: get_theme_mod( 'elementify_framework_single_page_comments_form_position', [ 'desktop' => 'default' ] );
			?>
			<h2 class="comments-title">
				<?php
				$elementify_comment_count = (int) get_comments_number();
				if ( 1 === $elementify_comment_count ) {
					echo esc_html__( 'One Comment', 'elementify' );
				} else {
					/* translators: %s: The count of comments. */
					printf( esc_html__( '%s Comments', 'elementify' ), absint( $elementify_comment_count ) );
				}
				?>
			</h2><!-- .comments-title -->

			<?php
			if ( 'above' === $position['desktop'] ) {
				comment_form();
			}
			?>

			<?php the_comments_navigation(); ?>

			<ol class="comment-list">
				<?php
				wp_list_comments(
					[
						'style'      => 'ol',
						'short_ping' => true,
						'walker'     => new \Elementify\Inc\Walker_Comment(),
					]
				);
				?>
			</ol><!-- .comment-list -->

			<?php
			the_comments_navigation();

			// If comments are closed and there are comments, let's leave a little note, shall we?
			if ( ! comments_open() ) :
				?>
				<p class="no-comments"><?php esc_html_e( 'Comments are closed.', 'elementify' ); ?></p>
				<?php
			endif;

			if ( 'default' === $position['desktop'] ) {
				comment_form();
			}
		} else {
			comment_form();
		}
	}
}

/*
|--------------------------------------------------------------------------
| 404 Page Hooks
|--------------------------------------------------------------------------
|
*/
add_action( 'elementify_404_entry_content', 'elementify_404_conent', 10 );
if ( ! function_exists( 'elementify_404_conent' ) ) {

	/**
	 * 404 page content.
	 *
	 * Prints the error heading, message and the bundled 404 image from
	 * assets/build/images/404.webp.
	 *
	 * @return void
	 */
	function elementify_404_conent() {
		?>
		<div class="page-content ele-d-grid ele-align-items-initial" data-columns="1" data-columns-md="2" data-columns-lg="2">

			<div
				class="ele-column ele-card-content ele-d-flex ele-flex-column ele-justify-content-initial ele-align-items-initial">
				<h6 class="entry-sub-title"><?php esc_html_e( 'Error code: 404', 'elementify' ); ?></h6><!-- .entry-sub-title -->
				<h1 class="entry-title"><?php esc_html_e( 'Oops! That page can&rsquo;t be found.', 'elementify' ); ?></h1><!-- .entry-title -->
				<p><?php esc_html_e( 'This is not the page you are looking for', 'elementify' ); ?>
				</p>
			</div>
			<div class="ele-column ele-featured-image-wrap ele-overflow-hidden">
				<figure class="ele-featured-image ele-position-relative ele-position-absolute-after" data-ratio="4x3">
					<?php // Decorative: the heading above already says what happened. ?>
					<img class="post-thumbnail ele-d-block" alt=""
						src="<?php echo esc_url( get_template_directory_uri() . '/assets/build/images/404.webp' ); ?>">
				</figure><!-- .ele-featured-image -->
			</div>

		</div>

		<?php
	}
}


/*
|--------------------------------------------------------------------------
| Footer Hooks
|--------------------------------------------------------------------------
|
*/
add_action( 'elementify_footer', 'elementify_footer', 10 );
if ( ! function_exists( 'elementify_footer' ) ) {

	/**
	 * Site footer content.
	 *
	 * Loads template-parts/footer/copyright.php.
	 *
	 * @return void
	 */
	function elementify_footer() {
		get_template_part( 'template-parts/footer/copyright' );
	}
}
