/**
 * ============================================================
 * Fashion DSMS — Global JavaScript
 * ============================================================
 * Handles sidebar toggle, dropzone, polling, and UI interactions.
 * ============================================================
 */

$(document).ready(function () {

    /* ── Sidebar Toggle (mobile) ─────────────────────────── */
    $('#sidebarToggle').on('click', function () {
        $('#sidebar').toggleClass('show');
        $('#sidebarOverlay').toggleClass('show');
    });

    $('#sidebarOverlay').on('click', function () {
        $('#sidebar').removeClass('show');
        $('#sidebarOverlay').removeClass('show');
    });

    /* ── Close sidebar on nav link click (mobile) ────────── */
    $('.sidebar-nav .nav-link').on('click', function () {
        if ($(window).width() < 992) {
            $('#sidebar').removeClass('show');
            $('#sidebarOverlay').removeClass('show');
        }
    });

    /* ── Dropzone File Upload ────────────────────────────── */
    $('.dropzone').each(function () {
        var $dropzone = $(this);
        var $input = $dropzone.find('input[type="file"]');
        var $preview = $dropzone.parent().find('.file-preview').first();

        /* Click to open file dialog */
        $dropzone.on('click', function (e) {
            if (e.target.tagName !== 'INPUT') {
                $input.trigger('click');
            }
        });

        /* Drag events */
        $dropzone.on('dragover dragenter', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('dragover');
        });

        $dropzone.on('dragleave drop', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('dragover');
        });

        /* Handle drop */
        $dropzone.on('drop', function (e) {
            var files = e.originalEvent.dataTransfer.files;
            if (files.length > 0) {
                $input[0].files = files;
                $input.trigger('change');
            }
        });

        /* File selected — show preview */
        $input.on('change', function () {
            var file = this.files[0];
            if (!file) return;

            /* Validate file type */
            var validTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
            if (validTypes.indexOf(file.type) === -1) {
                alert('Please upload a valid image file (JPG, PNG, or WebP).');
                this.value = '';
                return;
            }

            /* Validate file size (max 10MB) */
            if (file.size > 10 * 1024 * 1024) {
                alert('File size must be under 10MB.');
                this.value = '';
                return;
            }

            /* Show preview */
            if ($preview.length) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    $preview.html(
                        '<div class="d-flex align-items-center gap-3 mt-3">' +
                        '<img src="' + e.target.result + '" class="img-preview-thumb" alt="Preview">' +
                        '<div>' +
                        '<div class="fw-600 fs-sm">' + file.name + '</div>' +
                        '<div class="fs-xs text-muted">' + formatFileSize(file.size) + '</div>' +
                        '</div>' +
                        '<button type="button" class="btn btn-sm btn-outline-danger ms-auto remove-file"><i class="fa-solid fa-xmark"></i></button>' +
                        '</div>'
                    );
                };
                reader.readAsDataURL(file);
            }

            /* Update dropzone text */
            $dropzone.find('p').first().text(file.name);
        });

        /* Remove file */
        $preview.on('click', '.remove-file', function () {
            $input.val('');
            $preview.html('');
            $dropzone.find('p').first().text('Drag & drop an image here, or click to browse');
        });
    });

    /* ── Task Polling ────────────────────────────────────── */
    /* Used on sample_view.php to poll for render completion */
    if ($('[data-poll-task]').length) {
        var $pollEl = $('[data-poll-task]');
        var taskId = $pollEl.data('poll-task');
        var versionId = $pollEl.data('version-id');
        var pollInterval = 3000; // 3 seconds

        function pollTask() {
            $.ajax({
                url: 'sample_api.php',
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'check_task',
                    task_id: taskId,
                    version_id: versionId
                },
                success: function (res) {
                    if (res.status === 'success') {
                        /* Render complete — reload page to show result */
                        location.reload();
                    } else if (res.status === 'error') {
                        $pollEl.html(
                            '<div class="text-center py-4">' +
                            '<i class="fa-solid fa-circle-exclamation text-danger fa-2x mb-2"></i>' +
                            '<p class="text-muted fs-sm">Render failed. Please try again.</p>' +
                            '</div>'
                        );
                    } else {
                        /* Still processing — poll again */
                        setTimeout(pollTask, pollInterval);
                    }
                },
                error: function () {
                    setTimeout(pollTask, pollInterval);
                }
            });
        }

        /* Start polling */
        pollTask();
    }

    /* ── Annotation Pins (sample_view.php) ───────────────── */
    /* Click on render image to add annotation */
    $(document).on('click', '.render-viewer img', function (e) {
        var $viewer = $(this).closest('.render-viewer');
        var offset = $viewer.offset();
        var x = ((e.pageX - offset.left) / $viewer.width()) * 100;
        var y = ((e.pageY - offset.top) / $viewer.height()) * 100;

        /* Set hidden fields */
        $('#annotation_pin_x').val(x.toFixed(2));
        $('#annotation_pin_y').val(y.toFixed(2));

        /* Remove temp pin */
        $viewer.find('.annotation-pin.temp').remove();

        /* Add temp pin */
        $viewer.append(
            '<div class="annotation-pin temp" style="left:' + x + '%;top:' + y + '%;">' +
            '<i class="fa-solid fa-plus" style="font-size:0.6rem;"></i>' +
            '</div>'
        );

        /* Focus comment field */
        $('#annotation_content').focus();
    });

    /* ── Confirm Dialogs ─────────────────────────────────── */
    $(document).on('click', '[data-confirm]', function (e) {
        var message = $(this).data('confirm') || 'Are you sure?';
        if (!confirm(message)) {
            e.preventDefault();
        }
    });

    /* ── Auto-dismiss alerts after 5s ────────────────────── */
    setTimeout(function () {
        $('.alert-dismissible').alert('close');
    }, 5000);

});

/* ── Utility: Format file size ───────────────────────────── */
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    var k = 1024;
    var sizes = ['Bytes', 'KB', 'MB', 'GB'];
    var i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}
