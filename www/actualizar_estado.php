<?php
/**
 * LEGACY endpoint kept as an alias of api/track.php.
 *
 * The old contract accepted id_repartidor without authentication, which let
 * anybody spoof any rider's position. It now requires the same Bearer token
 * as api/track.php and ignores id_repartidor from the body.
 */
require __DIR__ . '/api/track.php';
