const loginForm = document.getElementById("loginForm");

loginForm.addEventListener("submit", async function (event) {

    event.preventDefault();

    const username = document
        .getElementById("username")
        .value
        .trim();

    const password = document
        .getElementById("password")
        .value
        .trim();

    const message = document.getElementById("message");

    message.textContent = "Connecting...";
    message.style.color = "#6c757d";

    try {

       const response = await fetch(
    `${API_BASE}/login.php`,
    {
        method: "POST",

        headers: {
            "Content-Type": "application/json"
        },

        body: JSON.stringify({
            username: username,
            password: password
        })
    }
);

        /* Get raw response first */
        const rawText = await response.text();

        console.log("SERVER RESPONSE:");
        console.log(rawText);

        if (!response.ok) {

            message.textContent =
                "Server Error: HTTP " + response.status;

            message.style.color = "red";

            return;
        }

        let data;

        try {

            data = JSON.parse(rawText);

        } catch (jsonError) {

            message.textContent =
                "PHP returned an invalid response. Check Console.";

            message.style.color = "red";

            console.error(
                "Invalid JSON from PHP:",
                rawText
            );

            return;
        }

      if (data.success) {

    localStorage.setItem(
        "tbcarelink_user",
        JSON.stringify(data.user)
    );

    localStorage.setItem(
        "tbcarelink_token",
        data.token
    );


            window.location.href =
                "dashboard.html";

        } else {

            message.textContent = data.message;

            message.style.color = "red";
        }

    } catch (error) {

        console.error("LOGIN ERROR:", error);

        message.textContent =
            "Connection Error: " + error.message;

        message.style.color = "red";
    }

});