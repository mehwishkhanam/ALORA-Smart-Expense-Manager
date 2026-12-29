
document.addEventListener("DOMContentLoaded", function () {

    const savedBitmoji = localStorage.getItem("aloraBitmoji");
    const savedAvatar = localStorage.getItem("aloraAvatarStyle") || "classic";

    const avatarElements = [
        document.getElementById("navAvatar"),
        document.getElementById("profileAvatar")
    ];

    avatarElements.forEach(function (avatar) {

        if (!avatar) return;

        if (savedBitmoji) {
            const img = document.createElement("img");
            img.src = savedBitmoji;
            img.alt = "Profile Picture";
            img.className = "main-bitmoji";

            avatar.innerHTML = "";
            avatar.appendChild(img);
        }

        avatar.dataset.avatarStyle = savedAvatar;
    });

    

  // Keep the username fetched from PHP.
// Do not overwrite it using localStorage.
});