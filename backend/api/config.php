<?php
declare(strict_types=1);
// Set these values in your hosting control panel. Never commit real production credentials.
const DB_HOST = 'localhost';
const DB_NAME = 'campus_print_centre';
const DB_USER = 'root';
const DB_PASS = '';
const TOKEN_DAYS = 7;
const MAX_PDF_BYTES = 15 * 1024 * 1024;
const PDF_STORAGE = __DIR__ . '/../storage/pdfs/';
