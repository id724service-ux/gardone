/**
 * Admin JavaScript for Wheel of Luck plugin
 */

jQuery(document).ready(function($) {
    
    // Initialize admin functionality
    initAdmin();
    
    function initAdmin() {
        // Add confirmation to delete buttons
        $('.button-link-delete').on('click', function(e) {
            if (!confirm('آیا مطمئن هستید که می‌خواهید این شرکت‌کننده را حذف کنید؟')) {
                e.preventDefault();
                return false;
            }
        });
        
        // Auto-save prizes on change (with debounce)
        let saveTimeout;
        $('.wol-prizes-form input[type="text"]').on('input', function() {
            clearTimeout(saveTimeout);
            saveTimeout = setTimeout(function() {
                showSaveIndicator();
            }, 2000);
        });
        
        // Enhanced form submission
        $('.wol-prizes-form form').on('submit', function() {
            showLoadingState($(this));
        });
        
        // Search functionality enhancement
        enhanceSearch();
        
        // Statistics animation
        animateStats();
        
        // Responsive table handling
        makeTablesResponsive();
    }
    
    function showSaveIndicator() {
        // Show a subtle save indicator
        if ($('.wol-save-indicator').length === 0) {
            $('<div class="wol-save-indicator">در حال ذخیره...</div>')
                .appendTo('.wol-prizes-form')
                .fadeIn(200)
                .delay(1000)
                .fadeOut(200, function() {
                    $(this).remove();
                });
        }
    }
    
    function showLoadingState($form) {
        $form.addClass('wol-admin-loading');
        $form.find('input[type="submit"]').prop('disabled', true);
    }
    
    function enhanceSearch() {
        const $searchInput = $('.wol-search-box input[type="search"]');
        
        if ($searchInput.length) {
            // Add search icon
            $searchInput.wrap('<div class="wol-search-wrapper"></div>');
            $('<span class="wol-search-icon">🔍</span>').insertAfter($searchInput);
            
            // Add clear button when there's text
            $searchInput.on('input', function() {
                const $wrapper = $(this).parent();
                const $clearBtn = $wrapper.find('.wol-search-clear');
                
                if ($(this).val().length > 0) {
                    if ($clearBtn.length === 0) {
                        $('<button type="button" class="wol-search-clear">×</button>')
                            .appendTo($wrapper)
                            .on('click', function() {
                                $searchInput.val('').trigger('input');
                                $(this).remove();
                            });
                    }
                } else {
                    $clearBtn.remove();
                }
            });
        }
    }
    
    function animateStats() {
        $('.wol-stat-number').each(function() {
            const $this = $(this);
            const finalValue = parseInt($this.text()) || 0;
            const duration = 1000;
            const steps = 30;
            const stepValue = finalValue / steps;
            const stepDuration = duration / steps;
            
            let currentValue = 0;
            $this.text('0');
            
            const timer = setInterval(function() {
                currentValue += stepValue;
                if (currentValue >= finalValue) {
                    $this.text(finalValue);
                    clearInterval(timer);
                } else {
                    $this.text(Math.floor(currentValue));
                }
            }, stepDuration);
        });
    }
    
    function makeTablesResponsive() {
        $('.wp-list-table').each(function() {
            const $table = $(this);
            const $wrapper = $('<div class="wol-table-wrapper"></div>');
            
            $table.wrap($wrapper);
            
            // Add scroll indicators
            const $scrollIndicator = $('<div class="wol-scroll-indicator">← کشیده تا ببینید بیشتر →</div>');
            $table.parent().append($scrollIndicator);
            
            // Show/hide scroll indicator based on content
            function checkScroll() {
                const wrapper = $table.parent()[0];
                if (wrapper.scrollWidth > wrapper.clientWidth) {
                    $scrollIndicator.show();
                } else {
                    $scrollIndicator.hide();
                }
            }
            
            checkScroll();
            $(window).on('resize', checkScroll);
        });
    }
    
    // Prize management enhancements
    if ($('.wol-prizes-form').length) {
        // Add character counter to prize inputs
        $('.wol-prizes-form input[type="text"]').each(function() {
            const $input = $(this);
            const maxLength = 50; // Reasonable limit for prize text
            
            const $counter = $('<div class="wol-char-counter"></div>');
            $input.after($counter);
            
            function updateCounter() {
                const remaining = maxLength - $input.val().length;
                $counter.text(remaining + ' کاراکتر باقی مانده');
                
                if (remaining < 10) {
                    $counter.addClass('wol-char-warning');
                } else {
                    $counter.removeClass('wol-char-warning');
                }
            }
            
            $input.on('input', updateCounter);
            updateCounter();
        });
        
        // Add prize preview
        addPrizePreview();
    }
    
    function addPrizePreview() {
        const $previewContainer = $('<div class="wol-prize-preview"><h3>پیش‌نمایش جوایز</h3><div class="wol-prize-list"></div></div>');
        $('.wol-prizes-form').after($previewContainer);
        
        function updatePreview() {
            const $prizeList = $('.wol-prize-list');
            $prizeList.empty();
            
            $('.wol-prizes-form input[type="text"]').each(function(index) {
                const prizeText = $(this).val() || 'جایزه ' + (index + 1);
                const $prizeItem = $('<div class="wol-prize-item">' + 
                    '<span class="wol-prize-number">' + (index + 1) + '</span>' +
                    '<span class="wol-prize-text">' + prizeText + '</span>' +
                    '</div>');
                $prizeList.append($prizeItem);
            });
        }
        
        $('.wol-prizes-form input[type="text"]').on('input', updatePreview);
        updatePreview();
    }
    
    // Participants management enhancements
    if ($('.wol-participants-table').length) {
        // Add bulk actions
        addBulkActions();
        
        // Add export functionality
        addExportButton();
        
        // Add filters
        addFilters();
    }
    
    function addBulkActions() {
        const $bulkActions = $('<div class="wol-bulk-actions">' +
            '<select name="bulk-action">' +
            '<option value="">عملیات انبوه</option>' +
            '<option value="delete">حذف</option>' +
            '</select>' +
            '<button type="button" class="button wol-apply-bulk">اعمال</button>' +
            '</div>');
        
        $('.wol-participants-table').before($bulkActions);
        
        // Add checkboxes to table rows
        $('.wp-list-table thead tr').prepend('<th><input type="checkbox" class="wol-select-all"></th>');
        $('.wp-list-table tbody tr').each(function() {
            const participantId = $(this).find('.button-link-delete').attr('href').match(/id=(\d+)/)[1];
            $(this).prepend('<td><input type="checkbox" class="wol-select-item" value="' + participantId + '"></td>');
        });
        
        // Handle select all
        $('.wol-select-all').on('change', function() {
            $('.wol-select-item').prop('checked', $(this).prop('checked'));
        });
        
        // Handle bulk apply
        $('.wol-apply-bulk').on('click', function() {
            const action = $('select[name="bulk-action"]').val();
            const selected = $('.wol-select-item:checked').map(function() {
                return $(this).val();
            }).get();
            
            if (!action || selected.length === 0) {
                alert('لطفاً عملیات و آیتم‌هایی را انتخاب کنید.');
                return;
            }
            
            if (action === 'delete') {
                if (confirm('آیا مطمئن هستید که می‌خواهید ' + selected.length + ' شرکت‌کننده را حذف کنید؟')) {
                    // Here you would implement the bulk delete functionality
                    alert('قابلیت حذف انبوه در نسخه بعدی اضافه خواهد شد.');
                }
            }
        });
    }
    
    function addExportButton() {
        const $exportBtn = $('<button type="button" class="button wol-export-btn">خروجی CSV</button>');
        $('.wol-bulk-actions').append($exportBtn);
        
        $exportBtn.on('click', function() {
            alert('قابلیت خروجی CSV در نسخه بعدی اضافه خواهد شد.');
        });
    }
    
    function addFilters() {
        const $filters = $('<div class="wol-filters">' +
            '<select name="date-filter">' +
            '<option value="">همه تاریخ‌ها</option>' +
            '<option value="today">امروز</option>' +
            '<option value="week">این هفته</option>' +
            '<option value="month">این ماه</option>' +
            '</select>' +
            '<select name="prize-filter">' +
            '<option value="">همه جوایز</option>' +
            '</select>' +
            '<button type="button" class="button wol-apply-filters">اعمال فیلتر</button>' +
            '</div>');
        
        $('.wol-participants-table').before($filters);
        
        // Populate prize filter
        const prizes = new Set();
        $('.wp-list-table tbody tr').each(function() {
            const prize = $(this).find('td:nth-child(4)').text().trim();
            if (prize) prizes.add(prize);
        });
        
        prizes.forEach(function(prize) {
            $('select[name="prize-filter"]').append('<option value="' + prize + '">' + prize + '</option>');
        });
        
        $('.wol-apply-filters').on('click', function() {
            alert('قابلیت فیلتر در نسخه بعدی اضافه خواهد شد.');
        });
    }
    
    // Settings page enhancements
    if ($('.wol-settings-form').length) {
        // Add settings validation
        $('.wol-settings-form form').on('submit', function(e) {
            // Add any validation logic here
            showLoadingState($(this));
        });
        
        // Add tooltips to settings
        addSettingsTooltips();
    }
    
    function addSettingsTooltips() {
        $('[data-tooltip]').each(function() {
            const $this = $(this);
            const tooltip = $this.data('tooltip');
            
            $this.on('mouseenter', function() {
                const $tooltip = $('<div class="wol-tooltip">' + tooltip + '</div>');
                $('body').append($tooltip);
                
                const offset = $this.offset();
                $tooltip.css({
                    top: offset.top - $tooltip.outerHeight() - 5,
                    left: offset.left + ($this.outerWidth() / 2) - ($tooltip.outerWidth() / 2)
                });
            });
            
            $this.on('mouseleave', function() {
                $('.wol-tooltip').remove();
            });
        });
    }
});

// Add some CSS for the enhancements
jQuery(document).ready(function($) {
    const additionalCSS = `
        <style>
        .wol-save-indicator {
            position: fixed;
            top: 32px;
            left: 20px;
            background: #00a32a;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            font-size: 12px;
            z-index: 100000;
            display: none;
        }
        
        .wol-search-wrapper {
            position: relative;
            display: inline-block;
        }
        
        .wol-search-icon {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            opacity: 0.5;
        }
        
        .wol-search-clear {
            position: absolute;
            left: 5px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            font-size: 16px;
            cursor: pointer;
            padding: 0;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #ccc;
            color: white;
        }
        
        .wol-table-wrapper {
            overflow-x: auto;
            position: relative;
        }
        
        .wol-scroll-indicator {
            text-align: center;
            padding: 10px;
            background: #f0f0f1;
            color: #666;
            font-size: 12px;
            display: none;
        }
        
        .wol-char-counter {
            font-size: 11px;
            color: #666;
            margin-top: 2px;
        }
        
        .wol-char-warning {
            color: #d63384;
        }
        
        .wol-prize-preview {
            background: #fff;
            border: 1px solid #e1e1e1;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .wol-prize-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }
        
        .wol-prize-item {
            display: flex;
            align-items: center;
            padding: 8px 12px;
            background: #f8f9fa;
            border-radius: 4px;
            border: 1px solid #e9ecef;
        }
        
        .wol-prize-number {
            background: #0073aa;
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            margin-left: 10px;
            flex-shrink: 0;
        }
        
        .wol-prize-text {
            flex: 1;
            font-size: 13px;
        }
        
        .wol-bulk-actions, .wol-filters {
            margin: 15px 0;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 4px;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .wol-tooltip {
            position: absolute;
            background: #333;
            color: white;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 12px;
            z-index: 100000;
            max-width: 200px;
            line-height: 1.4;
        }
        
        .wol-tooltip::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            border: 5px solid transparent;
            border-top-color: #333;
        }
        </style>
    `;
    
    $('head').append(additionalCSS);
});