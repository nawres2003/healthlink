<?php
/**
 * ========================================
 * HealthLink - Configuration
 * ========================================
 */

define("DB_HOST", "localhost");
define("DB_NAME", "healthlink");
define("DB_USER", "root");
define("DB_PASS", "");

define("BASE_URL", "http://localhost/healthlink/public/");
define("APP_NAME", "HealthLink");
define("APP_VERSION", "2.0.0");

// Upload configuration
define("UPLOAD_DIR", __DIR__ . "/../../uploads/");
define("MAX_FILE_SIZE", 5 * 1024 * 1024); // 5MB
define("ALLOWED_EXTENSIONS", ["pdf", "jpg", "jpeg", "png", "doc", "docx"]);

// Session security
define("SESSION_LIFETIME", 3600); // 1 hour
