<?php

namespace Odigos;

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
use Odigos\Symfony\Polyfill\Uuid as p;
if (\extension_loaded('uuid')) {
    return;
}
if (\PHP_VERSION_ID >= 80000) {
    return require __DIR__ . '/bootstrap80.php';
}
if (!\defined('Odigos\\UUID_VARIANT_NCS')) {
    \define('Odigos\\UUID_VARIANT_NCS', 0);
}
if (!\defined('Odigos\\UUID_VARIANT_DCE')) {
    \define('Odigos\\UUID_VARIANT_DCE', 1);
}
if (!\defined('Odigos\\UUID_VARIANT_MICROSOFT')) {
    \define('Odigos\\UUID_VARIANT_MICROSOFT', 2);
}
if (!\defined('Odigos\\UUID_VARIANT_OTHER')) {
    \define('Odigos\\UUID_VARIANT_OTHER', 3);
}
if (!\defined('Odigos\\UUID_TYPE_DEFAULT')) {
    \define('Odigos\\UUID_TYPE_DEFAULT', 0);
}
if (!\defined('Odigos\\UUID_TYPE_TIME')) {
    \define('Odigos\\UUID_TYPE_TIME', 1);
}
if (!\defined('Odigos\\UUID_TYPE_MD5')) {
    \define('Odigos\\UUID_TYPE_MD5', 3);
}
if (!\defined('Odigos\\UUID_TYPE_DCE')) {
    \define('Odigos\\UUID_TYPE_DCE', 4);
    // Deprecated alias
}
if (!\defined('Odigos\\UUID_TYPE_NAME')) {
    \define('Odigos\\UUID_TYPE_NAME', 1);
    // Deprecated alias
}
if (!\defined('Odigos\\UUID_TYPE_RANDOM')) {
    \define('Odigos\\UUID_TYPE_RANDOM', 4);
}
if (!\defined('Odigos\\UUID_TYPE_SHA1')) {
    \define('Odigos\\UUID_TYPE_SHA1', 5);
}
if (!\defined('Odigos\\UUID_TYPE_NULL')) {
    \define('Odigos\\UUID_TYPE_NULL', -1);
}
if (!\defined('Odigos\\UUID_TYPE_INVALID')) {
    \define('Odigos\\UUID_TYPE_INVALID', -42);
}
if (!\function_exists('uuid_create') && !\function_exists('Odigos\uuid_create')) {
    function uuid_create($uuid_type = \Odigos\UUID_TYPE_DEFAULT)
    {
        return p\Uuid::uuid_create($uuid_type);
    }
}
if (!\function_exists('uuid_generate_md5') && !\function_exists('Odigos\uuid_generate_md5')) {
    function uuid_generate_md5($uuid_ns, $name)
    {
        return p\Uuid::uuid_generate_md5($uuid_ns, $name);
    }
}
if (!\function_exists('uuid_generate_sha1') && !\function_exists('Odigos\uuid_generate_sha1')) {
    function uuid_generate_sha1($uuid_ns, $name)
    {
        return p\Uuid::uuid_generate_sha1($uuid_ns, $name);
    }
}
if (!\function_exists('uuid_is_valid') && !\function_exists('Odigos\uuid_is_valid')) {
    function uuid_is_valid($uuid)
    {
        return p\Uuid::uuid_is_valid($uuid);
    }
}
if (!\function_exists('uuid_compare') && !\function_exists('Odigos\uuid_compare')) {
    function uuid_compare($uuid1, $uuid2)
    {
        return p\Uuid::uuid_compare($uuid1, $uuid2);
    }
}
if (!\function_exists('uuid_is_null') && !\function_exists('Odigos\uuid_is_null')) {
    function uuid_is_null($uuid)
    {
        return p\Uuid::uuid_is_null($uuid);
    }
}
if (!\function_exists('uuid_type') && !\function_exists('Odigos\uuid_type')) {
    function uuid_type($uuid)
    {
        return p\Uuid::uuid_type($uuid);
    }
}
if (!\function_exists('uuid_variant') && !\function_exists('Odigos\uuid_variant')) {
    function uuid_variant($uuid)
    {
        return p\Uuid::uuid_variant($uuid);
    }
}
if (!\function_exists('uuid_time') && !\function_exists('Odigos\uuid_time')) {
    function uuid_time($uuid)
    {
        return p\Uuid::uuid_time($uuid);
    }
}
if (!\function_exists('uuid_mac') && !\function_exists('Odigos\uuid_mac')) {
    function uuid_mac($uuid)
    {
        return p\Uuid::uuid_mac($uuid);
    }
}
if (!\function_exists('uuid_parse') && !\function_exists('Odigos\uuid_parse')) {
    function uuid_parse($uuid)
    {
        return p\Uuid::uuid_parse($uuid);
    }
}
if (!\function_exists('uuid_unparse') && !\function_exists('Odigos\uuid_unparse')) {
    function uuid_unparse($uuid)
    {
        return p\Uuid::uuid_unparse($uuid);
    }
}
