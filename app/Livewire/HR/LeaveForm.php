<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\LeaveService;
use Illuminate\Support\Carbon;
use Livewire\Component;

/**
 * Formulir pengajuan cuti.
 */
class LeaveForm extends Component
{
    public bool $terbuka = false;

    public string $leave_type = '';

    public string $from_date = '';

    public string $to_date = '';

    public bool $half_day = false;

    public string $half_day_date = '';

    public string $description = '';

    public array $jenisCuti = [];

    public array $saldo = [];

    public ?string $galat = null;

    public function mount(LeaveService $cuti): void
    {
        $this->jenisCuti = $cuti->jenisCuti();
        $this->from_date = now()->toDateString();
        $this->to_date = now()->toDateString();
    }

    public function muatSaldo(LeaveService $cuti): void
    {
        $karyawan = auth()->user()->employee_id;

        if (! $karyawan) {
            return;
        }

        try {
            $this->saldo = $cuti->saldo($karyawan);
        } catch (ErpException $e) {
            $this->saldo = [];
        }
    }

    public function buka(): void
    {
        $this->terbuka = true;
        $this->galat = null;
    }

    public function tutup(): void
    {
        $this->terbuka = false;
        $this->reset(['leave_type', 'half_day', 'half_day_date', 'description', 'galat']);
        $this->from_date = now()->toDateString();
        $this->to_date = now()->toDateString();
    }

    protected function rules(): array
    {
        return [
            'leave_type' => ['required', 'string'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'half_day' => ['boolean'],
            'half_day_date' => ['nullable', 'date'],
            'description' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    protected function messages(): array
    {
        return [
            'leave_type.required' => 'Jenis cuti wajib dipilih.',
            'from_date.required' => 'Tanggal mulai wajib diisi.',
            'to_date.required' => 'Tanggal selesai wajib diisi.',
            'to_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'description.required' => 'Alasan cuti wajib diisi.',
            'description.min' => 'Alasan cuti terlalu singkat.',
        ];
    }

    public function getJumlahHariProperty(): int
    {
        if (! $this->from_date || ! $this->to_date) {
            return 0;
        }

        try {
            $mulai = Carbon::parse($this->from_date);
            $selesai = Carbon::parse($this->to_date);
        } catch (\Throwable $e) {
            return 0;
        }

        if ($selesai->lt($mulai)) {
            return 0;
        }

        return $this->half_day ? 1 : $mulai->diffInDays($selesai) + 1;
    }

    public function ajukan(LeaveService $cuti): void
    {
        $this->validate();

        $karyawan = auth()->user()->employee_id;

        if (! $karyawan) {
            $this->galat = 'Akun Anda belum tertaut dengan data karyawan di ERP HPY.';

            return;
        }

        try {
            $cuti->ajukan([
                'employee' => $karyawan,
                'leave_type' => $this->leave_type,
                'from_date' => $this->from_date,
                'to_date' => $this->to_date,
                'half_day' => $this->half_day,
                'half_day_date' => $this->half_day ? ($this->half_day_date ?: $this->from_date) : null,
                'description' => $this->description,
            ]);

            $this->tutup();
            $this->dispatch('toast', type: 'success', message: 'Pengajuan cuti berhasil dikirim.');
            $this->dispatch('cuti-diperbarui');
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.hr.leave-form');
    }
}
