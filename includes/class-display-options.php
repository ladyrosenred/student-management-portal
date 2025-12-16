<?php
/**
 * Display Options Manager
 * Handles column visibility settings for various tables
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Display_Options {
    
    /**
     * Option name for hours columns visibility
     */
    const HOURS_COLUMNS_OPTION = 'student_manager_hours_visible_columns';
    
    /**
     * Get default visible columns for hours table
     * 
     * @return array
     */
    public static function get_default_hours_columns() {
        return array(
            'semester' => true,         // Opcionális - alapból BE
            'course' => true,           // Kötelező - mindig BE
            'year_level' => true,       // Opcionális - alapból BE
            'absence_days' => true,     // Opcionális - alapból BE
            'practice_minutes' => true, // Opcionális - alapból BE
            'date' => false,            // Opcionális - alapból KI
            'type' => false,            // Opcionális - alapból KI
            'note' => false             // Opcionális - alapból KI
        );
    }
    
    /**
     * Get required columns (cannot be disabled)
     * 
     * @return array
     */
    public static function get_required_hours_columns() {
        return array('course');
    }
    
    /**
     * Get visible columns for hours table
     * 
     * @return array
     */
    public static function get_visible_hours_columns() {
        $defaults = self::get_default_hours_columns();
        $saved = get_option(self::HOURS_COLUMNS_OPTION, array());
        
        // Merge with defaults, ensuring required columns are always visible
        $columns = wp_parse_args($saved, $defaults);
        
        // Force required columns to be visible
        $required = self::get_required_hours_columns();
        foreach ($required as $column) {
            $columns[$column] = true;
        }
        
        return $columns;
    }
    
    /**
     * Check if a specific column is visible
     * 
     * @param string $column_name Column name to check
     * @return bool
     */
    public static function is_hours_column_visible($column_name) {
        $visible_columns = self::get_visible_hours_columns();
        return isset($visible_columns[$column_name]) && $visible_columns[$column_name];
    }
    
    /**
     * Save hours columns visibility settings
     * 
     * @param array $columns Associative array of column => visibility
     * @return bool
     */
    public static function save_hours_columns($columns) {
        // Ensure required columns are always visible
        $required = self::get_required_hours_columns();
        foreach ($required as $column) {
            $columns[$column] = true;
        }
        
        // Only save valid column names
        $valid_columns = array_keys(self::get_default_hours_columns());
        $filtered_columns = array();
        
        foreach ($valid_columns as $column) {
            $filtered_columns[$column] = isset($columns[$column]) ? (bool)$columns[$column] : false;
        }
        
        return update_option(self::HOURS_COLUMNS_OPTION, $filtered_columns);
    }
    
    /**
     * Get column label for translation
     * 
     * @param string $column_name Column name
     * @return string Translated label
     */
    public static function get_hours_column_label($column_name) {
        $labels = array(
            'semester' => __('Semester', 'student-manager'),
            'course' => __('Course', 'student-manager'),
            'year_level' => __('Year Level', 'student-manager'),
            'absence_days' => __('Absence Days', 'student-manager'),
            'practice_minutes' => __('Practice Minutes', 'student-manager'),
            'date' => __('Date', 'student-manager'),
            'type' => __('Type', 'student-manager'),
            'note' => __('Note', 'student-manager')
        );
        
        return isset($labels[$column_name]) ? $labels[$column_name] : $column_name;
    }
    
    /**
     * Check if column is required (cannot be disabled)
     * 
     * @param string $column_name Column name
     * @return bool
     */
    public static function is_hours_column_required($column_name) {
        return in_array($column_name, self::get_required_hours_columns());
    }
    
    /**
     * Reset to default settings
     * 
     * @return bool
     */
    public static function reset_hours_columns() {
        return update_option(self::HOURS_COLUMNS_OPTION, self::get_default_hours_columns());
    }
}
