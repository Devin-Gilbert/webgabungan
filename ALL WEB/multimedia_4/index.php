<?php
session_start();

// =============================================================================
// 1. DAFTAR TARGET (id => label Indonesia, emoji, petunjuk, kata kunci MobileNet)
// =============================================================================
$daftar_target = [
    'kucing'   => ['label' => 'Kucing',           'emoji' => '🐱', 'hint' => 'Hewan berkumis yang suka mengeong.',
                   'keywords' => ['tabby', 'tiger cat', 'persian cat', 'siamese cat', 'egyptian cat', 'cat']],
    'anjing'   => ['label' => 'Anjing',           'emoji' => '🐶', 'hint' => 'Sahabat manusia yang suka menggonggong.',
                   'keywords' => ['dog', 'retriever', 'terrier', 'shepherd', 'beagle', 'pug', 'chihuahua', 'poodle', 'husky',
                                  'spaniel', 'collie', 'corgi', 'pomeranian', 'bulldog', 'boxer', 'dalmatian', 'rottweiler',
                                  'malinois', 'doberman', 'hound']],
    'pisang'   => ['label' => 'Pisang',           'emoji' => '🍌', 'hint' => 'Buah berkulit kuning, kera menyukainya.',
                   'keywords' => ['banana']],
    'mobil'    => ['label' => 'Mobil',            'emoji' => '🏎️', 'hint' => 'Kendaraan roda empat. Mobil mainan juga boleh.',
                   'keywords' => ['sports car', 'racer', 'race car', 'convertible', 'cab', 'limousine', 'minivan', 'jeep',
                                  'beach wagon', 'pickup', 'car wheel']],
    'cangkir'  => ['label' => 'Cangkir Kopi',     'emoji' => '☕', 'hint' => 'Wadah minuman panas berpegangan.',
                   'keywords' => ['coffee mug', 'cup', 'espresso', 'coffeepot']],
    'laptop'   => ['label' => 'Laptop',           'emoji' => '💻', 'hint' => 'Komputer lipat yang bisa dibawa ke mana saja.',
                   'keywords' => ['laptop', 'notebook', 'desktop computer']],
    'gitar'    => ['label' => 'Gitar',            'emoji' => '🎸', 'hint' => 'Alat musik petik berdawai enam.',
                   'keywords' => ['acoustic guitar', 'electric guitar']],
    'hp'       => ['label' => 'Handphone',        'emoji' => '📱', 'hint' => 'Mungkin sedang kamu pegang sekarang.',
                   'keywords' => ['cellular telephone', 'cell phone', 'hand-held computer', 'ipod']],
    'botol'    => ['label' => 'Botol Minum',      'emoji' => '🧴', 'hint' => 'Tempat air agar tidak dehidrasi.',
                   'keywords' => ['water bottle', 'water jug', 'pop bottle', 'bottle']],
    'ransel'   => ['label' => 'Ransel',           'emoji' => '🎒', 'hint' => 'Dipakai di punggung ke sekolah atau kampus.',
                   'keywords' => ['backpack', 'knapsack', 'rucksack']],
    'payung'   => ['label' => 'Payung',           'emoji' => '☂️', 'hint' => 'Pelindung dari hujan dan panas.',
                   'keywords' => ['umbrella']],
    'jam'      => ['label' => 'Jam',              'emoji' => '⌚', 'hint' => 'Menunjukkan waktu, di tangan atau di dinding.',
                   'keywords' => ['digital watch', 'stopwatch', 'analog clock']],
    'kacamata' => ['label' => 'Kacamata Hitam',   'emoji' => '🕶️', 'hint' => 'Menahan silau saat siang terik.',
                   'keywords' => ['sunglasses', 'sunglass']],
    'pizza'    => ['label' => 'Pizza',            'emoji' => '🍕', 'hint' => 'Bundar, bertabur keju, berasal dari Italia.',
                   'keywords' => ['pizza']],
    'sepatu'   => ['label' => 'Sepatu / Sandal',  'emoji' => '👟', 'hint' => 'Alas kaki, apa pun jenisnya.',
                   'keywords' => ['running shoe', 'sandal', 'loafer', 'clog', 'boot']],
];

function pilih_target(array $daftar, ?string $kecuali = null): string
{
    $kunci = array_keys($daftar);
    if ($kecuali !== null && count($kunci) > 1) {
        $kunci = array_values(array_diff($kunci, [$kecuali]));
    }
    return $kunci[array_rand($kunci)];
}

function peringkat(int $skor): string
{
    if ($skor >= 250) return 'Master Visi';
    if ($skor >= 100) return 'Mata Elang';
    if ($skor >= 30)  return 'Pemburu';
    return 'Pemula';
}

// =============================================================================
// 2. STATE GAME (SESSION)
// =============================================================================
if (isset($_GET['restart'])) {
    $_SESSION = [];
    header('Location: index.php');
    exit;
}

$_SESSION += ['skor' => 0, 'streak' => 0, 'streak_terbaik' => 0, 'ronde' => 1, 'riwayat' => []];

if (isset($_GET['skip']) || !isset($_SESSION['target_id']) || !isset($daftar_target[$_SESSION['target_id']])) {
    $_SESSION['target_id'] = pilih_target($daftar_target, $_SESSION['target_id'] ?? null);
    if (isset($_GET['skip'])) {
        header('Location: index.php');
        exit;
    }
}

// =============================================================================
// 3. VALIDASI JAWABAN (POST) -> simpan hasil ke session -> redirect (PRG)
// =============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ai_predictions'])) {
    $target_id = $_SESSION['target_id'];
    $target    = $daftar_target[$target_id];

    // Bersihkan data dari browser (jangan percaya input client)
    $mentah = json_decode($_POST['ai_predictions'], true);
    $prediksi = [];
    if (is_array($mentah)) {
        foreach (array_slice($mentah, 0, 3) as $p) {
            if (!is_array($p) || !isset($p['className'], $p['probability'])) continue;
            $prediksi[] = [
                'nama' => mb_substr(strtolower(trim((string) $p['className'])), 0, 120),
                'conf' => max(0, min(100, (int) round((float) $p['probability'] * 100))),
            ];
        }
    }

    $flash = ['status' => 'warning', 'judul' => 'Objek tidak dikenali',
              'pesan' => 'AI belum menemukan objek yang jelas. Coba foto dengan cahaya lebih terang.',
              'prediksi' => $prediksi, 'poin' => 0, 'target' => $target['label'], 'emoji' => $target['emoji']];

    if (!empty($prediksi)) {
        // Cocok jika salah satu dari 3 tebakan teratas memuat kata kunci target
        $cocok = null;
        foreach ($prediksi as $p) {
            foreach ($target['keywords'] as $kw) {
                if ($p['conf'] >= 10 && preg_match('/\b' . preg_quote($kw, '/') . '\b/u', $p['nama'])) {
                    $cocok = $p;
                    break 2;
                }
            }
        }

        if ($cocok) {
            $poin = 10 + intdiv($cocok['conf'], 10) + min($_SESSION['streak'], 5) * 2;
            $_SESSION['skor']  += $poin;
            $_SESSION['streak']++;
            $_SESSION['streak_terbaik'] = max($_SESSION['streak_terbaik'], $_SESSION['streak']);
            $_SESSION['ronde']++;
            array_unshift($_SESSION['riwayat'], ['label' => $target['label'], 'emoji' => $target['emoji'], 'ok' => true, 'poin' => $poin]);

            $flash = ['status' => 'success', 'judul' => 'Berhasil!',
                      'pesan' => 'AI mendeteksi ' . $target['label'] . ' dengan keyakinan ' . $cocok['conf'] . '%.',
                      'prediksi' => $prediksi, 'poin' => $poin, 'target' => $target['label'], 'emoji' => $target['emoji']];

            // Target baru untuk ronde berikutnya
            $_SESSION['target_id'] = pilih_target($daftar_target, $target_id);
        } else {
            $_SESSION['streak'] = 0;
            array_unshift($_SESSION['riwayat'], ['label' => $target['label'], 'emoji' => $target['emoji'], 'ok' => false, 'poin' => 0]);

            $flash = ['status' => 'danger', 'judul' => 'Belum tepat',
                      'pesan' => 'Gambar terbaca sebagai "' . $prediksi[0]['nama'] . '", sedangkan misinya ' . $target['label'] . '. Coba lagi.',
                      'prediksi' => $prediksi, 'poin' => 0, 'target' => $target['label'], 'emoji' => $target['emoji']];
        }
        $_SESSION['riwayat'] = array_slice($_SESSION['riwayat'], 0, 5);
    }

    $_SESSION['flash'] = $flash;
    header('Location: index.php');
    exit;
}

// Ambil pesan hasil sekali pakai
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$target_id    = $_SESSION['target_id'];
$target       = $daftar_target[$target_id];
$skor         = (int) $_SESSION['skor'];
$streak       = (int) $_SESSION['streak'];
$streak_best  = (int) $_SESSION['streak_terbaik'];
$ronde        = (int) $_SESSION['ronde'];
$riwayat      = $_SESSION['riwayat'];

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemburu Objek – Game AI Vision</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Pustaka AI TensorFlow.js & MobileNet -->
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow-models/mobilenet"></script>

    <style>
        :root {
            --bg: #eef2f8;
            --surface: #ffffff;
            --surface-2: #f4f7fc;
            --ink: #14213d;
            --muted: #5b6785;
            --line: #d9e0ee;
            --brand: #2f5bff;
            --brand-ink: #ffffff;
            --gold: #f5b800;
            --ok: #12805c;     --ok-bg: #e2f6ee;
            --bad: #b4232c;    --bad-bg: #fde8e9;
            --warn: #8a5a00;   --warn-bg: #fff3d6;
            --radius: 18px;
            --shadow: 0 1px 2px rgba(20, 33, 61, .06), 0 8px 24px rgba(20, 33, 61, .06);
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0d1424;
                --surface: #162038;
                --surface-2: #1d2a47;
                --ink: #eaf0ff;
                --muted: #9aa8c9;
                --line: #2a3a5e;
                --brand: #6f8dff;
                --brand-ink: #0d1424;
                --gold: #ffc933;
                --ok: #5fd4a6;  --ok-bg: #12352b;
                --bad: #ff8a91; --bad-bg: #3b1a1f;
                --warn: #ffd37a; --warn-bg: #3a2d10;
                --shadow: none;
            }
        }

        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font-family: 'Figtree', system-ui, -apple-system, 'Segoe UI', sans-serif;
            font-size: 16px;
            line-height: 1.55;
        }
        h1, h2, h3 { font-family: 'Bricolage Grotesque', 'Figtree', system-ui, sans-serif; margin: 0; line-height: 1.1; }
        .wrap { max-width: 720px; margin: 0 auto; padding: 28px 16px 56px; }

        /* ---------- Header & statistik ---------- */
        header.top { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
        header.top h1 { font-size: clamp(1.7rem, 5vw, 2.3rem); font-weight: 800; letter-spacing: -0.02em; }
        header.top p { margin: 6px 0 0; color: var(--muted); font-size: .95rem; }
        .status-chip {
            display: inline-flex; align-items: center; gap: 8px;
            font-size: .85rem; font-weight: 600; padding: 6px 12px; border-radius: 999px;
            background: var(--surface); border: 1px solid var(--line); color: var(--muted);
        }
        .status-chip i { width: 8px; height: 8px; border-radius: 50%; background: var(--gold); display: block; }
        .status-chip.ready i { background: var(--ok); }
        .status-chip.error i { background: var(--bad); }
        .status-chip:not(.ready):not(.error) i { animation: blink 1s infinite; }
        @keyframes blink { 50% { opacity: .25; } }

        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 18px; }
        .stat { background: var(--surface); border: 1px solid var(--line); border-radius: 14px; padding: 12px 14px; box-shadow: var(--shadow); }
        .stat b { display: block; font-family: 'Bricolage Grotesque', sans-serif; font-size: 1.55rem; line-height: 1.1; }
        .stat span { font-size: .8rem; color: var(--muted); }
        .stat.rank b { font-size: 1.05rem; padding-top: 6px; }
        @media (max-width: 520px) { .stats { grid-template-columns: repeat(2, 1fr); } }

        /* ---------- Kartu misi (bingkai bidik kamera) ---------- */
        .card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow); padding: 22px; margin-bottom: 18px; }
        .mission { display: grid; grid-template-columns: auto 1fr; gap: 22px; align-items: center; }
        .viewfinder { position: relative; width: 128px; height: 128px; display: grid; place-items: center; font-size: 3.6rem; background: var(--surface-2); border-radius: 10px; }
        .viewfinder::before, .viewfinder::after, .viewfinder span::before, .viewfinder span::after {
            content: ''; position: absolute; width: 22px; height: 22px; border: 0 solid var(--brand);
        }
        .viewfinder::before { top: -6px; left: -6px; border-width: 4px 0 0 4px; border-top-left-radius: 8px; }
        .viewfinder::after { top: -6px; right: -6px; border-width: 4px 4px 0 0; border-top-right-radius: 8px; }
        .viewfinder span::before { bottom: -6px; left: -6px; border-width: 0 0 4px 4px; border-bottom-left-radius: 8px; }
        .viewfinder span::after { bottom: -6px; right: -6px; border-width: 0 4px 4px 0; border-bottom-right-radius: 8px; }
        .viewfinder.snap { animation: snap .6s ease-out; }
        @keyframes snap { 0% { transform: scale(1.12); } 100% { transform: scale(1); } }
        .viewfinder.snap::before, .viewfinder.snap::after, .viewfinder.snap span::before, .viewfinder.snap span::after { border-color: var(--ok); }

        .mission h2 { font-size: clamp(1.7rem, 5vw, 2.2rem); font-weight: 800; letter-spacing: -0.01em; }
        .mission .sub { color: var(--muted); font-size: .9rem; margin: 6px 0 14px; }
        .mission code { background: var(--surface-2); border: 1px solid var(--line); padding: 1px 7px; border-radius: 6px; font-size: .85em; }
        .hint { margin: 0 0 14px; font-size: .95rem; }
        .hint[hidden] { display: none; }
        .row { display: flex; flex-wrap: wrap; gap: 8px; }
        @media (max-width: 520px) {
            .mission { grid-template-columns: 1fr; justify-items: start; }
        }

        /* ---------- Tombol ---------- */
        .btn {
            font: inherit; font-weight: 600; font-size: .92rem; cursor: pointer; text-decoration: none;
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 9px 14px; border-radius: 10px; border: 1px solid var(--line);
            background: var(--surface); color: var(--ink); transition: background .15s, border-color .15s;
        }
        .btn:hover { background: var(--surface-2); border-color: var(--muted); }
        .btn.primary { background: var(--brand); border-color: var(--brand); color: var(--brand-ink); width: 100%; padding: 14px; font-size: 1rem; }
        .btn.primary:hover { filter: brightness(1.08); }
        .btn:disabled { opacity: .45; cursor: not-allowed; filter: none; }
        .btn:focus-visible, .drop:focus-visible { outline: 3px solid var(--brand); outline-offset: 2px; }

        /* ---------- Area unggah ---------- */
        .drop {
            display: block; position: relative; text-align: center; cursor: pointer;
            border: 2px dashed var(--line); border-radius: 14px; padding: 26px 16px;
            background: var(--surface-2); transition: border-color .15s, background .15s;
        }
        .drop:hover, .drop.over { border-color: var(--brand); background: color-mix(in srgb, var(--brand) 8%, var(--surface-2)); }
        .drop input { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
        .drop strong { display: block; font-size: 1.05rem; }
        .drop small { color: var(--muted); }
        .drop .ico { font-size: 2rem; display: block; margin-bottom: 4px; }

        .preview-box { position: relative; display: none; margin-top: 14px; border-radius: 14px; overflow: hidden; background: #000; }
        .preview-box.show { display: block; }
        .preview-box img { display: block; width: 100%; max-height: 320px; object-fit: contain; }
        .scan { position: absolute; left: 0; right: 0; height: 3px; background: var(--brand); box-shadow: 0 0 18px 4px var(--brand); top: 0; display: none; }
        .preview-box.busy .scan { display: block; animation: scan 1.4s ease-in-out infinite alternate; }
        .preview-box.busy::after { content: ''; position: absolute; inset: 0; background: rgba(20, 33, 61, .25); }
        @keyframes scan { to { top: calc(100% - 3px); } }

        /* ---------- Hasil tebakan AI ---------- */
        .preds { margin: 14px 0 0; padding: 0; list-style: none; display: grid; gap: 10px; }
        .pred .meta { display: flex; justify-content: space-between; gap: 12px; font-size: .9rem; margin-bottom: 4px; }
        .pred .meta span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pred .meta span:last-child { font-weight: 700; }
        .bar { height: 8px; border-radius: 99px; background: var(--surface-2); overflow: hidden; }
        .bar i { display: block; height: 100%; background: var(--brand); border-radius: 99px; transition: width .6s cubic-bezier(.2, .8, .2, 1); }
        .pred.top .bar i { background: var(--gold); }
        .preds-title { margin: 18px 0 0; font-size: .9rem; color: var(--muted); font-weight: 600; }
        #live_preds[hidden] { display: none; }
        #submit_btn { margin-top: 16px; }

        /* ---------- Kartu hasil ---------- */
        .result { border-radius: var(--radius); padding: 20px 22px; margin-bottom: 18px; border: 1px solid transparent; }
        .result h3 { font-size: 1.35rem; margin-bottom: 4px; }
        .result p { margin: 0; }
        .result.success { background: var(--ok-bg); color: var(--ok); border-color: color-mix(in srgb, var(--ok) 30%, transparent); }
        .result.danger  { background: var(--bad-bg); color: var(--bad); border-color: color-mix(in srgb, var(--bad) 30%, transparent); }
        .result.warning { background: var(--warn-bg); color: var(--warn); border-color: color-mix(in srgb, var(--warn) 30%, transparent); }
        .result .points { display: inline-block; margin-top: 10px; font-weight: 700; background: var(--gold); color: #14213d; padding: 3px 12px; border-radius: 99px; }
        .result .bar { background: color-mix(in srgb, currentColor 15%, transparent); }
        .result .bar i { background: currentColor; }
        .result .pred .meta { color: var(--ink); }

        /* ---------- Riwayat ---------- */
        .history h3 { font-size: 1.1rem; margin-bottom: 10px; }
        .history ul { list-style: none; margin: 0; padding: 0; }
        .history li { display: flex; align-items: center; gap: 10px; padding: 8px 0; border-top: 1px solid var(--line); font-size: .95rem; }
        .history li:first-child { border-top: 0; }
        .tag { margin-left: auto; font-weight: 700; font-size: .85rem; padding: 2px 10px; border-radius: 99px; }
        .tag.ok { background: var(--ok-bg); color: var(--ok); }
        .tag.no { background: var(--bad-bg); color: var(--bad); }
        .empty { color: var(--muted); margin: 0; font-size: .95rem; }

        footer { text-align: center; color: var(--muted); font-size: .85rem; margin-top: 8px; }
        footer a { color: var(--muted); }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body>
<main class="wrap">

    <header class="top">
        <div>
            <h1>Pemburu Objek</h1>
            <p>Temukan benda sesuai misi, foto, lalu biarkan AI menilainya.</p>
        </div>
        <span class="status-chip" id="model_chip" role="status"><i></i><span id="model_text">Memuat model AI…</span></span>
    </header>

    <!-- Statistik -->
    <section class="stats" aria-label="Statistik permainan">
        <div class="stat"><b><?= $skor ?></b><span>Skor</span></div>
        <div class="stat"><b><?= $streak ?></b><span>Berturut-turut (terbaik <?= $streak_best ?>)</span></div>
        <div class="stat"><b><?= $ronde ?></b><span>Ronde</span></div>
        <div class="stat rank"><b><?= e(peringkat($skor)) ?></b><span>Peringkat</span></div>
    </section>

    <!-- Hasil ronde sebelumnya -->
    <?php if ($flash): ?>
        <section class="result <?= e($flash['status']) ?>" aria-live="polite">
            <h3><?= e($flash['judul']) ?></h3>
            <p><?= e($flash['pesan']) ?></p>
            <?php if ($flash['poin'] > 0): ?><span class="points">+<?= (int) $flash['poin'] ?> poin</span><?php endif; ?>
            <?php if (!empty($flash['prediksi'])): ?>
                <ul class="preds">
                    <?php foreach ($flash['prediksi'] as $p): ?>
                        <li class="pred">
                            <div class="meta"><span><?= e($p['nama']) ?></span><span><?= (int) $p['conf'] ?>%</span></div>
                            <div class="bar"><i style="width: <?= (int) $p['conf'] ?>%"></i></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- Misi -->
    <section class="card mission" aria-labelledby="misi_judul">
        <div class="viewfinder <?= ($flash && $flash['status'] === 'success') ? 'snap' : '' ?>" aria-hidden="true">
            <?= e($target['emoji']) ?><span></span>
        </div>
        <div>
            <div class="sub">Misi ronde <?= $ronde ?></div>
            <h2 id="misi_judul"><?= e($target['label']) ?></h2>
            <div class="sub">Kata kunci AI: <code><?= e($target['keywords'][0]) ?></code></div>
            <p class="hint" id="hint_text" hidden><?= e($target['hint']) ?></p>
            <div class="row">
                <button type="button" class="btn" id="hint_btn">💡 Petunjuk</button>
                <a class="btn" href="index.php?skip=1">🔀 Ganti misi</a>
            </div>
        </div>
    </section>

    <!-- Unggah & periksa -->
    <section class="card">
        <form id="game_form" action="index.php" method="POST">
            <label class="drop" id="drop" for="image_input">
                <span class="ico">📷</span>
                <strong>Pilih, seret, atau tempel foto objek</strong>
                <small>JPG, PNG, atau WebP (maks. 10 MB). Di HP, kamera langsung terbuka.</small>
                <input type="file" id="image_input" accept="image/*">
            </label>

            <div class="preview-box" id="preview_box">
                <img id="preview" src="" alt="Pratinjau foto yang diunggah">
                <div class="scan"></div>
            </div>

            <div id="live_preds" hidden>
                <p class="preds-title">Tebakan AI</p>
                <ul class="preds" id="pred_list"></ul>
            </div>

            <input type="hidden" name="ai_predictions" id="ai_predictions">

            <button type="submit" class="btn primary" id="submit_btn" disabled>Periksa dengan AI</button>
        </form>
    </section>

    <!-- Riwayat -->
    <section class="card history" aria-labelledby="riwayat_judul">
        <h3 id="riwayat_judul">Riwayat terakhir</h3>
        <?php if (empty($riwayat)): ?>
            <p class="empty">Belum ada percobaan. Foto benda pertamamu!</p>
        <?php else: ?>
            <ul>
                <?php foreach ($riwayat as $r): ?>
                    <li>
                        <span aria-hidden="true"><?= e($r['emoji']) ?></span>
                        <span><?= e($r['label']) ?></span>
                        <?php if ($r['ok']): ?>
                            <span class="tag ok">+<?= (int) $r['poin'] ?> poin</span>
                        <?php else: ?>
                            <span class="tag no">Meleset</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <footer>
        Praktikum Minggu ke-5: AI di sisi klien + PHP session ·
        <a href="index.php?restart=1" onclick="return confirm('Mulai ulang permainan? Skor akan direset.');">Mulai ulang</a>
    </footer>
</main>

<script>
    // ---------- Elemen ----------
    const input     = document.getElementById('image_input');
    const drop      = document.getElementById('drop');
    const preview   = document.getElementById('preview');
    const box       = document.getElementById('preview_box');
    const predList  = document.getElementById('pred_list');
    const livePreds = document.getElementById('live_preds');
    const hidden    = document.getElementById('ai_predictions');
    const submitBtn = document.getElementById('submit_btn');
    const chip      = document.getElementById('model_chip');
    const chipText  = document.getElementById('model_text');
    const form      = document.getElementById('game_form');

    let model = null;
    let pendingFile = null;
    let objectUrl = null;

    // ---------- Petunjuk ----------
    document.getElementById('hint_btn').addEventListener('click', () => {
        document.getElementById('hint_text').hidden = false;
    });

    // ---------- Muat model ----------
    async function loadModel() {
        try {
            model = await mobilenet.load();
            chip.classList.add('ready');
            chipText.textContent = 'Model AI siap';
            console.log('Model AI MobileNet siap!');
            if (pendingFile) analyze(pendingFile);
        } catch (err) {
            console.error(err);
            chip.classList.add('error');
            chipText.textContent = 'Gagal memuat model. Periksa internet.';
        }
    }
    loadModel();

    // ---------- Pemilihan file ----------
    input.addEventListener('change', () => { if (input.files[0]) analyze(input.files[0]); });

    ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('over'); }));
    drop.addEventListener('drop', e => {
        const f = e.dataTransfer.files[0];
        if (f) analyze(f);
    });
    document.addEventListener('paste', e => {
        const f = [...(e.clipboardData?.files || [])].find(x => x.type.startsWith('image/'));
        if (f) analyze(f);
    });

    // ---------- Analisis gambar ----------
    async function analyze(file) {
        if (!file.type.startsWith('image/')) { alert('File harus berupa gambar.'); return; }
        if (file.size > 10 * 1024 * 1024) { alert('Ukuran gambar maksimal 10 MB.'); return; }

        submitBtn.disabled = true;
        hidden.value = '';
        livePreds.hidden = true;

        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = URL.createObjectURL(file);
        preview.src = objectUrl;
        box.classList.add('show', 'busy');

        if (!model) {            // model belum siap: antre, jalankan otomatis nanti
            pendingFile = file;
            submitBtn.textContent = 'Menunggu model AI…';
            return;
        }
        pendingFile = null;
        submitBtn.textContent = 'AI sedang membaca gambar…';

        try {
            await preview.decode();
            const predictions = await model.classify(preview, 3);
            renderPredictions(predictions);

            if (predictions.length > 0) {
                hidden.value = JSON.stringify(predictions);
                submitBtn.disabled = false;
            }
        } catch (err) {
            console.error(err);
            alert('Gambar tidak bisa dibaca. Coba foto lain.');
        } finally {
            box.classList.remove('busy');
            submitBtn.textContent = 'Periksa dengan AI';
        }
    }

    function renderPredictions(list) {
        predList.replaceChildren();
        list.forEach((p, i) => {
            const pct = Math.round(p.probability * 100);
            const li = document.createElement('li');
            li.className = 'pred' + (i === 0 ? ' top' : '');

            const meta = document.createElement('div');
            meta.className = 'meta';
            const name = document.createElement('span');
            name.textContent = p.className;
            const val = document.createElement('span');
            val.textContent = pct + '%';
            meta.append(name, val);

            const bar = document.createElement('div');
            bar.className = 'bar';
            const fill = document.createElement('i');
            fill.style.width = '0%';
            bar.appendChild(fill);

            li.append(meta, bar);
            predList.appendChild(li);
            requestAnimationFrame(() => requestAnimationFrame(() => { fill.style.width = pct + '%'; }));
        });
        livePreds.hidden = list.length === 0;
    }

    // Cegah kirim ganda
    form.addEventListener('submit', () => {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Memeriksa…';
    });
</script>
</body>
</html>