# Third-party notices

The [MIT License](LICENSE) covers eraCms code. Third-party components retain their own licenses.

- **TinyMCE 4.7.9** is vendored in [`public/plugins/tinymce/`](public/plugins/tinymce/) and loaded as a separate script by the admin. The [matching upstream release and source](https://github.com/tinymce/tinymce/tree/4.7.9) carry the [GNU Lesser General Public License, version 2.1](public/plugins/tinymce/LICENSE). Keep its notices and license when redistributing it and meet the LGPL's source requirements, including for any changes to TinyMCE itself. This is not a TinyMCE 8 build.
- **`nette/schema` and `nette/utils`** are available under BSD-3-Clause (with GPL alternatives). See the license files shipped with the installed Composer packages.

For other packages, see the installed dependencies and their license files. `composer licenses` and `pnpm licenses list` list the resolved dependency licenses.
