<x-app-layout>
    <div id="carouselExampleDark" class="carousel carousel-dark slide">
        <div class="carousel-inner">
            <div class="carousel-item active" data-bs-interval="10000">
                <img src="{{ asset('images/download ronaldo.jpg') }}" class="d-block w-100" alt="...">
                <div class="carousel-caption d-block">
                    <h4 class="fs-4 fw-bold">Main Bersama Teman</h4>
                    <p>Wujudkan pengalaman olahraga yang menyenangkan.</p>
                </div>
            </div>
        </div>
    </div>
    <div id="venue">
        {{-- Search Section --}}
        {{-- Search Section --}}
        <div class="search-section">
            <div class="container">
                <div class="search-box">
                    <form action="/" method="GET" id="searchForm">
                        <div class="row g-2 search-input-group align-items-center">
                            <div class="col-md-4">
                                <input type="text" name="search" class="form-control"
                                    placeholder="Cari nama lapangan..." value="{{ request('search') }}">
                            </div>
                            <div class="col-md-3">
                                <select name="province_id" id="filterProvinceSelect" class="form-select">
                                    <option value="">Semua Provinsi</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="regency_id" id="filterRegencySelect" class="form-select" disabled>
                                    <option value="">Semua Kab/Kota</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-success btn-search w-100">
                                    <i class="bi bi-search me-1"></i>Cari
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Script untuk filter wilayah di dashboard --}}
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', async function() {
                    const API_BASE_URL = '/api/wilayah';
                    const provinceSelect = document.getElementById('filterProvinceSelect');
                    const regencySelect = document.getElementById('filterRegencySelect');

                    // Nilai yang sudah dipilih sebelumnya (dari URL)
                    const selectedProvinceId = '{{ request('province_id') }}';
                    const selectedRegencyId = '{{ request('regency_id') }}';

                    // Fungsi untuk title case
                    function toTitleCase(str) {
                        return str.toLowerCase().replace(/\b\w/g, char => char.toUpperCase());
                    }

                    // Load provinces
                    try {
                        const response = await fetch(`${API_BASE_URL}/provinces`);
                        const provinces = await response.json();

                        provinces.forEach(province => {
                            const option = document.createElement('option');
                            option.value = province.id;
                            option.textContent = toTitleCase(province.name);
                            if (province.id === selectedProvinceId) {
                                option.selected = true;
                            }
                            provinceSelect.appendChild(option);
                        });

                        // Jika ada provinsi yang sudah dipilih, load regencies-nya
                        if (selectedProvinceId) {
                            await loadRegencies(selectedProvinceId, selectedRegencyId);
                        }
                    } catch (error) {
                        console.error('Error loading provinces:', error);
                    }

                    // Province change handler
                    provinceSelect.addEventListener('change', async function() {
                        const provinceId = this.value;

                        // Reset regency select
                        regencySelect.innerHTML = '<option value="">Semua Kab/Kota</option>';
                        regencySelect.disabled = true;

                        if (provinceId) {
                            await loadRegencies(provinceId);
                        }
                    });

                    // Load regencies function
                    async function loadRegencies(provinceId, selectedId = '') {
                        try {
                            regencySelect.innerHTML = '<option value="">Memuat...</option>';
                            const response = await fetch(`${API_BASE_URL}/regencies/${provinceId}`);
                            const regencies = await response.json();

                            regencySelect.innerHTML = '<option value="">Semua Kab/Kota</option>';
                            regencies.forEach(regency => {
                                const option = document.createElement('option');
                                option.value = regency.id;
                                option.textContent = toTitleCase(regency.name);
                                if (regency.id === selectedId) {
                                    option.selected = true;
                                }
                                regencySelect.appendChild(option);
                            });
                            regencySelect.disabled = false;
                        } catch (error) {
                            console.error('Error loading regencies:', error);
                            regencySelect.innerHTML = '<option value="">Semua Kab/Kota</option>';
                        }
                    }
                });
            </script>
        @endpush

        {{-- Venues Section --}}

        <div class="venues-section">
            <div class="container my-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold">
                        <i class="bi bi-grid-3x3-gap-fill text-primary me-2"></i>
                        Lapangan Terbaru
                    </h2>
                    <span class="badge bg-red-900 fs-6">{{ $venues->count() }} Lapangan</span>
                </div>

                <div class="row g-4">
                    @forelse ($venues as $venue)
                        <div class="col-lg-3 col-md-4 col-sm-6">
                            <div class="card venue-card h-100">
                                <a href="{{ route('venues.show', $venue->slug) }}">
                                    <div class="position-relative">
                                        <img src="{{ $venue->images->first() ? asset('storage/' . $venue->images->first()->image_path) : 'https://via.placeholder.com/400x250?text=No+Image' }}"
                                            class="card-img-top venue-image" alt="{{ $venue->name }}">
                                    </div>
                                    <div class="venue-info">
                                        <p class="venue-title-dashboard">{{ $venue->name }}</p>

                                        <div class="venue-meta">
                                            <span>
                                                <i class="bi bi-geo-alt-fill text-primary"></i>
                                                {{ $venue->regency_name ? ucwords(strtolower($venue->regency_name)) : '-' }}
                                            </span>
                                            <span>
                                                <i class="bi bi-grid-3x3-gap-fill text-info"></i>
                                                {{ $venue->fields->count() }} Lapangan
                                            </span>
                                            <span>
                                                <i class="bi bi-star-fill text-warning"></i>
                                                {{ $venue->average_rating }}
                                                <small class="text-muted">({{ $venue->review_count }})</small>
                                            </span>
                                        </div>

                                        <div class="venue-description-dashboard">
                                            <span>
                                                Deskripsi
                                            </span> <br>
                                            <p class="text-muted small mb-2">
                                                {{ Str::limit($venue->description, 80) }}
                                            </p>
                                        </div>


                                        <div class="d-grid">
                                            <div class="price-tag">
                                                <small>Mulai dari </small>
                                                <strong>Rp
                                                    {{ number_format($venue->minPrice() ?? 0, 0, ',', '.') }}</strong>
                                                <small>/Sesi</small>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="no-venues">
                                <i class="bi bi-inbox"></i>
                                <h4 class="text-muted">Belum ada lapangan tersedia</h4>
                                <p class="text-muted">Coba lagi nanti atau ubah filter pencarian</p>
                            </div>
                        </div>
                    @endforelse
                </div>

                {{-- Pagination --}}
                @if ($venues->hasPages())
                    <div class="d-flex justify-content-center my-5">
                        {{ $venues->links() }}
                    </div>
                @endif

                <div class="container">
                    <div class="m-10">
                        <div id="faq">
                            <h2 class="fw-bold mb-4 text-center">Frequently Asked Questions</h2>
                            <hr>
                            <div class="accordion my-3" id="faqAccordion">
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="headingOne">
                                        <button class="accordion-button collapsed" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#collapseOne">
                                            Bagaimana cara memesan lapangan?
                                        </button>
                                    </h2>
                                    <div id="collapseOne" class="accordion-collapse collapse"
                                        aria-labelledby="headingOne" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body">
                                            Untuk memesan lapangan, cukup cari lapangan yang Anda inginkan, pilih
                                            tanggal
                                            dan waktu, lalu ikuti petunjuk pemesanan di halaman lapangan tersebut.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion my-3" id="faqAccordion">
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="headingTwo">
                                        <button class="accordion-button collapsed" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#collapseTwo">
                                            Apakah saya harus login untuk memesan?
                                        </button>
                                    </h2>
                                    <div id="collapseTwo" class="accordion-collapse collapse"
                                        aria-labelledby="headingTwo" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body">
                                            Tidak, Anda dapat memesan lapangan tanpa login. Namun, jika Anda login,
                                            data Anda akan otomatis terisi dan Anda dapat melihat riwayat booking.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion my-3" id="faqAccordion4">
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="headingFour">
                                        <button class="accordion-button collapsed" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#collapseFour">
                                            Apakah saya bisa membatalkan atau mengubah jadwal (Reschedule)?
                                        </button>
                                    </h2>
                                    <div id="collapseFour" class="accordion-collapse collapse"
                                        aria-labelledby="headingFour" data-bs-parent="#faqAccordion4">
                                        <div class="accordion-body">
                                            Pembatalan atau perubahan jadwal hanya dapat dilakukan maksimal <strong>24
                                                jam sebelum jam main</strong> diriwyatbooking. Silakan hubungi Admin
                                            melalui WhatsApp dengan menyertakan Kode Booking Anda untuk proses lebih
                                            lanjut.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</x-app-layout>
