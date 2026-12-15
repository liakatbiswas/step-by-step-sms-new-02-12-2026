/*
 * Alpine components for the CSP build.
 *
 * The CSP build evaluates HTML attribute expressions with a safe parser that
 * does not support JS statements, arrow functions, template literals or global
 * objects. Component logic therefore lives in this bundle (plain JS), and the
 * Blade views only pass serializable data, e.g.:
 *
 *     x-data="admissionForm({ selectedClassId: @js($id) })"
 */

export default function registerAlpineComponents(Alpine) {
    /* ---------- Admissions: class/group + address sync (admin + public) ---------- */
    Alpine.data('admissionForm', function (config) {
        return {
            ...config,

            get requiresGroup() {
                return this.groupEnabledClassIds.includes(Number(this.selectedClassId));
            },

            syncAddress() {
                if (this.sameAddress) {
                    this.permanentAddress = this.presentAddress;
                }
            },
        };
    });

    /* ---------- Academic subjects: has group for selected class ---------- */
    Alpine.data('groupClassForm', function (config) {
        return {
            ...config,

            get hasGroup() {
                return Boolean(this.classMap[this.selectedClassId]);
            },
        };
    });

    /* ---------- Admission confirmation: selected classroom meta ---------- */
    Alpine.data('admissionConfirm', function (config) {
        return {
            ...config,

            get selectedMeta() {
                return this.meta[this.classroomId] || { used: 0, capacity: 0, full: false };
            },
        };
    });

    /* ---------- Student transfer: destination classroom meta ---------- */
    Alpine.data('studentTransferForm', function (config) {
        return {
            ...config,

            get selectedMeta() {
                return this.meta[this.destId] || { used: 0, capacity: 0, full: false };
            },
        };
    });

    /* ---------- Old student creation: ID preview + classroom meta ---------- */
    Alpine.data('studentCreateOld', function (config) {
        return {
            ...config,

            get previewStudentId() {
                const y = String(this.admissionYear || '').trim();
                const code = this.classCodes[this.admissionClassId] || '';
                const s = Number(this.admissionSerial);

                if (!/^\d{4}$/.test(y) || !code || !Number.isInteger(s) || s < 1 || s > 99999) {
                    return 'NGHSYYYYGGSSSSS';
                }

                return 'NGHS' + y + code + String(s).padStart(5, '0');
            },

            get selectedClassroom() {
                return this.classroomMeta[this.classroomId] || { used: 0, capacity: 0, full: false, has_group: false };
            },

            syncAddress() {
                if (this.sameAddress) {
                    this.permanentAddress = this.presentAddress;
                }
            },
        };
    });

    /* ---------- Teaching assignment creation ---------- */
    Alpine.data('teachingAssignmentCreate', function (config) {
        return {
            ...config,

            get availableSubjects() {
                const classId = this.classroomClassMap[this.selectedClassroomId];
                if (!classId) return [];
                return this.subjectsByClass[String(classId)] || [];
            },

            itemLabel(item) {
                return '[' + item.code + '] ' + item.name;
            },
        };
    });

    /* ---------- Exam creation ---------- */
    Alpine.data('examCreate', function (config) {
        const bnDigits = { '0': '০', '1': '১', '2': '২', '3': '৩', '4': '৪', '5': '৫', '6': '৬', '7': '৭', '8': '৮', '9': '৯' };

        return {
            ...config,

            toBnDigits(str) {
                return String(str).replace(/[0-9]/g, function (d) { return bnDigits[d]; });
            },

            isClassTenOnly() {
                return Boolean(this.templates[this.examType] && this.templates[this.examType].class_ten_only);
            },

            isAlreadyCreated(classId) {
                const byYear = this.existingSingle[this.yearId];
                if (!byYear || !byYear[this.examType]) return false;
                return byYear[this.examType].includes(Number(classId));
            },

            isClassDisabled(cls) {
                if (this.isClassTenOnly() && cls.numeric_value !== 10) return true;
                return this.isAlreadyCreated(cls.id);
            },

            applyAutoFill(forceNames = true) {
                const year = this.yearMap[this.yearId] || '';
                const tpl = this.templates[this.examType];

                if (tpl && forceNames) {
                    this.examNameEn = tpl.en.replace('{year}', year);
                    this.examNameBn = tpl.bn.replace('{year_bn}', this.toBnDigits(year));
                }

                if (this.isClassTenOnly()) {
                    const classTen = this.classes.find(function (c) { return c.numeric_value === 10; });
                    this.selectedClasses = (classTen && !this.isAlreadyCreated(classTen.id)) ? [classTen.id] : [];
                } else {
                    this.selectedClasses = this.selectedClasses.filter((id) => {
                        const cls = this.classes.find(function (c) { return c.id === Number(id); });
                        return cls && !this.isClassDisabled(cls);
                    });
                }
            },

            selectAllEligible() {
                this.selectedClasses = this.classes
                    .filter((c) => !this.isClassDisabled(c))
                    .map(function (c) { return c.id; });
            },

            clearAllClasses() {
                this.selectedClasses = [];
            },

            init() {
                this.applyAutoFill(Boolean(this.examNameEn) === false);
            },
        };
    });

    /* ---------- Exam subjects: mark presets and totals ---------- */
    Alpine.data('examSubjects', function (config) {
        return {
            ...config,

            rowTotalFull(id) {
                const r = this.rows[id];
                if (!r) return 0;
                const sum = (parseFloat(r.written_full_marks) || 0)
                    + (parseFloat(r.mcq_full_marks) || 0)
                    + (parseFloat(r.practical_full_marks) || 0);
                return Math.round(sum * 100) / 100;
            },

            applyPreset(id, preset) {
                const r = this.rows[id];
                if (!r || !preset) return;

                r.enabled = true;

                if (preset === 'w70_m30') {
                    r.written_full_marks = 70; r.written_pass_marks = 23;
                    r.mcq_full_marks = 30; r.mcq_pass_marks = 10;
                    r.practical_full_marks = 0; r.practical_pass_marks = 0;
                    r.total_pass_marks = 33; r.require_component_pass = this.hasGroup;
                } else if (preset === 'w50_m25_p25') {
                    r.written_full_marks = 50; r.written_pass_marks = 17;
                    r.mcq_full_marks = 25; r.mcq_pass_marks = 8;
                    r.practical_full_marks = 25; r.practical_pass_marks = 8;
                    r.total_pass_marks = 33; r.require_component_pass = this.hasGroup;
                } else if (preset === 'w100') {
                    r.written_full_marks = 100; r.written_pass_marks = 33;
                    r.mcq_full_marks = 0; r.mcq_pass_marks = 0;
                    r.practical_full_marks = 0; r.practical_pass_marks = 0;
                    r.total_pass_marks = 33; r.require_component_pass = false;
                } else if (preset === 'm25_p25') {
                    r.written_full_marks = 0; r.written_pass_marks = 0;
                    r.mcq_full_marks = 25; r.mcq_pass_marks = 8;
                    r.practical_full_marks = 25; r.practical_pass_marks = 8;
                    r.total_pass_marks = 17; r.require_component_pass = this.hasGroup;
                } else if (preset === 'ct20') {
                    r.written_full_marks = 20; r.written_pass_marks = 7;
                    r.mcq_full_marks = 0; r.mcq_pass_marks = 0;
                    r.practical_full_marks = 0; r.practical_pass_marks = 0;
                    r.total_pass_marks = 7; r.require_component_pass = false;
                }
            },

            applyPresetFromSelect(id, el) {
                this.applyPreset(id, el.value);
                el.value = '';
            },

            applySmartDefaults() {
                const practicalCodes = ['136', '137', '138', '126', '134', '151'];
                const writtenOnlyCodes = ['102', '107', '108'];

                Object.keys(this.rows).forEach((id) => {
                    if (this.isClassTest) {
                        this.applyPreset(id, 'ct20');
                        return;
                    }

                    const code = this.subjectCodes[id] || '';

                    if (code === '154') {
                        this.applyPreset(id, 'm25_p25');
                    } else if (practicalCodes.includes(code)) {
                        this.applyPreset(id, 'w50_m25_p25');
                    } else if (writtenOnlyCodes.includes(code)) {
                        this.applyPreset(id, 'w100');
                    } else {
                        this.applyPreset(id, 'w70_m30');
                    }
                });
            },

            toggleAll(state) {
                Object.keys(this.rows).forEach((id) => {
                    this.rows[id].enabled = state;
                });
            },
        };
    });

    /* ---------- Promotion decisions ---------- */
    Alpine.data('promotionDecision', function (config) {
        return {
            ...config,

            get currentOptions() {
                return this.decision === 'retained' ? this.retainOptions : this.promoteOptions;
            },

            get needsEnrollment() {
                return this.decision !== 'completed';
            },

            get needsGroup() {
                if (!this.needsEnrollment) return false;
                return this.decision === 'retained' ? this.retainNeedsGroup : this.promoteNeedsGroup;
            },
        };
    });

    /* ---------- Result scheme weights ---------- */
    Alpine.data('resultSchemeForm', function (config) {
        return {
            ...config,

            totalWeight() {
                let sum = 0;
                Object.values(this.examRows).forEach((r) => {
                    if (r.enabled) sum += (parseFloat(r.weight_percent) || 0);
                });
                return Math.round(sum * 100) / 100;
            },

            onToggleExam(id) {
                const enabledIds = Object.keys(this.examRows).filter((k) => this.examRows[k].enabled);
                if (enabledIds.length === 1 && this.examRows[id].enabled && !this.examRows[id].weight_percent) {
                    this.examRows[id].weight_percent = 100;
                }
                if (!this.examRows[id].enabled) {
                    this.examRows[id].weight_percent = '';
                }
            },
        };
    });

    /* ---------- Attendance index: correction modal helpers ---------- */
    Alpine.data('attendanceIndex', function () {
        return {
            correctionModalOpen: false,
            correctionUrl: '',
            correctionStudent: '',
            correctionStatus: 'present',
            correctionRemark: '',
            correctionReason: '',

            openCorrection(url, studentLabel, currentStatus, currentRemark) {
                this.correctionUrl = url;
                this.correctionStudent = studentLabel;
                this.correctionStatus = currentStatus;
                this.correctionRemark = currentRemark || '';
                this.correctionReason = '';
                this.correctionModalOpen = true;
            },

            markAllUnrecordedPresent() {
                document.querySelectorAll('input[data-unrecorded-present]').forEach(function (el) {
                    el.checked = true;
                });
            },
        };
    });

    /* ---------- Marks entry ---------- */
    Alpine.data('marksEntry', function (config) {
        return {
            ...config,

            onMarkInput(id) {
                if (this.rows[id] && this.rows[id].entry_state !== 'scored') {
                    this.rows[id].entry_state = 'scored';
                }
            },

            setState(id, state) {
                if (!this.rows[id]) return;
                this.rows[id].entry_state = state;
                if (state !== 'scored') {
                    this.rows[id].written_marks = '';
                    this.rows[id].mcq_marks = '';
                    this.rows[id].practical_marks = '';
                }
            },

            rowTotal(id) {
                const r = this.rows[id];
                if (!r || r.entry_state !== 'scored') return '—';
                const sum = (this.hasWritten ? (parseFloat(r.written_marks) || 0) : 0)
                    + (this.hasMcq ? (parseFloat(r.mcq_marks) || 0) : 0)
                    + (this.hasPractical ? (parseFloat(r.practical_marks) || 0) : 0);
                return Math.round(sum * 100) / 100;
            },
        };
    });

    /* ---------- Temporary password copy button ---------- */
    Alpine.data('temporaryPassword', function (config) {
        return {
            ...config,
            copied: false,

            copy() {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(this.password);
                }
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2000);
            },
        };
    });

    /* ---------- Role permission "select all" per group ---------- */
    Alpine.data('permissionsGroup', function () {
        return {
            toggleAll(el) {
                el.closest('fieldset')
                    .querySelectorAll('input[name="permissions[]"]')
                    .forEach(function (cb) { cb.checked = el.checked; });
            },
        };
    });
}
