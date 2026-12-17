<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Geocoding\Helpers;

use Clesson\Silverstripe\Geocoding\Models\Address;

/**
 * Builds schema.org nodes for addresses as plain arrays.
 *
 * Used by the optional JSON-LD extensions (clesson-de/silverstripe-json-ld). The helper
 * itself does not depend on that module.
 *
 * @package Clesson\Silverstripe\Geocoding
 * @subpackage Helpers
 */
class JsonLdHelper
{
    /** schema.org type of a location. */
    public const TYPE_PLACE = 'Place';

    /** schema.org type of a postal address. */
    public const TYPE_POSTAL_ADDRESS = 'PostalAddress';

    /** schema.org type of geo coordinates. */
    public const TYPE_GEO_COORDINATES = 'GeoCoordinates';

    /** Prefix of the node id fragment, followed by the address ID. */
    public const ID_PREFIX = 'place-';

    /** Separator between the two address lines in streetAddress. */
    private const STREET_SEPARATOR = ', ';

    /**
     * Returns a Place node, or an empty array if the address has neither name, postal data nor coordinates.
     *
     * @param Address $address
     * @param string $id Node @id.
     * @return array<string, mixed>
     */
    public static function placeNode(Address $address, string $id): array
    {
        if (!$address->exists()) {
            return [];
        }
        $data = self::withoutEmpty([
            'name' => (string) $address->Name,
            'address' => self::postalAddress($address),
            'geo' => self::geoCoordinates($address),
        ]);
        if ($data === []) {
            return [];
        }
        return ['@type' => self::TYPE_PLACE, '@id' => $id] + $data;
    }

    /**
     * Returns the PostalAddress of the address, or null without any postal data.
     *
     * @param Address $address
     * @return array<string, mixed>|null
     */
    private static function postalAddress(Address $address): ?array
    {
        $lines = array_filter([trim((string) $address->AddressLine1), trim((string) $address->AddressLine2)]);
        $data = self::withoutEmpty([
            'streetAddress' => implode(self::STREET_SEPARATOR, $lines),
            'postalCode' => trim((string) $address->PostalCode),
            'addressLocality' => trim((string) $address->City),
            'addressRegion' => trim((string) $address->Region),
            'addressCountry' => strtoupper(trim((string) $address->CountryCode)),
        ]);
        return $data === [] ? null : ['@type' => self::TYPE_POSTAL_ADDRESS] + $data;
    }

    /**
     * Returns the GeoCoordinates of the address, or null if it is not geocoded.
     *
     * @param Address $address
     * @return array<string, mixed>|null
     */
    private static function geoCoordinates(Address $address): ?array
    {
        $geo = $address->dbObject('GeoCoordinates');
        $latitude = $geo?->getLatitude();
        $longitude = $geo?->getLongitude();
        if ($latitude === null || $longitude === null) {
            return null;
        }
        return ['@type' => self::TYPE_GEO_COORDINATES, 'latitude' => $latitude, 'longitude' => $longitude];
    }

    /**
     * Removes null values and empty strings.
     *
     * @param array<string, mixed> $node
     * @return array<string, mixed>
     */
    private static function withoutEmpty(array $node): array
    {
        return array_filter($node, static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
