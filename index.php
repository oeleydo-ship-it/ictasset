<?php

/**
 * Shared Hosting / cPanel Root Fallback Entry Point.
 *
 * Point your domain or subdomain document root directly to `public/` whenever
 * possible. When a hosting panel restricts changing the document root and
 * requests land on the project root, this file delegates cleanly to `public/index.php`.
 */
require __DIR__.'/public/index.php';
