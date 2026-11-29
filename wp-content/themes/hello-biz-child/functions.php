<?php
/**
 * Hello Biz Child — Hedemark Law
 *
 * @package HelloBizChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// User Fields admin panel: service rates and FAQs, with the [hlc_service_rates] and [hlc_faqs] shortcodes.
require_once __DIR__ . '/inc/user_fields_panel.php';

// SEO additions on top of Rank Math (areaServed, and the attorney's Person schema).
require_once __DIR__ . '/inc/seo.php';

// Blog search on /blog: the [hlc_blog_search] shortcode and its results list.
require_once __DIR__ . '/inc/blog_search.php';

/**
 * Is the current request the /book/ page or a service subpage under it?
 *
 * The Initial Intake form sits on the page with slug `book`. The Stage 1 forms sit on its
 * /book/{service} children. Both need the Calendly assets and the confirmation flow. The
 * page IDs live in the SQLite database and are not portable, so this checks the slug of
 * the page itself and of its ancestors, not the IDs.
 *
 * @return bool True on /book/ or a /book/{service} subpage.
 */
function hlc_is_booking_page() {
	if ( ! is_page() ) {
		return false;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	if ( 'book' === $post->post_name ) {
		return true;
	}
	foreach ( get_post_ancestors( $post ) as $ancestor_id ) {
		if ( 'book' === get_post_field( 'post_name', $ancestor_id ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Justin's Calendly scheduling URL for a booking form submission.
 *
 * Form 8 (Initial Intake) always gets the "phone and Zoom" event. On that event, the
 * invitee selects a phone call or a Zoom meeting in Calendly, so form 8 does not ask.
 *
 * The Stage 1 forms (5, 6, 7) ask "What kind of consultation would you like?" (Admin
 * Label `consultation_type`). There is one Calendly event for each answer. "Zoom
 * Meeting" gets the Zoom event. Any other answer, "Phone Call" included, gets the
 * Phone event.
 *
 * Change the links here, or through the `hlc_calendly_url` filter.
 *
 * @param string $consultation_type The submitted answer: "Phone Call" or "Zoom Meeting".
 * @param int    $form_id           The submitted form id.
 * @return string The Calendly scheduling URL.
 */
function hlc_calendly_url( $consultation_type = '', $form_id = 0 ) {
	if ( 8 === (int) $form_id ) {
		$url = 'https://calendly.com/justin-hedemarklaw/schedule-a-free-consultation-phone-and-zoom';
	} elseif ( 'Zoom Meeting' === $consultation_type ) {
		$url = 'https://calendly.com/justin-hedemarklaw/wordpress-integration-book-consultation-zoom';
	} else {
		$url = 'https://calendly.com/justin-hedemarklaw/wordpress-integration-book-consultation-phone';
	}
	return apply_filters( 'hlc_calendly_url', $url, $consultation_type, (int) $form_id );
}

/**
 * Enqueue brand fonts and the child theme stylesheet.
 */
add_action( 'wp_enqueue_scripts', function () {
	// Brand fonts (also loaded by Elementor, but header/footer are theme-rendered).
	wp_enqueue_style(
		'hedemark-fonts',
		'https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300;0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,400;1,9..144,500&family=Inter:wght@400;500;600;700&display=swap',
		array(),
		null
	);

	// Child styles (header, footer, and Elementor helper classes).
	wp_enqueue_style(
		'hello-biz-child',
		get_stylesheet_directory_uri() . '/assets/child.css',
		array(),
		// File time, not the theme version, so each edit busts browser and host caches.
		filemtime( get_stylesheet_directory() . '/assets/child.css' )
	);

	// Interface behaviour: menus, states, loading feedback (see the file header).
	wp_enqueue_script(
		'hello-biz-child-ux',
		get_stylesheet_directory_uri() . '/assets/ux.js',
		array(),
		filemtime( get_stylesheet_directory() . '/assets/ux.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	// Calendly inline embed assets, only on the /book/ page and its service subpages.
	if ( hlc_is_booking_page() ) {
		wp_enqueue_style(
			'calendly-widget',
			'https://assets.calendly.com/assets/external/widget.css',
			array(),
			null
		);
		wp_enqueue_script(
			'calendly-widget',
			'https://assets.calendly.com/assets/external/widget.js',
			array(),
			null,
			true
		);
	}
}, 20 );

/**
 * Reject a "target completion date" earlier than today.
 *
 * Gravity Forms does not validate a date against the current date on its own. The
 * Stage 1 intake forms (Estate Planning id 7, Trust Administration id 5) ask for a
 * target completion date, which must be today or later.
 *
 * @param array    $result The validation result (is_valid, message).
 * @param mixed    $value  The submitted field value.
 * @param array    $form   The current form.
 * @param GF_Field $field  The current field.
 * @return array The validation result.
 */
add_filter( 'gform_field_validation', function ( $result, $value, $form, $field ) {
	if ( 'date' !== $field->type ) {
		return $result;
	}
	if ( false === stripos( (string) $field->label, 'target completion date' ) ) {
		return $result;
	}
	$raw = is_array( $value ) ? implode( '/', array_filter( $value ) ) : (string) $value;
	if ( '' === trim( $raw ) ) {
		return $result; // Empty values are handled by the required check.
	}
	$ts = strtotime( $raw );
	if ( false !== $ts && $ts < strtotime( 'today' ) ) {
		$result['is_valid'] = false;
		$result['message']  = 'Please choose a date that is today or later.';
	}
	return $result;
}, 10, 4 );

/**
 * Make past dates non-selectable on the intake date fields (forms 5 and 7).
 *
 * This Gravity Forms build ships the new accessible date picker (not jQuery UI), so the
 * old `gform_datepicker_options_pre_config` minDate filter has no effect. Instead, swap
 * the text date field for a native HTML5 date input with `min` set to today — the browser
 * then blocks earlier dates. The native input stays a UI proxy; it writes the chosen date
 * back into the original Gravity Forms input in `mm/dd/yyyy` format, so the stored value
 * and Gravity Forms' own validation are unchanged. The server-side check above is still
 * the authoritative guard.
 */
add_action( 'wp_footer', function () {
	if ( ! class_exists( 'GFForms' ) ) {
		return;
	}
	?>
	<script>
		( function () {
			function pad( n ) { return ( n < 10 ? '0' : '' ) + n; }
			function todayIso() {
				var d = new Date();
				return d.getFullYear() + '-' + pad( d.getMonth() + 1 ) + '-' + pad( d.getDate() );
			}
			function setNative( el, value ) {
				var setter = Object.getOwnPropertyDescriptor( window.HTMLInputElement.prototype, 'value' ).set;
				setter.call( el, value );
				el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				el.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
			function enhance( root ) {
				var forms = ( root || document ).querySelectorAll( 'form[id="gform_5"], form[id="gform_7"]' );
				forms.forEach( function ( form ) {
					form.querySelectorAll( 'input.gform-datepicker' ).forEach( function ( orig ) {
						if ( orig.dataset.nativeDone ) { return; }
						orig.dataset.nativeDone = '1';
						var native = document.createElement( 'input' );
						native.type = 'date';
						native.min = todayIso();
						native.className = 'gfield_date_native ' + orig.className.replace( /gform-datepicker|datepicker[^ ]*|mdy/g, '' ).trim();
						native.setAttribute( 'aria-label', orig.getAttribute( 'aria-label' ) || 'Date' );
						if ( orig.getAttribute( 'aria-required' ) ) { native.setAttribute( 'aria-required', orig.getAttribute( 'aria-required' ) ); }
						// Carry an existing mm/dd/yyyy value across (e.g. after a validation reload).
						if ( orig.value ) {
							var p = orig.value.split( '/' );
							if ( 3 === p.length ) { native.value = p[2] + '-' + p[0] + '-' + p[1]; }
						}
						orig.style.display = 'none';
						var toggle = document.getElementById( 'datepicker_toggle_' + orig.id );
						if ( toggle ) { toggle.style.display = 'none'; }
						orig.parentNode.insertBefore( native, orig );
						native.addEventListener( 'change', function () {
							if ( ! native.value ) { setNative( orig, '' ); return; }
							var q = native.value.split( '-' ); // yyyy-mm-dd
							setNative( orig, q[1] + '/' + q[2] + '/' + q[0] );
						} );
					} );
				} );
			}
			if ( window.jQuery ) {
				jQuery( document ).on( 'gform_post_render', function () { enhance( document ); } );
			}
			if ( document.readyState !== 'loading' ) { enhance( document ); }
			else { document.addEventListener( 'DOMContentLoaded', function () { enhance( document ); } ); }
		} )();
	</script>
	<?php
}, 99 );

/**
 * Replace a booking form's confirmation with the Calendly calendar.
 *
 * After a booking form submits (Initial Intake 8, Estate Planning 7, Probate 6, Trust
 * Administration 5), show the Calendly inline calendar in place of the form. Form 8 always
 * opens the "phone and Zoom" event. On the Stage 1 forms, the answer to "What kind of
 * consultation would you like?" picks the Zoom or the Phone event (see
 * hlc_calendly_url()). The visitor's name and email pass to Calendly as query parameters,
 * so Calendly prefills them.
 *
 * Return a string. A string forces a text confirmation, so it replaces any redirect or
 * default text stored in the form settings.
 *
 * @param string|array $confirmation The current confirmation.
 * @param array        $form         The current form.
 * @param array        $entry        The submitted entry.
 * @param bool         $ajax         True when the form submits by AJAX.
 * @return string|array The confirmation.
 */
add_filter( 'gform_confirmation', function ( $confirmation, $form, $entry, $ajax ) {
	$booking_forms = array( 5, 6, 7, 8 );
	if ( ! in_array( (int) rgar( $form, 'id' ), $booking_forms, true ) ) {
		return $confirmation;
	}

	// Read the visitor's name and email by field type, and the consultation type by its
	// Admin Label, not by a hardcoded field id. The ids differ from form to form.
	$name              = '';
	$email             = '';
	$consultation_type = '';
	foreach ( $form['fields'] as $field ) {
		if ( 'consultation_type' === $field->adminLabel ) {
			$consultation_type = trim( (string) rgar( $entry, (string) $field->id ) );
		}
		if ( 'name' === $field->type && '' === $name ) {
			$first = trim( (string) rgar( $entry, $field->id . '.3' ) );
			$last  = trim( (string) rgar( $entry, $field->id . '.6' ) );
			$name  = trim( $first . ' ' . $last );
		}
		if ( 'email' === $field->type && '' === $email ) {
			$email = trim( (string) rgar( $entry, (string) $field->id ) );
		}
	}

	// Calendly reads `name` and `email` query parameters and prefills the booking form.
	$url = add_query_arg(
		array_filter(
			array(
				'name'  => $name,
				'email' => $email,
			)
		),
		hlc_calendly_url( $consultation_type, (int) rgar( $form, 'id' ) )
	);

	// Success message, shown in the popup modal beside the green check (see the footer
	// script). Carried as a data attribute so the copy stays here, server-side.
	$message = 'Thank you! Now book a date and time with Justin.';

	$html  = '<div class="hlc-booking-confirm">';
	$html .= '<div class="calendly-inline-widget" data-hlc-calendly="1" data-hlc-message="' . esc_attr( $message ) . '" data-url="' . esc_url( $url ) . '" style="min-width:320px;height:700px;"></div>';
	$html .= '</div>';

	return $html;
}, 10, 4 );

/**
 * Start the Calendly widget when its container enters the page.
 *
 * With AJAX on, Gravity Forms injects the confirmation after page load. Calendly's
 * widget.js auto-starts a container only at its own load time, so an injected container
 * needs a manual start. This build of Gravity Forms does not fire a usable JavaScript
 * event on the AJAX confirmation, so do not depend on one. Watch the DOM with a
 * MutationObserver instead, and start each `.calendly-inline-widget[data-hlc-calendly]`
 * container as soon as it appears.
 *
 * On the no-JavaScript path, Gravity Forms renders the confirmation as a full page and
 * widget.js auto-starts the container from its `data-url`. The `iframe` guard below then
 * skips it, so the widget never starts twice.
 */
add_action( 'wp_footer', function () {
	if ( ! hlc_is_booking_page() ) {
		return;
	}
	?>
	<script>
		( function () {
			// Success popup: green animated check + message. It covers the page, closes
			// on any click, on Escape, or on its own after 5 seconds. The calendar sits
			// behind it and is revealed when it closes.
			function showModal( message ) {
				if ( document.querySelector( '.hlc-modal-overlay' ) ) { return; }
				var overlay = document.createElement( 'div' );
				overlay.className = 'hlc-modal-overlay';
				overlay.setAttribute( 'role', 'dialog' );
				overlay.setAttribute( 'aria-modal', 'true' );
				overlay.innerHTML =
					'<div class="hlc-modal">' +
						'<button type="button" class="hlc-modal__close" aria-label="Close">&times;</button>' +
						'<span class="hlc-modal__check" aria-hidden="true">' +
							'<svg viewBox="0 0 52 52">' +
								'<circle class="hlc-modal__check-circle" cx="26" cy="26" r="24"/>' +
								'<path class="hlc-modal__check-mark" d="M14 27 l8 8 l16 -18"/>' +
							'</svg>' +
						'</span>' +
						'<p class="hlc-modal__text"></p>' +
					'</div>';
				overlay.querySelector( '.hlc-modal__text' ).textContent = message;
				document.body.appendChild( overlay );
				// Force a reflow, then reveal, so the fade-in transition plays.
				// requestAnimationFrame is throttled when the tab is not visible, so do
				// not depend on it here.
				void overlay.offsetWidth;
				overlay.classList.add( 'is-visible' );

				var timer = window.setTimeout( close, 5000 );
				function close() {
					window.clearTimeout( timer );
					document.removeEventListener( 'keydown', onKey );
					overlay.classList.remove( 'is-visible' );
					window.setTimeout( function () {
						if ( overlay.parentNode ) { overlay.parentNode.removeChild( overlay ); }
					}, 250 );
				}
				function onKey( e ) { if ( 'Escape' === e.key ) { close(); } }
				// A click anywhere (overlay, card, or close button) closes it.
				overlay.addEventListener( 'click', close );
				document.addEventListener( 'keydown', onKey );
				var btn = overlay.querySelector( '.hlc-modal__close' );
				if ( btn ) { btn.focus(); }
			}

			function startOne( el ) {
				if ( el.dataset.hlcStarted ) { return; }
				el.dataset.hlcStarted = '1';
				if ( el.dataset.hlcMessage ) { showModal( el.dataset.hlcMessage ); }
				// widget.js may already have started this one (non-AJAX path).
				if ( el.querySelector( 'iframe' ) ) { return; }
				if ( ! el.dataset.url ) { return; }
				window.Calendly.initInlineWidget( { url: el.dataset.url, parentElement: el } );
			}
			function scan() {
				var pending = document.querySelectorAll(
					'.calendly-inline-widget[data-hlc-calendly]:not([data-hlc-started])'
				);
				if ( ! pending.length ) { return; }
				// widget.js may not be ready yet; retry shortly.
				if ( ! window.Calendly ) { window.setTimeout( scan, 200 ); return; }
				pending.forEach( startOne );
			}
			// Watch for the confirmation being injected (AJAX path).
			new MutationObserver( scan ).observe( document.documentElement, {
				childList: true,
				subtree: true
			} );
			// Full-page path (no AJAX, or a container already in the initial HTML).
			if ( 'loading' !== document.readyState ) { scan(); }
			else { document.addEventListener( 'DOMContentLoaded', scan ); }
		} )();
	</script>
	<?php
}, 99 );

/*
 * Skip link target on Elementor pages.
 *
 * The header "Skip to content" link points to #content. The Elementor
 * "Header & Footer" page template prints no element with that id, so the link
 * did nothing on those pages. Wrap the Elementor content in a <main> landmark
 * with id="content". tabindex="-1" lets the skip link move keyboard focus there.
 */
add_action( 'elementor/page_templates/header-footer/before_content', function () {
	echo '<main id="content" class="hp-main" tabindex="-1">';
} );
add_action( 'elementor/page_templates/header-footer/after_content', function () {
	echo '</main>';
} );

// The child header prints its own styled skip link; turn off the parent's duplicate.
add_filter( 'hello-plus-theme/enable_skip_link', '__return_false' );
