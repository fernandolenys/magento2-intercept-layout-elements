<?php
declare(strict_types=1);

namespace Lenys\Intercept\Observer;

use Lenys\Intercept\Helper\Data as Helper;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class AddLayoutHandle implements ObserverInterface
{
    private const HANDLE = 'lenys_intercept_enabled';

    /**
     * @var Helper
     */
    private $helper;

    /**
     * @param Helper $helper
     */
    public function __construct(Helper $helper)
    {
        $this->helper = $helper;
    }

    /**
     * Load the module CSS and JS only when it is enabled: <head> assets do not support ifconfig.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        if ($this->helper->isModuleEnabled()) {
            $observer->getEvent()->getData('layout')->getUpdate()->addHandle(self::HANDLE);
        }
    }
}
