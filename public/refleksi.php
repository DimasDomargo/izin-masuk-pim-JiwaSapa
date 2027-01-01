<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/timezone.php';
$refRole = (string) ($_SESSION['user']['role'] ?? '');
if ($refRole === 'psikolog') {
    header('Location: jadwal.php');
    exit;
}
if ($refRole === 'admin') {
    header('Location: admin.php');
    exit;
}
$pageTitle = 'JiwaSapa — Refleksi Diri';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
$initTes = trim((string) ($_GET['tes'] ?? ''));
?>
<script src="<?= $appUrl ?>/assets/js/modules/kuis_refleksi.js?v=<?= $assetVer('assets/js/modules/kuis_refleksi.js') ?>"></script>
<main id="main-content" class="view-anim" style="padding-bottom:2rem;display:flex;flex-direction:column"
      x-data="kuisRefleksiApp(<?= htmlspecialchars((string) json_encode($initTes), ENT_QUOTES, 'UTF-8') ?>)">
    <template x-if="!key">
        <div style="flex:1;display:flex;flex-direction:column;justify-content:space-between;gap:1.25rem">
            <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:.8rem">
                <div>
                    <h2 style="margin-bottom:.25rem">Refleksi diri sejenak</h2>
                    <p class="note" style="margin:0;max-width:62ch">Pilih topik yang paling dekat dengan yang sedang kamu rasakan. Jawabanmu langsung dihitung di layar ini dan tidak pernah disimpan ke mana pun.</p>
                </div>
                <span class="tag">Gratis &bull; Tanpa perlu akun</span>
            </div>

            <div class="picker" style="margin-top:0;flex:1;align-items:stretch">
                <template x-for="(t, k) in quizzes" :key="k">
                    <button type="button" class="pick"
                            :style="'--c:' + t.c"
                            style="display:flex;flex-direction:column;justify-content:space-between;min-height:255px;padding:1.85rem 1.7rem"
                            @click="start(k)">
                        <div style="position:relative;z-index:1">
                            <b style="font-size:2rem;margin-bottom:.35rem" x-text="t.n"></b>
                            <h3 style="font-size:1.22rem;margin-bottom:.55rem" x-text="t.d"></h3>
                            <p class="note" style="margin:0;max-width:34ch"
                               x-text="k === 'gad'
                                   ? 'Membantu melihat seberapa sering rasa gugup, khawatir, atau gelisah muncul akhir-akhir ini.'
                                   : (k === 'phq'
                                       ? 'Membantu mengenali perubahan suasana hati, energi harian, minat, dan kualitas tidurmu.'
                                       : 'Membantu mengukur seberapa berat tekanan sehari-hari dan ruang kendali yang kamu rasakan.')"></p>
                        </div>
                        <div style="position:relative;z-index:1;display:flex;justify-content:space-between;align-items:center;margin-top:1.4rem;padding-top:.85rem;border-top:1px solid var(--line)">
                            <span class="small" x-text="t.q.length + ' pertanyaan · ±2 menit'"></span>
                            <strong style="font-size:.86rem;color:var(--c)">Mulai &rarr;</strong>
                        </div>
                    </button>
                </template>
            </div>

            <div class="grid-2" style="align-items:stretch">
                <div class="card" style="padding:1.3rem 1.45rem">
                    <h3 style="margin-bottom:.45rem">Cara kerjanya singkat</h3>
                    <p class="note" style="margin:0;line-height:1.75">
                        <strong>1.</strong> Pilih salah satu dari tiga kuesioner di atas.<br>
                        <strong>2.</strong> Jawab jujur sesuai apa yang kamu alami beberapa minggu terakhir.<br>
                        <strong>3.</strong> Lihat gambaran kondisimu beserta saran langkah ringan yang bisa dicoba.
                    </p>
                </div>
                <div class="card" style="padding:1.3rem 1.45rem;display:flex;flex-direction:column;justify-content:space-between">
                    <div>
                        <h3 style="margin-bottom:.45rem">Butuh teman bercerita langsung?</h3>
                        <p class="note" style="margin:0">Refleksi ini membantu mengenali perasaan awalmu, bukan pengganti obrolan atau pemeriksaan langsung dengan psikolog.</p>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-top:.95rem;padding-top:.75rem;border-top:1px solid var(--line)">
                        <span class="small">Kondisi darurat? Hubungi <strong>119 ext. 8</strong> / <strong>112</strong></span>
                        <a href="<?= $appUrl ?>/public/katalog.php" class="btn ghost sm">Lihat psikolog &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <template x-if="key && !done">
        <div class="stage" style="margin:auto 0">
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
                    <button type="button" class="chip" @click="prev()" :disabled="idx === 0">Sebelumnya</button>
                    <span class="cheer" x-text="cheerText"></span>
                </div>
            </div>
        </div>
    </template>

    <template x-if="key && done">
        <div class="card qin" style="text-align:center;max-width:680px;margin:auto;padding:2rem 1.5rem">
            <h2 x-text="'Gambaran Hasil ' + currentQuiz.n"></h2>
            <div class="ring" :style="'--rc:' + resultMeta.color + ';--p:' + (shown / currentQuiz.max) * 100">
                <div><span><span x-text="Math.round(shown)"></span><small x-text="'dari ' + currentQuiz.max"></small></span></div>
            </div>
            <h3 style="margin-top:1.1rem" x-text="'Rentang: ' + resultMeta.label"></h3>
            <div class="scale">
                <template x-for="r in currentQuiz.r" :key="r[1]"><span :style="'background:' + r[2]"></span></template>
                <i class="mark" :style="'left:calc(' + Math.min((shown / currentQuiz.max) * 100, 98) + '% - 2px)'"></i>
            </div>
            <p class="small" style="display:flex;justify-content:space-between;margin:0 0 1.1rem">
                <template x-for="r in currentQuiz.r" :key="r[1]"><span x-text="r[1]"></span></template>
            </p>
            <p class="note" style="margin:1rem auto;max-width:52ch" x-text="resultMeta.tip"></p>
            <div x-show="resultMeta.crisis" class="alert" style="text-align:left">
                <strong>Kamu nggak harus menanggung ini sendirian.</strong> Bila sedang dalam situasi mendesak, hubungi layanan krisis Kemenkes <strong>119 ext. 8</strong> atau darurat <strong>112</strong> sekarang juga.
            </div>
            <p class="small"><em>Catatan: Hasil ini membantu refleksi awal dan bukan diagnosis medis resmi.</em></p>
            <div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap;margin-top:1.1rem">
                <a href="<?= $appUrl ?>/public/katalog.php" class="btn">Ngobrol dengan psikolog</a>
                <button type="button" class="btn ghost" @click="reset()">Coba topik lain</button>
            </div>
        </div>
    </template>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
