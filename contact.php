<?php
require_once 'config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($message)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO contacts (name, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $subject, $message]);
        $success = 'Your message has been sent successfully! We will get back to you soon.';
    }
}
?>
<?php require_once 'includes/header.php'; ?>

<section class="section">
    <div class="container">
        <h2 class="section-title">Contact Us</h2>
        <p class="section-subtitle">We'd love to hear from you</p>

        <div class="contact-grid">
            <div>
                <div class="contact-info-card">
                    <h3>&#128205; Our Location</h3>
                    <p>Nairobi, Kenya</p>
                </div>
                <div class="contact-info-card">
                    <h3>&#128231; Email Us</h3>
                    <p>info@eshop.com</p>
                    <p>support@eshop.com</p>
                </div>
                <div class="contact-info-card">
                    <h3>&#128222; Call Us</h3>
                    <p>+254 700 000 000</p>
                    <p>Mon - Fri: 8am - 6pm</p>
                </div>
                <div class="contact-info-card">
                    <h3>&#127760; Follow Us</h3>
                    <p>Facebook | Twitter | Instagram</p>
                </div>
            </div>

            <div style="background:#fff; padding:30px; border-radius:12px; box-shadow:0 3px 15px rgba(0,0,0,0.08);">
                <h3 style="margin-bottom:20px;">Send a Message</h3>

                <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
                <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="name">Your Name *</label>
                        <input type="text" id="name" name="name" placeholder="Enter your name" required value="<?= htmlspecialchars($name ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">Your Email *</label>
                        <input type="email" id="email" name="email" placeholder="Enter your email" required value="<?= htmlspecialchars($email ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" id="subject" name="subject" placeholder="What is this about?" value="<?= htmlspecialchars($subject ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" placeholder="Write your message here..." required><?= htmlspecialchars($message ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Send Message</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
