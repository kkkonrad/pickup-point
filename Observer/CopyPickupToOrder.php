<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Observer;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;

/**
 * Przepisuje dane punktu odbioru z adresu dostawy koszyka na zamówienie w chwili jego składania.
 *
 * Zdarzenie sales_model_service_quote_submit_before daje dostęp do obiektu zamówienia
 * jeszcze przed jego zapisem, więc pola trafiają do sales_order przy pierwszym insercie.
 *
 * Tu też odrzucane jest zamówienie z metodą punktową bez wskazanego punktu. To jedyne miejsce,
 * przez które przechodzi każdy checkout (KO, Fastcheckout, REST), więc blokada nie zależy od JS
 * ani od markupu checkoutu. Panel admina jest pominięty: tam nie ma mapy do wyboru punktu.
 */
class CopyPickupToOrder implements ObserverInterface
{
    private const FIELDS = [
        'kk_pickup_point_code',
        'kk_pickup_point_type',
        'kk_pickup_point_name',
        'kk_pickup_point_data',
    ];

    public function __construct(
        private readonly State $appState
    ) {
    }

    /**
     * @throws LocalizedException
     */
    public function execute(Observer $observer): void
    {
        /** @var Order|null $order */
        $order = $observer->getEvent()->getData('order');
        /** @var Quote|null $quote */
        $quote = $observer->getEvent()->getData('quote');

        if (!$order instanceof Order || !$quote instanceof Quote) {
            return;
        }

        $address = $quote->getShippingAddress();
        // Kopiuj wyłącznie, gdy finalnie wybrano metodę punktu odbioru – chroni przed przeniesieniem
        // nieaktualnego punktu, gdy klient przełączył się później na inną metodę dostawy.
        if ($address === null || strpos((string)$address->getShippingMethod(), 'kkkonrad_pickup') !== 0) {
            return;
        }

        if (!$address->getData('kk_pickup_point_code')) {
            if ($this->isAdmin()) {
                return;
            }
            throw new LocalizedException(__('Wybór punktu odbioru jest wymagany dla tej metody dostawy.'));
        }

        foreach (self::FIELDS as $field) {
            $order->setData($field, $address->getData($field));
        }
    }

    private function isAdmin(): bool
    {
        try {
            return $this->appState->getAreaCode() === Area::AREA_ADMINHTML;
        } catch (LocalizedException) {
            return false;
        }
    }
}
