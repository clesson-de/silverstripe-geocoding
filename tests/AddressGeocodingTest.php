<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Geocoding\Tests;

use Clesson\Silverstripe\Geocoding\Models\Address;
use ReflectionMethod;
use SilverStripe\Dev\SapphireTest;

/**
 * Verifies that the geocoding service is only asked when the address requires it.
 *
 * @package Clesson\Silverstripe\Geocoding
 * @subpackage Tests
 */
class AddressGeocodingTest extends SapphireTest
{
    protected $usesDatabase = true;

    /**
     * A new address and an address without coordinates need a request.
     */
    public function testMissingCoordinatesNeedGeocoding(): void
    {
        $this->assertTrue($this->needsGeocoding(Address::create()));
    }

    /**
     * Saving an unrelated change must not use up the quota of the service.
     */
    public function testOnlyChangedAddressFieldsNeedGeocoding(): void
    {
        // Without a city nothing is requested while the record is written
        $address = Address::create(['AddressLine1' => 'Main Street 1']);
        $address->GeoCoordinatesLatitude = 48.1;
        $address->GeoCoordinatesLongitude = 11.5;
        $id = $address->write();

        $address = Address::get()->byID($id);
        $address->Name = 'Office';
        $this->assertFalse($this->needsGeocoding($address));

        $address->City = 'Munich';
        $this->assertTrue($this->needsGeocoding($address));
    }

    /**
     * Calls the private check of the model.
     */
    private function needsGeocoding(Address $address): bool
    {
        return (new ReflectionMethod(Address::class, 'needsGeocoding'))->invoke($address);
    }
}
