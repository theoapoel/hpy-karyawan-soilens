<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\EmployeeService;
use Illuminate\Support\Carbon;
use Livewire\Component;

/**
 * Formulir tambah dan ubah data karyawan.
 */
class EmployeeForm extends Component
{
    /** Kolom penyetuju; boleh dikosongkan sehingga tetap dikirim walau bernilai kosong. */
    public const KOLOM_PENYETUJU = ['reports_to', 'leave_approver', 'expense_approver', 'shift_request_approver'];

    /** Nomor karyawan yang sedang diubah; kosong berarti menambah data baru. */
    public ?string $employeeId = null;

    // Data pribadi
    public string $first_name = '';

    public string $middle_name = '';

    public string $last_name = '';

    public string $gender = '';

    public string $date_of_birth = '';

    public string $marital_status = '';

    public string $blood_group = '';

    // Kepegawaian
    public string $company = '';

    public string $status = 'Active';

    public string $date_of_joining = '';

    /** Tanggal berhenti; wajib saat status "Left" (Keluar). */
    public string $relieving_date = '';

    public string $department = '';

    public string $designation = '';

    public string $employment_type = '';

    public string $user_id = '';

    // Penyetuju
    public string $reports_to = '';

    public string $leave_approver = '';

    public string $expense_approver = '';

    public string $shift_request_approver = '';

    // Kontak
    public string $cell_number = '';

    public string $personal_email = '';

    public string $company_email = '';

    public string $current_address = '';

    public ?string $galat = null;

    public array $pilihan = [];

    public function mount(EmployeeService $karyawan, ?string $employeeId = null): void
    {
        abort_unless(auth()->user()->isHrManager(), 403, 'Hanya Manajer HR yang dapat mengubah data karyawan.');

        $this->pilihan = [
            'perusahaan' => $karyawan->perusahaan(),
            'departemen' => $karyawan->departemen(),
            'jabatan' => $karyawan->jabatan(),
            'jenis_kelamin' => $karyawan->jenisKelamin(),
            'jenis_kepegawaian' => $karyawan->jenisKepegawaian(),
            'penyetuju' => $karyawan->calonPenyetuju(),
            'atasan' => $karyawan->calonAtasan($employeeId),
        ];

        $this->company = $this->pilihan['perusahaan'][0] ?? '';
        $this->date_of_joining = now()->toDateString();

        if ($employeeId) {
            $this->employeeId = $employeeId;
            $this->isiDariServer($karyawan, $employeeId);
        }
    }

    protected function isiDariServer(EmployeeService $karyawan, string $employeeId): void
    {
        try {
            $data = $karyawan->detail($employeeId);
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();

            return;
        }

        foreach ([
            'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'marital_status',
            'blood_group', 'company', 'status', 'date_of_joining', 'relieving_date', 'department', 'designation',
            'employment_type', 'user_id', 'cell_number', 'personal_email', 'company_email', 'current_address',
            ...self::KOLOM_PENYETUJU,
        ] as $kolom) {
            $this->{$kolom} = (string) ($data[$kolom] ?? '');
        }
    }

    protected function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:60'],
            'middle_name' => ['nullable', 'string', 'max:60'],
            'last_name' => ['nullable', 'string', 'max:60'],
            'gender' => ['required', 'string'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'marital_status' => ['nullable', 'string'],
            'blood_group' => ['nullable', 'string'],
            'company' => ['required', 'string'],
            'status' => ['required', 'in:Active,Inactive,Suspended,Left'],
            'date_of_joining' => ['required', 'date', 'after:date_of_birth'],
            'relieving_date' => ['nullable', 'required_if:status,Left', 'date', 'after_or_equal:date_of_joining'],
            'department' => ['nullable', 'string'],
            'designation' => ['nullable', 'string'],
            'employment_type' => ['nullable', 'string'],
            'user_id' => ['nullable', 'email'],
            'reports_to' => [
                'nullable',
                'string',
                function (string $atribut, mixed $nilai, callable $gagal) {
                    if ($nilai !== '' && $nilai === $this->employeeId) {
                        $gagal('Karyawan tidak dapat menjadi atasan bagi dirinya sendiri.');
                    }
                },
            ],
            'leave_approver' => ['nullable', 'email'],
            'expense_approver' => ['nullable', 'email'],
            'shift_request_approver' => ['nullable', 'email'],
            'cell_number' => ['nullable', 'string', 'max:25'],
            'personal_email' => ['nullable', 'email'],
            'company_email' => ['nullable', 'email'],
            'current_address' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function messages(): array
    {
        return [
            'first_name.required' => 'Nama depan wajib diisi.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'date_of_birth.required' => 'Tanggal lahir wajib diisi.',
            'date_of_birth.before' => 'Tanggal lahir harus sebelum hari ini.',
            'company.required' => 'Perusahaan wajib dipilih.',
            'status.required' => 'Status wajib dipilih.',
            'date_of_joining.required' => 'Tanggal bergabung wajib diisi.',
            'date_of_joining.after' => 'Tanggal bergabung harus setelah tanggal lahir.',
            'relieving_date.required_if' => 'Tanggal berhenti wajib diisi saat status Keluar.',
            'relieving_date.after_or_equal' => 'Tanggal berhenti tidak boleh sebelum tanggal bergabung.',
            'user_id.email' => 'Format email akun tidak valid.',
            'leave_approver.email' => 'Penyetuju cuti harus berupa email akun pengguna.',
            'expense_approver.email' => 'Penyetuju biaya harus berupa email akun pengguna.',
            'shift_request_approver.email' => 'Penyetuju permintaan sif harus berupa email akun pengguna.',
            'personal_email.email' => 'Format email pribadi tidak valid.',
            'company_email.email' => 'Format email perusahaan tidak valid.',
        ];
    }

    /** Usia karyawan, ditampilkan sebagai bantuan pengisian. */
    public function getUsiaProperty(): ?int
    {
        if (! $this->date_of_birth) {
            return null;
        }

        try {
            return (int) Carbon::parse($this->date_of_birth)->diffInYears(now());
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function simpan(EmployeeService $karyawan)
    {
        $data = $this->validate();

        // Status selain "Left" tidak boleh menyisakan tanggal berhenti di server.
        if ($this->status !== 'Left') {
            $data['relieving_date'] = '';
        }

        // Kolom kosong tidak dikirim agar tidak menimpa data yang sudah ada di server.
        // Pengecualian saat mengubah data: penyetuju yang dikosongkan berarti dicabut,
        // dan tanggal berhenti dikosongkan saat status bukan "Left".
        $muatan = collect($data)
            ->filter(fn ($nilai, $kolom) => ($nilai !== '' && $nilai !== null)
                || ($this->employeeId && in_array($kolom, self::KOLOM_PENYETUJU, true))
                || ($this->employeeId && $kolom === 'relieving_date'))
            ->all();

        try {
            if ($this->employeeId) {
                $karyawan->perbarui($this->employeeId, $muatan);
                $nomor = $this->employeeId;
                $pesan = 'Data karyawan berhasil diperbarui.';
            } else {
                $hasil = $karyawan->simpan($muatan);
                $nomor = $hasil['name'] ?? null;
                $pesan = 'Karyawan baru berhasil ditambahkan'.($nomor ? ' dengan nomor '.$nomor.'.' : '.');
            }
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();

            return null;
        }

        $karyawan->segarkanPilihan();
        session()->flash('success', $pesan);

        return $nomor
            ? $this->redirectRoute('employees.show', $nomor, navigate: false)
            : $this->redirectRoute('employees.index', navigate: false);
    }

    public function render()
    {
        return view('livewire.hr.employee-form');
    }
}
