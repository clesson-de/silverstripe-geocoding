<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Geocoding\Tests;

use Clesson\JsonLd\Services\JsonLdCollector;
use Clesson\Silverstripe\Geocoding\Elements\ElementMapView;
use Clesson\Silverstripe\Geocoding\Models\Address;
use Clesson\Silverstripe\Geocoding\Models\ElementMapViewAddress;
use DNADesign\Elemental\Extensions\ElementalPageExtension;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Versioned\Versioned;

/**
 * Checks the optional schema.org nodes of the map element (clesson-de/silverstripe-json-ld).
 *
 * @package Clesson\Silverstripe\Geocoding
 * @subpackage Tests
 */
class JsonLdTest extends SapphireTest
{
    /** @var bool */
    protected $usesDatabase = true;
    /** @var array */
    protected static $extra_dataobjects = [GeocodingTestPage::class];
    /** @var array */
    protected static $required_extensions = [GeocodingTestPage::class => [ElementalPageExtension::class]];

    /** Set up the draft stage and an administrator. */
    protected function setUp(): void
    {
        parent::setUp();
        Versioned::set_stage(Versioned::DRAFT);
        $this->logInWithPermission('ADMIN');
    }

    /** A geocoded address becomes a Place with PostalAddress and GeoCoordinates. */
    public function testGeocodedAddress(): void
    {
        $page = $this->page();
        $address = $this->address([
            'Name' => 'Town hall',
            'AddressLine1' => 'Marktplatz 1',
            'AddressLine2' => 'Building B',
            'PostalCode' => '70173',
            'City' => 'Stuttgart',
            'Region' => 'BW',
            'CountryCode' => 'de',
            'GeoCoordinatesLatitude' => 48.7758,
            'GeoCoordinatesLongitude' => 9.1829,
        ]);
        $this->mapElement($page, [$address]);

        $node = $this->onlyNode($page);

        self::assertSame('Place', $node['@type']);
        self::assertStringEndsWith('#place-' . $address->ID, $node['@id']);
        self::assertSame('Town hall', $node['name']);
        self::assertSame([
            '@type' => 'PostalAddress',
            'streetAddress' => 'Marktplatz 1, Building B',
            'postalCode' => '70173',
            'addressLocality' => 'Stuttgart',
            'addressRegion' => 'BW',
            'addressCountry' => 'DE',
        ], $node['address']);
        self::assertSame(['@type' => 'GeoCoordinates', 'latitude' => 48.7758, 'longitude' => 9.1829], $node['geo']);
    }

    /** An address without coordinates has no geo, an address without any data adds nothing. */
    public function testIncompleteAddresses(): void
    {
        $page = $this->page();
        $this->mapElement($page, [$this->address(['CountryCode' => '']), $this->address(['City' => 'Ulm'])]);

        $node = $this->onlyNode($page);

        self::assertArrayNotHasKey('geo', $node);
        self::assertArrayNotHasKey('name', $node);
        self::assertSame(['@type' => 'PostalAddress', 'addressLocality' => 'Ulm'], $node['address']);
    }

    /** Inactive entries and entries without marker are not shown on the map and are skipped. */
    public function testHiddenEntriesAreSkipped(): void
    {
        $page = $this->page();
        $element = $this->mapElement($page, [$this->address(['City' => 'Ulm'])]);
        foreach ([['Active' => false], ['ShowMarker' => false]] as $flags) {
            $entry = $element->MapAddresses()->first();
            $entry->update($flags + ['Active' => true, 'ShowMarker' => true])->write();
            self::assertTrue(JsonLdCollector::singleton()->collect($page)->isEmpty());
        }
    }

    /** The same address on two map elements results in one node. */
    public function testSameAddressIsMerged(): void
    {
        $page = $this->page();
        $address = $this->address(['City' => 'Ulm']);
        $this->mapElement($page, [$address]);
        $this->mapElement($page, [$address]);

        self::assertStringEndsWith('#place-' . $address->ID, $this->onlyNode($page)['@id']);
    }

    /** Write a page with an elemental area. */
    private function page(): GeocodingTestPage
    {
        $page = GeocodingTestPage::create(['Title' => 'Page', 'URLSegment' => 'page']);
        $page->write();
        return $page;
    }

    /** Write an address without contacting a geocoding service (none is configured). */
    private function address(array $data): Address
    {
        $address = Address::create($data);
        $address->write();
        return $address;
    }

    /**
     * Add a map element with one active marker entry per address to the page.
     *
     * @param Address[] $addresses
     */
    private function mapElement(GeocodingTestPage $page, array $addresses): ElementMapView
    {
        $element = ElementMapView::create(['ParentID' => $page->ElementalAreaID]);
        $element->write();
        foreach ($addresses as $address) {
            ElementMapViewAddress::create(['ElementID' => $element->ID, 'AddressID' => $address->ID])->write();
        }
        return $element;
    }

    /** Return the only node of the page graph. */
    private function onlyNode(SiteTree $page): array
    {
        $nodes = JsonLdCollector::singleton()->collect($page)->getNodes();
        self::assertCount(1, $nodes);
        return $nodes[0];
    }
}
