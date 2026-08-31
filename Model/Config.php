<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Odczyt konfiguracji modułu punktów odbioru.
 *
 * Moduł udostępnia trzy niezależne "sloty" metod dostawy (slot_1, slot_2, slot_3).
 * Każdy slot ma własny tytuł, cenę oraz ustawienia mapy furgonetka.pl (przewoźnicy,
 * typy punktów). Klucz API mapy może być ustawiony globalnie i nadpisany per slot.
 */
class Config
{
    public const CARRIER_CODE = 'kkkonrad_pickup';

    /** @var string[] Kody slotów obsługiwanych przez moduł. */
    public const SLOTS = ['slot_1', 'slot_2', 'slot_3'];

    public const MAP_SCRIPT_URL = 'https://furgonetka.pl/js/dist/map/map.js';

    // Główny włącznik = flaga active przewoźnika. Magento wywołuje collectRates() tylko dla
    // przewoźników z carriers/<code>/active = 1 (Magento\Shipping\Model\CarrierFactory::createIfActive),
    // dlatego trzymamy tu jedno źródło prawdy zamiast osobnego general/enabled.
    private const XML_PATH_ENABLED = 'carriers/kkkonrad_pickup/active';
    private const XML_PATH_MAP_API_KEY = 'kkkonrad_pickup/general/map_api_key';
    private const XML_PATH_DEBUG = 'kkkonrad_pickup/general/debug';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(
            self::XML_PATH_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isDebug(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(
            self::XML_PATH_DEBUG,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Globalny (domyślny) klucz API mapy. Pole obscure (Encrypted), więc wymaga odszyfrowania.
     */
    public function getGlobalMapApiKey(?int $storeId = null): string
    {
        return $this->decrypt(
            (string)$this->scopeConfig->getValue(
                self::XML_PATH_MAP_API_KEY,
                ScopeInterface::SCOPE_STORE,
                $storeId
            )
        );
    }

    public function isSlotActive(string $slot, ?int $storeId = null): bool
    {
        return (bool)$this->getSlotValue($slot, 'active', $storeId);
    }

    public function getSlotTitle(string $slot, ?int $storeId = null): string
    {
        $title = trim((string)$this->getSlotValue($slot, 'title', $storeId));

        return $title !== '' ? $title : (string)__('Odbiór w punkcie');
    }

    public function getSlotPrice(string $slot, ?int $storeId = null): float
    {
        return (float)$this->getSlotValue($slot, 'price', $storeId);
    }

    /**
     * Klucz API mapy dla slotu: override slotu, a w razie braku – klucz globalny.
     */
    public function getSlotMapApiKey(string $slot, ?int $storeId = null): string
    {
        $override = $this->decrypt((string)$this->getSlotValue($slot, 'map_api_key', $storeId));

        return $override !== '' ? $override : $this->getGlobalMapApiKey($storeId);
    }

    /**
     * @return string[] Lista identyfikatorów przewoźników (courierServices) dla mapy.
     */
    public function getSlotCourierServices(string $slot, ?int $storeId = null): array
    {
        return $this->explodeMulti((string)$this->getSlotValue($slot, 'courier_services', $storeId));
    }

    /**
     * @return string[] Typy punktów (parcel_machine/service_point) – availableServiceTypes mapy.
     */
    public function getSlotServiceTypes(string $slot, ?int $storeId = null): array
    {
        return $this->explodeMulti((string)$this->getSlotValue($slot, 'service_types', $storeId));
    }

    /**
     * @return string[] Filtry typów punktów mapy (cod_only/no_orlen) – pointTypesFilter.
     */
    public function getSlotPointTypesFilter(string $slot, ?int $storeId = null): array
    {
        return $this->explodeMulti((string)$this->getSlotValue($slot, 'point_types_filter', $storeId));
    }

    public function getSlotSortOrder(string $slot, ?int $storeId = null): int
    {
        return (int)$this->getSlotValue($slot, 'sort_order', $storeId);
    }

    private function getSlotValue(string $slot, string $field, ?int $storeId): mixed
    {
        return $this->scopeConfig->getValue(
            sprintf('kkkonrad_pickup/%s/%s', $slot, $field),
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    private function decrypt(string $value): string
    {
        return $value === '' ? '' : $this->encryptor->decrypt($value);
    }

    /**
     * @return string[]
     */
    private function explodeMulti(string $value): array
    {
        if (trim($value) === '') {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode(',', $value)),
            static fn (string $item): bool => $item !== ''
        ));
    }
}
