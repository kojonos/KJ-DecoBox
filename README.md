# ᴋᴊ DecoBox

A dedicated CSS and LESS management extension for Flarum 2.

DecoBox provides a structured design workspace directly
within the Flarum administration panel.

## Features

- Separate design areas for forum, media and dark mode styles.
- Additional storage area for unused CSS and LESS snippets.
- CodeMirror editor with syntax highlighting.
- Line numbers and automatic line wrapping.
- LESS compilation validation before saving.
- Automatic backup before overwriting existing files.
- Protection against conflicting changes.
- Persistent design storage outside the extension directory.
- Administrator-only access.
- English and German translations.

## Design areas

| Area | Purpose |
| --- | --- |
| Forum Design | General forum styling |
| Media Design | Responsive and device-specific styling |
| Dark Mode | Dark mode customization |
| Storage | Inactive CSS and LESS snippets |

The Storage area is not included in the compiled forum stylesheet.

## Requirements

- Flarum >= 2.0.2 and < 2.1.0

Developed and tested with Flarum 2.0.2.

## Installation

Install via Composer:

```bash
composer require kojonos/kj-decobox:"^1.0"
```

Enable DecoBox in the Flarum administration panel.

## Persistent storage

DecoBox stores custom design files in:

    storage/decobox/

The following files are managed:

    forum.less
    media.less
    dark.less
    storage.less

Existing files are not overwritten during initialization.

Design files are stored independently of the extension
package and are intended to remain available after updates,
deactivation and reinstallation.

Regular backups of the storage directory are recommended.

## Usage

Enable DecoBox in the Flarum administration panel,
open its settings page and select a design area.

Edit your CSS or LESS and save your changes.

## License

MIT

## Author

Kojonos
