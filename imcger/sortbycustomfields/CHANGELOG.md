# Sort by custom fields

## Changelog
- v1.1.0-rc2 14.12.2026
  - Fixed: SQL Error when select by usergroup.

- v1.1.0-rc1 13.12.2026
  - Changed: Do not list empty fields from this table at the beginning or end of the list
  - Added: Custom fields to Sort by select box.
  - Added: Search for members based on custom profile field entries.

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
