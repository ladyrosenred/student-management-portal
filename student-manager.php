<?php
/**
 * Plugin Name: Student Portal
 * Plugin URI: https://example.com/student-manager
 * Description: WordPress plugin for managing students with FluentCRM integration, CSV imports, and comprehensive reporting.
 * Version: 1.7.0
 * Author: In-Spiration WebDev
 * Author URI: https://in-spiration.hu
 * License: GPL v2 or later
 * Text Domain: student-manager
 * Domain Path: /languages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('STUDENT_MANAGER_VERSION', '1.7.0');
define('STUDENT_MANAGER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('STUDENT_MANAGER_PLUGIN_URL', plugin_dir_url(__FILE__));
define('STUDENT_MANAGER_DB_VERSION', '3.0.0');

// Main plugin class
class StudentManager {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function __construct() {
        add_action('plugins_loaded', array($this, 'init'));
        add_action('init', array($this, 'load_textdomain'));
        add_action('admin_init', array($this, 'check_version'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function init() {
        // Include required files
        $this->includes();
        
        // Initialize components
        $this->init_components();
    }
    
    private function includes() {
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-database.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-capabilities.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-display-options.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-format-helper.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-admin.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-shortcodes.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-csv-importer.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-audit-logger.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-auto-student-creator.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-year-levels.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-document-library.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-courses.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-schedule-manager.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-global-seminars.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-rest-api.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-fluentcrm-integration.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-fluentcrm-internal-code-sync.php';
        
        // FluentForm integration
        if (defined('FLUENTFORM')) {
            require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-fluentform-integration.php';
        }
    }
    
    private function init_components() {
        // Initialize database
        Student_Manager_Database::get_instance();
        
        // Initialize capabilities
        Student_Manager_Capabilities::get_instance();
        
        // Initialize admin interface
        if (is_admin()) {
            Student_Manager_Admin::get_instance();
            Student_Manager_Schedule_Editor::get_instance();
        }
        
        // Initialize REST API
        Student_Manager_REST_API::get_instance();
        
        // Initialize CSV importer
        Student_Manager_CSV_Importer::get_instance();
        
        // Initialize FluentCRM integration
        Student_Manager_FluentCRM_Integration::get_instance();
        
        // Initialize FluentForm integration
        if (defined('FLUENTFORM')) {
            Student_Manager_FluentForm_Integration::get_instance();
        }
        
        // Initialize audit logger
        Student_Manager_Audit_Logger::get_instance();
    }
    
    public function check_version() {
        $current_version = get_option('student_manager_db_version', '1.0.0');
        
        if (version_compare($current_version, STUDENT_MANAGER_DB_VERSION, '<')) {
            $this->upgrade_database();
        }
    }
    
    private function upgrade_database() {
        // Run database upgrade
        Student_Manager_Database::create_tables();
        
        // Run specific migrations
        $this->run_migrations();
        
        // Update version
        update_option('student_manager_db_version', STUDENT_MANAGER_DB_VERSION);
    }
    
    private function run_migrations() {
        global $wpdb;
        $current_version = get_option('student_manager_db_version', '1.0.0');
        
        // Migration for version 1.2.0 - Column restructuring
        if (version_compare($current_version, '1.2.0', '<')) {
            $audit_table = $wpdb->prefix . 'insp_student_audit';
            $hours_table = $wpdb->prefix . 'insp_student_hours';
            $students_table = $wpdb->prefix . 'insp_students';
            
            // Add student_id to audit table
            $column_exists = $wpdb->get_results("SHOW COLUMNS FROM $audit_table LIKE 'student_id'");
            
            if (empty($column_exists)) {
                $wpdb->query("ALTER TABLE $audit_table ADD COLUMN student_id BIGINT UNSIGNED NULL AFTER entity_id");
                $wpdb->query("ALTER TABLE $audit_table ADD KEY student (student_id)");
                $this->populate_student_id_in_audit();
            }
            
            // Add missing action column to audit table
            $action_column_exists = $wpdb->get_results("SHOW COLUMNS FROM $audit_table LIKE 'action'");
            if (empty($action_column_exists)) {
                $wpdb->query("ALTER TABLE $audit_table ADD COLUMN action VARCHAR(50) NOT NULL DEFAULT '' AFTER student_id");
            }
            
            // Add missing changed_by column to audit table
            $changed_by_column_exists = $wpdb->get_results("SHOW COLUMNS FROM $audit_table LIKE 'changed_by'");
            if (empty($changed_by_column_exists)) {
                $wpdb->query("ALTER TABLE $audit_table ADD COLUMN changed_by BIGINT UNSIGNED NULL AFTER action");
            }
            
            // Students table: total_minutes -> total_hours
            $students_columns = $wpdb->get_col("DESCRIBE $students_table");
            if (in_array('total_minutes', $students_columns)) {
                // Convert existing data and rename column
                $wpdb->query("ALTER TABLE $students_table ADD COLUMN total_hours DECIMAL(6,2) NOT NULL DEFAULT 0 AFTER status");
                $wpdb->query("UPDATE $students_table SET total_hours = total_minutes / 60 WHERE total_minutes > 0");
                $wpdb->query("ALTER TABLE $students_table DROP COLUMN total_minutes");
            }
            
            // Hours table: restructure columns
            $hours_columns = $wpdb->get_col("DESCRIBE $hours_table");
        }
        
        // Migration for version 2.1.0 - Add certificate field to exams
        if (version_compare($current_version, '2.1.0', '<')) {
            $exams_table = $wpdb->prefix . 'insp_student_exams';
            
            // Check if certificate column exists
            $column_exists = $wpdb->get_results("SHOW COLUMNS FROM $exams_table LIKE 'certificate'");
            
            if (empty($column_exists)) {
                $wpdb->query("ALTER TABLE $exams_table ADD COLUMN certificate VARCHAR(255) NULL AFTER score");
            }
            
            // Add absence_days if not exists
            if (!in_array('absence_days', $hours_columns)) {
                $wpdb->query("ALTER TABLE $hours_table ADD COLUMN absence_days DECIMAL(4,1) NULL AFTER type");
            }
            
            // Convert absence_minutes to absence_days if exists
            if (in_array('absence_minutes', $hours_columns)) {
                $wpdb->query("UPDATE $hours_table SET absence_days = absence_minutes / (8 * 60) WHERE absence_minutes > 0");
                $wpdb->query("ALTER TABLE $hours_table DROP COLUMN absence_minutes");
            }
            
            // Rename minutes to practice_minutes if needed
            if (in_array('minutes', $hours_columns) && !in_array('practice_minutes', $hours_columns)) {
                $wpdb->query("ALTER TABLE $hours_table CHANGE COLUMN minutes practice_minutes INT UNSIGNED NULL");
            }
            
            // Remove total_hours from hours table if exists
            if (in_array('total_hours', $hours_columns)) {
                $wpdb->query("ALTER TABLE $hours_table DROP COLUMN total_hours");
            }
        }
        
        // Migration for version 2.6.0 - Add year_level_id to tuition fees
        if (version_compare($current_version, '2.6.0', '<')) {
            $tuition_fees_table = $wpdb->prefix . 'insp_student_tuition_fees';
            
            // Check if table exists
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$tuition_fees_table'");
            
            if ($table_exists) {
                // Check if year_level_id column already exists
                $column_exists = $wpdb->get_results("SHOW COLUMNS FROM $tuition_fees_table LIKE 'year_level_id'");
                
                if (empty($column_exists)) {
                    // Add year_level_id column
                    $wpdb->query("ALTER TABLE $tuition_fees_table ADD COLUMN year_level_id BIGINT UNSIGNED NULL AFTER course_id");
                    
                    // Add index for year_level_id
                    $wpdb->query("ALTER TABLE $tuition_fees_table ADD KEY year_level_id (year_level_id)");
                }
            }
        }
        
        // Migration for version 2.6.0 - Make course_id required and subject optional in exams
        if (version_compare($current_version, '2.6.0', '<')) {
            $exams_table = $wpdb->prefix . 'insp_student_exams';
            $courses_table = $wpdb->prefix . 'insp_student_courses';
            
            // Check if table exists
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$exams_table'");
            
            if ($table_exists) {
                // Make subject nullable
                $wpdb->query("ALTER TABLE $exams_table MODIFY COLUMN subject VARCHAR(255) NULL");
                
                // Ensure a default course exists
                $default_course = $wpdb->get_var("SELECT id FROM $courses_table WHERE deleted_at IS NULL ORDER BY id LIMIT 1");
                if (!$default_course) {
                    // Create a default/unknown course
                    $inserted = $wpdb->insert(
                        $courses_table,
                        array(
                            'course_name' => 'Unknown Course',
                            'course_code' => 'UNKNOWN',
                            'created_at' => current_time('mysql')
                        )
                    );
                    
                    if ($inserted === false) {
                        error_log('Student Manager Migration 2.6.0: Failed to create default course');
                        error_log('WPDB Error: ' . $wpdb->last_error);
                        return; // Skip the rest of this migration
                    }
                    
                    $default_course = $wpdb->insert_id;
                    
                    if (!$default_course || $default_course <= 0) {
                        error_log('Student Manager Migration 2.6.0: Invalid course ID after insertion');
                        return; // Skip the rest of this migration
                    }
                }
                
                // Make course_id NOT NULL (set default value for existing NULL records first)
                $wpdb->query($wpdb->prepare("UPDATE $exams_table SET course_id = %d WHERE course_id IS NULL AND deleted_at IS NULL", $default_course));
                $wpdb->query("ALTER TABLE $exams_table MODIFY COLUMN course_id BIGINT UNSIGNED NOT NULL");
                
                // Drop old unique key if exists
                $indexes = $wpdb->get_results("SHOW INDEX FROM $exams_table WHERE Key_name = 'uniq_student_subject_date'");
                if (!empty($indexes)) {
                    $wpdb->query("ALTER TABLE $exams_table DROP INDEX uniq_student_subject_date");
                }
                
                // Drop old subject index if exists
                $indexes = $wpdb->get_results("SHOW INDEX FROM $exams_table WHERE Key_name = 'subject'");
                if (!empty($indexes)) {
                    $wpdb->query("ALTER TABLE $exams_table DROP INDEX subject");
                }
                
                // Add new unique key based on course
                $indexes = $wpdb->get_results("SHOW INDEX FROM $exams_table WHERE Key_name = 'uniq_student_course_date'");
                if (empty($indexes)) {
                    $wpdb->query("ALTER TABLE $exams_table ADD UNIQUE KEY uniq_student_course_date (student_id, course_id, date, exam_type)");
                }
            }
        }
        
        // Migration for version 1.3.0 - Add tuition fees table
        if (version_compare($current_version, '1.3.0', '<')) {
            $tuition_fees_table = $wpdb->prefix . 'insp_student_tuition_fees';
            
            // Check if tuition fees table exists
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$tuition_fees_table'");
            
            if (!$table_exists) {
                $charset_collate = $wpdb->get_charset_collate();
                
                $tuition_fees_sql = "CREATE TABLE $tuition_fees_table (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    student_id BIGINT UNSIGNED NOT NULL,
                    course_name VARCHAR(255) NOT NULL,
                    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
                    paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
                    due_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
                    date DATE NOT NULL,
                    note TEXT NULL,
                    source VARCHAR(64) NULL,
                    source_hash CHAR(40) NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    created_by BIGINT UNSIGNED NULL,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    updated_by BIGINT UNSIGNED NULL,
                    deleted_at DATETIME NULL,
                    PRIMARY KEY (id),
                    KEY student_id (student_id),
                    KEY course_name (course_name),
                    KEY date (date),
                    KEY total_amount (total_amount),
                    KEY paid_amount (paid_amount),
                    KEY due_amount (due_amount),
                    UNIQUE KEY uniq_student_course_date_hash (student_id, course_name, date, source_hash),
                    KEY deleted_at (deleted_at)
                ) $charset_collate;";
                
                require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
                dbDelta($tuition_fees_sql);
            }
        }
    }
    
    private function populate_student_id_in_audit() {
        global $wpdb;
        $audit_table = $wpdb->prefix . 'insp_student_audit';
        
        // Update student records
        $wpdb->query("UPDATE $audit_table SET student_id = entity_id WHERE entity_type = 'student' AND student_id IS NULL");
        
        // Update hours records
        $wpdb->query("
            UPDATE $audit_table a 
            JOIN {$wpdb->prefix}insp_student_hours h ON a.entity_id = h.id 
            SET a.student_id = h.student_id 
            WHERE a.entity_type = 'hours' AND a.student_id IS NULL
        ");
        
        // Update exam records
        $wpdb->query("
            UPDATE $audit_table a 
            JOIN {$wpdb->prefix}insp_student_exams e ON a.entity_id = e.id 
            SET a.student_id = e.student_id 
            WHERE a.entity_type = 'exam' AND a.student_id IS NULL
        ");
        
        // Update seminar records
        $wpdb->query("
            UPDATE $audit_table a 
            JOIN {$wpdb->prefix}insp_student_seminars s ON a.entity_id = s.id 
            SET a.student_id = s.student_id 
            WHERE a.entity_type = 'seminar' AND a.student_id IS NULL
        ");
    }
    
    public function upgrade($from_version) {
        // Include required files for upgrade
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-database.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-capabilities.php';
        
        // Update database tables (dbDelta will handle changes)
        Student_Manager_Database::create_tables();
        
        // Update capabilities
        Student_Manager_Capabilities::add_capabilities();
        
        // Version-specific upgrades
        if (version_compare($from_version, '1.1.0', '<')) {
            // Upgrade to 1.1.0 - no specific database changes needed
            // The new CRUD functionality uses existing tables
            
            // Add admin notice for new features
            add_option('student_manager_show_update_notice', '1.1.0');
        }
        
        // Update stored version
        update_option('student_manager_version', STUDENT_MANAGER_VERSION);
        update_option('student_manager_db_version', STUDENT_MANAGER_DB_VERSION);
        
        // Log the upgrade
        if (class_exists('Student_Manager_Audit_Logger')) {
            Student_Manager_Audit_Logger::log('system', 0, 'plugin_upgrade', array(
                'from_version' => $from_version,
                'to_version' => STUDENT_MANAGER_VERSION
            ));
        }
    }
    
    public function activate() {
        // Include required files for activation
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-database.php';
        require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-capabilities.php';
        
        // Create database tables and insert default data
        Student_Manager_Database::create_tables();
        
        // Add capabilities
        Student_Manager_Capabilities::add_capabilities();
        
        // Create custom student role
        $this->create_student_role();
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Set activation flag and version
        update_option('student_manager_activated', true);
        update_option('student_manager_version', STUDENT_MANAGER_VERSION);
        update_option('student_manager_db_version', STUDENT_MANAGER_DB_VERSION);
        
        // Trigger activation hook for other components
        do_action('student_manager_activated');
    }
    
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Remove activation flag
        delete_option('student_manager_activated');
    }
    
    /**
     * Create custom student role
     */
    private function create_student_role() {
        // Get subscriber capabilities as base
        $subscriber = get_role('subscriber');
        $capabilities = $subscriber ? $subscriber->capabilities : array('read' => true);
        
        // Add student-specific capabilities
        $student_capabilities = array_merge($capabilities, array(
            'read' => true,
            'view_student_data' => true,
            'edit_own_profile' => true
        ));
        
        // Create or update student role
        if (!get_role('student')) {
            add_role('student', __('Student', 'student-manager'), $student_capabilities);
        } else {
            // Update existing role capabilities
            $student_role = get_role('student');
            foreach ($student_capabilities as $cap => $grant) {
                $student_role->add_cap($cap, $grant);
            }
        }
    }
    
    public function load_textdomain() {
        $loaded = load_plugin_textdomain(
            'student-manager',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages'
        );
        
        // Debug logging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $locale = get_locale();
            $mofile = dirname(__FILE__) . '/languages/student-manager-' . $locale . '.mo';
            error_log('Student Manager: Loading textdomain - Locale: ' . $locale);
            error_log('Student Manager: MO file path: ' . $mofile);
            error_log('Student Manager: MO file exists: ' . (file_exists($mofile) ? 'yes' : 'no'));
            error_log('Student Manager: Textdomain loaded: ' . ($loaded ? 'yes' : 'no'));
        }
    }
}

// Initialize the plugin
function student_manager() {
    return StudentManager::get_instance();
}

// Start the plugin
student_manager();
