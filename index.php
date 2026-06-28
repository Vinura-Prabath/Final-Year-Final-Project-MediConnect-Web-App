<?php
include 'dbConnection.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediConnect - Doctor Channeling System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navigation.php'; ?>

    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="hero-content">
            <h1>Welcome to MediConnect</h1>
            <p>Your trusted platform for doctor consultations and medical appointments</p>
            <a href="find-doctors.php" class="btn btn-primary btn-large">Find a Doctor</a>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="services">
        <div class="container">
            <h2>Our Services</h2>
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">🏥</div>
                    <h3>Online Consultation</h3>
                    <p>Consult with experienced doctors from the comfort of your home</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">📅</div>
                    <h3>Easy Appointment Booking</h3>
                    <p>Book appointments with your preferred doctors in just a few clicks</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">👨‍⚕️</div>
                    <h3>Specialist Doctors</h3>
                    <p>Access to highly qualified specialists across various medical fields</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">🔒</div>
                    <h3>Secure & Private</h3>
                    <p>Your medical information is completely secure and confidential</p>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
<section id="about" class="about">
    <div class="container">
        <h2>About MediConnect</h2>
        <p>
            MediConnect is a leading doctor channeling platform that connects patients with qualified healthcare professionals.
            We are committed to providing accessible, affordable, and high-quality medical services to everyone.
        </p>

        <!-- Video Section -->
        <div class="about-video">
            <video controls poster="images/medi-video-thumb.jpg">
                <source src="videos/video1.mp4" type="video/mp4">
                Your browser does not support the video tag.
            </video>
        </div>
    </div>
</section>

<!-- CSS Styling -->
<style>
    .about {
        padding: 80px 20px;
        background: #f9fafc;
        text-align: center;
    }

    .about h2 {
        font-size: 32px;
        color: #333;
        margin-bottom: 15px;
    }

    .about p {
        font-size: 18px;
        color: #555;
        max-width: 700px;
        margin: 0 auto 30px;
        line-height: 1.6;
    }

    .about-video {
        display: flex;
        justify-content: center;
    }

    .about-video video {
        width: 100%;
        max-width: 800px;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.2);
    }
</style>


    <!-- Contact Section -->
    <section id="contact" class="contact">
        <div class="container">
            <h2>Contact Us</h2>
            <div class="contact-info">
                <div class="contact-item">
                    <h3>📞 Phone</h3>
                    <p>+94 11 234 5678</p>
                </div>
                <div class="contact-item">
                    <h3>📧 Email</h3>
                    <p>info@mediconnect.lk</p>
                </div>
                <div class="contact-item">
                    <h3>📍 Address</h3>
                    <p>123 Medical Street, Colombo, Sri Lanka</p>
                </div>
            </div>
        </div>
    </section>
    <!-- Contact Send Mail -->

   <html lang="en">
   <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Form</title>
    <link rel="stylesheet" href="style.css">
   </head>
   <body>
    <div class="contact-container">
        <form action="https://api.web3forms.com/submit" method="POST" class="contact-left">
            <div class="contact-left-title">
                <h2>Contact Our Administraters </h2>
                <hr>
            </div>
            <input type="hidden" name="access_key" value="be8483a0-380d-417b-b312-000dabd10474">
            <input type="text" name="name" placeholder="Your Name" class="contact-inputs" required>
            <input type="email" name="email" placeholder="Your Email" class="contact-inputs" required>
            <textarea name="message" placeholder="Your Message" class="contact-inputs" required></textarea>
            <button type="submit">Submit</button>

        </form>
        <div class="contact-right">
    <img src="images/image1.jpeg" alt="">
</div>

<style>
.contact-right img {
    width: 100%;
    max-width: 500px; /* optional — to control size */
    border-radius: 12px; /* 👈 makes corners round */
    box-shadow: 0 4px 10px rgba(0,0,0,0.15); /* optional: adds a soft shadow */
    transition: transform 0.3s ease;
}

.contact-right img:hover {
    transform: scale(1.03); /* slight zoom on hover */
}
</style>


    </div>
    
   </body>
   </html>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 MediConnect. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
