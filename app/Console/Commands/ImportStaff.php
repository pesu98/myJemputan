<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ImportStaff extends Command
{
    protected $signature = 'jemputan:import-staff {file : Fail CSV UTF-8}';

    protected $description = 'Import direktori staf untuk pengesahan e-mel rasmi';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_file($file) || ! is_readable($file) || ! ($handle = fopen($file, 'r'))) {
            $this->error('Fail CSV tidak dapat dibaca.');

            return self::FAILURE;
        }

        try {
            $header = fgetcsv($handle, escape: '');
            if ($header) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            }
            if ($header !== ['staff_no', 'department_id', 'name', 'email']) {
                $this->error('Lajur CSV mesti mengikut turutan staff_no,department_id,name,email.');

                return self::FAILURE;
            }

            $count = DB::transaction(function () use ($handle) {
                $count = 0;
                while (($row = fgetcsv($handle, escape: '')) !== false) {
                    if ($row === [null]) {
                        continue;
                    }
                    if (count($row) !== 4) {
                        throw new \UnexpectedValueException('Bilangan lajur tidak sepadan.');
                    }
                    [$number, $department, $name, $email] = array_map('trim', $row);
                    $data = Validator::make([
                        'staff_no' => strtoupper($number),
                        'department_id' => $department,
                        'name' => $name,
                        'email' => strtolower($email),
                    ], [
                        'staff_no' => 'required|max:32|regex:/^[A-Z0-9-]+$/|unique:staff',
                        'department_id' => 'required|integer|exists:departments,id',
                        'name' => 'required|string|max:160',
                        'email' => 'required|email|max:254|unique:staff',
                    ])->validate();

                    DB::table('staff')->insert($data);
                    $count++;
                }

                return $count;
            });
        } catch (ValidationException|\UnexpectedValueException) {
            $this->error('Import dibatalkan kerana ada baris tidak sah atau staf berulang.');

            return self::FAILURE;
        } finally {
            fclose($handle);
        }

        $this->info("$count rekod staf diimport.");

        return self::SUCCESS;
    }
}
