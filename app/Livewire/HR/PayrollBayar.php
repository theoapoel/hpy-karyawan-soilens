<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\PayrollPembayaranService;
use Livewire\Component;

/**
 * Tombol "Bayarkan" pada detail Payroll Entry: membuat dan mengajukan
 * Journal Entry pembayaran gaji (debit Hutang Gaji, kredit kas/bank).
 */
class PayrollBayar extends Component
{
    public string $nomor;

    public array $dokumen = [];

    public bool $terbuka = false;

    public ?string $galat = null;

    public string $akun = '';

    public string $tanggal = '';

    public string $keterangan = '';

    public array $pilihanAkun = [];

    public array $slip = [];

    public float $total = 0;

    public array $jurnal = [];

    public function mount(string $nomor, array $dokumen): void
    {
        $this->nomor = $nomor;
        $this->dokumen = $dokumen;
        $this->tanggal = now()->toDateString();
    }

    /** Tombol tampil untuk HR Manager begitu Payroll Entry diajukan. */
    public function tampil(): bool
    {
        return (bool) auth()->user()?->isHrManager() && (int) ($this->dokumen['docstatus'] ?? 0) === 1;
    }

    /** Pembayaran hanya boleh setelah seluruh slip gaji diajukan. */
    public function bolehBayar(): bool
    {
        return $this->tampil() && (int) ($this->dokumen['salary_slips_submitted'] ?? 0) === 1;
    }

    public function buka(PayrollPembayaranService $layanan): void
    {
        abort_unless($this->bolehBayar(), 403);
        $this->galat = null;

        try {
            $r = $layanan->ringkasan($this->nomor);
            $company = $r['payroll_entry']['company'];

            $this->slip = $r['slip'];
            $this->total = $r['total'];
            $this->jurnal = $r['jurnal'];
            $this->pilihanAkun = $layanan->akunPembayaran($company);
            $this->akun = $this->akun ?: ($layanan->akunBawaan($company) ?? array_key_first($this->pilihanAkun) ?? '');
            $this->keterangan = $this->keterangan ?: 'Pembayaran gaji '.\Illuminate\Support\Carbon::parse($r['payroll_entry']['start_date'])->translatedFormat('F Y');
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
        }

        $this->terbuka = true;
    }

    public function tutup(): void
    {
        $this->terbuka = false;
    }

    public function bayar(PayrollPembayaranService $layanan): void
    {
        abort_unless($this->bolehBayar(), 403);

        $this->validate([
            'akun' => 'required|string',
            'tanggal' => 'required|date',
            'keterangan' => 'nullable|string|max:255',
        ], [], ['akun' => 'akun pembayaran', 'tanggal' => 'tanggal bayar']);

        try {
            $jurnal = $layanan->bayar($this->nomor, $this->akun, $this->tanggal, $this->keterangan ?: null);
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();

            return;
        }

        session()->flash('success', "Gaji dibayarkan. Jurnal $jurnal (Bank Entry) telah diajukan di ERP HPY: Rp ".number_format($this->total, 0, ',', '.').' dari '.$this->akun.'.');

        $this->redirect(route('modul.show', ['payroll-entry', $this->nomor]));
    }

    public function render()
    {
        return view('livewire.hr.payroll-bayar', ['tampil' => $this->tampil(), 'boleh' => $this->bolehBayar()]);
    }
}
