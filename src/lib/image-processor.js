/**
 * Local browser-side image resize, metadata stripping, and WebP/AVIF encoding pipeline.
 * All operations execute strictly in browser memory with proper Blob URL cleanup.
 */

import { stripImageMetadata } from './metadata-stripper.js';
import { encodeAvif } from './avif-encoder.js';

/**
 * Replace a filename's extension cleanly.
 *
 * @param {string} filename
 * @param {string} newExt Extension without leading dot.
 * @returns {string}
 */
export function replaceExtension(filename, newExt) {
	const safeName = (filename || 'image').replace(/\.[^/.]+$/, '');
	return `${safeName}.${newExt}`;
}

/**
 * Decode a Blob into an HTMLImageElement and guarantee Object URL cleanup.
 *
 * @param {Blob} blob
 * @returns {Promise<HTMLImageElement>}
 */
function loadImageFromBlob(blob) {
	return new Promise((resolve, reject) => {
		const objectUrl = URL.createObjectURL(blob);
		const img = new Image();

		img.onload = () => {
			URL.revokeObjectURL(objectUrl);
			resolve(img);
		};

		img.onerror = () => {
			URL.revokeObjectURL(objectUrl);
			reject(new Error('Failed to decode image in browser.'));
		};

		img.src = objectUrl;
	});
}

/**
 * Encode an HTMLCanvasElement to a Blob.
 *
 * @param {HTMLCanvasElement} canvas
 * @param {string} mimeType
 * @param {number} quality 0..1
 * @returns {Promise<Blob>}
 */
function canvasToBlob(canvas, mimeType, quality) {
	return new Promise((resolve, reject) => {
		canvas.toBlob(
			(blob) => {
				if (!blob) {
					reject(new Error(`Browser Canvas failed to encode ${mimeType}.`));
					return;
				}
				resolve(blob);
			},
			mimeType,
			quality
		);
	});
}

/**
 * Optimize a JPG or PNG Blob/File locally in the browser.
 *
 * @param {Blob} inputBlob
 * @param {string} originalFilename
 * @param {object} options
 * @param {'webp'|'avif'|'original'} options.targetFormat
 * @param {number} options.quality 10-100
 * @param {number} options.maxWidth 0 to disable resizing
 * @param {boolean} options.stripMetadata
 * @param {string} options.avifWasmUrl
 * @returns {Promise<{ blob: Blob, filename: string, mime: string, format: string, originalSize: number, optimizedSize: number, skippedLarger: boolean }>}
 */
export async function optimizeImageBlob(inputBlob, originalFilename, options) {
	const originalSize = inputBlob.size;
	const inputMime = inputBlob.type || 'image/jpeg';
	const targetFormat = options.targetFormat || 'webp';
	const quality = Math.max(10, Math.min(100, Number(options.quality) || 82));
	const maxWidth = Math.max(0, Number(options.maxWidth) || 0);
	const shouldStrip = Boolean(options.stripMetadata);

	const img = await loadImageFromBlob(inputBlob);
	let targetWidth = img.naturalWidth;
	let targetHeight = img.naturalHeight;
	let wasResized = false;

	if (maxWidth > 0 && targetWidth > maxWidth) {
		const ratio = maxWidth / targetWidth;
		targetWidth = maxWidth;
		targetHeight = Math.max(1, Math.round(targetHeight * ratio));
		wasResized = true;
	}

	// Fast path: keeping original format without resizing, only stripping metadata on PNG.
	if (targetFormat === 'original' && !wasResized && inputMime === 'image/png') {
		if (!shouldStrip) {
			return {
				blob: inputBlob,
				filename: originalFilename,
				mime: inputMime,
				format: 'png',
				originalSize,
				optimizedSize: originalSize,
				skippedLarger: false,
			};
		}
		const stripped = stripImageMetadata(await inputBlob.arrayBuffer());
		const strippedBlob = new Blob([stripped.buffer], { type: 'image/png' });
		return {
			blob: strippedBlob,
			filename: originalFilename,
			mime: 'image/png',
			format: 'png',
			originalSize,
			optimizedSize: strippedBlob.size,
			skippedLarger: false,
		};
	}

	const canvas = document.createElement('canvas');
	canvas.width = targetWidth;
	canvas.height = targetHeight;

	const ctx = canvas.getContext('2d');
	if (!ctx) {
		throw new Error('2D Canvas context unavailable in this browser.');
	}
	ctx.drawImage(img, 0, 0, targetWidth, targetHeight);

	let outputBlob;
	let outputMime;
	let outputExt;
	let outputFormat;

	if (targetFormat === 'avif') {
		const imageData = ctx.getImageData(0, 0, targetWidth, targetHeight);
		outputBlob = await encodeAvif(imageData, quality, options.avifWasmUrl);
		outputMime = 'image/avif';
		outputExt = 'avif';
		outputFormat = 'avif';
	} else if (targetFormat === 'webp') {
		outputBlob = await canvasToBlob(canvas, 'image/webp', quality / 100);
		outputMime = 'image/webp';
		outputExt = 'webp';
		outputFormat = 'webp';
	} else if (inputMime === 'image/png') {
		outputBlob = await canvasToBlob(canvas, 'image/png', 1);
		outputMime = 'image/png';
		outputExt = 'png';
		outputFormat = 'png';
	} else {
		outputBlob = await canvasToBlob(canvas, 'image/jpeg', quality / 100);
		outputMime = 'image/jpeg';
		outputExt = 'jpg';
		outputFormat = 'jpeg';
	}

	// Explicitly run binary metadata stripper on JPEG/PNG outputs if requested.
	if (shouldStrip && (outputMime === 'image/jpeg' || outputMime === 'image/png')) {
		const stripped = stripImageMetadata(await outputBlob.arrayBuffer());
		outputBlob = new Blob([stripped.buffer], { type: outputMime });
	}

	// If not resizing and the output grew larger than the input, keep the original (or metadata-stripped original).
	if (!wasResized && outputBlob.size >= originalSize && targetFormat === 'original') {
		if (shouldStrip) {
			const strippedOrig = stripImageMetadata(await inputBlob.arrayBuffer());
			const strippedOrigBlob = new Blob([strippedOrig.buffer], { type: inputMime });
			return {
				blob: strippedOrigBlob,
				filename: originalFilename,
				mime: inputMime,
				format: inputMime === 'image/png' ? 'png' : 'jpeg',
				originalSize,
				optimizedSize: strippedOrigBlob.size,
				skippedLarger: false,
			};
		}
		return {
			blob: inputBlob,
			filename: originalFilename,
			mime: inputMime,
			format: inputMime === 'image/png' ? 'png' : 'jpeg',
			originalSize,
			optimizedSize: originalSize,
			skippedLarger: true,
		};
	}

	return {
		blob: outputBlob,
		filename: replaceExtension(originalFilename, outputExt),
		mime: outputMime,
		format: outputFormat,
		originalSize,
		optimizedSize: outputBlob.size,
		skippedLarger: false,
	};
}
