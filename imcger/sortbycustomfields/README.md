# Sort by custom fields

## Description
With this extension, you can search for members based on entries in custom profile fields and sort the member list by these custom profile fields.
This extension adds search fields for profile fields of the “Text”, “Textarea” or “URL” type.

[![Tests](https://github.com/IMC-GER/phpBB-Sort-by-Custom-Fields/actions/workflows/tests.yml/badge.svg)](https://github.com/IMC-GER/phpBB-Sort-by-Custom-Fields/actions/workflows/tests.yml)

## Requirements
- phpBB >= 3.3.1 and < 4.0.0-dev
- php 8.0.0 or higher

## Installation
Copy the extension to `phpBB3/ext/imcger/sortbycustomfields`.
Go to “ACP” > “Customise” > “Manage extensions” and enable the “Sort by custom fields” extension.

## Update
- Navigate in the ACP to “Customise” -> “Manage extensions”.
- Click the `Disable` link for “Sort by custom fields”.
- Delete the `sortbycustomfields` folder from `phpBB3/ext/imcger/`.
- Copy the extension to `phpBB3/ext/imcger/sortbycustomfields`.
- Navigate in the ACP to “Customise” -> “Manage extensions” and enable the “Sort by custom fields” extension.

## Uninstallation
- Navigate in the ACP to “Customise” -> “Manage extensions”.
- Click the `Disable` link for “Sort by custom fields”.
- To permanently uninstall, click `Delete Data`, then delete the `sortbycustomfields` folder from `phpBB3/ext/imcger/`.

## License
[GPLv2](https://www.gnu.org/licenses/old-licenses/gpl-2.0.en.html)
