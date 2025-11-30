function previewPhoto(event) {
    const img = document.getElementById('profilePreview');
    if (!img) return;

    const file = event.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = e => {
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}
