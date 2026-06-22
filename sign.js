const form = document.getElementById("signupForm");
const msg = document.getElementById("message");

form.addEventListener("submit", function(e) {
    e.preventDefault();

    const birthday = document.getElementById("birthday").value;
    const password = document.getElementById("password").value;
    const repassword = document.getElementById("repassword").value;
    const payment = document.getElementById("payment").value;
    const paymentNumber = document.getElementById("paymentNumber").value.trim();

    const birthDate = new Date(birthday);
    const today = new Date();
    const age = today.getFullYear() - birthDate.getFullYear();

    if (age < 18 || (age === 18 && today < new Date(birthDate.setFullYear(birthDate.getFullYear() + 18)))) {
        msg.style.color = "red";
        msg.textContent = "You must be at least 18 years old.";
        return;
    }

    if (password !== repassword) {
        msg.style.color = "red";
        msg.textContent = "Passwords do not match.";
        return;
    }

    if (password.length < 8) {
        msg.style.color = "red";
        msg.textContent = "Password must be at least 8 characters.";
        return;
    }

    let validPayment = false;

    if (payment === "Visa") {
        validPayment = /^4\d{12}(\d{3})?$/.test(paymentNumber);
        if (!validPayment) {
            msg.style.color = "red";
            msg.textContent = "Invalid Visa card number.";
            return;
        }
    }

    else if (payment === "MasterCard") {
        validPayment = /^(5[1-5]\d{14}|2(2[2-9]\d{12}|[3-6]\d{13}|7([01]\d{12}|20\d{12})))$/.test(paymentNumber);
        if (!validPayment) {
            msg.style.color = "red";
            msg.textContent = "Invalid MasterCard number.";
            return;
        }
    }

    else if (payment === "Credit Card") {
        validPayment = /^\d{16}$/.test(paymentNumber);
        if (!validPayment) {
            msg.style.color = "red";
            msg.textContent = "Invalid credit card number. Must be 16 digits.";
            return;
        }
    }

    else if (payment === "Wish Money") {
        validPayment = /^\d{10}$/.test(paymentNumber);
        if (!validPayment) {
            msg.style.color = "red";
            msg.textContent = "Wish Money ID must be exactly 10 digits.";
            return;
        }
    }

    msg.style.color = "#00ff99";
    msg.textContent = "Account created successfully!";
});
