# Blog post disclaimer, share links, recent posts, and comments off

## Context

Hedemark Law blog posts are articles, not legal advice. Each single post now ends with a disclaimer that staff can edit, and a row of share links. Each single post also shows a "Recent posts" list just before the Previous/Next cards. Comments were open on all 18 posts but never showed, because `template-parts/single.php` has no `comments_template()`. Comments are now closed.

## Changes

### 1. Disclaimer option (`inc/user_fields_panel.php`)
- New option `hlc_post_disclaimer` (`HLC_POST_DISCLAIMER_OPTION`), with the default text from `hlc_default_post_disclaimer()`.
- New "Blog Settings" section in **User Fields** with one textarea. It is saved with `sanitize_textarea_field`. An empty value shows no disclaimer.

### 2. Single post template (`template-parts/single.php`)
Order after the post content:
1. `aside.hp-disclaimer`: the option text, `esc_html()` then `wpautop()`. It is in the template, not a `the_content` filter, so it stays out of feeds, excerpts, and the blog search results.
2. `div.hp-share`: "Share this article" with 4 controls:
   - Facebook: `facebook.com/sharer/sharer.php?u=…`, new tab.
   - X: `x.com/intent/post?url=…&text=…`, new tab.
   - Share: the device share sheet (`navigator.share`). Instagram has no web share URL, so this is the only way to share to Instagram. The button stays hidden where the browser has no `navigator.share` (most desktop browsers).
   - Copy link: copies the permalink and says "Link copied" in an `aria-live` span.
3. "All blog posts" link (no change).
4. `section.hp-recent`: the 3 newest posts, the current post excluded, newest first.
5. Previous/Next cards and the CTA band (no change).

### 3. Styles (`assets/child.css`)
- `.hp-disclaimer`: small italic muted text under a hairline.
- `.hp-share`: 44px round icon buttons, mist hover, `--hp-focus` ring.
- `.hp-recent`: 3-column grid of white cards in the `hp-postnav__card` look. One column below 900px.

### 4. Share script (`assets/ux.js`)
A small IIFE: copy link (Clipboard API, with a `execCommand('copy')` fallback for non-secure origins), and the share sheet button.

### 5. Comments off (database)
- `default_comment_status` and `default_ping_status` set to `closed`.
- All 18 posts updated to `comment_status=closed` and `ping_status=closed`.

## Not done
- Post view counts. WordPress core has no view counter. Jetpack Stats can count views, but it needs a WordPress.com connection.
- Jetpack Sharing buttons. They need the same connection and load third-party scripts.
