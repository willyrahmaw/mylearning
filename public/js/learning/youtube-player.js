document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-youtube-input]').forEach((input) => {
        const previewId = input.getAttribute('data-youtube-preview');
        const previewContainer = previewId ? document.getElementById(previewId) : null;

        function extractVideoId(url) {
            const match = url.match(/(?:youtube(?:-nocookie)?\.com\/(?:[^/]+\/.+\/|(?:v|e(?:mbed)?|shorts)\/|.*[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/i);
            return match ? match[1] : null;
        }

        function updatePreview() {
            if (!previewContainer) {
                return;
            }
            const videoId = extractVideoId(input.value.trim());
            if (!videoId) {
                previewContainer.innerHTML = '';
                return;
            }
            previewContainer.innerHTML = `
                <div class="learning-video-embed">
                    <div class="learning-video-embed__ratio">
                        <iframe src="https://www.youtube.com/embed/${videoId}?rel=0&modestbranding=1" title="YouTube Preview" allowfullscreen></iframe>
                    </div>
                    <p class="learning-video-embed__caption">Video ID terdeteksi: ${videoId}</p>
                </div>
            `;
        }

        input.addEventListener('input', updatePreview);
    });
});

