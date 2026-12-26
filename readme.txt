=== EasyConverty Image Optimizer ===
Contributors: nmahd
Tags: image optimizer, webp, avif, image compression, metadata
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Convert JPG and PNG images to WebP or AVIF, resize large uploads, and strip EXIF/XMP/C2PA metadata locally in your browser with zero external APIs.

== Description ==

EasyConverty Image Optimizer reduces image file sizes directly inside your browser before or after uploading to the WordPress Media Library. No images are sent to third-party servers, and no API keys or paid credits are required.

= Key Features =

* **Optimize on Upload:** Automatically converts JPG and PNG uploads to WebP (via browser Canvas), AVIF (via locally bundled WebAssembly), or keeps the original format with compression.
* **Browser-Side Bulk Optimizer:** Processes existing Media Library JPG and PNG images in small batches (5 per batch) with pause, resume, and retry controls.
* **Max-Width Resizing:** Proportionally scales down oversized images to your configured maximum width without upscaling smaller images.
* **Quality Control:** Adjustable compression quality slider (10% to 100%).
* **Metadata Stripper:** Removes parsed JPEG APP1 (EXIF and XMP), APP2/APP11 (JUMBF/C2PA), and COM comment segments, as well as PNG `eXIf`, `tEXt`, `iTXt`, `zTXt`, and `caBX` chunks, while preserving ICC color profiles. Canvas re-encoding to WebP or AVIF also omits source EXIF and XMP metadata.
* **WordPress Media Library Integration:** Saves all optimized files through native WordPress upload and attachment APIs so thumbnails and metadata stay intact. Defaults to non-destructive mode (creates an optimized copy) with an optional replace-original setting.

= Privacy and External Services =

This plugin makes no external requests. All image conversion, resizing, metadata stripping, and WebAssembly encoding run locally in your browser using files bundled inside this plugin. No telemetry, analytics, or tracking data is collected.

= Source Code and Third-Party Libraries =

The unminified source code and reproducible build scripts are publicly available on GitHub:
https://github.com/nmahd/easyconverty-image-optimizer

To reproduce the built JavaScript bundles and vendor WASM files from source:

`npm ci && npm run build`

Bundled third-party library:

* **@jsquash/avif** (version `2.1.1`) — Single-threaded AVIF WebAssembly encoder (`assets/vendor/avif/avif_enc.wasm`, built from Google Squoosh / `libaom`).
  * License: Apache-2.0 (`libaom` codec: BSD-2-Clause)
  * Source: https://github.com/jamsinclair/jSquash

See `THIRD-PARTY.md` in the public GitHub repository for complete license and build details.

== Installation ==

1. Upload the `easyconverty-image-optimizer` folder to the `/wp-content/plugins/` directory, or install the plugin directly from the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Media -> Image Optimizer** to configure your output format, quality, max width, and metadata preferences, or run the Bulk Optimizer tab.

== Frequently Asked Questions ==

= Does this plugin upload my images to EasyConverty servers? =

No. All image processing runs locally inside your browser tab using the HTML5 Canvas API and a locally bundled AVIF WebAssembly encoder.

= What metadata does the metadata stripper remove? =

For JPEG files, it removes parsed APP1 (EXIF and XMP), APP2/APP11 JUMBF/C2PA manifests, and COM comment segments while preserving ICC color profiles. For PNG files, it removes `eXIf`, `tEXt`, `iTXt`, `zTXt`, and `caBX` chunks. When converting to WebP or AVIF via Canvas, source EXIF/XMP blocks are not copied into the output. It does not claim to remove hidden steganographic watermarks or guarantee anonymity.

= Why is AVIF encoding slower than WebP? =

AVIF uses a more complex compression algorithm running locally in single-threaded WebAssembly (`avif_enc.wasm`). WebP uses your browser's native Canvas encoder and is significantly faster for large batches.

= Does bulk optimization overwrite my original images? =

By default, bulk optimization is non-destructive and creates a new optimized image in your Media Library so existing post URLs remain unaffected. You can enable in-place replacement in **Media -> Image Optimizer -> Settings** if you prefer.

== Screenshots ==

1. EasyConverty Image Optimizer settings screen with output format, quality slider, max width, and metadata options.
2. Browser-side Bulk Optimizer processing Media Library images in small batches.
3. Media Library list view showing optimization format and byte savings per attachment.

== Changelog ==

= 1.0.0 =
* Initial release.
* Added browser-side optimize-on-upload for JPG and PNG images (WebP via Canvas, AVIF via locally bundled `@jsquash/avif` 2.1.1 WASM).
* Added small-batch browser-side Bulk Optimizer with pause, resume, and retry states.
* Added pure-JS JPEG/PNG metadata stripper (EXIF, XMP, JUMBF/C2PA, COM, PNG text chunks).
* Added Media Library optimization savings column and clean uninstall routine.
