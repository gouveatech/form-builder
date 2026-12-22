<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Integration\Assets;

use GouveaTech\Assets\AssetCatalog;
use GouveaTech\Assets\AssetDefinition;
use GouveaTech\Assets\AssetType;
use GouveaTech\FormBuilder\FormBuilderResources;

/**
 * gouveatech/assets catalog of the form builder files (optional integration). Compile it with sourceRoot(),
 * next to the gouveatech/ui catalog; HtmlAssetRenderer then emits hashed URLs with SRI and no inline code.
 */
final class FormBuilderAssets
{
    private function __construct()
    {
    }

    public static function sourceRoot(): string
    {
        return FormBuilderResources::root();
    }

    /** @return list<AssetDefinition> "<prefix>/form-builder.css" and "<prefix>/<module>.mjs" */
    public static function definitions(string $prefix = 'gouveatech-form-builder'): array
    {
        AssetDefinition::assertName($prefix);
        $definitions = [new AssetDefinition($prefix . '/form-builder.css', FormBuilderResources::STYLESHEET, AssetType::Stylesheet)];
        foreach (FormBuilderResources::MODULES as $module => $source) {
            $definitions[] = new AssetDefinition($prefix . '/' . $module . '.mjs', $source, AssetType::JavaScript);
        }

        return $definitions;
    }

    public static function catalog(string $prefix = 'gouveatech-form-builder'): AssetCatalog
    {
        $catalog = new AssetCatalog();
        foreach (self::definitions($prefix) as $definition) {
            $catalog->add($definition);
        }

        return $catalog;
    }
}