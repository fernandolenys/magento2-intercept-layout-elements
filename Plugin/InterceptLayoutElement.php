<?php
declare(strict_types=1);

namespace Lenys\Intercept\Plugin;

use Lenys\Intercept\Helper\Data as Helper;
use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Layout;

class InterceptLayoutElement
{
    /**
     * Blocks rendered inside <head>, where a <span> would be invalid.
     */
    private const HEAD_BLOCKS = ['head.additional', 'require.js'];

    /**
     * Keeps the attribute values aligned when an element has no class or template.
     */
    private const NO_VALUE = '-';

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
            . $this->addAttributes($this->getAttributeValues($layout, $name, $type), $html);
    }

    /**
     * Get the values of the intercept_* attributes, keyed by attribute suffix.
     */
    private function getAttributeValues(Layout $layout, string $name, string $type): array
    {
        $values = ['name' => $name, 'type' => $type];

        if ($this->helper->isBlockDetailsEnabled()) {
            $block = $type === 'block' ? $layout->getBlock($name) : null;
            // Interceptor is the class Magento generates for plugins, not the one written in the module.
            $values['class'] = $block ? preg_replace('~\\\\Interceptor$~', '', get_class($block)) : self::NO_VALUE;
            $values['template'] = ($block instanceof Template ? $block->getTemplate() : null) ?: self::NO_VALUE;
        }

        return $values;
    }

    /**
     * Add the intercept_* attributes to the first HTML element, skipping comments and name spans.
     *
     * When nested layout elements share the same HTML element, the values are space-separated,
     * from the outermost to the innermost, in the same order in all attributes.
     */
    private function addAttributes(array $values, string $html): string
    {
        $pattern = '~^((?:\s++|<!--.*?-->|<span class="intercept-name" style="display:none">[^<]*+</span>)*+<[a-z][\w:-]*+)'
            . '((?: intercept_[a-z]++="[^"]*+")*+)~is';

        $output = preg_replace_callback(
            $pattern,
            function (array $match) use ($values): string {
                preg_match_all('~ intercept_([a-z]++)="([^"]*+)"~', $match[2], $found);
                $inner = array_combine($found[1], $found[2]);
                $innerCount = $inner ? count(explode(' ', $inner['name'])) : 0;
                $attributes = '';

                foreach ($values as $key => $value) {
                    // Inner HTML cached before the details were enabled has no class and template.
                    $innerValue = $inner[$key] ?? implode(' ', array_fill(0, $innerCount, self::NO_VALUE));
                    $attributes .= ' intercept_' . $key . '="'
                        . rtrim($this->escaper->escapeHtmlAttr($value, false) . ' ' . $innerValue) . '"';
                }

                return $match[1] . $attributes;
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
