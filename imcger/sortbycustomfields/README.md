# Sort by custom fields

## Description
This extension allows you to sort the member list according to the custom profile fields.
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

## Changelog
- v1.0.2 05.12.2026
  - Added: Range check for requested variables.
  - Added: Encoding of URL parameter.
  - Fixed: The memory allocated for the SQL query is not released.
  - Fixed: The SQL query does not work with PostgreSQL.
  - Fixed: SQL error, no values specified for SQL IN comparison.
  - Fixed: When using the “Find a Member” feature, an incorrect list was displayed.

- v1.0.1 13.03.2026
  - Fixed: SQL injection risk by GET var ´imcsort´ 
  - Fixed: Sorted by uppercase and lowercase letters

- v1.0.0 20.10.2025

## License
[GPLv2](https://www.gnu.org/licenses/old-licenses/gpl-2.0.en.html)
