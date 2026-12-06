<?php
/**
 * Facebook Login (OAuth 2.0) Configuration
 * Set FACEBOOK_APP_ID and FACEBOOK_APP_SECRET in Railway Environment Variables
 * (or paste your Meta App ID and App Secret below for local testing).
 */
return [
    'app_id'     => trim((string)(getenv('FACEBOOK_APP_ID') ?: '')),
    'app_secret' => trim((string)(getenv('FACEBOOK_APP_SECRET') ?: '')),
];
