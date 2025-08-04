CREATE DATABASE IF NOT EXISTS dashboard_system;
USE dashboard_system;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    notification_prefs ENUM('all', 'important', 'none') DEFAULT 'all',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Services table
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Applications table
CREATE TABLE applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    application_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (service_id) REFERENCES services(id)
);

-- FAQ table
CREATE TABLE faqs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question VARCHAR(255) NOT NULL,
    answer TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample services
INSERT INTO services (title, description, image_url) VALUES
('Web Development', 'Custom website development tailored to your business needs with modern technologies.', 'https://images.unsplash.com/photo-1551434678-e076c223a692?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60'),
('Mobile App Development', 'Build cross-platform mobile applications for iOS and Android devices.', 'https://images.unsplash.com/photo-1547658719-da2b51169166?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60'),
('Digital Marketing', 'Boost your online presence with our comprehensive digital marketing strategies.', 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60');

-- Insert sample FAQs
INSERT INTO faqs (question, answer) VALUES
('How do I apply for a service?', 'Simply click the "Apply Now" button on any service card in the Dashboard. You''ll receive a confirmation and our team will contact you shortly.'),
('How can I check my application status?', 'All your applications and their statuses are listed in the History section. You can view, cancel, or reapply from there.'),
('How do I update my account information?', 'Go to the Settings page where you can update your email, password, and notification preferences.');