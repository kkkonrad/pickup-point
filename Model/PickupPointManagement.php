<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Model;

use Kkkonrad\PickupPoint\Api\PickupPointManagementInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteIdMaskFactory;
use Psr\Log\LoggerInterface;

/**
 * Zapisuje wybrany punkt odbioru na adresie dostawy koszyka.
 */
class PickupPointManagement implements PickupPointManagementInterface
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly CheckoutSession $checkoutSession,
        private readonly QuoteIdMaskFactory $quoteIdMaskFactory,
        private readonly Config $config,
        private readonly LoggerInterface $logger
    ) {
    }

    public function saveMine(string $code, string $type, string $name, ?string $data = null): bool
    {
        $quoteId = (int)$this->checkoutSession->getQuoteId();
        if ($quoteId === 0) {
            throw new LocalizedException(__('Brak aktywnego koszyka.'));
        }

        return $this->persist((int)$quoteId, $code, $type, $name, $data);
    }

    public function saveForGuest(
        string $cartId,
        string $code,
        string $type,
        string $name,
        ?string $data = null
    ): bool {
        $quoteIdMask = $this->quoteIdMaskFactory->create()->load($cartId, 'masked_id');
        $quoteId = (int)$quoteIdMask->getQuoteId();
        if ($quoteId === 0) {
            throw new LocalizedException(__('Nie znaleziono koszyka.'));
        }

        return $this->persist($quoteId, $code, $type, $name, $data);
    }

    private function persist(int $quoteId, string $code, string $type, string $name, ?string $data): bool
    {
        $code = trim($code);
        $type = trim($type);
        if ($code === '') {
            throw new LocalizedException(__('Kod punktu odbioru jest wymagany.'));
        }

        /** @var Quote $quote */
        $quote = $this->cartRepository->get($quoteId);
        $address = $quote->getShippingAddress();

        $address->setData('kk_pickup_point_code', $code);
        $address->setData('kk_pickup_point_type', $type);
        $address->setData('kk_pickup_point_name', trim($name));
        $address->setData('kk_pickup_point_data', $data !== null && trim($data) !== '' ? $data : null);

        try {
            $this->cartRepository->save($quote);
        } catch (\Throwable $exception) {
            $this->logger->error('Kkkonrad_PickupPoint: nie udało się zapisać punktu odbioru.', [
                'quote_id' => $quoteId,
                'exception' => $exception,
            ]);
            throw new LocalizedException(__('Nie udało się zapisać punktu odbioru.'));
        }

        if ($this->config->isDebug()) {
            $this->logger->info('Kkkonrad_PickupPoint: zapisano punkt odbioru.', [
                'quote_id' => $quoteId,
                'code' => $code,
                'type' => $type,
            ]);
        }

        return true;
    }
}
