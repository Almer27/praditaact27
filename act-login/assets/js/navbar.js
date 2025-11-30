document.addEventListener("DOMContentLoaded", () => {
    const profile = document.querySelector(".profile-wrapper");

    if (profile) {
        profile.querySelector(".profile-btn").addEventListener("click", () => {
            profile.classList.toggle("show");
        });

        document.addEventListener("click", (e) => {
            if (!profile.contains(e.target)) {
                profile.classList.remove("show");
            }
        });
    }
});
