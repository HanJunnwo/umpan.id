document.addEventListener('DOMContentLoaded', () => {
    // Cari semua elemen wrapper upload yang ada di halaman (baik Add maupun Edit)
    // Selector ini akan mencari elemen yang memiliki class 'drop-area-wrapper'
    const wrappers = document.querySelectorAll('.drop-area-wrapper');

    wrappers.forEach(wrapper => {
        // Ambil ID unik dari atribut data-id
        const uniqueId = wrapper.getAttribute('data-id');

        // Definisikan elemen berdasarkan ID unik tersebut
        const visualBox = document.getElementById(`visual-drop-box-${uniqueId}`);
        const imageInput = document.getElementById(`imageInput-${uniqueId}`);
        const previewContainer = document.getElementById(`imagePreviewContainer-${uniqueId}`);

        // Jika salah satu elemen tidak ada, skip (untuk mencegah error)
        if (!visualBox || !imageInput || !previewContainer) return;

        // Siapkan DataTransfer khusus untuk wrapper ini
        let dt = new DataTransfer();

        // 1. Event Klik
        visualBox.addEventListener('click', () => {
            imageInput.click();
        });

        // 2. Event Change Input File
        imageInput.addEventListener('change', function() {
            handleFiles(this.files, dt, uniqueId);
        });

        // 3. Event Drag & Drop
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            wrapper.addEventListener(eventName, preventDefaults, false);
        });

        ['dragenter', 'dragover'].forEach(eventName => {
            wrapper.addEventListener(eventName, () => highlight(wrapper, visualBox), false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            wrapper.addEventListener(eventName, () => unhighlight(wrapper, visualBox), false);
        });

        wrapper.addEventListener('drop', (e) => {
            const droppedFiles = e.dataTransfer.files;
            handleFiles(droppedFiles, dt, uniqueId);
        }, false);
    });

    // --- FUNGSI HELPER ---

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    function highlight(wrapper, box) {
        wrapper.style.backgroundColor = 'rgba(13, 110, 253, 0.05)';
        box.style.borderColor = '#0d6efd';
    }

    function unhighlight(wrapper, box) {
        wrapper.style.backgroundColor = 'transparent';
        box.style.borderColor = '#dee2e6';
    }

    function handleFiles(files, dt, uniqueId) {
        const imageInput = document.getElementById(`imageInput-${uniqueId}`);
        const previewContainer = document.getElementById(`imagePreviewContainer-${uniqueId}`);

        const newFiles = [...files];

        if (dt.items.length + newFiles.length > 5) {
            alert("Maksimal upload 5 gambar baru!");
            return;
        }

        newFiles.forEach(file => {
            if (!file.type.startsWith('image/')) return;
            if (file.size > 2 * 1024 * 1024) {
                alert(`File ${file.name} terlalu besar (Max 2MB)`);
                return;
            }

            // Cek duplikasi sederhana
            let isDuplicate = Array.from(dt.files).some(f => f.name === file.name && f.size === file.size);

            if (!isDuplicate) {
                file.uniqueId = Date.now() + Math.random().toString(16).slice(2);
                dt.items.add(file);
                previewFile(file, previewContainer, dt, imageInput);
            }
        });

        imageInput.files = dt.files;
    }

    function previewFile(file, container, dt, inputElement) {
        const reader = new FileReader();
        reader.readAsDataURL(file);
        reader.onloadend = function() {
            const col = document.createElement('div');
            col.className = 'col-md-4 col-sm-6 fade-in';
            col.setAttribute('data-file-id', file.uniqueId);

            col.innerHTML = `
                <div class="card h-100 shadow-sm border-0 position-relative">
                    <img src="${reader.result}" class="card-img-top" style="height: 100px; object-fit: cover;">
                    <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1 rounded-circle"
                            style="width: 24px; height: 24px; padding: 0;"
                            onclick="removeNewImage('${file.uniqueId}', '${container.id}', '${inputElement.id}')">
                        ✕
                    </button>
                </div>
            `;
            container.appendChild(col);
        }
    }
});

// Fungsi Global untuk Remove Image (Harus di luar DOMContentLoaded agar bisa diakses onclick attribute)
window.removeNewImage = function(fileUniqueId, containerId, inputId) {
    // 1. Hapus Element Visual
    const container = document.getElementById(containerId);
    const element = container.querySelector(`[data-file-id="${fileUniqueId}"]`);
    if(element) element.remove();

    // 2. Hapus dari DataTransfer Input
    const input = document.getElementById(inputId);
    const dt = new DataTransfer();

    // Copy file lama kecuali yang dihapus
    Array.from(input.files).forEach(file => {
        if (file.uniqueId !== fileUniqueId) {
            dt.items.add(file);
        }
    });

    input.files = dt.files;
};
