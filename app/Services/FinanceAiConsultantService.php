<?php

namespace App\Services;

use App\Models\FinChatMessage;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FinanceAiConsultantService
{
    public function __construct(
        private readonly FinanceRecapService $recapService,
    ) {}

    /**
     * Generate a broad, natural, empathetic Indonesian personal finance reply.
     *
     * @param  Collection<int, FinChatMessage>  $history
     * @return array{reply: string, source: 'ollama'|'local'}
     */
    public function reply(User $user, string $question, Collection $history): array
    {
        $now = now();
        $dashboard = $this->recapService->buildDashboardData($user, $now->month, $now->year);
        $cleanQuestion = trim($question);

        $driver = (string) config('ai.driver', 'auto');
        if ($driver !== 'local') {
            $ollamaReply = $this->tryOllamaChat($cleanQuestion, $history, $dashboard);
            if ($ollamaReply !== null) {
                return [
                    'reply' => $ollamaReply,
                    'source' => 'ollama',
                ];
            }
        }

        return [
            'reply' => $this->buildLocalAdvice($cleanQuestion, $dashboard, $history),
            'source' => 'local',
        ];
    }

    /**
     * @param  Collection<int, FinChatMessage>  $history
     * @param  array<string, mixed>  $dashboard
     */
    private function tryOllamaChat(string $question, Collection $history, array $dashboard): ?string
    {
        $baseUrl = rtrim((string) config('ai.ollama.url', 'http://127.0.0.1:11434'), '/');
        $model = (string) config('ai.ollama.model', 'qwen2.5:3b');
        $timeout = max(2.0, (float) config('ai.ollama.timeout', 4.0) + 4.0);
        $connectTimeout = max(0.8, (float) config('ai.ollama.connect_timeout', 1.5));

        $messages = [
            [
                'role' => 'system',
                'content' => $this->buildSystemPrompt($dashboard),
            ],
        ];

        foreach ($history->take(-10) as $msg) {
            if (in_array($msg->role, ['user', 'assistant'], true) && trim((string) $msg->content) !== '') {
                $messages[] = [
                    'role' => $msg->role,
                    'content' => mb_substr((string) $msg->content, 0, 800),
                ];
            }
        }

        $messages[] = [
            'role' => 'user',
            'content' => $question,
        ];

        try {
            $response = Http::connectTimeout($connectTimeout)
                ->timeout($timeout)
                ->acceptJson()
                ->post("{$baseUrl}/api/chat", [
                    'model' => $model,
                    'stream' => false,
                    'options' => [
                        'temperature' => 0.72,
                    ],
                    'messages' => $messages,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $content = trim((string) data_get($response->json(), 'message.content', ''));

            return $content !== '' ? $content : null;
        } catch (Throwable $e) {
            Log::info('Finance AI Consultant fell back to local advisor.', [
                'reason' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $dashboard
     */
    private function buildSystemPrompt(array $dashboard): string
    {
        $summary = $this->formatFinancialSnapshotForPrompt($dashboard);

        return implode("\n", [
            'Kamu adalah teman curhat & konsultan keuangan pribadi yang luas wawasannya, santai, hangat, bijak, dan komunikatif di Private F&P.',
            'Gaya bahasa: bahasa Indonesia sehari-hari yang akrab, empatik, mengalir seperti obrolan teman tepercaya, tidak kaku, tidak menghakimi, dan mudah dipahami siapa saja.',
            'ATURAN PENTING:',
            '1. Jawab pertanyaan seluas dan sebebas mungkin dalam konteks kehidupan & keuangan pribadi (hubungan/pasangan/teman pinjam uang, kerjaan/karier/freelance, gaya hidup/hobi, beli rumah/kendaraan, stres/FOMO, syariah/pajak/zakat, strategi investasi, perhitungan target tabungan, atau dilema pribadi soal uang).',
            '2. JANGAN mengaitkan atau memaksa menyebut angka kas/saldo/utang user di aplikasi kecuali user MEMANG bertanya tentang catatan, saldo, utang, atau kondisi keuangannya sendiri di Private F&P.',
            '3. Berikan sudut pandang nyata, pro-kontra yang adil, dan langkah praktis yang relevan dengan pertanyaan spesifik user.',
            '',
            'Data Opsional Private F&P User (HANYA rujuk jika user secara eksplisit menanyakan catatannya sendiri):',
            $summary,
        ]);
    }

    /**
     * @param  array<string, mixed>  $dashboard
     */
    private function formatFinancialSnapshotForPrompt(array $dashboard): string
    {
        $kpis = $dashboard['kpis'] ?? [];
        $monthly = $dashboard['monthlyRecap'] ?? [];
        $accounts = $dashboard['accounts'] ?? collect();
        $assets = $dashboard['assets'] ?? collect();
        $liabilities = $dashboard['liabilities'] ?? collect();

        $lines = [
            '- Net Worth: '.$this->fmtIdr((float) ($kpis['net_worth'] ?? 0)),
            '- Kas Likuid: '.$this->fmtIdr((float) ($kpis['total_liquid'] ?? 0)).' ('.$accounts->count().' akun)',
            '- Portofolio Aset: '.$this->fmtIdr((float) ($kpis['total_portfolio_value'] ?? 0)).' ('.$assets->count().' aset)',
            '- Total Utang Tersisa: '.$this->fmtIdr((float) ($kpis['total_liabilities'] ?? 0)).' ('.$liabilities->count().' kewajiban)',
            '- Pemasukan Bulan Ini: '.$this->fmtIdr((float) ($kpis['month_income'] ?? 0)),
            '- Pengeluaran Bulan Ini: '.$this->fmtIdr((float) ($kpis['month_expense'] ?? 0)),
            '- Savings Rate Bulan Ini: '.number_format((float) ($kpis['savings_rate'] ?? 0), 1, ',', '.').'%',
            '- Estimasi Dana Darurat: '.number_format((float) ($kpis['emergency_runway_months'] ?? 0), 1, ',', '.').' bulan',
            '- Target Budget Bulanan: '.$this->fmtIdr((float) ($monthly['budget_target'] ?? 0)),
        ];

        $topCats = array_slice($monthly['expense_by_category'] ?? [], 0, 3);
        if ($topCats !== []) {
            $catStrings = array_map(
                fn (array $row): string => "{$row['category']} ({$this->fmtIdr((float) $row['amount'])})",
                $topCats
            );
            $lines[] = '- Pos Pengeluaran Terbesar: '.implode(', ', $catStrings);
        }

        return implode("\n", $lines);
    }

    /**
     * Broad conversational financial advisor for both personal life dilemmas and explicit portfolio checks.
     *
     * @param  array<string, mixed>  $dashboard
     * @param  Collection<int, FinChatMessage>  $history
     */
    private function buildLocalAdvice(string $question, array $dashboard, Collection $history): string
    {
        $q = mb_strtolower($question);
        $kpis = $dashboard['kpis'] ?? [];
        $monthly = $dashboard['monthlyRecap'] ?? [];
        $charts = $dashboard['charts'] ?? [];
        $accounts = $dashboard['accounts'] ?? collect();
        $liabilities = $dashboard['liabilities'] ?? collect();
        $assetValuations = $dashboard['assetValuations'] ?? [];

        $netWorth = (float) ($kpis['net_worth'] ?? 0);
        $liquid = (float) ($kpis['total_liquid'] ?? 0);
        $portfolio = (float) ($kpis['total_portfolio_value'] ?? 0);
        $totalDebt = (float) ($kpis['total_liabilities'] ?? 0);
        $income = (float) ($kpis['month_income'] ?? 0);
        $expense = (float) ($kpis['month_expense'] ?? 0);
        $savingsRate = (float) ($kpis['savings_rate'] ?? 0);
        $runway = (float) ($kpis['emergency_runway_months'] ?? 0);
        $avgExpense = (float) ($kpis['avg_monthly_expense'] ?? 0);
        $budgetTarget = (float) ($monthly['budget_target'] ?? 0);
        $budgetUsedPct = (float) ($monthly['budget_used_pct'] ?? 0);

        // Only query user's Private F&P snapshot when they explicitly refer to their recorded data/condition.
        $asksPersonalAppRecord = $this->containsAny($q, [
            'catatanku', 'catatan saya', 'di aplikasi', 'di private f&p', 'private f&p',
            'keuanganku', 'keuangan ku', 'kondisi keuanganku', 'kondisi keuangan saya',
            'portofolioku', 'portofolio ku', 'asetku', 'aset ku', 'saldoku', 'saldo ku',
            'cek kondisi', 'review keuangan', 'utangku', 'utang ku', 'cashflowku',
        ]);

        // 0. Casual greetings
        if (preg_match('/^(halo|hai|hi|hey|pagi|siang|sore|malam|assalamualaikum|p|tes|test|permisi)\b/u', $q) === 1 && mb_strlen($q) < 40) {
            return "Hai! Seneng banget bisa ngobrol bareng kamu.\n\n"
                ."Anggap aja aku teman diskusi santai soal uang dan kehidupan sehari-hari. Mau bahas dilema pribadi (misal dimintain pinjam teman, atur uang bareng pasangan, gaya hidup vs nabung, penghasilan tidak tetap, beli rumah/kendaraan) atau mau simulasi target & cek catatan keuangan kamu—semuanya gas aja!";
        }

        // 1. Target savings calculation WITHOUT rigid personal cash assumptions
        $savingsGoalReply = $this->trySavingsTargetSimulation($q);
        if ($savingsGoalReply !== null) {
            return $savingsGoalReply;
        }

        // 2. Friends / relatives borrowing money (social & financial boundary)
        if ($this->containsAny($q, ['minjem', 'pinjem', 'meminjam', 'pinjami', 'ngutangin', 'temen utang', 'teman utang', 'saudara utang', 'nolak', 'ditagih', 'nagih'])) {
            return implode("\n", [
                'Soal teman atau saudara yang mau pinjam uang itu memang serba salah: dikasih khawatir nggak balik dan hubungan jadi rusak, nggak dikasih takut dibilang pelit.',
                '',
                'Cara sehat biar tetep baik tapi nggak merugikan diri sendiri:',
                '• Pakai prinsip "uang ikhlas": hanya pinjamkan nominal yang seandainya nanti telat/nggak balik pun kebutuhan hidup dan tabunganmu tetap aman.',
                '• Kalau uangmu memang lagi dipakai buat tujuan penting (cicilan/darurat/keluarga), tolak dengan halus dan jujur tanpa merasa bersalah: "Maaf banget ya, danaku kebetulan lagi keiket buat pos wajib bulan ini, belum bisa bantu pinjamin."',
                '• Alternatif kalau tetap mau bantu orang terdekat: kasih semampunya sebagai bantuan/hibah kecil (misal 20–30% dari yang diminta) daripada meminjamkan nominal besar lalu bermusuhan waktu nagih.',
                '• Kalau kamu posisi yang lagi susah nagih: ingatkan baik-baik pakai patokan tanggal dan tawari opsi dicicil ringan per bulan biar orangnya nggak kabur karena merasa berat bayar sekaligus.',
            ]);
        }

        // 3. Irregular income / freelance / payday gap / living paycheck-to-paycheck
        if ($this->containsAny($q, ['tidak tetap', 'nggak tetap', 'gak tetap', 'fluktuatif', 'freelance', 'project', 'komisi', 'tanggal tua', 'gajian telat', 'numpang lewat', 'pas-pasan', 'umr'])) {
            return implode("\n", [
                'Mengatur uang saat penghasilan naik-turun atau mepet itu memang butuh teknik yang beda dibanding orang dengan gaji tetap gede.',
                '',
                'Trik yang paling ngebantu di lapangan:',
                '• Patok "gaji standar pribadi": kalau pemasukanmu misalnya berkisar 3–8 juta/bulan, atur gaya hidup harian di angka amannya (misal patokan 3,5 juta). Saat lagi dapet proyek/bonus lebih besar, kelebihannya langsung parkir sebagai penyangga bulan sepi.',
                '• Prioritaskan 3 hal di hari uang masuk: makan & kebutuhan kerja, sewa/listrik, dan minimal 5–10% tabungan darurat—baru sisanya dibagi per minggu (biar minggu pertama nggak foya-foya lalu minggu keempat kering).',
                '• Kalau sering bokek di tanggal tua, coba bagi uang belanja harian ke 4 amplop/rekening terpisah untuk minggu ke-1 s.d. ke-4.',
                '',
                'Kamu sekarang penghasilannya bulanan tetap, harian, atau proyekan nih? Biar strateginya bisa makin pas.',
            ]);
        }

        // 4. Lifestyle, dating, hobbies, self-reward, travel, concerts
        if ($this->containsAny($q, ['pacaran', 'kencan', 'nge-date', 'date', 'nongkrong', 'kopi', 'ngopi', 'hobi', 'healing', 'liburan', 'travel', 'konser', 'self reward', 'jajan', 'branded', 'gaya hidup', 'skincare'])) {
            return implode("\n", [
                'Menikmati hasil kerja keras buat hobi, pacaran, healing, atau self-reward itu sah banget dan justru perlu biar hidup nggak terasa kayak robot!',
                '',
                'Biar tetep enjoy tanpa rasa bersalah pas buka rekening:',
                '• Bikin pos khusus "Uang Senang-Senang" tiap bulan (misal 5–15% dari penghasilan, setelah kebutuhan pokok & tabungan aman). Bebas dihabisin tanpa mikir keras karena udah dijatah dari awal.',
                '• Untuk liburan atau hobi mahal (konser/gadget/koleksi), pakai konsep sinking fund—nabung kecil-kecil dari jauh-jauh hari daripada bayar mendadak pakai paylater yang nyekek setelah pulang.',
                '• Soal kencan atau nongkrong sama circle: nggak perlu selalu ke tempat paling mahal buat nunjukin effort. Komunikasiin santai sejak awal sama pasangan atau teman biar kualitas waktunya yang berkesan, bukan tagihannya.',
            ]);
        }

        // 5. Family, marriage, parents, kids education, sandwich generation
        if ($this->containsAny($q, ['nikah', 'menikah', 'kawin', 'pasangan', 'istri', 'suami', 'tunangan', 'keluarga', 'orang tua', 'ortu', 'ibu', 'ayah', 'sandwich', 'anak', 'sekolah', 'pendidikan', 'mertua', 'rumah tangga'])) {
            $lines = [
                'Keuangan keluarga dan hubungan pribadi itu memang bukan soal angka di kertas saja, tapi juga soal kesepakatan dan ketenangan batin bersama.',
                '',
            ];

            if ($this->containsAny($q, ['nikah', 'menikah', 'kawin', 'pasangan', 'istri', 'suami', 'tunangan', 'rumah tangga'])) {
                $lines[] = '• Soal pernikahan & pasangan: obrolkan terbuka sebelum/sesudah menikah soal utang yang masih jalan, target tabungan, dan siapa menanggung pos apa. Model 3 kantong (rekening bersama untuk rumah tangga + kantong pribadi masing-masing + tabungan tujuan bersama) paling sering bikin rumah tangga minim drama duit.';
                $lines[] = '• Untuk pesta/acara nikah, sesuaikan dengan kemampuan kas yang benar-benar ada—acara sederhana tanpa utang jauh lebih menenangkan daripada resepsi megah tapi 3 tahun pertama habis buat bayar cicilan.';
            }

            if ($this->containsAny($q, ['orang tua', 'ortu', 'ibu', 'ayah', 'sandwich', 'mertua', 'keluarga'])) {
                $lines[] = '• Untuk generasi sandwich: tetapkan nominal atau persentase tetap bantuan orang tua sejak awal bulan sesuai kemampuan nyata. Membantu orang tua itu mulia, tapi dirimu sendiri tetap butuh pegangan darurat dan BPJS aktif buat orang tua supaya tidak ambruk bareng kalau ada kejadian mendadak.';
            }

            if ($this->containsAny($q, ['anak', 'sekolah', 'pendidikan'])) {
                $lines[] = '• Untuk pendidikan anak: bagi berdasarkan waktunya—kalau masuk sekolah < 3 tahun lagi taruh di instrumen stabil (tabungan terpisah/deposito/RDPU), kalau > 5 tahun baru cicil ke instrumen bertumbuh atau emas sambil hitung kenaikan biaya sekolah ~10% per tahun.';
            }

            $lines[] = '';
            $lines[] = 'Ada situasi tertentu di keluarga atau rencana acara yang lagi pengen kamu hitung atau diskusikan lebih detail?';

            return implode("\n", $lines);
        }

        // 6. Tax, Zakat, Sedekah, Syariah vs Conventional finance
        if ($this->containsAny($q, ['pajak', 'spt', 'npwp', 'zakat', 'sedekah', 'infak', 'syariah', 'riba', 'halal', 'sukuk', 'konvensional'])) {
            return implode("\n", [
                'Pertanyaan bagus banget—ngatur keuangan bukan cuma soal cuan, tapi juga soal ketenangan hati dan kepatuhan kewajiban.',
                '',
                '• Zakat, infak, & berbagi: paling enak langsung disisihkan di awal saat menerima rezeki (misal zakat penghasilan 2,5% bila sudah mencapai nisab, atau sedekah rutin semampunya) supaya tidak kerasa berat dan membersihkan niat.',
                '• Opsi keuangan Syariah vs Konvensional: di Indonesia sudah banyak pilihan produk syariah terpercaya seperti Bank Syariah, Reksadana Syariah, Saham Syariah (ISSI/JII), hingga Sukuk Ritel/Sukuk Tabungan (SBSN) negara dengan akad yang jelas.',
                '• Soal pajak pribadi (PPh/SPT): kalau punya penghasilan tambahan dari freelance/usaha selain gaji kantor, sisihkan sekitar 5–10% di rekening terpisah biar pas lapor SPT tahunan nggak kaget bayar kurang bayar.',
            ]);
        }

        // 7. House / KPR vs Rent / Vehicle / Big purchase
        if ($this->containsAny($q, ['rumah', 'kpr', 'ngontrak', 'kontrak', 'kos', 'apartemen', 'properti', 'mobil', 'motor', 'kendaraan', 'hp', 'iphone', 'laptop', 'gadget', 'wishlist', 'beli barang'])) {
            $lines = [
                'Keputusan pembelian besar seperti rumah, kendaraan, atau barang impian paling sehat diukur pakai 3 pertanyaan sederhana:',
                '',
                '1. Rasio cicilan aman: total semua cicilan per bulan maksimal 30% dari pemasukan rutin, supaya napas buat hidup sehari-hari dan tabungan nggak sesak.',
                '2. Pegangan setelah keluar DP/cash: pastikan setelah transaksi kamu masih punya sisa uang aman buat minimal 3 bulan biaya hidup—jangan sampai habis tak bersisa.',
            ];

            if ($this->containsAny($q, ['rumah', 'kpr', 'ngontrak', 'kontrak', 'kos', 'apartemen', 'properti'])) {
                $lines[] = '3. KPR vs ngontrak: ngontrak itu bukan uang terbuang, justru membeli ketenangan & fleksibilitas kerja sambil ngumpulin DP (ideal 15–20% + biaya akad/pajak ~5–8%). KPR baru enak diambil saat kerjaan/lokasi tinggal sudah relatif mantap dan suku bunga/tenornya terasa ringan.';
            } elseif ($this->containsAny($q, ['mobil', 'motor', 'kendaraan'])) {
                $lines[] = '3. Kendaraan itu aset yang nilainya menyusut dan punya biaya buntut (servis, bensin, pajak tahunan, asuransi). Kalau memang mempercepat produktivitas kerja atau menghemat ongkos keluarga secara nyata, usahakan DP besar dengan tenor pendek.';
            } else {
                $lines[] = '3. Untuk barang keinginan (gadget/hobi), coba kasih jeda 7–14 hari sebelum beli. Kalau setelah dua minggu masih beneran kepakai untuk kerja atau kebahagiaan jangka panjang (dan tanpa cicilan berbunga tinggi), baru eksekusi.';
            }

            return implode("\n", $lines);
        }

        // 8. Career, Side hustle, Resign, Salary negotiation
        if ($this->containsAny($q, ['penghasilan tambahan', 'nambah penghasilan', 'sampingan', 'side hustle', 'bisnis', 'usaha', 'jualan', 'resign', 'pindah kerja', 'nego gaji', 'karir', 'karier', 'naik gaji', 'modal'])) {
            return implode("\n", [
                'Dalam keuangan pribadi, memperbesar pemasukan sering kali efeknya jauh lebih cepat daripada sekadar memotong biaya kopi atau jajan.',
                '',
                'Langkah realistis yang aman dicoba:',
                '• Kalau mau mulai usaha/side hustle, utamakan modal dari tabungan sendiri atau sistem jasa/pre-order—hindari ngutang untuk modal awal sebelum produknya terbukti ada yang beli.',
                '• Pisahkan catatan uang pribadi dan uang usaha dari hari pertama supaya ketahuan usaha tersebut beneran untung atau cuma memutar omzet.',
                '• Soal pindah kerja atau resign: idealnya tunggu sampai ada offering letter tertulis, atau pastikan sudah menyiapkan dana hidup minimal 6 bulan kalau mau break dulu tanpa penghasilan tetap.',
                '• Saat negosiasi gaji atau dapat kenaikan gaji, bawa bukti hasil kerja/nilai pasar terbaru—lalu tahan kenaikan gaya hidup selama beberapa bulan pertama agar selisihnya langsung jadi aset.',
            ]);
        }

        // 9. Mental health around money: stress, FOMO, paylater, pinjol, guilt
        if ($this->containsAny($q, ['stres', 'stress', 'pusing', 'capek', 'bingung', 'takut', 'cemas', 'panik', 'fomo', 'impulsif', 'gengsi', 'hedon', 'paylater', 'pinjol', 'galbay', 'terjebak', 'nyesel', 'salah'])) {
            return implode("\n", [
                'Tarik napas dulu pelan-pelan ya. Merasa pusing, cemas, atau pernah salah ambil keputusan soal uang itu hal yang sangat manusiawi—hampir semua orang pernah mengalaminya dan tetap bisa bangkit.',
                '',
                'Hal kecil yang bisa bikin kepala lebih ringan hari ini:',
                '• Stop kebocoran baru: tutup sementara akses paylater/belanja satu-klik, dan hindari keputusan uang besar saat lagi capek emosi atau malam hari.',
                '• Keluarkan semua beban pikiran ke catatan: tulis utang/tagihan di satu tempat dengan tenang. Rasa cemas sering membesar karena angkanya kabur di kepala.',
                '• Prioritaskan kebutuhan hidup paling dasar (makan, tempat tinggal, kesehatan, transport kerja), lalu cicil masalahnya satu per satu.',
                '• Jangan bandingin garismu dengan highlight media sosial orang lain—setiap orang punya tanggungan, start, dan ritme hidup yang beda-beda.',
                '',
                'Kalau mau cerita bagian mana yang paling bikin berat pikiran sekarang, obrolin di sini pelan-pelan ya.',
            ]);
        }

        // 10. Protection, BPJS, Insurance
        if ($this->containsAny($q, ['asuransi', 'bpjs', 'sakit', 'kesehatan', 'jiwa', 'proteksi', 'unit link'])) {
            return implode("\n", [
                'Asuransi itu ibarat payung sebelum hujan—tujuannya bukan bikin kaya, tapi melindungi tabungan keluarga supaya nggak mendadak habis saat ada musibah.',
                '',
                'Urutan yang paling masuk akal buat kebanyakan orang:',
                '1. Pastikan BPJS Kesehatan aktif dan iurannya lancar (kalau ada fasilitas asuransi kantor juga pahami batas plafonnya).',
                '2. Jika punya tanggungan keluarga (pasangan/anak/orang tua), asuransi jiwa murni (term life) lebih efisien daripada unit link karena preminya jauh lebih ringan untuk uang pertanggungan besar.',
                '3. Pisahkan proteksi dari investasi agar biaya administrasi lebih transparan dan hasil investasinya nggak terpotong komisi besar.',
            ]);
        }

        // 11. Beginner investing, asset comparison, inflation, retirement
        if ($this->containsAny($q, ['pemula', 'mulai investasi', '100 ribu', 'modal kecil', 'reksadana', 'sbn', 'ori', 'deposito', 'inflasi', 'pensiun', 'hari tua', 'passive income', 'dividen', 'perbandingan'])) {
            return implode("\n", [
                'Investasi paling bagus bukanlah yang paling tinggi return-nya di iklan, tapi yang sesuai sama kapan uang itu bakal kamu pakai dan bikin kamu bisa tidur nyenyak.',
                '',
                'Peta simpel buat pilih instrumen:',
                '• Pakai < 2 tahun / dana darurat: Tabungan terpisah, Deposito, atau Reksadana Pasar Uang (RDPU)—stabil dan cair cepat.',
                '• Pakai 2–5 tahun: Obligasi Negara/SBN (ORI/SBR/Sukuk) atau Emas—relatif tahan gejolak dan menjaga nilai dari inflasi.',
                '• Pakai > 5 tahun / dana pensiun: Reksadana Saham/Indeks atau Saham perusahaan mapan—naik-turun di jangka pendek, tapi kuat dalam jangka panjang.',
                '• Aset volatil tinggi (misalnya Crypto): anggap seperti bumbu tambahan—hanya pakai uang dingin dan porsi yang kamu ikhlas kalau turun sementara.',
            ]);
        }

        // 12. Debt payoff strategy (general by default; shows personal record ONLY when asked)
        if ($this->containsAny($q, ['utang', 'hutang', 'cicilan', 'kewajiban', 'lunas', 'pinjam', 'kartu kredit', 'kredit'])) {
            if ($asksPersonalAppRecord && $totalDebt <= 0) {
                return "Dari catatan Private F&P kamu sekarang, posisi kewajiban kamu Rp 0 (bebas utang!).\n\n"
                    ."Itu kondisi yang lega banget—kamu bisa fokus memperkuat dana darurat di kisaran 3–6 bulan pengeluaran dan menyisihkan surplus ke aset tujuan jangka panjang.";
            }

            $lines = [
                'Kunci membereskan utang supaya nggak bikin stres berlarut-larut ada dua pendekatan yang paling sering dipakai:',
                '',
                '• Snowball (lunasin utang dengan sisa nominal terkecil dulu): efek psikologisnya cepet kerasa karena jumlah cicilan langsung berkurang.',
                '• Avalanche (fokus ke utang dengan bunga/denda tertinggi dulu, seperti kartu kredit/paylater): secara hitungan matematis paling hemat total bunganya.',
                '',
                'Tips penting lainnya: tetap pegang uang tunai darurat secukupnya agar nggak terjebak gali lubang tutup lubang pas ada keperluan mendadak.',
            ];

            if ($asksPersonalAppRecord && $totalDebt > 0) {
                $sortedDebts = $liabilities->sortBy('remaining_amount')->values();
                $smallest = $sortedDebts->first();
                $lines[] = '';
                $lines[] = "Catatan kamu saat ini: total sisa kewajiban {$this->fmtIdr($totalDebt)}"
                    .($smallest ? " (yang terkecil \"{$smallest->name}\" sisa {$this->fmtIdr((float) $smallest->remaining_amount)})." : '.');
            }

            return implode("\n", $lines);
        }

        // 13. Salary split / Budgeting / Savings basics
        if ($this->containsAny($q, ['darurat', 'tabungan', 'nabung', 'gaji', 'simpan', 'alokasi', 'atur uang', 'sisih', 'budget', '50/30/20', '50 30 20'])) {
            $lines = [
                'Prinsip terpenting dalam menabung itu cuma satu: bayar diri sendiri dulu di hari pertama terima uang, baru sisanya dipakai belanja.',
                '',
                'Sebagai titik awal yang fleksibel (nggak harus saklek):',
                '• Kebutuhan pokok (~50–60%): makan, tempat tinggal, listrik/internet, transportasi, tanggungan.',
                '• Tabungan & masa depan (~15–20%): kumpulkan Dana Darurat dulu 3–6x biaya hidup bulanan, baru ke pos tujuan lain/investasi.',
                '• Gaya hidup (~20–30%): hiburan, nongkrong, jajan, hobi (kalau biaya pokok di kota besar masih makan 70%, porsi tabungan bisa mulai dari 5–10% dulu sambil pelan-pelan naikin pemasukan—yang penting konsisten!).',
            ];

            if ($asksPersonalAppRecord && $income > 0) {
                $lines[] = '';
                $lines[] = "Berdasarkan catatan bulan ini (pemasukan {$this->fmtIdr($income)}), jatah 20% tabungan itu sekitar {$this->fmtIdr($income * 0.20)}/bulan dengan ketahanan dana likuid saat ini ~{$runway} bulan.";
            }

            return implode("\n", $lines);
        }

        // 14. Expense / spending leaks
        if ($this->containsAny($q, ['boros', 'pengeluaran', 'keluar', 'belanja', 'bocor', 'cashflow', 'hemat'])) {
            if (! $asksPersonalAppRecord) {
                return implode("\n", [
                    'Kebanyakan orang merasa uangnya cepat habis bukan gara-gara beli barang mahal, tapi "bocor halus" yang terjadi hampir tiap hari—seperti ongkir, kopi/cemilan impulsif, biaya admin transfer/top-up, dan langganan yang jarang kepakai.',
                    '',
                    'Cara gampang menghentikannya tanpa merasa tersiksa:',
                    '• Coba lacak semua pengeluaran kecil selama 14 hari saja tanpa menghakimi diri sendiri—biasanya langsung ketemu 2–3 pos yang sebenarnya nggak begitu ngaruh ke kebahagiaanmu.',
                    '• Pisahkan rekening tabungan/tagihan dengan rekening/e-wallet jajan harian biar nggak kebablasan pas lagi lapar mata.',
                    '• Hapus kartu tersimpan di e-commerce dan kasih aturan tunggu 24 jam untuk checkout barang di atas Rp 100 ribu.',
                ]);
            }

            $topCats = array_slice($monthly['expense_by_category'] ?? [], 0, 3);
            $lines = [
                "Kalau mengacu pada catatan bulan ini: pengeluaran tercatat {$this->fmtIdr($expense)} dibanding pemasukan {$this->fmtIdr($income)} (Savings Rate: {$savingsRate}%).",
            ];

            if ($budgetTarget > 0) {
                $lines[] = $budgetUsedPct > 100
                    ? "Pemakaian budget udah melewati target ({$budgetUsedPct}% dari {$this->fmtIdr($budgetTarget)})."
                    : "Pemakaian budget masih terjaga di {$budgetUsedPct}% dari target {$this->fmtIdr($budgetTarget)}.";
            }

            if ($topCats !== []) {
                $lines[] = '';
                $lines[] = 'Pos terbesar bulan ini:';
                foreach ($topCats as $cat) {
                    $lines[] = "• {$cat['category']}: {$this->fmtIdr((float) $cat['amount'])} ({$cat['percentage']}%)";
                }
            }

            return implode("\n", $lines);
        }

        // 15. Explicit personal portfolio check OR asset/crypto/stock discussion
        if ($asksPersonalAppRecord) {
            $items = $charts['asset_allocation']['items'] ?? [];
            $allocSummary = [];
            foreach ($items as $item) {
                if ((float) ($item['value'] ?? 0) > 0) {
                    $allocSummary[] = "{$item['label']} ({$item['percentage']}%)";
                }
            }

            $totalPnl = 0.0;
            foreach ($assetValuations as $val) {
                $totalPnl += (float) ($val['unrealized_pnl_idr'] ?? 0);
            }

            $lines = [
                'Ini ringkasan santai dari catatan Private F&P kamu saat ini:',
                '',
                "• Kekayaan Bersih (Net Worth): {$this->fmtIdr($netWorth)}",
                "• Kas Likuid ({$accounts->count()} akun): {$this->fmtIdr($liquid)} | Sisa Utang: {$this->fmtIdr($totalDebt)}",
                "• Portofolio Aset: {$this->fmtIdr($portfolio)} (selisih nilai sekarang: {$this->fmtIdr($totalPnl)})",
                "• Bulan Ini: Masuk {$this->fmtIdr($income)} vs Keluar {$this->fmtIdr($expense)} (Savings Rate: {$savingsRate}%)",
            ];

            if ($allocSummary !== []) {
                $lines[] = '• Sebaran Aset: '.implode(', ', $allocSummary);
            }

            $lines[] = '';
            $lines[] = $runway < 3 && $avgExpense > 0
                ? "Saran prioritas: perkuat dulu pegangan dana darurat kamu (sekarang perkiraan ~{$runway} bulan) sebelum memperbesar aset yang harganya naik-turun cepat."
                : 'Secara umum fondasi kas sudah rapi—tinggal lanjut jaga konsistensi menabung dan evaluasi berkala.';

            return implode("\n", $lines);
        }

        if ($this->containsAny($q, ['invest', 'aset', 'saham', 'crypto', 'kripto', 'btc', 'emas', 'xau', 'portofolio', 'trading', 'profit', 'rugi'])) {
            return implode("\n", [
                'Dalam memilih instrumen (saham, emas, obligasi, atau crypto), hal paling penting adalah mengenali sifat asetnya dan kesiapan mental kita sendiri:',
                '',
                '• Emas & SBN: cocok untuk menjaga nilai uang dan bikin hati tenang dalam jangka menengah.',
                '• Saham / Reksadana Indeks: bagus buat menumbuhkan kekayaan jangka panjang (> 5 tahun) selama bisnis di baliknya sehat.',
                '• Crypto / trading jangka pendek: fluktuasinya sangat tajam, jadi jangan pakai uang kebutuhan hidup atau uang pinjaman—cukup pakai porsi uang dingin yang siap kamu tahan.',
                '',
                'Kamu lagi ngelirik instrumen apa atau lagi punya dilema soal strategi masuk/keluarnya?',
            ]);
        }

        // 16. Truly open-ended fallback tailored to question length & conversational flow (NO rigid kas dump)
        $isFollowUp = $history->count() >= 2 && mb_strlen($question) < 60;
        if ($isFollowUp) {
            return "Paham banget arah pertanyaannya! Kalau kita bedah dari sisi kepraktisannya, ada 2 hal yang biasanya paling menentukan buat situasi seperti \"{$question}\":\n\n"
                ."1. Pastikan keputusan yang kamu ambil nggak mengorbankan kebutuhan pokok atau ketenangan tidur kamu sebulan ke depan.\n"
                ."2. Mulai dengan versi paling ringan/terukur dulu sebelum komitmen penuh, jadi kamu selalu punya ruang koreksi kalau situasinya berubah.\n\n"
                .'Ceritain aja sudut pandang atau angka/kendala spesifik yang lagi kamu pertimbangin biar kita kulik bareng lebih dalam!';
        }

        return implode("\n", [
            'Pertanyaan yang seru buat diobrolin! Dalam keputusan hidup yang bersinggungan dengan uang, jawabannya jarang hitam-putih karena tiap orang punya prioritas, tanggungan, dan level ketenangan yang beda.',
            '',
            'Supaya gampang menimbang pilihan seperti ini:',
            '• Cek dampaknya ke napas bulananmu: apakah bikin tenang dalam jangka panjang atau malah menambah tekanan rutin baru?',
            '• Bedakan antara kebutuhan nyata, keamanan (dana darurat/kesehatan), dan sekadar keinginan sesaat.',
            '• Cari langkah tengah yang paling realistis dijalankan mulai bulan ini tanpa harus menyiksa diri secara ekstrem.',
            '',
            'Kalau mau cerita lebih spesifik soal konteks kejadiannya (misalnya situasi kerja/keluarga, pertimbangan pro-kontra, atau kisaran biayanya), drop aja di sini—ngobrol santai bareng!',
        ]);
    }

    /**
     * Compute clean monthly/weekly/daily target savings simulation without forcing user's cash balances.
     */
    private function trySavingsTargetSimulation(string $q): ?string
    {
        if (! $this->containsAny($q, ['target', 'kumpul', 'ngumpulin', 'kumpulin', 'nabung', 'butuh dana', 'simulasi', 'cukup berapa', 'per bulan', 'cicil'])) {
            return null;
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(juta|jt|miliar|milyar|ribu|rb)/u', $q, $amtMatch) !== 1) {
            return null;
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(tahun|thn|bulan|bln)/u', $q, $timeMatch) !== 1) {
            return null;
        }

        $rawNum = (float) str_replace(',', '.', $amtMatch[1]);
        $unit = $amtMatch[2];
        $multiplier = match ($unit) {
            'miliar', 'milyar' => 1_000_000_000.0,
            'juta', 'jt' => 1_000_000.0,
            'ribu', 'rb' => 1_000.0,
            default => 1.0,
        };
        $targetAmount = $rawNum * $multiplier;

        $timeVal = (float) str_replace(',', '.', $timeMatch[1]);
        $months = in_array($timeMatch[2], ['tahun', 'thn'], true) ? (int) round($timeVal * 12) : (int) round($timeVal);
        if ($targetAmount <= 0 || $months <= 0) {
            return null;
        }

        $monthlyNeeded = $targetAmount / $months;
        $weeklyNeeded = $targetAmount / ($months * 4.33);
        $dailyNeeded = $monthlyNeeded / 30;
        $extendedMonths = (int) ceil($months * 1.5);
        $relaxedMonthly = $targetAmount / $extendedMonths;

        $lines = [
            "Siap, ini hitung-hitungan santai kalau kamu mau kumpulin {$this->fmtIdr($targetAmount)} dalam {$months} bulan:",
            '',
            "• Per bulan: sisihkan sekitar {$this->fmtIdr($monthlyNeeded)}",
            "• Kalau dibagi mingguan: sekitar {$this->fmtIdr($weeklyNeeded)} / minggu (atau ~{$this->fmtIdr($dailyNeeded)} / hari)",
            "• Opsi lebih longgar: kalau waktunya dimundurin sedikit jadi {$extendedMonths} bulan, setorannya turun jadi ~{$this->fmtIdr($relaxedMonthly)} / bulan.",
            '',
        ];

        $lines[] = $months <= 24
            ? 'Supaya pas hari-H uangnya utuh dan gampang dicairin, simpan di rekening tabungan terpisah, deposito pendek, atau Reksadana Pasar Uang.'
            : 'Karena jangka waktunya di atas 2 tahun, kamu bisa pertimbangkan sebagian ke instrumen stabil (emas/SBN) supaya nilainya nggak kalah sama inflasi.';

        return implode("\n", $lines);
    }

    /**
     * @param  list<string>  $needles
     */
    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function fmtIdr(float $amount): string
    {
        $prefix = $amount < 0 ? '-' : '';

        return $prefix.'Rp '.number_format(abs($amount), 0, ',', '.');
    }
}
