<?php
// Inisialisasi variabel hasil
$result = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetUrl = trim($_POST['url'] ?? '');

    // Validasi URL sederhana: tambahkan https:// jika tidak ada skema
    if (!preg_match("~^[a-z][a-z0-9+.-]*://~i", $targetUrl)) {
        $targetUrl = "https://" . $targetUrl;
    }

    $parsedUrl = parse_url($targetUrl);
    $scheme    = strtolower($parsedUrl['scheme'] ?? '');
    $domain    = $parsedUrl['host'] ?? '';
    $port      = $parsedUrl['port'] ?? ($scheme === 'https' ? 443 : 80);

    if (!in_array($scheme, ['http', 'https'], true)) {
        // Hanya http/https yang diizinkan (tolak ftp://, file://, dll)
        $error = "Hanya URL http:// atau https:// yang diizinkan.";
    } elseif (!$domain) {
        $error = "Domain tidak valid. Silakan masukkan URL yang benar.";
    } elseif ($port < 1 || $port > 65535) {
        $error = "Port tidak valid.";
    } else {
        // Resolusi DNS -> gethostbyname mengembalikan input itu sendiri jika gagal
        $ip = filter_var($domain, FILTER_VALIDATE_IP) ? $domain : gethostbyname($domain);

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $error = "Domain tidak dapat di-resolve (DNS gagal).";
        } elseif (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            // Proteksi SSRF: tolak IP private / reserved (localhost, 192.168.x.x, 169.254.x.x, dst)
            $error = "Alamat IP private/reserved tidak diizinkan untuk dipindai.";
        } else {
            // --- 1. DETEKSI JARINGAN (IP & Latensi) ---
            // Ukur latensi menggunakan fsockopen ke IP yang sudah divalidasi
            $startTime  = microtime(true);
            $connection = @fsockopen($ip, $port, $errno, $errstr, 2);
            $latency    = 0;

            if ($connection) {
                $latency = round((microtime(true) - $startTime) * 1000, 2); // dalam milidetik (ms)
                fclose($connection);
            } else {
                $latency = -1; // Timeout / Gagal terhubung
            }

            // --- 2. DETEKSI HARDWARE & SERVER (Header Fingerprinting) ---
            $ch = curl_init($targetUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HEADER, true);
            curl_setopt($ch, CURLOPT_NOBODY, true); // Hanya ambil header agar cepat
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false); // Cegah redirect ke alamat internal
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
            curl_setopt($ch, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
            // Pakai IP yang sudah divalidasi (cegah DNS rebinding)
            curl_setopt($ch, CURLOPT_RESOLVE, ["$domain:$port:$ip"]);
            $headersResponse = curl_exec($ch);
            $curlInfo        = curl_getinfo($ch);
            curl_close($ch);

            $httpCode = $curlInfo['http_code'] ?? 0;

            // Ekstrak Server Software dari Header
            $serverSoftware = 'Unknown / Hidden';
            if (is_string($headersResponse) && preg_match('/^Server:\s*(.*)$/mi', $headersResponse, $matches)) {
                $serverSoftware = trim($matches[1]) ?: 'Unknown / Hidden';
            }

            // --- 3. LOGIKA "AI" / RULE-BASED ESTIMATOR HARDWARE & JARINGAN ---
            // Karena kita tidak bisa membobol hardware asli, AI sederhana menebak
            // berdasarkan Latensi & Server Header
            $aiScore           = 100;
            $predictedHardware = "Standard Cloud Instance (2 vCPU, 4GB RAM)";
            $networkQuality    = "Excellent";

            if ($latency > 300 || $latency == -1) {
                $aiScore -= 40;
                $networkQuality = "Poor / High Congestion";
            } elseif ($latency > 150) {
                $aiScore -= 20;
                $networkQuality = "Moderate / Average";
            }

            // Prediksi hardware berdasarkan jenis web server / response time
            if (stripos($serverSoftware, 'cloudflare') !== false) {
                $predictedHardware = "Edge CDN Network (Distributed Proxy)";
            } elseif (stripos($serverSoftware, 'nginx') !== false && $latency >= 0 && $latency < 50) {
                $predictedHardware = "High-Performance Dedicated Server (SSD, Optimized RAM)";
            } elseif ($httpCode >= 400 || $httpCode === 0) {
                $aiScore = min($aiScore, 30); // jangan menimpa pengurangan skor dari latensi
                $predictedHardware = "Server Down / Restricted Access";
            }

            $result = [
                'domain'             => $domain,
                'ip'                 => $ip,
                'latency'            => $latency,
                'http_code'          => $httpCode,
                'server_software'    => $serverSoftware,
                'ai_score'           => $aiScore,
                'network_quality'    => $networkQuality,
                'predicted_hardware' => $predictedHardware
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>AI Web Network & Server Scanner</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen p-6">
    <div class="max-w-3xl mx-auto">
        <h1 class="text-3xl font-bold mb-2 text-indigo-400">AI Network & Server Scanner</h1>
        <p class="text-slate-400 mb-6">Praktikum Jaringan Cerdas Multimedia: Deteksi Jaringan & Hardware Server Target via PHP.</p>

        <!-- Form Input -->
        <form method="POST" class="bg-slate-800 p-6 rounded-xl shadow-lg mb-6 flex gap-4">
            <input type="text" name="url" placeholder="Contoh: github.com atau google.com" required
                   class="flex-1 bg-slate-900 border border-slate-700 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-indigo-500">
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 px-6 py-2 rounded-lg font-semibold transition">
                Scan Target
            </button>
        </form>

        <?php if ($error): ?>
            <div class="bg-red-500/20 border border-red-500 text-red-300 p-4 rounded-lg mb-6"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Hasil Analisis -->
        <?php if ($result): ?>
            <div class="bg-slate-800 rounded-xl p-6 shadow-lg space-y-6">
                <div class="border-b border-slate-700 pb-4">
                    <h2 class="text-xl font-semibold text-emerald-400">Hasil Analisis untuk: <?= htmlspecialchars($result['domain']) ?></h2>
                    <span class="text-xs text-slate-400">IP Server: <?= htmlspecialchars($result['ip']) ?> | HTTP Status: <?= htmlspecialchars($result['http_code']) ?></span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-slate-900 p-4 rounded-lg border border-slate-700">
                        <span class="text-sm text-slate-400">Latensi Jaringan</span>
                        <p class="text-2xl font-bold text-indigo-300"><?= $result['latency'] === -1 ? 'Timeout' : htmlspecialchars($result['latency']) . ' ms' ?></p>
                    </div>
                    <div class="bg-slate-900 p-4 rounded-lg border border-slate-700">
                        <span class="text-sm text-slate-400">Kualitas Jaringan (AI)</span>
                        <p class="text-lg font-bold text-amber-300"><?= htmlspecialchars($result['network_quality']) ?></p>
                    </div>
                    <div class="bg-slate-900 p-4 rounded-lg border border-slate-700">
                        <span class="text-sm text-slate-400">Skor Kesehatan</span>
                        <p class="text-2xl font-bold text-emerald-400"><?= htmlspecialchars($result['ai_score']) ?> / 100</p>
                    </div>
                </div>

                <div class="bg-slate-900 p-4 rounded-lg border border-slate-700 space-y-2">
                    <h3 class="font-semibold text-indigo-300">Estimasi Server & Hardware (Rule-Based AI):</h3>
                    <p class="text-sm text-slate-300"><strong class="text-white">Web Server Signature:</strong> <?= htmlspecialchars($result['server_software']) ?></p>
                    <p class="text-sm text-slate-300"><strong class="text-white">Prediksi Kapasitas Hardware:</strong> <?= htmlspecialchars($result['predicted_hardware']) ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>