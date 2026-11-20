<?php
echo "SAPI: " . php_sapi_name() . "<br>";
echo "ffi.enable: [" . ini_get('ffi.enable') . "]<br>";
echo "FFI class exists: " . (class_exists('FFI') ? 'YES' : 'NO') . "<br>";
