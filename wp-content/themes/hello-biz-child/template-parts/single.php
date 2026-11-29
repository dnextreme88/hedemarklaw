<?php
/**
 * Child override: single post layout matching the Hedemark Law brand.
 *
 * Rendered by the parent index.php via get_template_part( 'template-parts/single' ),
 * inside get_header() / get_footer() (which output the branded hp-header / hp-footer).
 *
 * @package HelloBizChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$blog_url = home_url( '/blog/' );

while ( have_posts() ) :
	the_post();
	?>

<main id="content" <?php post_class( 'hp-single' ); ?>>

	<?php // The light blue band holds only the page title. The date and the back link go below it. ?>
	<section class="hp-article hp-dotgrid">
		<div class="hp-article__inner">
			<?php the_title( '<h1 class="hp-article__title">', '</h1>' ); ?>
		</div>
	</section>

	<article class="hp-prose">
		<div class="hp-prose__inner">
			<div class="hp-article__eyebrow" style="padding-top: 40px;">
				<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
			</div>
			<?php the_content(); ?>
			<?php wp_link_pages(); ?>

			<?php
			// In the template, not a the_content filter, so it stays out of feeds and excerpts.
			$disclaimer = trim( (string) get_option( HLC_POST_DISCLAIMER_OPTION, hlc_default_post_disclaimer() ) );
			if ( '' !== $disclaimer ) :
				?>
				<aside class="hp-disclaimer" aria-label="<?php esc_attr_e( 'Disclaimer', 'hello-biz-child' ); ?>">
					<?php echo wpautop( wp_kses_post( $disclaimer ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses before wpautop, the same as the FAQ answers. ?>
				</aside>
			<?php endif; ?>

			<?php
			$share_url   = get_permalink();
			// get_the_title() holds entities such as &#8217;. Decode them so X shows the real characters.
			$share_title = wp_strip_all_tags( html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' ) );
			?>
			<div class="hp-share">
				<span class="hp-share__label"><?php esc_html_e( 'Share this article', 'hello-biz-child' ); ?></span>
				<a class="hp-share__btn" href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $share_url ) ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Share on Facebook (opens in a new tab)', 'hello-biz-child' ); ?>">
					<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14 8.5V6.8c0-.8.2-1.3 1.4-1.3H17V2.2c-.3 0-1.3-.2-2.5-.2-2.5 0-4.2 1.5-4.2 4.3v2.2H7.5V12h2.8v10H14V12h2.8l.4-3.5H14z" /></svg>
				</a>
				<a class="hp-share__btn" href="<?php echo esc_url( 'https://x.com/intent/post?url=' . rawurlencode( $share_url ) . '&text=' . rawurlencode( $share_title ) ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Share on X (opens in a new tab)', 'hello-biz-child' ); ?>">
					<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.2-8.3L2 3h6.4l4.4 5.8L17.8 3zm-1.1 16.2h1.7L7.4 4.7H5.6l11.1 14.5z" /></svg>
				</a>
				<button type="button" class="hp-share__btn" data-hp-share hidden aria-label="<?php esc_attr_e( 'Share with an app, for example Instagram', 'hello-biz-child' ); ?>" data-title="<?php echo esc_attr( $share_title ); ?>" data-url="<?php echo esc_url( $share_url ); ?>">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8" /><path d="m16 6-4-4-4 4" /><path d="M12 2v13" /></svg>
				</button>
				<button type="button" class="hp-share__btn" data-hp-copy="<?php echo esc_url( $share_url ); ?>" aria-label="<?php esc_attr_e( 'Copy link', 'hello-biz-child' ); ?>">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7" /><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7" /></svg>
				</button>
				<span class="hp-share__status" aria-live="polite"></span>
			</div>

			<div>
				<?php // The arrow comes from CSS (::before), so the hover underline covers the text only. ?>
				<a class="hp-article__back" href="<?php echo esc_url( $blog_url ); ?>"><?php esc_html_e( 'All blog posts', 'hello-biz-child' ); ?></a>
			</div>
		</div>
	</article>

	<?php
	$recent_posts = get_posts(
		array(
			'numberposts'         => 3,
			'post__not_in'        => array( get_the_ID() ),
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
		)
	);
	if ( $recent_posts ) :
		?>
	<section class="hp-recent" aria-labelledby="hp-recent-title">
		<div class="hp-recent__inner">
			<h2 id="hp-recent-title" class="hp-recent__title"><?php esc_html_e( 'Recent posts', 'hello-biz-child' ); ?></h2>
			<ul class="hp-recent__list">
				<?php foreach ( $recent_posts as $recent ) : ?>
					<li>
						<a class="hp-recent__card" href="<?php echo esc_url( get_permalink( $recent ) ); ?>">
							<time class="hp-recent__date" datetime="<?php echo esc_attr( get_the_date( 'c', $recent ) ); ?>"><?php echo esc_html( get_the_date( '', $recent ) ); ?></time>
							<span class="hp-recent__name"><?php echo esc_html( get_the_title( $recent ) ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php endif; ?>

	<?php
	$prev_post = get_previous_post(); // Older post.
	$next_post = get_next_post();     // Newer post.
	if ( $prev_post || $next_post ) :
		?>
	<nav class="hp-postnav" aria-label="<?php esc_attr_e( 'Post navigation', 'hello-biz-child' ); ?>">
		<div class="hp-postnav__inner">
			<?php if ( $prev_post instanceof WP_Post ) : ?>
				<a class="hp-postnav__card hp-postnav__card--prev" href="<?php echo esc_url( get_permalink( $prev_post ) ); ?>">
					<span class="hp-postnav__label">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M19 12H5" />
							<path d="m12 19-7-7 7-7" />
						</svg>
						<?php esc_html_e( 'Previous', 'hello-biz-child' ); ?>
					</span>
					<span class="hp-postnav__title"><?php echo esc_html( get_the_title( $prev_post ) ); ?></span>
				</a>
			<?php else : ?>
				<span class="hp-postnav__spacer" aria-hidden="true"></span>
			<?php endif; ?>

			<?php if ( $next_post instanceof WP_Post ) : ?>
				<a class="hp-postnav__card hp-postnav__card--next" href="<?php echo esc_url( get_permalink( $next_post ) ); ?>">
					<span class="hp-postnav__label">
						<?php esc_html_e( 'Next', 'hello-biz-child' ); ?>
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M5 12h14" />
							<path d="m12 5 7 7-7 7" />
						</svg>
					</span>
					<span class="hp-postnav__title"><?php echo esc_html( get_the_title( $next_post ) ); ?></span>
				</a>
			<?php else : ?>
				<span class="hp-postnav__spacer" aria-hidden="true"></span>
			<?php endif; ?>
		</div>
	</nav>
	<?php endif; ?>

	<section class="hp-cta">
		<div class="hp-cta__inner">
			<h2 class="hp-cta__title"><?php esc_html_e( 'Free 20-minute consultation', 'hello-biz-child' ); ?></h2>
			<p class="hp-cta__text"><?php esc_html_e( 'Tell us what\'s going on, and we\'ll tell you plainly what your options are — no pressure, no obligation.', 'hello-biz-child' ); ?></p>
			<div class="hp-cta__actions">
				<a class="hp-cta__btn hp-cta__btn--primary" href="<?php echo esc_url( home_url( '/book/' ) ); ?>">
					<?php esc_html_e( 'Book online', 'hello-biz-child' ); ?>
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M5 12h14" />
						<path d="m12 5 7 7-7 7" />
					</svg>
				</a>
				<a class="hp-cta__btn hp-cta__btn--ghost" href="tel:+14156921503">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.68 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.32 1.85.55 2.81.68A2 2 0 0 1 22 16.92z" />
					</svg>
					415-692-1503
				</a>
			</div>
		</div>
	</section>

</main>

	<?php
endwhile;
