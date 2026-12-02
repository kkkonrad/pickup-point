<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Test\Unit\Observer;

use Kkkonrad\PickupPoint\Observer\CopyPickupToOrder;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;

class CopyPickupToOrderTest extends TestCase
{
    private function place(string $method, ?string $code, string $area = Area::AREA_WEBAPI_REST): Order
    {
        $address = new DataObject(['shipping_method' => $method, 'kk_pickup_point_code' => $code,
            'kk_pickup_point_type' => 'inpost', 'kk_pickup_point_name' => 'WAW01M']);
        $quote = $this->createMock(Quote::class);
        $quote->method('getShippingAddress')->willReturn($address);
        $order = $this->getMockBuilder(Order::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $state = $this->createMock(State::class);
        $state->method('getAreaCode')->willReturn($area);

        (new CopyPickupToOrder($state))->execute(
            new Observer(['event' => new Event(['order' => $order, 'quote' => $quote])])
        );

        return $order;
    }

    public function testCopiesPointForPickupMethod(): void
    {
        $order = $this->place('kkkonrad_pickup_slot_1', 'WAW01M');
        self::assertSame('WAW01M', $order->getData('kk_pickup_point_code'));
        self::assertSame('inpost', $order->getData('kk_pickup_point_type'));
    }

    public function testRejectsPickupMethodWithoutPoint(): void
    {
        $this->expectException(LocalizedException::class);
        $this->place('kkkonrad_pickup_slot_1', null);
    }

    public function testAdminMayPlacePickupOrderWithoutPoint(): void
    {
        self::assertNull($this->place('kkkonrad_pickup_slot_1', null, Area::AREA_ADMINHTML)->getData('kk_pickup_point_code'));
    }

    public function testIgnoresStalePointOnOtherMethod(): void
    {
        self::assertNull($this->place('flatrate_flatrate', 'WAW01M')->getData('kk_pickup_point_code'));
    }
}
