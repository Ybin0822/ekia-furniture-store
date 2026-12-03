<!-- Register Modal -->
<div id="registerModal" class="modal hidden">
    <div class="modal-content">
        <span class="close-btn">&times;</span>
        <h2>Register</h2>

        <form id="registerForm" method="POST" action="/auth/register_process.php">
            <div class="floating-label">
                <input type="text" name="name" placeholder="">
                <label>Name</label>
            </div>
            <p class="error-text" id="nameError"></p>

            <div class="floating-label">
                <input type="email" name="email" placeholder="">
                <label>Email</label>
            </div>
            <p class="error-text" id="emailError"></p>

            <div class="floating-label">
                <input type="password" name="password" placeholder="">
                <label>Password</label>
            </div>
            <p class="error-text" id="passwordError"></p>

            <p class="error-text" id="registerError" style="text-align:center;"></p>

            <!-- Google reCAPTCHA v2 -->
            <div class="recaptcha-wrapper">
                <div class="g-recaptcha" data-sitekey="6LecnjIsAAAAAIqgpQFKqVZqPjc3jBNGPjLCTUdD" data-callback="onCaptchaSuccess"></div>
            </div>
            
            <p class="error-text" id="captchaError" style="text-align:center;"></p>

            <button type="submit">Register</button>
        </form>

        <p>Already have an account?
            <a href="#" id="openLoginFromRegister">Login here</a>
        </p>
    </div>
</div>