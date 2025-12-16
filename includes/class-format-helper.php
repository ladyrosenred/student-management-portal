<?php
/**
 * Format Helper Class
 * 
 * Provides utility methods for formatting dates, numbers, and other data
 * 
 * @package StudentManager
 * @since 1.7.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Format_Helper {
    
    /**
     * Format date safely, handling invalid dates
     * 
     * @param string $date Date string from database
     * @return string Formatted date or '-' for invalid dates
     */
    public static function format_date($date) {
        if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
            return '-';
        }
        
        $timestamp = strtotime($date);
        if ($timestamp === false || $timestamp < 0) {
            return '-';
        }
        
        // Check if it's a valid date (not 1970-01-01 from invalid timestamp)
        $formatted = date('Y-m-d', $timestamp);
        if ($formatted === '1970-01-01' && substr($date, 0, 4) !== '1970') {
            return '-';
        }
        
        return esc_html($formatted);
    }
    
    /**
     * Format date with WordPress date format
     * 
     * @param string $date Date string from database
     * @return string Formatted date or '-' for invalid dates
     */
    public static function format_date_wp($date) {
        if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
            return '-';
        }
        
        $timestamp = strtotime($date);
        if ($timestamp === false || $timestamp < 0) {
            return '-';
        }
        
        // Check if it's a valid date
        $formatted = date('Y-m-d', $timestamp);
        if ($formatted === '1970-01-01' && substr($date, 0, 4) !== '1970') {
            return '-';
        }
        
        // Use WordPress date format
        return esc_html(date_i18n(get_option('date_format'), $timestamp));
    }
    
    /**
     * Format currency amount
     * 
     * @param float $amount Amount to format
     * @param string $currency Currency symbol (default: Ft)
     * @return string Formatted amount (HTML-escaped)
     */
    public static function format_currency($amount, $currency = 'Ft') {
        if (!is_numeric($amount)) {
            return '-';
        }
        
        return esc_html(number_format($amount, 0, ',', ' ') . ' ' . $currency);
    }
    
    /**
     * Format hours/minutes
     * 
     * @param int $minutes Total minutes
     * @return string Formatted as "X hours Y minutes" or just minutes
     */
    public static function format_duration($minutes) {
        if (!is_numeric($minutes) || $minutes < 0) {
            return '-';
        }
        
        if ($minutes < 60) {
            return sprintf(_n('%d minute', '%d minutes', $minutes, 'student-manager'), $minutes);
        }
        
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        
        if ($mins === 0) {
            return sprintf(_n('%d hour', '%d hours', $hours, 'student-manager'), $hours);
        }
        
        return sprintf(
            __('%1$d hours %2$d minutes', 'student-manager'),
            $hours,
            $mins
        );
    }
    
    /**
     * Format file size
     * 
     * @param int $bytes File size in bytes
     * @return string Formatted file size
     */
    public static function format_file_size($bytes) {
        if (!is_numeric($bytes) || $bytes < 0) {
            return '-';
        }
        
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}
