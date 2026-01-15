/**
 * Region Select - Menggunakan Laravel API (Laravolt)
 */

// Arahkan ke route API Laravel yang baru dibuat
const API_BASE_URL = "/api/wilayah";

/**
 * Fetch data
 */
async function fetchWilayahData(endpoint) {
    try {
        const response = await fetch(`${API_BASE_URL}/${endpoint}`);
        if (!response.ok) throw new Error("Failed to fetch data");
        // Laravolt biasanya return object {id: "Nama"}, kita ubah jadi array biar logic bawahnya jalan
        const data = await response.json();

        // Convert Object to Array of Objects [{id: key, name: value}]
        if (!Array.isArray(data)) {
             return Object.keys(data).map(key => ({
                id: key,
                name: data[key]
            }));
        }
        return data;
    } catch (error) {
        console.error("Error fetching wilayah data:", error);
        return [];
    }
}

/**
 * Title case converter
 */
function toTitleCase(str) {
    return str.toLowerCase().replace(/\b\w/g, (char) => char.toUpperCase());
}

/**
 * Populate select
 */
function populateSelect(selectElement, data, placeholder = "-- Pilih --") {
    selectElement.innerHTML = "";

    const placeholderOption = document.createElement("option");
    placeholderOption.value = "";
    placeholderOption.textContent = placeholder;
    selectElement.appendChild(placeholderOption);

    data.forEach((item) => {
        const option = document.createElement("option");
        option.value = item.id;
        option.textContent = toTitleCase(item.name);
        option.dataset.name = item.name; // Simpan nama asli
        selectElement.appendChild(option);
    });

    selectElement.disabled = false;
}

/**
 * Reset select
 */
function resetSelect(selectElement, placeholder = "-- Pilih --") {
    selectElement.innerHTML = `<option value="">${placeholder}</option>`;
    selectElement.disabled = true;
}

/**
 * Main Init Function
 */
async function initRegionSelects(modal) {
    const provinceSelect = modal.querySelector('[name="province_id"]');
    const regencySelect = modal.querySelector('[name="regency_id"]');
    const districtSelect = modal.querySelector('[name="district_id"]');

    // Input hidden untuk menyimpan Nama (keperluan DB text)
    const provinceName = modal.querySelector('[name="province_name"]');
    const regencyName = modal.querySelector('[name="regency_name"]');
    const districtName = modal.querySelector('[name="district_name"]');

    if (!provinceSelect || !regencySelect || !districtSelect) return;

    // 1. Load Provinces
    const provinces = await fetchWilayahData("provinces");
    populateSelect(provinceSelect, provinces, "-- Pilih Provinsi --");

    // Event: Province Change
    provinceSelect.addEventListener("change", async function () {
        const provinceId = this.value;

        // Simpan nama provinsi
        if (provinceName && this.options[this.selectedIndex]) {
             provinceName.value = this.options[this.selectedIndex].dataset.name || "";
        }

        resetSelect(regencySelect, "-- Pilih Kabupaten/Kota --");
        resetSelect(districtSelect, "-- Pilih Kecamatan --");
        if (regencyName) regencyName.value = "";
        if (districtName) districtName.value = "";

        if (provinceId) {
            regencySelect.innerHTML = '<option value="">Memuat...</option>';
            const regencies = await fetchWilayahData(`regencies/${provinceId}`);
            populateSelect(regencySelect, regencies, "-- Pilih Kabupaten/Kota --");
        }
    });

    // Event: Regency Change
    regencySelect.addEventListener("change", async function () {
        const regencyId = this.value;

        if (regencyName && this.options[this.selectedIndex]) {
            regencyName.value = this.options[this.selectedIndex].dataset.name || "";
        }

        resetSelect(districtSelect, "-- Pilih Kecamatan --");
        if (districtName) districtName.value = "";

        if (regencyId) {
            districtSelect.innerHTML = '<option value="">Memuat...</option>';
            const districts = await fetchWilayahData(`districts/${regencyId}`);
            populateSelect(districtSelect, districts, "-- Pilih Kecamatan --");
        }
    });

    // Event: District Change
    districtSelect.addEventListener("change", function () {
        if (districtName && this.options[this.selectedIndex]) {
            districtName.value = this.options[this.selectedIndex].dataset.name || "";
        }
    });

    // --- HANDLE EDIT (PRE-FILLED DATA) ---
    // Mengambil data-selected dari blade (old value atau database value)
    const existingProvinceId = modal.dataset.provinceId || provinceSelect.getAttribute('data-selected');
    const existingRegencyId = modal.dataset.regencyId || regencySelect.getAttribute('data-selected');
    const existingDistrictId = modal.dataset.districtId || districtSelect.getAttribute('data-selected');

    if (existingProvinceId) {
        provinceSelect.value = existingProvinceId;

        // Load Regencies
        const regencies = await fetchWilayahData(`regencies/${existingProvinceId}`);
        populateSelect(regencySelect, regencies, "-- Pilih Kabupaten/Kota --");

        if (existingRegencyId) {
            regencySelect.value = existingRegencyId;

            // Load Districts
            const districts = await fetchWilayahData(`districts/${existingRegencyId}`);
            populateSelect(districtSelect, districts, "-- Pilih Kecamatan --");

            if (existingDistrictId) {
                districtSelect.value = existingDistrictId;
            }
        }
    }
}

// Event Listener Global untuk Modal
document.addEventListener("shown.bs.modal", function (event) {
    const modal = event.target;
    // Cek apakah modal memiliki elemen select provinsi
    if (modal.querySelector('[name="province_id"]')) {
        initRegionSelects(modal);
    }
});

// Jalankan juga saat DOM loaded (untuk halaman non-modal / dashboard filter)
document.addEventListener("DOMContentLoaded", function() {
    // Cek jika ada filter di dashboard (bukan dalam modal)
    const dashboardFilter = document.querySelector('.search-input-group');
    if(dashboardFilter) {
         // Kita bisa buat dummy object agar fungsi initRegionSelects bisa dipakai
         // Atau sesuaikan selectornya
         const container = document.getElementById('venue'); // Parent container dashboard
         if(container) initRegionSelects(container);
    }
});

export { initRegionSelects };
