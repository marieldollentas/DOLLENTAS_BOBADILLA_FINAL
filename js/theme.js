(function () {
    var KEY = "crmTheme";
    var root = document.documentElement;
    var saved = null;

    try {
        saved = window.localStorage.getItem(KEY);
    } catch (error) {
        saved = null;
    }

    if (saved === "dark") {
        root.dataset.theme = "dark";
    }

    function isDark() {
        return root.dataset.theme === "dark";
    }

    function updateButton(button) {
        var dark = isDark();
        button.setAttribute("aria-pressed", dark ? "true" : "false");
        button.setAttribute("aria-label", dark ? "Switch to light mode" : "Switch to dark mode");
        button.setAttribute("title", dark ? "Switch to light mode" : "Switch to dark mode");
    }

    function persist(theme) {
        try {
            window.localStorage.setItem(KEY, theme);
        } catch (error) {}
    }

    function init() {
        var button = document.getElementById("themeToggle");
        if (!button) {
            return;
        }

        updateButton(button);

        button.addEventListener("click", function () {
            var nextDark = !isDark();

            if (nextDark) {
                root.dataset.theme = "dark";
            } else {
                delete root.dataset.theme;
            }

            persist(nextDark ? "dark" : "light");
            updateButton(button);
        });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
