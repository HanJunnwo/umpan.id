<?php

namespace App\Http\Controllers;

use App\Models\Field;
use App\Models\Venue;
use App\Models\Booking;
use App\Models\VenueImage;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\FieldSchedule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Laravolt\Indonesia\Models\Province;

class VenueController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $venues = Venue::with(['images'])->where('user_id', auth()->id())->orderBy('id', 'desc')->paginate(10);

        // TAMBAHAN: Ambil semua data provinsi untuk dropdown
        $provinces = Province::all();

        // Kirim variable $provinces ke view
        return view('profile.page-profile', compact('venues', 'provinces'));
    }

    public function indexPublic(Request $request)
    {
        $venues = Venue::with(['images', 'fields.schedules', 'reviews']);

        // Filter nama
        if ($request->filled('search')) {
            $venues->where('name', 'LIKE', '%' . $request->search . '%');
        }

        // Filter provinsi
        if ($request->filled('province_id')) {
            $venues->where('province_id', $request->province_id);
        }

        // Filter kabupaten/kota
        if ($request->filled('regency_id')) {
            $venues->where('regency_id', $request->regency_id);
        }

        $venues = $venues->paginate(10)->withQueryString();

        return view('dashboard', compact('venues'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $data = $request->validate(
            [
                'name' => 'required|string|max:255',
                'description' => 'required|string',
                'facilities' => 'required|string',
                'address' => 'required|string|max:255',
                'province_id' => 'required|string',
                'province_name' => 'required|string',
                'regency_id' => 'required|string',
                'regency_name' => 'required|string',
                'district_id' => 'required|string',
                'district_name' => 'required|string',
                'open_time' => 'required|date_format:H:i',
                'close_time' => 'required|date_format:H:i|after:open_time',
            ],
            [
                'name.required' => 'Nama venue wajib diisi.',
                'description.required' => 'Deskripsi venue wajib diisi.',
                'facilities.required' => 'Fasilitas venue wajib diisi.',
                'address.required' => 'Alamat venue wajib diisi.',
                'province_id.required' => 'Provinsi wajib dipilih.',
                'regency_id.required' => 'Kabupaten/Kota wajib dipilih.',
                'district_id.required' => 'Kecamatan wajib dipilih.',
                'open_time.required' => 'Waktu buka venue wajib diisi.',
                'close_time.required' => 'Waktu tutup venue wajib diisi.',
                'close_time.after' => 'Waktu tutup harus setelah waktu buka.',
                'images.*.image' => 'File harus berupa gambar.',
                'images.*.mimes' => 'Gambar harus berformat jpeg, png, atau jpg.',
                'images.*.max' => 'Ukuran gambar maksimal 2MB.',
            ]
        );
        $data['user_id'] = auth()->id();
        $data['slug'] = Str::slug($request->name) . '-' . time();

        // PENTING: Hapus 'images' dari $data jika ada
        unset($data['images']);

        $venue = Venue::create($data);

        // Handle image uploads
        //jika ada banyak file gambar yang diupload
        //('images') isinya dari input name="images[]" yang ada di file modal/add.blade.php
        if ($request->hasFile('images')) {
            //lakukan perulangan untuk setiap gambar yang diupload lalu setiap gambarnya diberi nomor index lalu disimpan divariable $image
            foreach ($request->file('images') as $index => $image) {
                //variable $path sebagai alamat atau temapt penyimpanan gambar yang diupload kedalam folder 'venues/images' di storage disk 'public'
                $path = $image->store('venues/images', 'public');
                //memanggil relasi images dari model Venue untuk menyimpan data gambar ke dalam tabel venue_images dengan venue_id, image_path dari $path, dan is_primary dari index (jika index 0 maka is_primary true)
                $venue->images()->create([
                    //kolom image_path diisi dengan $path
                    'image_path' => $path,
                    //kolom is_primary diisi dengan kondisi jika index sama dengan 0 maka is_primary true
                    'is_primary' => $index === 0, // Set the first image as primary
                ]);
            }
        }

        // Create fields based on field_count
        //jika ada inputan harga dari form dengan name="prices" di file modal/add.blade.php yang ada di folder resources/js/add-field-schedule.js
        if ($request->has('prices')) {
            //lakukan perulangan untuk setiap prices yang diinputkan, ambil Angka Index (dari file JS ${fieldIndex}) simpan ke variabel $fieldIndex. Sedangkan Seluruh Isi Datanya simpan ke variabel $days.
            foreach ($request->prices as $fieldIndex => $days) {
                //membuat field baru di tabel fields (dari models Filed) dengan venue_id dari $venue->id dan name dari "Lapangan {$fieldIndex}"
                $field = Field::create([
                    'venue_id' => $venue->id,
                    'name'     => "Lapangan {$fieldIndex}",
                ]);

                //lakukan perulangan lagi isi dari variabel $days, ambil nama hari simpan ke variabel $day dan seluruh isi datanya simpan ke variabel $slots
                foreach ($days as $day => $slots) {
                    //lakukan perulangan lagi isi dari variabel $slots, ambil waktu simpan ke variabel $time dan harga simpan ke variabel $price
                    foreach ($slots as $slot => $price) {

                        if (!$price) continue;

                        FieldSchedule::create([
                            'field_id'  => $field->id,
                            'day'       => $day,
                            'time_slot' => $slot,
                            'price'     => $price,
                        ]);
                    }
                }
            }
        }



        return redirect()->route('profile.venues')
            ->with('success', 'Venue berhasil ditambahkan! Silakan atur jadwal lapangan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Venue $venue)
    {
        //
        $venue->load('fields.schedules');

        return view('detail-venue.show-detail', compact('venue'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Venue $venue)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, String $id)
    {
        // [DEBUG 1] Log Data Masuk dari Browser
        Log::info("--------------------------------------------------");
        Log::info("START UPDATE VENUE ID: " . $id);
        Log::info("RAW REQUEST DATA:", $request->all());

        try {
            // 1. Validasi Input
            $data = $request->validate(
                [
                    'name' => 'required|string|max:255',
                    'description' => 'required|string',
                    'facilities' => 'required|string',
                    'address' => 'required|string|max:255',
                    'province_id' => 'required|string',
                    'province_name' => 'required|string',
                    'regency_id' => 'required|string',
                    'regency_name' => 'required|string',
                    'district_id' => 'required|string',
                    'district_name' => 'required|string',
                    'open_time' => 'required|date_format:H:i',
                    'close_time' => 'required|date_format:H:i|after:open_time',
                ],
                [
                    'name.required' => 'Nama venue wajib diisi.',
                    'description.required' => 'Deskripsi venue wajib diisi.',
                    'facilities.required' => 'Fasilitas venue wajib diisi.',
                    'address.required' => 'Alamat venue wajib diisi.',
                ]
            );

            // [DEBUG 2] Jika kode sampai sini, berarti Validasi LOLOS
            Log::info("VALIDASI SUKSES. Data terfilter:", $data);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // [DEBUG 3] Jika masuk sini, Validasi GAGAL
            Log::error("VALIDASI GAGAL! Error:", $e->errors());

            // Kita lempar lagi errornya supaya user tetap lihat pesan merah di layar
            throw $e;
        }

        // Find venue
        $venue = Venue::with('fields.schedules')->findOrFail($id);

        // Cek authorization
        if ($venue->user_id !== Auth::id()) {
            Log::warning("UNAUTHORIZED ACCESS oleh User ID: " . Auth::id());
            abort(403, 'Unauthorized action.');
        }

        unset($data['images']);
        unset($data['delete_images']);

        // Update data text venue
        $updated = $venue->update($data);

        // [DEBUG 4] Cek status update database
        Log::info("STATUS UPDATE DATABASE: " . ($updated ? 'BERHASIL' : 'GAGAL'));
        Log::info("DATA VENUE SETELAH UPDATE:", $venue->fresh()->toArray());

        if ($request->has('delete_images')) {
            foreach ($request->delete_images as $imageId) {
                // Cari gambar dan pastikan milik venue ini (Security Check)
                $image = VenueImage::where('id', $imageId)
                    ->where('venue_id', $venue->id)
                    ->first();

                if ($image) {
                    // 1. Hapus file fisik di storage
                    if (Storage::disk('public')->exists($image->image_path)) {
                        Storage::disk('public')->delete($image->image_path);
                    }
                    // 2. Hapus data di database
                    $image->delete();
                }
            }
        }

        // Upload additional images (Gambar Baru) jika ada
        if ($request->hasFile('images')) {
            Log::info("ADA GAMBAR BARU YANG DIUPLOAD");
            foreach ($request->file('images') as $key => $image) {
                $imagePath = $image->store('venues/images', 'public');

                VenueImage::create([
                    'venue_id' => $venue->id,
                    'image_path' => $imagePath,
                    // Cek apakah ini gambar pertama (jika semua gambar lama dihapus)
                    'is_primary' => VenueImage::where('venue_id', $venue->id)->count() === 0,
                ]);
            }
        }

        // --- SISA KODE KE BAWAH TETAP SAMA ---

        // Handle Field Baru
        if ($request->has('new_fields')) {
            Log::info("MEMPROSES FIELD BARU:", $request->new_fields); // [DEBUG 5]
            foreach ($request->new_fields as $newFieldIndex => $fieldData) {
                $newField = Field::create([
                    'venue_id' => $venue->id,
                    'name' => "Lapangan " . ($venue->fields->count() + 1),
                ]);

                // Create schedules untuk field baru
                if (isset($fieldData['schedules'])) {
                    foreach ($fieldData['schedules'] as $day => $slots) {
                        foreach ($slots as $scheduleData) {
                            if (isset($scheduleData['time']) && isset($scheduleData['price']) && $scheduleData['price']) {
                                FieldSchedule::create([
                                    'field_id' => $newField->id,
                                    'day' => $day,
                                    'time_slot' => $scheduleData['time'],
                                    'price' => $scheduleData['price'],
                                ]);
                            }
                        }
                    }
                }
            }
        }

        // Update field schedules yang sudah ada
        if ($request->has('prices')) {
            Log::info("MEMPROSES UPDATE JADWAL (PRICES):", $request->prices); // [DEBUG 6]
            foreach ($request->prices as $fieldId => $days) {
                // Pastikan field milik venue ini
                $field = Field::where('id', $fieldId)
                    ->where('venue_id', $venue->id)
                    ->first();

                if (!$field) continue;

                foreach ($days as $day => $slots) {
                    foreach ($slots as $scheduleId => $scheduleData) {
                        // Validasi data schedule
                        if (!isset($scheduleData['time']) || !isset($scheduleData['price'])) {
                            continue;
                        }

                        // Cek apakah ini schedule baru atau update
                        if (str_starts_with($scheduleId, 'new')) {
                            // Create schedule baru
                            FieldSchedule::create([
                                'field_id' => $fieldId,
                                'day' => $day,
                                'time_slot' => $scheduleData['time'],
                                'price' => $scheduleData['price'],
                            ]);
                        } else {
                            // Update schedule yang sudah ada
                            FieldSchedule::where('id', $scheduleId)
                                ->where('field_id', $fieldId)
                                ->update([
                                    'time_slot' => $scheduleData['time'],
                                    'price' => $scheduleData['price'],
                                ]);
                        }
                    }
                }
            }
        }

        // 1. Hapus Sesi / Jam Spesifik (NEW)
        if ($request->has('deleted_schedules')) {
            FieldSchedule::destroy($request->deleted_schedules);
        }

        // 2. Hapus Satu Hari Penuh
        if ($request->has('deleted_days')) {
            foreach ($request->deleted_days as $fieldId => $days) {
                FieldSchedule::where('field_id', $fieldId)
                    ->whereIn('day', $days)
                    ->delete();
            }
        }

        // 3. Hapus Lapangan
        if ($request->has('deleted_fields')) {
            Field::whereIn('id', $request->deleted_fields)
                ->where('venue_id', $venue->id)
                ->delete();
        }

        Log::info("UPDATE SELESAI.");

        return redirect()->route('profile.venues')->with('success', 'Venue berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(String $id)
    {
        //
        $venue = Venue::with('images')->findOrFail($id);

        // Cek authorization
        if ($venue->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Hapus semua gambar dari storage
        foreach ($venue->images as $image) {
            if (Storage::disk('public')->exists($image->image_path)) {
                Storage::disk('public')->delete($image->image_path);
            }
        }

        // Delete venue (akan cascade ke images, fields, dan schedules)
        $venue->delete();

        return redirect()->route('profile.venues')
            ->with('success', 'Data venue dan gambar berhasil dihapus');
    }

    public function deleteImage(Request $request, $imageId)
    {
        $image = VenueImage::findOrFail($imageId);

        // Cek apakah venue milik user
        $venue = Venue::findOrFail($image->venue_id);
        if ($venue->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Hapus file dari storage
        if (Storage::disk('public')->exists($image->image_path)) {
            Storage::disk('public')->delete($image->image_path);
        }

        // Hapus record dari database
        $image->delete();

        return response()->json([
            'success' => true,
            'message' => 'Gambar berhasil dihapus'
        ]);
    }

    public function bookings(Request $request, $venueId)
    {
        $venue = Venue::with('fields')->findOrFail($venueId);

        // Cek authorization
        if ($venue->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Query builder dengan filter
        $query = Booking::whereHas('field', function ($q) use ($venueId) {
            $q->where('venue_id', $venueId);
        })
            ->with(['field', 'schedule', 'user']);

        // Filter berdasarkan search
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('booking_code', 'like', '%' . $request->search . '%')
                    ->orWhere('customer_name', 'like', '%' . $request->search . '%');
            });
        }

        // Filter berdasarkan status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter berdasarkan lapangan
        if ($request->filled('field')) {
            $query->where('field_id', $request->field);
        }

        // Filter berdasarkan tanggal
        if ($request->filled('date')) {
            $query->whereDate('booking_date', $request->date);
        }

        // Ambil bookings dengan pagination
        $bookings = $query->latest()->paginate(15)->withQueryString();

        return view('profile.venues.detail-pembooking', compact('venue', 'bookings'));
    }
}
