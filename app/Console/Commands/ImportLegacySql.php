<?php

namespace App\Console\Commands;

use App\Models\Agenda;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ImportLegacySql extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'opstik:import-legacy
                            {--connection=legacy : Database connection name containing legacy laporan & agenda tables}
                            {--owner=wargaopstik2025 : Username to assign imported records to}
                            {--dry-run : Simulate the import without writing changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import legacy laporan and agenda rows from an existing Opstik MySQL/phpMyAdmin database';

    public function handle(): int
    {
        $connection = (string) $this->option('connection');
        $ownerUsername = (string) $this->option('owner');
        $dryRun = (bool) $this->option('dry-run');

        $owner = User::query()->where('username', $ownerUsername)->first();
        if (! $owner) {
            $this->error("Owner user with username [{$ownerUsername}] was not found.");

            return self::FAILURE;
        }

        if (! config("database.connections.{$connection}")) {
            $this->error("Database connection [{$connection}] is not defined in config/database.php.");

            return self::FAILURE;
        }

        try {
            $legacyDb = DB::connection($connection);
            $legacyDb->getPdo();
            $legacySchema = Schema::connection($connection);
        } catch (Throwable $e) {
            $this->error("Unable to connect to legacy database [{$connection}]: {$e->getMessage()}");

            return self::FAILURE;
        }

        $laporanImported = 0;
        $laporanSkipped = 0;
        $agendaImported = 0;
        $agendaSkipped = 0;

        $runImport = function () use (
            $legacyDb,
            $legacySchema,
            $owner,
            $dryRun,
            &$laporanImported,
            &$laporanSkipped,
            &$agendaImported,
            &$agendaSkipped
        ): void {
            if ($legacySchema->hasTable('laporan')) {
                foreach ($legacyDb->table('laporan')->orderBy('id')->cursor() as $row) {
                    $nama = $this->decodeText($row->nama_pekerjaan ?? '');
                    $tanggalMulai = $this->normalizeDate($row->tanggal_mulai ?? null);

                    if ($nama === '' || $tanggalMulai === null) {
                        $laporanSkipped++;
                        continue;
                    }

                    $exists = Laporan::query()
                        ->where('visibility', 'team')
                        ->where('nama_pekerjaan', $nama)
                        ->whereDate('tanggal_mulai', $tanggalMulai)
                        ->exists();

                    if ($exists) {
                        $laporanSkipped++;
                        continue;
                    }

                    if (! $dryRun) {
                        Laporan::create([
                            'user_id' => $owner->id,
                            'visibility' => 'team',
                            'nama_pekerjaan' => $nama,
                            'tanggal_mulai' => $tanggalMulai,
                            'tanggal_selesai' => $this->normalizeDate($row->tanggal_selesai ?? null) ?? $tanggalMulai,
                            'lokasi' => $this->normalizeLokasi($this->decodeText($row->lokasi ?? 'Mersela')),
                            'lokasi_detail' => $this->nullableText($row->lokasi_detail ?? null),
                            'pic' => $this->nullableText($row->pic ?? null),
                            'jenis_rhk' => $this->nullableText($row->jenis_rhk ?? null),
                            'jenis_pekerjaan' => $this->splitList($row->jenis_pekerjaan ?? null),
                            'uraian' => $this->decodeText($row->uraian ?? ''),
                            'tim' => $this->splitList($row->tim ?? null),
                            'evidence' => $this->mapPaths($row->evidence ?? null),
                            'bukti_permintaan' => $this->mapSinglePath($row->bukti_permintaan ?? null),
                        ]);
                    }

                    $laporanImported++;
                }
            }

            if ($legacySchema->hasTable('agenda')) {
                foreach ($legacyDb->table('agenda')->orderBy('id')->cursor() as $row) {
                    $title = $this->decodeText($row->title ?? '');
                    $tanggalMulai = $this->normalizeDate($row->tanggal_mulai ?? null);
                    $waktu = $this->nullableText($row->perkiraan_waktu ?? null);

                    if ($title === '' || $tanggalMulai === null) {
                        $agendaSkipped++;
                        continue;
                    }

                    $exists = Agenda::query()
                        ->where('title', $title)
                        ->whereDate('tanggal_mulai', $tanggalMulai)
                        ->where('perkiraan_waktu', $waktu)
                        ->exists();

                    if ($exists) {
                        $agendaSkipped++;
                        continue;
                    }

                    if (! $dryRun) {
                        Agenda::create([
                            'user_id' => $owner->id,
                            'title' => $title,
                            'tanggal_mulai' => $tanggalMulai,
                            'tanggal_selesai' => $this->normalizeDate($row->tanggal_selesai ?? null) ?? $tanggalMulai,
                            'lokasi' => $this->normalizeLokasi($this->decodeText($row->lokasi ?? '')),
                            'lokasi_detail' => $this->nullableText($row->lokasi_detail ?? null),
                            'jenis_rhk' => $this->nullableText($row->jenis_rhk ?? null),
                            'pic' => $this->nullableText($row->pic ?? null),
                            'tim' => $this->splitList($row->tim ?? null),
                            'uraian' => $this->nullableText($row->uraian ?? null),
                            'perkiraan_waktu' => $waktu,
                            'evidence' => $this->mapPaths($row->evidence ?? null),
                            'bukti_permintaan' => $this->mapSinglePath($row->bukti_permintaan ?? null),
                        ]);
                    }

                    $agendaImported++;
                }
            }
        };

        if ($dryRun) {
            $runImport();
            $this->info('[Dry Run] No records were written.');
        } else {
            DB::transaction($runImport);
        }

        $this->info("Laporan imported: {$laporanImported}, skipped: {$laporanSkipped}");
        $this->info("Agenda imported: {$agendaImported}, skipped: {$agendaSkipped}");

        return self::SUCCESS;
    }

    private function decodeText(mixed $value): string
    {
        $raw = (string) ($value ?? '');
        $decoded = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = str_replace(['\\r\\n', '\\n', '\\r'], "\n", $decoded);

        return trim($normalized);
    }

    private function nullableText(mixed $value): ?string
    {
        $text = $this->decodeText($value);

        return $text !== '' ? $text : null;
    }

    private function normalizeDate(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '' || $raw === '0000-00-00') {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($raw)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    private function normalizeLokasi(string $lokasi): string
    {
        if (strcasecmp($lokasi, 'Luar Gedung') === 0) {
            return 'Luar Gedung';
        }

        if (strcasecmp($lokasi, 'Mersela') === 0) {
            return 'Mersela';
        }

        if (strcasecmp($lokasi, 'Salemba') === 0) {
            return 'Salemba';
        }

        return $lokasi !== '' ? $lokasi : 'Mersela';
    }

    /**
     * @return list<string>
     */
    private function splitList(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        if (is_array($raw)) {
            $items = $raw;
        } else {
            $trimmed = trim((string) $raw);
            if (str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                $items = is_array($decoded) ? $decoded : [];
            } else {
                $items = explode(',', $trimmed);
            }
        }

        $result = [];
        foreach ($items as $item) {
            $clean = $this->decodeText($item);
            if ($clean !== '') {
                $result[] = $clean;
            }
        }

        return array_values(array_unique($result));
    }

    /**
     * @return list<string>
     */
    private function mapPaths(mixed $raw): array
    {
        $items = $this->splitList($raw);
        $mapped = [];

        foreach ($items as $item) {
            $path = $this->mapSinglePath($item);
            if ($path !== null) {
                $mapped[] = $path;
            }
        }

        return array_values(array_unique($mapped));
    }

    private function mapSinglePath(mixed $raw): ?string
    {
        $path = str_replace('\\', '/', trim((string) ($raw ?? '')));
        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        foreach (['storage/app/public/', 'public/storage/', 'uploads/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
            }
        }

        $path = ltrim($path, '/');

        return $path !== '' ? $path : null;
    }
}
