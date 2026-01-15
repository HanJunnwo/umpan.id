{{-- start modal edit --}}
@foreach ($venues as $venue)
    <div class="modal fade" id="modal-edit{{ $venue->id }}" data-province-id="{{ $venue->province_id }}"
        data-regency-id="{{ $venue->regency_id }}" data-district-id="{{ $venue->district_id }}">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="modalEditLabel{{ $venue->id }}">Edit Venue</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('venues.update', $venue->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                        {{-- GAMBAR SECTION --}}
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="bi bi-images me-2"></i>Gambar Venue (Maksimal 5)</h6>
                            </div>

                            <div class="card-body">
                                {{-- Preview gambar existing --}}
                                @if ($venue->images->count() > 0)
                                    <div class="mb-2">
                                        <small class="text-muted">Gambar saat ini:</small>
                                        <div class="d-flex gap-2 flex-wrap">
                                            @foreach ($venue->images as $img)
                                                <div class="position-relative">
                                                    <img src="{{ asset('storage/' . $img->image_path) }}"
                                                        class="img-thumbnail"
                                                        style="width: 100px; height: 100px; object-fit: cover;">

                                                    {{-- Checkbox untuk menghapus gambar (Lebih aman pakai checkbox hidden) --}}
                                                    <div class="form-check position-absolute top-0 end-0 m-1">
                                                        <input class="form-check-input bg-danger border-0"
                                                            type="checkbox" name="delete_images[]"
                                                            value="{{ $img->id }}" title="Centang untuk menghapus"
                                                            style="width: 20px; height: 20px;">
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        <small class="text-danger d-block mt-1" style="font-size: 11px;">* Centang kotak
                                            merah pada gambar untuk menghapusnya saat Update</small>
                                    </div>
                                @endif

                                {{-- AREA UPLOAD BARU (ID DIBUAT UNIK) --}}
                                <div id="drop-area-wrapper-{{ $venue->id }}" class="p-2 rounded drop-area-wrapper"
                                    data-id="{{ $venue->id }}" style="transition: all 0.3s ease;">

                                    <div id="visual-drop-box-{{ $venue->id }}"
                                        class="upload-area border-2 border-dashed rounded p-4 text-center mb-3"
                                        style="border-color: #dee2e6; cursor: pointer; background-color: #fff;">
                                        <i class="bi bi-cloud-upload fs-1 text-primary"></i>
                                        <p class="mb-0 mt-2">Klik atau drag & drop gambar baru</p>
                                    </div>

                                    <input type="file" name="images[]" id="imageInput-{{ $venue->id }}" multiple
                                        accept="image/*" class="d-none">

                                    <div id="imagePreviewContainer-{{ $venue->id }}" class="row g-3">
                                        {{-- Preview gambar baru muncul di sini --}}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- NAMA LAPANGAN --}}
                        <div class="mb-3">
                            <label for="name{{ $venue->id }}" class="form-label">Nama Lapangan</label>
                            <input type="text" name="name"
                                class="form-control @error('name') is-invalid @enderror" id="name{{ $venue->id }}"
                                value="{{ old('name', $venue->name) }}" required>
                            @error('name')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        {{-- DESCRIPTION --}}
                        <div class="mb-3">
                            <label for="description{{ $venue->id }}" class="form-label">Deskripsi</label>
                            <textarea name="description" class="form-control @error('description') is-invalid @enderror"
                                id="description{{ $venue->id }}" rows="3" required>{{ old('description', $venue->description) }}</textarea>
                            @error('description')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        {{-- FASILITAS --}}
                        <div class="mb-3">
                            <label for="facilities{{ $venue->id }}" class="form-label">Fasilitas</label>
                            <textarea name="facilities" class="form-control @error('facilities') is-invalid @enderror"
                                id="facilities{{ $venue->id }}" rows="3" required>{{ old('facilities', $venue->facilities) }}</textarea>
                            <small class="text-muted">Contoh: Parkir luas, Kantin, Toilet bersih, WiFi</small>
                            @error('facilities')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        {{-- KOTA --}}
                        <div class="mb-3">
                            {{-- SECTION: LOKASI --}}
                            <div class="card border-0 shadow-sm mb-4">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0"><i class="bi bi-geo-alt me-2 text-primary"></i>Lokasi</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        {{-- Provinsi --}}
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label fw-semibold">Provinsi <span
                                                    class="text-danger">*</span></label>

                                            {{-- Event onchange memanggil fungsi JS --}}
                                            <select name="province_id" id="provinceSelect-{{ $venue->id }}"
                                                class="form-select" onchange="loadRegencies(this, {{ $venue->id }})"
                                                required>

                                                {{-- Loop semua provinsi (Anda perlu pass $provinces dari controller) --}}
                                                {{-- Jika tidak ada variabel $provinces, minimal tampilkan yg sekarang --}}
                                                <option value="{{ $venue->province_id }}" selected>
                                                    {{ $venue->province_name }}</option>
                                                {{-- Idealnya di sini ada @foreach ($provinces as $prov) ... --}}

                                            </select>

                                            {{-- Input Hidden Nama --}}
                                            <input type="hidden" name="province_name"
                                                id="provinceName-{{ $venue->id }}"
                                                value="{{ $venue->province_name }}" />
                                        </div>

                                        {{-- Kabupaten/Kota --}}
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label fw-semibold">Kabupaten/Kota <span
                                                    class="text-danger">*</span></label>

                                            <select name="regency_id" id="regencySelect-{{ $venue->id }}"
                                                class="form-select"
                                                onchange="loadDistricts(this, {{ $venue->id }})" required>

                                                {{-- Value saat ini --}}
                                                <option value="{{ $venue->regency_id }}" selected>
                                                    {{ $venue->regency_name }}</option>
                                            </select>

                                            <input type="hidden" name="regency_name"
                                                id="regencyName-{{ $venue->id }}"
                                                value="{{ $venue->regency_name }}" />
                                        </div>

                                        {{-- Kecamatan --}}
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label fw-semibold">Kecamatan <span
                                                    class="text-danger">*</span></label>

                                            <select name="district_id" id="districtSelect-{{ $venue->id }}"
                                                class="form-select"
                                                onchange="updateDistrictName(this, {{ $venue->id }})" required>

                                                {{-- Value saat ini --}}
                                                <option value="{{ $venue->district_id }}" selected>
                                                    {{ $venue->district_name }}</option>
                                            </select>

                                            <input type="hidden" name="district_name"
                                                id="districtName-{{ $venue->id }}"
                                                value="{{ $venue->district_name }}" />
                                        </div>

                                        {{-- Alamat --}}
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label fw-semibold">Alamat Lengkap <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" name="address" class="form-control"
                                                value="{{ old('address', $venue->address) }}" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- JAM BUKA & TUTUP --}}
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Jam Buka</label>
                                <input type="time" name="open_time"
                                    class="form-control @error('open_time') is-invalid @enderror"
                                    value="{{ old('open_time', \Carbon\Carbon::parse($venue->open_time)->format('H:i')) }}"
                                    required>
                                @error('open_time')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Jam Tutup</label>
                                <input type="time" name="close_time"
                                    class="form-control @error('close_time') is-invalid @enderror"
                                    value="{{ old('close_time', \Carbon\Carbon::parse($venue->close_time)->format('H:i')) }}"
                                    required>
                                @error('close_time')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <hr>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4>Jadwal & Harga Lapangan</h4>
                            <button type="button" class="btn btn-success btn-sm add-new-field"
                                data-venue-id="{{ $venue->id }}">
                                <i class="bi bi-plus-circle"></i> Tambah Lapangan Baru
                            </button>
                        </div>

                        {{-- Container untuk existing fields --}}
                        <div id="existing-fields-{{ $venue->id }}">
                            @foreach ($venue->fields as $field)
                                <div class="card mt-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="text-primary mb-0">{{ $field->name }}</h5>
                                            <button type="button" class="btn btn-sm btn-outline-danger delete-field"
                                                data-field-id="{{ $field->id }}">
                                                <i class="bi bi-trash"></i> Hapus Lapangan
                                            </button>
                                        </div>

                                        <div class="schedule-wrapper" data-field="{{ $field->id }}">

                                            @php
                                                $grouped = $field->schedules->groupBy('day');
                                            @endphp

                                            @foreach ($grouped as $day => $schedules)
                                                <div class="day-block border rounded p-3 mt-3">
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <strong>{{ ucfirst($day) }}</strong>
                                                        <button type="button"
                                                            class="btn btn-sm btn-danger remove-day">
                                                            Hapus Hari
                                                        </button>
                                                    </div>

                                                    @foreach ($schedules as $schedule)
                                                        <div class="row mt-2 align-items-center schedule-row">
                                                            <div class="col-md-4">
                                                                <input type="text"
                                                                    name="prices[{{ $field->id }}][{{ $day }}][{{ $schedule->id }}][time]"
                                                                    value="{{ $schedule->time_slot }}"
                                                                    placeholder="08:00-09:00" class="form-control"
                                                                    required>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <input type="number"
                                                                    name="prices[{{ $field->id }}][{{ $day }}][{{ $schedule->id }}][price]"
                                                                    value="{{ $schedule->price }}"
                                                                    placeholder="Harga" class="form-control" required>
                                                            </div>
                                                            <div class="col-md-2">
                                                                <button type="button"
                                                                    class="btn btn-sm btn-outline-danger remove-slot">
                                                                    ✕
                                                                </button>
                                                            </div>
                                                        </div>
                                                    @endforeach

                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-primary mt-2 add-slot">
                                                        <i class="bi bi-plus-circle"></i> Tambah Jam
                                                    </button>
                                                </div>
                                            @endforeach

                                        </div>

                                        <button type="button" class="btn btn-sm btn-success mt-3 add-day"
                                            data-field="{{ $field->id }}">
                                            + Tambah Hari
                                        </button>

                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Container untuk new fields --}}
                        <div id="new-fields-container-{{ $venue->id }}"></div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
{{-- end modal edit --}}

{{-- SCRIPT DEPENDENT DROPDOWN (UPDATED) --}}
<script>
    // 1. Load Kabupaten saat Provinsi dipilih
    function loadRegencies(selectElement, venueId) {
        const provinceId = selectElement.value;
        const provinceName = selectElement.options[selectElement.selectedIndex].text;

        // Update hidden input nama provinsi
        // (Pastikan element ID di blade sudah: id="provinceName-{{ $venue->id }}")
        const hiddenInput = document.getElementById(`provinceName-${venueId}`);
        if (hiddenInput) hiddenInput.value = provinceName;

        const regencySelect = document.getElementById(`regencySelect-${venueId}`);
        const districtSelect = document.getElementById(`districtSelect-${venueId}`);

        // Reset dropdown anak & tampilkan loading
        regencySelect.innerHTML = '<option value="">Loading...</option>';
        districtSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';

        // FETCH API (Sesuai web.php: /api/wilayah/regencies/{provinceId})
        fetch(`/api/wilayah/regencies/${provinceId}`)
            .then(response => response.json())
            .then(data => {
                let options = '<option value="">-- Pilih Kabupaten/Kota --</option>';
                data.forEach(item => {
                    options += `<option value="${item.id}">${item.name}</option>`;
                });
                regencySelect.innerHTML = options;
            })
            .catch(error => {
                console.error('Error fetching regencies:', error);
                regencySelect.innerHTML = '<option value="">Gagal memuat data</option>';
            });
    }

    // 2. Load Kecamatan saat Kabupaten dipilih
    function loadDistricts(selectElement, venueId) {
        const regencyId = selectElement.value;
        const regencyName = selectElement.options[selectElement.selectedIndex].text;

        // Update hidden input nama kabupaten
        const hiddenInput = document.getElementById(`regencyName-${venueId}`);
        if (hiddenInput) hiddenInput.value = regencyName;

        const districtSelect = document.getElementById(`districtSelect-${venueId}`);
        districtSelect.innerHTML = '<option value="">Loading...</option>';

        // FETCH API (Sesuai web.php: /api/wilayah/districts/{regencyId})
        fetch(`/api/wilayah/districts/${regencyId}`)
            .then(response => response.json())
            .then(data => {
                let options = '<option value="">-- Pilih Kecamatan --</option>';
                data.forEach(item => {
                    options += `<option value="${item.id}">${item.name}</option>`;
                });
                districtSelect.innerHTML = options;
            })
            .catch(error => {
                console.error('Error fetching districts:', error);
                districtSelect.innerHTML = '<option value="">Gagal memuat data</option>';
            });
    }

    // 3. Update Nama Kecamatan saat dipilih
    function updateDistrictName(selectElement, venueId) {
        const districtName = selectElement.options[selectElement.selectedIndex].text;
        const hiddenInput = document.getElementById(`districtName-${venueId}`);
        if (hiddenInput) hiddenInput.value = districtName;
    }
</script>
