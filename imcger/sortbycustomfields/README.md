# Sort by custom fields

## Description
This extension allows you to search for members based on custom profile field entries and sort the member list according to the custom profile fields.
You can sort by location or other fields.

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
