window.kuisRefleksiApp = function (initialKey = '') {
    const O4_FREQ = ['Tidak pernah', 'Beberapa hari', 'Lebih dari separuh waktu', 'Hampir setiap hari'];
    const O5_PSS  = ['Tidak pernah', 'Hampir tidak pernah', 'Kadang-kadang', 'Cukup sering', 'Sangat sering'];

    const QUIZZES = {
        gad: {
            n: 'GAD-7', d: 'Kecemasan', c: 'var(--pri)', max: 21, o: O4_FREQ,
            per: 'Dalam 2 minggu terakhir, seberapa sering kamu terganggu oleh hal berikut?',
            q: [
                'Merasa gugup, cemas, atau tegang',
                'Tidak mampu menghentikan atau mengendalikan rasa khawatir',
                'Terlalu banyak mengkhawatirkan berbagai hal',
                'Sulit untuk merasa rileks',
                'Sangat gelisah sehingga sulit duduk tenang',
                'Mudah merasa kesal atau tersinggung',
                'Merasa takut seolah-olah sesuatu yang buruk akan terjadi'
            ],
            r: [[4, 'Minimal', '#48a999'], [9, 'Ringan', '#e8b949'], [14, 'Sedang', '#e59f5b'], [21, 'Berat', '#d97757']]
        },
        phq: {
            n: 'PHQ-9', d: 'Depresi', c: 'var(--accent)', max: 27, o: O4_FREQ,
            per: 'Dalam 2 minggu terakhir, seberapa sering kamu merasakan hal berikut?',
            q: [
                'Kurang berminat atau bergairah dalam melakukan apapun',
                'Merasa murung, sedih, atau putus asa',
                'Sulit tidur, mudah terbangun, atau terlalu banyak tidur',
                'Merasa lelah atau kurang bertenaga',
                'Kurang nafsu makan atau terlalu banyak makan',
                'Merasa buruk tentang diri sendiri atau merasa gagal',
                'Sulit berkonsentrasi saat membaca atau bekerja',
                'Bergerak/berbicara sangat lambat atau justru sangat gelisah',
                'Pikiran bahwa lebih baik mati atau melukai diri sendiri'
            ],
            r: [[4, 'Minimal', '#48a999'], [9, 'Ringan', '#e8b949'], [14, 'Sedang', '#e59f5b'], [19, 'Cukup Berat', '#d97757'], [27, 'Berat', '#a23b34']]
        },
        pss: {
            n: 'PSS-10', d: 'Stres', c: 'var(--amber-ink)', max: 40, o: O5_PSS, rev: [3, 4, 6, 7],
            per: 'Dalam sebulan terakhir, seberapa sering kamu merasakan hal berikut?',
            q: [
                'Kesal karena sesuatu yang terjadi tak terduga',
                'Merasa tidak mampu mengendalikan hal-hal penting dalam hidup',
                'Merasa gugup dan stres',
                'Yakin dengan kemampuanmu menangani masalah pribadi',
                'Merasa segala sesuatu berjalan sesuai harapan',
                'Merasa tidak sanggup menyelesaikan semua yang harus dikerjakan',
                'Mampu mengendalikan rasa kesal dalam hidup',
                'Merasa berada di atas segala sesuatu',
                'Marah karena hal-hal di luar kendalimu',
                'Merasa kesulitan menumpuk begitu tinggi hingga tak teratasi'
            ],
            r: [[13, 'Rendah', '#48a999'], [26, 'Sedang', '#e8b949'], [40, 'Tinggi', '#d97757']]
        }
    };

    const TIPS = [
        'Kondisimu terlihat stabil saat ini. Pertahankan rutinitas tidur, gerak badan, dan waktu istirahat.',
        'Ada beberapa sinyal yang layak diperhatikan. Coba atur jeda harian dan catat perasaanmu di jurnal mood.',
        'Gejalanya cukup terasa dalam keseharian. Berbicara dengan psikolog dapat membantumu menemukan strategi yang tepat.',
        'Gejalanya terasa berat. Sangat disarankan segera menjadwalkan sesi bersama psikolog atau tenaga profesional.'
    ];
    const CHEERS = ['Mulai yang bagus', 'Jawab sejujurnya, tidak ada nilai benar atau salah', 'Pelan-pelan, kamu sudah di jalur', 'Separuh jalan, lanjut ya', 'Sedikit lagi selesai', 'Pertanyaan terakhir'];

    return {
        quizzes: QUIZZES,
        key: QUIZZES[initialKey] ? initialKey : '',
        idx: 0,
        answers: [],
        done: false,
        sel: null,
        shown: 0,

        init() {
            window.addEventListener('keydown', (e) => {
                if (!this.key || this.done) return;
                const n = Number(e.key) - 1;
                if (this.currentQuiz && this.currentQuiz.o[n] !== undefined) this.pick(n);
            });
        },
        get currentQuiz() { return this.quizzes[this.key] || null; },
        get hue() {
            if (!this.currentQuiz) return 185;
            const sum = this.answers.reduce((a, b) => a + b, 0);
            return 185 - Math.min(1, sum / (this.idx || 1) / (this.currentQuiz.o.length - 1)) * 155;
        },
        get cheerText() {
            if (!this.currentQuiz) return '';
            return CHEERS[Math.min(5, Math.floor((this.idx / this.currentQuiz.q.length) * 6))];
        },
        get score() {
            if (!this.currentQuiz) return 0;
            const rev = this.currentQuiz.rev || [];
            return this.answers.reduce((s, v, i) => s + (rev.includes(i) ? 4 - v : v), 0);
        },
        get resultMeta() {
            if (!this.currentQuiz) return { label: '', color: '#1f7a83', tip: '', crisis: false };
            const sc = this.score;
            const ci = this.currentQuiz.r.findIndex(r => sc <= r[0]);
            const cat = this.currentQuiz.r[Math.max(0, ci)];
            const lv = Math.min(3, Math.round((Math.max(0, ci) / (this.currentQuiz.r.length - 1)) * 3));
            return { label: cat[1], color: cat[2], tip: TIPS[lv], crisis: this.key === 'phq' && (this.answers[8] || 0) > 0 };
        },
        start(k) {
            this.key = k;
            this.idx = 0;
            this.answers = [];
            this.done = false;
            this.shown = 0;
        },
        pick(val) {
            if (this.sel !== null) return;
            this.sel = val;
            setTimeout(() => { this.sel = null; this.advance(val); }, 360);
        },
        advance(val) {
            if (!this.key) return;
            this.answers[this.idx] = val;
            if (this.idx + 1 >= this.currentQuiz.q.length) {
                this.done = true;
                const iv = setInterval(() => {
                    this.shown = Math.min(this.score, this.shown + Math.max(1, this.score / 25));
                    if (this.shown >= this.score) clearInterval(iv);
                }, 30);
            } else {
                this.idx++;
            }
        },
        prev() {
            if (this.idx > 0) this.answers.length = --this.idx;
        },
        reset() {
            this.key = '';
            this.idx = 0;
            this.answers = [];
            this.done = false;
        }
    };
};