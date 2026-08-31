<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Block;

use Kkkonrad\PickupPoint\Model\Config;
use Kkkonrad\PickupPoint\Model\Ui\ConfigProvider;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Quote\Model\QuoteIdMaskFactory;

/**
 * Wspólny blok konfiguracji mapy punktów odbioru dla obu checkoutów
 * (standardowy Magento KO oraz Kkkonrad_Fastcheckout).
 *
 * Wystawia konfigurację mapy per metoda (przez ConfigProvider) oraz gotowe adresy REST zapisu
 * punktu i kontekst gościa. Front (zwykły JS) czyta to z atrybutu data-, wykrywa typ checkoutu
 * i wstrzykuje panel wyboru punktu w karcie metod dostawy.
 */
class PickupConfig extends Template
{
    public function __construct(
        Context $context,
        private readonly ConfigProvider $configProvider,
        private readonly Config $config,
        private readonly CheckoutSession $checkoutSession,
        private readonly CustomerSession $customerSession,
        private readonly QuoteIdMaskFactory $quoteIdMaskFactory,
        private readonly Json $json,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function isActive(): bool
    {
        return $this->config->isEnabled((int)$this->_storeManager->getStore()->getId());
    }

    public function getConfigJson(): string
    {
        $base = $this->configProvider->getConfig()['kkkonradPickup'] ?? ['enabled' => false];

        $store = $this->_storeManager->getStore();
        $restBase = rtrim($store->getBaseUrl(), '/') . '/rest/' . $store->getCode() . '/V1/kkkonrad-pickup';

        $isLoggedIn = $this->customerSession->isLoggedIn();

        $base['isLoggedIn'] = $isLoggedIn;
        $base['mineUrl'] = $restBase . '/mine/point';
        $base['guestUrlTemplate'] = $restBase . '/guest-carts/:cartId/point';
        $base['guestCartId'] = $isLoggedIn ? '' : $this->resolveGuestCartId();

        return $this->json->serialize($base);
    }

    private function resolveGuestCartId(): string
    {
        $quoteId = (int)$this->checkoutSession->getQuoteId();
        if ($quoteId === 0) {
            return '';
        }

        return (string)$this->quoteIdMaskFactory->create()->load($quoteId, 'quote_id')->getMaskedId();
    }
}
