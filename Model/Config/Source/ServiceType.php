<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Typy punktów odbioru (parametr availableServiceTypes mapy furgonetka.pl).
 */
class ServiceType implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'parcel_machine', 'label' => __('Paczkomat / automat paczkowy')],
            ['value' => 'service_point', 'label' => __('Punkt obsługi')],
        ];
    }
}
