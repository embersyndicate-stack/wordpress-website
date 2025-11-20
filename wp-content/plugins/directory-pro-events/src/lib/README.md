This folder contains a lightweight phpqrcode fallback shim that uses Google's Chart API
to generate QR code PNGs. This is intended as a compatibility shim when the full phpqrcode
library is not available on the server or hasn't been bundled into the plugin.

If you prefer offline generation or higher control, remove this file and install the full
phpqrcode library (https://sourceforge.net/projects/phpqrcode/), or contact me and I will
bundle the full library into the plugin for you.

Note: For PDF generation, FPDF is recommended. If you want FPDF bundled, tell me and I'll
include it in the next patch; otherwise the plugin will fallback to PNG generation via GD/Imagick.
