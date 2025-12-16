<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<style>
.csv-import-container {
    max-width: 1200px;
    margin: 0 auto;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.import-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 2rem;
    border-radius: 8px 8px 0 0;
    text-align: center;
}

.import-header h1 {
    margin: 0;
    font-size: 2rem;
    font-weight: 600;
}

.import-header p {
    margin: 0.5rem 0 0 0;
    opacity: 0.9;
    font-size: 1.1rem;
}

.import-steps {
    display: flex;
    justify-content: center;
    padding: 2rem;
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
}

.step {
    display: flex;
    align-items: center;
    margin: 0 1rem;
    padding: 0.5rem 1rem;
    background: white;
    border-radius: 25px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    font-weight: 500;
}

.step-number {
    background: #667eea;
    color: white;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 0.5rem;
    font-size: 0.8rem;
    font-weight: 600;
}

.import-form-section {
    padding: 2rem;
}

.form-grid {
    display: grid;
    gap: 1.5rem;
    max-width: 600px;
    margin: 0 auto;
}

.form-field {
    display: flex;
    flex-direction: column;
}

.form-field label {
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #374151;
    display: flex;
    align-items: center;
}

.form-field .icon {
    margin-right: 0.5rem;
    color: #667eea;
}

.form-field select,
.form-field input[type="file"] {
    padding: 0.75rem;
    border: 2px solid #e5e7eb;
    border-radius: 6px;
    font-size: 1rem;
    transition: border-color 0.2s;
}

.form-field select:focus,
.form-field input[type="file"]:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-field .description {
    margin-top: 0.5rem;
    color: #6b7280;
    font-size: 0.9rem;
}

.file-upload-area {
    border: 2px dashed #d1d5db;
    border-radius: 8px;
    padding: 2rem;
    text-align: center;
    transition: all 0.2s;
    cursor: pointer;
}

.file-upload-area:hover {
    border-color: #667eea;
    background-color: #f8faff;
}

.file-upload-area.dragover {
    border-color: #667eea;
    background-color: #f0f4ff;
}

.upload-icon {
    font-size: 3rem;
    color: #9ca3af;
    margin-bottom: 1rem;
}

.hidden {
    display: none !important;
}

.import-type-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
    margin: 1rem 0;
}

.import-type-card {
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    padding: 1.5rem;
    cursor: pointer;
    transition: all 0.2s;
    text-align: center;
}

.import-type-card:hover {
    border-color: #667eea;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
}

.import-type-card.selected {
    border-color: #667eea;
    background-color: #f0f4ff;
}

.import-type-card .card-icon {
    font-size: 2.5rem;
    margin-bottom: 1rem;
    color: #667eea;
}

.import-type-card h3 {
    margin: 0 0 0.5rem 0;
    color: #374151;
}

.import-type-card p {
    margin: 0;
    color: #6b7280;
    font-size: 0.9rem;
}
</style>

<div class="wrap">
    <div class="csv-import-container">
        <div class="import-header">
            <h1><?php _e('CSV Data Import', 'student-manager'); ?></h1>
            <p><?php _e('Import student data, hours, exams, and seminars with intelligent column mapping', 'student-manager'); ?></p>
        </div>
        
        <div class="import-steps">
            <div class="step">
                <div class="step-number">1</div>
                <span><?php _e('Choose Type', 'student-manager'); ?></span>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <span><?php _e('Upload CSV', 'student-manager'); ?></span>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <span><?php _e('Map Columns', 'student-manager'); ?></span>
            </div>
            <div class="step">
                <div class="step-number">4</div>
                <span><?php _e('Import Data', 'student-manager'); ?></span>
            </div>
        </div>
        
        <div class="import-form-section">
            <form id="csv-import-form" enctype="multipart/form-data">
                <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                
                <div class="form-grid">
                    <!-- Import Type Selection -->
                    <div class="form-field">
                        <label for="import-type">
                            <span class="icon">📊</span>
                            <?php _e('What would you like to import?', 'student-manager'); ?>
                        </label>
                        <div class="import-type-cards">
                            <div class="import-type-card" data-type="students">
                                <div class="card-icon">👥</div>
                                <h3><?php _e('Personal Information', 'student-manager'); ?></h3>
                                <p><?php _e('Import student profiles and contact details', 'student-manager'); ?></p>
                            </div>
                            <div class="import-type-card" data-type="hours">
                                <div class="card-icon">⏰</div>
                                <h3><?php _e('Practice Hours', 'student-manager'); ?></h3>
                                <p><?php _e('Import student practice hours and attendance', 'student-manager'); ?></p>
                            </div>
                            <div class="import-type-card" data-type="exams">
                                <div class="card-icon">📝</div>
                                <h3><?php _e('Exam Results', 'student-manager'); ?></h3>
                                <p><?php _e('Import exam scores and results', 'student-manager'); ?></p>
                            </div>
                            <div class="import-type-card" data-type="seminars">
                                <div class="card-icon">🎓</div>
                                <h3><?php _e('Seminars', 'student-manager'); ?></h3>
                                <p><?php _e('Import seminar attendance and certificates', 'student-manager'); ?></p>
                            </div>
                            <div class="import-type-card" data-type="tuition_fees">
                                <div class="card-icon">💰</div>
                                <h3><?php _e('Tuition Fees', 'student-manager'); ?></h3>
                                <p><?php _e('Import tuition fee records', 'student-manager'); ?></p>
                            </div>
                        </div>
                        <select name="import_type" id="import-type" required style="display: none;">
                            <option value=""><?php _e('Select import type', 'student-manager'); ?></option>
                            <option value="students"><?php _e('Personal Information', 'student-manager'); ?></option>
                            <option value="hours"><?php _e('Hours', 'student-manager'); ?></option>
                            <option value="exams"><?php _e('Exams', 'student-manager'); ?></option>
                            <option value="seminars"><?php _e('Seminars', 'student-manager'); ?></option>
                            <option value="tuition_fees"><?php _e('Tuition Fees', 'student-manager'); ?></option>
                        </select>
                    </div>
                        
                    <!-- Global Year Level Selection -->
                    <div class="form-field hidden" id="year-level-row">
                        <label for="global-year-level">
                            <span class="icon">🎯</span>
                            <?php _e('Default Year Level (Optional)', 'student-manager'); ?>
                        </label>
                        <select name="global_year_level_id" id="global-year-level">
                            <option value=""><?php _e('Select year level (optional)', 'student-manager'); ?></option>
                            <?php
                            $year_levels = Student_Manager_Year_Levels::get_all_year_levels();
                            foreach ($year_levels as $year_level) {
                                echo '<option value="' . esc_attr($year_level->id) . '">' . esc_html($year_level->name) . '</option>';
                            }
                            ?>
                        </select>
                        <p class="description">
                            <?php _e('Apply this year level only to students WITHOUT year_level_code in the CSV.', 'student-manager'); ?>
                            <br>
                            <strong><?php _e('💡 Tip:', 'student-manager'); ?></strong> <?php _e('Use year_level_code column in CSV for mixed year levels in one import.', 'student-manager'); ?>
                        </p>
                    </div>
                    
                    <!-- Global Course Selection -->
                    <div class="form-field hidden" id="course-row">
                        <label for="global-course">
                            <span class="icon">📚</span>
                            <?php _e('Course (Optional)', 'student-manager'); ?>
                        </label>
                        <select name="global_course_id" id="global-course">
                            <option value=""><?php _e('Select course (optional)', 'student-manager'); ?></option>
                            <?php
                            $courses = Student_Manager_Courses::get_all_courses();
                            foreach ($courses as $course) {
                                echo '<option value="' . esc_attr($course->id) . '">' . esc_html($course->name) . ' (' . esc_html($course->code) . ')</option>';
                            }
                            ?>
                        </select>
                        <p class="description"><?php _e('Apply this course to all imported hour and exam records.', 'student-manager'); ?></p>
                    </div>

                    <!-- CSV File Upload -->
                    <div class="form-field hidden" id="csv-file-row">
                        <label for="csv-file">
                            <span class="icon">📄</span>
                            <?php _e('Upload Your CSV File', 'student-manager'); ?>
                        </label>
                        <div class="file-upload-area" onclick="document.getElementById('csv-file').click();">
                            <div class="upload-icon">📁</div>
                            <h3><?php _e('Drop your CSV file here or click to browse', 'student-manager'); ?></h3>
                            <p><?php _e('Supports .csv files up to 2MB', 'student-manager'); ?></p>
                            <input type="file" name="csv_file" id="csv-file" accept=".csv" required style="display: none;">
                        </div>
                        <p class="description"><?php _e('After upload, you\'ll be able to map your CSV columns to database fields using our visual interface.', 'student-manager'); ?></p>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Import Progress -->
    <div id="import-progress" class="csv-import-container" style="display: none; margin-top: 2rem;">
        <div style="padding: 2rem; text-align: center;">
            <h3 style="margin-bottom: 1rem;"><?php _e('Import in Progress...', 'student-manager'); ?></h3>
            <div style="background: #f3f4f6; border-radius: 10px; height: 20px; overflow: hidden; margin: 1rem 0;">
                <div class="import-progress-bar" style="height: 100%; background: linear-gradient(90deg, #667eea, #764ba2); width: 0%; transition: width 0.3s;"></div>
            </div>
            <p style="color: #6b7280;"><?php _e('Please wait while we process your data...', 'student-manager'); ?></p>
        </div>
    </div>
    
    <!-- Import Results -->
    <div id="import-results" style="margin-top: 2rem;"></div>
    
    <!-- Column Mapping Modal -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo plugin_dir_url(__FILE__) . '../../assets/css/modal.css'; ?>">
    <div id="column-mapping-modal" class="column-mapping-modal" style="display: none;">
        <div class="modal-overlay"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3><?php _e('🎯 Map Your CSV Columns', 'student-manager'); ?></h3>
                <button type="button" class="modal-close" id="close-mapping-modal">&times;</button>
            </div>
            <div class="modal-body">
                <p class="description"><?php _e('Smart column detection has pre-mapped your fields. Review and adjust as needed:', 'student-manager'); ?></p>
                <div id="mapping-fields-container"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="button" id="cancel-mapping"><?php _e('Cancel', 'student-manager'); ?></button>
                <button type="button" class="button button-primary" id="confirm-mapping"><?php _e('✨ Start Import', 'student-manager'); ?></button>
            </div>
        </div>
    </div>
    
    <!-- Smart Help Section -->
    <div class="csv-import-container" style="margin-top: 2rem;">
        <div style="padding: 2rem;">
            <div style="text-align: center; margin-bottom: 2rem;">
                <h2 style="color: #374151; margin-bottom: 1rem;">📋 <?php _e('CSV Format Guide', 'student-manager'); ?></h2>
                <p style="color: #6b7280; font-size: 1.1rem;"><?php _e('Don\'t worry about exact column names - our smart mapping will detect your fields automatically!', 'student-manager'); ?></p>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr; gap: 1.5rem; max-width: 800px; margin: 0 auto;">
                <!-- Students Card -->
                <div style="background: #f8faff; border: 2px solid #e0e7ff; border-radius: 8px; padding: 1.5rem;">
                    <h3 style="color: #3730a3; margin-bottom: 1rem; display: flex; align-items: center;">
                        <span style="margin-right: 0.5rem;">👥</span>
                        <?php _e('Personal Information', 'student-manager'); ?>
                    </h3>
                    <p style="color: #6b7280; margin-bottom: 1rem;"><?php _e('Import complete student profiles with all personal and contact information', 'student-manager'); ?></p>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <h4 style="color: #3730a3; margin: 0 0 0.5rem 0; font-size: 0.9rem;"><?php _e('📋 Required Fields', 'student-manager'); ?></h4>
                        <ul style="margin: 0; padding-left: 1rem; font-size: 0.85rem; color: #374151;">
                            <li><strong>email</strong> - <?php _e('Valid email address (unique identifier)', 'student-manager'); ?></li>
                            <li><strong>first_name</strong> - <?php _e('Student\'s first name', 'student-manager'); ?></li>
                            <li><strong>last_name</strong> - <?php _e('Student\'s last name', 'student-manager'); ?></li>
                        </ul>
                    </div>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <h4 style="color: #6b7280; margin: 0 0 0.5rem 0; font-size: 0.9rem;"><?php _e('📝 Optional Fields', 'student-manager'); ?></h4>
                        <ul style="margin: 0; padding-left: 1rem; font-size: 0.85rem; color: #374151;">
                            <li><strong>internal_code</strong> - <?php _e('Student ID/code (alphanumeric)', 'student-manager'); ?></li>
                            <li><strong>birth_name</strong> - <?php _e('Birth name if different', 'student-manager'); ?></li>
                            <li><strong>mother_name</strong> - <?php _e('Mother\'s full name', 'student-manager'); ?></li>
                            <li><strong>phone</strong> - <?php _e('Phone number (any format)', 'student-manager'); ?></li>
                            <li><strong>birth_date</strong> - <?php _e('YYYY-MM-DD, DD/MM/YYYY, DD.MM.YYYY', 'student-manager'); ?></li>
                            <li><strong>birth_place</strong> - <?php _e('City/place of birth', 'student-manager'); ?></li>
                            <li><strong>address</strong> - <?php _e('Full address', 'student-manager'); ?></li>
                            <li><strong>city</strong> - <?php _e('City name', 'student-manager'); ?></li>
                            <li><strong>postal_code</strong> - <?php _e('Postal/ZIP code', 'student-manager'); ?></li>
                            <li><strong>country</strong> - <?php _e('Country name', 'student-manager'); ?></li>
                            <li><strong>year_level_code</strong> - <?php _e('Year level code (e.g., Y1, Y2, Y3, FINAL) - allows mixed year levels in one import', 'student-manager'); ?></li>
                            <li><strong>status</strong> - <?php _e('active, inactive, graduated, etc.', 'student-manager'); ?></li>
                        </ul>
                    </div>
                    
                    <div style="background: #fffbeb; border-left: 4px solid #f59e0b; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <div style="display: flex; align-items: start;">
                            <span style="font-size: 1.5rem; margin-right: 0.75rem;">💡</span>
                            <div>
                                <strong style="color: #92400e; display: block; margin-bottom: 0.25rem;"><?php _e('Multiple Year Levels in One File?', 'student-manager'); ?></strong>
                                <span style="font-size: 0.85rem; color: #78350f;">
                                    <?php _e('Use the year_level_code column in your CSV to import students from different year levels in a single import!', 'student-manager'); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; font-family: monospace; font-size: 0.8rem; color: #059669;">
                        email,first_name,last_name,internal_code,phone,birth_date,birth_place,year_level_code,status
                    </div>
                </div>
                
                <!-- Hours Card -->
                <div style="background: #f0fdf4; border: 2px solid #dcfce7; border-radius: 8px; padding: 1.5rem;">
                    <h3 style="color: #166534; margin-bottom: 1rem; display: flex; align-items: center;">
                        <span style="margin-right: 0.5rem;">⏰</span>
                        <?php _e('Practice Hours', 'student-manager'); ?>
                    </h3>
                    <p style="color: #6b7280; margin-bottom: 1rem;"><?php _e('Import detailed practice hours, attendance and semester records', 'student-manager'); ?></p>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <h4 style="color: #166534; margin: 0 0 0.5rem 0; font-size: 0.9rem;"><?php _e('📋 Required Fields', 'student-manager'); ?></h4>
                        <ul style="margin: 0; padding-left: 1rem; font-size: 0.85rem; color: #374151;">
                            <li><strong>email</strong> - <?php _e('Student email (for identification)', 'student-manager'); ?></li>
                            <li><strong>date</strong> - <?php _e('Record date (YYYY-MM-DD, DD/MM/YYYY, DD.MM.YYYY)', 'student-manager'); ?></li>
                            <li><strong>semester</strong> - <?php _e('Semester name/number (e.g., "2024/1", "Fall 2024")', 'student-manager'); ?></li>
                            <li><strong>practice_minutes</strong> - <?php _e('Practice time in minutes (number)', 'student-manager'); ?></li>
                            <li><strong>absence_days</strong> - <?php _e('Absence days count (number)', 'student-manager'); ?></li>
                        </ul>
                    </div>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <h4 style="color: #6b7280; margin: 0 0 0.5rem 0; font-size: 0.9rem;"><?php _e('📝 Optional Fields', 'student-manager'); ?></h4>
                        <ul style="margin: 0; padding-left: 1rem; font-size: 0.85rem; color: #374151;">
                            <li><strong>note</strong> - <?php _e('Additional notes or comments', 'student-manager'); ?></li>
                        </ul>
                    </div>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; font-family: monospace; font-size: 0.8rem; color: #059669;">
                        email,date,semester,practice_minutes,absence_days,note
                    </div>
                </div>
                
                <!-- Exams Card -->
                <div style="background: #fef7ff; border: 2px solid #f3e8ff; border-radius: 8px; padding: 1.5rem;">
                    <h3 style="color: #7c2d12; margin-bottom: 1rem; display: flex; align-items: center;">
                        <span style="margin-right: 0.5rem;">📝</span>
                        <?php _e('Exam Results', 'student-manager'); ?>
                    </h3>
                    <p style="color: #6b7280; margin-bottom: 1rem;"><?php _e('Import comprehensive exam results with scores, grades and certificates', 'student-manager'); ?></p>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <h4 style="color: #7c2d12; margin: 0 0 0.5rem 0; font-size: 0.9rem;"><?php _e('📋 Required Fields', 'student-manager'); ?></h4>
                        <ul style="margin: 0; padding-left: 1rem; font-size: 0.85rem; color: #374151;">
                            <li><strong>email</strong> - <?php _e('Student email (for identification)', 'student-manager'); ?></li>
                            <li><strong>subject</strong> - <?php _e('Exam subject/course name', 'student-manager'); ?></li>
                            <li><strong>date</strong> - <?php _e('Exam date (YYYY-MM-DD, DD/MM/YYYY, DD.MM.YYYY)', 'student-manager'); ?></li>
                            <li><strong>exam_type</strong> - <?php _e('Type of exam (e.g., "midterm", "final", "quiz")', 'student-manager'); ?></li>
                            <li><strong>result</strong> - <?php _e('Grade/result (e.g., "A", "passed", "5")', 'student-manager'); ?></li>
                        </ul>
                    </div>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <h4 style="color: #6b7280; margin: 0 0 0.5rem 0; font-size: 0.9rem;"><?php _e('📝 Optional Fields', 'student-manager'); ?></h4>
                        <ul style="margin: 0; padding-left: 1rem; font-size: 0.85rem; color: #374151;">
                            <li><strong>percentage</strong> - <?php _e('Score percentage (0-100)', 'student-manager'); ?></li>
                            <li><strong>score</strong> - <?php _e('Raw score points (number)', 'student-manager'); ?></li>
                            <li><strong>certificate</strong> - <?php _e('Certificate number/ID', 'student-manager'); ?></li>
                            <li><strong>note</strong> - <?php _e('Additional notes or comments', 'student-manager'); ?></li>
                        </ul>
                    </div>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; font-family: monospace; font-size: 0.8rem; color: #059669;">
                        email,subject,date,exam_type,percentage,result,score,certificate,note
                    </div>
                </div>
                
                <!-- Seminars Card -->
                <div style="background: #fffbeb; border: 2px solid #fed7aa; border-radius: 8px; padding: 1.5rem;">
                    <h3 style="color: #92400e; margin-bottom: 1rem; display: flex; align-items: center;">
                        <span style="margin-right: 0.5rem;">🎓</span>
                        <?php _e('Seminars', 'student-manager'); ?>
                    </h3>
                    <p style="color: #6b7280; margin-bottom: 1rem;"><?php _e('Import seminar participation records with attendance tracking and certificates', 'student-manager'); ?></p>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <h4 style="color: #92400e; margin: 0 0 0.5rem 0; font-size: 0.9rem;"><?php _e('📋 Required Fields', 'student-manager'); ?></h4>
                        <ul style="margin: 0; padding-left: 1rem; font-size: 0.85rem; color: #374151;">
                            <li><strong>email</strong> - <?php _e('Student email (for identification)', 'student-manager'); ?></li>
                            <li><strong>date</strong> - <?php _e('Seminar date (YYYY-MM-DD, DD/MM/YYYY, DD.MM.YYYY)', 'student-manager'); ?></li>
                            <li><strong>seminar_name</strong> - <?php _e('Name/title of the seminar', 'student-manager'); ?></li>
                            <li><strong>hours</strong> - <?php _e('Duration in hours (number, e.g., 8, 4.5)', 'student-manager'); ?></li>
                        </ul>
                    </div>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <h4 style="color: #6b7280; margin: 0 0 0.5rem 0; font-size: 0.9rem;"><?php _e('📝 Optional Fields', 'student-manager'); ?></h4>
                        <ul style="margin: 0; padding-left: 1rem; font-size: 0.85rem; color: #374151;">
                            <li><strong>year_level_id</strong> - <?php _e('Year level ID (number, or set globally)', 'student-manager'); ?></li>
                            <li><strong>participated</strong> - <?php _e('Participation status (true/false, yes/no, 1/0)', 'student-manager'); ?></li>
                            <li><strong>certificate</strong> - <?php _e('Certificate number/ID if issued', 'student-manager'); ?></li>
                            <li><strong>note</strong> - <?php _e('Additional notes or comments', 'student-manager'); ?></li>
                        </ul>
                    </div>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; font-family: monospace; font-size: 0.8rem; color: #059669;">
                        email,date,seminar_name,hours,year_level_id,participated,certificate,note
                    </div>
                </div>
                
                <!-- Tuition Fees Card -->
                <div style="background: #fef3c7; border: 2px solid #fbbf24; border-radius: 8px; padding: 1.5rem;">
                    <h3 style="color: #78350f; margin-bottom: 1rem; display: flex; align-items: center;">
                        <span style="margin-right: 0.5rem;">💰</span>
                        <?php _e('Tuition Fees', 'student-manager'); ?>
                    </h3>
                    <p style="color: #6b7280; margin-bottom: 1rem;"><?php _e('Import tuition fee records with parent-child payment structure support', 'student-manager'); ?></p>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <h4 style="color: #78350f; margin: 0 0 0.5rem 0; font-size: 0.9rem;"><?php _e('📋 Required Fields', 'student-manager'); ?></h4>
                        <ul style="margin: 0; padding-left: 1rem; font-size: 0.85rem; color: #374151;">
                            <li><strong>email</strong> - <?php _e('Student email (for identification)', 'student-manager'); ?></li>
                            <li><strong>date</strong> - <?php _e('Fee/payment date (YYYY-MM-DD, DD/MM/YYYY, DD.MM.YYYY)', 'student-manager'); ?></li>
                            <li><strong>total_amount</strong> - <?php _e('Total amount for parent fees (number, e.g., 360000)', 'student-manager'); ?></li>
                            <li><strong>paid_amount</strong> - <?php _e('Amount paid (number, 0 for parent fees, actual amount for installments)', 'student-manager'); ?></li>
                        </ul>
                    </div>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <h4 style="color: #6b7280; margin: 0 0 0.5rem 0; font-size: 0.9rem;"><?php _e('📝 Optional Fields', 'student-manager'); ?></h4>
                        <ul style="margin: 0; padding-left: 1rem; font-size: 0.85rem; color: #374151;">
                            <li><strong>course_code</strong> - <?php _e('Course code (e.g., "PHP101") - identifies the fee type', 'student-manager'); ?></li>
                            <li><strong>year_level_id</strong> - <?php _e('Year level ID (number, or set globally)', 'student-manager'); ?></li>
                            <li><strong>seminar_id</strong> - <?php _e('Seminar ID (number) if fee is seminar-related', 'student-manager'); ?></li>
                            <li><strong>note</strong> - <?php _e('Additional notes (e.g., "I. Évfolyam tandíj", "Előleg")', 'student-manager'); ?></li>
                        </ul>
                    </div>
                    
                    <div style="background: #fffbeb; border-left: 4px solid #f59e0b; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <div style="display: flex; align-items: start;">
                            <span style="font-size: 1.5rem; margin-right: 0.75rem;">💡</span>
                            <div>
                                <strong style="color: #92400e; display: block; margin-bottom: 0.25rem;"><?php _e('Parent Fee Structure', 'student-manager'); ?></strong>
                                <span style="font-size: 0.85rem; color: #78350f;">
                                    <?php _e('Import creates parent fees automatically: total_amount > 0, paid_amount = 0 or partial. Use course_code, year_level_id, or seminar_id to categorize fees.', 'student-manager'); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div style="background: white; padding: 1rem; border-radius: 6px; font-family: monospace; font-size: 0.8rem; color: #059669;">
                        email,date,total_amount,paid_amount,course_code,year_level_id,note
                    </div>
                </div>
            </div>
            
            <div style="margin-top: 2rem; padding: 1.5rem; background: #f0f9ff; border-radius: 8px; border-left: 4px solid #0ea5e9;">
                <h4 style="color: #0c4a6e; margin-bottom: 1rem;">💡 <?php _e('Pro Tips', 'student-manager'); ?></h4>
                <ul style="color: #374151; margin: 0; padding-left: 1.5rem;">
                    <li><?php _e('Use any column names you want - our smart detection will map them automatically', 'student-manager'); ?></li>
                    <li><?php _e('Date formats: YYYY-MM-DD, DD/MM/YYYY, or DD.MM.YYYY all work perfectly', 'student-manager'); ?></li>
                    <li><?php _e('Students are matched by email first, then by name for maximum accuracy', 'student-manager'); ?></li>
                    <li><?php _e('Duplicate records are automatically detected and skipped', 'student-manager'); ?></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Handle import type card selection
    $('.import-type-card').on('click', function() {
        const type = $(this).data('type');
        
        // Update visual selection
        $('.import-type-card').removeClass('selected');
        $(this).addClass('selected');
        
        // Update hidden select
        $('#import-type').val(type).trigger('change');
    });
    
    // File upload drag and drop
    const fileArea = $('.file-upload-area');
    const fileInput = $('#csv-file');
    
    fileArea.on('dragover', function(e) {
        e.preventDefault();
        $(this).addClass('dragover');
    });
    
    fileArea.on('dragleave', function(e) {
        e.preventDefault();
        $(this).removeClass('dragover');
    });
    
    fileArea.on('drop', function(e) {
        e.preventDefault();
        $(this).removeClass('dragover');
        
        const files = e.originalEvent.dataTransfer.files;
        if (files.length > 0) {
            fileInput[0].files = files;
            fileInput.trigger('change');
        }
    });
    
    // Update file upload area when file is selected
    fileInput.on('change', function() {
        const file = this.files[0];
        if (file) {
            fileArea.find('h3').text('✅ ' + file.name + ' selected');
            fileArea.find('p').text('File ready for import');
            fileArea.css('border-color', '#10b981');
            fileArea.css('background-color', '#f0fdf4');
        }
    });
});
</script>
