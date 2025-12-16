/* Student Manager Admin JavaScript */

jQuery(document).ready(function($) {
    
    // Delete student functionality
    $('.delete-student').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm(studentManager.strings.confirmDelete)) {
            return;
        }
        
        var studentId = $(this).data('student-id');
        var row = $(this).closest('tr');
        
        $.post(studentManager.ajaxUrl, {
            action: 'delete_student',
            student_id: studentId,
            nonce: studentManager.nonce
        }, function(response) {
            if (response.success) {
                row.fadeOut(function() {
                    row.remove();
                });
            } else {
                alert(response.data || studentManager.strings.errorOccurred);
            }
        });
    });
    
    // CSV Import functionality
    if ($('#csv-import-form').length) {
        initCSVImport();
    }
    
    // Reports functionality
    if ($('.report-filters').length) {
        initReports();
    }
});

function initCSVImport() {
    var $ = jQuery;
    
    // Show relevant fields when import type is selected
    $('#import-type').on('change', function() {
        var importType = $(this).val();
        
        // Hide all optional rows first
        $('#year-level-row, #course-row, #csv-file-row').removeClass('hidden').hide();
        
        if (importType) {
            // Show year level for all import types
            $('#year-level-row').removeClass('hidden').show();
            
            // Show course selection for hours and exams import
            if (importType === 'hours' || importType === 'exams') {
                $('#course-row').removeClass('hidden').show();
            }
            
            // Always show file input when type is selected
            $('#csv-file-row').removeClass('hidden').show();
        } else {
            $('#csv-file').val('');
        }
    });
    
    // Auto-trigger modal when file is selected for students import
    $('#csv-file').on('change', function() {
        var file = this.files[0];
        var importType = $('#import-type').val();
        
        if (file && (importType === 'students' || importType === 'hours' || importType === 'exams' || importType === 'seminars')) {
            // For student, hours, exams and seminars imports, show preview and column mapping
            previewAndShowModal();
        } else if (file && importType !== 'students' && importType !== 'hours' && importType !== 'exams' && importType !== 'seminars') {
            // For other imports, just proceed with import
            performDirectImport();
        }
    });
    
    function previewAndShowModal() {
        var formData = new FormData();
        formData.append('action', 'preview_csv_import');
        formData.append('nonce', studentManager.nonce);
        formData.append('csv_file', $('#csv-file')[0].files[0]);
        formData.append('import_type', $('#import-type').val());
        
        $.ajax({
            url: studentManager.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    // Debug: log the response
                    console.log('Preview response:', response);
                    
                    const importType = $('#import-type').val();
                    
                    // Show column mapping modal for students, hours, exams and seminars imports
                    if ((importType === 'students' || importType === 'hours' || importType === 'exams' || importType === 'seminars') && 
                        response.data.headers && response.data.headers.length > 0) {
                        showColumnMappingModal(response.data.headers);
                    } else if (importType === 'hours' || importType === 'exams' || importType === 'seminars') {
                        // If no headers returned for hours/exams/seminars, show error
                        alert('No headers found in CSV for column mapping. Please check your CSV file.');
                    }
                } else {
                    alert(response.data || studentManager.strings.previewFailed);
                }
            },
            error: function() {
                alert(studentManager.strings.previewFailed);
            }
        });
    }
    
    function performDirectImport() {
        var formData = new FormData();
        formData.append('action', 'student_manager_import_csv');
        formData.append('nonce', studentManager.nonce);
        formData.append('import_type', $('#import-type').val());
        formData.append('csv_file', $('#csv-file')[0].files[0]);
        
        // Show progress
        $('#import-progress').show();
        $('.import-progress-bar').css('width', '0%');
        
        $.ajax({
            url: studentManager.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener("progress", function(evt) {
                    if (evt.lengthComputable) {
                        var percentComplete = evt.loaded / evt.total;
                        percentComplete = parseInt(percentComplete * 100);
                        $('.import-progress-bar').css('width', percentComplete + '%');
                    }
                }, false);
                return xhr;
            },
            success: function(response) {
                $('.import-progress-bar').css('width', '100%');
                
                if (response.success) {
                    $('#import-results').html('<div class="notice notice-success"><p>' + response.data + '</p></div>');
                    // Reset form
                    $('#csv-import-form')[0].reset();
                    $('#csv-file-row').hide();
                } else {
                    $('#import-results').html('<div class="notice notice-error"><p>' + (response.data || studentManager.strings.importFailed) + '</p></div>');
                }
                
                setTimeout(function() {
                    $('#import-progress').hide();
                }, 1000);
            },
            error: function() {
                $('.import-progress-bar').css('width', '100%');
                $('#import-results').html('<div class="notice notice-error"><p>' + studentManager.strings.importFailed + '</p></div>');
                
                setTimeout(function() {
                    $('#import-progress').hide();
                }, 1000);
            }
        });
    }
}

function showColumnMappingModal(headers) {
    var $ = jQuery;
    console.log('showColumnMappingModal called with headers:', headers);
    
    const modal = $('#column-mapping-modal');
    const container = $('#mapping-fields-container');
    
    console.log('Modal element found:', modal.length > 0);
    console.log('Container element found:', container.length > 0);
    
    container.empty();
    
    // Get current import type
    const importType = $('#import-type').val();
    
    // Available database fields for mapping based on import type
    let availableFields = {
        '': '-- Skip Column --'
    };
    
    if (importType === 'students') {
        availableFields = {
            ...availableFields,
            'email': 'Email',
            'internal_code': 'Internal Code',
            'first_name': 'First Name',
            'last_name': 'Last Name',
            'full_name': 'Full Name',
            'birth_name': 'Birth Name',
            'mother_name': 'Mother Name',
            'phone': 'Phone',
            'birth_date': 'Birth Date',
            'birth_place': 'Birth Place',
            'address': 'Address',
            'city': 'City',
            'postal_code': 'Postal Code',
            'country': 'Country',
            'status': 'Status',
            'year_level_code': 'Year Level Code'
        };
    } else if (importType === 'hours') {
        availableFields = {
            ...availableFields,
            'email': 'Email',
            'name': 'Name',
            'date': 'Date',
            'semester': 'Semester',
            'practice_minutes': 'Practice Minutes',
            'absence_days': 'Absence Days',
            'note': 'Note'
        };
    } else if (importType === 'exams') {
        availableFields = {
            ...availableFields,
            'name': 'Name',
            'email': 'Email',
            'subject': 'Subject',
            'date': 'Date',
            'exam_type': 'Exam Type',
            'score': 'Score',
            'percentage': 'Percentage',
            'result': 'Result',
            'certificate': 'Certificate',
            'note': 'Note'
        };
    } else if (importType === 'seminars') {
        availableFields = {
            ...availableFields,
            'email': 'Email',
            'date': 'Date',
            'seminar_name': 'Seminar Name',
            'year_level_id': 'Year Level ID',
            'hours': 'Hours',
            'certificate': 'Certificate',
            'participated': 'Participated',
            'note': 'Note'
        };
    }
    
    // Auto-detect common mappings
    const autoMappings = autoDetectMappings(headers);
    
    // Hungarian CSV column mappings
    let hungarianMappings = {
        // Common fields
        'Email': 'email',
        'E-mail': 'email',
        'E-mail cím': 'email',
        'Név': 'name',
        'Neve': 'name',
        'Dátum': 'date',
        'Dátum': 'date'
    };
    
    if (importType === 'students') {
        hungarianMappings = {
            ...hungarianMappings,
            'Teljes név': 'full_name',
            'Születési hely': 'birth_place',
            'Születési idő': 'birth_date',
            'Születési dátum': 'birth_date',
            'Telefonszám': 'phone',
            'Telefon': 'phone',
            'Irányítószám': 'postal_code',
            'Település': 'city',
            'Város': 'city',
            'Utca / házszám': 'address',
            'Cím': 'address',
            'Utca': 'address',
            'Oktatási azonosító': 'internal_code'
        };
    } else if (importType === 'hours') {
        hungarianMappings = {
            ...hungarianMappings,
            'Félév': 'semester',
            'Szemeszter': 'semester',
            'Gyakorlat perc': 'practice_minutes',
            'Gyakorlati percek': 'practice_minutes',
            'Hiányzás nap': 'absence_days',
            'Hiányzási napok': 'absence_days',
            'Megjegyzés': 'note',
            'Jegyzet': 'note'
        };
    } else if (importType === 'exams') {
        hungarianMappings = {
            ...hungarianMappings,
            'Tantárgy': 'subject',
            'Tárgy': 'subject',
            'Vizsga típus': 'exam_type',
            'Vizsgatípus': 'exam_type',
            'Pontszám': 'score',
            'Pont': 'score',
            'Százalék': 'percentage',
            'Eredmény': 'result',
            'Bizonyítvány': 'certificate',
            'Megjegyzés': 'note',
            'Jegyzet': 'note'
        };
    }
    
    // Create mapping grid
    const grid = $('<div class="mapping-grid"></div>');
    
    headers.forEach(function(header, index) {
        const row = $('<div class="mapping-row"></div>');
        
        const label = $('<div class="csv-column-label"></div>').text(header);
        const select = $('<select class="mapping-select" data-csv-column="' + header + '"></select>');
        
        // Add options
        Object.keys(availableFields).forEach(function(key) {
            const option = $('<option></option>').val(key).text(availableFields[key]);
            // Check Hungarian mappings first, then auto-mappings
            if (hungarianMappings[header] === key || autoMappings[header] === key) {
                option.prop('selected', true);
            }
            select.append(option);
        });
        
        row.append(label).append(select);
        grid.append(row);
    });
    
    container.append(grid);
    console.log('About to show modal...');
    modal.show();
    console.log('Modal show() called');
}

function autoDetectMappings(headers) {
    const mappings = {};
    headers.forEach(function(header) {
        mappings[header] = autoDetectField(header);
    });
    return mappings;
}

function autoDetectField(csvHeader) {
    var $ = jQuery;
    var header = csvHeader.toLowerCase().trim();
    
    // Get current import type
    const importType = $('#import-type').val();
    
    // Common field mappings
    var mappings = {
        'email': 'email',
        'e-mail': 'email'
    };
    
    if (importType === 'students') {
        mappings = {
            ...mappings,
            'internal_code': 'internal_code',
            'kód': 'internal_code',
            'kod': 'internal_code',
            'first_name': 'first_name',
            'firstname': 'first_name',
            'keresztnév': 'first_name',
            'keresztnev': 'first_name',
            'last_name': 'last_name',
            'lastname': 'last_name',
            'vezetéknév': 'last_name',
            'vezeteknev': 'last_name',
            'full_name': 'full_name',
            'fullname': 'full_name',
            'name': 'full_name',
            'név': 'full_name',
            'nev': 'full_name',
            'birth_name': 'birth_name',
            'születési_név': 'birth_name',
            'szuletesi_nev': 'birth_name',
            'mother_name': 'mother_name',
            'anyja_neve': 'mother_name',
            'phone': 'phone',
            'telefon': 'phone',
            'birth_date': 'birth_date',
            'születési_dátum': 'birth_date',
            'szuletesi_datum': 'birth_date',
            'birth_place': 'birth_place',
            'születési_hely': 'birth_place',
            'szuletesi_hely': 'birth_place',
            'address': 'address',
            'cím': 'address',
            'cim': 'address',
            'city': 'city',
            'város': 'city',
            'varos': 'city',
            'postal_code': 'postal_code',
            'irányítószám': 'postal_code',
            'iranyitoszam': 'postal_code',
            'country': 'country',
            'ország': 'country',
            'orszag': 'country',
            'status': 'status',
            'állapot': 'status',
            'allapot': 'status',
            'year_level_code': 'year_level_code',
            'évfolyam': 'year_level_code',
            'evfolyam': 'year_level_code'
        };
    } else if (importType === 'hours') {
        mappings = {
            ...mappings,
            'name': 'name',
            'név': 'name',
            'nev': 'name',
            'date': 'date',
            'dátum': 'date',
            'datum': 'date',
            'semester': 'semester',
            'félév': 'semester',
            'felev': 'semester',
            'szemeszter': 'semester',
            'practice_minutes': 'practice_minutes',
            'gyakorlat_perc': 'practice_minutes',
            'gyakorlat perc': 'practice_minutes',
            'gyakorlati_percek': 'practice_minutes',
            'minutes': 'practice_minutes',
            'perc': 'practice_minutes',
            'absence_days': 'absence_days',
            'hiányzás_nap': 'absence_days',
            'hiányzás nap': 'absence_days',
            'hiányzási_napok': 'absence_days',
            'hianyzo_napok': 'absence_days',
            'note': 'note',
            'megjegyzés': 'note',
            'megjegyzes': 'note',
            'jegyzet': 'note'
        };
    } else if (importType === 'exams') {
        mappings = {
            ...mappings,
            'name': 'name',
            'név': 'name',
            'nev': 'name',
            'date': 'date',
            'dátum': 'date',
            'datum': 'date',
            'subject': 'subject',
            'tantárgy': 'subject',
            'tantargy': 'subject',
            'tárgy': 'subject',
            'targy': 'subject',
            'exam_type': 'exam_type',
            'vizsga_típus': 'exam_type',
            'vizsga tipus': 'exam_type',
            'vizsgatípus': 'exam_type',
            'vizsgattipus': 'exam_type',
            'score': 'score',
            'pontszám': 'score',
            'pontszam': 'score',
            'pont': 'score',
            'percentage': 'percentage',
            'százalék': 'percentage',
            'szazalek': 'percentage',
            'result': 'result',
            'eredmény': 'result',
            'eredmeny': 'result',
            'certificate': 'certificate',
            'bizonyítvány': 'certificate',
            'bizonytivany': 'certificate',
            'note': 'note',
            'megjegyzés': 'note',
            'megjegyzes': 'note',
            'jegyzet': 'note'
        };
    } else if (importType === 'seminars') {
        mappings = {
            ...mappings,
            'date': 'date',
            'dátum': 'date',
            'datum': 'date',
            'seminar_name': 'seminar_name',
            'szeminárium_név': 'seminar_name',
            'szeminárium név': 'seminar_name',
            'seminar': 'seminar_name',
            'szeminárium': 'seminar_name',
            'year_level_id': 'year_level_id',
            'évfolyam_id': 'year_level_id',
            'evfolyam_id': 'year_level_id',
            'year level id': 'year_level_id',
            'hours': 'hours',
            'órák': 'hours',
            'orak': 'hours',
            'óra': 'hours',
            'ora': 'hours',
            'certificate': 'certificate',
            'bizonyítvány': 'certificate',
            'bizonytivany': 'certificate',
            'participated': 'participated',
            'részvett': 'participated',
            'reszvett': 'participated',
            'részvétel': 'participated',
            'reszvetel': 'participated',
            'note': 'note',
            'megjegyzés': 'note',
            'megjegyzes': 'note',
            'jegyzet': 'note'
        };
    }
    
    return mappings[header] || '';
}

function getColumnMapping() {
    var $ = jQuery;
    const mapping = {};
    $('.mapping-select').each(function() {
        const csvColumn = $(this).data('csv-column');
        const dbField = $(this).val();
        if (dbField) {
            mapping[csvColumn] = dbField;
        }
    });
    return mapping;
}

jQuery(document).ready(function($) {
    $(document).on('click', '#close-mapping-modal, #cancel-mapping', function() {
        $('#column-mapping-modal').hide();
    });

    $(document).on('click', '#confirm-mapping', function() {
        const mapping = getColumnMapping();
        $('#column-mapping-modal').hide();
        
        // Proceed with import using the mapping
        performImportWithMapping(mapping);
    });
    
    // Define performImportWithMapping function within jQuery scope
    window.performImportWithMapping = function(columnMapping) {
        var formData = new FormData();
        formData.append('action', 'student_manager_import_csv');
        formData.append('nonce', studentManager.nonce);
        formData.append('import_type', $('#import-type').val());
        formData.append('csv_file', $('#csv-file')[0].files[0]);
        formData.append('column_mapping', JSON.stringify(columnMapping));
        
        // Add global selections
        var globalYearLevel = $('#global-year-level').val();
        var globalCourse = $('#global-course').val();
        if (globalYearLevel) {
            formData.append('global_year_level_id', globalYearLevel);
        }
        if (globalCourse) {
            formData.append('global_course_id', globalCourse);
        }
        
        // Show progress
        $('#import-progress').show();
        $('.import-progress-bar').css('width', '0%');
        
        $.ajax({
            url: studentManager.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener("progress", function(evt) {
                    if (evt.lengthComputable) {
                        var percentComplete = evt.loaded / evt.total;
                        percentComplete = parseInt(percentComplete * 100);
                        $('.import-progress-bar').css('width', percentComplete + '%');
                    }
                }, false);
                return xhr;
            },
            success: function(response) {
                $('.import-progress-bar').css('width', '100%');
                
                if (response.success) {
                    $('#import-results').html('<div class="notice notice-success"><p>' + response.data + '</p></div>');
                    // Reset form
                    $('#csv-import-form')[0].reset();
                    $('#csv-file-row').hide();
                } else {
                    $('#import-results').html('<div class="notice notice-error"><p>' + (response.data || studentManager.strings.importFailed) + '</p></div>');
                }
                
                setTimeout(function() {
                    $('#import-progress').hide();
                }, 1000);
            },
            error: function() {
                $('.import-progress-bar').css('width', '100%');
                $('#import-results').html('<div class="notice notice-error"><p>' + studentManager.strings.importFailed + '</p></div>');
                
                setTimeout(function() {
                    $('#import-progress').hide();
                }, 1000);
            }
        });
    };

    $(document).on('click', '.modal-overlay', function() {
        $('#column-mapping-modal').hide();
    });
});

function initReports() {
    var $ = jQuery;
    
    $('#generate-report').on('click', function(e) {
        e.preventDefault();
        
        var formData = $('#report-form').serialize();
        formData += '&action=generate_report&nonce=' + studentManager.nonce;
        
        $('#report-results').html('<p>Generating report...</p>');
        
        $.post(studentManager.ajaxUrl, formData, function(response) {
            if (response.success) {
                $('#report-results').html(response.data.html);
            } else {
                $('#report-results').html('<p>Error generating report: ' + (response.data || 'Unknown error') + '</p>');
            }
        });
    });
    
    // Date picker initialization
    $('.datepicker').datepicker({
        dateFormat: 'yy-mm-dd',
        changeMonth: true,
        changeYear: true
    });
}
