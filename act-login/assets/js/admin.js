// Toggle detail accordion pada admin dashboard
document.addEventListener("DOMContentLoaded", () => {
    const toggles = document.querySelectorAll(".toggle-detail");

    toggles.forEach(btn => {
        btn.addEventListener("click", () => {
            const targetSel = btn.getAttribute("data-target");
            if (!targetSel) return;

            const panel = document.querySelector(targetSel);
            if (!panel) return;

            const isOpen = panel.classList.contains("open");
            // optional: tutup semua dulu
            document.querySelectorAll(".request-detail.open").forEach(el => {
                el.classList.remove("open");
            });

            if (!isOpen) {
                panel.classList.add("open");
            }
        });
    });
});
