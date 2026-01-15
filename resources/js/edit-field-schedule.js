if (!window.editScheduleInitialized) {
    window.editScheduleInitialized = true;

    // 1. DATA & CONFIG
    const STATE = {
        fieldCounter: 0,
        scheduleCounter: 0
    };

    const CONFIG = {
        times: ['12:00-13:00', '15:00-17:00', '18:00-19:00', '21:00-22:00'],
        days: ["senin", "selasa", "rabu", "kamis", "jumat", "sabtu", "minggu"]
    };

    // 2. HELPER (Fungsi Pembantu Kecil)
    const Utils = {
        generateIdSche: () => `new_Sched_${Date.now()}_${++STATE.scheduleCounter}`,

        generateIdField: () => `new_field_${Date.now()}_${++STATE.fieldCounter}`,

        // Generator nama input yang dinamis
        getNameAttr: (fieldId, day, isNewField) => {
            const uniqueId = Utils.generateIdSche();
            if (isNewField) {
                return {
                    time: `new_fields[${fieldId}][schedules][${day}][][time]`,
                    price: `new_fields[${fieldId}][schedules][${day}][][price]`
                };
            }
            return {
                time: `prices[${fieldId}][${day}][${uniqueId}][time]`,
                price: `prices[${fieldId}][${day}][${uniqueId}][price]`
            };
        },

        // Cari jam yang belum terpakai di blok hari tersebut
        findAvailableSlot: (dayBlock) => {
            const usedSlots = Array.from(dayBlock.querySelectorAll('input[type="text"]')).map(i => i.value.trim());
            return CONFIG.times.find(slot => !usedSlots.includes(slot));
        },

        // Cari nama hari yang aktif (dari text <strong> atau dropdown <select>)
        getDayName: (dayBlock) => {
            const strong = dayBlock.querySelector("strong");
            const select = dayBlock.querySelector("select");
            return strong ? strong.textContent.toLowerCase().trim() : select.value;
        }
    };

    // 3. UI TEMPLATES (HTML Strings)
    const UI = {
        field: (index, count) => `
            <div class="card mt-3 new-field-card" data-field-index="${index}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="text-success mb-0">
                            <i class="bi bi-plus-circle-fill"></i> Lapangan ${count}
                        </h5>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-new-field">
                            <i class="bi bi-trash"></i> Hapus
                        </button>
                    </div>
                    <div class="schedule-wrapper-new" data-field="${index}"></div>
                    <button type="button" class="btn btn-sm btn-success mt-3 add-day-new" data-field="${index}">
                        + Tambah Hari
                    </button>
                </div>
            </div>`,

        day: (options, selectorClass) => `
            <div class="day-block border rounded p-3 mt-3">
                <div class="d-flex justify-content-between mb-2">
                    <select class="form-select w-auto ${selectorClass}">${options}</select>
                    <button type="button" class="btn btn-sm btn-danger remove-day">
                        Hapus Hari
                    </button>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-slot">
                    <i class="bi bi-plus-circle"></i> Tambah Jam
                </button>
            </div>`,

        slot: (nameTime, namePrice, timeValue) => {
            const isNew = nameTime.includes("new_fields");
            return `
            <div class="row mt-2 align-items-center schedule-row">
                <div class="col-md-4">
                    <input type="text"
                            name="${nameTime}"
                            value="${timeValue}"
                            class="form-control ${isNew ? 'time-input-new' : 'time-input'}"
                            required>
                </div>
                <div class="col-md-4">
                    <input type="number" name="${namePrice}" placeholder="Harga" class="form-control ${isNew ? 'price-input-new' : 'price-input'}" required>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-slot">✕</button>
                </div>
            </div>`;
        }
    };

    // 4. ACTIONS (Logika Utama)
    const Actions = {
        addField: (btn) => {
            const venueId = btn.dataset.venueId; // Ambil ID venue dari tombol

            // 1. Hitung jumlah lapangan yang SUDAH ADA (dari database/server)
            // Kita cari elemen .card di dalam container existing-fields
            const existingCount = document.querySelectorAll(`#existing-fields-${venueId} .card`).length;

            // 2. Hitung jumlah lapangan BARU yang sedang ditambahkan (belum disimpan)
            // Kita cari elemen .new-field-card di dalam container new-fields
            const newCount = document.querySelectorAll(`#new-fields-container-${venueId} .new-field-card`).length;

            // 3. Tentukan Nomor Label (Total Existing + Total Baru + 1)
            const displayLabel = existingCount + newCount + 1;

            const container = document.getElementById(`new-fields-container-${venueId}`);

            // Masukkan displayLabel ke fungsi UI.field
            container.insertAdjacentHTML("beforeend", UI.field(Utils.generateIdField(), displayLabel));
        },

        addSlot: (btn) => {
            const dayBlock = btn.closest(".day-block");
            const wrapper = dayBlock.closest(".schedule-wrapper, .schedule-wrapper-new");
            const fieldId = wrapper.dataset.field;
            const isNewField = wrapper.classList.contains("schedule-wrapper-new");

            // 1. Cek Slot Kosong
            const availableSlot = Utils.findAvailableSlot(dayBlock);
            if (!availableSlot) return alert("Semua jam sudah terisi!");

            // 2. Buat Atribut Name
            const dayName = Utils.getDayName(dayBlock);
            const names = Utils.getNameAttr(fieldId, dayName, isNewField);

            // 3. Render HTML
            btn.insertAdjacentHTML("beforebegin", UI.slot(names.time, names.price, availableSlot));
        },

        addDay: (btn) => {
            const fieldId = btn.dataset.field;
            const isNewField = btn.classList.contains("add-day-new");
            const wrapper = document.querySelector(isNewField
                ? `.schedule-wrapper-new[data-field="${fieldId}"]`
                : `.schedule-wrapper[data-field="${fieldId}"]`);

            // 1. Filter Hari yang belum ada
            const existingDays = Array.from(wrapper.querySelectorAll(".day-block"))
                .map(block => Utils.getDayName(block));

            const availableDays = CONFIG.days.filter(d => !existingDays.includes(d));

            if (availableDays.length === 0) return alert("Semua hari sudah ada!");

            // 2. Siapkan Dropdown
            const selectedDay = availableDays[0];
            const options = availableDays.map(d =>
                `<option value="${d}" ${d === selectedDay ? 'selected' : ''}>${d.charAt(0).toUpperCase() + d.slice(1)}</option>`
            ).join("");

            // 3. Buat HTML Block Hari
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = UI.day(options, isNewField ? "day-selector-new" : "day-selector");
            const newDayBlock = tempDiv.firstElementChild;

            // 4. Tambahkan Slot Jam Pertama Otomatis ke dalam Hari Baru
            const names = Utils.getNameAttr(fieldId, selectedDay, isNewField);
            const firstSlotHTML = UI.slot(names.time, names.price, CONFIG.times[0]);

            // Masukkan slot sebelum tombol "Tambah Jam"
            newDayBlock.querySelector('.add-slot').insertAdjacentHTML('beforebegin', firstSlotHTML);

            wrapper.appendChild(newDayBlock);
        },

        deleteImage: (btn) => {
            Swal.fire({
                title: "Hapus gambar ini?", text: "Permanen!", icon: "warning", showCancelButton: true, confirmButtonText: "Ya, Hapus!"
            }).then((result) => {
                if (result.isConfirmed) {
                    axios.delete(`/venues/images/${btn.dataset.imageId}`)
                        .then(res => {
                            if (res.data.success) {
                                btn.closest(".position-relative").remove();
                                Swal.fire("Terhapus!", res.data.message, "success");
                            }
                        })
                        .catch(err => Swal.fire("Gagal!", "Error server.", "error"));
                }
            });
        }
    };

    // 5. EVENT LISTENERS (Updated)
    document.body.addEventListener("change", (e) => {
        if (e.target.matches(".day-selector, .day-selector-new")) {
            const select = e.target;
            const newDay = select.value; // Pastikan ini lowercase dari value option
            const wrapper = select.closest(".schedule-wrapper, .schedule-wrapper-new");
            const fieldId = wrapper.dataset.field;
            const isNewField = select.classList.contains("day-selector-new");

            // Cari semua input di dalam blok hari tersebut
            select.closest(".day-block").querySelectorAll("input").forEach(input => {
                let name = input.name;

                if (isNewField) {
                    // Format: new_fields[FIELD_ID][schedules][OLD_DAY][...][...]
                    // Kita ganti [OLD_DAY] dengan [newDay]
                    // Regex mencari pola [schedules][apapun]
                    name = name.replace(/\[schedules\]\[.*?\]/, `[schedules][${newDay}]`);
                } else {
                    // Format: prices[FIELD_ID][OLD_DAY][SCHEDULE_ID][ATTR]
                    // Kita ganti [OLD_DAY] dengan [newDay]
                    // Gunakan fieldId untuk memastikan kita mengganti di tempat yang tepat
                    const regex = new RegExp(`prices\\[${fieldId}\\]\\[.*?\\]`);
                    name = name.replace(regex, `prices[${fieldId}][${newDay}]`);
                }

                input.name = name;
            });
        }
    });

    // Event Change: Update nama input saat hari diganti
    document.body.addEventListener("change", (e) => {
        if (e.target.matches(".day-selector, .day-selector-new")) {
            const select = e.target;
            const newDay = select.value;
            const wrapper = select.closest(".schedule-wrapper, .schedule-wrapper-new");
            const fieldId = wrapper.dataset.field;
            const isNewField = select.classList.contains("day-selector-new");

            // Regex Replace
            select.closest(".day-block").querySelectorAll("input").forEach(input => {
                const pattern = isNewField ? /\[schedules\]\[.*?\]/ : /prices\[.*?\]\[.*?\]/;
                const replacement = isNewField ? `[schedules][${newDay}]` : `prices[${fieldId}][${newDay}]`;
                input.name = input.name.replace(pattern, replacement);
            });
        }
    });

    document.body.addEventListener("click", (e) => {
        const target = e.target;

        // Cek tombol mana yang diklik
        const btnAddField = target.closest(".add-new-field");
        const btnAddSlot = target.closest(".add-slot");
        const btnAddDay = target.closest(".add-day, .add-day-new");
        const btnRemoveSlot = target.closest(".remove-slot");
        const btnRemoveDay = target.closest(".remove-day");
        const btnRemoveField = target.closest(".remove-new-field");
        const btnDeleteField = target.closest(".delete-field");
        const btnDeleteImage = target.closest("input[name='delete_images[]']"); // Untuk checkbox gambar (opsional jika pakai button)

        // EKSEKUSI ACTION
        if (btnAddField) {
            Actions.addField(btnAddField);
        }
        else if (btnAddSlot) {
            Actions.addSlot(btnAddSlot);
        }
        else if (btnAddDay) {
            Actions.addDay(btnAddDay);
        }

        // LOGIKA HAPUS (DELETE)
        else if (btnRemoveSlot) {
            // Cek apakah ini slot lama (ada di database)
            const row = btnRemoveSlot.closest(".schedule-row");
            const inputPrice = row.querySelector("input[name*='price']");

            // Jika name input mengandung 'prices', berarti ini data lama
            if (inputPrice && inputPrice.name.startsWith("prices")) {
                // Ambil ID schedule dari attribut name: prices[fieldId][day][SCHEDULE_ID][price]
                const match = inputPrice.name.match(/prices\[\d+\]\[.+?\]\[(\d+)\]/);
                if (match && match[1]) {
                    const scheduleId = match[1];
                    const form = row.closest("form");
                    // Buat input hidden untuk memberi tahu controller data ini dihapus
                    const input = document.createElement("input");
                    input.type = "hidden";
                    input.name = "deleted_schedules[]";
                    input.value = scheduleId;
                    form.appendChild(input);
                }
            }
            if (confirm("Hapus sesi jam ini?")) row.remove();
        }

        else if (btnRemoveDay) {
            if (confirm("Hapus seluruh jadwal hari ini?")) {
                const dayBlock = btnRemoveDay.closest(".day-block");
                const strongTag = dayBlock.querySelector("strong");

                // Jika hari lama (ada tag strong), tandai untuk dihapus di DB
                if (strongTag) {
                    const wrapper = dayBlock.closest(".schedule-wrapper");
                    const fieldId = wrapper.dataset.field;
                    const dayName = strongTag.textContent.trim().toLowerCase();
                    const form = dayBlock.closest("form");

                    const input = document.createElement("input");
                    input.type = "hidden";
                    input.name = `deleted_days[${fieldId}][]`;
                    input.value = dayName;
                    form.appendChild(input);
                }
                dayBlock.remove();
            }
        }

        else if (btnRemoveField) {
            if (confirm("Hapus lapangan baru ini?")) btnRemoveField.closest(".new-field-card").remove();
        }

        else if (btnDeleteField) {
            if (confirm("Yakin hapus lapangan ini beserta semua jadwalnya?")) {
                const card = btnDeleteField.closest(".card");
                const form = card.closest("form");

                const input = document.createElement("input");
                input.type = "hidden";
                input.name = "deleted_fields[]";
                input.value = btnDeleteField.dataset.fieldId;
                form.appendChild(input);

                card.remove();
            }
        }
    });

    console.log("Edit Schedule Script Loaded (Refactored)");
}

export { };
