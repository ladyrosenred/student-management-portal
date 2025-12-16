<?php
/**
 * CSV Import class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_CSV_Importer {
    
    private static $instance = null;
    private $current_column_mapping = array();
    private $global_year_level_id = null;
    private $global_course_id = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('wp_ajax_preview_csv_import', array($this, 'ajax_preview_import'));
        add_action('wp_ajax_process_csv_import', array($this, 'ajax_process_import'));
        add_action('wp_ajax_student_manager_import_csv', array($this, 'ajax_import_csv'));
    }
    
    public function ajax_preview_import() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_import_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(__('No file uploaded or upload error.', 'student-manager'));
        }
        
        // Validate file security
        $validation_result = $this->validate_uploaded_file($_FILES['csv_file']);
        if (is_wp_error($validation_result)) {
            wp_send_json_error($validation_result->get_error_message());
        }
        
        $import_type = sanitize_text_field($_POST['import_type']);
        $file_path = $_FILES['csv_file']['tmp_name'];
        
        $data = $this->parse_csv($file_path);
        
        if (is_wp_error($data)) {
            wp_send_json_error($data->get_error_message());
        }
        
        $preview = $this->preview_csv($file_path, $import_type);
        
        if (is_wp_error($preview)) {
            wp_send_json_error($preview->get_error_message());
        }
        
        wp_send_json_success(array(
            'preview' => $preview,
            'headers' => array_keys($data[0] ?? []),
            'import_type' => $import_type
        ));
    }
    
    public function ajax_process_import() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_import_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(__('No file uploaded or upload error.', 'student-manager'));
        }
        
        // Validate file security
        $validation_result = $this->validate_uploaded_file($_FILES['csv_file']);
        if (is_wp_error($validation_result)) {
            wp_send_json_error($validation_result->get_error_message());
        }
        
        $import_type = sanitize_text_field($_POST['import_type']);
        $file_path = $_FILES['csv_file']['tmp_name'];
        
        $result = $this->process_csv($file_path, $import_type);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success($result);
    }
    
    public function ajax_import_csv() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_import_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(__('No file uploaded or upload error.', 'student-manager'));
        }
        
        // Increase PHP limits for large imports
        @set_time_limit(300); // 5 minutes
        @ini_set('memory_limit', '256M');
        
        // Validate file security
        $validation_result = $this->validate_uploaded_file($_FILES['csv_file']);
        if (is_wp_error($validation_result)) {
            wp_send_json_error($validation_result->get_error_message());
        }
        
        $import_type = sanitize_text_field($_POST['import_type']);
        $file_path = $_FILES['csv_file']['tmp_name'];
        
        // Store global selections
        $this->global_year_level_id = isset($_POST['global_year_level_id']) ? intval($_POST['global_year_level_id']) : null;
        $this->global_course_id = isset($_POST['global_course_id']) ? intval($_POST['global_course_id']) : null;
        
        // Get column mapping for students, hours, exams and tuition_fees import
        $column_mapping = array();
        if (($import_type === 'students' || $import_type === 'hours' || $import_type === 'exams' || $import_type === 'tuition_fees') && isset($_POST['column_mapping'])) {
            $column_mapping = json_decode(stripslashes($_POST['column_mapping']), true);
            if (!is_array($column_mapping)) {
                $column_mapping = array();
            }
        }
        
        // For students, hours, exams and tuition_fees import with column mapping, use the existing process_csv method
        // but pass the column mapping data for processing
        if (($import_type === 'students' || $import_type === 'hours' || $import_type === 'exams' || $import_type === 'tuition_fees') && !empty($column_mapping)) {
            // Store column mapping for use in import methods
            $this->current_column_mapping = $column_mapping;
        }
        
        $result = $this->process_csv($file_path, $import_type);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        if (is_array($result) && isset($result['message'])) {
            wp_send_json_success($result['message']);
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * Validate uploaded file for security
     * 
     * @param array $file $_FILES array element
     * @return true|WP_Error
     */
    private function validate_uploaded_file($file) {
        // Validate file upload errors first
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return new WP_Error('upload_error', __('File upload failed.', 'student-manager'));
        }
        
        // Check if file exists and is readable
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return new WP_Error('invalid_upload', __('Invalid file upload.', 'student-manager'));
        }
        
        // Sanitize filename to prevent path traversal
        $filename = sanitize_file_name($file['name']);
        if (empty($filename)) {
            return new WP_Error('invalid_filename', __('Invalid filename.', 'student-manager'));
        }
        
        // Check file size (max 2MB for security)
        $max_size = 2 * 1024 * 1024; // 2MB - reduced from 5MB
        if ($file['size'] > $max_size || $file['size'] <= 0) {
            return new WP_Error('file_too_large', __('File size must be between 1 byte and 2MB.', 'student-manager'));
        }
        
        // Check file extension with stricter validation
        $allowed_extensions = array('csv');
        $file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($file_extension, $allowed_extensions, true)) {
            return new WP_Error('invalid_extension', __('Only CSV files are allowed.', 'student-manager'));
        }
        
        // Enhanced MIME type checking with fallback
        $allowed_mime_types = array(
            'text/csv',
            'text/plain',
            'application/csv'
        );
        
        // Primary MIME type check
        $file_mime = '';
        if (function_exists('mime_content_type')) {
            $file_mime = mime_content_type($file['tmp_name']);
        }
        
        // Fallback MIME type check using finfo
        if (empty($file_mime) && function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $file_mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
            }
        }
        
        // If we can't determine MIME type, reject for security
        if (empty($file_mime)) {
            return new WP_Error('mime_detection_failed', __('Unable to determine file type.', 'student-manager'));
        }
        
        if (!in_array($file_mime, $allowed_mime_types, true)) {
            return new WP_Error('invalid_mime_type', sprintf(__('Invalid file type: %s. Only CSV files are allowed.', 'student-manager'), $file_mime));
        }
        
        // Check if file is actually readable as CSV
        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) {
            return new WP_Error('file_not_readable', __('Unable to read the uploaded file.', 'student-manager'));
        }
        
        // Try to read first line to validate CSV format
        $first_line = fgets($handle);
        fclose($handle);
        
        if (empty($first_line)) {
            return new WP_Error('empty_file', __('The uploaded file is empty.', 'student-manager'));
        }
        
        // Enhanced CSV validation with content scanning
        $csv_delimiters = array(',', ';', '\t');
        $has_delimiter = false;
        foreach ($csv_delimiters as $delimiter) {
            if (strpos($first_line, $delimiter) !== false) {
                $has_delimiter = true;
                break;
            }
        }
        
        if (!$has_delimiter) {
            return new WP_Error('invalid_csv_format', __('File does not appear to be a valid CSV format.', 'student-manager'));
        }
        
        // Additional security: scan first few lines for suspicious content
        $handle = fopen($file['tmp_name'], 'r');
        if ($handle) {
            $line_count = 0;
            $suspicious_patterns = array(
                '/<\?php/i',           // PHP code
                '/<script/i',          // JavaScript
                '/javascript:/i',      // JavaScript protocol
                '/data:/i',           // Data URLs
                '/vbscript:/i',       // VBScript
                '/<iframe/i',         // iframes
                '/eval\(/i',          // eval function
                '/exec\(/i',          // exec function
                '/system\(/i',        // system function
                '/shell_exec\(/i',    // shell_exec function
                '/passthru\(/i',      // passthru function
                '/base64_decode\(/i', // base64 decode (often used in malicious code)
            );
            
            while (($line = fgets($handle)) !== false && $line_count < 10) {
                foreach ($suspicious_patterns as $pattern) {
                    if (preg_match($pattern, $line)) {
                        fclose($handle);
                        return new WP_Error('suspicious_content', __('File contains suspicious content and cannot be processed.', 'student-manager'));
                    }
                }
                $line_count++;
            }
            fclose($handle);
        }
        
        return true;
    }
    
    private function preview_csv($file_path, $import_type) {
        $data = $this->parse_csv($file_path);
        
        if (is_wp_error($data)) {
            return $data;
        }
        
        $preview_html = '<div class="import-preview">';
        $preview_html .= '<h3>' . sprintf(__('Preview: %s Import', 'student-manager'), ucfirst($import_type)) . '</h3>';
        $preview_html .= '<p>' . sprintf(__('Found %d rows to import.', 'student-manager'), count($data)) . '</p>';
        
        // Show first 5 rows as preview
        $preview_rows = array_slice($data, 0, 5);
        
        if (!empty($preview_rows)) {
            $preview_html .= '<table class="wp-list-table widefat fixed striped">';
            $preview_html .= '<thead><tr>';
            
            // Headers
            $headers = array_keys($preview_rows[0]);
            foreach ($headers as $header) {
                $preview_html .= '<th>' . esc_html($header) . '</th>';
            }
            
            $preview_html .= '</tr></thead><tbody>';
            
            // Rows
            foreach ($preview_rows as $row) {
                $preview_html .= '<tr>';
                foreach ($row as $cell) {
                    $preview_html .= '<td>' . esc_html($cell) . '</td>';
                }
                $preview_html .= '</tr>';
            }
            
            $preview_html .= '</tbody></table>';
        }
        
        $preview_html .= '</div>';
        
        // Return headers for column mapping (for students, hours, exams and tuition_fees import)
        $result = array('preview' => $preview_html);
        if (($import_type === 'students' || $import_type === 'hours' || $import_type === 'exams' || $import_type === 'tuition_fees') && !empty($preview_rows)) {
            $result['headers'] = array_keys($preview_rows[0]);
        }
        
        return $result;
    }
    
    private function process_csv($file_path, $import_type) {
        $data = $this->parse_csv($file_path);
        
        if (is_wp_error($data)) {
            return $data;
        }
        
        $results = array(
            'total' => count($data),
            'imported' => 0,
            'skipped' => 0,
            'errors' => array()
        );
        
        error_log(sprintf('CSV Import: Starting to process %d rows for import type: %s', count($data), $import_type));
        
        foreach ($data as $row_index => $row) {
            // Log progress every 10 rows
            if (($row_index + 1) % 10 === 0) {
                error_log(sprintf('CSV Import: Processing row %d of %d', $row_index + 1, count($data)));
            }
            
            try {
                $result = $this->import_row($row, $import_type, $row_index + 1);
                
                if (is_wp_error($result)) {
                    $results['errors'][] = sprintf(__('Row %d: %s', 'student-manager'), $row_index + 1, $result->get_error_message());
                    $results['skipped']++;
                } elseif ($result === 'skipped') {
                    $results['skipped']++;
                } else {
                    $results['imported']++;
                }
            } catch (Exception $e) {
                error_log(sprintf('CSV Import: Fatal error on row %d: %s', $row_index + 1, $e->getMessage()));
                $results['errors'][] = sprintf(__('Row %d: Fatal error - %s', 'student-manager'), $row_index + 1, $e->getMessage());
                $results['skipped']++;
            }
        }
        
        error_log(sprintf('CSV Import: Completed. %d imported, %d skipped, %d errors', 
            $results['imported'], $results['skipped'], count($results['errors'])));
        
        $message = sprintf(
            __('Import completed. %d imported, %d skipped.', 'student-manager'),
            $results['imported'],
            $results['skipped']
        );
        
        if (!empty($results['errors'])) {
            $error_count = count($results['errors']);
            $message .= sprintf(' %s: %d. ', __('Errors', 'student-manager'), $error_count);
            // Show first 3 errors only in message, rest in error log
            if ($error_count > 0) {
                $message .= implode('; ', array_slice($results['errors'], 0, 3));
                if ($error_count > 3) {
                    $message .= sprintf(' (%s)', __('See error log for full details', 'student-manager'));
                    // Log all errors to error_log
                    foreach (array_slice($results['errors'], 3) as $error) {
                        error_log('CSV Import Error: ' . $error);
                    }
                }
            }
        }
        
        return array(
            'message' => $message,
            'results' => $results
        );
    }
    
    private function parse_csv($file_path) {
        // Security: Verify file path is safe
        if (!file_exists($file_path) || !is_readable($file_path)) {
            return new WP_Error('file_not_found', __('File not found or not readable.', 'student-manager'));
        }
        
        // For uploaded files via $_FILES, the file is already in a secure temp location
        // We don't need to restrict the path validation as PHP handles the security
        // Just ensure the file exists and is readable
        
        $handle = fopen($file_path, 'r');
        if (!$handle) {
            return new WP_Error('file_read_error', __('Cannot read file.', 'student-manager'));
        }
        
        $data = array();
        $header = null;
        $row_count = 0;
        $max_rows = 10000; // Limit to prevent memory exhaustion
        $max_columns = 50; // Limit columns to prevent abuse
        
        while (($row = fgetcsv($handle, 8192)) !== false) { // Limit line length
            $row_count++;
            
            // Security: Limit total rows to prevent DoS
            if ($row_count > $max_rows) {
                fclose($handle);
                return new WP_Error('too_many_rows', sprintf(__('File contains too many rows. Maximum allowed: %d', 'student-manager'), $max_rows));
            }
            
            // Security: Limit columns to prevent abuse
            if (count($row) > $max_columns) {
                fclose($handle);
                return new WP_Error('too_many_columns', sprintf(__('File contains too many columns. Maximum allowed: %d', 'student-manager'), $max_columns));
            }
            
            if ($header === null) {
                // Sanitize header row
                $header = array_map('sanitize_text_field', $row);
                
                // Security: Check for suspicious header names (allow Unicode characters for international support)
                foreach ($header as $column_name) {
                    if (preg_match('/[<>"\'\x00-\x1f]/', $column_name)) {
                        fclose($handle);
                        return new WP_Error('invalid_header', __('Invalid characters in column headers.', 'student-manager'));
                    }
                }
                continue;
            }
            
            // Skip empty rows
            if (empty(array_filter($row))) {
                continue;
            }
            
            // Security: Sanitize each cell value
            $sanitized_row = array();
            foreach ($row as $cell) {
                // Remove null bytes and control characters
                $cell = str_replace("\0", '', $cell);
                $cell = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $cell);
                
                // Limit cell length to prevent memory issues
                if (strlen($cell) > 1000) {
                    $cell = substr($cell, 0, 1000);
                }
                
                $sanitized_row[] = $cell;
            }
            
            // Ensure row has same number of columns as header
            if (count($sanitized_row) !== count($header)) {
                // Pad or truncate to match header length
                $sanitized_row = array_pad(array_slice($sanitized_row, 0, count($header)), count($header), '');
            }
            
            $data[] = array_combine($header, $sanitized_row);
        }
        
        fclose($handle);
        
        // Security: Limit total data size
        if (count($data) === 0) {
            return new WP_Error('no_data', __('No valid data found in file.', 'student-manager'));
        }
        
        return $data;
    }
    
    private function import_student_row($row, $row_number) {
        global $wpdb;
        
        // Use the column mapping stored during ajax_import_csv
        $column_mapping = isset($this->current_column_mapping) ? $this->current_column_mapping : array();
        
        // Security: Validate mapping structure and allowed fields if mapping exists
        if (!empty($column_mapping)) {
            $allowed_db_fields = array(
                'email', 'internal_code', 'first_name', 'last_name', 'full_name',
                'birth_name', 'mother_name', 'phone', 'birth_date', 'birth_place',
                'address', 'city', 'postal_code', 'country', 'status', 'year_level_code'
            );
            
            foreach ($column_mapping as $csv_column => $db_field) {
                // Sanitize CSV column name
                $csv_column = sanitize_text_field($csv_column);
                
                // Validate database field
                if (!in_array($db_field, $allowed_db_fields, true)) {
                    return new WP_Error('invalid_db_field', sprintf(__('Invalid database field: %s', 'student-manager'), $db_field));
                }
            }
        }
        
        // Map CSV data to database fields
        $student_data = array();
        
        foreach ($column_mapping as $csv_column => $db_field) {
            if (isset($row[$csv_column]) && !empty(trim($row[$csv_column]))) {
                $value = trim($row[$csv_column]);
                
                switch ($db_field) {
                    case 'email':
                        $student_data['email'] = sanitize_email($value);
                        break;
                    case 'birth_date':
                        $parsed_date = $this->parse_date($value);
                        if ($parsed_date) {
                            $student_data['birth_date'] = $parsed_date;
                        }
                        break;
                    case 'year_level_code':
                        // Find year level by code
                        $year_level = $wpdb->get_row($wpdb->prepare(
                            "SELECT id FROM {$wpdb->prefix}insp_student_year_levels WHERE code = %s AND deleted_at IS NULL",
                            $value
                        ));
                        if ($year_level) {
                            $student_data['year_level_id'] = $year_level->id;
                        }
                        break;
                    default:
                        $student_data[$db_field] = sanitize_text_field($value);
                        break;
                }
            }
        }
        
        // Auto-populate full_name if first_name and last_name are available but full_name is not
        if (!empty($student_data['first_name']) && !empty($student_data['last_name']) && empty($student_data['full_name'])) {
            $student_data['full_name'] = trim($student_data['first_name'] . ' ' . $student_data['last_name']);
        }
        
        // Apply global year level if set and not already mapped
        if ($this->global_year_level_id && !isset($student_data['year_level_id'])) {
            $student_data['year_level_id'] = $this->global_year_level_id;
        }
        
        // Validate required fields
        if (empty($student_data['email']) && empty($student_data['internal_code']) && empty($student_data['full_name'])) {
            return new WP_Error('missing_identifier', __('At least one identifier (email, internal_code, or full_name) is required.', 'student-manager'));
        }
        
        // Check if student already exists
        $existing_student = null;
        if (!empty($student_data['email'])) {
            $existing_student = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}insp_students WHERE email = %s AND deleted_at IS NULL",
                $student_data['email']
            ));
        }
        
        if (!$existing_student && !empty($student_data['internal_code'])) {
            $existing_student = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}insp_students WHERE internal_code = %s AND deleted_at IS NULL",
                $student_data['internal_code']
            ));
        }
        
        if ($existing_student) {
            // Update existing student
            $student_data['updated_by'] = get_current_user_id();
            $result = $wpdb->update(
                $wpdb->prefix . 'insp_students',
                $student_data,
                array('id' => $existing_student->id)
            );
            
            if ($result !== false) {
                // Log the action (wrapped in try-catch to prevent import failure)
                try {
                    Student_Manager_Audit_Logger::log('students', $existing_student->id, 'csv_update', $student_data);
                } catch (Exception $e) {
                    error_log('CSV Import: Audit logging failed for student ' . $existing_student->id . ': ' . $e->getMessage());
                }
                
                // Trigger update hook for existing students (wrapped in try-catch)
                try {
                    do_action('student_manager_student_updated', $existing_student->id, array(), $student_data);
                } catch (Exception $e) {
                    error_log('CSV Import: Hook execution failed for student ' . $existing_student->id . ': ' . $e->getMessage());
                }
                
                return $existing_student->id;
            } else {
                return new WP_Error('update_failed', __('Failed to update student record.', 'student-manager'));
            }
        } else {
            // Try to create FluentCRM contact if email is provided and integration is enabled
            if (!empty($student_data['email'])) {
                $settings = get_option('student_manager_settings', array());
                $integration_enabled = isset($settings['fluentcrm_integration_enabled']) ? $settings['fluentcrm_integration_enabled'] : 0;
                
                if ($integration_enabled && defined('FLUENTCRM') && class_exists('Student_Manager_FluentCRM_Integration')) {
                    try {
                        $contact = Student_Manager_FluentCRM_Integration::create_or_find_contact(
                            $student_data['email'],
                            $student_data['first_name'] ?? '',
                            $student_data['last_name'] ?? '',
                            $student_data['full_name'] ?? ''
                        );
                        
                        if ($contact) {
                            $student_data['subscriber_id'] = $contact->id;
                        }
                    } catch (Exception $e) {
                        error_log('CSV Import: FluentCRM contact creation failed: ' . $e->getMessage());
                        // Continue with student creation even if FluentCRM fails
                    }
                }
            }
            
            // Create new student
            $student_data['created_by'] = get_current_user_id();
            $student_data['updated_by'] = get_current_user_id();
            $student_data['status'] = $student_data['status'] ?? 'active';
            
            $result = $wpdb->insert(
                $wpdb->prefix . 'insp_students',
                $student_data
            );
            
            if ($result !== false) {
                $student_id = $wpdb->insert_id;
                
                // Log the action (wrapped in try-catch to prevent import failure)
                try {
                    Student_Manager_Audit_Logger::log('students', $student_id, 'csv_import', $student_data);
                } catch (Exception $e) {
                    error_log('CSV Import: Audit logging failed for student ' . $student_id . ': ' . $e->getMessage());
                }
                
                // Trigger creation hook (wrapped in try-catch)
                try {
                    do_action('student_manager_student_created', $student_id, $student_data);
                } catch (Exception $e) {
                    error_log('CSV Import: Hook execution failed for student ' . $student_id . ': ' . $e->getMessage());
                }
                
                return $student_id;
            } else {
                return new WP_Error('insert_failed', __('Failed to create student record.', 'student-manager'));
            }
        }
    }
    
    private function import_row($row, $import_type, $row_number) {
        switch ($import_type) {
            case 'students':
                return $this->import_student_row($row, $row_number);
            case 'hours':
            case 'exams':
            case 'seminars':
            case 'tuition_fees':
                // Find student by email or name for activity imports
                $student = $this->find_student($row);
                
                if (!$student) {
                    // Skip this row if student not found (return success to continue processing)
                    return 'skipped';
                }
                
                if ($import_type === 'hours') {
                    return $this->import_hour_row($student->id, $row, $row_number);
                } elseif ($import_type === 'exams') {
                    return $this->import_exam_row($student->id, $row, $row_number);
                } elseif ($import_type === 'seminars') {
                    return $this->import_seminar_row($student->id, $row, $row_number);
                } elseif ($import_type === 'tuition_fees') {
                    return $this->import_tuition_fee_row($student->id, $row, $row_number);
                }
                break;
            default:
                return new WP_Error('invalid_type', __('Invalid import type.', 'student-manager'));
        }
    }
    
    private function find_student($row) {
        global $wpdb;
        
        // Use column mapping if available for hours import
        $column_mapping = isset($this->current_column_mapping) ? $this->current_column_mapping : array();
        
        if (!empty($column_mapping)) {
            $email = sanitize_email($this->get_mapped_value($row, $column_mapping, 'email'));
            $name = sanitize_text_field($this->get_mapped_value($row, $column_mapping, 'name'));
        } else {
            $email = sanitize_email($row['email'] ?? $row['Email'] ?? '');
            $name = sanitize_text_field($row['name'] ?? $row['Name'] ?? $row['név'] ?? '');
        }
        
        if (empty($email) && empty($name)) {
            return null;
        }
        
        // Try to find student by email first
        if (!empty($email)) {
            $student = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}insp_students WHERE email = %s AND deleted_at IS NULL",
                $email
            ));
            
            if ($student) {
                return $student;
            }
        }
        
        // If not found by email, try to find by name
        if (!empty($name)) {
            $student = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}insp_students WHERE full_name = %s AND deleted_at IS NULL",
                $name
            ));
            
            if ($student) {
                return $student;
            }
            
            // Try partial name match as fallback
            $student = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}insp_students WHERE (first_name LIKE %s OR last_name LIKE %s OR full_name LIKE %s) AND deleted_at IS NULL LIMIT 1",
                '%' . $wpdb->esc_like($name) . '%',
                '%' . $wpdb->esc_like($name) . '%',
                '%' . $wpdb->esc_like($name) . '%'
            ));
            
            if ($student) {
                return $student;
            }
        }
        
        return null;
    }
    
    /**
     * Get mapped value from CSV row using column mapping
     */
    private function get_mapped_value($row, $column_mapping, $target_field) {
        // Find the CSV column that maps to the target field
        foreach ($column_mapping as $csv_column => $db_field) {
            if ($db_field === $target_field && isset($row[$csv_column])) {
                return $row[$csv_column];
            }
        }
        return '';
    }
    
    private function import_hour_row($student_id, $row, $row_number) {
        global $wpdb;
        
        // Use column mapping if available, otherwise use default field names
        $column_mapping = isset($this->current_column_mapping) ? $this->current_column_mapping : array();
        
        // Security: Validate mapping structure and allowed fields if mapping exists
        if (!empty($column_mapping)) {
            $allowed_db_fields = array(
                'email', 'name', 'date', 'semester', 'practice_minutes', 'absence_days', 'note'
            );
            
            foreach ($column_mapping as $csv_column => $db_field) {
                // Sanitize CSV column name
                $csv_column = sanitize_text_field($csv_column);
                
                // Validate database field
                if (!in_array($db_field, $allowed_db_fields, true)) {
                    return new WP_Error('invalid_db_field', sprintf(__('Invalid database field: %s', 'student-manager'), $db_field));
                }
            }
        }
        
        if (!empty($column_mapping)) {
            // Use column mapping to extract data
            $date = $this->get_mapped_value($row, $column_mapping, 'date');
            $semester = $this->get_mapped_value($row, $column_mapping, 'semester');
            $practice_minutes = $this->get_mapped_value($row, $column_mapping, 'practice_minutes');
            $absence_days = $this->get_mapped_value($row, $column_mapping, 'absence_days');
            $note = $this->get_mapped_value($row, $column_mapping, 'note');
        } else {
            // Use default field names with fallbacks
            $date = $row['date'] ?? $row['Date'] ?? $row['dátum'] ?? '';
            $semester = $row['semester'] ?? $row['Semester'] ?? $row['félév'] ?? '';
            $practice_minutes = $row['practice_minutes'] ?? $row['Practice Minutes'] ?? $row['gyakorlat_perc'] ?? 0;
            $absence_days = $row['absence_days'] ?? $row['Absence Days'] ?? $row['hiányzás_nap'] ?? 0;
            $note = $row['note'] ?? $row['Note'] ?? $row['megjegyzés'] ?? '';
        }
        
        // Parse and sanitize the values
        $date = $this->parse_date($date);
        $semester = sanitize_text_field($semester);
        $practice_minutes = intval($practice_minutes);
        $absence_days = floatval($absence_days);
        $note = sanitize_textarea_field($note);
        
        // Use global course_id and year_level_id from form selections
        $course_id = $this->global_course_id;
        $year_level_id = $this->global_year_level_id;
        
        if (!$date) {
            return new WP_Error('invalid_date', __('Invalid date format.', 'student-manager'));
        }
        
        if (empty($semester)) {
            return new WP_Error('missing_semester', __('Semester is required.', 'student-manager'));
        }
        
        // Check if similar record already exists (same student, date, semester, course)
        $existing_record = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}insp_student_hours 
             WHERE student_id = %d AND date = %s AND semester = %s AND course_id = %s AND deleted_at IS NULL",
            $student_id, $date, $semester, $course_id
        ));
        
        $table = $wpdb->prefix . 'insp_student_hours';
        
        if ($existing_record) {
            // Update existing record
            $data = array(
                'practice_minutes' => $practice_minutes,
                'absence_days' => $absence_days,
                'note' => $note,
                'year_level_id' => $year_level_id,
                'updated_at' => current_time('mysql')
            );
            
            $result = $wpdb->update(
                $table,
                $data,
                array('id' => $existing_record->id)
            );
            
            if ($result === false) {
                return new WP_Error('update_failed', __('Failed to update hour record.', 'student-manager'));
            }
            
            // Log the action
            Student_Manager_Audit_Logger::log('hours', $existing_record->id, 'csv_update', $data);
            
            // Trigger FluentCRM note creation
            do_action('student_manager_hours_updated', $student_id, $data);
            
            return $existing_record->id;
        } else {
            // Insert new record
            $source = 'csv-import-' . date('Y-m-d-H-i-s');
            $source_hash = sha1($student_id . '|' . $date . '|' . $semester . '|' . $course_id . '|' . $practice_minutes . '|' . $absence_days);
            
            $data = array(
                'student_id' => $student_id,
                'date' => $date,
                'semester' => $semester,
                'course_id' => $course_id,
                'year_level_id' => $year_level_id,
                'practice_minutes' => $practice_minutes,
                'absence_days' => $absence_days,
                'note' => $note,
                'source' => $source,
                'source_hash' => $source_hash,
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            );
            
            $result = $wpdb->insert($table, $data);
            
            if ($result === false) {
                return new WP_Error('insert_failed', __('Failed to insert hour record.', 'student-manager'));
            }
            
            $record_id = $wpdb->insert_id;
            
            // Log the action
            Student_Manager_Audit_Logger::log('hours', $record_id, 'csv_import', $data);
            
            // Trigger FluentCRM note creation
            do_action('student_manager_hours_added', $student_id, $data);
            
            return $record_id;
        }
    }
    
    private function import_exam_row($student_id, $row, $row_number) {
        global $wpdb;
        
        
        // Use column mapping if available, otherwise use default field names
        $column_mapping = isset($this->current_column_mapping) ? $this->current_column_mapping : array();
        
        // Security: Validate mapping structure and allowed fields if mapping exists
        if (!empty($column_mapping)) {
            $allowed_db_fields = array(
                'name', 'email', 'subject', 'date', 'exam_type', 'score', 'percentage', 'result', 'certificate', 'note'
            );
            
            foreach ($column_mapping as $csv_column => $db_field) {
                // Sanitize CSV column name
                $csv_column = sanitize_text_field($csv_column);
                
                // Validate database field
                if (!in_array($db_field, $allowed_db_fields, true)) {
                    return new WP_Error('invalid_db_field', sprintf(__('Invalid database field: %s', 'student-manager'), $db_field));
                }
            }
        }
        
        if (!empty($column_mapping)) {
            // Use column mapping to extract data
            $date = $this->get_mapped_value($row, $column_mapping, 'date');
            $subject = $this->get_mapped_value($row, $column_mapping, 'subject');
            $exam_type = $this->get_mapped_value($row, $column_mapping, 'exam_type');
            $percentage = $this->get_mapped_value($row, $column_mapping, 'percentage');
            $result = $this->get_mapped_value($row, $column_mapping, 'result');
            $score = $this->get_mapped_value($row, $column_mapping, 'score');
            $certificate = $this->get_mapped_value($row, $column_mapping, 'certificate');
            $note = $this->get_mapped_value($row, $column_mapping, 'note');
        } else {
            // Use default field names with fallbacks
            $date = $row['date'] ?? $row['Date'] ?? $row['dátum'] ?? '';
            $subject = $row['subject'] ?? $row['Subject'] ?? $row['tantárgy'] ?? '';
            $exam_type = $row['exam_type'] ?? $row['Exam Type'] ?? $row['vizsga_típus'] ?? '';
            $percentage = $row['percentage'] ?? $row['Percentage'] ?? $row['százalék'] ?? 0;
            $result = $row['result'] ?? $row['Result'] ?? $row['eredmény'] ?? '';
            $score = $row['score'] ?? $row['Score'] ?? $row['pontszám'] ?? '';
            $certificate = $row['certificate'] ?? $row['Certificate'] ?? $row['bizonyítvány'] ?? '';
            $note = $row['note'] ?? $row['Note'] ?? $row['megjegyzés'] ?? '';
        }
        
        // Parse and sanitize the values
        $date = $this->parse_date($date);
        $subject = sanitize_text_field($subject);
        $exam_type = sanitize_text_field($exam_type);
        $percentage = floatval($percentage);
        $result = sanitize_text_field($result);
        $score = !empty($score) ? floatval($score) : null;
        $certificate = sanitize_text_field($certificate);
        $note = sanitize_textarea_field($note);
        
        // Use global course_id from form selections
        $course_id = $this->global_course_id;
        
        if (!$date) {
            return new WP_Error('invalid_date', __('Invalid date format.', 'student-manager'));
        }
        
        if (empty($course_id)) {
            return new WP_Error('missing_course', __('Course is required for exams.', 'student-manager'));
        }
        
        if (empty($exam_type)) {
            return new WP_Error('missing_exam_type', __('Exam type is required.', 'student-manager'));
        }
        
        if (empty($result)) {
            return new WP_Error('missing_result', __('Exam result is required.', 'student-manager'));
        }
        
        // Check if similar record already exists (same student, date, exam_type, course)
        $existing_record = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}insp_student_exams 
             WHERE student_id = %d AND date = %s AND exam_type = %s AND course_id = %d AND deleted_at IS NULL",
            $student_id, $date, $exam_type, $course_id
        ));
        
        $table = $wpdb->prefix . 'insp_student_exams';
        
        if ($existing_record) {
            // Update existing record
            $data = array(
                'subject' => !empty($subject) ? $subject : null,
                'percentage' => $percentage,
                'result' => $result,
                'score' => $score,
                'certificate' => $certificate,
                'note' => $note,
                'updated_by' => get_current_user_id(),
                'updated_at' => current_time('mysql')
            );
            
            $result = $wpdb->update(
                $table,
                $data,
                array('id' => $existing_record->id)
            );
            
            if ($result === false) {
                return new WP_Error('update_failed', __('Failed to update exam record.', 'student-manager'));
            }
            
            // Log the action
            Student_Manager_Audit_Logger::log('exams', $existing_record->id, 'csv_update', $data);
            
            // Trigger FluentCRM note creation
            do_action('student_manager_exam_updated', $student_id, $data);
            
            return $existing_record->id;
        } else {
            // Insert new record
            $source = 'csv-import-' . date('Y-m-d-H-i-s');
            $source_hash = sha1($student_id . '|' . $date . '|' . $exam_type . '|' . $course_id . '|' . $percentage . '|' . $result);
            
            $data = array(
                'student_id' => $student_id,
                'subject' => !empty($subject) ? $subject : null,
                'exam_type' => $exam_type,
                'course_id' => $course_id,
                'percentage' => $percentage,
                'date' => $date,
                'result' => $result,
                'score' => $score,
                'certificate' => $certificate,
                'note' => $note,
                'source' => $source,
                'source_hash' => $source_hash,
                'created_by' => get_current_user_id(),
                'updated_by' => get_current_user_id(),
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            );
            
            $result = $wpdb->insert(
                $table, 
                $data,
                array('%d', '%s', '%s', '%d', '%f', '%s', '%s', '%f', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s')
            );
            
            if ($result === false) {
                return new WP_Error('insert_failed', __('Failed to insert exam record: ', 'student-manager') . $wpdb->last_error);
            }
            
            $record_id = $wpdb->insert_id;
            
            // Log the action
            Student_Manager_Audit_Logger::log('exams', $record_id, 'csv_import', $data);
            
            // Trigger FluentCRM note creation
            do_action('student_manager_exam_added', $student_id, $data);
            
            return $record_id;
        }
    }
    
    private function import_seminar_row($student_id, $row, $row_number) {
        global $wpdb;
        
        // Use column mapping if available, otherwise use default field names
        $column_mapping = isset($this->current_column_mapping) ? $this->current_column_mapping : array();
        
        // Security: Validate mapping structure and allowed fields if mapping exists
        if (!empty($column_mapping)) {
            $allowed_db_fields = array(
                'date', 'seminar_name', 'year_level_id', 'hours', 'certificate', 'participated', 'note', 'email'
            );
            
            foreach ($column_mapping as $csv_column => $db_field) {
                $csv_column = sanitize_text_field($csv_column);
                
                // Validate database field
                if (!in_array($db_field, $allowed_db_fields, true)) {
                    return new WP_Error('invalid_db_field', sprintf(__('Invalid database field: %s', 'student-manager'), $db_field));
                }
            }
        }
        
        if (!empty($column_mapping)) {
            // Use column mapping to extract data
            $date = $this->get_mapped_value($row, $column_mapping, 'date');
            $seminar_name = $this->get_mapped_value($row, $column_mapping, 'seminar_name');
            $year_level_id = $this->get_mapped_value($row, $column_mapping, 'year_level_id');
            $hours = $this->get_mapped_value($row, $column_mapping, 'hours');
            $certificate = $this->get_mapped_value($row, $column_mapping, 'certificate');
            $participated = $this->get_mapped_value($row, $column_mapping, 'participated');
            $note = $this->get_mapped_value($row, $column_mapping, 'note');
        } else {
            // Use default field names with fallbacks
            $date = $row['date'] ?? $row['Date'] ?? $row['dátum'] ?? '';
            $seminar_name = $row['seminar_name'] ?? $row['Seminar Name'] ?? $row['szeminárium_név'] ?? '';
            $year_level_id = $row['year_level_id'] ?? $row['Year Level ID'] ?? $row['évfolyam_id'] ?? '';
            $hours = $row['hours'] ?? $row['Hours'] ?? $row['órák'] ?? 0;
            $certificate = $row['certificate'] ?? $row['Certificate'] ?? $row['bizonyítvány'] ?? '';
            $participated = $row['participated'] ?? $row['Participated'] ?? $row['részvett'] ?? '';
            $note = $row['note'] ?? $row['Note'] ?? $row['megjegyzés'] ?? '';
        }
        
        // Parse and sanitize the values
        $date = $this->parse_date($date);
        $seminar_name = sanitize_text_field($seminar_name);
        $year_level_id = !empty($year_level_id) ? intval($year_level_id) : $this->global_year_level_id;
        $hours = floatval($hours);
        $certificate = sanitize_textarea_field($certificate);
        $participated = $this->parse_boolean($participated);
        $note = sanitize_textarea_field($note);
        
        if (!$date) {
            return new WP_Error('invalid_date', __('Invalid date format.', 'student-manager'));
        }
        
        if (empty($seminar_name)) {
            return new WP_Error('missing_seminar_name', __('Seminar name is required.', 'student-manager'));
        }
        
        // Generate source hash to prevent duplicates
        $source = 'csv-import-' . date('Y-m-d-H-i-s');
        $source_hash = sha1($student_id . '|' . $date . '|' . $seminar_name . '|' . $year_level_id . '|' . $hours . '|' . $certificate . '|' . $participated);
        
        $data = array(
            'student_id' => $student_id,
            'seminar_name' => $seminar_name,
            'date' => $date,
            'year_level_id' => $year_level_id,
            'hours' => $hours,
            'certificate' => $certificate,
            'participated' => $participated,
            'note' => $note,
            'source' => $source,
            'source_hash' => $source_hash,
            'created_by' => get_current_user_id(),
            'updated_by' => get_current_user_id(),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        );
        
        $table = $wpdb->prefix . 'insp_student_seminars';
        $result = $wpdb->insert(
            $table, 
            $data,
            array('%d', '%s', '%s', '%d', '%f', '%s', '%d', '%s', '%s', '%s', '%d', '%d', '%s', '%s')
        );
        
        if ($result === false) {
            return new WP_Error('insert_failed', __('Failed to insert seminar record.', 'student-manager'));
        }
        
        // Log the action
        Student_Manager_Audit_Logger::log('seminars', $wpdb->insert_id, 'import', $data);
        
        // Trigger FluentCRM note creation
        do_action('student_manager_seminar_added', $student_id, $data);
        
        return $wpdb->insert_id;
    }
    
    private function import_tuition_fee_row($student_id, $row, $row_number) {
        global $wpdb;
        
        // Use column mapping if available, otherwise use default field names
        $column_mapping = isset($this->current_column_mapping) ? $this->current_column_mapping : array();
        
        // Security: Validate mapping structure and allowed fields if mapping exists
        if (!empty($column_mapping)) {
            $allowed_db_fields = array(
                'date', 'total_amount', 'paid_amount', 'course_code', 'year_level_id', 'seminar_id', 'note', 'email'
            );
            
            foreach ($column_mapping as $csv_column => $db_field) {
                $csv_column = sanitize_text_field($csv_column);
                
                // Validate database field
                if (!in_array($db_field, $allowed_db_fields, true)) {
                    return new WP_Error('invalid_db_field', sprintf(__('Invalid database field: %s', 'student-manager'), $db_field));
                }
            }
        }
        
        if (!empty($column_mapping)) {
            $date = $this->get_mapped_value($row, $column_mapping, 'date');
            $total_amount = $this->get_mapped_value($row, $column_mapping, 'total_amount');
            $paid_amount = $this->get_mapped_value($row, $column_mapping, 'paid_amount');
            $course_code = $this->get_mapped_value($row, $column_mapping, 'course_code');
            $year_level_id = $this->get_mapped_value($row, $column_mapping, 'year_level_id');
            $seminar_id = $this->get_mapped_value($row, $column_mapping, 'seminar_id');
            $note = $this->get_mapped_value($row, $column_mapping, 'note');
        } else {
            $date = $row['date'] ?? $row['Date'] ?? $row['dátum'] ?? '';
            $total_amount = $row['total_amount'] ?? $row['Total Amount'] ?? $row['összeg'] ?? 0;
            $paid_amount = $row['paid_amount'] ?? $row['Paid Amount'] ?? $row['befizetett'] ?? 0;
            $course_code = $row['course_code'] ?? $row['Course Code'] ?? $row['kurzus_kód'] ?? '';
            $year_level_id = $row['year_level_id'] ?? $row['Year Level ID'] ?? $row['évfolyam_id'] ?? '';
            $seminar_id = $row['seminar_id'] ?? $row['Seminar ID'] ?? $row['szeminárium_id'] ?? '';
            $note = $row['note'] ?? $row['Note'] ?? $row['megjegyzés'] ?? '';
        }
        
        // Parse and sanitize
        $date = $this->parse_date($date);
        $total_amount = floatval($total_amount);
        $paid_amount = floatval($paid_amount);
        $due_amount = max(0, $total_amount - $paid_amount);
        $year_level_id = !empty($year_level_id) ? intval($year_level_id) : $this->global_year_level_id;
        $seminar_id = !empty($seminar_id) ? intval($seminar_id) : null;
        $note = sanitize_textarea_field($note);
        
        // Find course by code if provided
        $course_id = null;
        if (!empty($course_code)) {
            $course = $wpdb->get_row($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}insp_student_courses WHERE course_code = %s AND deleted_at IS NULL",
                sanitize_text_field($course_code)
            ));
            if ($course) {
                $course_id = $course->id;
            }
        }
        
        if (!$date) {
            return new WP_Error('invalid_date', __('Invalid date format.', 'student-manager'));
        }
        
        if ($total_amount <= 0) {
            return new WP_Error('invalid_amount', __('Total amount must be greater than 0.', 'student-manager'));
        }
        
        // Generate source hash to prevent duplicates
        $source = 'csv-import-' . date('Y-m-d-H-i-s');
        $source_hash = sha1($student_id . '|' . $date . '|' . $total_amount . '|' . $course_id . '|' . $year_level_id . '|' . $seminar_id);
        
        // Check if record with same source_hash already exists
        $existing_record = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}insp_student_tuition_fees 
             WHERE source_hash = %s AND deleted_at IS NULL",
            $source_hash
        ));
        
        if ($existing_record) {
            // Skip duplicate
            return 'skipped';
        }
        
        $data = array(
            'student_id' => $student_id,
            'course_id' => $course_id,
            'year_level_id' => $year_level_id,
            'seminar_id' => $seminar_id,
            'parent_fee_id' => null,
            'payment_type' => 'full',
            'total_amount' => $total_amount,
            'paid_amount' => $paid_amount,
            'due_amount' => $due_amount,
            'date' => $date,
            'note' => $note,
            'source' => $source,
            'source_hash' => $source_hash,
            'created_by' => get_current_user_id(),
            'updated_by' => get_current_user_id()
        );
        
        $table = $wpdb->prefix . 'insp_student_tuition_fees';
        $result = $wpdb->insert(
            $table,
            $data,
            array('%d', '%d', '%d', '%d', '%d', '%s', '%f', '%f', '%f', '%s', '%s', '%s', '%s', '%d', '%d')
        );
        
        if ($result === false) {
            return new WP_Error('insert_failed', __('Failed to insert tuition fee record.', 'student-manager'));
        }
        
        // Log the action
        Student_Manager_Audit_Logger::log('tuition_fee', $wpdb->insert_id, 'import', $data);
        
        // Trigger hook
        do_action('student_manager_tuition_fee_added', $student_id, $data);
        
        return $wpdb->insert_id;
    }
    
    private function parse_date($date_string) {
        if (empty($date_string)) {
            return null;
        }
        
        // Try different date formats
        $formats = array(
            'Y-m-d',
            'd/m/Y',
            'm/d/Y',
            'd.m.Y',
            'Y.m.d',
            'd-m-Y',
            'm-d-Y'
        );
        
        foreach ($formats as $format) {
            $date = DateTime::createFromFormat($format, $date_string);
            if ($date !== false) {
                return $date->format('Y-m-d');
            }
        }
        
        // Try strtotime as fallback
        $timestamp = strtotime($date_string);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }
        
        return null;
    }
    
    private function parse_boolean($value) {
        if (empty($value)) {
            return 0;
        }
        
        $value = strtolower(trim($value));
        
        // Check for various true values
        if (in_array($value, array('1', 'true', 'yes', 'igen', 'y', 'i'))) {
            return 1;
        }
        
        // Check for various false values
        if (in_array($value, array('0', 'false', 'no', 'nem', 'n'))) {
            return 0;
        }
        
        // Default to false for unknown values
        return 0;
    }
    
    private function get_import_headers($import_type) {
        switch ($import_type) {
            case 'hours':
                return array(
                    'email' => __('Email', 'student-manager'),
                    'name' => __('Name', 'student-manager'),
                    'date' => __('Date', 'student-manager'),
                    'semester' => __('Semester', 'student-manager'),
                    'practice_minutes' => __('Practice Minutes', 'student-manager'),
                    'absence_days' => __('Absence Days', 'student-manager'),
                    'note' => __('Note', 'student-manager')
                );
            case 'exams':
                return array(
                    'email' => __('Email', 'student-manager'),
                    'name' => __('Name', 'student-manager'),
                    'date' => __('Date', 'student-manager'),
                    'subject' => __('Subject', 'student-manager'),
                    'exam_type' => __('Exam Type', 'student-manager'),
                    'percentage' => __('Percentage', 'student-manager'),
                    'result' => __('Result', 'student-manager'),
                    'score' => __('Score', 'student-manager')
                );
            case 'seminars':
                return array(
                    'email' => __('Email', 'student-manager'),
                    'name' => __('Name', 'student-manager'),
                    'date' => __('Date', 'student-manager'),
                    'seminar_name' => __('Seminar Name', 'student-manager'),
                    'hours' => __('Hours', 'student-manager'),
                    'certificate' => __('Certificate', 'student-manager'),
                    'participated' => __('Participated', 'student-manager'),
                    'note' => __('Note', 'student-manager')
                );
            default:
                return array();
        }
    }
    
    public static function process_import($type, $request) {
        // This method is called from the REST API
        $instance = self::get_instance();
        
        // Handle file upload from REST API
        if (!isset($_FILES['csv_file'])) {
            return new WP_Error('no_file', __('No file provided.', 'student-manager'));
        }
        
        $file_path = $_FILES['csv_file']['tmp_name'];
        return $instance->process_csv($file_path, $type);
    }
}
