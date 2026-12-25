<?php
declare(strict_types=1);

namespace Lenys\Intercept\Plugin;

use Lenys\Intercept\Helper\Data as Helper;
use Magento\Framework\Escaper;
use Magento\Framework\View\Layout;

class InterceptLayoutElement
{
    /**
     * Blocks rendered inside <head>, where a <span> would be invalid.
     */
    private const HEAD_BLOCKS = ['head.additional', 'require.js'];

    /**
     * @var Escaper
     */
    private $escaper;

    /**
     * @var Helper
     */
    private $helper;

    /**
     * @param Escaper $escaper
     * @param Helper $helper
     */
    public function __construct(Escaper $escaper, Helper $helper)
    {
        $this->escaper = $escaper;
        $this->helper = $helper;
    }

    /**
     * Runs after each layout block or container is rendered.
     *
     * @param Layout $subject
     * @param string $result Rendered HTML
     * @param string $name Element name in the layout
     * @return string
     */
    public function afterRenderNonCachedElement(Layout $subject, $result, $name)
    {
        if (!$this->helper->isModuleEnabled() || $subject->isUiComponent($name)) {
            return $result;
        }

        if ($subject->isContainer($name)) {
            return $this->interceptContainer($subject, (string)$name, (string)$result);
        }

        if ($subject->isBlock($name)) {
            return $this->interceptBlock($subject, (string)$name, (string)$result);
        }

        return $result;
    }

    /**
     * Change the HTML of a container here.
     */
    private function interceptContainer(Layout $layout, string $name, string $html): string
    {
        return $this->prependName($layout, $name, $html, 'container');
    }

    /**
     * Change the HTML of a block here. Use $layout->getBlock($name) to get its instance.
     */
    private function interceptBlock(Layout $layout, string $name, string $html): string
    {
        return $this->prependName($layout, $name, $html, 'block');
    }

    /**
     * Add the element name in a <span> before its HTML and identify the HTML element that follows it.
     */
    private function prependName(Layout $layout, string $name, string $html, string $type): string
    {
        // Empty output, plain text and JSON are left untouched: they may be used inside scripts or attributes.
        if (strpos(ltrim($html), '<') !== 0 || $this->isInHead($layout, $name)) {
            return $html;
        }

        return '<span class="intercept-name" style="display:none">' . $this->escaper->escapeHtml($name) . '</span>'
            . $this->addAttributes($name, $html, $type);
    }

    /**
     * Add intercept_name and intercept_type to the first HTML element, skipping comments and name spans.
     *
     * When nested layout elements share the same HTML element, the values are space-separated,
     * from the outermost to the innermost, in the same order in both attributes.
     */
    private function addAttributes(string $name, string $html, string $type): string
    {
        $pattern = '~^((?:\s++|<!--.*?-->|<span class="intercept-name" style="display:none">[^<]*+</span>)*+<[a-z][\w:-]*+)'
            . '(?: intercept_name="([^"]*+)" intercept_type="([^"]*+)")?~is';

        $output = preg_replace_callback(
            $pattern,
            function (array $match) use ($name, $type): string {
                $names = $this->escaper->escapeHtmlAttr($name, false) . (isset($match[2]) ? ' ' . $match[2] : '');
                $types = $type . (isset($match[3]) ? ' ' . $match[3] : '');

                return $match[1] . ' intercept_name="' . $names . '" intercept_type="' . $types . '"';
            },
            $html
        );

        return $output ?? $html;
    }

    /**
     * Check whether the element or any of its ancestors is rendered inside <head>.
     */
    private function isInHead(Layout $layout, string $name): bool
    {
        while ($name) {
            if (in_array($name, self::HEAD_BLOCKS, true)) {
                return true;
            }
            $name = $layout->getParentName($name);
        }

        return false;
    }
}
