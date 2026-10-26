<div>
    <form wire:submit="simpan" class="space-y-4">

        @if ($galat)
            <div class="notice notice-red">
                {{ $galat }}
            </div>
        @endif

        {{-- Data pribadi --}}
        <x-card title="Data Pribadi" subtitle="Kolom bertanda * wajib diisi">
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="form-label" for="first_name">Nama Depan *</label>
                    <input id="first_name" type="text" wire:model="first_name" class="form-input" placeholder="Budi">
                    @error('first_name') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label" for="middle_name">Nama Tengah</label>
                    <input id="middle_name" type="text" wire:model="middle_name" class="form-input">
                </div>
                <div>
                    <label class="form-label" for="last_name">Nama Belakang</label>
                    <input id="last_name" type="text" wire:model="last_name" class="form-input" placeholder="Santoso">
                </div>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="form-label" for="gender">Jenis Kelamin *</label>
                    <select id="gender" wire:model="gender" class="form-select">
                        <option value="">Pilih…</option>
                        @foreach ($pilihan['jenis_kelamin'] as $item)
                            <option value="{{ $item }}">
                                {{ ['Male' => 'Laki-laki', 'Female' => 'Perempuan', 'Other' => 'Lainnya',
                                    'Transgender' => 'Transgender', 'Genderqueer' => 'Genderqueer',
                                    'Non-Conforming' => 'Non-Conforming',
                                    'Prefer not to say' => 'Tidak ingin menyebutkan'][$item] ?? $item }}
                            </option>
                        @endforeach
                    </select>
                    @error('gender') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label" for="date_of_birth">Tanggal Lahir *</label>
                    <input id="date_of_birth" type="date" wire:model.live="date_of_birth" class="form-input">
                    @error('date_of_birth')
                        <p class="form-error">{{ $message }}</p>
                    @else
                        @if ($this->usia !== null)
                            <p class="form-help">Usia {{ $this->usia }} tahun</p>
                        @endif
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="marital_status">Status Pernikahan</label>
                    <select id="marital_status" wire:model="marital_status" class="form-select">
                        <option value="">Pilih…</option>
                        <option value="Single">Belum Menikah</option>
                        <option value="Married">Menikah</option>
                        <option value="Divorced">Cerai</option>
                        <option value="Widowed">Duda / Janda</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="blood_group">Golongan Darah</label>
                    <select id="blood_group" wire:model="blood_group" class="form-select">
                        <option value="">Pilih…</option>
                        @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $gol)
                            <option value="{{ $gol }}">{{ $gol }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </x-card>

        {{-- Kepegawaian --}}
        <x-card title="Data Kepegawaian">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="form-label" for="company">Perusahaan *</label>
                    <select id="company" wire:model="company" class="form-select">
                        <option value="">Pilih…</option>
                        @foreach ($pilihan['perusahaan'] as $item)
                            <option value="{{ $item }}">{{ $item }}</option>
                        @endforeach
                    </select>
                    @error('company') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label" for="date_of_joining">Tanggal Bergabung *</label>
                    <input id="date_of_joining" type="date" wire:model="date_of_joining" class="form-input">
                    @error('date_of_joining') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label" for="status">Status *</label>
                    <select id="status" wire:model.live="status" class="form-select">
                        <option value="Active">Aktif</option>
                        <option value="Inactive">Tidak Aktif</option>
                        <option value="Suspended">Ditangguhkan</option>
                        <option value="Left">Keluar</option>
                    </select>
                    @error('status') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                @if ($status === 'Left')
                    <div>
                        <label class="form-label" for="relieving_date">Tanggal Berhenti *</label>
                        <input id="relieving_date" type="date" wire:model="relieving_date" class="form-input">
                        @error('relieving_date') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div>
                    <label class="form-label" for="department">Departemen</label>
                    <select id="department" wire:model="department" class="form-select">
                        <option value="">Pilih…</option>
                        @foreach ($pilihan['departemen'] as $item)
                            <option value="{{ $item }}">{{ $item }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label" for="designation">Jabatan</label>
                    <select id="designation" wire:model="designation" class="form-select">
                        <option value="">Pilih…</option>
                        @foreach ($pilihan['jabatan'] as $item)
                            <option value="{{ $item }}">{{ $item }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label" for="employment_type">Jenis Kepegawaian</label>
                    <select id="employment_type" wire:model="employment_type" class="form-select">
                        <option value="">Pilih…</option>
                        @foreach ($pilihan['jenis_kepegawaian'] as $item)
                            <option value="{{ $item }}">{{ $item }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </x-card>

        {{-- Penyetuju --}}
        <x-card title="Atasan & Penyetuju"
                subtitle="Menentukan siapa yang menyetujui pengajuan karyawan ini">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="reports_to">Atasan Langsung</label>
                    <select id="reports_to" wire:model="reports_to" class="form-select">
                        <option value="">Tidak ada</option>
                        @foreach ($pilihan['atasan'] as $nomor => $label)
                            <option value="{{ $nomor }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('reports_to') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label" for="leave_approver">Penyetuju Cuti</label>
                    <select id="leave_approver" wire:model="leave_approver" class="form-select">
                        <option value="">Tidak ada</option>
                        @foreach ($pilihan['penyetuju'] as $email => $nama)
                            <option value="{{ $email }}">{{ $nama }} ({{ $email }})</option>
                        @endforeach
                    </select>
                    @error('leave_approver') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label" for="expense_approver">Penyetuju Biaya</label>
                    <select id="expense_approver" wire:model="expense_approver" class="form-select">
                        <option value="">Tidak ada</option>
                        @foreach ($pilihan['penyetuju'] as $email => $nama)
                            <option value="{{ $email }}">{{ $nama }} ({{ $email }})</option>
                        @endforeach
                    </select>
                    @error('expense_approver') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label" for="shift_request_approver">Penyetuju Permintaan Sif</label>
                    <select id="shift_request_approver" wire:model="shift_request_approver" class="form-select">
                        <option value="">Tidak ada</option>
                        @foreach ($pilihan['penyetuju'] as $email => $nama)
                            <option value="{{ $email }}">{{ $nama }} ({{ $email }})</option>
                        @endforeach
                    </select>
                    @error('shift_request_approver') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            @if (empty($pilihan['penyetuju']))
                <p class="mt-3 text-xs text-dim">
                    Daftar akun pengguna tidak dapat dimuat dari ERP HPY, sehingga penyetuju belum dapat dipilih.
                </p>
            @endif
        </x-card>

        {{-- Kontak --}}
        <x-card title="Kontak & Akun">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="user_id">Email Akun Portal</label>
                    <input id="user_id" type="email" wire:model="user_id" class="form-input"
                           placeholder="nama@perusahaan.com">
                    <p class="form-help">
                        Diisi bila karyawan sudah punya akun ERP HPY; inilah yang menautkan karyawan dengan akun masuk.
                    </p>
                    @error('user_id') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label" for="cell_number">Nomor Ponsel</label>
                    <input id="cell_number" type="text" wire:model="cell_number" class="form-input" placeholder="08xxxxxxxxxx">
                    @error('cell_number') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label" for="personal_email">Email Pribadi</label>
                    <input id="personal_email" type="email" wire:model="personal_email" class="form-input">
                    @error('personal_email') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label" for="company_email">Email Perusahaan</label>
                    <input id="company_email" type="email" wire:model="company_email" class="form-input">
                    @error('company_email') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="form-label" for="current_address">Alamat</label>
                    <textarea id="current_address" wire:model="current_address" rows="2" class="form-textarea"></textarea>
                    @error('current_address') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-card>

        <div class="flex items-center justify-end gap-2">
            <a href="{{ $employeeId ? route('employees.show', $employeeId) : route('employees.index') }}"
               class="btn-outline">Batal</a>

            <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="simpan">
                    {{ $employeeId ? 'Simpan Perubahan' : 'Simpan Karyawan' }}
                </span>
                <span wire:loading wire:target="simpan">Menyimpan…</span>
            </button>
        </div>
    </form>
</div>
