<?php
/**
 * Clean article view and HTML download.
 */

if (!defined('ABSPATH')) {
	exit;
}

$acpe_is_print_view = 'print' === $view;
$acpe_heading = $title ?: __('Untitled', 'ac-print-email');
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html($acpe_heading); ?></title>
	<?php if (!$acpe_is_print_view) : ?>
		<base href="<?php echo esc_url($source_url); ?>">
	<?php endif; ?>
	<style><?php require dirname(__DIR__) . '/assets/acpe-document.css'; ?></style>
</head>
<body>
	<main>
		<?php if ($acpe_is_print_view) : ?>
			<nav class="acpe-document-actions" aria-label="<?php esc_attr_e('Print and download', 'ac-print-email'); ?>">
				<a href="<?php echo esc_url($source_url); ?>"><?php esc_html_e('Back to article', 'ac-print-email'); ?></a>
				<button data-acpe-print-document type="button" hidden><?php esc_html_e('Print / Save as PDF', 'ac-print-email'); ?></button>
				<a href="<?php echo esc_url(add_query_arg('acpe_view', 'html', $source_url)); ?>"><?php esc_html_e('Download HTML', 'ac-print-email'); ?></a>
				<a href="<?php echo esc_url(add_query_arg('acpe_view', 'text', $source_url)); ?>"><?php esc_html_e('Download plain text', 'ac-print-email'); ?></a>
			</nav>
			<noscript><p><?php esc_html_e('Use your browser’s Print command to print or save as PDF.', 'ac-print-email'); ?></p></noscript>
		<?php endif; ?>
		<article>
			<header class="acpe-document-heading">
				<h1><?php echo esc_html($acpe_heading); ?></h1>
				<?php if ('' !== $byline) : ?>
					<p class="acpe-document-byline"><?php echo esc_html($byline); ?></p>
				<?php endif; ?>
				<?php if ('' !== $published_date) : ?>
					<p class="acpe-document-byline">
						<time datetime="<?php echo esc_attr($published_at->format('Y-m-d')); ?>"><?php echo esc_html($published_date); ?></time>
					</p>
				<?php endif; ?>
				<p><?php esc_html_e('Source', 'ac-print-email'); ?> <a href="<?php echo esc_url($source_url); ?>"><?php echo esc_html($source_url); ?></a></p>
			</header>
			<div class="acpe-document-content">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress content was sanitized against the document allowlist.
				echo $content;
				?>
			</div>
		</article>
	</main>
	<?php
	if ($acpe_is_print_view) {
		$acpe_plugin_dir = dirname(__DIR__);
		$acpe_script_path = self::TOOLBAR_ASSET_DIR . 'ac-print-email.js';
		wp_enqueue_script(
			'acpe-document',
			plugins_url($acpe_script_path, $acpe_plugin_dir . '/ac-print-email.php'),
			[],
			filemtime($acpe_plugin_dir . '/' . $acpe_script_path),
			true
		);
		wp_print_scripts('acpe-document');
	}
	?>
</body>
</html>
