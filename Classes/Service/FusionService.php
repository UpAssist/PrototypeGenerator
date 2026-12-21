<?php

namespace UpAssist\PrototypeGenerator\Service;

/*
 * This file is part of the UpAssist.PrototypeGenerator package.
 *
 * (c) Contributors of the Neos Project - www.neos.io
 *
 * This package is Open Source Software. For the full copyright and license
 * information, please view the LICENSE file which was distributed with this
 * source code.
 *
 * UpAssist, <info@upassist.com>
 */

use Neos\Utility\Exception\FilesException;
use Neos\Flow\Annotations as Flow;

/**
 * @Flow\Scope("singleton")
 */
class FusionService
{
    private const TYPE_DOCUMENT = 'document';
    private const TYPE_COLLECTION = 'collection';
    private const TYPE_CONTENT = 'content';
    private const TYPE_DEFAULT = 'default';
    private const ATOMIC_TYPES = ['atom', 'molecule', 'organism', 'template'];

    private const SUPER_TYPES = [
        self::TYPE_DOCUMENT => 'Neos.Neos:Document',
        self::TYPE_COLLECTION => 'Neos.Neos:ContentCollection',
        self::TYPE_CONTENT => 'Neos.Neos:Content',
    ];

    /**
     * @var array
     * @Flow\InjectConfiguration
     */
    protected $configuration;

    /**
     * @var NodeTypeService
     * @Flow\Inject
     */
    protected $nodeTypeService;

    /**
     * Generate the prototype including all related files
     *
     * @throws FilesException
     */
    public function generateProtoType(string $prototype, array $properties = [], bool $force = false): bool
    {

        $propertiesDefinition = '';
        $propertyDefinitionEpilogue = PHP_EOL . '    ';
        $propertiesRendering = '';
        $propertyRenderingEpilogue = PHP_EOL . '            ';
        $propertiesPropTypes = '';
        $propertiesPropTypesEpilogue = PHP_EOL . '            ';
        $propertiesDefault = '';
        $propertyDefaultEpilogue = PHP_EOL . '    ';

        foreach ($properties as $propertyKey => $propertyValue) {
            $propertiesDefinition .= $this->getPropertyDefinition($propertyKey, $propertyValue, $propertyDefinitionEpilogue) . $propertyDefinitionEpilogue;
            $propertiesRendering .= $this->getPropertyRendering($propertyKey, $propertyValue, $propertyRenderingEpilogue);
            $propertiesPropTypes .= $this->getPropertyPropType($propertyKey, $propertyValue, $propertiesPropTypesEpilogue);
            $propertiesDefault .= $this->getPropertyDefault($propertyKey, $propertyValue, $propertyDefaultEpilogue);
        }

        $propertiesDefinition = rtrim($propertiesDefinition);
        $propertiesRendering = rtrim($propertiesRendering);
        $propertiesPropTypes = sprintf($this->configuration['templates']['propTypes'], rtrim($propertiesPropTypes), rtrim($propertiesDefault));

        $inheritancePrototype = $this->getInheritancePrototype($prototype);
        $baseRenderPrototype = $this->getDefaultBaseRenderPrototype($prototype);

        $result = $this->writePrototypeToFiles($prototype, $inheritancePrototype, $baseRenderPrototype, $propertiesDefinition, $propertiesRendering, $propertiesPropTypes, $force);

        $additionalPrototypesToRender = [];
        foreach ($this->getAdditionalPrototypes($prototype) as $additionalPrototype) {
            $additionalPrototypesToRender[] = $this->getBaseRenderPrototype($additionalPrototype, $prototype);
        }

        foreach ($additionalPrototypesToRender as $additionalPrototypeToRender) {
            $result = $this->writePrototypeToFiles($additionalPrototypeToRender, $inheritancePrototype, $this->getDefaultBaseRenderPrototype($additionalPrototypeToRender), $propertiesDefinition, $propertiesRendering, $propertiesPropTypes, $force);
        }

        return $result;
    }

    /**
     * Determine what kind of prototype this is: document, collection, content, one of the atomic types or default.
     *
     * Existing node types are recognized by their super types. The name is only used for prototypes
     * without a node type (atoms, molecules, ...), for node types without one of the Neos super types
     * and to choose between them when a node type has more than one (e.g. both content and collection).
     *
     * @param string $prototype
     * @return string
     */
    public function getType(string $prototype): string
    {
        $types = [];
        foreach (self::SUPER_TYPES as $type => $superType) {
            if ($this->nodeTypeService->isOfType($prototype, $superType)) {
                $types[] = $type;
            }
        }
        $typeByName = $this->getTypeByName($prototype);

        return $types === [] || in_array($typeByName, $types, true) ? $typeByName : $types[0];
    }

    /**
     * @param string $prototype
     * @return string
     */
    private function getTypeByName(string $prototype): string
    {
        $name = $this->getNameWithoutPackageKey($prototype);
        foreach (self::ATOMIC_TYPES as $type) {
            if (preg_match('/(^|\.)' . ucfirst($type) . '(\.|$)/', $name)) {
                return $type;
            }
        }
        foreach (['Collection' => self::TYPE_COLLECTION, 'Content' => self::TYPE_CONTENT, 'Document' => self::TYPE_DOCUMENT] as $namePart => $type) {
            if (strpos($name, $namePart) !== false) {
                return $type;
            }
        }

        return self::TYPE_DEFAULT;
    }

    /**
     * Determine the inheritance type based on nodeType + configuration
     *
     * @param string $prototype
     * @return string
     */
    public function getInheritancePrototype(string $prototype): string
    {
        $type = $this->getType($prototype);

        return isset(self::SUPER_TYPES[$type])
            ? $this->configuration['inheritance'][$type]
            : $this->configuration['inheritance']['default'];
    }

    /**
     * Determine the renderer based on prototype and configuration
     *
     * @param string $prototype
     * @return string
     */
    public function getDefaultBaseRenderPrototype(string $prototype): string
    {
        $type = $this->getType($prototype);

        return isset(self::SUPER_TYPES[$type])
            ? $this->configuration['rendering'][$type][0]
            : $this->configuration['rendering'][$type];
    }

    /**
     * Gets the different additional types of prototype to generate from the configuration
     *
     * @param string $prototype
     * @return array
     */
    public function getAdditionalPrototypes(string $prototype): array
    {
        $type = $this->getType($prototype);

        return isset(self::SUPER_TYPES[$type]) ? $this->configuration['rendering'][$type] : [];
    }

    /**
     * Return the property definition as a string
     *
     * @param string $property
     * @param array $definition
     * @param string $epilogue
     * @return string
     */
    private function getPropertyDefinition(string $property, array $definition, string $epilogue = ''): string
    {
        $propertyDefinition = $property . ' = ';
        $inlineEditable = $definition['ui']['inlineEditable'] ?? false;
        if ($inlineEditable) {
            $propertyDefinition .= sprintf($this->configuration['templates']['properties']['definition']['inlineEditable'], $property);
        } else {
            $propertyDefinition .= sprintf($this->configuration['templates']['properties']['definition']['default'], $property);
        }

        return $propertyDefinition . $epilogue;
    }

    /**
     * Return the property rendering as a string
     *
     * @param string $property
     * @param array $propertyValue
     * @param string $epilogue
     * @return string
     */
    private function getPropertyRendering(string $property, array $propertyValue, string $epilogue = ''): string
    {
        $template = $this->getPropertyTypeConfiguration($propertyValue)['rendering']
            ?? $this->configuration['templates']['properties']['rendering'];

        return sprintf($template, $property) . $epilogue;
    }

    /**
     * Return the propType for a property as a string
     *
     * @param string $property
     * @param array $propertyValue
     * @param string $epilogue
     * @return string
     */
    private function getPropertyPropType(string $property, array $propertyValue, string $epilogue = ''): string
    {
        return $property . ' = ' . $this->getPropertyTypeConfiguration($propertyValue)['propType'] . $epilogue;
    }

    /**
     * Return the default value for a property as a string
     *
     * @param string $property
     * @param array $propertyValue
     * @param string $epilogue
     * @return string
     */
    private function getPropertyDefault(string $property, array $propertyValue, string $epilogue): string
    {
        return $property . ' = ' . $this->getPropertyTypeConfiguration($propertyValue)['default'] . $epilogue;
    }

    /**
     * Look up the propType and default value for the type of a property in the `propertyTypes` setting.
     * `array<Some\Class>` falls back to `array`, any other unknown type to `default`.
     *
     * @param array $propertyValue
     * @return array
     */
    private function getPropertyTypeConfiguration(array $propertyValue): array
    {
        $propertyTypes = $this->configuration['propertyTypes'];
        $type = $propertyValue['type'] ?? 'string';
        if (strpos($type, 'array<') === 0 && !isset($propertyTypes[$type])) {
            $type = 'array';
        }

        return $propertyTypes[$type] ?? $propertyTypes[strtolower($type)] ?? $propertyTypes['default'];
    }

    /**
     * Determine the base render prototype
     *
     * For an atomic type this is the name of the node type's atomic prototype:
     * `Vendor:Content.Text` and `Vendor:Text` both become `Vendor:Component.Molecule.Text`.
     *
     * @param string $baseRenderPrototype
     * @param string $prototype
     * @return string
     */
    private function getBaseRenderPrototype(string $baseRenderPrototype, string $prototype): string
    {
        if (!in_array($baseRenderPrototype, self::ATOMIC_TYPES, true)) {
            return $baseRenderPrototype;
        }

        $atomicPrefix = ucfirst($baseRenderPrototype);
        if (!empty($this->configuration['atomicBaseFolder'])) {
            $atomicPrefix = $this->configuration['atomicBaseFolder'] . '.' . $atomicPrefix;
        }

        $nameParts = explode('.', $this->getNameWithoutPackageKey($prototype));
        foreach ($nameParts as $index => $namePart) {
            if (in_array($namePart, ['Document', 'Content', 'Collection', 'ContentCollection'], true)) {
                $nameParts[$index] = $atomicPrefix;
                return explode(':', $prototype)[0] . ':' . implode('.', $nameParts);
            }
        }

        return explode(':', $prototype)[0] . ':' . $atomicPrefix . '.' . implode('.', $nameParts);
    }

    /**
     * @param string $prototype
     * @return string
     */
    private function getNameWithoutPackageKey(string $prototype): string
    {
        return explode(':', $prototype, 2)[1] ?? $prototype;
    }

    /**
     * Get the full prototype definition
     *
     * @param array $configuration
     * @param string $prototype
     * @param string $inheritancePrototype
     * @param string $baseRenderPrototype
     * @param string $propertiesDefinition
     * @param string $propertiesRendering
     * @param string $propTypes
     * @return string
     */
    private function getPrototype(array $configuration, string $prototype, string $inheritancePrototype, string $baseRenderPrototype, string $propertiesDefinition, string $propertiesRendering, string $propTypes): string
    {
        switch ($this->getType($prototype)) {
            case self::TYPE_CONTENT:
                $prototype = sprintf($this->configuration['templates']['content'],
                    $configuration['comment'],
                    $prototype,
                    $inheritancePrototype,
                    $propertiesDefinition,
                    $this->getBaseRenderPrototype($baseRenderPrototype, $prototype)
                );
                break;
            case self::TYPE_COLLECTION:
                $prototype = sprintf($this->configuration['templates']['collection'],
                    $configuration['comment'],
                    $prototype,
                    $inheritancePrototype,
                    $propertiesDefinition,
                    $this->getBaseRenderPrototype($baseRenderPrototype, $prototype)
                );
                break;
            case self::TYPE_DOCUMENT:
                $prototype = sprintf($this->configuration['templates']['document'],
                    $configuration['comment'],
                    $prototype,
                    $inheritancePrototype,
                    $this->getBaseRenderPrototype($baseRenderPrototype, $prototype),
                    $propertiesDefinition,
                );
                break;
            case 'atom':
            case 'molecule':
            case 'organism':
            case 'template':
                $prototype = sprintf($this->configuration['templates']['atomic'],
                    $configuration['comment'],
                    $prototype,
                    $inheritancePrototype,
                    $propTypes,
                    $this->getBaseRenderPrototype($baseRenderPrototype, $prototype),
                    $propertiesRendering,
                    $this->configuration['extendedRenderer']
                );
                break;
            default:
                $prototype = sprintf($this->configuration['templates']['default'],
                    $configuration['comment'],
                    $prototype,
                    $inheritancePrototype,
                    $propertiesDefinition,
                    $this->getBaseRenderPrototype($baseRenderPrototype, $prototype),
                    $propertiesRendering,
                    $this->configuration['extendedRenderer']
                );
        }

        return $prototype;
    }

    /**
     * Generate and ExtendedRenderer Prototype
     *
     * @param string $prototypeName
     * @param bool $force
     * @return bool
     * @throws FilesException
     */
    public function generateExtendedRenderer(string $prototypeName, bool $force = false): bool
    {
        $prototypeName = $this->getPrototypeName($prototypeName);
        $prototype = sprintf($this->configuration['templates']['extendedRenderer'], $this->configuration['comment'], $prototypeName);
        if (!empty($this->configuration['helperFolder'])) {
            $prototypeNameArray = explode(':', $prototypeName);
            $prototypeName = $prototypeNameArray[0] . ':' . $this->configuration['helperFolder'] . '.' . $prototypeNameArray[1];
        }

        return FileService::writeFusionFile($prototypeName, $prototype, $this->configuration['packageParentFolder'], $force);
    }

    /**
     * Helper to get the prototype name
     *
     * @param string $prototype
     * @param string|null $atomicPart
     * @return string
     */
    public function getPrototypeName(string $prototype, ?string $atomicPart = null): string
    {
        $packageKey = $this->configuration['packageKey'];
        if (!empty($packageKey) && !strpos($prototype, ':')) {
            $prototype = $packageKey . ':' . $prototype;
        }

        if (!empty($atomicPart) && !preg_match("/{$atomicPart}/", $prototype)) {
            $prototype = str_replace(':', ":{$atomicPart}.", $prototype);
        }

        if (!empty($this->configuration['atomicBaseFolder'])) {
            if (strpos($prototype, 'Atom') || strpos($prototype, 'Molecule') || strpos($prototype, 'Organism') || strpos($prototype, 'Template')) {
                $prototype = str_replace([
                    'Atom',
                    'Molecule',
                    'Organism',
                    'Template'
                ], [
                    $this->configuration['atomicBaseFolder'] . '.Atom',
                    $this->configuration['atomicBaseFolder'] . '.Molecule',
                    $this->configuration['atomicBaseFolder'] . '.Organism',
                    $this->configuration['atomicBaseFolder'] . '.Template'
                ], $prototype);
            }
        }

        return $prototype;
    }

    /**
     * Helper to determine whether a CSS file should be generated
     *
     * @param string $prototype
     * @return bool
     */
    protected function shouldGenerateCSS(string $prototype): bool
    {
        return (bool)preg_match('/' . implode('|', $this->configuration['renderCSS']) . '/', strtolower($prototype));
    }

    /**
     * Helper to determine whether a JS file should be generated
     *
     * @param string $prototype
     * @return bool
     */
    protected function shouldGenerateJS(string $prototype): bool
    {
        return (bool)preg_match('/' . implode('|', $this->configuration['renderJS']) . '/', strtolower($prototype));
    }

    /**
     * Write the combination of files
     *
     * @param string $prototype
     * @param string $inheritancePrototype
     * @param string $baseRenderPrototype
     * @param string $propertiesDefinition
     * @param string $propertiesRendering
     * @param string $propTypes
     * @param bool $force
     * @throws FilesException
     */
    protected function writePrototypeToFiles(string $prototype, string $inheritancePrototype, string $baseRenderPrototype, string $propertiesDefinition, string $propertiesRendering, string $propTypes, bool $force = false): bool
    {
        $prototypeDefinition = $this->getPrototype($this->configuration, $prototype, $inheritancePrototype, $baseRenderPrototype, $propertiesDefinition, $propertiesRendering, $propTypes);

        if(FileService::writeFusionFile($prototype, $prototypeDefinition, $this->configuration['packageParentFolder'], $force)) {
            if ($this->shouldGenerateCSS($prototype)) {
                $css = "/** Styles for {$prototype} */" . PHP_EOL;
                FileService::writeFusionFile($prototype, $css, $this->configuration['packageParentFolder'], $force, $this->configuration['cssExtension']);
            }

            if ($this->shouldGenerateJS($prototype)) {
                $js = "// JavaScript for {$prototype}" . PHP_EOL;
                FileService::writeFusionFile($prototype, $js, $this->configuration['packageParentFolder'], $force, $this->configuration['jsExtension']);
            }
        } else {
            return false;
        }

        return true;
    }
}
