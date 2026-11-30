(function () {
    "use strict";

    const API = "api/";
    const COLLECTION_KEYS = new Set([
        "crmCustomers", "crmDirectory", "crmMemberProgress", "crmPipelineLeads",
        "crmStaffTickets", "crmInquiries", "crmCoaches", "crmCoachAssignments",
        "crmCoachSessions", "crmStaffDirectory", "crmCampaigns", "crmActivities"
    ]);
    const nativeSetItem = Storage.prototype.setItem;
    const nativeRemoveItem = Storage.prototype.removeItem;
    let ready = false;
    let writeQueue = Promise.resolve();
    let syncDisabled = false;

    function sendValue(key, rawValue) {
        if (syncDisabled || !key.startsWith("crm")) return;
        let value = rawValue;
        if (COLLECTION_KEYS.has(key)) {
            try { value = JSON.parse(rawValue); }
            catch (_) { console.error("CRM backend: invalid JSON in", key); return; }
        }
        writeQueue = writeQueue.then(() => fetch(API + "save.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ key, value })
        })).then(async response => {
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || "Save failed");
        }).catch(error => {
            console.error("CRM backend save failed:", error.message);
            window.crmBackendLastError = error.message;
        });
    }

    Storage.prototype.setItem = function (key, value) {
        nativeSetItem.call(this, key, value);
        if (this === window.localStorage && ready) sendValue(String(key), String(value));
    };
    Storage.prototype.removeItem = function (key) {
        nativeRemoveItem.call(this, key);
        if (this === window.localStorage && ready && String(key).startsWith("crm")) {
            sendValue(String(key), COLLECTION_KEYS.has(String(key)) ? "[]" : "");
        }
    };

    function initialize() {
        if (location.protocol === "file:") {
            console.warn("Open this CRM through http://localhost in XAMPP to enable MySQL.");
            ready = true;
            return;
        }
        try {
            const request = new XMLHttpRequest();
            request.open("GET", API + "bootstrap.php", false);
            request.send(null);
            if (request.status >= 200 && request.status < 300) {
                const response = JSON.parse(request.responseText);
                if (response.success && response.data) {
                    syncDisabled = true;
                    Object.keys(response.data).forEach(key => {
                        const value = response.data[key];
                        nativeSetItem.call(localStorage, key,
                            COLLECTION_KEYS.has(key) ? JSON.stringify(value) : String(value));
                    });
                    syncDisabled = false;
                }
            } else {
                console.error("CRM backend could not load database records. Check XAMPP and database.sql.");
            }
        } catch (error) {
            syncDisabled = false;
            console.error("CRM backend connection failed:", error.message);
        }
        ready = true;

        // One-time migration: existing browser data is uploaded when the database is empty.
        for (let i = 0; i < localStorage.length; i++) {
            const key = localStorage.key(i);
            if (key && key.startsWith("crm") && localStorage.getItem(key) !== null) {
                sendValue(key, localStorage.getItem(key));
            }
        }
    }

    initialize();
    window.crmBackend = {
        api: API,
        ready: true,
        async request(action, key, record, id) {
            const response = await fetch(API + "records.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ action, key, record, id })
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || "Backend request failed");
            return result;
        }
    };
})();
