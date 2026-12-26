/**
 * Pure JavaScript binary metadata stripper for JPEG and PNG files.
 *
 * Explicitly strips only the parsed segments below:
 * - JPEG: APP1 (EXIF / XMP), APP2 JUMBF/C2PA (preserves ICC_PROFILE), APP11 (JUMBF / C2PA), COM (comments).
 * - PNG:  eXIf, tEXt, iTXt, zTXt, caBX (C2PA). Preserves critical and color-profile chunks (IHDR, PLTE, tRNS, iCCP, sRGB, gAMA, IDAT, IEND).
 */

const PNG_SIGNATURE = new Uint8Array([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]);
const PNG_STRIP_CHUNKS = new Set(['eXIf', 'tEXt', 'iTXt', 'zTXt', 'caBX']);

/**
 * Read ASCII string from a Uint8Array slice.
 *
 * @param {Uint8Array} bytes
 * @param {number} start
 * @param {number} length
 * @returns {string}
 */
function readAscii(bytes, start, length) {
	let out = '';
	const end = Math.min(bytes.length, start + length);
	for (let i = start; i < end; i++) {
		out += String.fromCharCode(bytes[i]);
	}
	return out;
}

/**
 * Check whether bytes start with the PNG file signature.
 *
 * @param {Uint8Array} bytes
 * @returns {boolean}
 */
export function isPng(bytes) {
	if (bytes.length < 8) {
		return false;
	}
	for (let i = 0; i < 8; i++) {
		if (bytes[i] !== PNG_SIGNATURE[i]) {
			return false;
		}
	}
	return true;
}

/**
 * Check whether bytes start with the JPEG SOI marker (FF D8).
 *
 * @param {Uint8Array} bytes
 * @returns {boolean}
 */
export function isJpeg(bytes) {
	return bytes.length >= 2 && bytes[0] === 0xff && bytes[1] === 0xd8;
}

/**
 * Strip EXIF, XMP, JUMBF/C2PA, and COM markers from a JPEG byte array.
 * Preserves ICC_PROFILE (APP2) and all image scan data.
 *
 * @param {Uint8Array} bytes
 * @returns {{ buffer: Uint8Array, removedBlocks: string[] }}
 */
export function stripJpegMetadata(bytes) {
	if (!isJpeg(bytes)) {
		return { buffer: bytes, removedBlocks: [] };
	}

	const chunks = [bytes.subarray(0, 2)]; // SOI
	const removedBlocks = [];
	let offset = 2;

	while (offset < bytes.length) {
		if (bytes[offset] !== 0xff) {
			// Unexpected alignment; keep remainder untouched to avoid corruption.
			chunks.push(bytes.subarray(offset));
			break;
		}

		// Skip fill 0xFF bytes.
		let markerOffset = offset + 1;
		while (markerOffset < bytes.length && bytes[markerOffset] === 0xff) {
			markerOffset++;
		}
		if (markerOffset >= bytes.length) {
			chunks.push(bytes.subarray(offset));
			break;
		}

		const marker = bytes[markerOffset];

		// Standalone markers without length: TEM (0x01), RST0-RST7 (0xD0-0xD7), SOI (0xD8), EOI (0xD9).
		if (marker === 0x01 || (marker >= 0xd0 && marker <= 0xd9)) {
			const nextOffset = markerOffset + 1;
			chunks.push(bytes.subarray(offset, nextOffset));
			offset = nextOffset;
			if (marker === 0xd9) {
				break;
			}
			continue;
		}

		// Start of Scan (0xDA): copy everything from SOS to end of file intact.
		if (marker === 0xda) {
			chunks.push(bytes.subarray(offset));
			break;
		}

		if (markerOffset + 2 >= bytes.length) {
			chunks.push(bytes.subarray(offset));
			break;
		}

		const segmentLength = (bytes[markerOffset + 1] << 8) | bytes[markerOffset + 2];
		const segmentEnd = markerOffset + 1 + segmentLength;

		if (segmentLength < 2 || segmentEnd > bytes.length) {
			chunks.push(bytes.subarray(offset));
			break;
		}

		const payloadStart = markerOffset + 3;
		const payloadHeader = readAscii(bytes, payloadStart, 16);

		let shouldStrip = false;
		let blockLabel = '';

		if (marker === 0xe1) {
			// APP1: EXIF or XMP.
			shouldStrip = true;
			blockLabel = payloadHeader.startsWith('Exif') ? 'JPEG:APP1:EXIF' : 'JPEG:APP1:XMP';
		} else if (marker === 0xeb) {
			// APP11: JUMBF / C2PA.
			shouldStrip = true;
			blockLabel = 'JPEG:APP11:JUMBF/C2PA';
		} else if (marker === 0xe2) {
			// APP2: Preserve ICC_PROFILE; strip JUMBF/C2PA if present.
			if (!payloadHeader.startsWith('ICC_PROFILE') && (payloadHeader.includes('JUMBF') || payloadHeader.toLowerCase().includes('c2pa'))) {
				shouldStrip = true;
				blockLabel = 'JPEG:APP2:C2PA';
			}
		} else if (marker === 0xfe) {
			// COM: Comment marker.
			shouldStrip = true;
			blockLabel = 'JPEG:COM';
		}

		if (shouldStrip) {
			removedBlocks.push(blockLabel);
		} else {
			chunks.push(bytes.subarray(offset, segmentEnd));
		}

		offset = segmentEnd;
	}

	const totalLength = chunks.reduce((sum, part) => sum + part.length, 0);
	const output = new Uint8Array(totalLength);
	let writePos = 0;
	for (const part of chunks) {
		output.set(part, writePos);
		writePos += part.length;
	}

	return { buffer: output, removedBlocks };
}

/**
 * Strip eXIf, tEXt, iTXt, zTXt, and caBX (C2PA) chunks from a PNG byte array.
 *
 * @param {Uint8Array} bytes
 * @returns {{ buffer: Uint8Array, removedBlocks: string[] }}
 */
export function stripPngMetadata(bytes) {
	if (!isPng(bytes)) {
		return { buffer: bytes, removedBlocks: [] };
	}

	const chunks = [bytes.subarray(0, 8)]; // PNG signature
	const removedBlocks = [];
	const view = new DataView(bytes.buffer, bytes.byteOffset, bytes.byteLength);
	let offset = 8;

	while (offset + 12 <= bytes.length) {
		const dataLength = view.getUint32(offset, false);
		const chunkType = readAscii(bytes, offset + 4, 4);
		const chunkEnd = offset + 12 + dataLength;

		if (chunkEnd > bytes.length) {
			// Truncated chunk; preserve remaining bytes safely.
			chunks.push(bytes.subarray(offset));
			break;
		}

		if (PNG_STRIP_CHUNKS.has(chunkType)) {
			removedBlocks.push(`PNG:${chunkType}`);
		} else {
			chunks.push(bytes.subarray(offset, chunkEnd));
		}

		offset = chunkEnd;
		if (chunkType === 'IEND') {
			break;
		}
	}

	const totalLength = chunks.reduce((sum, part) => sum + part.length, 0);
	const output = new Uint8Array(totalLength);
	let writePos = 0;
	for (const part of chunks) {
		output.set(part, writePos);
		writePos += part.length;
	}

	return { buffer: output, removedBlocks };
}

/**
 * Strip parsed metadata blocks from a JPEG or PNG ArrayBuffer.
 *
 * @param {ArrayBuffer} arrayBuffer
 * @returns {{ buffer: Uint8Array, removedBlocks: string[] }}
 */
export function stripImageMetadata(arrayBuffer) {
	const bytes = new Uint8Array(arrayBuffer);
	if (isJpeg(bytes)) {
		return stripJpegMetadata(bytes);
	}
	if (isPng(bytes)) {
		return stripPngMetadata(bytes);
	}
	return { buffer: bytes, removedBlocks: [] };
}
