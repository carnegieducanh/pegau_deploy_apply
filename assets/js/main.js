/* ============================================================
   PegaU – Employee Portal JS
   ============================================================ */

(function () {
  'use strict';

  // ── Leave type configuration (synced with DB codes) ────────
  const TYPE_CONFIG = {
    absence_personal: { singleDay: false, requiresTime: false, attachmentNote: false },
    absence_sick:     { singleDay: false, requiresTime: false, attachmentNote: true  },
    paid_leave:       { singleDay: false, requiresTime: false, attachmentNote: false },
    paid_leave_am:    { singleDay: true,  requiresTime: false, attachmentNote: false },
    paid_leave_pm:    { singleDay: true,  requiresTime: false, attachmentNote: false },
    special_leave:    { singleDay: false, requiresTime: false, attachmentNote: true  },
    work_from_home:   { singleDay: false, requiresTime: false, attachmentNote: false },
    late_arrival:     { singleDay: true,  requiresTime: 'arrival',   attachmentNote: false },
    early_departure:  { singleDay: true,  requiresTime: 'departure', attachmentNote: false },
  };

  // ── Elements ────────────────────────────────────────────────
  const leaveTypeSelect   = document.getElementById('leave_type_id');
  const endDateGroup      = document.getElementById('end-date-group');
  const timeFieldsSection = document.getElementById('time-fields');
  const startTimeGroup    = document.getElementById('start-time-group');
  const endTimeGroup      = document.getElementById('end-time-group');
  const attachmentNote    = document.getElementById('attachment-note');
  const startDateInput    = document.getElementById('start_date');
  const endDateInput      = document.getElementById('end_date');

  if (!leaveTypeSelect) return;  // not on the form page

  // ── Adjust form based on selected leave type ────────────────
  function updateFormFields() {
    const selectedOption = leaveTypeSelect.options[leaveTypeSelect.selectedIndex];
    const code = selectedOption ? selectedOption.dataset.code : null;
    const cfg  = code ? (TYPE_CONFIG[code] || {}) : {};

    // Single-day: hide end_date, copy start→end
    if (endDateGroup) {
      endDateGroup.style.display = cfg.singleDay ? 'none' : '';
      if (cfg.singleDay && startDateInput && endDateInput) {
        endDateInput.value = startDateInput.value;
      }
    }

    // Time fields
    if (timeFieldsSection) {
      const show = !!cfg.requiresTime;
      timeFieldsSection.style.display = show ? '' : 'none';

      if (startTimeGroup) {
        startTimeGroup.style.display = cfg.requiresTime === 'arrival' ? '' : 'none';
      }
      if (endTimeGroup) {
        endTimeGroup.style.display = cfg.requiresTime === 'departure' ? '' : 'none';
      }
    }

    // Attachment hint
    if (attachmentNote) {
      attachmentNote.style.display = cfg.attachmentNote ? '' : 'none';
    }
  }

  leaveTypeSelect.addEventListener('change', updateFormFields);

  // Sync end_date with start_date for single-day types
  if (startDateInput) {
    startDateInput.addEventListener('change', function () {
      const code = leaveTypeSelect.options[leaveTypeSelect.selectedIndex]?.dataset.code;
      const cfg  = code ? (TYPE_CONFIG[code] || {}) : {};
      if (cfg.singleDay && endDateInput) {
        endDateInput.value = startDateInput.value;
      }
      // Ensure end_date >= start_date
      if (endDateInput && endDateInput.value && endDateInput.value < startDateInput.value) {
        endDateInput.value = startDateInput.value;
      }
    });
  }

  // End date cannot be before start date
  if (endDateInput && startDateInput) {
    endDateInput.addEventListener('change', function () {
      if (endDateInput.value < startDateInput.value) {
        endDateInput.value = startDateInput.value;
      }
    });
    // Set min attribute dynamically
    startDateInput.addEventListener('change', function () {
      endDateInput.min = startDateInput.value;
    });
  }

  // Set today as min for start_date
  if (startDateInput && !startDateInput.min) {
    // Allow past dates for manual entry (some requests are filed after the fact)
  }

  // Init on load
  updateFormFields();

  // ── File input display ──────────────────────────────────────
  const fileInput = document.getElementById('attachment');
  const fileLabel = document.getElementById('file-label');

  if (fileInput && fileLabel) {
    fileInput.addEventListener('change', function () {
      if (fileInput.files.length > 0) {
        const f = fileInput.files[0];
        const sizeMB = (f.size / 1024 / 1024).toFixed(2);
        fileLabel.textContent = f.name + ' (' + sizeMB + ' MB)';
      } else {
        fileLabel.textContent = 'ファイルを選択';
      }
    });
  }

  // ── Form submit confirmation ─────────────────────────────────
  const leaveForm = document.getElementById('leave-form');
  if (leaveForm) {
    leaveForm.addEventListener('submit', function (e) {
      const typeName = leaveTypeSelect.options[leaveTypeSelect.selectedIndex]?.text || '';
      const start    = startDateInput ? startDateInput.value : '';
      const end      = endDateInput   ? endDateInput.value   : '';
      const msg = '以下の内容で申請します。よろしいですか？\n\n' +
                  '種別: ' + typeName + '\n' +
                  '期間: ' + start + (start !== end ? ' 〜 ' + end : '') + '\n';
      if (!confirm(msg)) {
        e.preventDefault();
      }
    });
  }

})();
