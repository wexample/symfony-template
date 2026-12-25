<?php

namespace Wexample\SymfonyTemplate\Service;

use Exception;
use Twig\Environment;
use Wexample\SymfonyHelpers\Helper\DomHelper;
use Wexample\SymfonyTemplate\Service\Icon\AbstractIconManager;
use Wexample\SymfonyTemplate\Service\Icon\FaIconManager;
use Wexample\SymfonyTemplate\Service\Icon\MaterialIconManager;
use Wexample\SymfonyTemplate\Service\Icon\PhosphorIconManager;

class IconService
{
    public function __construct(
        private readonly FaIconManager $faIconManager,
        private readonly MaterialIconManager $materialIconManager,
        private readonly PhosphorIconManager $phosphorIconManager
    ) {
    }

    /**
     * Render an icon via tag instead of inline SVG.
     *
     * @param string $name Icon name, optionally prefixed with library (e.g. "fa:coffee").
     * @param string $class CSS classes.
     * @param string $tagName HTML tag to use.
     * @param string|null $type Force library ('fa' or 'material'), otherwise auto-detect.
     *
     * @return string
     */
    public function icon(
        string $name,
        $class = '',
        $tagName = 'i',
        $type = null
    ) {
        // A name without a library ("home") has no prefix to read: the whole
        // name is the icon, and the libraries below are asked in turn. Split
        // blindly, "home" became the library and the icon was empty, so no
        // unprefixed name was ever found.
        if (str_contains($name, AbstractIconManager::LIBRARY_SEPARATOR)) {
            [$prefix, $icon] = explode(AbstractIconManager::LIBRARY_SEPARATOR, $name, 2);
        } else {
            $prefix = null;
            $icon = $name;
        }

        $lib = $type ?? $prefix;
        // What comes back is printed as markup, and a name may be data — the
        // icon chosen for a category, the one a search result carries —: the
        // class and the name are written as text, and a tag that is no tag
        // name leaves the default one.
        $class = self::escape(trim($class));
        $tagName = preg_match('/^[A-Za-z][A-Za-z0-9-]*$/', (string) $tagName) ? $tagName : 'i';
        $baseClass = $class !== '' ? $class . ' icon' : 'icon';

        // Phosphor
        if ($this->phosphorIconManager->getLibraryKey() === $lib) {
            return $this->phosphorIconManager->iconTag(self::escape($icon), $baseClass, $tagName);
        }

        // Material Icons
        if (
            ($this->materialIconManager->getLibraryKey() === $lib || $lib === null)
            && $this->materialIconManager->hasIcon($icon)
        ) {
            return $this->materialIconManager->iconTag($icon, $baseClass, $tagName);
        }

        // Font Awesome
        if (
            ($this->faIconManager->getLibraryKey() === $lib || $lib === null)
            && $this->faIconManager->hasIcon($icon)
        ) {
            return $this->faIconManager->iconTag($icon, $baseClass, $tagName);
        }

        return
            '<' . $tagName .
            ' class="icon">' .
            self::escape($name) .
            '</' . $tagName . '>';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @throws Exception
     */
    public function iconSource(
        Environment $twig,
        string $name,
        array $classes = []
    ): string {
        $default = DomHelper::buildTag('span');
        [$type, $icon] = array_pad(explode(AbstractIconManager::LIBRARY_SEPARATOR, $name, 2), 2, '');

        if ($type === $this->materialIconManager->getLibraryKey()) {
            return $this->materialIconManager->iconSource($twig, $icon, $classes) ?? $default;
        }

        if ($type === $this->faIconManager->getLibraryKey()) {
            return $this->faIconManager->iconSource($twig, $icon, $classes) ?? $default;
        }

        if ($type === $this->phosphorIconManager->getLibraryKey()) {
            return $default;
        }

        return $default;
    }

    /**
     * @throws Exception
     */
    public function iconList(string $type): array
    {
        return match ($type) {
            $this->faIconManager->getLibraryKey() => $this->faIconManager->iconList(),
            $this->materialIconManager->getLibraryKey() => $this->materialIconManager->iconList(),
            $this->phosphorIconManager->getLibraryKey() => [],
            default => [],
        };
    }
}
