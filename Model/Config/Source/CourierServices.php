<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Lista przewoźników udostępnianych przez mapę furgonetka.pl (parametr courierServices).
 *
 * @see https://furgonetka.pl/api/mapa
 */
class CourierServices implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'inpost', 'label' => __('InPost')],
            ['value' => 'orlen', 'label' => __('ORLEN Paczka')],
            ['value' => 'poczta', 'label' => __('Poczta Polska')],
            ['value' => 'dpd', 'label' => __('DPD')],
            ['value' => 'dhl', 'label' => __('DHL')],
            ['value' => 'gls', 'label' => __('GLS')],
            ['value' => 'ups', 'label' => __('UPS')],
            ['value' => 'fedex', 'label' => __('FedEx')],
            ['value' => 'furgonetkaPunkt', 'label' => __('Furgonetka Punkt')],
            ['value' => 'izidrop', 'label' => __('Żabka (izidrop)')],
            ['value' => 'foxpost', 'label' => __('Foxpost')],
            ['value' => 'meest', 'label' => __('Meest')],
            ['value' => 'allegro', 'label' => __('Allegro')],
            ['value' => 'correos', 'label' => __('Correos')],
            ['value' => 'laposte', 'label' => __('La Poste')],
        ];
    }
}
