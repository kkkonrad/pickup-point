<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Block\Adminhtml\Order\View;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Registry;
use Magento\Sales\Model\Order;

/**
 * Prezentuje dane punktu odbioru w widoku zamówienia (Kod / Typ / Nazwa).
 *
 * Dane są wyłącznie informacyjne – moduł nie integruje się z API kuriera.
 */
class PickupPoint extends Template
{
    public function __construct(
        Context $context,
        private readonly Registry $registry,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getOrder(): ?Order
    {
        $order = $this->registry->registry('current_order') ?? $this->registry->registry('order');

        return $order instanceof Order ? $order : null;
    }

    public function hasPickupPoint(): bool
    {
        $order = $this->getOrder();

        return $order !== null && (string)$order->getData('kk_pickup_point_code') !== '';
    }

    public function getPointCode(): string
    {
        return (string)($this->getOrder()?->getData('kk_pickup_point_code') ?? '');
    }

    public function getPointType(): string
    {
        return (string)($this->getOrder()?->getData('kk_pickup_point_type') ?? '');
    }

    public function getPointName(): string
    {
        return (string)($this->getOrder()?->getData('kk_pickup_point_name') ?? '');
    }
}
