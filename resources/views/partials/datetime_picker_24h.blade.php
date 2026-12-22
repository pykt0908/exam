<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
    .flatpickr-calendar {
        z-index: 10600 !important;
        font-family: 'LINESeedSansTH', sans-serif !important;
    }
    .flatpickr-time input.flatpickr-hour,
    .flatpickr-time input.flatpickr-minute {
        font-weight: 700;
        font-size: 1rem;
    }
    .datetime-24h-wrapper {
        position: relative;
    }
    .datetime-24h-wrapper .datetime-24h-clear {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: #94a3b8;
        cursor: pointer;
        padding: 2px 5px;
        line-height: 1;
        z-index: 5;
    }
    .datetime-24h-wrapper .datetime-24h-clear:hover {
        color: #dc3545;
    }
</style>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/th.js"></script>
<script>
    (function() {
        function initDateTimePickers24h() {
            if (typeof flatpickr === 'undefined') {
                return;
            }
            document.querySelectorAll('.datetime-picker-24h').forEach(function(el) {
                if (el._flatpickr) {
                    return;
                }
                var isSmall = el.classList.contains('form-control-sm');
                var altClasses = el.className.replace(/\bdatetime-picker-24h\b/g, '').trim();
                var fp = flatpickr(el, {
                    enableTime: true,
                    time_24hr: true,
                    locale: 'th',
                    dateFormat: 'Y-m-d H:i',
                    altInput: true,
                    altFormat: 'd/m/Y H:i น.',
                    altInputClass: altClasses + ' bg-white',
                    disableMobile: true,
                    minuteIncrement: 5,
                    placeholder: el.getAttribute('placeholder') || 'เลือกวันและเวลา (24 ชม.)'
                });

                // Add a clear button beside the visible altInput
                var wrapper = el.closest('.datetime-24h-wrapper');
                if (wrapper) {
                    var clearBtn = wrapper.querySelector('.datetime-24h-clear');
                    if (clearBtn) {
                        clearBtn.addEventListener('click', function() {
                            fp.clear();
                        });
                    }
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initDateTimePickers24h);
        } else {
            initDateTimePickers24h();
        }
    })();
</script>
