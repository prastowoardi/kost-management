const form = document.querySelector('.register-form');

if (form) {
    form.addEventListener('submit', () => {
        const submitBtn = form.querySelector('[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses pendaftaran...';
        }
        window.showLoading('Sedang memproses pendaftaran...');
    });
}

const roomSelect = document.getElementById('room_select');
const roomSummary = document.getElementById('selected-room-summary');
const roomLabel = document.getElementById('selected-room-label');
const roomPrice = document.getElementById('selected-room-price');

function updateRoomSummary() {
    if (!roomSelect || !roomSummary) return;
    const option = roomSelect.options[roomSelect.selectedIndex];
    const price = option ? option.getAttribute('data-price') : null;
    const label = option ? option.getAttribute('data-room-label') : null;

    if (roomSelect.value && price) {
        roomLabel.textContent = label || '';
        roomPrice.textContent = price + ' / bulan';
        roomSummary.classList.remove('hidden');
    } else {
        roomSummary.classList.add('hidden');
    }
}

if (roomSelect) {
    roomSelect.addEventListener('change', updateRoomSummary);
    updateRoomSummary();
}

function bindImagePreview(inputId, previewId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    if (!input || !preview) return;

    input.addEventListener('change', (event) => {
        const file = event.target.files[0];
        if (file && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = (e) => {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        } else {
            preview.classList.add('hidden');
            preview.src = '#';
        }
    });
}

bindImagePreview('photo_input', 'photo_preview');
bindImagePreview('receipt_input', 'receipt_preview');

const transferDetails = document.getElementById('transfer-details-container');
const receiptInput = document.getElementById('receipt_input');

function toggleTransferDetails(isTransfer) {
    if (!transferDetails) return;

    if (isTransfer) {
        transferDetails.classList.remove('hidden');
        if (receiptInput) receiptInput.setAttribute('required', 'required');
    } else {
        transferDetails.classList.add('hidden');
        if (receiptInput) {
            receiptInput.removeAttribute('required');
            receiptInput.value = '';
            const preview = document.getElementById('receipt_preview');
            if (preview) {
                preview.classList.add('hidden');
                preview.src = '#';
            }
        }
    }
}

document.querySelectorAll('input[name="payment_method"]').forEach((radio) => {
    radio.addEventListener('change', () => {
        toggleTransferDetails(radio.value === 'transfer');
    });
});

const checkedMethod = document.querySelector('input[name="payment_method"]:checked');
if (checkedMethod) {
    toggleTransferDetails(checkedMethod.value === 'transfer');
}

document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-copy]');
    if (!btn) return;

    e.preventDefault();

    const target = document.getElementById(btn.dataset.copy);
    if (!target) return;

    navigator.clipboard.writeText(target.innerText).then(() => {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil disalin!',
            text: target.innerText + ' telah siap ditempel.',
            showConfirmButton: false,
            timer: 1200,
            toast: true,
            position: 'top-end'
        });
    }).catch((err) => {
        console.error('Gagal menyalin: ', err);
    });
});
