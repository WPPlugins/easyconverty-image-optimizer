/**
 * Local single-threaded AVIF WASM encoder wrapper.
 *
 * Uses @jsquash/avif's single-threaded avif_enc.js + locally bundled avif_enc.wasm
 * so encoding works in standard WordPress Admin environments without COOP/COEP headers.
 */

import avifEncFactory from '@jsquash/avif/codec/enc/avif_enc.js';

let cachedModulePromise = null;

/**
 * Lazily initialize the local AVIF WASM module.
 *
 * @param {string} wasmUrl Local plugin URL to assets/vendor/avif/avif_enc.wasm.
 * @returns {Promise<object>}
 */
function getAvifModule(wasmUrl) {
	if (!cachedModulePromise) {
		cachedModulePromise = avifEncFactory({
			noInitialRun: true,
			locateFile: () => wasmUrl,
		}).catch((err) => {
			cachedModulePromise = null;
			throw err;
		});
	}
	return cachedModulePromise;
}

/**
 * Encode ImageData into an AVIF Blob locally in browser memory.
 *
 * @param {ImageData} imageData
 * @param {number} quality 10-100
 * @param {string} wasmUrl Local URL to avif_enc.wasm
 * @returns {Promise<Blob>}
 */
export async function encodeAvif(imageData, quality, wasmUrl) {
	if (!wasmUrl) {
		throw new Error('Missing local AVIF WASM URL.');
	}

	const clampedQuality = Math.max(10, Math.min(100, Math.round(quality)));
	const module = await getAvifModule(wasmUrl);

	const options = {
		quality: clampedQuality,
		qualityAlpha: -1,
		denoiseLevel: 0,
		tileColsLog2: 0,
		tileRowsLog2: 0,
		speed: 6,
		subsample: 1,
		chromaDeltaQ: false,
		sharpness: 0,
		tune: 0,
		enableSharpYUV: false,
		bitDepth: 8,
		lossless: false,
	};

	const encoded = module.encode(
		new Uint8Array(imageData.data.buffer),
		imageData.width,
		imageData.height,
		options
	);

	if (!encoded || encoded.byteLength === 0) {
		throw new Error('AVIF WASM encoding failed.');
	}

	return new Blob([encoded], { type: 'image/avif' });
}
