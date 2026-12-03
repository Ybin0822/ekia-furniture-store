<?php
// Email validation
function validateEmail($email) {
    if (!$email) return "Email is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return "Invalid email format.";
    return null;
}

// Password validation
function validatePassword($password) {
    if (!$password) return "Password is required.";
    if (strlen($password) < 8) return "Password must be at least 8 characters.";
    if (!preg_match('/[A-Z]/', $password)) return "Password must include at least 1 uppercase letter.";
    if (!preg_match('/[a-z]/', $password)) return "Password must include at least 1 lowercase letter.";
    if (!preg_match('/\d/', $password)) return "Password must include at least 1 number.";
    if (!preg_match('/[\W_]/', $password)) return "Password must include at least 1 special character.";
    return null;
}

// Name validation
function validateName($name) {
    if (!$name) return "Name is required.";
    if (strlen($name) < 3) return "Name must be at least 3 characters.";
    if (strlen($name) > 50) return "Name must be less than 50 characters.";
    return null;
}
