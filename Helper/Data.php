<?php
declare(strict_types=1);

namespace Lenys\Intercept\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Store\Model\ScopeInterface;

class Data extends AbstractHelper
{
    private const XML_PATH_ENABLED = 'lenys_intercept/general/enabled';

    /**
     * Module master switch (Stores > Configuration > Lenys > Intercept > Enable)
     *
     * @param int|string|null $storeId Current store when null
     * @return bool
     */
    public function isModuleEnabled($storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
