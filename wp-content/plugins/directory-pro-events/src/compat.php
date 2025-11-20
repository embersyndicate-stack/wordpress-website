<?php

declare(strict_types=1);

if ( version_compare( PHP_VERSION, '8.2', '>=' ) ) {
    // allow dynamic properties for plugin main classes to avoid deprecation warnings

    class DPRO_Compat_Shim {}
}
