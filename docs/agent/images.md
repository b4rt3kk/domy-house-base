# Image processing

- `Base\Image::setBody()` derives MIME type and dimensions from binary content; optional EXIF metadata must never prevent a valid image from loading.
- Prefer the MIME reported by `getimagesizefromstring()` for image bodies. The system `fileinfo` database can classify valid GD-generated WebP bodies as `application/octet-stream`, which would select the wrong encoder and fail validation on a subsequent resize.
- Call `exif_read_data()` only for JPEG and TIFF bodies. PHP emits warnings or returns failure for valid formats such as WebP and PNG, so those formats use an empty metadata array.
- Sprawdzenie obrazu wymaga dodatnich wymiarów i typu obrazu z nagłówka oraz rozpoznania przez fileinfo. Dla WebP zidentyfikowanego przez fileinfo jako dane binarne sprawdzaj dodatkowo sygnaturę kontenera. Rozszerzenie pliku tymczasowego pochodzi z typu obrazu rozpoznanego przez PHP.
- GD resizing preserves the source MIME type. Runtime images that consume this library must compile GD with the codecs they serve, especially JPEG and WebP.
- Validate WebP changes with a generated WebP body passed through `setBody()` and `resizeImage()`, asserting both the resulting MIME type and dimensions.
- `resizeImage()` accepts an optional integer `quality` from 0 to 100 for JPEG and WebP encoders. Keep the encoder default when it is omitted, reject values outside that range, and preserve transparency for PNG/WebP output.

- Upload temporary filenames commonly have no extension. `setLocation()` must tolerate a missing `pathinfo()['extension']` and derive the extension from the detected image MIME. An undefined-key warning is converted to HTTP 500 by the API error handler even for a valid image. Regression check: `php tests/image-upload.php <consumer-vendor-autoload.php>` uses generated WebP, PNG and JPEG files with and without extensions and converts unsuppressed PHP warnings to exceptions.

Obrazy GD w PHP 8 są obiektami. Po zakończeniu skalowania PHP zwalnia je
wraz z ostatnią referencją. `imagedestroy()` jest przestarzałe od PHP 8.5.
Sprawdzaj wymiary, MIME oraz diagnostykę przy skalowaniu w docelowym PHP.
