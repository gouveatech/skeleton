<?php

declare(strict_types=1);

/*
 * Environment variables this application reads, and the configuration key each one overrides.
 * This is also the allowlist: other process variables are ignored, other names in .env are an error.
 *
 * Types: string, boolean, integer, environment.
 */
return [
    'APP_NAME' => ['app.name', 'string'],
    'APP_ENV' => ['app.environment', 'environment'],
    'APP_DEBUG' => ['app.debug', 'boolean'],
    'LOG_CHANNEL' => ['logging.channel', 'string'],
    'LOG_LEVEL' => ['logging.level', 'string'],
    'LOG_RETENTION_DAYS' => ['logging.retention_days', 'integer'],
    'SECURITY_HSTS_MAX_AGE' => ['security.hsts_max_age', 'integer'],
];
