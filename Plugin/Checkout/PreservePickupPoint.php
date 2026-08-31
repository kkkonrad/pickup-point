<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Plugin\Checkout;

use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Checkout\Model\ShippingInformationManagement;
use Magento\Quote\Api\CartRepositoryInterface;

/**
 * Standardowy checkout Magento podmienia adres dostawy danymi z żądania przy zapisie
 * informacji o dostawie (setShippingInformation), co skasowałoby zapisany wcześniej punkt
 * odbioru (kolumny kk_pickup_* na quote_address). Ten plugin przenosi zapisane wartości
 * z aktualnego adresu koszyka na adres przychodzący, więc punkt przetrwa krok dostawy.
 */
class PreservePickupPoint
{
    private const FIELDS = [
        'kk_pickup_point_code',
        'kk_pickup_point_type',
        'kk_pickup_point_name',
        'kk_pickup_point_data',
    ];

    public function __construct(
        private readonly CartRepositoryInterface $cartRepository
    ) {
    }

    /**
     * @param ShippingInformationManagement $subject
     * @param int|string $cartId
     * @param ShippingInformationInterface $addressInformation
     * @return array
     */
    public function beforeSaveAddressInformation(
        ShippingInformationManagement $subject,
        $cartId,
        ShippingInformationInterface $addressInformation
    ): array {
        $incoming = $addressInformation->getShippingAddress();
        if ($incoming === null) {
            return [$cartId, $addressInformation];
        }

        try {
            $quote = $this->cartRepository->get((int)$cartId);
        } catch (\Throwable $exception) {
            return [$cartId, $addressInformation];
        }

        $existing = $quote->getShippingAddress();
        if ($existing === null || !$existing->getData('kk_pickup_point_code')) {
            return [$cartId, $addressInformation];
        }

        foreach (self::FIELDS as $field) {
            $incoming->setData($field, $existing->getData($field));
        }

        return [$cartId, $addressInformation];
    }
}
