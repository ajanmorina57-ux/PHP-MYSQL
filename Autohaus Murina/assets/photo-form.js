const upload = document.querySelector('#photo-upload');
const input = upload.querySelector('input[type=file]');
const preview = document.querySelector('#upload-preview');
let previewUrls = [];

input.addEventListener('change', () => {
    previewUrls.forEach(url => URL.revokeObjectURL(url));
    previewUrls = [];
    preview.replaceChildren();

    for (const file of Array.from(input.files).slice(0, 5)) {
        if (!['image/jpeg', 'image/png'].includes(file.type)) continue;
        const url = URL.createObjectURL(file);
        previewUrls.push(url);
        const image = new Image();
        image.className = 'vehicle-photo';
        image.alt = file.name;
        image.src = url;
        preview.append(image);
    }
});
