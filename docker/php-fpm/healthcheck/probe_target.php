<?php
/**
 * Target eksekusi untuk FastCGI healthcheck probe (Stage 3).
 * Berada di DALAM image (/usr/local/etc/fpm-health/), bukan di ./app.
 *
 * output diharapkan: "OK PHP 8.2.x ENV:<nilai>"
 * - "OK PHP" & "PHP 8.2" dipakai probe sebagai bukti eksekusi PHP nyata.
 * - ENV hanya diagnostik (menguji clear_env = no); TIDAK dipakai sebagai syarat lolos.
 */
printf('OK PHP %s ENV:%s', PHP_VERSION, getenv('SIMANTAP_PROBE_ENV') ?: 'unset');
