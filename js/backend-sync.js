(function () {
    "use strict";

    const API = "api/";
    const COLLECTION_KEYS = new Set([
        "crmCustomers", "crmDirectory", "crmMemberProgress", "crmPipelineLeads",
        "crmStaffTickets", "crmInquiries", "crmCoaches", "crmCoachAssignments",
        "crmCoachSessions", "crmStaffDirectory", "crmCampaigns", "crmActivities"
    ]);
    const snapshots = Object.create(null);
    let ready = false;

    function recordId(record) {
        if (!record || typeof record !== "object") return "";
        const id = record.id !== undefined ? record.id : record.recordId;
        return id === undefined || id === null || id === "" ? "" : String(id);
    }

    function snapshotOf(raw) {
        let list;
        try { list = JSON.parse(raw); } catch (_) { return Object.create(null); }
        if (!Array.isArray(list)) return Object.create(null);
        const map = Object.create(null);
        list.forEach(record => {
            const id = recordId(record);
            if (id) map[id] = JSON.stringify(record);
        });
        return map;
    }

    window.crmBackend = {
        api: API,
        ready: false,
        async request(action, key, record, id) {
            const response = await fetch(API + "records.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ action, key, record, id })
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || "Backend request failed");
            return result;
        },
        saveRecord(key, record, id) {
            return this.request(id ? "update" : "create", key, record, id);
        },
        deleteRecord(key, id) {
            return this.request("delete", key, null, id);
        }
    };

    window.crmReady = function (callback) {
        if (typeof callback !== "function") return;
        if (ready) callback();
        else document.addEventListener("crm:ready", callback, { once: true });
    };

    window.crmSetItem = function (key, value) {
        const collectionKey = String(key);
        const raw = String(value);
        localStorage.setItem(collectionKey, raw);
        if (!COLLECTION_KEYS.has(collectionKey)) return;

        const previous = snapshots[collectionKey] || Object.create(null);
        const next = snapshotOf(raw);
        snapshots[collectionKey] = next;
        if (!ready) return;

        Object.keys(next).forEach(id => {
            let record;
            try { record = JSON.parse(next[id]); } catch (_) { return; }
            if (previous[id] === next[id]) return;
            const isNew = !Object.prototype.hasOwnProperty.call(previous, id);
            window.crmBackend.request(isNew ? "create" : "update", collectionKey, record, isNew ? undefined : id)
                .catch(error => console.error("CRM record save failed:", error.message));
        });
        Object.keys(previous).forEach(id => {
            if (Object.prototype.hasOwnProperty.call(next, id)) return;
            window.crmBackend.deleteRecord(collectionKey, id)
                .catch(error => console.error("CRM record delete failed:", error.message));
        });
    };

    async function initialize() {
        if (location.protocol === "file:") {
            console.warn("Open this CRM through http://localhost in XAMPP to enable MySQL.");
        } else {
            try {
                const response = await fetch(API + "bootstrap.php", { cache: "no-store" });
                if (response.ok) {
                    const result = await response.json();
                    if (result.success && result.data) {
                        Object.keys(result.data).forEach(key => {
                            const value = result.data[key];
                            const raw = COLLECTION_KEYS.has(key) ? JSON.stringify(value) : String(value);
                            localStorage.setItem(key, raw);
                            if (COLLECTION_KEYS.has(key)) snapshots[key] = snapshotOf(raw);
                        });
                    } else {
                        console.error("CRM backend could not load database records. Check XAMPP and database.sql.");
                    }
                } else {
                    console.error("CRM backend could not load database records. Check XAMPP and database.sql.");
                }
            } catch (error) {
                console.error("CRM backend connection failed:", error.message);
            }
        }

        ready = true;
        window.crmBackend.ready = true;
        document.dispatchEvent(new CustomEvent("crm:ready"));
    }

    initialize();
})();
