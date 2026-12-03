<?php
/**
 * @license GPL-2.0-or-later
 */

/**
 * Plugin Name: AC Print + Email
 * Plugin URI:  https://absolutewebdev.com/
 * Description: Adds a clean Print link and a Craigslist-style Email dropdown (webmail + mailto + copy link) for posts/pages + archives. No tracking, no external services.
 * Version:     1.3.2
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author:      James Richardson
 * License:     GPLv2 or later
 * Text Domain: ac-print-email
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


if ( ! class_exists( 'ACPE_Print_Email_Plugin' ) ) {
	
	class ACPE_Print_Email_Plugin {
		
		private $rendering_document = false;
		// SVG's for mail client companies
		private $svg_cache = [];
		private $provider_icons = ['gmail','yahoo','outlook','aol','mailto','copy'];
	
	
	  /* ==========================================================
		 0) Constants / Utilities
		 ========================================================== */
	  const OPT_GROUP = 'acpe';      // settings_fields('acpe')
	  const MENU_SLUG = 'acpe';      // options page slug
	  // Keep asset revisions in the URL path for sites that strip query strings.
	  private const TOOLBAR_ASSET_DIR = 'assets/toolbar-v2/';
	  private const TOOLBAR_STYLESHEET = 'assets/toolbar-v3/ac-print-email.css';
	
	  public function __construct() {
	
		/* ==========================================================
		   1) Frontend assets
		   - Toolbar styles and interactions
		   ========================================================== */
		add_action('wp_enqueue_scripts', [$this, 'enqueue_assets'], 20);
	
		/* ==========================================================
		   2) Frontend rendering hooks
		   ========================================================== */
		//add_filter('the_content',       [$this, 'inject_toolbar'], 12);
		
		$placement = (string) $this->opt('acpe_placement');
	
		// Only add the_content injection when in auto mode
		if ( $placement === 'auto' && ! apply_filters('acpe_disable_auto_inject', false) ) {
		  add_filter('the_content', [$this, 'inject_toolbar'], 12);
		}
		if ( $placement === 'auto' && ! apply_filters('acpe_disable_archive_holder', false) ) {
		  add_action('wp_footer', [$this, 'taxonomy_toolbar_footer_holder'], 20);
		}
	
		add_shortcode('ac_print_email', [$this, 'shortcode']);
		add_filter('query_vars', [$this, 'register_document_query_var']);
		add_action('template_redirect', [$this, 'serve_document'], 99);
	
		// Archive toolbar is output in the footer in a hidden holder, then relocated by JS.
		//add_action('wp_footer', [$this, 'taxonomy_toolbar_footer_holder'], 20);
	
		/* ==========================================================
		   3) Admin settings
		   ========================================================== */
		add_action('admin_init', [$this, 'register_settings']);
		add_action('admin_menu', [$this, 'add_settings_page']);
	
		// Load frontend CSS on the plugin settings screen so preview looks identical.
		add_action('admin_enqueue_scripts', [$this, 'admin_enqueue_assets']);
		
		
	
		// Yoast: strip ACPE toolbar text from meta/OG/Twitter descriptions
		add_filter('wpseo_metadesc',            [$this, 'yoast_strip_acpe'], 999);
		add_filter('wpseo_opengraph_desc',      [$this, 'yoast_strip_acpe'], 999);
		add_filter('wpseo_twitter_description', [$this, 'yoast_strip_acpe'], 999);
		
		// Settings link on the Plugins screen
		add_filter( 'plugin_action_links_' . plugin_basename(__FILE__), [$this, 'plugin_action_links'] );
	
	
	
	  }
	   
		public function yoast_strip_acpe($text) {
		  if (!is_string($text) || '' === $text) return $text;

		  $print_labels = [
			__('Print / Save', 'ac-print-email'),
			__('Print / Save as PDF', 'ac-print-email'),
			__('Print this page', 'ac-print-email'),
			__('Print listing', 'ac-print-email'),
			'Print |',
		  ];
		  $email = preg_quote(__('Email', 'ac-print-email'), '~');
		  $clean = trim($text);
		  foreach ($print_labels as $print) {
			$prefix = '~^' . preg_quote($print, '~') . '\s*' . $email . '\s*(?:▾|&#9662;)\s*~u';
			if (!preg_match($prefix, $clean, $match)) continue;

			$clean = substr($clean, strlen($match[0]));
			$enabled = (array) $this->opt('acpe_providers');
			foreach ($this->provider_labels() as $provider => $label) {
			  if (in_array($provider, $enabled, true)) {
				$clean = preg_replace('~^' . preg_quote($label, '~') . '(?:\s+|$)~u', '', $clean);
			  }
			}
			return trim($clean);
		  }
		  return $text;
		}

		/* ==========================================================
		SVG output sanitization
		- We output inline SVG markup for icons.
		- Use wp_kses with an allowlist so Plugin Check is satisfied.
		========================================================== */
	
		private function acpe_allowed_svg_tags(): array {
		  return [
			'svg' => [
			  'xmlns' => true,
			  'xmlns:xlink' => true,
			  'viewbox' => true,              
			  'preserveaspectratio' => true,  
			  'class' => true,
			  'width' => true,
			  'height' => true,
			  'fill' => true,
			  'stroke' => true,
			  'stroke-width' => true,
			  'aria-hidden' => true,
			  'role' => true,
			  'focusable' => true,
			],
			'path' => [
			  'd' => true,
			  'fill' => true,
			  'stroke' => true,
			  'stroke-width' => true,
			],
			'g' => [
			  'fill' => true,
			  'stroke' => true,
			  'stroke-width' => true,
			],
			'title' => [],
		  ];
		}
	
		/* Render an SVG icon safely (wp_kses allowlist) */
	
		
		private function acpe_allowed_toolbar_html(): array {
		  return [
			'div'  => [
			  'class' => true,
			  'id' => true,
			  'style' => true,
			  'hidden' => true,
			  'role' => true,
			  'aria-label' => true,
			  'data-acpe' => true,
			  'data-acpe-url' => true,
			  'data-acpe-provider' => true,
			  'aria-live' => true,
			  'aria-atomic' => true,
			],
			'button' => [
			  'class' => true,
			  'type' => true,
			  'aria-label' => true,
			  'aria-expanded' => true,
			  'aria-controls' => true,
			],
			'input' => [
			  'class' => true,
			  'type' => true,
			  'readonly' => true,
			  'hidden' => true,
			  'aria-label' => true,
			],
			'a'    => [
			  'href' => true,
			  'class' => true,
			  'target' => true,
			  'rel' => true,
			  'role' => true,
			  'aria-label' => true,
			],
			'span' => [
			  'class' => true,
			  'aria-hidden' => true,
			],
			'hr'   => [
			  'class' => true,
			  'aria-hidden' => true,
			],
			// SVG tags
			'svg'  => [
			  'xmlns' => true,
			  'xmlns:xlink' => true,
			  'viewbox' => true,
			  'preserveaspectRatio' => true,
			  'class' => true,
			  'width' => true,
			  'height' => true,
			  'fill' => true,
			  'stroke' => true,
			  'stroke-width' => true,
			  'aria-hidden' => true,
			  'role' => true,
			  'focusable' => true,
			],
			'path' => [
			  'd' => true,
			  'fill' => true,
			  'stroke' => true,
			  'stroke-width' => true,
			],
			'g' => [
			  'fill' => true,
			  'stroke' => true,
			  'stroke-width' => true,
			],
			'title' => [],
		  ];
		}
	
	  /* ==========================================================
		 Settings defaults
		 ========================================================== */
	  private function defaults() : array {
		return [
		  'acpe_enable_posts'    => 1,
		  'acpe_enable_pages'    => 1,
	
		  // Per-taxonomy toggles
		  'acpe_enable_category' => 0,
		  'acpe_enable_tag'      => 0,
	
		  // Position for auto-inject on singular
		  'acpe_position'        => 'before', // before | after
		  
		  // Selects auto inject toolbar or to use shortcode
		  'acpe_placement' => 'auto', // auto | shortcode
	
		  // Provider list
		  'acpe_providers'       => ['gmail','yahoo','outlook','aol','mailto','copy'],
	
		  // Icons
		  'acpe_icon_style'      => 'minimal', // minimal | outline | solid | text (text = no icons)
	
		  // Colors
		  'acpe_text_color'      => '#000000',
		  'acpe_menu_bg'         => '#ffffff',
	
		  // NEW: display mode
		  // both | icons | labels
		  'acpe_display_mode'    => 'both',
		  'acpe_show_borders'    => 1,
		];
	  }
	
	  private function opt(string $key) {
		$d = $this->defaults();
		return get_option($key, $d[$key] ?? null);
	  }
	
	  /* ==========================================================
		 1) Frontend assets
		 ========================================================== */
	  public function enqueue_assets() {
	
		// Assets are small; enqueue on relevant views.
		// Frontend only
		if ( is_admin() ) return;
	
		// Only enqueue where ACPE can appear
		if ( ! ( is_singular() || is_home() || is_archive() || is_search() ) ) return;
		
		
		$url  = plugin_dir_url(__FILE__);
		$path = plugin_dir_path(__FILE__);
	
		$css_asset = self::TOOLBAR_STYLESHEET;
		$js_asset  = self::TOOLBAR_ASSET_DIR . 'ac-print-email.js';
		$css_file  = $path . $css_asset;
		$js_file   = $path . $js_asset;
	
		wp_enqueue_style(
		  'acpe-style',
		  $url . $css_asset,
		  [],
		  file_exists($css_file) ? filemtime($css_file) : '1.0'
		);
	
		$this->add_toolbar_colors('acpe-style');
	
		wp_enqueue_script(
		  'acpe-core',
		  $url . $js_asset,
		  [],
		  file_exists($js_file) ? filemtime($js_file) : '1.0',
		  true
		);
	
		wp_localize_script('acpe-core', 'acpeMessages', [
		  'copied' => __('Link copied.', 'ac-print-email'),
		  'manualCopy' => __('Automatic copy was unavailable. The link is selected and ready to copy.', 'ac-print-email'),
		]);
	  }

	  private function add_toolbar_colors(string $handle) {
		$text = sanitize_hex_color((string) $this->opt('acpe_text_color'));
		$background = sanitize_hex_color((string) $this->opt('acpe_menu_bg'));
		wp_add_inline_style($handle, '.acpe-toolbar{--acpe-text:' . ($text ?: 'inherit') . ';--acpe-menu-bg:' . ($background ?: '#ffffff') . ';}');
	  }
	
	  /* ==========================================================
		 2) Enable logic
		 ========================================================== */
	  private function enabled_on_this_view() : bool {
		$enabled_posts = (bool) $this->opt('acpe_enable_posts');
		$enabled_pages = (bool) $this->opt('acpe_enable_pages');
	
		if ( is_single() && $enabled_posts ) return true;
		if ( is_page()   && $enabled_pages ) return true;
	
		return false;
	  }
	
	  private function enabled_on_this_archive() : bool {
		// Per-taxonomy toggles
		if ( is_category() && (bool) $this->opt('acpe_enable_category') ) return true;
		if ( is_tag()      && (bool) $this->opt('acpe_enable_tag') ) return true;
		return false;
	  }
	
	  /* ==========================================================
		 3) Content injection (posts/pages)
		 ========================================================== */
		public function inject_toolbar($content) {
		  if ( is_admin() || $this->rendering_document ) return $content;
		  if ( ! $this->enabled_on_this_view() ) return $content;
		  $post = get_post();
		  if (!$post || (int) $post->ID !== get_queried_object_id()) return $content;
		
		  // If user already placed shortcode manually, don't auto-inject.
		  if ( has_shortcode($content, 'ac_print_email') ) return $content;
		
		  // Prevent double-inject if the_content runs more than once
		  if ( strpos($content, 'data-acpe="1"') !== false ) return $content;
		
		  $position = (string) $this->opt('acpe_position'); // before|after
		  $toolbar  = $this->render_toolbar(get_the_title($post), get_permalink($post) ?: '', $post);
		
		  return ($position === 'after') ? ($content . $toolbar) : ($toolbar . $content);
		}
	
	
	  public function shortcode($atts = []) {
		if (is_admin() || $this->rendering_document) return '';
		$post = get_post();
		if (!$post) return '';
		return $this->render_toolbar(get_the_title($post), get_permalink($post) ?: '', $post);
	  }
	
	  /* ==========================================================
		 4) Toolbar renderer (shared)
		 - Used for single posts/pages and archive toolbars
		 ========================================================== */
	  private function render_toolbar(string $title, string $url, ?WP_Post $post = null, bool $preview = false) : string {
		$providers = (array) $this->opt('acpe_providers');
		$mode = sanitize_key((string) $this->opt('acpe_display_mode'));
		if (!in_array($mode, ['both', 'icons', 'labels'], true)) {
		  $mode = 'both';
		}

		$labels = $this->provider_labels();
		$links = $this->email_links($title, $url);
		$panel_id = wp_unique_id('acpe-email-');
		$document_url = $post && $this->can_export_post($post) ? add_query_arg('acpe_view', 'print', $url) : '';
		$print_label = ($document_url || $preview)
		  ? __('Print / Save', 'ac-print-email')
		  : (is_archive() ? __('Print listing', 'ac-print-email') : __('Print this page', 'ac-print-email'));
		$show_email = (bool) array_intersect($providers, array_keys($labels));
		$border_class = $this->opt('acpe_show_borders') ? '' : ' acpe-borderless';

		ob_start();
		?>
		<div class="acpe-toolbar acpe-mode-<?php echo esc_attr($mode . $border_class); ?>" data-acpe="1" data-acpe-url="<?php echo esc_url($url); ?>">
		  <?php if ($document_url) : ?>
			<a class="acpe-control acpe-print-view" href="<?php echo esc_url($document_url); ?>">
			  <?php $this->render_control_label('print', $print_label); ?>
			</a>
		  <?php else : ?>
			<button class="acpe-control acpe-print-current" type="button">
			  <?php $this->render_control_label('print', $print_label); ?>
			</button>
		  <?php endif; ?>

		  <?php if ($show_email || $preview) : ?>
			<div class="acpe-email"<?php echo $show_email ? '' : ' hidden'; ?>>
			  <button class="acpe-control acpe-email-toggle" type="button" aria-expanded="<?php echo $preview ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr($panel_id); ?>">
				<?php $this->render_control_label('email', __('Email', 'ac-print-email')); ?>
				<span class="acpe-caret" aria-hidden="true">&#9662;</span>
			  </button>
			  <div class="acpe-menu" id="<?php echo esc_attr($panel_id); ?>"<?php echo $preview ? '' : ' hidden'; ?>>
				<?php foreach ($labels as $provider => $label) : ?>
				  <?php if ($preview || in_array($provider, $providers, true)) : ?>
					<div class="acpe-option" data-acpe-provider="<?php echo esc_attr($provider); ?>"<?php echo in_array($provider, $providers, true) ? '' : ' hidden'; ?>>
					  <?php if ('copy' === $provider) : ?>
						<button class="acpe-control acpe-copy" type="button">
						  <?php $this->render_control_label($provider, $label); ?>
						</button>
					  <?php else : ?>
						<a class="acpe-control" href="<?php echo esc_url($links[$provider]); ?>"<?php if ('mailto' !== $provider) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>>
						  <?php $this->render_control_label($provider, $label); ?>
						</a>
					  <?php endif; ?>
					</div>
				  <?php endif; ?>
				<?php endforeach; ?>
				<input type="text" class="acpe-copy-field" aria-label="<?php esc_attr_e('Link to copy', 'ac-print-email'); ?>" readonly hidden>
			  </div>
			</div>
			<div class="acpe-status" aria-live="polite" aria-atomic="true"></div>
		  <?php endif; ?>
		</div>
		<?php
		return wp_kses(ob_get_clean(), $this->acpe_allowed_toolbar_html());
	  }

	  private function render_control_label(string $icon, string $label) {
		?>
		<span class="acpe-icon" aria-hidden="true">
		  <?php echo wp_kses($this->svg_icon($icon), $this->acpe_allowed_svg_tags()); ?>
		</span>
		<span class="acpe-label"><?php echo esc_html($label); ?></span>
		<?php
	  }

	  private function provider_labels(): array {
		return [
		  'gmail'   => __('Gmail', 'ac-print-email'),
		  'yahoo'   => __('Yahoo Mail', 'ac-print-email'),
		  'outlook' => __('Outlook / Hotmail', 'ac-print-email'),
		  'aol'     => __('AOL Mail', 'ac-print-email'),
		  'mailto'  => __('Default mail app', 'ac-print-email'),
		  'copy'    => __('Copy link', 'ac-print-email'),
		];
	  }

	  private function email_links(string $title, string $url): array {
		$subject = rawurlencode($this->plain_text($title));
		/* translators: 1: Site name, 2: Content title, 3: Content URL. */
		$message = __('From %1$s: %2$s%3$s', 'ac-print-email');
		$body = rawurlencode(sprintf(
		  $message,
		  $this->plain_text(get_bloginfo('name')),
		  $this->plain_text($title),
		  "\r\n\r\n" . $url
		));

		return [
		  'gmail'   => 'https://mail.google.com/mail/?view=cm&fs=1&tf=1&su=' . $subject . '&body=' . $body,
		  'yahoo'   => 'https://compose.mail.yahoo.com/?subj=' . $subject . '&body=' . $body,
		  'outlook' => 'https://outlook.live.com/mail/0/deeplink/compose?subject=' . $subject . '&body=' . $body,
		  'aol'     => 'https://mail.aol.com/webmail-std/en-us/composemessage?subject=' . $subject . '&body=' . $body,
		  'mailto'  => 'mailto:?subject=' . $subject . '&body=' . $body,
		];
	  }

	  private function plain_text(string $html): string {
		return html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
	  }

	  public function register_document_query_var(array $vars): array {
		$vars[] = 'acpe_view';
		return $vars;
	  }

	  private function can_export_post(WP_Post $post): bool {
		return is_post_publicly_viewable($post) && '' === $post->post_password;
	  }

	  public function serve_document() {
		$view = get_query_var('acpe_view');
		if (!in_array($view, ['print', 'html', 'text'], true) || !is_singular() || is_feed() || is_preview()) {
		  return;
		}

		$article = get_queried_object();
		if (!$article instanceof WP_Post || !$this->can_export_post($article)) {
		  nocache_headers();
		  wp_die(esc_html__('This article is unavailable for export.', 'ac-print-email'), '', ['response' => 404]);
		}

		$this->rendering_document = true;
		$title = $this->plain_text(get_the_title($article));
		$source_url = get_permalink($article);
		$author_id = (int) $article->post_author;
		$author = $author_id > 0 ? get_the_author_meta('display_name', $author_id) : '';
		/* translators: %s: The author’s display name. */
		$byline = '' !== $author ? sprintf(__('By %s', 'ac-print-email'), $author) : '';
		$published_at = get_post_datetime($article);
		$published_date = $published_at ? (string) get_the_date('', $article) : '';
		$body = str_replace('<!--nextpage-->', '', $article->post_content);
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Render standard WordPress blocks, formatting, and shortcodes.
		$content = $this->document_content(apply_filters('the_content', $body));
		$filename = trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', remove_accents($title)), '-_');
		$filename = substr($filename, 0, 100) ?: 'article-' . $article->ID;

		nocache_headers();
		header('X-Robots-Tag: noindex, follow');
		header('X-Content-Type-Options: nosniff');

		if ('text' === $view) {
		  header('Content-Type: text/plain; charset=UTF-8');
		  header('Content-Disposition: attachment; filename="' . $filename . '.txt"');
		  $text = preg_replace('/<li(?:\s[^>]*)?>/i', "\n- ", $content);
		  $text = preg_replace('/<\/(?:td|th)>/i', "\t", $text);
		  $text = preg_replace('/<br\s*\/?>|<\/(?:p|h[1-6]|li|blockquote|div|section|figcaption|tr|pre)>/i', "\n", $text);
		  $text = preg_replace('/\n{3,}/', "\n\n", $this->plain_text($text));
		  $heading = [$title];
		  if ('' !== $byline) {
			$heading[] = $this->plain_text($byline);
		  }
		  if ('' !== $published_date) {
			$heading[] = $this->plain_text($published_date);
		  }
		  $heading[] = esc_url_raw($source_url);
		  // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- This response is a plain-text attachment.
		  echo implode("\n", $heading) . "\n\n" . trim($text) . "\n";
		  exit;
		}

		header('Content-Type: text/html; charset=UTF-8');
		if ('html' === $view) {
		  header('Content-Disposition: attachment; filename="' . $filename . '.html"');
		}
		require __DIR__ . '/templates/article-document.php';
		exit;
	  }

	  private function document_content(string $content): string {
		$tags = wp_kses_allowed_html('post');
		foreach (['button', 'form', 'input', 'textarea', 'select', 'iframe', 'audio', 'video', 'source', 'object', 'embed', 'script', 'style'] as $tag) {
		  unset($tags[$tag]);
		}
		foreach ($tags as &$attributes) {
		  unset($attributes['style']);
		}
		unset($attributes);
		unset($tags['img']['loading'], $tags['img']['decoding']);
		$content = preg_replace('@<(script|style)\b[^>]*>.*?</\1\s*>@is', '', $content);
		return wp_kses($content, $tags);
	  }

	  /* ==========================================================
		 5) Archive toolbar holder (category + tag)
		 - SAFE method: output once in wp_footer hidden container
		 - JS relocates into the archive header area
		 ========================================================== */
	  public function taxonomy_toolbar_footer_holder() {
		if ( is_admin() ) return;
		if ( ! $this->enabled_on_this_archive() ) return;
	
		$obj = get_queried_object();
		$title = '';
		$url   = '';
	
		if ( is_category() ) {
		  $title = single_cat_title('', false);
		  $url   = get_term_link($obj);
		} elseif ( is_tag() ) {
		  $title = single_tag_title('', false);
		  $url   = get_term_link($obj);
		} else {
		  return;
		}
	
		if ( is_wp_error($url) ) $url = home_url('/');
		$url = esc_url_raw( $url );
	
		echo wp_kses(
		  '<div id="acpe-archive-toolbar-holder" style="display:none">' .
		  $this->render_toolbar($title, $url) .
		  '</div>',
		  $this->acpe_allowed_toolbar_html()
		);
	
	
	
	  }
	
	  /* ==========================================================
		 6) Icons (SVG)
		 ========================================================== */
		 
	  // Load provider logo SVGs from /assets/icons when available (fallback to built-in icons)
	  private function svg_file_icon(string $name): string {
		$name = sanitize_key($name);
	
		if (isset($this->svg_cache[$name])) {
		  return $this->svg_cache[$name];
		}
	
		$file = plugin_dir_path(__FILE__) . 'assets/icons/' . $name . '.svg';
		if (!file_exists($file)) {
		  $this->svg_cache[$name] = '';
		  return '';
		}
	
		$svg = file_get_contents($file);
		if (!$svg) {
		  $this->svg_cache[$name] = '';
		  return '';
		}
	
		$svg = preg_replace('#<(script|foreignObject)\b[^>]*>(.*?)</\1>#is', '', $svg);
	
		if (strpos($svg, 'class=') === false) {
		  $svg = preg_replace('/<svg\b/', '<svg class="acpe-svg"', $svg, 1);
		} elseif (strpos($svg, 'acpe-svg') === false) {
		  $svg = preg_replace('/<svg\b([^>]*?)\bclass=("|\')([^"\']*)\2/', '<svg$1 class=$2$3 acpe-svg$2', $svg, 1);
		}
	
		$this->svg_cache[$name] = $svg;
		return $svg;
	  }
	  
		private function svg_icon(string $name): string {
		  $name = sanitize_key($name); 
		  $style = sanitize_key((string) $this->opt('acpe_icon_style'));
		  if (!in_array($style, ['minimal','outline','solid'], true)) $style = 'minimal';
		
		  // Provider icons: prefer bundled logo SVG files (assets/icons/*.svg)
		  if (in_array($name, $this->provider_icons, true)) {
			$file_svg = $this->svg_file_icon($name);
			if ($file_svg !== '') return $file_svg;
			$style = 'minimal';
		  }
	
		$svgs = [
		  'minimal' => [
			'print' => '<svg viewbox="0 0 24 24" class="acpe-svg" aria-hidden="true"><path d="M7 7V3h10v4H7zm12 4v6h-3v4H8v-4H5v-6a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3zm-5 10v-6H10v6h4z"/></svg>',
			'email' => '<svg viewbox="0 0 24 24" class="acpe-svg" aria-hidden="true"><path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z"/></svg>',
			'gmail'  => '<svg viewbox="0 0 24 24" class="acpe-svg" aria-hidden="true"><path d="M20 6v12H4V6l8 6 8-6zm0-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2z"/></svg>',
			'yahoo'  => '<svg viewbox="0 0 24 24" class="acpe-svg" aria-hidden="true"><path d="M6 4h3l3 6 3-6h3l-4.5 8v8h-3v-8L6 4z"/></svg>',
			'outlook'=> '<svg viewbox="0 0 24 24" class="acpe-svg" aria-hidden="true"><path d="M4 6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v2l-7 4-7-4V6zm0 4 7 4 7-4v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8z"/></svg>',
			'aol'    => '<svg viewbox="0 0 24 24" class="acpe-svg" aria-hidden="true"><path d="M12 4 4 20h3l1.6-3.5h6.8L17 20h3L12 4zm-2 10 2-4.5 2 4.5h-4z"/></svg>',
			'mailto' => '<svg viewbox="0 0 24 24" class="acpe-svg" aria-hidden="true"><path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z"/></svg>',
			'copy'   => '<svg viewbox="0 0 24 24" class="acpe-svg" aria-hidden="true"><path d="M8 8h10v12H8V8zm-2 0V6a2 2 0 0 1 2-2h8v2H8v2H6z"/></svg>',
	
		  ],
		  'outline' => [
			'print' => '<svg viewbox="0 0 24 24" class="acpe-svg" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 8V4h10v4"/><path d="M6 10h12a3 3 0 0 1 3 3v4h-4v3H7v-3H3v-4a3 3 0 0 1 3-3z"/><path d="M8 17h8v3H8z"/></svg>',
			'email' => '<svg viewbox="0 0 24 24" class="acpe-svg" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/></svg>',
		  ],
		  'solid' => [
			'print' => '<svg viewbox="0 0 24 24" class="acpe-svg" aria-hidden="true"><path d="M6 9V3h12v6H6zm13 2a3 3 0 0 0-3-3H8a3 3 0 0 0-3 3v5h3v5h8v-5h3v-5zm-4 9H9v-5h6v5z"/></svg>',
			'email' => '<svg viewbox="0 0 24 24" class="acpe-svg" aria-hidden="true"><path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm-8 9L4 8V6l8 5 8-5v2l-8 5z"/></svg>',
		  ],
		];
	
		return $svgs[$style][$name] ?? '';
	  }
	
	  /* ==========================================================
		 7) Settings registration
		 ========================================================== */
		public function register_settings() {
		
		  register_setting(self::OPT_GROUP, 'acpe_enable_posts', [
			'sanitize_callback' => [$this, 'sanitize_checkbox'],
			'default' => 1,
		  ]);
		
		  register_setting(self::OPT_GROUP, 'acpe_enable_pages', [
			'sanitize_callback' => [$this, 'sanitize_checkbox'],
			'default' => 1,
		  ]);
		
		  register_setting(self::OPT_GROUP, 'acpe_enable_category', [
			'sanitize_callback' => [$this, 'sanitize_checkbox'],
			'default' => 0,
		  ]);
		
		  register_setting(self::OPT_GROUP, 'acpe_enable_tag', [
			'sanitize_callback' => [$this, 'sanitize_checkbox'],
			'default' => 0,
		  ]);
		
		  register_setting(self::OPT_GROUP, 'acpe_position', [
			'sanitize_callback' => [$this, 'sanitize_position'],
			'default' => 'before',
		  ]);
		
		  register_setting(self::OPT_GROUP, 'acpe_providers', [
			'sanitize_callback' => [$this, 'sanitize_providers'],
			'default' => ['gmail','yahoo','outlook','aol','mailto','copy'],
		  ]);
		
		  register_setting(self::OPT_GROUP, 'acpe_icon_style', [
			'sanitize_callback' => [$this, 'sanitize_icon_style'],
			'default' => 'minimal',
		  ]);
		
		  register_setting(self::OPT_GROUP, 'acpe_display_mode', [
			'sanitize_callback' => [$this, 'sanitize_display_mode'],
			'default' => 'both',
		  ]);

		  register_setting(self::OPT_GROUP, 'acpe_show_borders', [
			'sanitize_callback' => [$this, 'sanitize_checkbox'],
			'default' => 1,
		  ]);
		
		  register_setting(self::OPT_GROUP, 'acpe_text_color', [
			'sanitize_callback' => 'sanitize_hex_color',
			'default' => '#000000',
		  ]);
		
		  register_setting(self::OPT_GROUP, 'acpe_menu_bg', [
			'sanitize_callback' => 'sanitize_hex_color',
			'default' => '#ffffff',
		  ]);
		  
		  register_setting(self::OPT_GROUP, 'acpe_placement', [
			'sanitize_callback' => [$this, 'sanitize_placement'],
			'default' => 'auto',
		  ]);
	
		}
	
	
	  /* ==========================================================
		 8) Settings page
		 ========================================================== */
	  public function add_settings_page() {
		add_options_page(
		  'AC Print + Email',
		  'AC Print + Email',
		  'manage_options',
		  self::MENU_SLUG,
		  [$this, 'render_settings_page']
		);
	  }
	
		public function admin_enqueue_assets($hook) {
		  if ($hook !== 'settings_page_' . self::MENU_SLUG) return;

		  $url = plugin_dir_url(__FILE__);
		  $css_asset = self::TOOLBAR_STYLESHEET;
		  $js_asset = 'assets/toolbar-v3/acpe-admin.js';
		  $css_file = __DIR__ . '/' . $css_asset;
		  $js_file = __DIR__ . '/' . $js_asset;
		  wp_enqueue_style('acpe-style-admin-preview', $url . $css_asset, [], filemtime($css_file));
		  $this->add_toolbar_colors('acpe-style-admin-preview');
		  wp_add_inline_style('acpe-style-admin-preview', '#acpe-preview{padding:.75rem;background:#fff;border:1px solid #aaa;display:inline-block;max-width:100%;box-sizing:border-box;}#acpe-preview .acpe-menu{position:static;margin-block-start:.25rem;}');

		  wp_enqueue_style('wp-color-picker');
		  wp_enqueue_script('acpe-admin', $url . $js_asset, ['wp-color-picker'], filemtime($js_file), true);
		}

	  public function render_settings_page() {
		if ( ! current_user_can('manage_options') ) return;
	
		$providers = (array) $this->opt('acpe_providers');
		$providers = array_map('sanitize_key', $providers);
	
		$display_mode = sanitize_key((string) $this->opt('acpe_display_mode'));
		if (!in_array($display_mode, ['both','icons','labels'], true)) $display_mode = 'both';
	
		?>
		<div class="wrap">
		  <h1>AC Print + Email</h1>
	
		  <form method="post" action="options.php">
			<?php settings_fields(self::OPT_GROUP); ?>
	
			<table class="form-table" role="presentation">
	
			  <!-- Enable on posts/pages -->
			  <tr>
				<th scope="row"><?php esc_html_e('Posts', 'ac-print-email'); ?></th>
				<td><label>
				  <input type="checkbox" id="acpe-enable-posts" name="acpe_enable_posts" value="1" <?php checked($this->opt('acpe_enable_posts'),1); ?>>
				  <?php esc_html_e('Show automatically on posts', 'ac-print-email'); ?>
				</label></td>
			  </tr>
	
			  <tr>
				<th scope="row"><?php esc_html_e('Pages', 'ac-print-email'); ?></th>
				<td><label>
				  <input type="checkbox" id="acpe-enable-pages" name="acpe_enable_pages" value="1" <?php checked($this->opt('acpe_enable_pages'),1); ?>>
				  <?php esc_html_e('Show automatically on pages', 'ac-print-email'); ?>
				</label></td>
			  </tr>
	
			  <!-- Per-taxonomy toggles -->
			  <tr>
				<th scope="row"><?php esc_html_e('Category archives', 'ac-print-email'); ?></th>
				<td><label>
				  <input type="checkbox" name="acpe_enable_category" value="1" <?php checked($this->opt('acpe_enable_category'),1); ?>>
				  <?php esc_html_e('Show the toolbar on category archives', 'ac-print-email'); ?>
				</label></td>
			  </tr>
	
			  <tr>
				<th scope="row"><?php esc_html_e('Tag archives', 'ac-print-email'); ?></th>
				<td><label>
				  <input type="checkbox" name="acpe_enable_tag" value="1" <?php checked($this->opt('acpe_enable_tag'),1); ?>>
				  <?php esc_html_e('Show the toolbar on tag archives', 'ac-print-email'); ?>
				</label></td>
			  </tr>
	
			  <!-- Auto-inject position -->
			  <tr>
				<th scope="row"><label for="acpe-position"><?php esc_html_e('Position', 'ac-print-email'); ?></label></th>
				<td>
				  <select id="acpe-position" name="acpe_position">
					<option value="before" <?php selected($this->opt('acpe_position'),'before'); ?>><?php esc_html_e('Before content', 'ac-print-email'); ?></option>
					<option value="after"  <?php selected($this->opt('acpe_position'),'after');  ?>><?php esc_html_e('After content', 'ac-print-email'); ?></option>
				  </select>
				</td>
			  </tr>
			  <tr>
				<th scope="row"><label for="acpe-placement"><?php esc_html_e('Placement', 'ac-print-email'); ?></label></th>
			   <td>
				  <select id="acpe-placement" name="acpe_placement">
					<option value="auto" <?php selected($this->opt('acpe_placement'),'auto'); ?>><?php esc_html_e('Automatic', 'ac-print-email'); ?></option>
					<option value="shortcode" <?php selected($this->opt('acpe_placement'),'shortcode'); ?>><?php esc_html_e('Shortcode only', 'ac-print-email'); ?></option>
				  </select>
				  <p class="description"><?php esc_html_e('The Position setting applies to automatic placement.', 'ac-print-email'); ?></p>
				</td>
			  </tr>
	
			  <!-- NEW: display mode -->
			  <tr>
				<th scope="row"><label for="acpe-display-mode"><?php esc_html_e('Toolbar appearance', 'ac-print-email'); ?></label></th>
				<td>
				  <select id="acpe-display-mode" name="acpe_display_mode">
					<option value="both"   <?php selected($display_mode,'both'); ?>><?php esc_html_e('Icons and labels', 'ac-print-email'); ?></option>
					<option value="icons"  <?php selected($display_mode,'icons'); ?>><?php esc_html_e('Icons only', 'ac-print-email'); ?></option>
					<option value="labels" <?php selected($display_mode,'labels'); ?>><?php esc_html_e('Labels only', 'ac-print-email'); ?></option>
				  </select>
				</td>
			  </tr>
	
			  <tr>
				<th scope="row"><?php esc_html_e('Toolbar borders', 'ac-print-email'); ?></th>
				<td><label>
				  <input type="checkbox" id="acpe-show-borders" name="acpe_show_borders" value="1" <?php checked($this->opt('acpe_show_borders'), 1); ?>>
				  <?php esc_html_e('Show borders around the Print and Email controls', 'ac-print-email'); ?>
				</label></td>
			  </tr>

			  <!-- Colors -->
			  <tr>
				<th scope="row"><label for="acpe-text-color"><?php esc_html_e('Toolbar text color', 'ac-print-email'); ?></label></th>
				<td>
				<input type="text"
					   id="acpe-text-color" name="acpe_text_color"
					   value="<?php echo esc_attr($this->opt('acpe_text_color')); ?>"
					   class="acpe-color-field"
					   data-default-color="#000000" />
				</td>
			  </tr>
	
			  <tr>
				<th scope="row"><label for="acpe-menu-bg"><?php esc_html_e('Dropdown background color', 'ac-print-email'); ?></label></th>
				<td>
				<input type="text"
					   id="acpe-menu-bg" name="acpe_menu_bg"
					   value="<?php echo esc_attr($this->opt('acpe_menu_bg')); ?>"
					   class="acpe-color-field"
					   data-default-color="#ffffff" />
				</td>
			  </tr>
	
			  <!-- Providers -->
			  <tr>
				<th scope="row"><?php esc_html_e('Email options', 'ac-print-email'); ?></th>
				<td>
				  <?php
				  $all = $this->provider_labels();
				  foreach ($all as $key => $label) : ?>
					<label style="display:block;margin:.15rem 0;">
					  <input type="checkbox" name="acpe_providers[]" value="<?php echo esc_attr($key); ?>"
							 <?php checked(in_array($key,$providers,true)); ?>>
					  <?php echo esc_html($label); ?>
					</label>
				  <?php endforeach; ?>
				  <p class="description"><?php esc_html_e('Webmail options open a draft in a new tab.', 'ac-print-email'); ?></p>
				</td>
			  </tr>
	
			</table>
	
			<?php submit_button(); ?>
		  </form>
	
		  <!-- Preview panel -->
		  <hr>
		  <h2><?php esc_html_e('Toolbar preview', 'ac-print-email'); ?></h2>
		  <p class="description"><?php esc_html_e('Appearance and email options update as you edit them.', 'ac-print-email'); ?></p>
		  <div id="acpe-preview" inert>
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The toolbar renderer sanitizes its markup.
			echo $this->render_toolbar(__('Example post title', 'ac-print-email'), home_url('/example-post/'), null, true);
			?>
		  </div>
		  <div id="acpe-contrast-status" role="status">
			<p data-acpe-low-contrast hidden><?php esc_html_e('These colors may be hard to read, including on a white background. Choose colors with more contrast.', 'ac-print-email'); ?></p>
		  </div>
	
		  <h2><?php esc_html_e('Shortcode', 'ac-print-email'); ?></h2>
		  <p><code>[ac_print_email]</code></p>
	
		  <!-- ======================================================
			   Deprecated / removed approaches (kept as history)
			   - loop_start echo
			   - archive-title filter injection
			   These caused broken markup in some themes.
			   ====================================================== -->
		</div>
		<?php
	  }
	
		/* =========================== 
		Settings link on Plugins page 
		==============================*/
		public function plugin_action_links( $links ) {
		  $url = admin_url( 'options-general.php?page=' . self::MENU_SLUG );
		  $settings = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'ac-print-email' ) . '</a>';
		  array_unshift( $links, $settings );
		  return $links;
		}
		
		
		/* =========================== 
		Sanitizers  
		==============================*/
		public function sanitize_checkbox($value) {
		  return !empty($value) ? 1 : 0;
		}
		
		public function sanitize_position($value) {
		  $value = sanitize_key($value);
		  return in_array($value, ['before','after'], true) ? $value : 'before';
		}
		
		public function sanitize_icon_style($value) {
		  $value = sanitize_key($value);
		  return in_array($value, ['minimal','outline','solid'], true) ? $value : 'minimal';
		}
		
		public function sanitize_display_mode($value) {
		  $value = sanitize_key($value);
		  return in_array($value, ['both','icons','labels'], true) ? $value : 'both';
		}
		
		public function sanitize_providers($value) {
		  $allowed = ['gmail','yahoo','outlook','aol','mailto','copy'];
		  $value = is_array($value) ? $value : [];
		  $value = array_map('sanitize_key', $value);
		  $value = array_values(array_intersect($value, $allowed));
		  return $value;
		}
		
		public function sanitize_placement($v) {
		  $v = sanitize_key($v);
		  return in_array($v, ['auto','shortcode'], true) ? $v : 'auto';
		}
	
	
	}
}



if ( class_exists( 'ACPE_Print_Email_Plugin' ) ) {
    new ACPE_Print_Email_Plugin();
}



