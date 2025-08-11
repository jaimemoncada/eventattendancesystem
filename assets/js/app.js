// Application JavaScript
$(document).ready(function() {
    // Auto-hide alerts after 5 seconds
    $('.alert').delay(5000).fadeOut('slow');
    
    // RFID input auto-focus and submission
    $('#rfid_input').focus();
    
    // Auto-submit form when RFID is scanned (assuming 10+ characters)
    $('#rfid_input').on('input', function() {
        const value = $(this).val();
        if (value.length >= 10) {
            setTimeout(() => {
                $('#checkin_form').submit();
            }, 500);
        }
    });
    
    // File upload drag and drop
    $('.upload-area').on('dragover', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).addClass('dragover');
    });
    
    $('.upload-area').on('dragleave', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('dragover');
    });
    
    $('.upload-area').on('drop', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('dragover');
        
        const files = e.originalEvent.dataTransfer.files;
        if (files.length > 0) {
            $('#file_input')[0].files = files;
            $(this).find('.upload-text').text(files[0].name);
        }
    });
    
    // Table row highlighting
    $('.table tbody tr').hover(
        function() {
            $(this).addClass('table-hover');
        },
        function() {
            $(this).removeClass('table-hover');
        }
    );
    
    // Confirmation dialogs for delete actions
    $('.btn-delete').click(function(e) {
        if (!confirm('Are you sure you want to delete this item?')) {
            e.preventDefault();
        }
    });
    
    // Form validation
    $('form').submit(function() {
        $(this).find('button[type="submit"]').prop('disabled', true).html(
            '<span class="spinner-border spinner-border-sm" role="status"></span> Processing...'
        );
    });
});

// Confetti effect for successful check-in
function triggerConfetti() {
    // Ensure confetti canvas has the highest z-index
    setTimeout(() => {
        const confettiCanvas = document.querySelector('canvas[style*="position: fixed"]');
        if (confettiCanvas) {
            confettiCanvas.style.zIndex = '999999';
            confettiCanvas.style.pointerEvents = 'none';
        }
    }, 50);
    
    confetti({
        particleCount: 100,
        spread: 70,
        origin: { y: 0.6 }
    });
    
    // Additional burst after delay
    setTimeout(() => {
        confetti({
            particleCount: 50,
            angle: 60,
            spread: 55,
            origin: { x: 0 }
        });
        confetti({
            particleCount: 50,
            angle: 120,
            spread: 55,
            origin: { x: 1 }
        });
    }, 200);
}

// Real-time clock for check-in page
function updateClock() {
    const now = new Date();
    const timeString = now.toLocaleTimeString();
    const dateString = now.toLocaleDateString();
    
    $('#current-time').text(timeString);
    $('#current-date').text(dateString);
    
    // Update alternative display if present
    $('#current-time-alt').text(timeString);
    $('#current-date-alt').text(dateString);
    
    // Update minimal display if present
    $('#current-time-minimal').text(timeString);
    $('#current-date-minimal').text(dateString);
}

// Update clock every second
setInterval(updateClock, 1000);
updateClock(); // Initial call

// RFID Scanner simulation (for testing)
function simulateRFIDScan(rfidTag) {
    $('#rfid_input').val(rfidTag);
    $('#checkin_form').submit();
}

// Export functions
function exportToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    let csv = '';
    
    // Get headers
    const headers = table.querySelectorAll('thead th');
    const headerRow = Array.from(headers).map(header => 
        '"' + header.textContent.trim() + '"'
    ).join(',');
    csv += headerRow + '\n';
    
    // Get data rows
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        const rowData = Array.from(cells).map(cell => 
            '"' + cell.textContent.trim() + '"'
        ).join(',');
        csv += rowData + '\n';
    });
    
    // Download CSV
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.setAttribute('hidden', '');
    a.setAttribute('href', url);
    a.setAttribute('download', filename);
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

// DataTable initialization (if library is loaded)
if (typeof $.fn.DataTable !== 'undefined') {
    $('.data-table').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[0, 'desc']],
        language: {
            search: "Search records:",
            lengthMenu: "Show _MENU_ entries per page",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            paginate: {
                first: "First",
                last: "Last",
                next: "Next",
                previous: "Previous"
            }
        }
    });
}
