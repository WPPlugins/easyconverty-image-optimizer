<?php
/**
 * Admin settings, bulk optimizer, and More Free Tools view.
 *
 * @package EasyConverty_Image_Optimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ecio_base_url = admin_url( 'upload.php?page=easyconverty-image-optimizer' );
?>
<div class="wrap ecio-wrap">
	<h1><?php esc_html_e( 'EasyConverty Image Optimizer', 'easyconverty-image-optimizer' ); ?></h1>
	<p class="ecio-subtitle">
		<?php esc_html_e( 'Optimize JPG and PNG images locally in your browser using WebP (Canvas) or AVIF (bundled WASM). No external servers or API keys required.', 'easyconverty-image-optimizer' ); ?>
	</p>

	<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Image Optimizer sections', 'easyconverty-image-optimizer' ); ?>">
		<a href="<?php echo esc_url( add_query_arg( 'tab', 'settings', $ecio_base_url ) ); ?>" class="nav-tab <?php echo 'settings' === $active_tab ? 'nav-tab-active' : ''; ?>">
			<?php esc_html_e( 'Settings', 'easyconverty-image-optimizer' ); ?>
		</a>
		<a href="<?php echo esc_url( add_query_arg( 'tab', 'bulk', $ecio_base_url ) ); ?>" class="nav-tab <?php echo 'bulk' === $active_tab ? 'nav-tab-active' : ''; ?>">
			<?php esc_html_e( 'Bulk Optimizer', 'easyconverty-image-optimizer' ); ?>
		</a>
		<a href="<?php echo esc_url( add_query_arg( 'tab', 'more-tools', $ecio_base_url ) ); ?>" class="nav-tab <?php echo 'more-tools' === $active_tab ? 'nav-tab-active' : ''; ?>">
			<?php esc_html_e( 'More Free Tools', 'easyconverty-image-optimizer' ); ?>
		</a>
	</nav>

	<?php if ( 'settings' === $active_tab ) : ?>
		<form method="post" action="options.php" class="ecio-card">
			<?php
			settings_fields( 'ecio_settings_group' );
			?>
			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="ecio_enable_upload_optimize"><?php esc_html_e( 'Optimize on Upload', 'easyconverty-image-optimizer' ); ?></label>
						</th>
						<td>
							<label>
								<input
									type="checkbox"
									id="ecio_enable_upload_optimize"
									name="<?php echo esc_attr( ECIO_OPTION_KEY ); ?>[enable_upload_optimize]"
									value="1"
									<?php checked( 1, (int) $settings['enable_upload_optimize'] ); ?>
								/>
								<?php esc_html_e( 'Automatically optimize JPG and PNG images in the browser before uploading to Media Library.', 'easyconverty-image-optimizer' ); ?>
							</label>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="ecio_target_format"><?php esc_html_e( 'Output Format', 'easyconverty-image-optimizer' ); ?></label>
						</th>
						<td>
							<select id="ecio_target_format" name="<?php echo esc_attr( ECIO_OPTION_KEY ); ?>[target_format]">
								<option value="webp" <?php selected( 'webp', $settings['target_format'] ); ?>>
									<?php esc_html_e( 'WebP (Fast browser Canvas encoder)', 'easyconverty-image-optimizer' ); ?>
								</option>
								<option value="avif" <?php selected( 'avif', $settings['target_format'] ); ?>>
									<?php esc_html_e( 'AVIF (Local bundled WASM encoder — smaller files, slower encoding)', 'easyconverty-image-optimizer' ); ?>
								</option>
								<option value="original" <?php selected( 'original', $settings['target_format'] ); ?>>
									<?php esc_html_e( 'Keep Original Format (JPG / PNG compression & metadata strip)', 'easyconverty-image-optimizer' ); ?>
								</option>
							</select>
							<p class="description">
								<?php esc_html_e( 'All conversion happens locally inside your browser tab.', 'easyconverty-image-optimizer' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="ecio_quality"><?php esc_html_e( 'Compression Quality', 'easyconverty-image-optimizer' ); ?></label>
						</th>
						<td>
							<div class="ecio-range-row">
								<input
									type="range"
									id="ecio_quality"
									name="<?php echo esc_attr( ECIO_OPTION_KEY ); ?>[quality]"
									min="10"
									max="100"
									step="1"
									value="<?php echo esc_attr( (string) absint( $settings['quality'] ) ); ?>"
								/>
								<output id="ecio_quality_value" for="ecio_quality"><?php echo esc_html( (string) absint( $settings['quality'] ) ); ?>%</output>
							</div>
							<p class="description">
								<?php esc_html_e( 'Recommended: 78–85 for WebP/JPG, 55–70 for AVIF.', 'easyconverty-image-optimizer' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="ecio_max_width"><?php esc_html_e( 'Max Image Width (px)', 'easyconverty-image-optimizer' ); ?></label>
						</th>
						<td>
							<input
								type="number"
								id="ecio_max_width"
								name="<?php echo esc_attr( ECIO_OPTION_KEY ); ?>[max_width]"
								min="0"
								max="10000"
								step="1"
								value="<?php echo esc_attr( (string) absint( $settings['max_width'] ) ); ?>"
								class="small-text"
							/>
							<p class="description">
								<?php esc_html_e( 'Images wider than this value are proportionally scaled down. Set to 0 to disable resizing. Images are never upscaled.', 'easyconverty-image-optimizer' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="ecio_strip_metadata"><?php esc_html_e( 'Strip Image Metadata', 'easyconverty-image-optimizer' ); ?></label>
						</th>
						<td>
							<label>
								<input
									type="checkbox"
									id="ecio_strip_metadata"
									name="<?php echo esc_attr( ECIO_OPTION_KEY ); ?>[strip_metadata]"
									value="1"
									<?php checked( 1, (int) $settings['strip_metadata'] ); ?>
								/>
								<?php esc_html_e( 'Remove parsed EXIF, XMP, C2PA/JUMBF, and comment blocks.', 'easyconverty-image-optimizer' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Specifically removes JPEG APP1 (EXIF/XMP), APP2/APP11 JUMBF/C2PA manifests, COM comments, and PNG eXIf/tEXt/iTXt/zTXt/caBX chunks while preserving ICC color profiles. Canvas re-encoding to WebP/AVIF also omits source EXIF/XMP blocks.', 'easyconverty-image-optimizer' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="ecio_bulk_replace_original"><?php esc_html_e( 'Bulk Mode File Handling', 'easyconverty-image-optimizer' ); ?></label>
						</th>
						<td>
							<label>
								<input
									type="checkbox"
									id="ecio_bulk_replace_original"
									name="<?php echo esc_attr( ECIO_OPTION_KEY ); ?>[bulk_replace_original]"
									value="1"
									<?php checked( 1, (int) $settings['bulk_replace_original'] ); ?>
								/>
								<?php esc_html_e( 'Replace original attachment file during bulk optimization (off = create a new optimized copy in Media Library).', 'easyconverty-image-optimizer' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Keeping this unchecked is non-destructive and preserves existing post image URLs.', 'easyconverty-image-optimizer' ); ?>
							</p>
						</td>
					</tr>
				</tbody>
			</table>

			<?php submit_button( __( 'Save Settings', 'easyconverty-image-optimizer' ) ); ?>
		</form>

	<?php elseif ( 'bulk' === $active_tab ) : ?>
		<div class="ecio-card" id="ecio-bulk-app">
			<h2><?php esc_html_e( 'Browser-Side Bulk Image Optimizer', 'easyconverty-image-optimizer' ); ?></h2>
			<p>
				<?php esc_html_e( 'Processes existing JPG and PNG images in small batches (5 images per batch) directly inside your browser. Keep this tab open until processing finishes.', 'easyconverty-image-optimizer' ); ?>
			</p>

			<div class="ecio-bulk-controls">
				<button type="button" id="ecio-bulk-start" class="button button-primary">
					<?php esc_html_e( 'Start Bulk Optimization', 'easyconverty-image-optimizer' ); ?>
				</button>
				<button type="button" id="ecio-bulk-pause" class="button" disabled="disabled">
					<?php esc_html_e( 'Pause', 'easyconverty-image-optimizer' ); ?>
				</button>
				<button type="button" id="ecio-bulk-retry" class="button" hidden="hidden">
					<?php esc_html_e( 'Retry Batch', 'easyconverty-image-optimizer' ); ?>
				</button>
			</div>

			<div class="ecio-progress-wrap" aria-live="polite">
				<div class="ecio-progress-bar">
					<div class="ecio-progress-fill" id="ecio-progress-fill"></div>
				</div>
				<p id="ecio-bulk-status" class="ecio-status-text">
					<?php esc_html_e( 'Ready to optimize JPG and PNG images locally in your browser.', 'easyconverty-image-optimizer' ); ?>
				</p>
			</div>

			<div class="ecio-stats-grid" id="ecio-bulk-stats">
				<div class="ecio-stat-box">
					<span class="ecio-stat-label"><?php esc_html_e( 'Processed', 'easyconverty-image-optimizer' ); ?></span>
					<strong id="ecio-stat-processed">0 / 0</strong>
				</div>
				<div class="ecio-stat-box">
					<span class="ecio-stat-label"><?php esc_html_e( 'Total Saved', 'easyconverty-image-optimizer' ); ?></span>
					<strong id="ecio-stat-saved">0 KB</strong>
				</div>
				<div class="ecio-stat-box">
					<span class="ecio-stat-label"><?php esc_html_e( 'Target Format', 'easyconverty-image-optimizer' ); ?></span>
					<strong><?php echo esc_html( strtoupper( (string) $settings['target_format'] ) ); ?></strong>
				</div>
			</div>

			<ul id="ecio-bulk-log" class="ecio-bulk-log" aria-label="<?php esc_attr_e( 'Optimization activity log', 'easyconverty-image-optimizer' ); ?>"></ul>
		</div>

	<?php else : ?>
		<div class="ecio-card">
			<h2><?php esc_html_e( 'More Free Browser-Based Tools by EasyConverty', 'easyconverty-image-optimizer' ); ?></h2>
			<p>
				<?php esc_html_e( 'All EasyConverty web tools run locally in your browser without uploading files to external servers.', 'easyconverty-image-optimizer' ); ?>
			</p>
			<ul class="ecio-tools-list">
				<li>
					<a href="<?php echo esc_url( 'https://easyconverty.com/image-compressor/' ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Image Compressor (JPG, PNG, WebP, AVIF)', 'easyconverty-image-optimizer' ); ?>
					</a>
				</li>
				<li>
					<a href="<?php echo esc_url( 'https://easyconverty.com/png-to-webp/' ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'PNG to WebP Converter', 'easyconverty-image-optimizer' ); ?>
					</a>
				</li>
				<li>
					<a href="<?php echo esc_url( 'https://easyconverty.com/jpg-to-avif/' ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'JPG to AVIF Converter', 'easyconverty-image-optimizer' ); ?>
					</a>
				</li>
				<li>
					<a href="<?php echo esc_url( 'https://easyconverty.com/all-tools/' ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Browse All Free Tools on EasyConverty.com', 'easyconverty-image-optimizer' ); ?>
					</a>
				</li>
			</ul>
		</div>
	<?php endif; ?>
</div>
