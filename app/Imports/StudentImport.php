<?php

namespace App\Imports;

use App\Models\DataStudent;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Events\ImportFailed;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class StudentImport extends StringValueBinder implements ToCollection, WithCustomValueBinder, WithEvents, WithHeadingRow
{
    use Importable, SkipsErrors;

    /**,
    * @param Collection $collection
    */
    public function collection(Collection $rows)
    {
        foreach ($rows as $rowNumber => $row) {
            try {
                $student = Student::updateOrCreate([
                    'nisn' => $row['nisn'],
                    'nis' => $row['nis'],
                ], [
                    'nisn' => $row['nisn'],
                    'nis' => $row['nis'],
                    'name' => $row['nama_lengkap'],
                    'gender' => $this->normalizeGender($row['jenis_kelamin']),
                    'city_born' => $row['tempat_lahir'],
                    'birthday' => $this->formatImportDate($row['tanggal_lahir']),
                    'nick_name' => $row['nama_panggilan'],
                ]);

                DataStudent::updateOrCreate([
                    'student_id' => $student->id,
                ], [
                    'student_id' => $student->id,
                    'student_address' => $row['alamat_siswa'],
                    'student_province' => $row['provinsi_siswa'],
                    'student_city' => $row['kota_siswa'],
                    'student_district' => $row['kecamatan_siswa'],
                    'student_village' => $row['kelurahan_siswa'],
                    'religion' => $row['agama'],
                    'previous_school' => $row['asal_sekolah'],
                    'date_received' => $this->formatImportDate($row['tanggal_diterima']),
                    'grade_received' => $row['diterima_kelas'],
                    'father_name' => $row['nama_ayah'],
                    'father_education' => $row['pendidikan_ayah'],
                    'father_occupation' => $row['pekerjaan_ayah'],
                    'father_phone' => $row['telp_ayah'],
                    'mother_name' => $row['nama_ibu'],
                    'mother_education' => $row['pendidikan_ibu'],
                    'mother_occupation' => $row['pekerjaan_ibu'],
                    'mother_phone' => $row['telp_ibu'],
                    'guardian_name' => $row['nama_wali'],
                    'guardian_education' => $row['pendidikan_wali'],
                    'guardian_occupation' => $row['pekerjaan_wali'],
                    'guardian_phone' => $row['telp_wali'],
                    'guardian_address' => $row['alamat_wali'],
                    // 'guardian_village' => $row['kelurahan_wali'],
                    'parent_address' => $row['alamat_orangtua'],
                    'parent_village' => $row['kelurahan_orangtua'],
                    'parent_address' => $row['alamat_orangtua'],
                    'parent_province' => $row['provinsi_orangtua'],
                    'parent_city' => $row['kota_orangtua'],
                    'parent_district' => $row['kecamatan_orangtua'],
                    'parent_village' => $row['kelurahan_orangtua'],
                ]);
            } catch (\Throwable $e) {
                Log::error('Student import row failed.', [
                    'row_index' => $rowNumber,
                    'exception' => $e,
                ]);

                session()->push('import_errors', [
                    'row' => $row,
                    'error' => $e->getMessage(),
                ]);
            }

        }
    }

    private function formatImportDate($value): string
    {
        if (is_numeric($value)) {
            return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value)->format('Y-m-d');
        }

        $date = \DateTimeImmutable::createFromFormat('!d/m/Y', trim((string) $value));
        $errors = \DateTimeImmutable::getLastErrors();

        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new \InvalidArgumentException('Tanggal harus berupa serial Excel atau berformat dd/mm/yyyy.');
        }

        return $date->format('Y-m-d');
    }

    private function normalizeGender($value): string
    {
        return match (Str::lower(trim((string) $value))) {
            'male', 'laki-laki' => 'laki-laki',
            'female', 'perempuan' => 'perempuan',
            default => throw new \InvalidArgumentException(
                'Jenis kelamin harus male/female atau laki-laki/perempuan.'
            ),
        };
    }

    public function registerEvents(): array
    {
        return [
            ImportFailed::class => static function (ImportFailed $event): void {
                Log::error('Student import failed.', [
                    'exception' => $event->getException(),
                ]);
            },
        ];
    }
}
