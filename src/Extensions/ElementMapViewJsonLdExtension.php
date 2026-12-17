<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Geocoding\Extensions;

use Clesson\JsonLd\Models\JsonLdContext;
use Clesson\Silverstripe\Geocoding\Elements\ElementMapView;
use Clesson\Silverstripe\Geocoding\Helpers\JsonLdHelper;
use Clesson\Silverstripe\Geocoding\Models\ElementMapViewAddress;
use SilverStripe\Core\Extension;

/**
 * Adds one Place node per address that the map element shows as a marker.
 *
 * The @id is based on the address, so the same address on several map elements results in
 * one node. Only registered if clesson-de/silverstripe-json-ld is installed.
 *
 * @package Clesson\Silverstripe\Geocoding
 * @subpackage Extensions
 * @extends Extension<ElementMapView>
 */
class ElementMapViewJsonLdExtension extends Extension
{
    /**
     * Adds the place nodes.
     *
     * @param array<int, mixed> $nodes
     * @param JsonLdContext $context
     * @return void
     */
    protected function updateJsonLd(array &$nodes, JsonLdContext $context): void
    {
        foreach ($this->getOwner()->getVisibleMapAddresses() as $entry) {
            /** @var ElementMapViewAddress $entry */
            $address = $entry->Address();
            $nodes[] = JsonLdHelper::placeNode($address, $context->nodeId(JsonLdHelper::ID_PREFIX . $address->ID));
        }
    }
}
