// =========================================================
// 1. SYSTEM AUTENTIKASI LOGIN & LOGOUT (PREMIUM AJAX FETCH)
// =========================================================
const loginForm = document.getElementById('login-form');
const errorBox = document.getElementById('error-message-box');

if (loginForm) {
    loginForm.addEventListener('submit', (e) => {
        e.preventDefault(); // Menghentikan reload bawaan browser
        
        if (errorBox) errorBox.style.display = 'none';
        
        const usernameInput = loginForm.querySelector('input[type="text"]').value;
        const passwordInput = loginForm.querySelector('input[type="password"]').value;

        fetch('login.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json' 
            },
            body: JSON.stringify({ username: usernameInput, password: passwordInput })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error("HTTP Status Error: " + response.status);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                if (errorBox) {
                    errorBox.innerText = "⚠️ Gagal Masuk: " + data.message;
                    errorBox.style.display = 'block';
                }
            }
        })
        .catch(err => {
            console.error("Error login:", err);
            if (errorBox) {
                errorBox.innerText = "❌ Terjadi kesalahan koneksi sistem login.";
                errorBox.style.display = 'block';
            }
        });
    });
}

const logoutBtn = document.getElementById('logout-btn');
if (logoutBtn) {
    logoutBtn.addEventListener('click', () => {
        if (confirm("Apakah Anda yakin ingin logout dari sistem?")) {
            window.location.href = 'logout.php';
        }
    });
}

// =========================================================
// 2. KONTROL MODAL & CANVAS DIGITAL SIGNATURE (PROTEKSI AMAN)
// =========================================================
const modal = document.getElementById('modal-overlay');
const openModalBtn = document.getElementById('open-modal-btn');
const closeModalBtn = document.getElementById('close-modal');
const canvas = document.getElementById('signature-pad');
let ctx = null;
let drawing = false;
let isCanvasBlank = true;

if (canvas) {
    ctx = canvas.getContext('2d');
    
    canvas.addEventListener('mousedown', () => drawing = true);
    canvas.addEventListener('mouseup', () => { drawing = false; ctx.beginPath(); });
    canvas.addEventListener('mousemove', (e) => {
        if (!drawing) return;
        const rect = canvas.getBoundingClientRect();
        ctx.lineWidth = 2.5;
        ctx.lineCap = 'round';
        ctx.strokeStyle = '#0f172a';
        ctx.lineTo(e.clientX - rect.left, e.clientY - rect.top);
        ctx.stroke();
        isCanvasBlank = false;
    });
}

// SATU HANDLER UTAMA UNTUK TOMBOL TAMBAH DATA BARU (Mencegah Bentrok)
if (openModalBtn) {
    openModalBtn.addEventListener('click', function() {
        // 1. Ambil elemen ID edit dan paksa kosongkan nilainya!
        const editIdInput = document.getElementById('edit-id');
        if (editIdInput) editIdInput.value = ""; 

        // 2. Reset semua teks field agar tidak membawa data bekas editan
        const crudFormEl = document.getElementById('crud-form');
        if (crudFormEl) crudFormEl.reset();

        // 3. Ubah judul form modal kembali ke default data baru
        const modalTitle = document.getElementById('modal-title');
        if (modalTitle) modalTitle.innerText = "Formulir Entri Data Baru";

        // 4. Bersihkan canvas tanda tangan
        if (ctx && canvas) ctx.clearRect(0, 0, canvas.width, canvas.height);
        isCanvasBlank = true;

        // 5. Tampilkan modal ke layar
        if (modal) modal.classList.remove('modal-hidden');
    });
}

if (closeModalBtn) {
    closeModalBtn.onclick = () => {
        if (modal) modal.classList.add('modal-hidden');
    };
}

const clearCanvasBtn = document.getElementById('clear-canvas');
if (clearCanvasBtn && ctx) {
    clearCanvasBtn.onclick = () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        isCanvasBlank = true;
    };
}

const crudForm = document.getElementById('crud-form');
if (crudForm) {
    crudForm.onsubmit = function() {
        if (!isCanvasBlank && canvas) {
            document.getElementById('signature-data').value = canvas.toDataURL();
        }
    };
}

// =========================================================
// 3. AKSI ACTION CRUD DATABASE (EDIT & HAPUS BERBASIS DATABASE)
// =========================================================
function editRow(btn, id, nik, nama) {
    if(!modal) return;
    document.getElementById('edit-id').value = id;
    document.getElementById('input-nik').value = nik;
    document.getElementById('input-nama').value = nama;
    document.getElementById('modal-title').innerText = "Edit Data Terpilih (#" + id + ")";
    
    if (ctx && canvas) ctx.clearRect(0, 0, canvas.width, canvas.height); 
    isCanvasBlank = true; 
    
    modal.classList.remove('modal-hidden');
}

function deleteRow(id) {
    if (confirm("Apakah Anda yakin ingin menghapus data warga ini secara permanen dari database?")) {
        window.location.href = "proses.php?action=delete&id=" + id;
    }
}

// ==========================================
// 4. FITUR LIVE SEARCH DATA TABLE
// ==========================================
const searchInput = document.getElementById('search-input');
if (searchInput) {
    searchInput.addEventListener('input', function() {
        const filter = this.value.toLowerCase();
        const rows = document.getElementById('table-body').getElementsByTagName('tr');
        
        for (let row of rows) {
            if (row.cells.length < 3) continue;
            
            const nikText = row.cells[1].innerText.toLowerCase();
            const namaText = row.cells[2].innerText.toLowerCase();
            
            if (nikText.includes(filter) || namaText.includes(filter)) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        }
    });
}

// ==========================================
// 5. FITUR EXPORT DATA (EXCEL, PDF, PRINT)
// ==========================================
function exportExcel() {
    let table = document.getElementById("data-table");
    if(!table) return;
    let clonedTable = table.cloneNode(true);
    for (let row of clonedTable.rows) { 
        row.deleteCell(-1); 
    }
    const url = 'data:application/vnd.ms-excel,' + encodeURIComponent(clonedTable.outerHTML);
    const link = document.createElement("a");
    link.href = url;
    link.download = "Laporan_Data_Warga.xls";
    link.click();
}

function exportPDF() { window.print(); }
function printData() { window.print(); }