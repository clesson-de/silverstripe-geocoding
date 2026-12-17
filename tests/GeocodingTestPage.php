<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Geocoding\Tests;

use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Dev\TestOnly;

/**
 * Isolated page class for Elemental integration checks.
 *
 * @package Clesson\Silverstripe\Geocoding
 * @subpackage Tests
 */
class GeocodingTestPage extends SiteTree implements TestOnly
{
    /** @var string */
    private static string $table_name = 'Geocoding_TestPage';
}
