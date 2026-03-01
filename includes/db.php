<?php
// __DIR__ = .../includes → dirname = project root
if (!defined('PROJECT_ROOT')) define('PROJECT_ROOT', dirname(__DIR__));
define('DB_PATH', PROJECT_ROOT . '/database.db');

function getDB() {
    static $db = null;
    if ($db === null) {
        try {
            $db = new PDO('sqlite:' . DB_PATH);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $db->exec('PRAGMA foreign_keys = ON;');
            initDB($db);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:40px;color:#c00;"><h2>Error de Base de Datos</h2><p>'.$e->getMessage().'</p><p>Asegúrate de que PHP tiene extensión PDO SQLite habilitada.</p></div>');
        }
    }
    return $db;
}

function initDB($db) {
    $db->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            email TEXT,
            role TEXT DEFAULT 'user',
            banned INTEGER DEFAULT 0,
            ban_message TEXT DEFAULT 'Tu cuenta ha sido suspendida. Contacta al administrador.',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS admin_users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            image TEXT,
            base_price REAL DEFAULT 0,
            current_price REAL DEFAULT 0,
            active INTEGER DEFAULT 1,
            sort_order INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS commissions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            product_id INTEGER,
            description TEXT,
            status TEXT DEFAULT 'requested',
            payment_status TEXT DEFAULT 'awaiting',
            admin_notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (product_id) REFERENCES products(id)
        );

        CREATE TABLE IF NOT EXISTS commission_phases (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            commission_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            description TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (commission_id) REFERENCES commissions(id)
        );

        CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            value TEXT
        );

        CREATE TABLE IF NOT EXISTS files (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            original_name TEXT NOT NULL,
            stored_name TEXT NOT NULL,
            file_size INTEGER DEFAULT 0,
            mime_type TEXT,
            description TEXT,
            uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS user_files (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            file_id INTEGER NOT NULL,
            assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE,
            UNIQUE(user_id, file_id)
        );

        CREATE TABLE IF NOT EXISTS user_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            commission_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            message TEXT NOT NULL,
            read_at DATETIME DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (commission_id) REFERENCES commissions(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
    ");

    // Insert default admin
    $check = $db->query("SELECT COUNT(*) as c FROM admin_users")->fetch();
    if ($check['c'] == 0) {
        $hash = password_hash('1234', PASSWORD_DEFAULT);
        $db->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)")->execute(['Admin', $hash]);
    }

    // Default settings
    $defaults = [
        'site_title'             => 'CommissionHub',
        'maintenance_mode'       => '0',
        'maintenance_message'    => 'Estamos realizando tareas de mantenimiento. Volveremos pronto. Disculpa las molestias.',
        'maintenance_title'      => '🔧 En Mantenimiento',
        'dashboard_title'        => 'Bienvenido a CommissionHub',
        'dashboard_description'  => 'Aquí puedes gestionar tus comisiones de arte. Solicita una nueva comisión, revisa el estado de tus pedidos o consulta nuestro catálogo de servicios.',
        'site_logo'              => '',
        'ban_default_message'    => 'Tu cuenta ha sido suspendida. Contacta al administrador.',
        'about_title'            => 'Sobre Nosotros',
        'about_content'          => 'Somos un estudio de arte digital especializado en comisiones personalizadas. Nuestro equipo de artistas trabaja para dar vida a tus ideas con dedicación y creatividad.',
        'about_extra'            => '',
    ];
    foreach ($defaults as $k => $v) {
        $db->prepare("INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)")->execute([$k, $v]);
    }
}

function getSetting($key, $default = '') {
    $db = getDB();
    $stmt = $db->prepare("SELECT value FROM settings WHERE key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['value'] : $default;
}

function setSetting($key, $value) {
    $db = getDB();
    $db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)")->execute([$key, $value]);
}
