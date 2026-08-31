<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Model\Carrier;

use Kkkonrad\PickupPoint\Model\Config;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateResult\Method as RateMethod;
use Magento\Quote\Model\Quote\Address\RateResult\MethodFactory;
use Magento\Shipping\Model\Carrier\AbstractCarrier;
use Magento\Shipping\Model\Carrier\CarrierInterface;
use Magento\Shipping\Model\Rate\Result;
use Magento\Shipping\Model\Rate\ResultFactory;

/**
 * Przewoźnik "punkt odbioru". Udostępnia do trzech niezależnie konfigurowalnych metod
 * (slot_1, slot_2, slot_3). Bez integracji z API kuriera – cena jest stała, a wybór punktu
 * odbywa się na mapie po stronie checkoutu.
 */
class PickupPoint extends AbstractCarrier implements CarrierInterface
{
    /**
     * @var string
     */
    protected $_code = Config::CARRIER_CODE;

    /**
     * @var bool Ten przewoźnik nie liczy stawek online.
     */
    protected $_isFixed = true;

    public function __construct(
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Quote\Model\Quote\Address\RateResult\ErrorFactory $rateErrorFactory,
        \Psr\Log\LoggerInterface $logger,
        private readonly ResultFactory $rateResultFactory,
        private readonly MethodFactory $rateMethodFactory,
        private readonly Config $config,
        array $data = []
    ) {
        parent::__construct($scopeConfig, $rateErrorFactory, $logger, $data);
    }

    /**
     * @return Result|bool
     */
    public function collectRates(RateRequest $request)
    {
        if (!$this->getConfigFlag('active') || !$this->config->isEnabled()) {
            return false;
        }

        /** @var Result $result */
        $result = $this->rateResultFactory->create();

        foreach (Config::SLOTS as $slot) {
            if (!$this->config->isSlotActive($slot)) {
                continue;
            }

            $result->append($this->buildMethod($slot));
        }

        return $result;
    }

    /**
     * Metody widoczne m.in. przy tworzeniu zamówienia w panelu admina (kod => tytuł).
     *
     * @return array<string, string>
     */
    public function getAllowedMethods(): array
    {
        $methods = [];
        foreach (Config::SLOTS as $slot) {
            if ($this->config->isSlotActive($slot)) {
                $methods[$slot] = $this->config->getSlotTitle($slot);
            }
        }

        return $methods;
    }

    private function buildMethod(string $slot): RateMethod
    {
        $price = $this->config->getSlotPrice($slot);

        /** @var RateMethod $method */
        $method = $this->rateMethodFactory->create();
        $method->setCarrier($this->_code);
        $method->setCarrierTitle($this->getConfigData('title') ?: (string)__('Odbiór w punkcie'));
        $method->setMethod($slot);
        $method->setMethodTitle($this->config->getSlotTitle($slot));
        $method->setPrice($price);
        $method->setCost($price);

        return $method;
    }
}
