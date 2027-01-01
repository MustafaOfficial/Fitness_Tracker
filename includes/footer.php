    </main>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section footer-intro"> <!-- Let the brand and social icons span both columns on phones. -->
                    <h3>
                        <i class="fas fa-dumbbell"></i>
                        <?php echo APP_NAME; ?>
                    </h3>
                    <p>Your personal fitness journey starts here. Track your progress, achieve your goals.</p>
                    <div class="social-links">
                        <a href="#" title="Facebook"><i class="fab fa-facebook"></i></a>
                        <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" title="YouTube"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="<?php echo APP_URL; ?>">Home</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/about.php">About Us</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/tips.php">Fitness Tips</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/routines.php">Workout Routines</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="<?php echo APP_URL; ?>/public/contact.php">Contact Us</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/faq.php">FAQ</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/privacy.php">Privacy Policy</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/terms.php">Terms of Service</a></li>
                    </ul>
                </div>
                
                <div class="footer-section footer-contact"> <!-- Reserve a full phone row for the email and address. -->
                    <h4>Contact Info</h4>
                    <ul class="contact-info">
                        <li>
                            <i class="fas fa-envelope"></i>
                            info@fitnesstracker.com
                        </li>
                        <li>
                            <i class="fas fa-phone"></i>
                            +92 300 1234567
                        </li>
                        <li>
                            <i class="fas fa-map-marker-alt"></i>
                            Peshawar, Pakistan
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</p>
                <p>Version <?php echo APP_VERSION; ?> | Group ID: F25PROJECT7E8A5</p>
            </div>
        </div>
    </footer>
    
    <!-- JavaScript -->
    <script src="<?php echo APP_URL; ?>/assets/js/main.js"></script>
    
    <!-- Custom page JavaScript -->
    <?php if (isset($customJS)): ?>
        <script src="<?php echo APP_URL . $customJS; ?>"></script>
    <?php endif; ?>
    
    <script>
        // Alert close functionality
        document.addEventListener('DOMContentLoaded', function() {
            const alertClose = document.querySelectorAll('.alert-close');
            alertClose.forEach(function(closeBtn) {
                closeBtn.addEventListener('click', function() {
                    this.parentElement.parentElement.style.display = 'none';
                });
            });
            
            // Auto-hide alerts after 5 seconds
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    alert.style.display = 'none';
                });
            }, 5000);
        });
    </script>
</body>
</html>
