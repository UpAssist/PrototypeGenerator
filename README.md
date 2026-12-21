# UpAssist.PrototypeGenerator

## What does this package do?

This package lets you create scaffolding for prototypes for Neos using the commandline.

![](https://p46.f4.n0.cdn.getcloudapp.com/items/GGu4k4pN/d492e2c4-28e8-4ca5-88ae-d838a7962c6c.gif?source=viewer&v=893eebfe8476b5bca3b54842ca7e6ebe)

## Why did you make this?

Working with an Atomic setup in Neos often requires creating quite some files for a single NodeType.

Fusion files, CSS files and sometimes specific JS files as well.

While working with templates like textExpander or livetemplates in PhpStorm, still creating the files takes up some
time.

Not anymore! 😃

## Compatibility

| Version | Neos |
| --- | --- |
| 1.1.x, 1.2.x | 8.3, 8.4, 9.0, 9.1, 9.2 |
| 1.0.0 | Neos 9 only, and `generator:prototype` is broken: use 1.1 |
| 0.3.x | Neos 8 |

## ⚙️ How to install

Simply run the composer command to install the package.

```composer require upassist/prototypegenerator --dev```

## How to setup

### 🚀 Quick Setup

Copy the following Settings and set your defaults:

```yaml
UpAssist:
  PrototypeGenerator:
    # Set a default packageKey and you don't have to write the full `Vendor.Package` prefix every time  (but you still can) (optional)
    packageKey: ''
    # Folder structure (in array format) leading to your package
    packageParentFolder: ['DistributionPackages']
    # The rendering prototypes
    # For document, content and collection you can list the additional prototypes to render
    rendering:
      document:
        - template
      content:
        - organism
        - molecule
        - atom
      collection:
        - organism
        - molecule
        - atom
    # List of types you also want to create a CSS file
    renderCSS: [ 'template', 'organism', 'molecule', 'atom' ]
    # List of types you also want to create a JS file
    renderJS: [ 'organism' ]
    # The file extension used for rendering the CSS file (i.e. `css`, `scss`, `sass`, `less`)
    cssExtension: 'css'
    # The file extension used for rendering the JS file (i.e. `js`, `jsx`)
    jsExtension: 'js'
    # The name for your extendedRenderer (optional, but required in the default setup since the default templates use this)
    extendedRenderer: ''
```

### 👉🏻 Advanced Setup

Take a look at all the Settings where you can set defaults for how you would like to render your prototypes, change the inheritance and more.

## 📘 How to use

There are a couple of commands at your disposal:

| Command                      | Params          | Example                                                             |
|------------------------------|-----------------|---------------------------------------------------------------------|
| `generator:prototype`        | --nodeType      | `./flow generator:prototype Content.TextWithImage`                  |
| `generator:atom`             | --prototypeName | `./flow generator:atom Text`                                        |
| `generator:molecule`         | --prototypeName | `./flow generator:molecule TextWithImage`                           |
| `generator:organism`         | --prototypeName | `./flow generator:organism TextWithImage`                           |
| `generator:template`         | --prototypeName | `./flow generator:template Article`                                 |
| `generator:extendedrenderer` | --prototypeName | `./flow generator:extendedrenderer Vendor.Package:ExtendedRenderer` |
| `generator:xlf`              | --nodeType      | `./flow generator:xlf Content.Text`                                 |

💡 All commands support the `--force` parameter to overwrite files that are already created.

💡 You can use the full name of your prototype, and if you set a packageKey in the settings, you can omit it here. (I.e. Neos.NodeTypes:Content.Text becomes Content.Text)

## 💡 Nice to know
- The default templates add a `@Todo` in the generated files (you can modify this in the Settings) allowing you to use your IDE to see what you still must implement, probably best to remove it after you are done.
- You can modify the default templates to your liking using sprintf syntax to substitute strings; the settings show you what you can use.
- You can modify one or multiple templates. Or none if you like the defaults.
- This is build with atomic fusion use in mind, but should be possible to be used without that.
- Did I mention the generator created the content prototype and all atomic parts as well if you want it to? 😎

## 🧬 How the type is determined
Whether a NodeType is a document, a collection or content is read from its super types, so you can name it any way you like:

| Super type | Rendered as |
| --- | --- |
| `Neos.Neos:Document` | document |
| `Neos.Neos:ContentCollection` | collection |
| `Neos.Neos:Content` | content |

The atomic parts get the name of the NodeType without its `Document`, `Content`, `Collection` or `ContentCollection` part: both `Vendor.Package:Content.Text` and `Vendor.Package:Text` get `Vendor.Package:Component.Molecule.Text`.
The name only decides when a NodeType has none of these super types (e.g. a mixin), or more than one (e.g. both content and collection).

## 🧩 Property types
Every property gets a PropType and a default value that fit its type:

| Property type | PropType | Default |
| --- | --- | --- |
| `string` (or no type) | `PropTypes.string` | `''` |
| `integer` | `PropTypes.integer` | `0` |
| `float` | `PropTypes.float` | `0.0` |
| `boolean` | `PropTypes.boolean` | `false` |
| `array`, `array<...>` | `PropTypes.arrayOf(PropTypes.any)` | `null` |
| everything else (`DateTime`, `reference`, `references`, images, ...) | `PropTypes.any` | `null` |

The types in the last two rows can't be printed as text, so the generated prototype gets a `<!-- @Todo render image -->` comment for them instead of `{props.image}`.

Change them or add your own types in the settings (`rendering` is optional, the default is `{props.%s}`):

```yaml
UpAssist:
  PrototypeGenerator:
    propertyTypes:
      'Neos\Media\Domain\Model\ImageInterface':
        propType: "${PropTypes.instanceOf('Neos\\Media\\Domain\\Model\\ImageInterface')}"
        default: 'null'
        rendering: '<!-- @Todo render the image %s -->'
```

## 🧠 Thought about but not yet implemented...
- ~~Generate XLIFF files for all nodeTypes and defined language dimensions [#3](https://github.com/UpAssist/PrototypeGenerator/issues/3#issue-1035466387)~~
- ~~Implement more defaults for properties [#2](https://github.com/UpAssist/PrototypeGenerator/issues/2#issue-1035465542)~~
- ...

## 🤔 Afterthought...
This really was not meant to be ready and could probably be better thought through. However, it works pretty decent for the setup I work with and am very happy with the amount of time saved using this tool.
I really hope it makes your Neos development life easier and welcome pull requests of course 😊

Thanks for reading this far and if you like it, let me know 🙂.

— _Henjo_
