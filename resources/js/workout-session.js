function parseConfig() {
    const el = document.getElementById('workout-session-config');
    if (!el) return {};
    try {
        return JSON.parse(el.textContent || '{}');
    } catch (e) {
        return {};
    }
}

const toInt = (value, fallback = 0) => {
    const n = Number(value);
    return Number.isFinite(n) ? Math.round(n) : fallback;
};

export default function workoutSession(config = null) {
    const cfg = config || parseConfig();
    const rawExercises = Array.isArray(cfg.exercises) ? cfg.exercises : [];

    return {
        exercises: [],
        currentIndex: 0,
        elapsedSeconds: 0,
        sessionTimer: null,
        restTimer: null,
        countdownTimer: null,
        restActive: false,
        restRemaining: 0,
        restTotal: 0,
        countdownRemaining: 0,
        countdownTotal: 0,
        countdownRunning: false,
        countdownFinished: false,
        loading: false,
        isFinishing: false,
        beforeUnloadHandler: null,

        init() {
            this.exercises = rawExercises.map((ex) => {
                const sets = Math.min(10, Math.max(1, toInt(ex.sets, 3)));
                const unit = ex.unit === 'detik' || ex.unit === 'seconds' ? 'detik' : 'repetisi';
                return {
                    id: ex.id ?? null,
                    name: ex.name || 'Latihan',
                    instructions: ex.instructions || '',
                    description: ex.description || '',
                    primary_muscle: ex.primary_muscle || 'Full Body',
                    image_url: ex.image_url || '',
                    detail_url: ex.detail_url || '',
                    sets,
                    reps: Math.min(100, Math.max(1, toInt(ex.reps, 12))),
                    rest_seconds: Math.min(300, Math.max(0, toInt(ex.rest_seconds, 0))),
                    unit,
                    completedSets: Array.from({ length: sets }, () => false),
                    // Catatan beban/reps per set (opsional, dibuka lewat tombol lipat).
                    setEntries: Array.from({ length: sets }, (_, idx) => ({
                        set: idx + 1,
                        weight_kg: '',
                        reps: '',
                    })),
                    logOpen: false,
                };
            });

            this.sessionTimer = window.setInterval(() => {
                if (!this.isFinishing) {
                    this.elapsedSeconds += 1;
                }
            }, 1000);

            this.setupCountdown();

            this.beforeUnloadHandler = (event) => {
                if (this.isFinishing || this.elapsedSeconds === 0) return;
                event.preventDefault();
                event.returnValue = '';
                return '';
            };
            window.addEventListener('beforeunload', this.beforeUnloadHandler);
        },

        destroy() {
            if (this.sessionTimer) window.clearInterval(this.sessionTimer);
            if (this.restTimer) window.clearInterval(this.restTimer);
            if (this.countdownTimer) window.clearInterval(this.countdownTimer);
            this.sessionTimer = null;
            this.restTimer = null;
            this.countdownTimer = null;
            if (this.beforeUnloadHandler) {
                window.removeEventListener('beforeunload', this.beforeUnloadHandler);
            }
        },

        get currentExercise() {
            return this.exercises[this.currentIndex] || null;
        },

        get totalExercises() {
            return this.exercises.length;
        },

        get currentSetNumber() {
            const ex = this.currentExercise;
            if (!ex) return 0;
            const idx = ex.completedSets.findIndex((done) => !done);
            return idx === -1 ? ex.sets : idx + 1;
        },

        get totalSetsPlanned() {
            return this.exercises.reduce((sum, ex) => sum + ex.sets, 0);
        },

        get totalCompletedSets() {
            return this.exercises.reduce(
                (sum, ex) => sum + ex.completedSets.filter(Boolean).length,
                0
            );
        },

        get allDone() {
            return this.totalSetsPlanned > 0 && this.totalCompletedSets >= this.totalSetsPlanned;
        },

        get progressPercent() {
            if (!this.exercises.length) return 0;
            const ex = this.currentExercise;
            const partial = ex ? ex.completedSets.filter(Boolean).length / ex.sets : 0;
            const overall = (this.currentIndex + partial) / this.exercises.length;
            return Math.min(100, Math.round(overall * 100));
        },

        get isTimedExercise() {
            return !!this.currentExercise && this.currentExercise.unit === 'detik';
        },

        get hasSetLogs() {
            return this.setLogsPayload.length > 0;
        },

        get loggedSetCount() {
            return this.setLogsPayload.reduce((sum, group) => sum + group.sets.length, 0);
        },

        get setLogsPayload() {
            return this.exercises
                .map((ex) => ({
                    exercise_id: ex.id ?? null,
                    name: ex.name,
                    unit: ex.unit,
                    sets: ex.setEntries
                        .map((entry, idx) => {
                            const weight = entry.weight_kg === '' || entry.weight_kg === null || entry.weight_kg === undefined
                                ? null
                                : Number(entry.weight_kg);
                            const reps = entry.reps === '' || entry.reps === null || entry.reps === undefined
                                ? null
                                : Math.round(Number(entry.reps));

                            return {
                                set: idx + 1,
                                weight_kg: Number.isFinite(weight) && weight >= 0 ? Math.min(500, weight) : null,
                                reps: Number.isFinite(reps) && reps >= 0 ? Math.min(100, reps) : null,
                            };
                        })
                        .filter((entry) => entry.weight_kg !== null || entry.reps !== null),
                }))
                .filter((group) => group.sets.length > 0);
        },

        get setLogsJson() {
            return JSON.stringify(this.setLogsPayload);
        },

        exerciseLogCount(ex) {
            if (!ex) return 0;
            return ex.setEntries.filter((entry) => {
                const weight = entry.weight_kg === '' || entry.weight_kg === null ? null : Number(entry.weight_kg);
                const reps = entry.reps === '' || entry.reps === null ? null : Number(entry.reps);
                return (weight !== null && Number.isFinite(weight) && weight >= 0)
                    || (reps !== null && Number.isFinite(reps) && reps >= 0);
            }).length;
        },

        get currentExerciseLogCount() {
            return this.exerciseLogCount(this.currentExercise);
        },

        formatWeight(value) {
            return Number.isInteger(value) ? String(value) : value.toFixed(1).replace(/\.0$/, '');
        },

        setSummary(ex, setIndex) {
            const entry = ex?.setEntries?.[setIndex];
            if (!entry) return '';
            const parts = [];
            const rawWeight = entry.weight_kg;
            const rawReps = entry.reps;
            const weight = rawWeight === '' || rawWeight === null || rawWeight === undefined ? null : Number(rawWeight);
            const reps = rawReps === '' || rawReps === null || rawReps === undefined ? null : Math.round(Number(rawReps));

            if (weight !== null && Number.isFinite(weight) && weight > 0) {
                parts.push(this.formatWeight(weight) + ' kg');
            }
            if (reps !== null && Number.isFinite(reps) && reps >= 0) {
                parts.push(reps + (ex.unit === 'detik' ? ' dtk' : ' rep'));
            }
            if (!parts.length && weight !== null && Number.isFinite(weight) && weight === 0) {
                return 'Tanpa beban';
            }

            return parts.join(' × ');
        },

        get elapsedLabel() {
            return this.formatTime(this.elapsedSeconds);
        },

        get durationMinutes() {
            return Math.max(1, Math.min(360, Math.round(this.elapsedSeconds / 60)));
        },

        get restCircumference() {
            return 2 * Math.PI * 54;
        },

        get restDashOffset() {
            if (this.restTotal <= 0) return this.restCircumference;
            const ratio = Math.min(1, Math.max(0, this.restRemaining / this.restTotal));
            return this.restCircumference * (1 - ratio);
        },

        formatTime(totalSeconds) {
            const safe = Math.max(0, toInt(totalSeconds, 0));
            const mins = Math.floor(safe / 60);
            const secs = safe % 60;
            return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        },

        completeSet(setIndex) {
            const ex = this.currentExercise;
            if (!ex || ex.completedSets[setIndex]) return;

            ex.completedSets = ex.completedSets.map((done, i) => (i === setIndex ? true : done));

            if (this.countdownRunning) {
                this.pauseCountdown();
            }

            if (this.allDone) {
                this.skipRest();
                this.openFinish();
                return;
            }

            if (ex.rest_seconds > 0) {
                this.startRest(ex.rest_seconds);
            }
        },

        startRest(seconds) {
            this.endRest();
            if (seconds <= 0) return;
            this.restTotal = seconds;
            this.restRemaining = seconds;
            this.restActive = true;
            this.restTimer = window.setInterval(() => {
                if (this.restRemaining > 1) {
                    this.restRemaining -= 1;
                } else {
                    this.restRemaining = 0;
                    this.endRest();
                }
            }, 1000);
        },

        endRest() {
            if (this.restTimer) window.clearInterval(this.restTimer);
            this.restTimer = null;
            this.restActive = false;
            this.restRemaining = 0;
        },

        skipRest() {
            this.endRest();
        },

        addRestTime(seconds = 15) {
            if (!this.restActive) return;
            this.restRemaining = Math.min(600, this.restRemaining + seconds);
            this.restTotal = Math.min(600, Math.max(this.restTotal + seconds, this.restRemaining));
        },

        setupCountdown() {
            if (this.countdownTimer) window.clearInterval(this.countdownTimer);
            this.countdownTimer = null;
            this.countdownRunning = false;
            this.countdownFinished = false;

            const ex = this.currentExercise;
            if (ex && ex.unit === 'detik') {
                this.countdownTotal = ex.reps;
                this.countdownRemaining = ex.reps;
            } else {
                this.countdownTotal = 0;
                this.countdownRemaining = 0;
            }
        },

        toggleCountdown() {
            if (!this.isTimedExercise) return;
            if (this.countdownRunning) {
                this.pauseCountdown();
                return;
            }
            if (this.countdownRemaining <= 0) {
                this.countdownRemaining = this.countdownTotal;
                this.countdownFinished = false;
            }
            this.countdownRunning = true;
            this.countdownFinished = false;
            this.countdownTimer = window.setInterval(() => {
                if (this.countdownRemaining > 1) {
                    this.countdownRemaining -= 1;
                } else {
                    this.countdownRemaining = 0;
                    this.countdownFinished = true;
                    this.pauseCountdown();
                }
            }, 1000);
        },

        pauseCountdown() {
            if (this.countdownTimer) window.clearInterval(this.countdownTimer);
            this.countdownTimer = null;
            this.countdownRunning = false;
        },

        resetCountdown() {
            this.pauseCountdown();
            this.countdownRemaining = this.countdownTotal;
            this.countdownFinished = false;
        },

        selectExercise(index) {
            if (index < 0 || index >= this.exercises.length || index === this.currentIndex) return;
            this.pauseCountdown();
            this.currentIndex = index;
            this.setupCountdown();
        },

        prevExercise() {
            this.selectExercise(this.currentIndex - 1);
        },

        nextExercise() {
            this.selectExercise(this.currentIndex + 1);
        },

        openFinish() {
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'finish-workout' }));
        },

        handleFinishSubmit() {
            this.loading = true;
            this.isFinishing = true;
        },
    };
}
