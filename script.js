
const registerForm = document.getElementById('registerForm');
const pictureInput = document.getElementById('profile_picture');
const imagePreview = document.getElementById('imagePreview');

if (registerForm) {
    registerForm.addEventListener('submit', function (event) {
        const password = document.getElementById('password').value;

        if (password.length < 8) {
            event.preventDefault();
            alert('Your password must contain at least 8 characters.');
        }
    });
}

if (pictureInput && imagePreview) {
    pictureInput.addEventListener('change', function () {
        const file = pictureInput.files[0];

        if (!file) {
            imagePreview.removeAttribute('src');
            imagePreview.hidden = true;
            return;
        }

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!allowedTypes.includes(file.type)) {
            alert('Please select a JPG, PNG or WebP image.');
            pictureInput.value = '';
            imagePreview.removeAttribute('src');
            imagePreview.hidden = true;
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            alert('The image must be 2 MB or smaller.');
            pictureInput.value = '';
            imagePreview.removeAttribute('src');
            imagePreview.hidden = true;
            return;
        }

        imagePreview.src = URL.createObjectURL(file);
        imagePreview.hidden = false;
    });
}
