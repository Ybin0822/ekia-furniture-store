<!-- Login Modal -->
<div id="loginModal" class="modal hidden">
    <div class="modal-content">
        <span class="close-btn">&times;</span>
        <h2>Login</h2>

        <form id="loginForm" method="POST" action="/auth/login_process.php">
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">

            <div class="floating-label">
                <input type="email" id="modal_email" name="email" placeholder=" ">
                <label for="modal_email">Email</label>
            </div>
            <p class="error-text" id="emailLoginError"></p>

            <div class="floating-label">
                <input type="password" id="modal_password" name="password" placeholder=" ">
                <label for="modal_password">Password</label>
            </div>
            <p class="error-text" id="passwordLoginError"></p>

            <!-- Remember Me & Forgot Password Link -->
            <div class="login-options">
                <label class="remember-me">
                    <input type="checkbox" name="remember_me">
                    <span>Remember Me</span>
                </label>

                <a href="#" id="forgotPassword" class="forgotPassword">Forgot password?</a>
            </div>

            <p class="error-text" id="loginError" style="text-align:center;"></p>

            <button type="submit">Login</button>
        </form>
        <p>Don't have an account? <a href="#" class="register-btn" id="openRegisterFromLogin">Register here</a></p>
    </div>
</div>