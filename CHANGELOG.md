# Changelog

All notable changes to `laravel-pagination` will be documented in this file

## 2.0.0

- Support Laravel 12 and 13; require PHP 8.2+ (Laravel 10 and 11 are no longer supported).
- `currentPage()` is always an integer, so the active page is marked when the page comes from a string (e.g. the query string).
- `start()` returns 0 when there are no results (was 1, giving "1 to 0 of 0").
- Guard against a zero `perPage`.
- Add a PHPUnit test suite and a CI matrix (PHP 8.2–8.5, Laravel 12/13).
