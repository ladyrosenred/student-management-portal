<?php
/**
 * Database management class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Database {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'check_version'));
    }
    
    public function check_version() {
        $installed_version = get_option('student_db_version', '0.0.0');
        
        if (version_compare($installed_version, STUDENT_MANAGER_DB_VERSION, '<')) {
            $this->create_tables();
            update_option('student_db_version', STUDENT_MANAGER_DB_VERSION);
        }
    }
    
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Students table
        $students_table = $wpdb->prefix . 'insp_students';
        $students_sql = "CREATE TABLE $students_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NULL,
            subscriber_id BIGINT UNSIGNED NULL,
            internal_code VARCHAR(64) NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'active',
            total_hours DECIMAL(6,2) NOT NULL DEFAULT 0,
            year_level_id BIGINT UNSIGNED NULL,
            first_name VARCHAR(100) NULL,
            last_name VARCHAR(100) NULL,
            full_name VARCHAR(200) NULL,
            birth_name VARCHAR(200) NULL,
            mother_name VARCHAR(200) NULL,
            email VARCHAR(100) NULL,
            phone VARCHAR(20) NULL,
            birth_date DATE NULL,
            birth_place VARCHAR(200) NULL,
            address TEXT NULL,
            city VARCHAR(100) NULL,
            postal_code VARCHAR(20) NULL,
            country VARCHAR(100) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by BIGINT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            updated_by BIGINT UNSIGNED NULL,
            deleted_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY subscriber_id (subscriber_id),
            KEY status (status),
            KEY year_level_id (year_level_id),
            KEY deleted_at (deleted_at)
        ) $charset_collate;";
        
        // Student hours table
        $hours_table = $wpdb->prefix . 'insp_student_hours';
        $hours_sql = "CREATE TABLE $hours_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            student_id BIGINT UNSIGNED NOT NULL,
            semester VARCHAR(16) NULL,
            course_id BIGINT UNSIGNED NULL,
            date DATE NULL,
            type VARCHAR(32) NULL,
            absence_days DECIMAL(4,1) NULL,
            practice_minutes INT UNSIGNED NULL,
            note TEXT NULL,
            source VARCHAR(64) NULL,
            source_hash CHAR(40) NULL,
            year_level_id BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by BIGINT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            updated_by BIGINT UNSIGNED NULL,
            deleted_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY student_id (student_id),
            KEY semester (semester),
            KEY course_id (course_id),
            KEY date (date),
            KEY type (type),
            KEY year_level_id (year_level_id),
            UNIQUE KEY uniq_student_date_type_course_hash (student_id, date, type, course_id, source_hash),
            KEY deleted_at (deleted_at)
        ) $charset_collate;";
        
        // Student exams table
        $exams_table = $wpdb->prefix . 'insp_student_exams';
        $exams_sql = "CREATE TABLE $exams_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            student_id BIGINT UNSIGNED NOT NULL,
            subject VARCHAR(255) NULL,
            percentage DECIMAL(5,3) NOT NULL,
            date DATE NOT NULL,
            exam_type VARCHAR(64) NULL,
            result VARCHAR(32) NULL,
            score DECIMAL(5,2) NULL,
            certificate VARCHAR(255) NULL,
            note TEXT NULL,
            course_id BIGINT UNSIGNED NOT NULL,
            source VARCHAR(64) NULL,
            source_hash CHAR(40) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by BIGINT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            updated_by BIGINT UNSIGNED NULL,
            deleted_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY student_id (student_id),
            KEY date (date),
            KEY exam_type (exam_type),
            KEY course_id (course_id),
            UNIQUE KEY uniq_student_course_date (student_id, course_id, date, exam_type),
            UNIQUE KEY uniq_student_exam_dt_type_hash (student_id, date, exam_type, source_hash),
            KEY deleted_at (deleted_at)
        ) $charset_collate;";
        
        // Exam types table
        $exam_types_table = $wpdb->prefix . 'insp_student_exam_types';
        $exam_types_sql = "CREATE TABLE $exam_types_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(64) NOT NULL,
            display_order INT UNSIGNED NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY name (name),
            KEY display_order (display_order),
            KEY is_active (is_active)
        ) $charset_collate;";
        
        // Student seminars table
        $seminars_table = $wpdb->prefix . 'insp_student_seminars';
        $seminars_sql = "CREATE TABLE $seminars_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            student_id BIGINT UNSIGNED NOT NULL,
            seminar_name VARCHAR(128) NOT NULL,
            date DATE NOT NULL,
            end_date DATE NULL,
            hours DECIMAL(5,2) NOT NULL DEFAULT 0,
            certificate TEXT NULL,
            participated TINYINT(1) NOT NULL DEFAULT 0,
            note TEXT NULL,
            source VARCHAR(64) NULL,
            source_hash CHAR(40) NULL,
            year_level_id BIGINT UNSIGNED NULL,
            global_seminar_id BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by BIGINT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            updated_by BIGINT UNSIGNED NULL,
            deleted_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY student_id (student_id),
            KEY date (date),
            KEY seminar_name (seminar_name),
            KEY year_level_id (year_level_id),
            KEY global_seminar_id (global_seminar_id),
            UNIQUE KEY uniq_student_seminar_dt_name_hash (student_id, date, seminar_name, source_hash),
            KEY deleted_at (deleted_at)
        ) $charset_collate;";
        
        // Global seminars table
        $global_seminars_table = $wpdb->prefix . 'insp_global_seminars';
        $global_seminars_sql = "CREATE TABLE $global_seminars_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            seminar_name VARCHAR(128) NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NULL,
            hours DECIMAL(5,2) NOT NULL DEFAULT 0,
            description TEXT NULL,
            assignment_type ENUM('all', 'year_levels', 'manual') NOT NULL DEFAULT 'manual',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by BIGINT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            updated_by BIGINT UNSIGNED NULL,
            deleted_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY is_active (is_active),
            KEY assignment_type (assignment_type),
            KEY start_date (start_date),
            KEY deleted_at (deleted_at)
        ) $charset_collate;";
        
        // Global seminar year levels (N:N relationship)
        $global_seminar_year_levels_table = $wpdb->prefix . 'insp_global_seminar_year_levels';
        $global_seminar_year_levels_sql = "CREATE TABLE $global_seminar_year_levels_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            global_seminar_id BIGINT UNSIGNED NOT NULL,
            year_level_id BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_seminar_year (global_seminar_id, year_level_id),
            KEY global_seminar_id (global_seminar_id),
            KEY year_level_id (year_level_id)
        ) $charset_collate;";
        
        // Global seminar students (N:N relationship for manual assignment)
        $global_seminar_students_table = $wpdb->prefix . 'insp_global_seminar_students';
        $global_seminar_students_sql = "CREATE TABLE $global_seminar_students_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            global_seminar_id BIGINT UNSIGNED NOT NULL,
            student_id BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by BIGINT UNSIGNED NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_seminar_student (global_seminar_id, student_id),
            KEY global_seminar_id (global_seminar_id),
            KEY student_id (student_id)
        ) $charset_collate;";
        
        // Student courses table
        $courses_table = $wpdb->prefix . 'insp_student_courses';
        $courses_sql = "CREATE TABLE $courses_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            code VARCHAR(50) NOT NULL,
            description TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by BIGINT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            updated_by BIGINT UNSIGNED NULL,
            deleted_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY code (code),
            KEY name (name),
            KEY sort_order (sort_order),
            KEY deleted_at (deleted_at)
        ) $charset_collate;";
        
        // Student tuition fees table
        $tuition_fees_table = $wpdb->prefix . 'insp_student_tuition_fees';
        $tuition_fees_sql = "CREATE TABLE $tuition_fees_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            student_id BIGINT UNSIGNED NOT NULL,
            course_id BIGINT UNSIGNED NULL,
            year_level_id BIGINT UNSIGNED NULL,
            seminar_id BIGINT UNSIGNED NULL,
            parent_fee_id BIGINT UNSIGNED NULL,
            payment_type VARCHAR(20) NOT NULL DEFAULT 'full',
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
            KEY course_id (course_id),
            KEY year_level_id (year_level_id),
            KEY seminar_id (seminar_id),
            KEY parent_fee_id (parent_fee_id),
            KEY date (date),
            KEY total_amount (total_amount),
            KEY paid_amount (paid_amount),
            KEY due_amount (due_amount),
            KEY deleted_at (deleted_at)
        ) $charset_collate;";
        
        // Audit table
        $audit_table = $wpdb->prefix . 'insp_student_audit';
        $audit_sql = "CREATE TABLE $audit_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            entity_type VARCHAR(32) NOT NULL,
            entity_id BIGINT UNSIGNED NOT NULL,
            student_id BIGINT UNSIGNED NULL,
            action VARCHAR(50) NOT NULL,
            changed_by BIGINT UNSIGNED NULL,
            internal_code VARCHAR(50) NULL,
            subscriber_id BIGINT UNSIGNED NULL,
            year_level_id BIGINT UNSIGNED NULL,
            changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            payload LONGTEXT NULL,
            PRIMARY KEY (id),
            KEY entity (entity_type, entity_id),
            KEY student (student_id),
            KEY changed_at (changed_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        // Create year levels table
        $year_levels_table = $wpdb->prefix . 'insp_student_year_levels';
        $year_levels_sql = "CREATE TABLE $year_levels_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            code VARCHAR(20) NOT NULL,
            description TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by BIGINT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            updated_by BIGINT UNSIGNED NULL,
            deleted_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY unique_code (code, deleted_at),
            KEY name (name),
            KEY sort_order (sort_order),
            KEY deleted_at (deleted_at)
        ) $charset_collate;";
        
        // Create documents table
        $documents_table = $wpdb->prefix . 'insp_student_documents';
        $documents_sql = "CREATE TABLE $documents_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            file_url VARCHAR(500) NOT NULL,
            file_name VARCHAR(255) NOT NULL,
            file_size BIGINT UNSIGNED NULL,
            file_type VARCHAR(100) NULL,
            year_level_id BIGINT UNSIGNED NULL,
            course_id BIGINT UNSIGNED NULL,
            is_public TINYINT(1) NOT NULL DEFAULT 0,
            download_count INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by BIGINT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            updated_by BIGINT UNSIGNED NULL,
            deleted_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY title (title),
            KEY year_level_id (year_level_id),
            KEY course_id (course_id),
            KEY is_public (is_public),
            KEY created_at (created_at),
            KEY deleted_at (deleted_at)
        ) $charset_collate;";

        // Create schedules table
        $schedules_table = $wpdb->prefix . 'insp_student_schedules';
        $schedules_sql = "CREATE TABLE $schedules_table (
            id int(11) NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            description text,
            year_level_id int(11),
            columns_config text NOT NULL,
            header_color varchar(7) DEFAULT '#3B82F6',
            is_active tinyint(1) DEFAULT 1,
            created_by int(11) NOT NULL,
            updated_by int(11) NOT NULL,
            created_at timestamp DEFAULT CURRENT_TIMESTAMP,
            updated_at timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at timestamp NULL DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_year_level (year_level_id),
            KEY idx_active (is_active),
            KEY idx_created_by (created_by),
            KEY idx_deleted (deleted_at)
        ) $charset_collate;";

        // Create schedule rows table
        $schedule_rows_table = $wpdb->prefix . 'insp_student_schedule_rows';
        $schedule_rows_sql = "CREATE TABLE $schedule_rows_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            schedule_id BIGINT UNSIGNED NOT NULL,
            row_data TEXT NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by BIGINT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            updated_by BIGINT UNSIGNED NULL,
            deleted_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY schedule_id (schedule_id),
            KEY sort_order (sort_order),
            KEY deleted_at (deleted_at)
        ) $charset_collate;";

        dbDelta($students_sql);
        dbDelta($hours_sql);
        dbDelta($exams_sql);
        dbDelta($exam_types_sql);
        dbDelta($seminars_sql);
        dbDelta($global_seminars_sql);
        dbDelta($global_seminar_year_levels_sql);
        dbDelta($global_seminar_students_sql);
        dbDelta($tuition_fees_sql);
        dbDelta($courses_sql);
        dbDelta($year_levels_sql);
        dbDelta($documents_sql);
        dbDelta($schedules_sql);
        dbDelta($schedule_rows_sql);
        
        // Add header_color column to existing schedules table if it doesn't exist
        $column_exists = $wpdb->get_results("SHOW COLUMNS FROM $schedules_table LIKE 'header_color'");
        if (empty($column_exists)) {
            $wpdb->query("ALTER TABLE $schedules_table ADD COLUMN header_color varchar(7) DEFAULT '#3B82F6' AFTER columns_config");
        }
        
        // Add course_id column to existing exams table if it doesn't exist
        $column_exists = $wpdb->get_results("SHOW COLUMNS FROM $exams_table LIKE 'course_id'");
        if (empty($column_exists)) {
            $wpdb->query("ALTER TABLE $exams_table ADD COLUMN course_id BIGINT UNSIGNED NULL AFTER note");
            $wpdb->query("ALTER TABLE $exams_table ADD KEY course_id (course_id)");
        }
        dbDelta($audit_sql);
        
        // Insert default data only on fresh installation
        $is_fresh_install = self::is_fresh_installation();
        error_log('Database: is_fresh_installation = ' . ($is_fresh_install ? 'true' : 'false'));
        
        if ($is_fresh_install) {
            error_log('Database: Inserting default data...');
            self::insert_default_exam_types();
            self::insert_default_year_levels();
            self::insert_default_courses();
        } else {
            error_log('Database: Skipping default data insertion - not a fresh install');
        }
    }
    
    /**
     * Check if this is a fresh installation (no existing data)
     */
    private static function is_fresh_installation() {
        global $wpdb;
        
        // Check if year levels table exists and has data
        $year_levels_table = $wpdb->prefix . 'insp_student_year_levels';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$year_levels_table'");
        
        if (!$table_exists) {
            return true; // Fresh install - table doesn't exist
        }
        
        // Check if table has any data
        $count = $wpdb->get_var("SELECT COUNT(*) FROM $year_levels_table WHERE deleted_at IS NULL");
        return ($count == 0); // Fresh install if no data exists
    }
    
    /**
     * Insert default exam types
     */
    private static function insert_default_exam_types() {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_exam_types';
        
        $default_types = array(
            array('name' => 'Initial', 'display_order' => 1),
            array('name' => 'Retake', 'display_order' => 2),
            array('name' => 'Rector', 'display_order' => 3)
        );
        
        foreach ($default_types as $type) {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table WHERE name = %s",
                $type['name']
            ));
            
            if (!$existing) {
                $wpdb->insert($table, $type);
            }
        }
    }
    
    /**
     * Insert default year levels
     */
    private static function insert_default_year_levels() {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_year_levels';
        
        $default_year_levels = array(
            array('name' => '1st Year', 'code' => 'Y1', 'description' => 'First year students', 'sort_order' => 1),
            array('name' => '2nd Year', 'code' => 'Y2', 'description' => 'Second year students', 'sort_order' => 2),
            array('name' => '3rd Year', 'code' => 'Y3', 'description' => 'Third year students', 'sort_order' => 3),
            array('name' => 'Final Year', 'code' => 'FINAL', 'description' => 'Final year students', 'sort_order' => 4)
        );
        
        foreach ($default_year_levels as $year_level) {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table WHERE code = %s AND deleted_at IS NULL",
                $year_level['code']
            ));
            
            if (!$existing) {
                // Add created_by and updated_by fields
                $year_level['created_by'] = get_current_user_id();
                $year_level['updated_by'] = get_current_user_id();
                
                $result = $wpdb->insert($table, $year_level);
                
                // Debug logging
                if ($result === false) {
                    error_log('Year Level Insert Error: ' . $wpdb->last_error);
                    error_log('Year Level Data: ' . print_r($year_level, true));
                } else {
                    error_log('Year Level Created: ' . $year_level['name'] . ' (ID: ' . $wpdb->insert_id . ')');
                }
            }
        }
    }
    
    /**
     * Insert default courses
     */
    private static function insert_default_courses() {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_courses';
        
        $default_courses = array(
            array('name' => 'Általános Tanfolyam', 'code' => 'ALT', 'description' => 'Általános képzési tanfolyam', 'sort_order' => 1),
            array('name' => 'Speciális Képzés', 'code' => 'SPEC', 'description' => 'Speciális szakmai képzés', 'sort_order' => 2),
            array('name' => 'Továbbképzés', 'code' => 'TOV', 'description' => 'Továbbképzési tanfolyam', 'sort_order' => 3),
        );
        
        foreach ($default_courses as $course) {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table WHERE code = %s AND deleted_at IS NULL",
                $course['code']
            ));
            
            if (!$existing) {
                $wpdb->insert($table, $course);
            }
        }
    }
    
    /**
     * Get all active exam types
     */
    public static function get_exam_types() {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_exam_types';
        
        return $wpdb->get_results(
            "SELECT * FROM $table WHERE is_active = 1 ORDER BY display_order ASC, name ASC"
        );
    }
    
    /**
     * Save exam type (create or update)
     */
    public static function save_exam_type($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_exam_types';
        
        $exam_type_data = array(
            'name' => sanitize_text_field($data['name']),
            'display_order' => isset($data['display_order']) ? intval($data['display_order']) : 0,
            'is_active' => 1
        );
        
        if (!empty($data['id'])) {
            // Update existing exam type
            $result = $wpdb->update(
                $table,
                $exam_type_data,
                array('id' => intval($data['id'])),
                array('%s', '%d', '%d'),
                array('%d')
            );
            
            if ($result === false) {
                error_log('Failed to update exam type. Error: ' . $wpdb->last_error);
            }
            
            return $result !== false ? intval($data['id']) : false;
        } else {
            // Create new exam type
            $result = $wpdb->insert(
                $table,
                $exam_type_data,
                array('%s', '%d', '%d')
            );
            
            if ($result === false) {
                error_log('Failed to insert exam type. Error: ' . $wpdb->last_error);
            }
            
            return $result ? $wpdb->insert_id : false;
        }
    }
    
    /**
     * Delete exam type
     */
    public static function delete_exam_type($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_exam_types';
        
        // Soft delete by setting is_active to 0
        $result = $wpdb->update(
            $table,
            array('is_active' => 0),
            array('id' => intval($id)),
            array('%d'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Get student by ID
     */
    public static function get_student($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_students';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d AND deleted_at IS NULL",
            $id
        ));
    }
    
    /**
     * Get students with pagination and filters
     */
    public static function get_students($args = array()) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_students';
        
        $defaults = array(
            'per_page' => 20,
            'page' => 1,
            'status' => '',
            'search' => '',
            'orderby' => 'created_at',
            'order' => 'DESC'
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = array('deleted_at IS NULL');
        $where_values = array();
        
        if (!empty($args['status'])) {
            $where[] = 'status = %s';
            $where_values[] = $args['status'];
        }
        
        if (!empty($args['search'])) {
            $where[] = '(internal_code LIKE %s OR first_name LIKE %s OR last_name LIKE %s OR full_name LIKE %s OR email LIKE %s OR user_id IN (SELECT ID FROM ' . $wpdb->users . ' WHERE display_name LIKE %s OR user_email LIKE %s))';
            $search_term = '%' . $wpdb->esc_like($args['search']) . '%';
            $where_values[] = $search_term; // internal_code
            $where_values[] = $search_term; // first_name
            $where_values[] = $search_term; // last_name
            $where_values[] = $search_term; // full_name
            $where_values[] = $search_term; // email
            $where_values[] = $search_term; // user display_name
            $where_values[] = $search_term; // user email
        }
        
        $where_clause = 'WHERE ' . implode(' AND ', $where);
        $offset = ($args['page'] - 1) * $args['per_page'];
        
        $orderby = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);
        
        $sql = "SELECT * FROM $table $where_clause ORDER BY $orderby LIMIT %d OFFSET %d";
        $where_values[] = $args['per_page'];
        $where_values[] = $offset;
        
        return $wpdb->get_results($wpdb->prepare($sql, $where_values));
    }
    
    /**
     * Count students
     */
    public static function count_students($args = array()) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_students';
        
        $where = array('deleted_at IS NULL');
        $where_values = array();
        
        if (!empty($args['status'])) {
            $where[] = 'status = %s';
            $where_values[] = $args['status'];
        }
        
        if (!empty($args['search'])) {
            $where[] = '(internal_code LIKE %s OR first_name LIKE %s OR last_name LIKE %s OR full_name LIKE %s OR email LIKE %s OR user_id IN (SELECT ID FROM ' . $wpdb->users . ' WHERE display_name LIKE %s OR user_email LIKE %s))';
            $search_term = '%' . $wpdb->esc_like($args['search']) . '%';
            $where_values[] = $search_term; // internal_code
            $where_values[] = $search_term; // first_name
            $where_values[] = $search_term; // last_name
            $where_values[] = $search_term; // full_name
            $where_values[] = $search_term; // email
            $where_values[] = $search_term; // user display_name
            $where_values[] = $search_term; // user email
        }
        
        $where_clause = 'WHERE ' . implode(' AND ', $where);
        $sql = "SELECT COUNT(*) FROM $table $where_clause";
        
        if (!empty($where_values)) {
            return $wpdb->get_var($wpdb->prepare($sql, $where_values));
        }
        
        return $wpdb->get_var($sql);
    }
    
    /**
     * Insert or update student
     */
    public static function save_student($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_students';
        
        $current_user_id = get_current_user_id();
        
        if (isset($data['id']) && $data['id']) {
            // Update
            $old_student = self::get_student($data['id']);
            $data['updated_by'] = $current_user_id;
            $id = $data['id'];
            unset($data['id']);
            
            $result = $wpdb->update($table, $data, array('id' => $id));
            
            if ($result !== false) {
                // Trigger update hook
                do_action('student_manager_student_updated', $id, (array)$old_student, $data);
                
                // Check for status change
                if ($old_student && isset($data['status']) && $old_student->status !== $data['status']) {
                    do_action('student_manager_student_status_changed', $id, $old_student->status, $data['status']);
                }
                
                return $id;
            }
            return false;
        } else {
            // Insert
            $data['created_by'] = $current_user_id;
            $data['updated_by'] = $current_user_id;
            
            $result = $wpdb->insert($table, $data);
            
            if ($result !== false) {
                $student_id = $wpdb->insert_id;
                
                // Trigger creation hook
                error_log('Database: Triggering student_manager_student_created hook for student ID: ' . $student_id);
                do_action('student_manager_student_created', $student_id, $data);
                
                return $student_id;
            }
            return false;
        }
    }
    
    /**
     * Soft delete student
     */
    public static function delete_student($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_students';
        
        return $wpdb->update(
            $table,
            array(
                'deleted_at' => current_time('mysql'),
                'updated_by' => get_current_user_id()
            ),
            array('id' => $id)
        );
    }
    
    /**
     * Get student hours
     */
    public static function get_student_hours($student_id, $args = array()) {
        global $wpdb;
        $hours_table = $wpdb->prefix . 'insp_student_hours';
        $year_levels_table = $wpdb->prefix . 'insp_student_year_levels';
        
        $defaults = array(
            'per_page' => 50,
            'page' => 1,
            'date_from' => '',
            'date_to' => '',
            'type' => ''
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = array('h.student_id = %d', 'h.deleted_at IS NULL');
        $where_values = array($student_id);
        
        if (!empty($args['date_from'])) {
            $where[] = 'h.date >= %s';
            $where_values[] = $args['date_from'];
        }
        
        if (!empty($args['date_to'])) {
            $where[] = 'h.date <= %s';
            $where_values[] = $args['date_to'];
        }
        
        if (!empty($args['type'])) {
            $where[] = 'h.type = %s';
            $where_values[] = $args['type'];
        }
        
        $where_clause = 'WHERE ' . implode(' AND ', $where);
        $offset = ($args['page'] - 1) * $args['per_page'];
        
        $sql = "SELECT h.*, yl.name as year_level_name 
                FROM $hours_table h 
                LEFT JOIN $year_levels_table yl ON h.year_level_id = yl.id AND yl.deleted_at IS NULL
                $where_clause 
                ORDER BY h.semester DESC, h.created_at DESC 
                LIMIT %d OFFSET %d";
        $where_values[] = $args['per_page'];
        $where_values[] = $offset;
        
        return $wpdb->get_results($wpdb->prepare($sql, $where_values));
    }
    
    /**
     * Calculate total practice hours for student (for statistics)
     */
    public static function calculate_total_practice_hours($student_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_hours';
        
        $total_minutes = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(practice_minutes) FROM $table WHERE student_id = %d AND deleted_at IS NULL",
            $student_id
        )) ?: 0;
        
        return round($total_minutes / 60, 2);
    }
}
