<?php

declare(strict_types=1);

namespace Magelearn\PercentageShipping\Model\Carrier;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateResult\ErrorFactory;
use Magento\Quote\Model\Quote\Address\RateResult\MethodFactory;
use Magento\Shipping\Model\Carrier\AbstractCarrier;
use Magento\Shipping\Model\Carrier\CarrierInterface;
use Magento\Shipping\Model\Rate\Result;
use Magento\Shipping\Model\Rate\ResultFactory;
use Psr\Log\LoggerInterface;

class PercentageShipping extends AbstractCarrier implements CarrierInterface
{
    private const MAX_SHIPPING_PERCENTAGE = 100.0;

    protected $_code = 'percentageshipping';

    protected $_isFixed = false;

    public function __construct(
        ScopeConfigInterface $scopeConfig,
        ErrorFactory $rateErrorFactory,
        LoggerInterface $logger,
        private readonly ResultFactory $rateResultFactory,
        private readonly MethodFactory $rateMethodFactory,
        array $data = []
    ) {
        parent::__construct(
            $scopeConfig,
            $rateErrorFactory,
            $logger,
            $data
        );
    }

    public function collectRates(RateRequest $request): Result
    {
        $result = $this->rateResultFactory->create();

        if (!$this->getConfigFlag('active')) {
            return $result;
        }

        $shippingPercentage = $this->getConfigData('shipping_percentage');

        if (
            !is_numeric($shippingPercentage)
            || (float) $shippingPercentage < 0
            || (float) $shippingPercentage > self::MAX_SHIPPING_PERCENTAGE
        ) {
            return $result;
        }

        $packageValue = (float) $request->getPackageValueWithDiscount();

        $shippingCost = $packageValue * ((float) $shippingPercentage / 100);

        $method = $this->rateMethodFactory->create();

        $method->setCarrier($this->_code);
        $method->setCarrierTitle($this->getConfigData('title'));
        $method->setMethod($this->_code);
        $method->setMethodTitle($this->getConfigData('name'));
        $method->setPrice($shippingCost);
        $method->setCost($shippingCost);

        $result->append($method);

        return $result;
    }

    public function getAllowedMethods(): array
    {
        return [
            $this->_code => (string) $this->getConfigData('name')
        ];
    }
}