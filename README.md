# Student Manager Plugin

A comprehensive WordPress plugin for managing student records, practice hours, exams, and seminars with deep FluentCRM integration.

## 🎯 Overview

The Student Manager plugin provides a complete solution for educational institutions to track student progress, manage practice hours, record exam results, and monitor seminar attendance. With seamless FluentCRM integration, it bridges the gap between student management and customer relationship management.

## ✨ Key Features

### 📊 Student Management
- **Complete Student Profiles** - Track personal information, contact details, and academic status
- **Practice Hours Tracking** - Log practice sessions with absence tracking, course, and semester organization
- **Exam Management** - Record exam results by course with multiple exam types and detailed scoring
- **Global Seminars** - Centralized seminar management with intelligent participant assignment
  - Create global seminars with automatic or manual student assignment
  - Three assignment modes: All Students, Year Levels, or Manual Selection
  - Smart duplicate prevention with visual indicators for existing participants
  - Bidirectional sync: changes to global seminars reflect in student records
  - Edit mode with preserved selections and soft delete/restore support
  - Bulk participant status updates and individual removal
  - FluentForms integration for seminar registration via form submissions
- **Seminar Attendance** - Track seminar participation with year level and hours credited
- **Tuition Fee Management** - Track course and year level fees, payments, and outstanding balances
- **Year Level Organization** - Organize students and activities by year levels (1st, 2nd, 3rd Year, etc.)
- **Course Management** - Flexible course system with code, name, and sorting
- **Status Management** - Active, archived, and suspended student statuses

### 🔗 FluentCRM Integration
- **Contact Profile Integration** - Student activities display directly in FluentCRM contact profiles
- **Automatic Syncing** - Bidirectional sync between student data and CRM contacts
- **Smart Automation** - Use student status and activities in FluentCRM automation rules
- **Activity Notes** - Automatic CRM notes for all student activities
- **Status Tags** - Dynamic tagging based on student status

### 📈 Reporting & Analytics
- **Comprehensive Reports** - Generate detailed reports for hours, exams, and seminars
- **Quick Statistics** - Dashboard overview of key metrics
- **Export Functionality** - CSV export for all data types
- **Audit Logging** - Complete activity tracking with GDPR compliance

### 🛠 Advanced Features
- **REST API** - Full API access for integrations and mobile apps
- **CSV Import/Export** - Bulk data operations with sample templates
- **Role-based Permissions** - Granular access control with custom capabilities
- **GDPR Compliance** - Data export, anonymization, and deletion tools
- **Multi-language Support** - Translation-ready with .pot file included

## 🚀 Quick Start

### Requirements
- WordPress 5.0+
- PHP 7.4+
- MySQL 5.7+
- FluentCRM (optional, for CRM features)

### Installation
1. Upload plugin files to `/wp-content/plugins/student-manager/`
2. Activate through WordPress admin
3. Configure settings at **Students → Settings**
4. Start adding student records!

## 📚 Shortcodes

The plugin provides several shortcodes for displaying student information on the frontend:

### 🎓 Student Registration
**`[student_register]`** - Complete student registration form
- **Requirements**: Only available when "Automatically create student records" is enabled in settings
- **Features**: 
  - Full registration form with personal info, address, and account details
  - Client-side and server-side validation
  - Password strength validation
  - GDPR compliance with terms and privacy checkboxes
  - Automatic WordPress user creation with student role
  - Automatic student record creation
  - Rollback mechanism if registration fails
  - Auto-login after successful registration
- **Usage**: Place on any page where you want students to register
- **Display**: Shows "Registration Not Available" message when auto-creation is disabled

### 📊 Student Data Display
**`[student_data]`** - Display student information
- Shows current logged-in student's data
- Displays name and email from linked WordPress user (if available)
- Includes personal fields: birth name, mother's name
- **Usage**: `[student_data]` or `[student_data internal_code="ABC123"]`

**`[student_hours]`** - Practice hours summary
- Detailed table showing practice hours by semester
- Color-coded status indicators
- Total hours and absence tracking

**`[student_exams]`** - Exam results display
- Comprehensive exam history with scores
- Exam type categorization
- Pass/fail status indicators

**`[student_seminars]`** - Seminar attendance
- Seminar participation tracking
- Hours credited and attendance status

**`[student_tuition_fees]`** - Tuition fee information
- Fee structure and payment history
- Outstanding balance tracking
- Payment status indicators

**`[student_documents]`** - Document library access
- Year-level specific documents
- Download functionality with tracking
- File type icons and responsive layout

**`[student_shortcodes_menu]`** - Navigation menu
- Quick access to all student shortcodes
- Responsive grid layout with icons

## 📚 Documentation

For more information, see the website

## 🗄 Database Structure

The plugin creates optimized database tables:
- `wp_insp_students` - Student records with personal information
- `wp_insp_student_hours` - Practice hours tracking with course and absence data
- `wp_insp_student_exams` - Exam results with course, type, and scoring (subject optional)
- `wp_insp_student_seminars` - Seminar attendance with year level tracking (linked to global seminars)
- `wp_insp_student_tuition_fees` - Tuition fee management with course and year level
- `wp_insp_student_courses` - Course definitions and configuration
- `wp_insp_student_year_levels` - Year level definitions (1st Year, 2nd Year, etc.)
- `wp_insp_student_documents` - Document library with course and year level associations
- `wp_insp_student_schedules` - Schedule management system
- `wp_insp_student_audit` - Activity audit log with GDPR compliance
- `wp_insp_student_exam_types` - Configurable exam types
- `wp_insp_global_seminars` - Global seminar definitions with assignment types
- `wp_insp_global_seminar_students` - Manual student selections for global seminars
- `wp_insp_global_seminar_year_levels` - Year level assignments for global seminars

## 🔐 Security Features

- **Capability-based Access Control** - Granular permissions system
- **Nonce Verification** - CSRF protection on all forms
- **Data Sanitization** - Input validation and output escaping
- **Audit Logging** - Complete activity tracking
- **GDPR Compliance** - Data export and deletion tools

## 🎨 User Interface

- **Modern Design** - Clean, responsive interface using Tailwind CSS
- **Intuitive Navigation** - Easy-to-use admin menus and forms
- **Dashboard Widgets** - Quick access to key information
- **Mobile Friendly** - Works seamlessly on all devices

## 🔌 Integration Ready

### FluentCRM
- Contact profile sections
- Automation conditions
- Meta field syncing
- Activity notes

### WordPress
- Custom post types and fields
- User role integration
- Hook and filter system
- Translation support

### Third-party
- REST API for external integrations
- CSV import/export for data migration
- Webhook support for real-time updates


## 🛡 Privacy & Compliance

- **GDPR Ready** - Built-in data export and deletion
- **Audit Trail** - Complete activity logging
- **Data Retention** - Configurable cleanup policies
- **Anonymization** - Safe data removal tools

## 🔧 Technical Specifications

- **Architecture** - Object-oriented PHP with WordPress best practices
- **Database** - Optimized MySQL schema with proper indexing
- **Security** - Follows WordPress security guidelines
- **Performance** - Efficient queries with caching support
- **Extensibility** - Hook and filter system for customization

## 📝 Changelog

### Version 1.7.0 (Latest)
- ✅ **Global Seminars System** - Comprehensive seminar management with centralized administration
  - Create global seminars with assignment types (All Students, Year Levels, Manual Selection)
  - Manual student selection modal with real-time search and filtering
  - Dual-list interface (All Students / Selected Students) with synchronized checkboxes
  - Duplicate prevention: existing participants are disabled with "Already Participant" badge
  - Smart participant management with soft delete and restore capabilities
  - Edit mode preserves existing selections and shows current participants
  - Intelligent sync: only updates changed records (add new, remove unselected)
  - Year level-based automatic assignment with bidirectional sync
  - FluentForms integration for seminar registration via form submissions
  - Participant status tracking (participated/not participated) with bulk updates
  - Individual participant removal with confirmation dialogs
  - Audit trail preservation: deleted participants can be restored with full history
  - Real-time UI updates with comprehensive error handling
  - Database tables: insp_global_seminars, insp_global_seminar_students, insp_global_seminar_year_levels
  - Migration script (v2.6.0) for automatic database setup
- ✅ **UI/UX Improvements** - Enhanced modal interactions and visual feedback
  - Fixed tab switching with jQuery .show()/.hide() instead of Tailwind classes
  - Improved HTML rendering with proper escaping and string concatenation
  - Synchronized checkbox states across both student lists
  - Visual indicators for existing participants (green badge, disabled state, gray background)
  - Loading states and error messages for better user feedback
- ✅ **Student Selection Modal Fixes** - Resolved empty UI and rendering issues
  - Display name priority: full_name > last_name+first_name > email > internal_code
  - HTML escaping using DOM createElement for security
  - Comprehensive debug logging for troubleshooting
  - Fixed element visibility checks and DOM insertion
- ✅ **Backend Enhancements** - Improved data handling and sync logic
  - Backend returns participant_ids for duplicate prevention
  - get_seminar_students() now reads from runtime participants table
  - create_student_seminar_record() supports restore of soft-deleted records
  - sync_manual_student_selection() intelligently syncs only changed records
  - Proper handling of deleted_at NULL checks in all queries

### Version 1.6.1
- ✅ **Exam System Refactored** - Removed duplicate subject field, course is now required
  - Subject field changed to NULL (optional) in database schema
  - Course field changed to NOT NULL (required) with validation
  - Updated unique key from subject to course-based uniqueness
  - CSV importer updated to prioritize course over subject
  - Admin interface simplified by removing subject input field
  - Migration script (v2.4.0) for automatic database updates
- ✅ **Tuition Fees Enhanced** - Added year level support for better organization
  - year_level_id field added to tuition_fees table (optional, NULL allowed)
  - Year Level dropdown in tuition fee form (from global year_levels table)
  - Year Level column in admin table with blue badge styling
  - Year Level display in frontend shortcode [student_tuition_fees]
  - Migration script (v2.5.0) for automatic database updates
- ✅ **Shortcode Improvements** - Enhanced visual consistency
  - [student_hours] course headers now inherit header_color parameter
  - [student_tuition_fees] displays year level information with badges
  - Improved JOIN queries for better performance
- ✅ **Audit Logger Fixed** - Resolved student_id NULL issues
  - Added support for both singular and plural entity types (exam/exams, seminar/seminars)
  - Enhanced error handling with try-catch blocks and MySQL error logging
  - Improved get_student_id_for_entity with all entity type support

### Version 1.6.0
- ✅ **Student Registration Shortcode** - Complete `[student_register]` shortcode implementation
  - Full registration form with personal info, address, account details
  - Client-side and server-side validation with password strength requirements
  - GDPR compliance with terms and privacy checkboxes
  - Automatic WordPress user creation with student role assignment
  - Automatic student record creation with rollback mechanism
  - Auto-login functionality after successful registration
  - Conditional availability based on auto-creation settings
- ✅ **Automatic Email Linking** - Smart linking of existing student records to new WordPress users
  - Automatic detection of matching email addresses during user registration
  - Links existing student records (with no user_id) to new WordPress users
  - Updates student records with WordPress user data (names, etc.)
  - Complete audit logging for all linking events
  - Prevents duplicate records and maintains data integrity
- ✅ **Enhanced Database Schema** - Extended student table with additional personal fields
  - Added birth_name, mother_name, first_name, last_name fields
  - Added email, phone, birth_date, address, city, postal_code, country fields
  - Updated database version to 1.7.0 for automatic migration
- ✅ **Improved Admin Interface** - Enhanced student form with new personal information fields
- ✅ **Internationalization** - All new strings are translation-ready with proper text domains

### Version 1.3.0
- ✅ **Tuition Fee Management** - Complete CRUD functionality for tracking course fees and payments
- ✅ **Enhanced Student View** - New Tuition Fees tab with sortable columns and modal forms
- ✅ **Advanced Validation** - Comprehensive form validation with automatic due amount calculation
- ✅ **Security Enhancements** - Nonce verification and capability checks for all tuition fee operations
- ✅ **Audit Integration** - Full audit logging for tuition fee activities
- ✅ **Database Migration** - Automatic table creation and cleanup on install/uninstall
- ✅ **FluentCRM Internal Code Sync** - Automatic synchronization of internal_code field with FluentCRM custom fields

### Version 1.2.0
- ✅ Complete database table prefix refactoring (`insp_` prefix)
- ✅ Enhanced FluentCRM integration with profile sections
- ✅ Improved column naming (practice_minutes, absence_days)
- ✅ Added student_id field to audit logs for better querying
- ✅ Fixed all PHP parse errors and security issues
- ✅ Comprehensive documentation and setup guides

### Version 1.1.0
- ✅ FluentCRM integration with contact syncing
- ✅ REST API implementation
- ✅ CSV import/export functionality
- ✅ Audit logging and GDPR compliance

### Version 1.0.0
- ✅ Initial release with core student management features
- ✅ Hours, exams, and seminars tracking
- ✅ Role-based permissions system

## 🤝 Support

For support, documentation, or feature requests:
 - Contact the development team

## 📄 License

This plugin is licensed under the GPL v2 or later.

---

**Made with ❤️ for educational institutions worldwide**
