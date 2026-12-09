// Dark Mode Toggle
document.addEventListener('DOMContentLoaded', () => {
    const darkModeToggle = document.getElementById('darkModeToggle');
    if (darkModeToggle) {
        darkModeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
        });
        if (localStorage.getItem('darkMode') === 'true') {
            document.body.classList.add('dark-mode');
        }
    }

    // Profile Page: Step Navigation
    const steps = document.querySelectorAll('.step');
    const progressSteps = document.querySelectorAll('.progress-step');
    const progressLines = document.querySelectorAll('.progress-line');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const submitBtn = document.getElementById('submitBtn');
    const profileForm = document.getElementById('profileForm');
    const goToDashboardBtn = document.getElementById('goToDashboardBtn');
    let currentStep = 1;

    function updateProgress() {
        progressSteps.forEach((step, index) => {
            if (index < currentStep) {
                step.classList.add('active');
            } else {
                step.classList.remove('active');
            }
        });
        progressLines.forEach((line, index) => {
            if (index < currentStep - 1) {
                line.classList.add('active');
            } else {
                line.classList.remove('active');
            }
        });
    }

    function showStep(step) {
        steps.forEach((s, index) => {
            s.classList.toggle('active', index + 1 === step);
        });
        if (prevBtn) prevBtn.disabled = step === 1;
        if (nextBtn && submitBtn) {
            if (step === steps.length) {
                nextBtn.style.display = 'none';
                submitBtn.style.display = 'block';
            } else {
                nextBtn.style.display = 'block';
                submitBtn.style.display = 'none';
            }
        }
        updateProgress();
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            if (currentStep > 1) {
                currentStep--;
                showStep(currentStep);
            }
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            if (currentStep < steps.length) {
                currentStep++;
                showStep(currentStep);
            }
        });
    }

    // Trigger file input when label is clicked and auto-submit form
    const fileInput = document.getElementById('profile_photo');
    if (fileInput && profileForm) {
        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                profileForm.submit();
            }
        });
    }

    // Handle form submission with validation and loading state
    if (profileForm && submitBtn) {
        profileForm.addEventListener('submit', (e) => {
            // Validate required fields
            const fullName = document.getElementById('full_name').value.trim();
            const email = document.getElementById('email').value.trim();

            if (!fullName || !email) {
                e.preventDefault();
                alert('Please fill in all required fields (Full Name and Email).');
                return;
            }

            // Add loading state
            submitBtn.disabled = true;
            submitBtn.textContent = 'Submitting...';
        });
    }

    // Handle Go to Dashboard button
    if (goToDashboardBtn) {
        goToDashboardBtn.addEventListener('click', () => {
            window.location.href = 'dashboard.php';
        });
    }

    // Initial display
    if (steps.length > 0) {
        showStep(currentStep);
    }
});