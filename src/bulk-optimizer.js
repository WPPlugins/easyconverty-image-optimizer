/**
 * Admin settings UI helper and browser-side bulk image optimizer.
 *
 * Processes Media Library images in small batches (5 per page) locally in the browser
 * and saves results via authenticated WordPress REST endpoints (/ecio/v1/*).
 */

import { optimizeImageBlob } from './lib/image-processor.js';

const BATCH_SIZE = 5;

/**
 * Format bytes as a human-readable string.
 *
 * @param {number} bytes
 * @returns {string}
 */
function formatBytes(bytes) {
	if (!bytes || bytes <= 0) {
		return '0 KB';
	}
	if (bytes < 1024) {
		return `${bytes} B`;
	}
	if (bytes < 1024 * 1024) {
		return `${(bytes / 1024).toFixed(1)} KB`;
	}
	return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

/**
 * Sync the quality range slider display on the Settings tab.
 */
function initSettingsSlider() {
	const range = document.getElementById('ecio_quality');
	const output = document.getElementById('ecio_quality_value');
	if (!range || !output) {
		return;
	}
	range.addEventListener('input', () => {
		output.textContent = `${range.value}%`;
	});
}

/**
 * Initialize the browser-side Bulk Optimizer tab.
 */
function initBulkOptimizer() {
	const app = document.getElementById('ecio-bulk-app');
	const config = window.ecioConfig;
	if (!app || !config) {
		return;
	}

	const startBtn = document.getElementById('ecio-bulk-start');
	const pauseBtn = document.getElementById('ecio-bulk-pause');
	const retryBtn = document.getElementById('ecio-bulk-retry');
	const progressFill = document.getElementById('ecio-progress-fill');
	const statusEl = document.getElementById('ecio-bulk-status');
	const processedEl = document.getElementById('ecio-stat-processed');
	const savedEl = document.getElementById('ecio-stat-saved');
	const logEl = document.getElementById('ecio-bulk-log');

	const state = {
		running: false,
		paused: false,
		total: 0,
		processed: 0,
		totalSavedBytes: 0,
		page: 1,
		failedIds: new Set(),
	};

	function setStatus(text, isError = false) {
		statusEl.textContent = text;
		statusEl.classList.toggle('ecio-status-error', isError);
	}

	function appendLog(message, variant = 'info') {
		const li = document.createElement('li');
		li.className = `ecio-log-item ecio-log-${variant}`;
		li.textContent = message;
		logEl.prepend(li);
	}

	function updateStats() {
		processedEl.textContent = `${state.processed} / ${state.total}`;
		savedEl.textContent = formatBytes(state.totalSavedBytes);
		const pct = state.total > 0 ? Math.min(100, Math.round((state.processed / state.total) * 100)) : 0;
		progressFill.style.width = `${pct}%`;
	}

	async function fetchNextBatch(page) {
		const url = `${config.restUrl}/attachments?page=${page}&per_page=${BATCH_SIZE}`;
		const response = await fetch(url, {
			method: 'GET',
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': config.nonce,
			},
		});

		if (!response.ok) {
			throw new Error(`HTTP ${response.status} while loading attachments.`);
		}
		return response.json();
	}

	async function optimizeSingleItem(item) {
		const imageResp = await fetch(item.url, { credentials: 'same-origin' });
		if (!imageResp.ok) {
			throw new Error(`Could not read ${item.filename} (HTTP ${imageResp.status}).`);
		}
		const sourceBlob = await imageResp.blob();

		if (config.settings.targetFormat === 'avif') {
			setStatus(`${config.i18n.avifLoading} (${item.filename})`);
		} else {
			setStatus(`${config.i18n.processing} (${item.filename})`);
		}

		const result = await optimizeImageBlob(sourceBlob, item.filename, {
			targetFormat: config.settings.targetFormat,
			quality: config.settings.quality,
			maxWidth: config.settings.maxWidth,
			stripMetadata: config.settings.stripMetadata,
			avifWasmUrl: config.avifWasmUrl,
		});

		const formData = new FormData();
		formData.append('attachment_id', String(item.id));
		formData.append('target_format', result.format);
		formData.append('original_size', String(result.originalSize));
		formData.append('replace_original', config.settings.bulkReplaceOriginal ? '1' : '0');
		formData.append('file', result.blob, result.filename);

		const saveResp = await fetch(`${config.restUrl}/optimize`, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': config.nonce,
			},
			body: formData,
		});

		const saveJson = await saveResp.json();
		if (!saveResp.ok || !saveJson.success) {
			throw new Error(saveJson.message || `Failed to save ${item.filename}.`);
		}

		return saveJson;
	}

	async function runLoop() {
		state.running = true;
		state.paused = false;
		startBtn.disabled = true;
		pauseBtn.disabled = false;
		pauseBtn.textContent = config.i18n.pause;
		retryBtn.hidden = true;

		try {
			while (state.running && !state.paused) {
				setStatus(config.i18n.loadingQueue);
				const batch = await fetchNextBatch(state.page);

				if (state.total === 0) {
					state.total = batch.total || 0;
					updateStats();
				}

				if (!batch.items || batch.items.length === 0) {
					state.running = false;
					if (state.processed === 0) {
						setStatus(config.i18n.noImagesFound);
					} else {
						progressFill.style.width = '100%';
						setStatus(config.i18n.completed);
					}
					break;
				}

				const pendingItems = batch.items.filter((item) => !state.failedIds.has(item.id));
				if (pendingItems.length === 0) {
					if (state.page < (batch.total_pages || 1)) {
						state.page += 1;
						continue;
					}
					state.running = false;
					progressFill.style.width = '100%';
					setStatus(config.i18n.completed);
					break;
				}

				for (const item of pendingItems) {
					if (!state.running || state.paused) {
						break;
					}

					try {
						const saved = await optimizeSingleItem(item);
						state.processed += 1;
						state.totalSavedBytes += Number(saved.saved_bytes || 0);
						updateStats();

						appendLog(
							`${item.filename}: ${formatBytes(saved.original_size)} -> ${formatBytes(saved.optimized_size)} (${config.i18n.saved} ${formatBytes(saved.saved_bytes)})`,
							'success'
						);
					} catch (itemErr) {
						state.failedIds.add(item.id);
						state.processed += 1;
						updateStats();
						appendLog(`${item.filename}: ${config.i18n.errorPrefix} ${itemErr.message}`, 'error');
					}
				}
			}
		} catch (batchErr) {
			state.running = false;
			setStatus(`${config.i18n.errorPrefix} ${batchErr.message}`, true);
			retryBtn.hidden = false;
		} finally {
			if (!state.running) {
				startBtn.disabled = false;
				pauseBtn.disabled = true;
			}
		}
	}

	startBtn.addEventListener('click', () => {
		state.total = 0;
		state.processed = 0;
		state.totalSavedBytes = 0;
		state.page = 1;
		state.failedIds.clear();
		logEl.textContent = '';
		updateStats();
		runLoop();
	});

	pauseBtn.addEventListener('click', () => {
		if (!state.running) {
			return;
		}
		if (!state.paused) {
			state.paused = true;
			pauseBtn.textContent = config.i18n.resume;
			setStatus(config.i18n.paused);
		} else {
			runLoop();
		}
	});

	retryBtn.addEventListener('click', () => {
		runLoop();
	});
}

function boot() {
	initSettingsSlider();
	initBulkOptimizer();
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', boot);
} else {
	boot();
}
