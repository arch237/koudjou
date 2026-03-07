<?php
/**
 * Koudjou Platform - Database Configuration
 */

// Enable output compression
if (!ob_start("ob_gzhandler")) ob_start();

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'koudjou_platform');
define('DB_PORT', 3306);

// App Configuration
define('APP_NAME', 'Koudjou Platform');
define('APP_URL', 'http://localhost/koudjou-platform');
define('APP_ENV', 'development');

// Global connection variable
$connection = null;

/**
 * Initialize database connection
 */
function initConnection() {
    global $connection;
    
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $connection = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT);
        $connection->set_charset("utf8mb4");
        
        // Performance optimizations (safe session-level only)
        $connection->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
        $connection->query("SET SESSION wait_timeout = 28800"); // 8 hours
        $connection->query("SET SESSION interactive_timeout = 28800"); // 8 hours
        
        return $connection;
        
    } catch (mysqli_sql_exception $e) {
        error_log("Database Connection Error: " . $e->getMessage());
        if (APP_ENV === 'development') {
            die("<h2>Database Connection Error</h2><p>" . $e->getMessage() . "</p>");
        } else {
            die("Database connection error. Please try again later.");
        }
    }
}

// Initialize connection
$connection = initConnection();

/**
 * Get database connection
 */
function getConnection() {
    global $connection;
    return $connection;
}

/**
 * Execute a query with proper error handling
 */
function executeQuery($sql, $params = [], $types = '') {
    global $connection;
    
    try {
        if (APP_ENV === 'development') {
            error_log("Executing SQL: " . $sql);
        }
        
        $stmt = $connection->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $connection->error . " - SQL: " . $sql);
        }
        
        if (!empty($params)) {
            if (empty($types)) {
                $types = '';
                foreach ($params as $param) {
                    if (is_int($param)) $types .= 'i';
                    elseif (is_float($param)) $types .= 'd';
                    elseif (is_string($param)) $types .= 's';
                    else $types .= 's';
                }
            }
            // Create references for bind_param (required by bind_param signature)
            $refs = [];
            foreach ($params as $key => &$param) {
                $refs[$key] = &$param;
            }
            $stmt->bind_param($types, ...$refs);
        }
        
        $stmt->execute();
        return $stmt;
        
    } catch (Exception $e) {
        error_log("Database Error: " . $e->getMessage());
        if (APP_ENV === 'development') {
            throw $e;
        }
        return false;
    }
}

/**
 * Get a single row
 */
function getRow($sql, $params = [], $types = '') {
    try {
        $stmt = executeQueryTimed($sql, $params, $types);
        
        if ($stmt && $stmt !== false) {
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();
            return $row;
        }
    } catch (Exception $e) {
        error_log("getRow Error: " . $e->getMessage());
    }
    
    return null;
}

/**
 * Get multiple rows
 */
function getRows($sql, $params = [], $types = '') {
    try {
        $stmt = executeQueryTimed($sql, $params, $types);
        
        if ($stmt && $stmt !== false) {
            $result = $stmt->get_result();
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $stmt->close();
            return $rows;
        }
    } catch (Exception $e) {
        error_log("getRows Error: " . $e->getMessage());
    }
    
    return [];
}

/**
 * Get a single value from the first column of the first row
 */
function getValue($sql, $params = [], $types = '') {
    try {
        $stmt = executeQuery($sql, $params, $types);
        
        if ($stmt && $stmt !== false) {
            $result = $stmt->get_result();
            if ($row = $result->fetch_array()) {
                $value = $row[0];
                $stmt->close();
                return $value;
            }
            $stmt->close();
        }
    } catch (Exception $e) {
        error_log("getValue Error: " . $e->getMessage());
    }
    
    return null;
}

/**
 * Insert and get ID
 */
function insertAndGetId($sql, $params = [], $types = '') {
    global $connection;
    
    try {
        $stmt = executeQuery($sql, $params, $types);
        
        if ($stmt && $stmt !== false) {
            $inserted_id = $connection->insert_id;
            $stmt->close();
            return $inserted_id;
        }
    } catch (Exception $e) {
        error_log("insertAndGetId Error: " . $e->getMessage());
    }
    
    return false;
}

/**
 * Execute statement and return boolean
 */
function executeStatement($sql, $params = [], $types = '') {
    try {
        $stmt = executeQuery($sql, $params, $types);
        
        if ($stmt && $stmt !== false) {
            $affected_rows = $stmt->affected_rows;
            $stmt->close();
            return $affected_rows > 0;
        }
    } catch (Exception $e) {
        error_log("executeStatement Error: " . $e->getMessage());
    }
    
    return false;
}

/**
 * Check if a record exists
 */
function recordExists($sql, $params = [], $types = '') {
    $row = getRow($sql, $params, $types);
    return !empty($row);
}

/**
 * Get count of records
 */
function getCount($sql, $params = [], $types = '') {
    $row = getRow($sql, $params, $types);
    if ($row) {
        return (int)reset($row);
    }
    return 0;
}

/**
 * Check if table exists
 */
function tableExists($table_name) {
    global $connection;
    try {
        $result = $connection->query("SHOW TABLES LIKE '$table_name'");
        return $result && $result->num_rows > 0;
    } catch (Exception $e) {
        error_log("tableExists Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Begin transaction
 */
function beginTransaction() {
    global $connection;
    $connection->begin_transaction();
}

/**
 * Commit transaction
 */
function commitTransaction() {
    global $connection;
    $connection->commit();
}

/**
 * Rollback transaction
 */
function rollbackTransaction() {
    global $connection;
    $connection->rollback();
}

/**
 * Get the last inserted ID
 */
function getLastInsertId() {
    global $connection;
    return $connection->insert_id;
}

/**
 * Escape string for safe use in queries
 */
function escapeString($string) {
    global $connection;
    return $connection->real_escape_string($string);
}

/**
 * Get the number of affected rows
 */
function affectedRows() {
    global $connection;
    return $connection->affected_rows;
}

/**
 * Get the last error message
 */
function getLastError() {
    global $connection;
    return $connection->error;
}

/**
 * Debug function to print query with parameters
 */
function debugQuery($sql, $params = []) {
    if (empty($params)) {
        return $sql;
    }
    
    foreach ($params as $param) {
        if (is_string($param)) {
            $sql = preg_replace('/\?/', "'" . addslashes($param) . "'", $sql, 1);
        } elseif (is_null($param)) {
            $sql = preg_replace('/\?/', 'NULL', $sql, 1);
        } elseif (is_bool($param)) {
            $sql = preg_replace('/\?/', $param ? '1' : '0', $sql, 1);
        } else {
            $sql = preg_replace('/\?/', $param, $sql, 1);
        }
    }
    
    return $sql;
}

/**
 * Insert data into table
 * 
 * @param string $table Table name
 * @param array $data Associative array of column => value
 * @param string $types Type string for params (optional)
 * @return int|false Last insert ID on success, false on failure
 */
function insertData($table, $data, $types = '') {
    if (empty($data) || empty($table)) {
        return false;
    }
    
    $columns = array_keys($data);
    $values = array_values($data);
    $placeholders = array_fill(0, count($columns), '?');
    
    $sql = "INSERT INTO " . escapeString($table) . " (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
    
    $result = executeQuery($sql, $values, $types);
    
    if ($result) {
        global $connection;
        return $connection->insert_id;
    }
    
    return false;
}

/**
 * Update data in table
 * 
 * @param string $table Table name
 * @param array $data Associative array of column => value
 * @param string $where WHERE clause
 * @param array $params Parameters for WHERE clause
 * @param string $types Type string for params (optional)
 * @return bool True on success
 */
function updateData($table, $data, $where = '', $params = [], $types = '') {
    if (empty($data) || empty($table)) {
        return false;
    }
    
    $set = [];
    $values = [];
    
    foreach ($data as $column => $value) {
        if (strpos($value, '+') !== false || strpos($value, '-') !== false) {
            // Handle increment/decrement expressions like 'views_count + 1'
            $set[] = "$column = $value";
        } else {
            $set[] = "$column = ?";
            $values[] = $value;
        }
    }
    
    $sql = "UPDATE " . escapeString($table) . " SET " . implode(', ', $set);
    
    if (!empty($where)) {
        $sql .= " WHERE " . $where;
        $values = array_merge($values, $params);
    }
    
    return executeStatement($sql, $values, $types);
}

/**
 * Delete data from table
 * 
 * @param string $table Table name
 * @param string $where WHERE clause
 * @param array $params Parameters for WHERE clause
 * @param string $types Type string for params (optional)
 * @return bool True on success
 */
function deleteData($table, $where = '', $params = [], $types = '') {
    if (empty($table) || empty($where)) {
        return false;
    }
    
    $sql = "DELETE FROM " . escapeString($table) . " WHERE " . $where;
    
    return executeStatement($sql, $params, $types);
}

// Register shutdown function
register_shutdown_function(function() {
    global $connection;
    if ($connection) {
        $connection->close();
    }
});

/**
 * Simple file-based caching system
 */
define('CACHE_DIR', __DIR__ . '/../cache/');
define('CACHE_TTL', 300); // 5 minutes default

/**
 * Get cached data
 */
function getCache($key) {
    $file = CACHE_DIR . md5($key) . '.cache';
    if (file_exists($file)) {
        $data = unserialize(file_get_contents($file));
        if ($data['expires'] > time()) {
            return $data['value'];
        }
        unlink($file); // Remove expired cache
    }
    return null;
}

/**
 * Set cached data
 */
function setCache($key, $value, $ttl = CACHE_TTL) {
    $file = CACHE_DIR . md5($key) . '.cache';
    $data = [
        'value' => $value,
        'expires' => time() + $ttl
    ];
    file_put_contents($file, serialize($data));
}

/**
 * Clear cache
 */
function clearCache($key = null) {
    if ($key) {
        $file = CACHE_DIR . md5($key) . '.cache';
        if (file_exists($file)) {
            unlink($file);
        }
    } else {
        // Clear all cache
        $files = glob(CACHE_DIR . '*.cache');
        foreach ($files as $file) {
            unlink($file);
        }
    }
}

/**
 * Get cached query result
 */
function getCachedRows($sql, $params = [], $types = '', $ttl = CACHE_TTL) {
    $key = 'query_' . md5($sql . serialize($params));
    $cached = getCache($key);
    if ($cached !== null) {
        return $cached;
    }
    $result = getRows($sql, $params, $types);
    setCache($key, $result, $ttl);
    return $result;
}

/**
 * Get cached single row
 */
function getCachedRow($sql, $params = [], $types = '', $ttl = CACHE_TTL) {
    $key = 'row_' . md5($sql . serialize($params));
    $cached = getCache($key);
    if ($cached !== null) {
        return $cached;
    }
    $result = getRow($sql, $params, $types);
    setCache($key, $result, $ttl);
    return $result;
}

/**
 * Performance monitoring
 */
function startTimer() {
    return microtime(true);
}

function endTimer($start, $label = 'Query') {
    $end = microtime(true);
    $duration = ($end - $start) * 1000; // Convert to milliseconds
    if ($duration > 100) { // Log slow queries (>100ms)
        error_log("{$label} took {$duration}ms: " . debug_backtrace()[1]['file'] . ':' . debug_backtrace()[1]['line']);
    }
    return $duration;
}

/**
 * Optimized query execution with timing
 */
function executeQueryTimed($sql, $params = [], $types = '') {
    $start = startTimer();
    $result = executeQuery($sql, $params, $types);
    endTimer($start, 'Database Query');
    return $result;
}

/**
 * Get asset version for cache busting
 */
function getAssetVersion($file) {
    $path = __DIR__ . '/../' . $file;
    if (file_exists($path)) {
        return filemtime($path);
    }
    return time();
}
?>