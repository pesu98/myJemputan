<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffDirectory
{
    public function employee(string $number): array
    {
        $key = config('services.mystaff.key');
        $unavailable = 'Semakan MyStaff tidak tersedia. Sila cuba lagi atau hubungi urus setia.';
        if (! $key) {
            throw ValidationException::withMessages(['staff_no' => $unavailable]);
        }
        try {
            $response = Http::acceptJson()->withHeader('X-API-Key', $key)->withoutRedirecting()
                ->timeout(8)->get('https://mystaff.mbip.my/api/v1/pekerja/'.rawurlencode($number));
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['staff_no' => $unavailable]);
        }
        if ($response->notFound()) {
            throw ValidationException::withMessages(['staff_no' => 'Tiada rekod pekerja aktif untuk nombor ini.']);
        }
        $record = $response->json('data');
        if (! $response->successful() || ! is_array($record) || strcasecmp((string) ($record['no_pekerja'] ?? ''), $number) !== 0
            || ! is_string($record['nama'] ?? null) || trim($record['nama']) === '') {
            throw ValidationException::withMessages(['staff_no' => $unavailable]);
        }

        $departments = DB::table('departments')->get()->keyBy(fn ($row) => $this->normalized($row->name));
        // Only consult the lower levels when MyStaff supplies no department.
        $levels = filled($record['jabatan'] ?? null) ? ['jabatan'] : ['bahagian', 'unit'];
        foreach ($levels as $level) {
            $label = $record[$level] ?? '';
            if (is_string($label) && ($department = $departments->get($this->normalized($label)))) {
                return ['name' => trim($record['nama']), 'department' => $department->name, 'department_id' => $department->id];
            }
        }
        throw ValidationException::withMessages(['staff_no' => 'Jabatan pekerja belum dipadankan dengan kuota. Sila hubungi urus setia.']);
    }

    private function normalized(string $name): string
    {
        return (string) Str::of($name)->lower()->replace('&', ' dan ')
            ->replaceMatches('/^\s*(jabatan|bahagian|unit)\s+/u', '')
            ->replaceMatches('/\s*\((osc|one stop centre|cob|commissioner of building)\)/u', '')->replaceMatches('/[^a-z0-9]/', '');
    }
}
