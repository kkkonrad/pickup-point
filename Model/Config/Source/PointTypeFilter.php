<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Dodatkowe filtry punktów (parametr pointTypesFilter mapy furgonetka.pl).
 */
class PointTypeFilter implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'cod_only', 'label' => __('Tylko punkty z pobraniem (COD)')],
            ['value' => 'no_orlen', 'label' => __('Bez punktów ORLEN')],
        ];
    }
}
