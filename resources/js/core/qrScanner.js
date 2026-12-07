import QrScanner from "qr-scanner";

// Worker served from public/ so Vite doesn't need to bundle it
QrScanner.WORKER_PATH = "/js/qr-scanner-worker.min.js";

export default function initQrScanner(onScan) {
    const videoEl = document.getElementById("reader");
    if (!videoEl) return;

    const camDot = document.getElementById("cam-dot");
    const camLabel = document.getElementById("cam-label");

    function setCamStatus(type, label) {
        if (camLabel) camLabel.textContent = label;
        if (camDot) {
            camDot.className = "cam-dot";
            if (type === "red") camDot.classList.add("red");
        }
    }

    const scanner = new QrScanner(
        videoEl,
        (result) => onScan((result?.data ?? result).trim()),
        {
            preferFrontCamera: false,
            showScanRegion: false,
            highlightScanRegion: false,
            highlightCodeOutline: false,
            maxScansPerSecond: 25,
            returnDetailedScanResult: true,
        },
    );

    scanner
        .start()
        .then(() => setCamStatus("green", "Listo"))
        .catch((err) => {
            console.error("Error cámara:", err);
            setCamStatus("red", "Sin cámara");
            document
                .getElementById("no-camera-msg")
                ?.classList.remove("att-hidden");
            document
                .getElementById("scan-overlay")
                ?.classList.add("att-hidden");
        });
}
