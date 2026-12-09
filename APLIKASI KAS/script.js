/**
 * KasKita — Aplikasi Penerimaan Kas dan Pengeluaran Kas Kecil
 * JavaScript Interaktivitas, Tema Terang/Gelap, Format Rupiah, & Modal
 */

document.addEventListener('DOMContentLoaded', function () {
    // ----------------------------------------------------
    // 1. Manajer Tema Terang / Gelap (Light / Dark Theme)
    // ----------------------------------------------------
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    
    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('kaskita_theme', theme);
    }

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function () {
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            applyTheme(newTheme);
        });
    }

    // ----------------------------------------------------
    // 2. Format Input Rupiah Realtime
    // ----------------------------------------------------
    const rupiahInputs = document.querySelectorAll('.rupiah-input');
    
    function formatNumberToRupiah(numberStr) {
        let str = String(numberStr || '').trim();
        if (!str) return '';
        // Hapus awalan Rp / IDR dan spasi
        str = str.replace(/^(rp\.?|idr)\s*/i, '').replace(/\s+/g, '');
        // Hapus akhiran sen/desimal (,00 atau .00 saat paste)
        if (/,\d{1,2}$/.test(str)) {
            str = str.replace(/,\d{1,2}$/, '');
        } else if (/^\d+(,\d{3})*\.\d{1,2}$/.test(str)) {
            str = str.replace(/\.\d{1,2}$/, '');
        }
        let clean = str.replace(/[^0-9]/g, '');
        if (!clean) return '';
        clean = clean.replace(/^0+(?=\d)/, '');
        return clean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    rupiahInputs.forEach(function (input) {
        // Format nilai awal jika ada
        if (input.value) {
            input.value = formatNumberToRupiah(input.value);
        }

        input.addEventListener('input', function () {
            const cursorPosition = this.selectionStart || 0;
            const originalLength = this.value.length;
            this.value = formatNumberToRupiah(this.value);
            const newLength = this.value.length;
            const nextPos = Math.max(0, cursorPosition + (newLength - originalLength));
            if (typeof this.setSelectionRange === 'function') {
                this.setSelectionRange(nextPos, nextPos);
            }
        });
    });

    // ----------------------------------------------------
    // 3. Auto-dismiss Alert setelah 5 detik
    // ----------------------------------------------------
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(function () {
                alert.remove();
            }, 500);
        }, 5000);
    });

    // ----------------------------------------------------
    // 4. Keyboard Shortcuts (Escape to close modals & dropdowns)
    // ----------------------------------------------------
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop.show').forEach(function (modal) {
                modal.classList.remove('show');
            });
            closeUserDropdown();
            toggleSidebar(false);
        }
    });
});

// ----------------------------------------------------
// 5. Sidebar Toggle untuk Tampilan HP / Tablet
// ----------------------------------------------------
function toggleSidebar(show) {
    const sidebar = document.getElementById('appSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (!sidebar || !overlay) return;

    if (show) {
        sidebar.classList.add('show');
        overlay.classList.add('show');
    } else {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
    }
}

// ----------------------------------------------------
// 6. Modal Controller
// ----------------------------------------------------
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 100);
        }
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
    }
}

// Klik di luar kotak modal untuk menutup
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal-backdrop')) {
        e.target.classList.remove('show');
    }
});

// ----------------------------------------------------
// 7. Konfirmasi Penghapusan
// ----------------------------------------------------
function confirmDelete(message) {
    return confirm(message || 'Apakah Anda yakin ingin menghapus transaksi ini? Tindakan ini tidak dapat dibatalkan.');
}

// ----------------------------------------------------
// 8. Helper Isi Akun Demo di Halaman Login
// ----------------------------------------------------
function fillLogin(username, password) {
    const uInput = document.getElementById('username');
    const pInput = document.getElementById('password');
    if (uInput && pInput) {
        uInput.value = username;
        pInput.value = password;
        uInput.focus();
    }
}

// ----------------------------------------------------
// 9. Dropdown Profil Navbar
// ----------------------------------------------------
function closeUserDropdown() {
    const dropdown = document.getElementById('userDropdown');
    const trigger = document.getElementById('navbarUserTrigger');
    if (dropdown) {
        dropdown.classList.remove('show');
    }
    if (trigger) {
        trigger.setAttribute('aria-expanded', 'false');
    }
}

function toggleUserDropdown(event) {
    if (event) {
        event.stopPropagation();
    }
    const dropdown = document.getElementById('userDropdown');
    const trigger = document.getElementById('navbarUserTrigger');
    if (!dropdown) return;

    const willShow = !dropdown.classList.contains('show');
    dropdown.classList.toggle('show', willShow);
    if (trigger) {
        trigger.setAttribute('aria-expanded', willShow ? 'true' : 'false');
    }
}

document.addEventListener('click', function (e) {
    const menu = document.getElementById('navbarUserMenu');
    if (menu && !menu.contains(e.target)) {
        closeUserDropdown();
    }
});

// ----------------------------------------------------
// 10. Preview Foto Profil sebelum Upload
// ----------------------------------------------------
function previewProfilePhoto(input) {
    if (!input || !input.files || !input.files[0]) return;
    const file = input.files[0];
    const previewImg = document.getElementById('profileAvatarPreviewImg');
    const previewInitial = document.getElementById('profileAvatarPreviewInitial');
    if (!previewImg) return;

    const reader = new FileReader();
    reader.onload = function (e) {
        previewImg.src = e.target.result;
        previewImg.style.display = 'block';
        if (previewInitial) {
            previewInitial.style.display = 'none';
        }
    };
    reader.readAsDataURL(file);
}

