<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. users.lokasi_pondok (nullable: 'pondok', 'rusun', atau null = semua/lintas lokasi)
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'lokasi_pondok')) {
            Schema::table('users', function (Blueprint $table) {
                $after = Schema::hasColumn('users', 'is_guru_pondok') ? 'is_guru_pondok' : 'primary_lembaga_id';
                $table->string('lokasi_pondok', 20)->nullable()->after($after)->index();
            });
        }

        // 2. permission_templates.lokasi_pondok
        if (Schema::hasTable('permission_templates') && !Schema::hasColumn('permission_templates', 'lokasi_pondok')) {
            Schema::table('permission_templates', function (Blueprint $table) {
                $after = Schema::hasColumn('permission_templates', 'lembaga_ids') ? 'lembaga_ids' : 'default_role';
                $table->string('lokasi_pondok', 20)->nullable()->after($after);
            });
        }

        // 3. kamars.lokasi_pondok + composite unique (lokasi_pondok, nama_kamar)
        if (Schema::hasTable('kamars')) {
            if (!Schema::hasColumn('kamars', 'lokasi_pondok')) {
                Schema::table('kamars', function (Blueprint $table) {
                    $after = Schema::hasColumn('kamars', 'lembaga_id') ? 'lembaga_id' : 'id';
                    $table->string('lokasi_pondok', 20)->default('pondok')->after($after)->index();
                });
            }

            $this->replaceKamarUniqueIndex();
            $this->backfillKamars();
        }

        // 4. master_kelas_pengajians.lokasi_pondok
        if (Schema::hasTable('master_kelas_pengajians')) {
            if (!Schema::hasColumn('master_kelas_pengajians', 'lokasi_pondok')) {
                Schema::table('master_kelas_pengajians', function (Blueprint $table) {
                    $after = Schema::hasColumn('master_kelas_pengajians', 'jenjang') ? 'jenjang' : 'nama_kelas';
                    $table->string('lokasi_pondok', 20)->default('pondok')->after($after)->index();
                });
            }

            $this->backfillKelasPengajian();
        }

        // 5. master_devices.lokasi_pondok
        if (Schema::hasTable('master_devices')) {
            if (!Schema::hasColumn('master_devices', 'lokasi_pondok')) {
                Schema::table('master_devices', function (Blueprint $table) {
                    $after = Schema::hasColumn('master_devices', 'kategori_area') ? 'kategori_area' : 'nama_lokasi';
                    $table->string('lokasi_pondok', 20)->nullable()->after($after)->index();
                });
            }

            $this->backfillDevices();
        }

        // 6. master_sesis.lokasi_pondok
        if (Schema::hasTable('master_sesis')) {
            if (!Schema::hasColumn('master_sesis', 'lokasi_pondok')) {
                Schema::table('master_sesis', function (Blueprint $table) {
                    $after = Schema::hasColumn('master_sesis', 'kategori') ? 'kategori' : 'nama_sesi';
                    $table->string('lokasi_pondok', 20)->nullable()->after($after)->index();
                });
            }

            $this->backfillSesis();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('master_sesis') && Schema::hasColumn('master_sesis', 'lokasi_pondok')) {
            Schema::table('master_sesis', function (Blueprint $table) {
                $table->dropIndex(['lokasi_pondok']);
                $table->dropColumn('lokasi_pondok');
            });
        }

        if (Schema::hasTable('master_devices') && Schema::hasColumn('master_devices', 'lokasi_pondok')) {
            Schema::table('master_devices', function (Blueprint $table) {
                $table->dropIndex(['lokasi_pondok']);
                $table->dropColumn('lokasi_pondok');
            });
        }

        if (Schema::hasTable('master_kelas_pengajians') && Schema::hasColumn('master_kelas_pengajians', 'lokasi_pondok')) {
            Schema::table('master_kelas_pengajians', function (Blueprint $table) {
                $table->dropIndex(['lokasi_pondok']);
                $table->dropColumn('lokasi_pondok');
            });
        }

        if (Schema::hasTable('kamars') && Schema::hasColumn('kamars', 'lokasi_pondok')) {
            if ($this->hasIndex('kamars', 'kamars_lokasi_nama_unique')) {
                Schema::table('kamars', function (Blueprint $table) {
                    $table->dropUnique('kamars_lokasi_nama_unique');
                });
            }
            Schema::table('kamars', function (Blueprint $table) {
                $table->dropIndex(['lokasi_pondok']);
                $table->dropColumn('lokasi_pondok');
            });
        }

        if (Schema::hasTable('permission_templates') && Schema::hasColumn('permission_templates', 'lokasi_pondok')) {
            Schema::table('permission_templates', function (Blueprint $table) {
                $table->dropColumn('lokasi_pondok');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'lokasi_pondok')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['lokasi_pondok']);
                $table->dropColumn('lokasi_pondok');
            });
        }
    }

    protected function hasIndex(string $table, string $indexName): bool
    {
        $driver = DB::getDriverName();

        try {
            if ($driver === 'sqlite') {
                $indexes = DB::select("PRAGMA index_list('{$table}')");
                foreach ($indexes as $idx) {
                    if (strcasecmp((string) ($idx->name ?? ''), $indexName) === 0) {
                        return true;
                    }
                }
                return false;
            }

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $dbName = DB::getDatabaseName();
                $rows = DB::select(
                    'SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?',
                    [$dbName, $table, $indexName]
                );
                return !empty($rows);
            }
        } catch (\Throwable $e) {
            return false;
        }

        return false;
    }

    protected function replaceKamarUniqueIndex(): void
    {
        if ($this->hasIndex('kamars', 'kamars_nama_kamar_unique')) {
            Schema::table('kamars', function (Blueprint $table) {
                $table->dropUnique('kamars_nama_kamar_unique');
            });
        }

        if (!$this->hasIndex('kamars', 'kamars_lokasi_nama_unique')) {
            Schema::table('kamars', function (Blueprint $table) {
                $table->unique(['lokasi_pondok', 'nama_kamar'], 'kamars_lokasi_nama_unique');
            });
        }
    }

    protected function normalizeKamarKey(?string $nama): string
    {
        $clean = mb_strtolower(trim((string) $nama), 'UTF-8');
        return trim((string) preg_replace('/^kamar\s+/iu', '', $clean));
    }

    protected function isRusunKeyword(?string $text): bool
    {
        $low = mb_strtolower(trim((string) $text), 'UTF-8');
        if ($low === '') {
            return false;
        }

        return str_contains($low, 'rusun') || (bool) preg_match('/(?<![a-z0-9])sma(?![a-z0-9])/i', $low);
    }

    protected function backfillKamars(): void
    {
        $kamars = DB::table('kamars')->get(['id', 'nama_kamar', 'lokasi_pondok']);
        if ($kamars->isEmpty()) {
            return;
        }

        $siswasByKamar = [];
        if (Schema::hasTable('siswas')) {
            $siswas = DB::table('siswas')
                ->whereNotNull('kamar')
                ->where('kamar', '!=', '')
                ->where('kamar', '!=', '-')
                ->get(['kamar', 'jenjang', 'status']);

            foreach ($siswas as $s) {
                $status = strtolower(trim((string) ($s->status ?? 'aktif')));
                if (in_array($status, ['lulus', 'mutasi', 'keluar', 'alumni', 'nonaktif', 'ditolak'], true)) {
                    continue;
                }
                $key = $this->normalizeKamarKey($s->kamar);
                if ($key !== '') {
                    $siswasByKamar[$key][] = strtolower(trim((string) ($s->jenjang ?? '')));
                }
            }
        }

        foreach ($kamars as $k) {
            $lokasi = 'pondok';
            if ($this->isRusunKeyword($k->nama_kamar)) {
                $lokasi = 'rusun';
            } else {
                $key = $this->normalizeKamarKey($k->nama_kamar);
                $jenjangs = $siswasByKamar[$key] ?? [];
                if (!empty($jenjangs)) {
                    $allSma = true;
                    foreach ($jenjangs as $j) {
                        if (!str_contains($j, 'sma')) {
                            $allSma = false;
                            break;
                        }
                    }
                    if ($allSma) {
                        $lokasi = 'rusun';
                    }
                }
            }

            DB::table('kamars')->where('id', $k->id)->update(['lokasi_pondok' => $lokasi]);
        }
    }

    protected function backfillKelasPengajian(): void
    {
        $rows = DB::table('master_kelas_pengajians')->get(['id', 'nama_kelas', 'kode_kelas', 'jenjang']);
        foreach ($rows as $row) {
            $jenjang = strtolower(trim((string) ($row->jenjang ?? '')));
            $lokasi = ($jenjang === 'sma' || $this->isRusunKeyword($row->nama_kelas) || $this->isRusunKeyword($row->kode_kelas))
                ? 'rusun'
                : 'pondok';

            DB::table('master_kelas_pengajians')->where('id', $row->id)->update(['lokasi_pondok' => $lokasi]);
        }
    }

    protected function backfillDevices(): void
    {
        $devices = DB::table('master_devices')->get(['id', 'device_id', 'nama_lokasi', 'kategori_area']);
        foreach ($devices as $d) {
            $area = strtolower(trim((string) ($d->kategori_area ?? '')));
            if ($area === 'sekolah') {
                continue;
            }

            $lokasi = ($this->isRusunKeyword($d->device_id) || $this->isRusunKeyword($d->nama_lokasi))
                ? 'rusun'
                : 'pondok';

            DB::table('master_devices')->where('id', $d->id)->update(['lokasi_pondok' => $lokasi]);
        }
    }

    protected function backfillSesis(): void
    {
        $deviceLokasiMap = [];
        if (Schema::hasTable('master_devices') && Schema::hasColumn('master_devices', 'lokasi_pondok')) {
            foreach (DB::table('master_devices')->get(['device_id', 'lokasi_pondok']) as $d) {
                $deviceLokasiMap[$d->device_id] = $d->lokasi_pondok;
            }
        }

        $allocBySesi = [];
        if (Schema::hasTable('sesi_device_allocations')) {
            foreach (DB::table('sesi_device_allocations')->get(['master_sesi_id', 'device_id']) as $a) {
                if (!empty($a->device_id)) {
                    $allocBySesi[$a->master_sesi_id][] = $a->device_id;
                }
            }
        }

        $sesis = DB::table('master_sesis')->get(['id', 'kode_sesi', 'nama_sesi', 'kategori', 'device_id_target']);
        foreach ($sesis as $s) {
            $kat = strtolower(trim((string) ($s->kategori ?? '')));
            if (in_array($kat, ['sekolah', 'pegawai'], true)) {
                continue;
            }

            $devIds = $allocBySesi[$s->id] ?? [];
            if (!empty($s->device_id_target)) {
                $devIds[] = $s->device_id_target;
            }

            $foundLocations = [];
            foreach (array_unique($devIds) as $devId) {
                $dl = $deviceLokasiMap[$devId] ?? null;
                if (in_array($dl, ['pondok', 'rusun'], true)) {
                    $foundLocations[$dl] = true;
                }
            }

            if (count($foundLocations) > 1) {
                $lokasi = 'semua';
            } elseif (isset($foundLocations['rusun'])) {
                $lokasi = 'rusun';
            } elseif (isset($foundLocations['pondok'])) {
                $lokasi = 'pondok';
            } elseif ($this->isRusunKeyword($s->kode_sesi) || $this->isRusunKeyword($s->nama_sesi)) {
                $lokasi = 'rusun';
            } else {
                $lokasi = 'pondok';
            }

            DB::table('master_sesis')->where('id', $s->id)->update(['lokasi_pondok' => $lokasi]);
        }
    }
};
