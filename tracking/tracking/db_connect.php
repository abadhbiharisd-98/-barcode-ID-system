<?php
/**
 * Database connection configuration for Aiven Cloud MySQL & PHP 8.2+
 * Supports environment variables: DB_SERVER, DB_PORT, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_SSL, BASE_URL
 */

mysqli_report(MYSQLI_REPORT_OFF);

if (!class_exists('Database')) {
    class Database {
        private $host;
        private $port;
        private $username;
        private $password;
        private $database;
        private $useSsl;
        private $sslCa;
        private $baseUrl;
        private $connection;
        private $lastError;

        public function __construct() {
            $uriConfig = $this->parseDatabaseUri($this->envAny(array('DATABASE_URL', 'MYSQL_URL', 'AIVEN_URI'), ''));

            $defaultHost = ($this->envAny(array('DB_PORT', 'MYSQL_PORT'), '') === '12893' && $this->envAny(array('DB_PASSWORD', 'DB_PASS', 'MYSQL_PASSWORD'), '') !== '')
                ? 'mysql-32d19a6e-abadhbihari-33eb.f.aivencloud.com'
                : 'localhost';
            $this->host     = $this->envAny(array('DB_SERVER', 'DB_HOST', 'DB-HOST', 'DB-SERVER', 'MYSQL_HOST'), $uriConfig['host'] ?: $defaultHost);
            $this->port     = (int) $this->envAny(array('DB_PORT', 'DB-PORT', 'MYSQL_PORT'), $uriConfig['port'] ?: '3306');
            $this->username = $this->envAny(array('DB_USERNAME', 'DB_USER', 'DB-USERNAME', 'DB-USER', 'MYSQL_USER'), $uriConfig['user'] ?: 'root');
            $this->password = $this->envAny(array('DB_PASSWORD', 'DB_PASS', 'DB-PASSWORD', 'DB-PASS', 'MYSQL_PASSWORD'), $uriConfig['pass'] ?: '');
            $this->database = $this->envAny(array('DB_NAME', 'DB_DATABASE', 'DB-NAME', 'MYSQL_DATABASE'), $uriConfig['db'] ?: 'tracking_db');
            $this->sslCa    = $this->env('DB_SSL_CA', '');
            $this->baseUrl  = $this->env('BASE_URL', '');

            $sslEnv = strtolower(trim((string) $this->env('DB_SSL', 'true')));
            $this->useSsl = !in_array($sslEnv, array('false', '0', 'off', 'no', 'disabled'), true);

            if ($this->port <= 0) {
                $this->port = 3306;
            }

            if ($this->baseUrl !== '' && !defined('BASE_URL')) {
                define('BASE_URL', rtrim($this->baseUrl, '/'));
            }

            $this->connection = null;
            $this->lastError  = '';
        }

        private function parseDatabaseUri($uri) {
            $out = array('host' => '', 'port' => '', 'user' => '', 'pass' => '', 'db' => '');
            if ($uri === '' || strpos($uri, '://') === false) {
                return $out;
            }
            $parts = @parse_url($uri);
            if (!is_array($parts)) {
                return $out;
            }
            $out['host'] = $parts['host'] ?? '';
            $out['port'] = isset($parts['port']) ? (string) $parts['port'] : '';
            $out['user'] = isset($parts['user']) ? urldecode($parts['user']) : '';
            $out['pass'] = isset($parts['pass']) ? urldecode($parts['pass']) : '';
            $out['db']   = isset($parts['path']) ? ltrim($parts['path'], '/') : '';
            return $out;
        }

        public function getEnvStatus() {
            return array(
                'DB_SERVER'   => $this->envAny(array('DB_SERVER', 'DB_HOST', 'DB-HOST', 'DB-SERVER', 'MYSQL_HOST', 'DATABASE_URL'), '') !== '',
                'DB_PORT'     => $this->envAny(array('DB_PORT', 'DB-PORT', 'MYSQL_PORT', 'DATABASE_URL'), '') !== '',
                'DB_USERNAME' => $this->envAny(array('DB_USERNAME', 'DB_USER', 'DB-USERNAME', 'DB-USER', 'MYSQL_USER', 'DATABASE_URL'), '') !== '',
                'DB_PASSWORD' => $this->envAny(array('DB_PASSWORD', 'DB_PASS', 'DB-PASSWORD', 'DB-PASS', 'MYSQL_PASSWORD', 'DATABASE_URL'), '') !== '',
                'DB_NAME'     => $this->envAny(array('DB_NAME', 'DB_DATABASE', 'DB-NAME', 'MYSQL_DATABASE', 'DATABASE_URL'), '') !== '',
            );
        }

        private function envAny($keys, $default = '') {
            foreach ($keys as $key) {
                $val = $this->env($key, '');
                if ($val !== '') {
                    return $val;
                }
            }
            return $default;
        }

        private function env($key, $default = '') {
            $val = getenv($key);
            if ($val !== false && $val !== '') {
                return $val;
            }
            if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
                return $_ENV[$key];
            }
            if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
                return $_SERVER[$key];
            }
            return $default;
        }

        public function connect() {
            if ($this->connection instanceof mysqli) {
                return $this->connection;
            }

            if ($this->host === '' || $this->username === '' || $this->database === '') {
                $this->lastError = 'Database environment variables (DB_SERVER, DB_USERNAME, DB_NAME) are not configured.';
                return null;
            }

            $mysqli = mysqli_init();
            if (!$mysqli) {
                $this->lastError = 'mysqli_init() failed.';
                return null;
            }

            $mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);

            $flags = 0;
            if ($this->useSsl) {
                $caPath = ($this->sslCa !== '' && file_exists($this->sslCa)) ? $this->sslCa : null;
                $mysqli->ssl_set(null, null, $caPath, null, null);
                $flags = MYSQLI_CLIENT_SSL;
                if ($caPath === null && defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
                    $flags |= MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
                }
            }

            $connected = @$mysqli->real_connect(
                $this->host,
                $this->username,
                $this->password,
                $this->database,
                $this->port,
                null,
                $flags
            );

            if (!$connected || $mysqli->connect_errno) {
                $this->lastError = $mysqli->connect_error ? $mysqli->connect_error : 'Unable to connect to MySQL server.';
                return null;
            }

            $mysqli->set_charset('utf8mb4');
            $this->connection = $mysqli;
            return $this->connection;
        }

        public function getError() {
            return $this->lastError;
        }

        public function getConfig() {
            return array(
                'host' => $this->host,
                'port' => $this->port,
                'username' => $this->username,
                'database' => $this->database,
                'ssl' => $this->useSsl,
                'base_url' => $this->baseUrl,
            );
        }
    }
}

$dbManager = new Database();
$conn = $dbManager->connect();
$db_error = $dbManager->getError();
