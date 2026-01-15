<x-app-layout>
    {{-- <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Riwayat Booking Saya') }}
        </h2>
    </x-slot> --}}

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-4">Daftar Booking</h3>

                @forelse($bookings as $booking)
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="row">
                                {{-- KOLOM KIRI: Detail Booking --}}
                                <div class="col-md-7">
                                    <h5 class="fw-bold">{{ $booking->field->venue->name }}</h5>
                                    <p class="text-muted mb-2">{{ $booking->field->name }}</p>

                                    <div class="mb-2">
                                        <span class="badge bg-primary me-2">
                                            <i class="bi bi-calendar me-1"></i>
                                            {{ $booking->booking_date->format('d M Y') }}
                                        </span>
                                        <span class="badge bg-info me-2">
                                            <i class="bi bi-clock me-1"></i>
                                            {{ $booking->schedule->time_slot }}
                                        </span>
                                        <span class="badge
                                            @if($booking->status == 'confirmed') bg-success
                                            @elseif($booking->status == 'cancelled') bg-danger
                                            @else bg-secondary
                                            @endif">
                                            {{ ucfirst($booking->status) }}
                                        </span>
                                    </div>

                                    <p class="mb-1">
                                        <strong>Kode Booking:</strong> {{ $booking->booking_code }}
                                    </p>
                                    <p class="mb-1">
                                        <strong>Total:</strong>
                                        <span class="text-success fw-bold">
                                            Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                                        </span>
                                    </p>

                                    {{-- Tombol Cancel (Hanya jika pending) --}}
                                    <div class="mt-3">
                                        @if($booking->status == 'pending' && $booking->booking_date->greaterThan(now()->addDay()))
                                            <form action="{{ route('bookings.cancel', $booking->id) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Yakin ingin membatalkan booking ini?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="bi bi-x-circle me-1"></i> Batalkan
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>

                                {{-- KOLOM KANAN: AREA REVIEW --}}
                                <div class="col-md-5 border-start">
                                    {{-- Cek jika status CONFIRMED --}}
                                    @if($booking->status == 'confirmed')
                                        @php
                                            // Cek apakah user SUDAH me-review venue ini
                                            // Kita ambil dari relasi venue -> reviews -> filter by user_id
                                            $existingReview = $booking->field->venue->reviews
                                                                ->where('user_id', auth()->id())
                                                                ->first();
                                        @endphp

                                        @if($existingReview)
                                            {{-- TAMPILAN JIKA SUDAH REVIEW --}}
                                            <div class="alert alert-light border">
                                                <h6 class="fw-bold text-success mb-2">
                                                    <i class="bi bi-check-circle-fill me-1"></i> Terima kasih atas ulasan Anda!
                                                </h6>
                                                <div class="text-warning mb-1">
                                                    @for ($i = 1; $i <= 5; $i++)
                                                        <i class="bi bi-star{{ $i <= $existingReview->rating ? '-fill' : '' }}"></i>
                                                    @endfor
                                                </div>
                                                <p class="small text-muted mb-0 fst-italic">"{{ $existingReview->comment }}"</p>
                                            </div>
                                        @else
                                            {{-- TAMPILAN FORM JIKA BELUM REVIEW --}}
                                            <div class="bg-light p-3 rounded">
                                                <h6 class="fw-bold mb-2">Beri Ulasan</h6>
                                                <form action="{{ route('reviews.store') }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="venue_id" value="{{ $booking->field->venue->id }}">

                                                    {{-- Input Rating --}}
                                                    <div class="input-group input-group-sm mb-2">
                                                        <span class="input-group-text">⭐</span>
                                                        <select name="rating" class="form-select" required>
                                                            <option value="" selected disabled>Pilih Bintang</option>
                                                            <option value="5">⭐⭐⭐⭐⭐ Sangat Bagus</option>
                                                            <option value="4">⭐⭐⭐⭐ Bagus</option>
                                                            <option value="3">⭐⭐⭐ Cukup</option>
                                                            <option value="2">⭐⭐ Kurang</option>
                                                            <option value="1">⭐ Buruk</option>
                                                        </select>
                                                    </div>

                                                    {{-- Input Komentar --}}
                                                    <textarea name="comment" class="form-control form-control-sm mb-2"
                                                              rows="2" placeholder="Bagaimana pengalaman Anda main di sini?" required></textarea>

                                                    <button type="submit" class="btn btn-primary btn-sm w-100">
                                                        <i class="bi bi-send me-1"></i> Kirim Ulasan
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    @else
                                        {{-- Jika status belum confirmed / cancelled --}}
                                        <div class="d-flex align-items-center justify-content-center h-100 text-muted small">
                                            @if($booking->status == 'pending')
                                                <div class="text-center">
                                                    <i class="bi bi-hourglass-split fs-4"></i><br>
                                                    Selesaikan pembayaran<br>untuk memberi ulasan.
                                                </div>
                                            @else
                                                <div class="text-center">
                                                    <i class="bi bi-x-circle fs-4"></i><br>
                                                    Booking dibatalkan.
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="alert alert-info text-center">
                        <i class="bi bi-info-circle me-2"></i>
                        Belum ada riwayat booking
                    </div>
                @endforelse

                <div class="mt-4">
                    {{ $bookings->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
