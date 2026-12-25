<?php
declare(strict_types=1);

namespace Lenys\Intercept\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Store\Model\ScopeInterface;

class Data extends AbstractHelper
{
    private const XML_PATH_ENABLED = 'lenys_intercept/general/enabled';
    private const XML_PATH_SHOW_BLOCK_DETAILS = 'lenys_intercept/general/show_block_details';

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

    /**
     * Whether the class and template of each block are shown (requires the module to be enabled)
     *
     * @param int|string|null $storeId Current store when null
     * @return bool
     */
    public function isBlockDetailsEnabled($storeId = null): bool
    {
        return $this->isModuleEnabled($storeId)
            && $this->scopeConfig->isSetFlag(
                self::XML_PATH_SHOW_BLOCK_DETAILS,
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
    }
}
