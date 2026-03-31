/* global jQuery, PAI */
(function ($) {
    'use strict';

    /* ── Tabs ── */
    $('.pai-tab').on('click', function (e) {
        e.preventDefault();
        var tab = $(this).data('tab');
        $('.pai-tab').removeClass('active');
        $(this).addClass('active');
        $('.pai-tab-content').removeClass('active');
        $('#' + tab).addClass('active');
    });

    /* ── Dropzone ── */
    var $dropzone = $('#pai-dropzone');
    var $fileInput = $('#pai-file-input');

    $dropzone.on('click', function (e) {
        if (e.target === $fileInput[0]) return;
        $fileInput[0].click();
    });
    $fileInput.on('click', function (e) { e.stopPropagation(); });
    $dropzone
        .on('dragover dragenter', function (e) { e.preventDefault(); $(this).addClass('dragover'); })
        .on('dragleave drop', function (e) { e.preventDefault(); $(this).removeClass('dragover'); });

    $dropzone.on('drop', function (e) {
        var files = e.originalEvent.dataTransfer.files;
        if (files.length) uploadFile(files[0]);
    });

    $fileInput.on('change', function () {
        if (this.files.length) uploadFile(this.files[0]);
    });

    /* ── Upload Excel ── */
    function uploadFile(file) {
        var formData = new FormData();
        formData.append('action', 'pai_upload_excel');
        formData.append('nonce', PAI.nonce);
        formData.append('file', file);

        var $progress = $('#pai-upload-progress');
        $progress.show();
        setProgress($progress, 0, PAI.strings.uploading);

        $.ajax({
            url: PAI.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function () {
                var xhr = new XMLHttpRequest();
                xhr.upload.addEventListener('progress', function (e) {
                    if (e.lengthComputable) {
                        setProgress($progress, Math.round((e.loaded / e.total) * 80), PAI.strings.uploading);
                    }
                });
                return xhr;
            },
            success: function (res) {
                if (!res.success) {
                    setProgress($progress, 0, res.data || PAI.strings.error);
                    return;
                }
                setProgress($progress, 100, PAI.strings.parsing);
                setTimeout(function () { $progress.hide(); showPreview(res.data); }, 500);
            },
            error: function () {
                setProgress($progress, 0, PAI.strings.error);
            }
        });
    }

    /* ── Preview ── */
    function showPreview(data) {
        var $preview = $('#pai-preview');
        var $thead = $preview.find('thead tr').empty();
        var $tbody = $preview.find('tbody').empty();

        var visibleHeaders = data.headers.filter(function (h) { return h !== ''; });
        visibleHeaders.forEach(function (h) {
            $thead.append('<th>' + escHtml(h) + '</th>');
        });

        data.rows.forEach(function (row) {
            var tr = '<tr>';
            visibleHeaders.forEach(function (h) {
                tr += '<td>' + escHtml(row[h] || '') + '</td>';
            });
            tr += '</tr>';
            $tbody.append(tr);
        });

        $('#pai-total-count').text(data.total + ' منتج');
        $preview.show();
        $dropzone.closest('.pai-card').hide();
    }

    /* ── Import + Generate ── */
    var productIds = [];
    var currentGenIndex = 0;

    $('#pai-import-btn').on('click', function () {
        if (!confirm(PAI.strings.confirm)) return;

        var $btn = $(this).prop('disabled', true);
        $('#pai-preview').hide();
        var $gen = $('#pai-generation').show();

        // Step 1: Import
        $.post(PAI.ajax_url, {
            action: 'pai_import_products',
            nonce: PAI.nonce
        }, function (res) {
            if (!res.success) {
                appendLog(res.data || PAI.strings.error, 'error');
                $btn.prop('disabled', false);
                return;
            }
            appendLog('تم استيراد ' + res.data.imported + ' منتج', 'success');
            productIds = res.data.ids;
            currentGenIndex = 0;

            if (productIds.length > 0) {
                generateNext();
            } else {
                showDone(0);
            }
        });
    });

    function generateNext() {
        if (currentGenIndex >= productIds.length) {
            showDone(productIds.length);
            return;
        }

        var pct = Math.round(((currentGenIndex) / productIds.length) * 100);
        $('#pai-gen-fill').css('width', pct + '%');
        $('#pai-gen-status').text('جاري توليد صور المنتج ' + (currentGenIndex + 1) + ' من ' + productIds.length + '...');

        $.post(PAI.ajax_url, {
            action: 'pai_generate_images',
            nonce: PAI.nonce,
            product_id: productIds[currentGenIndex]
        }, function (res) {
            if (res.success) {
                appendLog('✓ ' + res.data.title + ' — ' + res.data.images + ' صور', 'success');
            } else {
                appendLog('✗ منتج #' + productIds[currentGenIndex] + ': ' + (res.data || ''), 'error');
            }
            currentGenIndex++;
            generateNext();
        }).fail(function () {
            appendLog('✗ خطأ في الشبكة — منتج #' + productIds[currentGenIndex], 'error');
            currentGenIndex++;
            generateNext();
        });
    }

    function showDone(count) {
        $('#pai-gen-fill').css('width', '100%');
        $('#pai-gen-status').text(PAI.strings.done);
        setTimeout(function () {
            $('#pai-generation').hide();
            $('#pai-done').show();
            $('#pai-done-msg').text('تم استيراد ' + count + ' منتج وتوليد صورهم بنجاح!');
        }, 600);
    }

    /* ── Cancel ── */
    $('#pai-cancel-btn').on('click', function () {
        $('#pai-preview').hide();
        $dropzone.closest('.pai-card').show();
    });

    /* ── Copy Shortcode ── */
    $(document).on('click', '.pai-copy-btn', function () {
        var text = $(this).data('copy');
        navigator.clipboard.writeText(text).then(function () {
            alert('تم النسخ!');
        });
    });

    /* ── Regenerate single product ── */
    $(document).on('click', '.pai-regen-btn', function () {
        var $btn = $(this).prop('disabled', true).text('جاري...');
        var id = $btn.data('id');
        $.post(PAI.ajax_url, {
            action: 'pai_generate_images',
            nonce: PAI.nonce,
            product_id: id
        }, function (res) {
            if (res.success) {
                $btn.text('تم ✓').addClass('button-primary');
            } else {
                $btn.text('فشل').prop('disabled', false);
            }
        });
    });

    /* ── Provider toggle ── */
    $('input[name="pai_provider"]').on('change', function () {
        var val = $(this).val();
        $('.pai-provider-hf').toggle(val === 'huggingface');
        $('.pai-provider-openai').toggle(val === 'openai');
    });

    /* ── Settings ── */
    $('#pai-settings-form').on('submit', function (e) {
        e.preventDefault();
        $.post(PAI.ajax_url, {
            action: 'pai_save_settings',
            nonce: PAI.nonce,
            provider:    $('input[name="pai_provider"]:checked').val(),
            hf_api_key:  $('#pai_hf_api_key').val(),
            hf_model:    $('#pai_hf_model').val(),
            api_key:     $('#pai_api_key').val(),
            dalle_model: $('#pai_dalle_model').val(),
            image_size:  $('#pai_image_size').val(),
            image_count: $('#pai_image_count').val()
        }, function (res) {
            if (res.success) {
                alert(res.data);
            }
        });
    });

    /* ── Test HF API Key ── */
    $('#pai-test-hf-key').on('click', function () {
        var $status = $('#pai-hf-key-status').removeClass('success error').text('جاري الاختبار...');
        $.post(PAI.ajax_url, {
            action: 'pai_save_settings',
            nonce: PAI.nonce,
            provider:    'huggingface',
            hf_api_key:  $('#pai_hf_api_key').val(),
            hf_model:    $('#pai_hf_model').val() || 'black-forest-labs/FLUX.1-schnell',
            api_key:     '',
            dalle_model: 'dall-e-3',
            image_size:  '1024x1024',
            image_count: $('#pai_image_count').val() || 3
        }, function (res) {
            if (res.success) {
                $status.addClass('success').text('✓ المفتاح يعمل');
            } else {
                $status.addClass('error').text('✗ مفتاح غير صحيح');
            }
        }).fail(function () {
            $status.addClass('error').text('✗ خطأ في الاتصال');
        });
    });

    /* ── Test OpenAI API Key ── */
    $('#pai-test-key').on('click', function () {
        var $status = $('#pai-key-status').removeClass('success error').text('جاري الاختبار...');
        $.post(PAI.ajax_url, {
            action: 'pai_save_settings',
            nonce: PAI.nonce,
            provider:    'openai',
            hf_api_key:  '',
            hf_model:    'black-forest-labs/FLUX.1-schnell',
            api_key:     $('#pai_api_key').val(),
            dalle_model: $('#pai_dalle_model').val(),
            image_size:  $('#pai_image_size').val(),
            image_count: $('#pai_image_count').val() || 3
        }, function () {
            $status.addClass('success').text('✓ المفتاح يعمل');
        }).fail(function () {
            $status.addClass('error').text('✗ مفتاح غير صحيح');
        });
    });

    /* ── Helpers ── */
    function setProgress($el, pct, text) {
        $el.find('.pai-progress-fill').css('width', pct + '%');
        $el.find('.pai-progress-text').text(text);
    }

    function appendLog(text, cls) {
        $('#pai-gen-log').append('<div class="pai-log-item ' + (cls || '') + '">' + escHtml(text) + '</div>');
        var log = document.getElementById('pai-gen-log');
        if (log) log.scrollTop = log.scrollHeight;
    }

    function escHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

})(jQuery);
