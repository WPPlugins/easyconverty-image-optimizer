/**
 * WordPress Media Uploader (Plupload) pre-upload interceptor.
 *
 * Uses a high-priority Plupload FilesAdded listener (priority 10, before WordPress's
 * default priority 0 listener) and returns false to defer WordPress's upload queue
 * until local browser-side optimization completes. This prevents ghost "uploading..."
 * placeholders and canceled async-upload.php requests.
 */

import { optimizeImageBlob } from './lib/image-processor.js';

const SUPPORTED_MIMES = new Set(['image/jpeg', 'image/png']);
const PROCESSED_FILES = new WeakSet();

/**
 * Attach local optimization hook to a Plupload uploader instance.
 *
 * @param {object} uploader Plupload Uploader instance.
 * @param {object} config   window.ecioConfig object.
 */
function attachToPlupload(uploader, config) {
	if (!uploader || uploader._ecioAttached) {
		return;
	}
	uploader._ecioAttached = true;

	uploader.bind(
		'FilesAdded',
		(up, files) => {
			const pending = files.filter((pluploadFile) => {
				const nativeFile = pluploadFile.getNative ? pluploadFile.getNative() : null;
				if (!nativeFile || PROCESSED_FILES.has(nativeFile)) {
					return false;
				}
				return SUPPORTED_MIMES.has(nativeFile.type);
			});

			if (pending.length === 0) {
				return;
			}

			// Snapshot all files from this drop/selection so mixed batches (e.g. PNG + PDF) stay intact.
			const batchFiles = files.slice();

			Promise.all(
				batchFiles.map(async (pluploadFile) => {
					const nativeFile = pluploadFile.getNative ? pluploadFile.getNative() : null;
					if (!nativeFile) {
						return null;
					}

					if (PROCESSED_FILES.has(nativeFile) || !SUPPORTED_MIMES.has(nativeFile.type)) {
						PROCESSED_FILES.add(nativeFile);
						return { pluploadFile, nextFile: nativeFile };
					}

					try {
						const result = await optimizeImageBlob(nativeFile, nativeFile.name, {
							targetFormat: config.settings.targetFormat,
							quality: config.settings.quality,
							maxWidth: config.settings.maxWidth,
							stripMetadata: config.settings.stripMetadata,
							avifWasmUrl: config.avifWasmUrl,
						});

						const optimizedFile = new File([result.blob], result.filename, {
							type: result.mime,
							lastModified: Date.now(),
						});
						PROCESSED_FILES.add(optimizedFile);

						return { pluploadFile, nextFile: optimizedFile };
					} catch (err) {
						// Fallback to original file if browser conversion fails for an edge-case image.
						PROCESSED_FILES.add(nativeFile);
						if (window.console && typeof window.console.warn === 'function') {
							window.console.warn('[EasyConverty Image Optimizer] Fallback to original upload:', err);
						}
						return { pluploadFile, nextFile: nativeFile };
					}
				})
			).then((results) => {
				for (const item of results) {
					if (!item) {
						continue;
					}
					up.removeFile(item.pluploadFile);
					up.addFile(item.nextFile, item.nextFile.name);
				}
			});

			// Stop propagation to WordPress's priority-0 FilesAdded listener until optimized files are added.
			return false;
		},
		uploader,
		10
	);
}

/**
 * Initialize upload interception on WordPress Media Library and Block Editor uploaders.
 */
function initUploadInterceptor() {
	const config = window.ecioConfig;
	if (!config || !config.settings || !config.settings.enableUploadOptimize) {
		return;
	}

	// Hook WordPress wp.Uploader (Media modal & Block Editor media uploader).
	if (window.wp && window.wp.Uploader && window.wp.Uploader.prototype) {
		const originalInit = window.wp.Uploader.prototype.init;
		window.wp.Uploader.prototype.init = function ecioPatchedInit() {
			const result = originalInit.apply(this, arguments);
			if (this.uploader) {
				attachToPlupload(this.uploader, config);
			}
			return result;
		};
	}

	// Hook classic Media -> Add New uploader (window.uploader).
	if (window.uploader && typeof window.uploader.bind === 'function') {
		attachToPlupload(window.uploader, config);
	}
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', initUploadInterceptor);
} else {
	initUploadInterceptor();
}
