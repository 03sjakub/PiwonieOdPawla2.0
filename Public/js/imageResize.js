document.addEventListener("DOMContentLoaded", function () {
    const MAX_SIZE = 1600;
    const QUALITY = 0.92;
    const EXTENSIONS = {
        "image/jpeg": "jpg",
        "image/png": "png",
        "image/webp": "webp"
    };

    function loadImage(file) {
        return new Promise(function (resolve, reject) {
            const url = URL.createObjectURL(file);
            const image = new Image();

            image.onload = function () {
                resolve({ image: image, url: url });
            };

            image.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new Error("decode"));
            };

            image.src = url;
        });
    }

    async function resizeFile(file, maxSize) {
        if (!EXTENSIONS[file.type]) {
            return file;
        }

        const loaded = await loadImage(file);

        try {
            const width = loaded.image.naturalWidth;
            const height = loaded.image.naturalHeight;
            const scale = Math.min(maxSize / width, maxSize / height, 1);

            if (scale === 1) {
                return file;
            }

            const canvas = document.createElement("canvas");
            canvas.width = Math.max(1, Math.round(width * scale));
            canvas.height = Math.max(1, Math.round(height * scale));

            const context = canvas.getContext("2d");
            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = "high";
            context.drawImage(loaded.image, 0, 0, canvas.width, canvas.height);

            const blob = await new Promise(function (resolve) {
                canvas.toBlob(resolve, file.type, QUALITY);
            });

            if (!blob || !EXTENSIONS[blob.type]) {
                throw new Error("encode");
            }

            const name = file.name.replace(/\.[^.]*$/, "") + "." + EXTENSIONS[blob.type];

            return new File([blob], name, { type: blob.type });
        } finally {
            URL.revokeObjectURL(loaded.url);
        }
    }

    function formatSize(files) {
        const bytes = files.reduce(function (sum, file) {
            return sum + file.size;
        }, 0);

        return (bytes / 1048576).toFixed(1).replace(".", ",") + " MB";
    }

    document.querySelectorAll("#dodajProduktForm, #edytujProduktForm, form[data-resize-images]").forEach(function (form) {
        const submitButton = form.querySelector('[type="submit"]');
        let active = 0;

        form.querySelectorAll('input[type="file"]').forEach(function (input) {
            const status = document.createElement("p");
            status.setAttribute("role", "status");
            input.after(status);

            const maxSize = Number(input.dataset.maxSize) || MAX_SIZE;
            let run = 0;

            input.addEventListener("change", async function () {
                const current = ++run;
                const originals = Array.from(input.files);
                const results = [];
                const failed = [];

                status.textContent = "";

                if (!originals.length) {
                    return;
                }

                active++;
                submitButton.disabled = true;

                try {
                    for (const file of originals) {
                        status.textContent = "Zmniejszanie zdjęć: " + (results.length + 1) + " z " + originals.length + "…";

                        try {
                            results.push(await resizeFile(file, maxSize));
                        } catch (error) {
                            results.push(file);
                            failed.push(file.name);
                        }

                        if (current !== run) {
                            return;
                        }
                    }

                    const transfer = new DataTransfer();
                    results.forEach(function (file) {
                        transfer.items.add(file);
                    });
                    input.files = transfer.files;

                    status.textContent = failed.length
                        ? "Nie udało się zmniejszyć: " + failed.join(", ") + ". Zostanie wysłany oryginał."
                        : "Gotowe do wysłania (" + results.length + "): " + formatSize(originals) + " → " + formatSize(results);
                } finally {
                    active--;
                    submitButton.disabled = active > 0;
                }
            });
        });
    });
});