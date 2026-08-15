<?php
class Database {
    private string $db_file;

    public function __construct() {
        $this->db_file = __DIR__ . '/../storage/sbitar.sqlite';
    }

    public function connect() {
        try {
            $storage = dirname($this->db_file);
            if (!is_dir($storage)) {
                mkdir($storage, 0777, true);
            }

            $conn = new PDO('sqlite:' . $this->db_file);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $conn->exec('PRAGMA foreign_keys = ON');

            $this->initialize($conn);

            return $conn;
        } catch(PDOException $e) {
            die("DB Connection failed: " . $e->getMessage());
        }
    }

    private function initialize(PDO $conn): void {
        $conn->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL UNIQUE,
                username TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL CHECK (role IN ('patient', 'dentist', 'admin')),
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS profil (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                nom TEXT,
                prenom TEXT,
                sexe TEXT,
                nationalite TEXT,
                date_naissance TEXT,
                age INTEGER DEFAULT 0,
                lieu_naissance TEXT,
                governorat TEXT,
                rue TEXT,
                code_zip TEXT,
                maladie TEXT,
                blood_type TEXT,
                type_paiement TEXT DEFAULT 'espece',
                numero_card TEXT,
                type_card TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS appointments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                patient_username TEXT NOT NULL,
                dentist_username TEXT NOT NULL,
                appointment_date TEXT NOT NULL,
                appointment_time TEXT NOT NULL,
                reason TEXT,
                state TEXT NOT NULL DEFAULT 'pending',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS sessions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                patient_id INTEGER NOT NULL,
                dentist_id INTEGER NOT NULL,
                operation_name TEXT NOT NULL,
                total_price REAL NOT NULL DEFAULT 0,
                status_session TEXT NOT NULL DEFAULT 'non_paid',
                session_date TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (dentist_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS session_teeth (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                session_id INTEGER NOT NULL,
                tooth_code TEXT NOT NULL,
                tooth_type TEXT DEFAULT 'permanent',
                status_teeth TEXT DEFAULT 'caries',
                status_work TEXT DEFAULT 'to_do',
                FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS teeth (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                dentist_username TEXT NOT NULL,
                tooth_code TEXT NOT NULL,
                tooth_type TEXT DEFAULT 'permanent',
                status_teeth TEXT DEFAULT 'caries',
                status_work TEXT DEFAULT 'to_do',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS signature (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                dentist_id INTEGER NOT NULL UNIQUE,
                signature_draw TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (dentist_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS certificate_requests (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                patient_id INTEGER NOT NULL,
                dentist_id INTEGER NOT NULL,
                reason TEXT,
                status TEXT NOT NULL DEFAULT 'pending',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (dentist_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS medical_certificate (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                dentist_id INTEGER NOT NULL,
                patient_id INTEGER NOT NULL,
                reason TEXT,
                prix REAL DEFAULT 0,
                signature_id INTEGER,
                content TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS verification_codes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                code TEXT NOT NULL,
                expires_at TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS medicines (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT,
                price REAL NOT NULL DEFAULT 0,
                stock INTEGER NOT NULL DEFAULT 0,
                image_path TEXT,
                category TEXT,
                status TEXT NOT NULL DEFAULT 'en_stock',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                patient_id INTEGER NOT NULL,
                total_price REAL NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS order_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL,
                medicine_id INTEGER NOT NULL,
                qty INTEGER NOT NULL DEFAULT 1,
                price REAL NOT NULL DEFAULT 0,
                FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE
            );
        ");

        $this->seed($conn);
    }

    private function seed(PDO $conn): void {
        $users = [
            ['admin@example.com', 'admin', 'admin123', 'admin'],
            ['dentist@example.com', 'dentist', 'dentist123', 'dentist'],
            ['patient@example.com', 'patient', 'patient123', 'patient'],
        ];

        $stmt = $conn->prepare("
            INSERT OR IGNORE INTO users (email, username, password, role)
            VALUES (?, ?, ?, ?)
        ");

        foreach ($users as [$email, $username, $password, $role]) {
            $stmt->execute([$email, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
        }

        $medicineCount = (int) $conn->query("SELECT COUNT(*) FROM medicines")->fetchColumn();
        if ($medicineCount === 0) {
            $stmt = $conn->prepare("
                INSERT INTO medicines (name, description, price, stock, image_path, category, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute(['Doliprane', 'Pain relief medicine', 6.5, 25, 'uploads/medicines/1776269172_doliprane.png', 'Pain relief', 'en_stock']);
            $stmt->execute(['Brufen', 'Anti-inflammatory medicine', 12.0, 8, 'uploads/medicines/1776420830_brufen.jpg', 'Anti-inflammatory', 'en_arrivage']);
            $stmt->execute(['Dentifrice', 'Dental care toothpaste', 9.0, 40, 'uploads/medicines/1776422340_dentf.jfif', 'Dental care', 'en_stock']);
        }
    }
}
?>
