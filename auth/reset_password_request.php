<div id="resetPasswordModal" class="modal hidden">
    <div class="modal-content">
        <span class="close-btn">&times;</span>
        <h2>Reset Password</h2>

        <form id="resetPasswordForm" novalidate>
            <div class="floating-label">
                <input type="email" name="email" placeholder="">
                <label>Email</label>
            </div>
            <p class="error-text" id="emailResetError"></p>

            <button type="submit" id="sendResetBtn">Send Reset Link</button>
        </form>

        <p class="modal-link">
            Remember your password?
            <a href="#" id="backToLogin">Login</a>
        </p>
    </div>
</div>