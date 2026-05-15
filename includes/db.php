<?php
if (!defined('DB_HOST'))   define('DB_HOST',   'localhost');
if (!defined('DB_USER'))   define('DB_USER',   'root');
if (!defined('DB_PASS'))   define('DB_PASS',   '');
if (!defined('DB_NAME'))   define('DB_NAME',   'ecommerce_db');
if (!defined('SITE_NAME')) define('SITE_NAME', 'ShopNest');
if (!defined('SITE_URL'))  define('SITE_URL',  'http://localhost/htdocs1/New folder/ecommerce3');
if (!defined('CURRENCY'))  define('CURRENCY',  '$');
if (!defined('TAX_RATE'))  define('TAX_RATE',  0.08);

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['success'=>false,'message'=>'DB Error: '.$e->getMessage()]));
        }
    }
    return $pdo;
}
?>
