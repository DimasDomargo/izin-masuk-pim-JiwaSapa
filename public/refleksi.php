<?php
declare(strict_types=1);
$pageTitle = 'JiwaSapa — Refleksi Diri Mandiri';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
$initTes = trim((string) ($_GET['tes'] ?? ''));
?>
<script src="<?= $appUrl ?>/assets/js/modules/kuis_refleksi.js?v=3.0"></script>
<main class="view-anim" x-data="kuisRefleksiApp(<?= htmlspecialchars((string) json_encode($initTes), ENT_QUOTES, 'UTF-8') ?>)">
    <template x-if="!key">
        <div>
            <h2>Refleksi diri</h2>
            <p class="note">Pilih satu instrumen. Semua dihitung 100% di browsermu—jawabanmu tidak pernah dikirim atau disimpan ke server.</p>
            <div class="picker">
                <template x-for="(t, k) in quizzes" :key="k">
                    <button type="button" class="pick" :style="'--c:' + t.c" @click="start(k)">
                        <b x-text="t.n"></b>
                        <h3 x-text="t.d"></h3>
                        <p class="note" style="margin:0" x-text="t.q.length + ' pertanyaan · gratis tanpa login'"></p>
                    </button>
                </template>
            </div>
        </div>
    </template>

    <template x-if="key && !done">
        <div class="stage">
            <div class="orbwrap">
                <div class="orb" :style="'--h:' + hue"></div>
                <span class="small" style="margin-top:.9rem;display:block">Tarik napas pelan...</span>
            </div>
            <div>
                <div class="pbar"><i :style="'width:' + ((idx / currentQuiz.q.length) * 100) + '%'"></i></div>
                <p class="small" style="margin:0 0 .2rem" x-text="`${currentQuiz.n} · pertanyaan ${idx + 1} dari ${currentQuiz.q.length}`"></p>
                <p class="note" style="margin:0" x-text="currentQuiz.per"></p>
                <div class="q qin" x-text="currentQuiz.q[idx]"></div>
                <template x-for="(opt, oi) in currentQuiz.o" :key="oi">
                    <button type="button" class="opt" :class="sel === oi && 'sel'" @click="pick(oi)">
                        <kbd x-text="oi + 1"></kbd>
                        <span x-text="opt"></span>
                    </button>
                </template>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:.8rem">
                    <button type="button" class="chip" @click="prev()" :disabled="idx === 0">Kembali</button>
                    <span class="cheer" x-text="cheerText"></span>
                </div>
            </div>
        </div>
    </template>

    <template x-if="key && done">
        <div class="card qin" style="text-align:center;max-width:680px;margin:auto;padding:2rem 1.5rem">
            <h2 x-text="'Hasil ' + currentQuiz.n"></h2>
            <div class="ring" :style="'--rc:' + resultMeta.color + ';--p:' + (shown / currentQuiz.max) * 100">
                <div><span><span x-text="Math.round(shown)"></span><small x-text="'dari ' + currentQuiz.max"></small></span></div>
            </div>
            <h3 style="margin-top:1.1rem" x-text="'Tingkat: ' + resultMeta.label"></h3>
            <div class="scale">
                <template x-for="r in currentQuiz.r" :key="r[1]"><span :style="'background:' + r[2]"></span></template>
                <i class="mark" :style="'left:calc(' + Math.min((shown / currentQuiz.max) * 100, 98) + '% - 2px)'"></i>
            </div>
            <p class="small" style="display:flex;justify-content:space-between;margin:0 0 1.1rem">
                <template x-for="r in currentQuiz.r" :key="r[1]"><span x-text="r[1]"></span></template>
            </p>
            <p class="note" style="margin:1rem auto;max-width:52ch" x-text="resultMeta.tip"></p>
            <div x-show="resultMeta.crisis" class="alert" style="text-align:left">
                <strong>Butuh dukungan segera?</strong> Hubungi layanan krisis Kemenkes <strong>119 ext. 8</strong> atau darurat nasional <strong>112</strong> sekarang juga.
            </div>
            <p class="small"><em>Disclaimer: Hasil ini bersifat edukatif/reflektif dan bukan diagnosis klinis medis.</em></p>
            <div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap;margin-top:1.1rem">
                <a href="<?= $appUrl ?>/public/katalog.php" class="btn">Konsultasi dengan psikolog</a>
                <button type="button" class="btn ghost" @click="reset()">Coba tes lain</button>
            </div>
        </div>
    </template>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>