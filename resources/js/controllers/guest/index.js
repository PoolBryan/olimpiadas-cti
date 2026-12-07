// resources/js/guest/upload-photo.js

// ── Toast ──────────────────────────────────────────────────────────────────────
function showToast(message, type = "success") {
    const container = document.getElementById("alertContainer");
    if (!container) return;

    const colors = {
        success: {
            bg: "#f0fdf4",
            border: "#bbf7d0",
            icon: "#16a34a",
            text: "#15803d",
            bar: "#22c55e",
            symbol: "check_circle",
        },
        warning: {
            bg: "#fffbeb",
            border: "#fde68a",
            icon: "#d97706",
            text: "#92400e",
            bar: "#f59e0b",
            symbol: "warning",
        },
        error: {
            bg: "#fef2f2",
            border: "#fecaca",
            icon: "#dc2626",
            text: "#991b1b",
            bar: "#ef4444",
            symbol: "error",
        },
        info: {
            bg: "#eff6ff",
            border: "#bfdbfe",
            icon: "#2563eb",
            text: "#1e40af",
            bar: "#3b82f6",
            symbol: "info",
        },
    };

    const c = colors[type] ?? colors.info;
    const id = `toast-${Date.now()}`;
    const DURATION = 4000;

    const toast = document.createElement("div");
    toast.id = id;
    toast.style.cssText = `
        pointer-events: auto; position: relative; overflow: hidden;
        display: flex; align-items: flex-start; gap: 10px;
        padding: 12px 14px; border-radius: 10px;
        border: 1px solid ${c.border}; background: ${c.bg};
        box-shadow: 0 4px 16px rgba(0,0,0,0.10); margin-bottom: 10px;
        opacity: 0; transform: translateX(30px);
        transition: opacity 0.25s ease, transform 0.25s ease; max-width: 100%;
    `;
    toast.innerHTML = `
        <span class="material-symbols-outlined" style="font-size:20px;color:${c.icon};flex-shrink:0;margin-top:1px;">${c.symbol}</span>
        <p style="flex:1;font-size:13px;color:${c.text};line-height:1.45;margin:0;">${message}</p>
        <button onclick="document.getElementById('${id}')?.remove()"
            style="flex-shrink:0;background:none;border:none;cursor:pointer;color:${c.icon};opacity:0.6;padding:0;line-height:1;"
            onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.6'">
            <span class="material-symbols-outlined" style="font-size:16px;">close</span>
        </button>
        <div style="position:absolute;bottom:0;left:0;height:3px;width:100%;background:${c.bar};opacity:0.35;
            border-radius:0 0 10px 10px;transform-origin:left;animation:toastBar ${DURATION}ms linear forwards;"></div>
    `;

    if (!document.getElementById("toastBarStyle")) {
        const style = document.createElement("style");
        style.id = "toastBarStyle";
        style.textContent = `@keyframes toastBar { from{transform:scaleX(1)} to{transform:scaleX(0)} }`;
        document.head.appendChild(style);
    }

    container.appendChild(toast);
    requestAnimationFrame(() =>
        requestAnimationFrame(() => {
            toast.style.opacity = "1";
            toast.style.transform = "translateX(0)";
        }),
    );
    setTimeout(() => {
        toast.style.opacity = "0";
        toast.style.transform = "translateX(30px)";
        toast.addEventListener("transitionend", () => toast.remove(), {
            once: true,
        });
    }, DURATION);
}

// ── Módulo principal ───────────────────────────────────────────────────────────
export default function () {
    // Elementos del DOM
    const identifyInput = document.getElementById("identify_number");
    const btnSearch = document.getElementById("btnSearch");
    const btnSearchText = document.getElementById("btnSearchText");
    const searchPanel = document.getElementById("searchPanel");
    const studentPanel = document.getElementById("studentPanel");
    const btnBack = document.getElementById("btnBack");

    const currentPhoto = document.getElementById("currentPhoto");
    const badgeHasPhoto = document.getElementById("badgeHasPhoto");
    const badgeNoPhoto = document.getElementById("badgeNoPhoto");
    const studentFullname = document.getElementById("studentFullname");
    const studentDocument = document.getElementById("studentDocument");
    const studentCourse = document.getElementById("studentCourse");
    const studentPeriod = document.getElementById("studentPeriod");

    const uploadSection = document.getElementById("uploadSection");
    const hasPhotoSection = document.getElementById("hasPhotoSection");

    const uploadForm = document.getElementById("uploadForm");
    const codpersonInput = document.getElementById("codperson");
    const photoInput = document.getElementById("photoInput");
    const previewImg = document.getElementById("previewImg");
    const previewPlaceholder = document.getElementById("previewPlaceholder");
    const previewOverlay = document.getElementById("previewOverlay");
    const previewContainer = document.getElementById("previewContainer");
    const btnUpload = document.getElementById("btnUpload");
    const btnUploadText = document.getElementById("btnUploadText");
    const btnWhatsapp = document.getElementById("btnWhatsapp");

    const ADMIN_WHATSAPP =
        document.querySelector('meta[name="admin-whatsapp"]')?.content ??
        "51930227604";

    if (!identifyInput || !btnSearch) return;

    // ── Transiciones de paneles ────────────────────────────────────

    function showStudentPanel() {
        searchPanel.style.transition = "opacity 0.3s ease, transform 0.3s ease";
        searchPanel.style.opacity = "0";
        searchPanel.style.transform = "translateY(-16px)";

        setTimeout(() => {
            searchPanel.classList.add("hidden");
            studentPanel.classList.remove("hidden");
            studentPanel.style.opacity = "0";
            studentPanel.style.transform = "translateY(16px)";
            studentPanel.style.transition =
                "opacity 0.35s ease, transform 0.35s ease";

            requestAnimationFrame(() =>
                requestAnimationFrame(() => {
                    studentPanel.style.opacity = "1";
                    studentPanel.style.transform = "translateY(0)";
                }),
            );
        }, 300);
    }

    function showSearchPanel() {
        studentPanel.classList.add("hidden");

        // Reset completo
        identifyInput.value = "";
        resetStudentCard();

        searchPanel.classList.remove("hidden");
        searchPanel.style.opacity = "0";
        searchPanel.style.transform = "translateY(16px)";
        searchPanel.style.transition =
            "opacity 0.35s ease, transform 0.35s ease";

        requestAnimationFrame(() =>
            requestAnimationFrame(() => {
                searchPanel.style.opacity = "1";
                searchPanel.style.transform = "translateY(0)";
                identifyInput.focus();
            }),
        );
    }

    // ── Helpers ────────────────────────────────────────────────────

    function setSearchLoading(loading) {
        btnSearch.disabled = loading;
        btnSearchText.textContent = loading
            ? "Buscando..."
            : "Buscar estudiante";
        btnSearch.style.opacity = loading ? "0.7" : "1";
    }

    function setUploadLoading(loading) {
        btnUpload.disabled = loading;
        btnUploadText.textContent = loading
            ? "Subiendo..."
            : "Subir foto oficial";
        btnUpload.style.opacity = loading ? "0.7" : "1";
    }

    function clearErrors() {
        document.querySelectorAll(".error-message").forEach((el) => {
            el.classList.add("hidden");
            el.textContent = "";
        });
    }

    function showErrors(errors) {
        clearErrors();
        Object.entries(errors).forEach(([field, messages]) => {
            const el = document.querySelector(`[data-error-for="${field}"]`);
            if (el) {
                el.textContent = Array.isArray(messages)
                    ? messages[0]
                    : messages;
                el.classList.remove("hidden");
            }
        });
    }

    function resetPhotoPreview() {
        if (!previewImg) return;
        previewImg.src = "";
        previewImg.classList.add("hidden");
        previewOverlay?.classList.add("hidden");
        previewPlaceholder?.classList.remove("hidden");
        previewContainer.style.borderColor = "#cbd5e1";
        previewContainer.style.background = "#f8fafc";
        if (btnUpload) btnUpload.disabled = true;
        if (photoInput) photoInput.value = "";
    }

    function resetStudentCard() {
        // ✅ Ya no hay studentCard — solo resetear sub-secciones
        uploadSection?.classList.add("hidden");
        hasPhotoSection?.classList.add("hidden");
        badgeHasPhoto?.classList.add("hidden");
        badgeNoPhoto?.classList.add("hidden");
        resetPhotoPreview();
        clearErrors();
    }

    function renderStudentData(data) {
        studentFullname.textContent = data.fullname ?? "—";
        studentDocument.textContent = data.identify_number ?? "—";
        studentCourse.textContent = data.course ?? "—";
        studentPeriod.textContent = data.period ?? "—";
        currentPhoto.src = data.photo_url ?? "";
        codpersonInput.value = data.codperson ?? "";
        document.getElementById("identify_number_confirm").value = data.identify_number ?? "";

        // Badges
        badgeHasPhoto.classList.toggle("hidden", !data.has_photo);
        badgeNoPhoto.classList.toggle("hidden", data.has_photo);

        // Secciones
        if (data.has_photo) {
            uploadSection.classList.add("hidden");
            hasPhotoSection.classList.remove("hidden");

            const msg = encodeURIComponent(
                `Hola, necesito cambiar la foto del estudiante: ${data.fullname} (DNI: ${data.identify_number}). ¿Podría ayudarme?`,
            );
            btnWhatsapp.href = `https://wa.me/${ADMIN_WHATSAPP}?text=${msg}`;
        } else {
            hasPhotoSection.classList.add("hidden");
            uploadSection.classList.remove("hidden");
        }

        // ✅ Mostrar panel del estudiante con animación
        showStudentPanel();
    }

    // ── Búsqueda ───────────────────────────────────────────────────

    async function handleSearch() {
        clearErrors();

        const value = identifyInput.value.trim();

        if (!value) {
            showErrors({ identify_number: "Ingresa el número de documento." });
            identifyInput.focus();
            return;
        }

        setSearchLoading(true);

        try {
            const res = await fetch("upload-photo/search", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        'meta[name="csrf-token"]',
                    ).content,
                    Accept: "application/json",
                },
                body: JSON.stringify({ identify_number: value }),
            });

            const json = await res.json();

            if (!res.ok) {
                if (res.status === 422) {
                    showErrors(json.errors ?? {});
                } else {
                    showToast(
                        json.message ?? "No se encontró el estudiante.",
                        "warning",
                    );
                }
                return;
            }

            if (json.success) {
                renderStudentData(json.data);
            }
        } catch (err) {
            showToast("Error de conexión. Inténtalo nuevamente.", "error");
            console.error(err);
        } finally {
            setSearchLoading(false);
        }
    }

    btnSearch.addEventListener("click", handleSearch);
    identifyInput.addEventListener("keydown", (e) => {
        if (e.key === "Enter") handleSearch();
    });
    btnBack?.addEventListener("click", showSearchPanel);

    // ── Preview foto ───────────────────────────────────────────────

    photoInput?.addEventListener("change", () => {
        const file = photoInput.files[0];

        if (!file) {
            resetPhotoPreview();
            return;
        }

        if (file.size > 4 * 1024 * 1024) {
            showErrors({ photo: "La imagen no debe superar los 4 MB." });
            resetPhotoPreview();
            return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
            previewImg.src = e.target.result;
            previewImg.classList.remove("hidden");
            previewOverlay?.classList.remove("hidden");
            previewPlaceholder?.classList.add("hidden");
            previewContainer.style.borderColor = "rgba(0,176,202,0.5)";
            previewContainer.style.background = "white";
            const authorized =
                document.getElementById("acceptPhotoPolicy").checked;
            btnUpload.disabled = !authorized;
            clearErrors();
        };
        reader.readAsDataURL(file);
    });

    // ── Subida foto ────────────────────────────────────────────────

    uploadForm?.addEventListener("submit", async (e) => {
        e.preventDefault();
        clearErrors();

        if (!photoInput.files[0]) {
            showErrors({ photo: "Selecciona o toma una foto primero." });
            return;
        }

        setUploadLoading(true);

        try {
            const res = await fetch("upload-photo/store", {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": document.querySelector(
                        'meta[name="csrf-token"]',
                    ).content,
                    Accept: "application/json",
                },
                body: new FormData(uploadForm),
            });

            const json = await res.json();

            if (!res.ok) {
                if (res.status === 422) {
                    showErrors(json.errors ?? {});
                } else if (res.status === 403) {
                    showToast(json.message, "warning");
                    uploadSection.classList.add("hidden");
                    hasPhotoSection.classList.remove("hidden");
                } else {
                    showToast(
                        json.message ?? "Error al subir la foto.",
                        "error",
                    );
                }
                return;
            }

            if (json.success) {
                showToast("¡Foto subida correctamente!", "success");
                currentPhoto.src = json.photo_url;
                badgeNoPhoto.classList.add("hidden");
                badgeHasPhoto.classList.remove("hidden");
                uploadSection.classList.add("hidden");
                hasPhotoSection.classList.remove("hidden");
                resetPhotoPreview();
            }
        } catch (err) {
            showToast("Error de conexión. Inténtalo nuevamente.", "error");
            console.error(err);
        } finally {
            setUploadLoading(false);
        }
    });
}
