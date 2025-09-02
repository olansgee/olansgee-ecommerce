// Image preview functionality
document.addEventListener('DOMContentLoaded', function() {
    initImagePreviews();
});

function initImagePreviews() {
    const imageInputs = document.querySelectorAll('input[type="file"][accept="image/*"]');
    
    imageInputs.forEach(input => {
        input.addEventListener('change', function(e) {
            const file = this.files[0];
            if (file) {
                const previewContainer = this.parentElement.querySelector('#image-preview');
                if (!previewContainer) return;
                
                previewContainer.innerHTML = '';
                
                if (file.type.match('image.*')) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.style.maxWidth = '200px';
                        img.style.maxHeight = '200px';
                        img.style.borderRadius = '4px';
                        img.style.border = '1px solid #ddd';
                        
                        previewContainer.appendChild(img);
                    };
                    
                    reader.readAsDataURL(file);
                } else {
                    previewContainer.innerHTML = '<p style="color: #e74c3c;">Please select an image file</p>';
                }
            }
        });
    });
}

// Function to validate image before upload
function validateImage(file, maxSize = 5 * 1024 * 1024) {
    const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    
    if (!validTypes.includes(file.type)) {
        return {
            valid: false,
            message: 'Please select a valid image file (JPEG, PNG, GIF)'
        };
    }
    
    if (file.size > maxSize) {
        return {
            valid: false,
            message: 'Image size must be less than 5MB'
        };
    }
    
    return { valid: true };
}

// Function to compress image (optional)
function compressImage(file, maxWidth = 800, maxHeight = 800, quality = 0.8) {
    return new Promise((resolve, reject) => {
        if (!file.type.match('image.*')) {
            reject(new Error('File is not an image'));
            return;
        }
        
        const img = new Image();
        const reader = new FileReader();
        
        reader.onload = function(e) {
            img.src = e.target.result;
        };
        
        reader.onerror = reject;
        
        img.onload = function() {
            const canvas = document.createElement('canvas');
            let width = img.width;
            let height = img.height;
            
            // Calculate new dimensions
            if (width > height) {
                if (width > maxWidth) {
                    height = Math.round((height * maxWidth) / width);
                    width = maxWidth;
                }
            } else {
                if (height > maxHeight) {
                    width = Math.round((width * maxHeight) / height);
                    height = maxHeight;
                }
            }
            
            canvas.width = width;
            canvas.height = height;
            
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0, width, height);
            
            canvas.toBlob(function(blob) {
                resolve(new File([blob], file.name, {
                    type: 'image/jpeg',
                    lastModified: Date.now()
                }));
            }, 'image/jpeg', quality);
        };
        
        img.onerror = reject;
        reader.readAsDataURL(file);
    });
}

// Export functions for use in other scripts
window.ImageUtils = {
    validateImage,
    compressImage
};