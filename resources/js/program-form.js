function parseConfig() {
    const el = document.getElementById('program-form-config');
    if (!el) return {};
    try {
        return JSON.parse(el.textContent || '{}');
    } catch (e) {
        return {};
    }
}

export default function programForm(config = null) {
    const cfg = config || parseConfig();
    const toNumber = (value, fallback) => {
        const n = Number(value);
        return Number.isFinite(n) ? n : fallback;
    };

    return {
        loading: false,
        loadingAuto: false,
        autoError: '',
        formError: '',
        dayOptions: cfg.dayOptions || [],
        safeExercises: cfg.safeExercises || [],
        allExercises: cfg.allExercises || [],
        autoUrl: cfg.autoUrl || '/programs/auto',
        name: cfg.initial?.name ?? '',
        goal_type: cfg.initial?.goal_type ?? 'lose_weight',
        days: Array.isArray(cfg.initial?.days) ? [...cfg.initial.days] : [],
        notes: cfg.initial?.notes ?? '',
        items: [],
        rowCounter: 0,

        init() {
            const initialItems = Array.isArray(cfg.initial?.items) ? cfg.initial.items : [];
            this.items = initialItems.map((item) => this.makeItem(item));
            if (this.items.length === 0) {
                this.items.push(this.makeItem());
            }
        },

        makeItem(data = {}) {
            this.rowCounter += 1;
            const rawId = data.exercise_id ?? null;
            const exerciseId = rawId === null || rawId === '' ? null : toNumber(rawId, null);
            return {
                key: `row-${this.rowCounter}-${Date.now()}`,
                exercise_id: exerciseId,
                query: '',
                sets: Math.min(10, Math.max(1, toNumber(data.sets, 3))),
                reps: Math.min(100, Math.max(1, toNumber(data.reps, 12))),
                rest_seconds: Math.min(300, Math.max(0, toNumber(data.rest_seconds, 45))),
                unit: data.unit === 'detik' ? 'detik' : 'repetisi',
            };
        },

        isSafeExercise(id) {
            if (id === null || id === undefined || id === '') return false;
            const key = String(id);
            return this.safeExercises.some((ex) => String(ex.id) === key);
        },

        findExercise(id) {
            if (id === null || id === undefined || id === '') return null;
            const key = String(id);
            return (
                this.allExercises.find((ex) => String(ex.id) === key) ||
                this.safeExercises.find((ex) => String(ex.id) === key) ||
                null
            );
        },

        exerciseGroups(item) {
            const safe = this.safeExercises.filter((ex) => !ex.is_conflict);
            const safeIds = new Set(safe.map((ex) => String(ex.id)));
            const others = this.allExercises.filter((ex) => !safeIds.has(String(ex.id)));

            const q = (item.query || '').trim().toLowerCase();
            const matches = (ex) => {
                if (!q) return true;
                const haystack = [
                    ex.name,
                    ex.primary_muscle,
                    ex.difficulty,
                    ...(ex.required_tools || []),
                    ...(ex.contraindicated || []),
                ]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();
                return haystack.includes(q);
            };

            const selected = this.findExercise(item.exercise_id);
            const keepSelected = (ex) => selected && String(selected.id) === String(ex.id);
            const recommended = safe
                .filter((ex) => matches(ex) || keepSelected(ex))
                .map((ex) => ({ ...ex, recommended: true }));
            const rest = others
                .filter((ex) => matches(ex) || keepSelected(ex))
                .map((ex) => ({ ...ex, recommended: false }));

            const groups = [];
            if (recommended.length) {
                groups.push({ key: 'recommended', label: 'Direkomendasikan untukmu', items: recommended });
            }
            if (rest.length) {
                groups.push({ key: 'other', label: 'Gerakan lain (tetap bisa dipilih)', items: rest });
            }
            return groups;
        },

        optionLabel(ex) {
            let label = ex.name || 'Latihan';
            if (ex.primary_muscle) label += ` — ${ex.primary_muscle}`;
            if (!ex.recommended) {
                label += ex.is_conflict ? ' (perlu perhatian)' : ' (di luar rekomendasi)';
            }
            return label;
        },

        selectExercise(item, value) {
            if (value === '' || value === null || value === undefined) {
                item.exercise_id = null;
                return;
            }
            const id = toNumber(value, null);
            item.exercise_id = id;
            if (id !== null) {
                const ex = this.findExercise(id);
                if (ex && ex.sets_default) item.sets = Math.min(10, Math.max(1, toNumber(ex.sets_default, item.sets)));
                if (ex && ex.reps_default) item.reps = Math.min(100, Math.max(1, toNumber(ex.reps_default, item.reps)));
            }
        },

        selectedExerciseName(item) {
            const ex = this.findExercise(item.exercise_id);
            return ex ? ex.name : 'Belum ada gerakan dipilih';
        },

        selectedExerciseImage(item) {
            const ex = this.findExercise(item.exercise_id);
            return ex?.image_url || '';
        },

        selectedExerciseDetailUrl(item) {
            const ex = this.findExercise(item.exercise_id);
            return ex?.detail_url || '';
        },

        selectedExerciseMeta(item) {
            const ex = this.findExercise(item.exercise_id);
            if (!ex) return 'Cari dan pilih gerakan dari daftar di bawah.';
            const parts = [];
            if (ex.primary_muscle) parts.push(ex.primary_muscle);
            if (Array.isArray(ex.required_tools) && ex.required_tools.length) {
                parts.push('Alat: ' + ex.required_tools.join(', '));
            }
            return parts.join(' • ') || 'Gerakan latihan';
        },

        isConflict(id) {
            const ex = this.findExercise(id);
            return !!(ex && ex.is_conflict);
        },

        conflictMessage(id) {
            const ex = this.findExercise(id);
            if (!ex) return '';
            if (ex.exclude_reason) {
                return `${ex.exclude_reason}. Kamu tetap bisa menyimpan gerakan ini, tetapi sesuaikan intensitas atau pilih gerakan lain yang lebih aman.`;
            }
            return 'Gerakan ini bertentangan dengan kondisi tubuh yang tercatat di profilmu. Pertimbangkan gerakan lain yang lebih aman.';
        },

        addRecommended(ex) {
            this.items.push(
                this.makeItem({
                    exercise_id: ex.id,
                    sets: ex.sets_default ?? 3,
                    reps: ex.reps_default ?? 12,
                    rest_seconds: 45,
                    unit: 'repetisi',
                })
            );
            this.formError = '';
        },

        addItem() {
            this.items.push(this.makeItem());
            this.formError = '';
        },

        removeItem(index) {
            this.items.splice(index, 1);
        },

        moveItem(index, direction) {
            const target = index + direction;
            if (target < 0 || target >= this.items.length) return;
            const [moved] = this.items.splice(index, 1);
            this.items.splice(target, 0, moved);
        },

        adjust(item, field, delta, min, max) {
            const next = toNumber(item[field], min) + delta;
            item[field] = Math.min(max, Math.max(min, next));
        },

        clampField(item, field, min, max) {
            item[field] = Math.min(max, Math.max(min, toNumber(item[field], min)));
        },

        handleSubmit(event) {
            const errors = [];
            if (!this.name || !String(this.name).trim()) {
                errors.push('Nama program wajib diisi.');
            }
            if (!this.days.length) {
                errors.push('Pilih minimal satu hari latihan.');
            }
            if (!this.items.length) {
                errors.push('Tambahkan minimal satu gerakan latihan.');
            } else {
                for (const item of this.items) {
                    if (item.exercise_id === null || item.exercise_id === undefined || item.exercise_id === '') {
                        errors.push('Pilih gerakan untuk setiap baris latihan.');
                        break;
                    }
                }
            }

            if (errors.length) {
                event.preventDefault();
                this.loading = false;
                this.formError = errors.join(' ');
                this.$nextTick(() => {
                    const target = this.$el.querySelector('[data-form-error]');
                    if (target) target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                });
                return;
            }

            this.formError = '';
            this.loading = true;
        },

        async generateAuto() {
            if (this.loadingAuto) return;
            this.loadingAuto = true;
            this.autoError = '';
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const response = await fetch(this.autoUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        goal_type: this.goal_type,
                        days_per_week: this.days.length || 3,
                    }),
                });

                if (!response.ok) {
                    let message = 'Gagal membuat program otomatis. Coba lagi beberapa saat.';
                    try {
                        const payload = await response.json();
                        if (payload?.message) message = payload.message;
                    } catch (e) {
                        // biarkan pesan default
                    }
                    throw new Error(message);
                }

                const data = await response.json();
                if (data.name) this.name = data.name;
                if (data.goal_type) this.goal_type = data.goal_type;
                if (Array.isArray(data.days) && data.days.length) {
                    const allowed = this.dayOptions.map((day) => day.value);
                    const nextDays = data.days.filter((day) => allowed.includes(day));
                    if (nextDays.length) this.days = nextDays;
                }
                if (typeof data.notes === 'string') this.notes = data.notes;
                if (Array.isArray(data.items)) {
                    this.items = data.items.map((item) =>
                        this.makeItem({
                            exercise_id: item.exercise_id ?? null,
                            sets: item.sets,
                            reps: item.reps,
                            rest_seconds: item.rest_seconds,
                            unit: item.unit,
                        })
                    );
                }
                this.formError = '';
            } catch (error) {
                this.autoError = error?.message || 'Gagal membuat program otomatis.';
            } finally {
                this.loadingAuto = false;
            }
        },
    };
}
