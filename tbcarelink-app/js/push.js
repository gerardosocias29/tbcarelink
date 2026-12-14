(function () {
    async function initPushNotifications() {
        const authToken = localStorage.getItem("tbcarelink_token");
        const pushPlugin = window.Capacitor &&
            window.Capacitor.Plugins &&
            window.Capacitor.Plugins.PushNotifications;

        if (!authToken || !pushPlugin) {
            return;
        }

        try {
            let permStatus = await pushPlugin.checkPermissions();

            if (permStatus.receive === "prompt") {
                permStatus = await pushPlugin.requestPermissions();
            }

            if (permStatus.receive !== "granted") {
                return;
            }

            await pushPlugin.addListener("registration", async function (token) {
                if (!token || !token.value) {
                    return;
                }

                try {
                    await fetch(`${API_BASE}/save_fcm_token.php`, {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "Authorization": `Bearer ${authToken}`
                        },
                        body: JSON.stringify({
                            fcm_token: token.value
                        })
                    });
                } catch (err) {
                    console.error("Failed to save FCM token:", err);
                }
            });

            await pushPlugin.addListener("registrationError", function (err) {
                console.error("Push registration error:", err);
            });

            await pushPlugin.addListener("pushNotificationActionPerformed", function () {
                window.location.href = "notifications.html";
            });

            await pushPlugin.register();
        } catch (err) {
            console.error("Push initialization failed:", err);
        }
    }

    document.addEventListener("DOMContentLoaded", initPushNotifications);
})();
