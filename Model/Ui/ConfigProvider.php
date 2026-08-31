<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Model\Ui;

use Kkkonrad\PickupPoint\Model\Config;
use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Wystawia konfigurację mapy dla checkoutu Magento (knockout).
 *
 * Dane są kluczowane pełnym kodem metody dostawy ("kkkonrad_pickup_slot_1" itd.), aby komponent
 * frontowy mógł dobrać właściwe ustawienia mapy do wybranej przez klienta metody.
 */
class ConfigProvider implements ConfigProviderInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function getConfig(): array
    {
        $storeId = (int)$this->storeManager->getStore()->getId();

        if (!$this->config->isEnabled($storeId)) {
            return ['kkkonradPickup' => ['enabled' => false, 'methods' => new \stdClass()]];
        }

        $methods = [];
        foreach (Config::SLOTS as $slot) {
            if (!$this->config->isSlotActive($slot, $storeId)) {
                continue;
            }

            $methodCode = Config::CARRIER_CODE . '_' . $slot;
            $methods[$methodCode] = [
                'label' => $this->config->getSlotTitle($slot, $storeId),
                'apiKey' => $this->config->getSlotMapApiKey($slot, $storeId),
                'courierServices' => $this->config->getSlotCourierServices($slot, $storeId),
                'availableServiceTypes' => $this->config->getSlotServiceTypes($slot, $storeId),
                'pointTypesFilter' => $this->config->getSlotPointTypesFilter($slot, $storeId),
            ];
        }

        return [
            'kkkonradPickup' => [
                'enabled' => true,
                'carrierCode' => Config::CARRIER_CODE,
                'mapScriptUrl' => Config::MAP_SCRIPT_URL,
                'methods' => $methods !== [] ? $methods : new \stdClass(),
            ],
        ];
    }
}
