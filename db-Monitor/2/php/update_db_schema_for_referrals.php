<?php
require_once 'db.php';

echo "Starting database schema update for referrals...\n";

// Function to check if a column exists in a table
function columnExists($conn, $tableName, $columnName) {
    $result = $conn->query("SHOW COLUMNS FROM `$tableName` LIKE '$columnName'");
    return $result && $result->num_rows > 0;
}

// Add 'role' column to supervisors table if it doesn't exist
if (!columnExists($conn, 'supervisors', 'role')) {
    $sql_add_role = "
        ALTER TABLE supervisors
        ADD COLUMN role VARCHAR(50) NOT NULL DEFAULT 'staff';
    ";
    if ($conn->query($sql_add_role) === TRUE) {
        echo "Column 'role' added to 'supervisors' table successfully.\n";
    } else {
        echo "Error adding column 'role' to 'supervisors' table: " . $conn->error . "\n";
    }
} else {
    echo "Column 'role' already exists in 'supervisors' table. Skipping.\n";
}

// Drop 'referral_codes' table if it exists to ensure a clean slate for foreign key
$sql_drop_referral_codes = "DROP TABLE IF EXISTS referral_codes;";
if ($conn->query($sql_drop_referral_codes) === TRUE) {
    echo "Table 'referral_codes' dropped successfully or did not exist.\n";
} else {
    echo "Error dropping 'referral_codes' table: " . $conn->error . "\n";
}

// Create 'referral_codes' table
$sql_create_referral_codes_table = "
    CREATE TABLE referral_codes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(255) NOT NULL UNIQUE,
        is_used BOOLEAN NOT NULL DEFAULT FALSE,
        generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        used_by_supervisor_id BIGINT(10) NULL,
        used_at TIMESTAMP NULL
    );
";

if ($conn->query($sql_create_referral_codes_table) === TRUE) {
    echo "Table 'referral_codes' created successfully.\n";
} else {
    echo "Error creating 'referral_codes' table: " . $conn->error . "\n";
}

// Add 'referral_code_used' column to supervisors table if it doesn't exist
if (!columnExists($conn, 'supervisors', 'referral_code_used')) {
    $sql_add_referral_code_used = "
        ALTER TABLE supervisors
        ADD COLUMN referral_code_used VARCHAR(255) NULL;
    ";
    if ($conn->query($sql_add_referral_code_used) === TRUE) {
        echo "Column 'referral_code_used' added to 'supervisors' table successfully.\n";
    } else {
        echo "Error adding column 'referral_code_used' to 'supervisors' table: " . $conn->error . "\n";
    }
} else {
    echo "Column 'referral_code_used' already exists in 'supervisors' table. Skipping.\n";
}

// Add foreign key constraint to 'referral_codes' table if it doesn't exist
// Check if the foreign key constraint already exists to prevent errors on re-run
$sql_check_fk = "
    SELECT CONSTRAINT_NAME
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'referral_codes'
    AND COLUMN_NAME = 'used_by_supervisor_id'
    AND REFERENCED_TABLE_NAME = 'supervisors';
";
$result_check_fk = $conn->query($sql_check_fk);

if ($result_check_fk && $result_check_fk->num_rows == 0) {
    $sql_add_fk = "
        ALTER TABLE referral_codes
        ADD CONSTRAINT fk_used_by_supervisor
        FOREIGN KEY (used_by_supervisor_id) REFERENCES supervisors(id);
    ";
    if ($conn->query($sql_add_fk) === TRUE) {
        echo "Foreign key 'fk_used_by_supervisor' added to 'referral_codes' table successfully.\n";
    } else {
        echo "Error adding foreign key to 'referral_codes' table: " . $conn->error . "\n";
    }
} else {
    echo "Foreign key 'fk_used_by_supervisor' already exists in 'referral_codes' table. Skipping.\n";
}

$conn->close();
echo "Database schema update for referrals completed.\n";
?>
