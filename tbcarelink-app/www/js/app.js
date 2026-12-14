
const loginForm = document.getElementById("loginForm");

if (loginForm) {
    try {
        const savedToken = localStorage.getItem("tbcarelink_token");
        const savedUser = JSON.parse(localStorage.getItem("tbcarelink_user") || "null");
        if (savedToken && savedUser && savedUser.patient_id) {
            window.location.replace("dashboard.html");
        }
    } catch (e) {
        localStorage.removeItem("tbcarelink_user");
        localStorage.removeItem("tbcarelink_token");
    }

    loginForm.addEventListener("submit", async function (event) {

        event.preventDefault();

        const username =
            document.getElementById("username").value.trim();

        const password =
            document.getElementById("password").value;

        const message =
            document.getElementById("message");

        message.textContent = "Connecting...";
        message.style.color = "#6c757d";

        try {

            console.log(
                "Connecting to:",
                API_BASE + "/login.php"
            );

            // Send login details to PHP API
            const response = await fetch(
                API_BASE + "/login.php",
                {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({
                        username: username,
                        password: password
                    })
                }
            );

            // Read server response
            const rawText = await response.text();

            if (!response.ok) {

                let errorMessage =
                    "Server Error: HTTP " + response.status;

                try {
                    const errorData = JSON.parse(rawText);
                    errorMessage =
                        errorData.message || errorMessage;
                } catch (e) {
                    // Keep HTTP error message
                }

                message.textContent = errorMessage;
                message.style.color = "red";

                return;
            }

            const data = JSON.parse(rawText);

            // Successful login
            if (data.success) {

                if (!data.token) {
                    throw new Error(
                        "Login response is missing an authentication token."
                    );
                }

                // Save patient information
                localStorage.setItem(
                    "tbcarelink_user",
                    JSON.stringify(data.user)
                );

                // Save authentication token
                localStorage.setItem(
                    "tbcarelink_token",
                    data.token
                );

                message.textContent =
                    "Login successful!";

                message.style.color = "green";

                // Redirect to patient dashboard
                window.location.href =
                    "dashboard.html";

            } else {

                message.textContent =
                    data.message || "Invalid username or password.";

                message.style.color = "red";
            }

        } catch (error) {

            console.error(
                "LOGIN ERROR:",
                error
            );

            message.textContent =
                "Connection Error: " + error.message;

            message.style.color = "red";
        }

    });

}
