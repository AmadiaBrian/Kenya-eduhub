<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';
require_once 'includes/helpers.php';

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard");
    exit();
}

// Get system statistics for homepage
try {
    if (!isset($pdo)) {
        throw new Exception("Database connection not established");
    }
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
    $total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total_users'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total_resources FROM resources");
    $total_resources = $stmt->fetch(PDO::FETCH_ASSOC)['total_resources'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total_downloads FROM downloads");
    $total_downloads = $stmt->fetch(PDO::FETCH_ASSOC)['total_downloads'];
} catch (Exception $e) {
    // Fallback values when database is not available
    $total_users = '500+';
    $total_resources = '1000+';
    $total_downloads = '5000+';
    
    // Log the error for debugging
    error_log("Stats query failed: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="theme-color" content="#FF6B35">
   <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Kenya EduHub - Free Educational Resources, Past Papers & Study Materials | Download KCSE, KCPE Notes</title>
    <meta name="description" content="Kenya EduHub offers FREE educational resources, past papers, study notes, and learning materials for Kenyan students. Download KCSE, KCPE past papers, revision materials, and educational resources for all levels.">
    <meta name="keywords" content="free educational resources Kenya, KCSE past papers, KCPE past papers, free study materials Kenya, download past papers, educational notes, Kenya education, learning resources, free textbooks, revision materials, exam papers, Kenyan curriculum, study guides, educational downloads, teaching resources, free learning materials">
    <meta name="author" content="Kenya EduHub">
    <meta name="robots" content="index, follow">
    <meta name="googlebot" content="index, follow">
    <meta name="language" content="English">
    <meta name="geo.region" content="KE">
    <meta name="geo.placename" content="Kenya">
    <meta name="geo.position" content="-1.286389; 36.817223">
    <meta name="ICBM" content="-1.286389, 36.817223">
    <meta name="category" content="Education">
    <meta name="distribution" content="global">
    <meta name="rating" content="general">
    <meta name="revisit-after" content="7 days">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="https://kenyaeduhub.kesug.com/assets/favicon.ico" />
    <link rel="apple-touch-icon" href="https://kenyaeduhub.kesug.com/assets/favicon.ico">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://kenyaeduhub.kesug.com/">
    <meta property="og:title" content="Kenya EduHub - Free Educational Resources, Past Papers & Study Materials">
    <meta property="og:description" content="Download FREE KCSE, KCPE past papers, study notes, and educational resources in Kenya. Access thousands of learning materials for students and teachers.">
    <meta property="og:image" content="https://kenyaeduhub.kesug.com/assets/favicon.ico">
    <meta property="og:site_name" content="Kenya EduHub">
    <meta property="og:locale" content="en_KE">
    <meta property="og:locale:alternate" content="sw_KE">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="https://kenyaeduhub.kesug.com/">
    <meta name="twitter:title" content="Kenya EduHub - Free Educational Resources & Past Papers">
    <meta name="twitter:description" content="Download FREE educational resources, past papers, and study materials for Kenyan students. KCSE, KCPE, revision materials available.">
    <meta name="twitter:image" content="https://kenyaeduhub.kesug.com/assets/favicon.ico">
    <meta name="twitter:site" content="@KenyaEduHub">
    <meta name="twitter:creator" content="@KenyaEduHub">

    <!-- Canonical URL -->
    <link rel="canonical" href="https://kenyaeduhub.kesug.com/">

    <!-- Preconnect to external resources -->
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">
    
    <!-- Structured Data for Educational Organization -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "EducationalOrganization",
        "name": "Kenya EduHub",
        "url": "https://kenyaeduhub.kesug.com/",
        "logo": "https://kenyaeduhub.kesug.com/assets/favicon.ico",
        "description": "Kenya's premier platform for free educational resources, past papers, and study materials",
        "address": {
            "@type": "PostalAddress",
            "addressCountry": "Kenya",
            "addressLocality": "Nairobi"
        },
        "contactPoint": {
            "@type": "ContactPoint",
            "telephone": "+254 717 016 902",
            "contactType": "customer service",
            "availableLanguage": ["English", "Swahili"]
        },
        "sameAs": [
            "https://twitter.com/KenyaEduHub",
            "https://facebook.com/KenyaEduHub",
            "https://instagram.com/KenyaEduHub"
        ],
        "offers": [
            {
                "@type": "Offer",
                "description": "Free educational resources and study materials",
                "price": "0",
                "priceCurrency": "KES"
            }
        ],
        "knowsAbout": [
            "KCSE Past Papers",
            "KCPE Past Papers",
            "Revision Materials",
            "Study Notes",
            "Assignments",
            "CBC Curriculum",
            "Marking Schemes",
            "Exam Papers",
            "Educational Resources",
            "Free Learning Materials",
            "Study Guides",
            "Homework Help",
            "Kenyan Curriculum",
            "Student Revision",
            "Teacher Resources"
        ]
    }
    </script>

    <!-- FAQ Schema for Featured Snippets -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "FAQPage",
        "mainEntity": [
            {
                "@type": "Question",
                "name": "How do I download KCSE past papers?",
                "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "You can download KCSE past papers from Kenya EduHub for FREE. Simply visit our homepage, navigate to Resources, select KCSE Past Papers, choose your subject and year, and click download. All papers include marking schemes."
                }
            },
            {
                "@type": "Question",
                "name": "Where can I get free revision materials in Kenya?",
                "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "Kenya EduHub offers FREE revision materials including KCSE KCPE past papers, study notes, assignments, and CBC curriculum resources. All materials are downloadable with marking schemes. Visit our Resources section to access materials by subject and grade."
                }
            },
            {
                "@type": "Question",
                "name": "Are the study notes and assignments free?",
                "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "Yes, all study notes, assignments, revision materials, and past papers on Kenya EduHub are completely FREE. No registration required for downloading. We provide high-quality educational resources for Kenyan students at no cost."
                }
            },
            {
                "@type": "Question",
                "name": "What revision materials are available for KCSE?",
                "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "Kenya EduHub provides comprehensive KCSE revision materials including past papers from 2000 to present, marking schemes, study notes for all subjects, revision kits, mock papers, prediction papers, and topic-specific revision materials for Form 1-4 students."
                }
            },
            {
                "@type": "Question",
                "name": "How to access CBC revision materials?",
                "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "Access CBC revision materials on Kenya EduHub by visiting our Resources section. We provide CBC materials for Grade 1-8, Junior Secondary, and Senior Secondary including lesson plans, schemes of work, assessment tools, revision notes, and learning activities."
                }
            }
        ]
    }
    </script>

    <!-- WebSite Schema -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "WebSite",
        "name": "Kenya EduHub",
        "url": "https://kenyaeduhub.kesug.com/",
        "description": "Download free educational resources, KCSE past papers, KCPE past papers, study notes, and learning materials in Kenya",
        "potentialAction": {
            "@type": "SearchAction",
            "target": "https://kenyaeduhub.kesug.com/search?q={search_term_string}",
            "query-input": "required name=search_term_string"
        }
    }
    </script>

    <!-- Breadcrumb Schema -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "BreadcrumbList",
        "itemListElement": [
            {
                "@type": "ListItem",
                "position": 1,
                "name": "Home",
                "item": "https://kenyaeduhub.kesug.com/"
            }
        ]
    }
    </script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            /* Google Console Color Palette */
            --google-blue: #1a73e8;
            --google-blue-dark: #174ea6;
            --google-blue-light: #e8f0fe;
            --google-green: #137333;
            --google-green-light: #e6f4ea;
            --google-red: #c5221f;
            --google-red-light: #fce8e6;
            --google-yellow: #f29900;
            --google-yellow-light: #fef7e0;
            --google-gray: #5f6368;
            --google-gray-light: #f1f3f4;
            --google-gray-dark: #3c4043;
            
            /* Kenya EduHub Brand Colors */
            --primary-orange: #FF6B35;
            --primary-green: #008000;
            --primary-gold: #ffc107;
            
            /* Backgrounds and Text */
            --bg-color: #F0F4F9;
            --card-bg: #F0F4F9;
            --text-color: #202124;
            --text-secondary: #5f6368;
            --border-color: #dadce0;
            --divider-color: #e8eaed;
            
            /* Shadows */
            --shadow-sm: 0 1px 2px 0 rgba(60,64,67,0.3), 0 1px 3px 1px rgba(60,64,67,0.15);
            --shadow-md: 0 1px 3px 0 rgba(60,64,67,0.3), 0 4px 8px 3px rgba(60,64,67,0.15);
            --shadow-lg: 0 2px 6px 2px rgba(60,64,67,0.15), 0 8px 24px 4px rgba(60,64,67,0.15);
            
            /* Typography */
            --font-heading: 'Google Sans', 'Roboto', 'Segoe UI', Arial, sans-serif;
            --font-body: 'Google Sans', 'Roboto', 'Segoe UI', Arial, sans-serif;
        }

        /* Dark Mode */
        .dark-mode {
            --bg-color: #1a1a1a;
            --card-bg: #1a1a1a;
            --text-color: #e8eaed;
            --text-secondary: #9aa0a6;
            --border-color: #2a2a2a;
            --divider-color: #3a3a3a;
        }

        .light-mode {
            --bg-color: #F0F4F9;
            --card-bg: #F0F4F9;
            --text-color: #202124;
            --text-secondary: #5f6368;
            --border-color: #dadce0;
            --divider-color: #e8eaed;
        }

        .dark-mode nav {
            background: #1a1a1a;
            border-bottom: 1px solid #2a2a2a;
        }

        .dark-mode .hero {
            background: #0d0d0d;
        }

        .dark-mode .hero-overlay {
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.85) 0%, rgba(255, 107, 53, 0.3) 50%, rgba(0, 128, 0, 0.3) 100%);
        }

        .dark-mode .hero-overlay::before {
            background: radial-gradient(circle at 30% 50%, rgba(255, 107, 53, 0.2) 0%, transparent 50%);
        }

        .dark-mode .hero-stats {
            background: rgba(30, 30, 30, 0.6);
            border-color: rgba(255, 255, 255, 0.1);
        }

        .dark-mode .hero-stat-number {
            color: #ffffff;
        }

        .dark-mode .hero-stat-label {
            color: rgba(255, 255, 255, 0.8);
        }

        .dark-mode .features {
            background: #1a1a1a;
        }

        .dark-mode .feature-card {
            background: #2a2a2a;
            border-color: #3a3a3a;
        }

        .dark-mode .stats {
            background: #1a1a1a;
            border-top-color: #2a2a2a;
        }

        .dark-mode .stat-item {
            background: #2a2a2a;
            border-color: #3a3a3a;
        }

        .dark-mode .stat-item:hover {
            border-color: #FF6B35;
        }

        .dark-mode footer {
            background: #1a1a1a;
            border-top-color: #2a2a2a;
        }

        .dark-mode .nav-btn {
            color: var(--text-color);
        }

        .dark-mode .nav-btn i {
            color: var(--primary-orange);
        }

        .dark-mode .nav-btn:hover {
            color: var(--primary-orange);
        }

        .dark-mode .cta-btn.secondary {
            background: transparent;
            color: var(--text-color);
            border-color: #3a3a3a;
        }

        .dark-mode .cta-btn.secondary:hover {
            background: #2a2a2a;
            border-color: var(--primary-orange);
        }

        .dark-mode .nav-buttons {
            background: #1a1a1a;
        }

        .dark-mode .nav-buttons .nav-btn {
            color: var(--text-color);
        }

        .dark-mode .nav-buttons .nav-btn i {
            color: var(--primary-orange);
        }

        .dark-mode .nav-buttons .nav-btn:hover {
            background: #3a3a3a;
            color: var(--primary-orange);
        }

        .dark-mode .nav-buttons .nav-btn.primary {
            background: var(--primary-orange);
            color: white;
        }

        .dark-mode .nav-buttons .nav-btn.primary:hover {
            background: #e55a2b;
            color: white;
        }

        .dark-mode .nav-buttons .nav-btn.primary i {
            color: white;
        }

        .dark-mode .hero-stats {
            background: #2a2a2a;
            border-color: #3a3a3a;
        }

        .dark-mode .stat-item h3 {
            color: var(--text-color);
        }

        .dark-mode .stat-item p {
            color: var(--text-secondary);
        }

        .dark-mode .footer-contact-item {
            color: var(--text-secondary);
        }

        .dark-mode .footer-contact-item:hover {
            color: var(--primary-orange);
        }

        .dark-mode .footer-links a {
            color: var(--text-secondary);
        }

        .dark-mode .footer-links a:hover {
            color: var(--primary-orange);
        }

        .dark-mode .footer-social a {
            background: #2a2a2a;
            border-color: #3a3a3a;
            color: var(--text-secondary);
        }

        .dark-mode .footer-social a:hover {
            background: var(--primary-orange);
            color: white;
            border-color: var(--primary-orange);
        }

        .dark-mode .footer-bottom {
            border-top-color: #2a2a2a;
        }

        .dark-mode .footer-bottom-links a {
            color: var(--text-secondary);
        }

        .dark-mode .footer-bottom-links a:hover {
            color: var(--primary-orange);
        }

        body {
            font-family: var(--font-body);
            line-height: 1.6;
            color: var(--text-color);
            background: var(--bg-color);
            overflow-x: hidden;
            margin: 0;
            padding: 0;
            transition: background 0.3s ease, color 0.3s ease;
        }

        /* Main Navigation */
        nav {
            background: var(--bg-color);
            box-shadow: 0 1px 1px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: background 0.3s ease;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 64px;
        }

        /* Dark Mode Toggle Button */
        .dark-mode-toggle {
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: var(--primary-orange);
            transition: all 0.2s ease;
        }

        .dark-mode-toggle:hover {
            background: rgba(255, 107, 53, 0.1);
        }

        .dark-mode .dark-mode-toggle {
            color: var(--text-color);
        }

        .dark-mode .dark-mode-toggle:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
            z-index: 1001;
            flex: 0 0 auto;
        }

        .mobile-menu-toggle span {
            display: block;
            height: 3px;
            background: var(--text-color);
            margin: 5px 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .mobile-menu-toggle.active span:nth-child(1) {
            transform: rotate(45deg) translate(5px, 5px);
        }

        .mobile-menu-toggle.active span:nth-child(2) {
            opacity: 0;
        }

        .mobile-menu-toggle.active span:nth-child(3) {
            transform: rotate(-45deg) translate(7px, -6px);
        }

        .logo {
            font-size: 18px;
            font-weight: 500;
            color: var(--text-color);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .logo:hover {
            color: var(--primary-orange);
        }
        
        .logo img {
            height: 40px;
            width: auto;
        }

        .nav-buttons {
            display: flex;
            gap: 16px;
            align-items: center;
        }

        /* Role Dropdown Styles */
        .role-dropdown {
            position: relative;
        }

        .role-dropdown-trigger {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border: 1px solid var(--border-color);
            background: var(--bg-color);
            color: var(--primary-orange);
            border-radius: 25px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .role-dropdown-trigger:hover {
            background: var(--card-bg);
            border-color: var(--primary-orange);
            color: var(--primary-orange);
        }

        .role-dropdown-trigger i {
            font-size: 16px;
        }

        .role-dropdown-menu {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            min-width: 250px;
            background: var(--bg-color);
            border: none;
            border-radius: 0;
            box-shadow: none;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1000;
            padding: 8px 0;
        }

        .role-dropdown:hover .role-dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .role-dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: var(--text-color);
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .role-dropdown-item i {
            font-size: 16px;
            color: var(--primary-orange);
            width: 20px;
            text-align: center;
        }

        .role-dropdown-item:hover {
            background: var(--bg-color);
            color: var(--primary-orange);
            padding-left: 20px;
        }

        .role-dropdown-item i {
            font-size: 14px;
            color: var(--primary-orange);
            width: 18px;
            text-align: center;
        }

        .role-dropdown-item span {
            font-size: 14px;
            font-weight: 500;
        }

        .role-dropdown-item.disabled {
            color: var(--text-secondary);
            cursor: not-allowed;
            opacity: 0.7;
        }

        .role-dropdown-item.disabled:hover {
            background: transparent;
            color: var(--text-secondary);
            padding-left: 16px;
        }

        .role-dropdown-item.disabled i {
            color: var(--text-secondary);
        }

        .dark-mode .role-dropdown-btn {
            background: #2a2a2a;
            color: var(--text-color);
            border-color: #3a3a3a;
        }

        .dark-mode .role-dropdown-btn:hover {
            background: #3a3a3a;
            border-color: var(--primary-orange);
            color: var(--primary-orange);
        }

        .dark-mode .role-dropdown-menu {
            background: #1a1a1a;
        }





        .dark-mode .role-dropdown-item {
            color: var(--text-color);
        }

        .dark-mode .role-dropdown-item:hover {
            background: #3a3a3a;
            color: var(--primary-orange);
        }

        .dark-mode .role-dropdown-item i {
            color: var(--primary-orange);
        }

        /* Mobile-specific styles */
        .desktop-only {
            display: block;
        }

        .mobile-only {
            display: none;
        }

        .mobile-role-section {
            margin-top: 8px;
            padding: 12px 0;
            border-top: 1px solid var(--border-color);
        }

        .mobile-role-title {
            font-size: 12px;
            font-weight: 500;
            color: #5f6368;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            padding: 8px 24px;
        }

        .mobile-role-link {
            display: flex;
            align-items: center;
            padding: 10px 24px;
            color: var(--text-secondary);
            text-decoration: none;
            transition: background 0.2s;
            margin: 0;
            border-radius: 0;
            width: 100%;
        }

        .mobile-role-link:hover {
            background: #f1f3f4;
            color: var(--text-color);
        }

        .mobile-role-link i {
            margin-right: 12px;
            font-size: 18px;
            color: var(--primary-orange);
            width: 24px;
            text-align: center;
        }

        .mobile-role-link span {
            font-size: 14px;
            font-weight: 500;
        }

        .dark-mode .mobile-role-section {
            border-color: #3a3a3a;
        }

        .dark-mode .mobile-role-title {
            color: var(--text-secondary);
        }

        .dark-mode .mobile-role-link {
            color: var(--text-color);
        }

        .dark-mode .mobile-role-link:hover {
            background: #3a3a3a;
            color: var(--primary-orange);
        }

        .dark-mode .mobile-role-link i {
            color: var(--primary-orange);
        }

        .nav-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border: none;
            background: transparent;
            color: var(--text-color);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .nav-btn i {
            font-size: 14px;
            color: var(--primary-orange);
        }

        .nav-btn:hover {
            color: var(--primary-orange);
        }

        .nav-btn.primary {
            background: var(--primary-orange);
            color: white;
            border-radius: 25px;
        }

        .nav-btn.primary:hover {
            background: #e55a2b;
            color: white;
        }

        .nav-btn.primary i {
            color: white;
        }

        /* Professional Hero Section */
        .hero {
            background: var(--bg-color);
            color: var(--text-color);
            padding: 80px 0 100px;
            position: relative;
            overflow: hidden;
            transition: background 0.3s ease;
            min-height: 700px;
            display: flex;
            align-items: center;
        }

        /* Hero Slideshow */
        .hero-slideshow {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .hero-slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transform: scale(1.05);
            transition: opacity 1.2s cubic-bezier(0.4, 0, 0.2, 1), transform 1.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .hero-slide.active {
            opacity: 1;
            transform: scale(1);
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(240, 244, 249, 0.3) 0%, rgba(255, 107, 53, 0.1) 50%, rgba(0, 128, 0, 0.1) 100%);
            z-index: 2;
        }

        .hero-overlay::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 30% 50%, rgba(255, 107, 53, 0.15) 0%, transparent 50%);
            animation: pulse 8s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.5; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(1.1); }
        }

        .hero-content {
            position: relative;
            z-index: 3;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 16px;
            text-align: center;
        }

        .hero h1 {
            font-size: clamp(2.5rem, 5vw, 4.5rem);
            font-weight: 700;
            margin-bottom: 24px;
            line-height: 1.1;
            color: #ffffff;
            font-family: var(--font-heading);
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.8s ease-out 0.2s both;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hero h1 em {
            color: var(--primary-orange);
            font-style: normal;
            background: linear-gradient(135deg, var(--primary-orange), var(--primary-gold));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .text-orange {
            color: var(--primary-orange) !important;
        }

        .text-golden {
            color: var(--primary-gold) !important;
        }

        .text-white {
            color: var(--text-white) !important;
        }

        .hero-subtitle {
            font-size: clamp(1rem, 2vw, 1.25rem);
            color: rgba(255, 255, 255, 0.95);
            margin-bottom: 40px;
            line-height: 1.7;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
            opacity: 0.95;
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.2);
            animation: slideUp 0.8s ease-out 0.4s both;
        }
            line-height: 1.6;
            color: var(--text-cream);
            font-family: var(--font-body);
            font-weight: 400;
        }

        .hero-subtitle em {
            color: var(--primary-gold);
            font-style: normal;
            font-weight: 600;
        }

        .hero-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin: 40px 0;
            padding: 28px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px);
            animation: slideUp 0.8s ease-out 0.6s both;
        }

        .hero-stat {
            text-align: center;
            padding: 12px;
            border-radius: 12px;
            transition: transform 0.3s ease, background 0.3s ease;
        }

        .hero-stat:hover {
            transform: translateY(-4px);
            background: rgba(255, 255, 255, 0.12);
        }

        .hero-stat-number {
            font-size: 2.8rem;
            font-weight: 800;
            color: #ffffff;
            display: block;
            margin-bottom: 6px;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
            letter-spacing: -1px;
        }

        .hero-stat-label {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.9);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 600;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
        }

        .hero-stat {
            text-align: center;
            padding: var(--gov-spacing-md);
        }

        .hero-stat-number {
            font-size: 32px;
            font-weight: 400;
            color: var(--primary-orange);
            display: block;
            margin-bottom: 8px;
            font-family: var(--font-body);
        }

        .hero-stat-label {
            font-size: 14px;
            color: var(--text-secondary);
            font-weight: 500;
            font-family: var(--font-body);
        }

        .cta-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            margin-top: 40px;
            animation: slideUp 0.8s ease-out 0.8s both;
        }

        .cta-btn {
            padding: 16px 32px;
            border: none;
            border-radius: 50px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
            font-family: var(--font-body);
            letter-spacing: 0.3px;
        }

        .cta-btn.primary {
            background: #ffffff;
            color: #FF6B35;
            border: 2px solid #ffffff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .cta-btn.primary:hover {
            background: transparent;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }

        .cta-btn.secondary {
            background: transparent;
            color: #ffffff;
            border: 2px solid rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(10px);
        }

        .cta-btn.secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: #ffffff;
            transform: translateY(-2px);
        }

        /* Government Services Section */
        .features {
            padding: 64px 0;
            background: var(--bg-color);
        }
        
        .section-title {
            text-align: center;
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 700;
            margin-bottom: var(--gov-spacing-md);
            color: var(--gov-primary);
        }
        
        .section-subtitle {
            text-align: center;
            font-size: 1.1rem;
            color: #cccccc;
            max-width: 700px;
            margin: 0 auto var(--gov-spacing-xl);
            line-height: 1.6;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 32px;
        }

        .feature-card {
            background: var(--card-bg);
            border: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            padding: 32px;
            text-align: center;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }

        .feature-card:hover {
            border-color: rgba(0, 0, 0, 0.08);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .feature-card:hover .feature-icon {
            transform: scale(1.1);
            color: var(--primary-orange);
        }

        .feature-card:hover h3 {
            color: var(--primary-orange);
            transform: translateY(-2px);
        }

        .feature-card:hover p {
            color: var(--text-secondary);
        }

        .feature-icon {
            font-size: 32px;
            color: var(--primary-orange);
            margin-bottom: 24px;
            transition: all 0.2s ease;
        }

        .feature-card h3 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: var(--gov-spacing-sm);
            color: #ffffff;
            transition: all 0.3s ease;
        }

        .feature-card p {
            color: #cccccc;
            line-height: 1.6;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        /* Government Stats Section */
        .stats {
            background: var(--bg-color);
            color: var(--text-color);
            padding: 80px 0;
            border-top: 1px solid var(--border-color);
        }

        .stats .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 16px;
        }

        .stats .section-title {
            color: #202124;
            margin-bottom: 48px;
            font-size: 2.25rem;
            font-weight: 600;
            text-align: center;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
        }

        .stat-item {
            text-align: center;
            padding: 32px 20px;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            transition: border-color 0.2s ease, transform 0.2s ease;
        }

        .stat-item:hover {
            border-color: #FF6B35;
            transform: translateY(-4px);
        }

        .stat-item h3 {
            font-size: 2.75rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: #FF6B35;
            line-height: 1;
        }

        .stat-item p {
            font-size: 0.875rem;
            color: #5f6368;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Footer */
        footer {
            background: var(--bg-color);
            color: var(--text-color);
            padding: 48px 16px 24px;
            position: relative;
            overflow: hidden;
            border-top: 1px solid var(--border-color);
        }
        
        footer::before {
            display: none;
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
            padding-bottom: 3rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .footer-brand {
            grid-column: 1;
        }
        
        .footer-logo {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-color);
            text-decoration: none;
            font-size: 18px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .footer-logo:hover {
            color: var(--primary-orange);
        }
        
        .footer-description {
            color: var(--text-secondary);
            line-height: 1.7;
            margin-bottom: 1.5rem;
            max-width: 400px;
            font-size: 14px;
        }
        
        .footer-contact {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .footer-contact-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--text-secondary);
            font-size: 14px;
            transition: color 0.2s ease;
        }
        
        .footer-contact-item:hover {
            color: var(--primary-orange);
        }
        
        .footer-contact-item i {
            width: 20px;
            text-align: center;
        }
        
        .footer-column h3 {
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 1rem;
            color: var(--text-color);
            text-transform: none;
            letter-spacing: 0;
            position: relative;
        }
        
        .footer-column h3::after {
            display: none;
        }
        
        .footer-links {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .footer-links a {
            color: var(--text-secondary);
            text-decoration: none;
            transition: color 0.2s ease;
            font-weight: 400;
            font-size: 14px;
            position: relative;
            padding-left: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .footer-links a i {
            color: var(--primary-orange);
            font-size: 14px;
            width: 16px;
            text-align: center;
        }

        .footer-links a:hover {
            color: var(--primary-orange);
            padding-left: 0;
        }
        
        .footer-links a:hover i {
            color: var(--primary-orange);
        }
        
        .footer-social {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .footer-social a {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-orange);
            text-decoration: none;
            transition: all 0.2s ease;
        }
        
        .footer-social a i {
            font-size: 16px;
        }
        
        .footer-social a:hover {
            background: var(--primary-orange);
            color: white;
            border-color: var(--primary-orange);
        }
        
        .footer-bottom {
            display: flex;
            justify-content: center;
            align-items: center;
            padding-top: 2rem;
            border-top: 1px solid var(--border-color);
            color: var(--text-secondary);
            font-size: 12px;
        }
        
        .footer-bottom-links {
            display: flex;
            gap: 2rem;
        }
        
        .footer-bottom-links a {
            color: var(--text-secondary);
            text-decoration: none;
            transition: color 0.2s ease;
            font-size: 12px;
        }
        
        .footer-bottom-links a:hover {
            color: var(--primary-orange);
        }

        
        /* Professional Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.8);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        @keyframes glow {
            0%, 100% {
                box-shadow: 0 0 5px rgba(0, 102, 204, 0.5);
            }
            50% {
                box-shadow: 0 0 20px rgba(0, 102, 204, 0.8), 0 0 30px rgba(0, 102, 204, 0.4);
            }
        }

        /* Animation Classes */
        .animate-on-scroll {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .animate-on-scroll.animated {
            opacity: 1;
            transform: translateY(0);
        }

        .animate-left {
            transform: translateX(-50px);
        }

        .animate-left.animated {
            transform: translateX(0);
        }

        .animate-right {
            transform: translateX(50px);
        }

        .animate-right.animated {
            transform: translateX(0);
        }

        .animate-scale {
            transform: scale(0.8);
        }

        .animate-scale.animated {
            transform: scale(1);
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .mobile-menu-toggle {
                display: block;
                order: -1;
                margin-right: 8px;
            }

            .mobile-menu-toggle span:nth-child(1) {
                width: 16px;
            }

            .mobile-menu-toggle span:nth-child(2) {
                width: 22px;
            }

            .mobile-menu-toggle span:nth-child(3) {
                width: 28px;
            }

            .logo {
                flex: 1;
            }

            .desktop-only {
                display: none;
            }

            .mobile-only {
                display: block;
            }

            .nav-buttons {
                position: fixed;
                top: 64px;
                left: -256px;
                width: 256px;
                height: calc(100vh - 64px);
                background: var(--bg-color);
                flex-direction: column;
                padding: 16px;
                padding-top: 16px;
                box-shadow: none;
                border-right: 1px solid var(--border-color);
                opacity: 0;
                visibility: hidden;
                transition: all 0.3s ease;
                z-index: 1000;
                overflow-y: auto;
            }
            
            .nav-buttons.active {
                transform: translateX(256px);
                opacity: 1;
                visibility: visible;
            }
            
            .nav-buttons .nav-btn {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 10px 24px;
                color: var(--text-secondary);
                background: transparent;
                border: none;
                text-align: left;
                transition: background 0.2s;
                font-size: 14px;
                font-weight: 500;
                margin: 0;
                border-radius: 0;
                width: 100%;
            }

            .nav-buttons .nav-btn i {
                font-size: 18px;
                color: var(--primary-orange);
                width: 24px;
                text-align: center;
            }

            .nav-buttons .nav-btn:hover {
                background: #f1f3f4;
                color: var(--text-color);
            }

            .nav-buttons .nav-btn.primary {
                background: var(--primary-orange);
                color: white;
                justify-content: center;
                padding: 10px 24px;
                border-radius: 4px;
                margin-top: 8px;
            }

            .nav-buttons .nav-btn.primary:hover {
                background: #e55a2b;
                color: white;
            }

            .nav-buttons .nav-btn.primary i {
                color: white;
            }
            
            /* Overlay for sidebar - Removed to match schools dashboard style */
            .overlay {
                display: none;
            }
            
            .hero h1 {
                font-size: 2rem;
                line-height: 1.3;
            }

            .hero-content {
                max-width: 100%;
                padding: 0;
            }

            .hero {
                min-height: 500px;
                padding: 48px 0;
            }

            .hero-subtitle {
                font-size: 1rem;
                padding: 0 1rem;
            }

            .hero-stats {
                grid-template-columns: 1fr;
                gap: 1rem;
                padding: 1.5rem 1rem;
                margin: 24px 0;
                width: 100%;
            }

            .hero-stat-number {
                font-size: 2rem;
            }

            .hero-stat-label {
                font-size: 0.8rem;
            }

            .cta-buttons {
                flex-direction: column;
                align-items: center;
                gap: 1rem;
                padding: 0 1rem;
            }

            .cta-btn {
                width: 100%;
                max-width: 280px;
                justify-content: center;
                padding: 1rem 1.5rem;
            }

            .section-title {
                font-size: 1.8rem;
                padding: 0 1rem;
            }

            .section-subtitle {
                font-size: 1rem;
                padding: 0 1rem;
            }

            .features {
                padding: 3rem 0;
            }

            .features .container,
            .stats .container {
                max-width: 100%;
                padding: 0 1rem;
            }

            .features-grid {
                grid-template-columns: 1fr;
                gap: 24px;
            }

            .feature-card {
                padding: 24px;
                width: 100%;
            }

            .feature-icon {
                font-size: 28px;
                margin-bottom: 20px;
            }

            .feature-card h3 {
                font-size: 1.1rem;
            }

            .feature-card p {
                font-size: 0.9rem;
            }

            .stats {
                padding: 3rem 0;
            }

            .stats .container {
                max-width: 100%;
                padding: 0 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .stat-item {
                padding: 1.5rem;
                width: 100%;
            }

            .stat-item h3 {
                font-size: 2rem;
            }

            .stat-item p {
                font-size: 0.85rem;
            }

            .footer-grid {
                grid-template-columns: 1fr !important;
                gap: 2rem;
            }

            .footer-content {
                max-width: 100% !important;
                padding: 0 1rem;
            }

            .footer-brand {
                grid-column: 1 / -1;
                text-align: left;
                padding-left: 0;
            }

            .footer-logo {
                justify-content: flex-start;
            }

            .footer-description {
                display: block !important;
            }

            .footer-contact {
                justify-content: flex-start;
            }

            .footer-bottom {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
        }

        @media (max-width: 480px) {
            .footer-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .hero-stats {
                grid-template-columns: 1fr;
                padding: 1rem;
                gap: 0.75rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            .hero h1 {
                font-size: 1.8rem;
            }

            .section-title {
                font-size: 1.5rem;
            }
        }
        
        /* Container utility */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        /* Homepage hero: copy and statistics beside the school login image panel. */
        .hero {
            min-height: 0;
            display: block;
            padding: 64px 20px 72px;
            background: #F0F4F9;
            color: #202124;
        }

        .hero-layout {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 0.98fr 1.02fr;
            align-items: center;
            gap: 52px;
        }

        .hero-content {
            max-width: none;
            margin: 0;
            padding: 0;
            text-align: left;
        }

        .hero h1 {
            max-width: 620px;
            margin-bottom: 18px;
            color: #202124;
            font-family: var(--font-heading);
            font-size: clamp(2.5rem, 4.5vw, 3.8rem);
            font-weight: 700;
            line-height: 1.12;
            letter-spacing: -1.2px;
            text-shadow: none;
            animation: none;
        }

        .hero h1 em {
            color: #FF6B35;
            background: none;
            -webkit-text-fill-color: currentColor;
        }

        .hero-subtitle {
            max-width: 560px;
            margin: 0 0 24px;
            padding: 0;
            color: #5f6368;
            font-size: 16px;
            line-height: 1.75;
            opacity: 1;
            text-shadow: none;
            animation: none;
        }

        .hero-stats {
            max-width: 570px;
            margin: 24px 0 0;
            padding: 0;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            background: transparent;
            border: 0;
            border-radius: 0;
            backdrop-filter: none;
            animation: none;
        }

        .hero-stat {
            min-height: 112px;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
            background: #fff;
            border: 1px solid #e8eaed;
            border-radius: 12px;
        }

        .hero-stat:hover {
            transform: translateY(-2px);
            background: #fff;
        }

        .hero-stat-number {
            margin-bottom: 3px;
            color: #FF6B35;
            font-family: var(--font-body);
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 0;
            text-shadow: none;
        }

        .hero-stat-label {
            color: #5f6368;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.7px;
            text-shadow: none;
        }

        .hero-stat-description {
            margin-top: 5px;
            color: #6f7479;
            font-size: 12px;
            line-height: 1.45;
        }

        .hero .cta-buttons {
            justify-content: flex-start;
            margin-top: 24px;
            padding: 0;
            animation: none;
        }

        .hero .cta-btn {
            min-height: 54px;
            padding: 14px 22px;
            justify-content: center;
            gap: 10px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 0;
            box-shadow: 0 5px 14px rgba(32, 33, 36, 0.1);
        }

        .hero .cta-btn i {
            font-size: 15px;
        }

        .hero .cta-btn.primary {
            color: #fff;
            background: #FF6B35;
            border: 1px solid #FF6B35;
            box-shadow: 0 7px 18px rgba(255, 107, 53, 0.24);
        }

        .hero .cta-btn.primary:hover {
            color: #fff;
            background: #e55a2b;
            border-color: #e55a2b;
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(255, 107, 53, 0.3);
        }

        .hero .cta-btn.secondary {
            color: #202124;
            background: #fff;
            border: 1px solid #dadce0;
            backdrop-filter: none;
            box-shadow: none;
        }

        .hero .cta-btn.secondary:hover {
            color: #FF6B35;
            background: #fff;
            border-color: #FF6B35;
            transform: translateY(-2px);
            box-shadow: 0 5px 14px rgba(32, 33, 36, 0.08);
        }

        .hero .cta-btn:focus-visible {
            outline: 3px solid rgba(255, 107, 53, 0.35);
            outline-offset: 3px;
        }

        .hero-visual {
            min-height: 470px;
            position: relative;
            overflow: hidden;
            background: #008000;
            border-radius: 22px;
            box-shadow: 0 20px 48px rgba(32, 33, 36, 0.16);
        }

        .hero-slideshow {
            position: absolute;
            inset: 0;
            z-index: 0;
        }

        .hero-slide {
            position: absolute;
            inset: 0;
            width: auto;
            height: auto;
            opacity: 0;
            transform: scale(1.025);
            background-size: cover;
            background-position: center 48%;
            transition: opacity 1.25s ease, transform 6s ease;
        }

        .hero-slide.active {
            opacity: 1;
            transform: scale(1.08);
        }

        .hero-image-overlay {
            position: absolute;
            z-index: 1;
            inset: 45% 0 0;
            background: linear-gradient(transparent, rgba(32, 33, 36, 0.68));
            pointer-events: none;
        }

        .hero-image-controls {
            position: absolute;
            z-index: 3;
            top: 18px;
            right: 18px;
            display: flex;
            gap: 8px;
            padding: 9px 11px;
            background: rgba(32, 33, 36, 0.38);
            border-radius: 20px;
        }

        .hero-image-control {
            width: 9px;
            height: 9px;
            padding: 0;
            border: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.68);
            cursor: pointer;
            transition: transform 0.2s ease, background-color 0.2s ease;
        }

        .hero-image-control[aria-current="true"] {
            background: #FF6B35;
            transform: scale(1.25);
        }

        .hero-image-caption {
            position: absolute;
            z-index: 2;
            right: 20px;
            bottom: 20px;
            left: 20px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            background: rgba(255, 255, 255, 0.96);
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .hero-image-caption-icon {
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            display: grid;
            place-items: center;
            color: #008000;
            background: rgba(0, 128, 0, 0.1);
            border-radius: 12px;
        }

        .hero-image-caption strong {
            display: block;
            margin-bottom: 3px;
            color: #202124;
            font-size: 15px;
        }

        .hero-image-caption span:last-child {
            color: #5f6368;
            font-size: 13px;
        }

        .dark-mode .hero { background: #1a1a1a; }
        .dark-mode .hero h1 { color: #e8eaed; }
        .dark-mode .hero-subtitle { color: #9aa0a6; }
        .dark-mode .hero-stats { background: transparent; border: 0; }
        .dark-mode .hero-stat { background: #2a2a2a; border-color: #3a3a3a; }
        .dark-mode .hero-stat:hover { background: #2a2a2a; }
        .dark-mode .hero-stat-label { color: #c5c8ca; }
        .dark-mode .hero .cta-btn.secondary { color: #e8eaed; background: #2a2a2a; border-color: #3a3a3a; }
        .dark-mode .hero .cta-btn.secondary:hover { color: #FF6B35; border-color: #FF6B35; }

        @media (max-width: 900px) {
            .hero-layout { grid-template-columns: 1fr; gap: 32px; }
            .hero-content { max-width: 720px; }
            .hero-visual { min-height: 400px; }
        }

        @media (max-width: 600px) {
            .hero { padding: 42px 18px 52px; }
            .hero h1 { font-size: 2.35rem; letter-spacing: -0.6px; }
            .hero-stats { gap: 9px; }
            .hero-stat { min-height: 102px; padding: 12px; }
            .hero-stat-number { font-size: 23px; }
            .hero-stat-label { font-size: 10px; letter-spacing: 0.4px; }
            .hero-stat-description { font-size: 11px; }
            .hero .cta-buttons { align-items: stretch; flex-direction: column; }
            .hero .cta-btn { width: 100%; }
            .hero-visual { min-height: 320px; border-radius: 18px; }
            .hero-image-caption { right: 12px; bottom: 12px; left: 12px; padding: 14px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .hero-slide,
            .hero-image-control { transition: none; }
        }

        /* Platform impact metrics */
        .stats.impact-section {
            padding: 76px 20px 80px;
            background: #F0F4F9;
            border-top: 1px solid #e8eaed;
        }

        .impact-section .container {
            max-width: 1180px;
            padding: 0;
        }

        .impact-heading {
            max-width: 720px;
            margin: 0 auto 38px;
            text-align: center;
        }

        .impact-eyebrow {
            display: inline-block;
            margin-bottom: 12px;
            color: #008000;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .impact-section .section-title {
            margin: 0 0 12px;
            color: #202124;
            font-size: clamp(28px, 3vw, 38px);
            font-weight: 700;
            line-height: 1.2;
        }

        .impact-subtitle {
            margin: 0;
            color: #5f6368;
            font-size: 16px;
            line-height: 1.7;
        }

        .impact-section .stats-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .impact-section .stat-item {
            min-height: 190px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
            background: #fff;
            border: 1px solid #e8eaed;
            border-radius: 14px;
            box-shadow: 0 5px 18px rgba(32, 33, 36, 0.035);
            transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
        }

        .impact-section .stat-item:hover {
            transform: translateY(-4px);
            border-color: rgba(255, 107, 53, 0.45);
            box-shadow: 0 12px 26px rgba(32, 33, 36, 0.08);
        }

        .impact-icon {
            margin-bottom: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #008000;
            background: transparent;
            font-size: 30px;
            line-height: 1;
        }

        .impact-icon .material-symbols-outlined,
        .impact-note .material-symbols-outlined {
            font-family: 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            line-height: 1;
            display: inline-block;
            white-space: nowrap;
            direction: ltr;
            -webkit-font-feature-settings: 'liga';
            -webkit-font-smoothing: antialiased;
        }

        .impact-icon .material-symbols-outlined,
        .impact-note .material-symbols-outlined {
            font-size: inherit;
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 28;
        }

        .impact-section .stat-item h3 {
            margin: 0 0 7px;
            color: #FF6B35;
            font-size: 32px;
            font-weight: 700;
            line-height: 1.1;
            letter-spacing: -0.5px;
        }

        .impact-section .stat-item p {
            margin: 0;
            color: #5f6368;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.35px;
            text-transform: uppercase;
        }

        .impact-section .impact-description {
            margin-top: 9px;
            color: #6f7479;
            font-size: 13px;
            line-height: 1.55;
        }

        .impact-note {
            margin-top: 22px;
            padding: 18px 22px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #5f6368;
            background: rgba(255, 255, 255, 0.68);
            border: 1px solid #e8eaed;
            border-radius: 12px;
            font-size: 14px;
            line-height: 1.6;
        }

        .impact-note .material-symbols-outlined { color: #FF6B35; font-size: 22px; }

        .dark-mode .stats.impact-section { background: #1a1a1a; border-top-color: #2a2a2a; }
        .dark-mode .impact-section .section-title { color: #e8eaed; }
        .dark-mode .impact-subtitle,
        .dark-mode .impact-section .stat-item p { color: #9aa0a6; }
        .dark-mode .impact-section .stat-item h3 { color: #FF6B35; }
        .dark-mode .impact-section .stat-item { background: #2a2a2a; border-color: #3a3a3a; }
        .dark-mode .impact-note { color: #c5c8ca; background: #222; border-color: #3a3a3a; }

        @media (max-width: 900px) {
            .impact-section .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 600px) {
            .stats.impact-section { padding: 56px 18px; }
            .impact-section .container { padding: 0; }
            .impact-heading { margin-bottom: 28px; }
            .impact-subtitle { font-size: 14px; }
            .impact-section .stats-grid { gap: 12px; }
            .impact-section .stat-item { min-height: 190px; padding: 18px 15px; }
            .impact-icon { margin-bottom: 14px; font-size: 27px; }
            .impact-section .stat-item h3 { font-size: 25px; }
            .impact-section .stat-item p { font-size: 11px; }
            .impact-section .impact-description { font-size: 12px; }
            .impact-note { align-items: flex-start; padding: 15px; font-size: 13px; }
        }
    </style>
</head>
<body itemscope itemtype="https://schema.org/EducationalOrganization" class="light-mode">
    <!-- Navigation -->
    <nav role="navigation" aria-label="Main Navigation">
        <div class="nav-container">
            <a href="./" class="logo" itemprop="url">
                <?php require_once 'includes/logo.php'; ?>
            </a>
            <button type="button" class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle mobile menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <div class="nav-buttons" id="navButtons">
                <button class="dark-mode-toggle" onclick="toggleDarkMode()" title="Toggle Dark Mode" style="background: none; border: none; cursor: pointer; padding: 8px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--primary-orange);">
                    <i class="fas fa-moon"></i>
                </button>

                <!-- Role Access Hover Menu (Desktop) -->
                <div class="role-dropdown desktop-only">
                    <div class="role-dropdown-trigger">
                        <i class="fas fa-user-circle"></i>
                        <span>Sign in</span>
                    </div>
                    <div class="role-dropdown-menu" id="roleDropdownMenu">
                        <a href="schools/" class="role-dropdown-item">
                            <i class="fas fa-school"></i>
                            <span>School</span>
                        </a>
                        <a href="teachers/" class="role-dropdown-item">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <span>Teacher</span>
                        </a>
                        <a href="parents/" class="role-dropdown-item">
                            <i class="fas fa-user-friends"></i>
                            <span>Parent</span>
                        </a>
                        <a href="auth/login" class="role-dropdown-item">
                            <i class="fas fa-user-graduate"></i>
                            <span>Student</span>
                        </a>
                        <a href="auth/register" class="role-dropdown-item">
                            <i class="fas fa-user-plus"></i>
                            <span>Register Free</span>
                        </a>
                    </div>
                </div>

                <a href="#features" class="nav-btn">
                    <i class="fas fa-star"></i>
                    <span>Features</span>
                </a>
                <a href="#users" class="nav-btn">
                    <i class="fas fa-users"></i>
                    <span>For You</span>
                </a>
                <a href="#resources" class="nav-btn">
                    <i class="fas fa-book"></i>
                    <span>Resources</span>
                </a>
                <a href="auth/register" class="nav-btn primary">
                    <i class="fas fa-rocket"></i>
                    <span>Get Started</span>
                </a>

                <!-- Mobile Role Access Section -->
                <div class="mobile-role-section mobile-only">
                    <div class="mobile-role-title">Login as:</div>
                    <a href="schools/" class="mobile-role-link">
                        <i class="fas fa-school"></i>
                        <span>School</span>
                    </a>
                    <a href="teachers/" class="mobile-role-link">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <span>Teacher</span>
                    </a>
                    <a href="parents/" class="mobile-role-link">
                        <i class="fas fa-user-friends"></i>
                        <span>Parent</span>
                    </a>
                    <a href="auth/login" class="mobile-role-link">
                        <i class="fas fa-user-graduate"></i>
                        <span>Student</span>
                    </a>
                    <a href="auth/register" class="mobile-role-link">
                        <i class="fas fa-user-plus"></i>
                        <span>Register Free</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="hero" role="banner">
        <div class="hero-layout">
            <div class="hero-content">
                <h1 itemprop="description">Kenya's Complete Education Management Platform</h1>
                <p class="hero-subtitle">Connecting schools, students, parents, and teachers with comprehensive management tools and free educational resources for academic excellence.</p>

                <div class="hero-stats">
                    <div class="hero-stat">
                        <span class="hero-stat-number"><?php echo $total_users; ?>+</span>
                        <span class="hero-stat-label">Active Students</span>
                        <span class="hero-stat-description">Learners building skills and reaching their goals.</span>
                    </div>
                    <div class="hero-stat">
                        <span class="hero-stat-number"><?php echo $total_resources; ?>+</span>
                        <span class="hero-stat-label">Learning Resources</span>
                        <span class="hero-stat-description">Free materials for study, revision and teaching.</span>
                    </div>
                    <div class="hero-stat">
                        <span class="hero-stat-number"><?php echo $total_downloads; ?>+</span>
                        <span class="hero-stat-label">Downloads</span>
                        <span class="hero-stat-description">Resources already supporting learning and research.</span>
                    </div>
                    <div class="hero-stat">
                        <span class="hero-stat-number">50+</span>
                        <span class="hero-stat-label">Institutions</span>
                        <span class="hero-stat-description">Schools connecting their communities through EduHub.</span>
                    </div>
                </div>

                <div class="cta-buttons">
                    <a href="auth/register" class="cta-btn primary">
                        <i class="fas fa-download"></i>
                        Download Free Resources
                    </a>
                    <a href="#" class="cta-btn secondary">
                        <i class="fas fa-search"></i>
                        Browse Past Papers
                    </a>
                </div>
            </div>

            <div class="hero-visual" aria-label="Kenya EduHub learning images">
                <div class="hero-slideshow" aria-label="Students learning together">
                    <div class="hero-slide active" aria-hidden="false" style="background-image: url('assets/images/back.jpg');"></div>
                    <div class="hero-slide" aria-hidden="true" style="background-image: url('assets/images/Anjeline-C0XI691E.jpg');"></div>
                </div>
                <div class="hero-image-overlay"></div>
                <div class="hero-image-controls" role="group" aria-label="Choose a hero image">
                    <button class="hero-image-control" type="button" aria-label="Show first image" aria-current="true"></button>
                    <button class="hero-image-control" type="button" aria-label="Show second image" aria-current="false"></button>
                </div>
                <div class="hero-image-caption">
                    <span class="hero-image-caption-icon"><i class="fas fa-graduation-cap" aria-hidden="true"></i></span>
                    <div>
                        <strong>Learning works better together</strong>
                        <span>Tools that connect classrooms, staff and families</span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Features Section -->
    <main>
        <section class="features" id="features" aria-labelledby="features-heading">
            <div class="container">
                <h2 id="features-heading" class="section-title" style="font-size: 28px; font-weight: 400; color: var(--text-color); margin-bottom: 8px;">Comprehensive Education Platform for Schools, Students, Parents & Teachers</h2>
                <p class="section-subtitle" style="font-size: 16px; color: var(--text-secondary); margin-bottom: 48px;">Kenya EduHub connects the entire education ecosystem - from school management to free educational resources, student progress tracking to parent-teacher communication</p>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-school"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">School Management</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Complete school administration system - student enrollment, attendance tracking, fee management, and staff coordination.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">Student Portal</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Personalized student dashboard with progress tracking, assignment submissions, and access to learning materials.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">Parent Portal</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Real-time access to child's academic progress, attendance records, fees, and direct communication with teachers.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">Teacher Tools</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Lesson planning, grade management, assignment creation, and comprehensive student performance analytics.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">Free KCSE Past Papers</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Download KCSE past papers from 2005 to 2024 for all subjects. Free access to previous exam papers for revision and practice.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">Free KCPE Past Papers</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Access KCPE past papers and revision materials for primary school students preparing for national examinations.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-sticky-note"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">Study Notes & Guides</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Comprehensive study notes, revision guides, and learning materials for all subjects and education levels in Kenya.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">Parent-Teacher Communication</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Direct messaging system between parents and teachers, progress updates, and meeting scheduling.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">Progress Tracking</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Detailed academic performance tracking, attendance analytics, and personalized learning recommendations.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">Smart Search</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Find exactly what you need with our powerful search functionality. Filter by subject, level, and resource type.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-download"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">Free Downloads</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Unlimited free downloads of educational resources. No registration required for basic access to learning materials.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">Mobile Friendly</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Access Kenya EduHub from any device. Our responsive design ensures a great experience on phones, tablets, and desktops.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- User Types Section -->
    <section class="features" id="users" aria-labelledby="users-heading">
        <div class="container">
            <h2 id="users-heading" class="section-title" style="font-size: 28px; font-weight: 400; color: var(--text-color); margin-bottom: 8px;">Tailored Solutions for Every Education Stakeholder</h2>
            <p class="section-subtitle" style="font-size: 16px; color: var(--text-secondary); margin-bottom: 48px;">Whether you're a school administrator, student, parent, or teacher, Kenya EduHub has the tools you need</p>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">For School Administrators</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Complete school management system including student enrollment, staff management, fee collection, attendance tracking, and comprehensive reporting.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">For Students</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Access free educational resources, track academic progress, submit assignments, communicate with teachers, and prepare for national exams.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">For Parents</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Monitor child's academic progress, attendance records, fee payments, communicate directly with teachers, and stay informed about school activities.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 500; color: var(--text-color); margin-bottom: 8px;">For Teachers</h3>
                    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.5;">Manage classes, create assignments, grade submissions, track student performance, communicate with parents, and access teaching resources.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats impact-section" id="resources" aria-labelledby="stats-heading">
        <div class="container">
            <div class="impact-heading">
                <span class="impact-eyebrow">Growing together</span>
                <h2 id="stats-heading" class="section-title">Platform Impact &amp; Reach</h2>
                <p class="impact-subtitle">A snapshot of the learners, schools and resources connected through Kenya EduHub.</p>
            </div>
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="impact-icon"><span class="material-symbols-outlined" aria-hidden="true">school</span></span>
                    <h3><?php echo $total_users; ?>+</h3>
                    <p>Active Users</p>
                    <span class="impact-description">Learners, families and educators learning together.</span>
                </div>
                <div class="stat-item">
                    <span class="impact-icon"><span class="material-symbols-outlined" aria-hidden="true">menu_book</span></span>
                    <h3><?php echo $total_resources; ?>+</h3>
                    <p>Free Resources</p>
                    <span class="impact-description">Study and teaching materials ready to explore.</span>
                </div>
                <div class="stat-item">
                    <span class="impact-icon"><span class="material-symbols-outlined" aria-hidden="true">download</span></span>
                    <h3><?php echo $total_downloads; ?>+</h3>
                    <p>Resource Downloads</p>
                    <span class="impact-description">Resources accessed to support learning and research.</span>
                </div>
                <div class="stat-item">
                    <span class="impact-icon"><span class="material-symbols-outlined" aria-hidden="true">domain</span></span>
                    <h3>50+</h3>
                    <p>Schools Connected</p>
                    <span class="impact-description">Schools bringing their learning community online.</span>
                </div>
                <div class="stat-item">
                    <span class="impact-icon"><span class="material-symbols-outlined" aria-hidden="true">co_present</span></span>
                    <h3>200+</h3>
                    <p>Teachers Active</p>
                    <span class="impact-description">Educators sharing knowledge and guiding learners.</span>
                </div>
                <div class="stat-item">
                    <span class="impact-icon"><span class="material-symbols-outlined" aria-hidden="true">groups</span></span>
                    <h3>1000+</h3>
                    <p>Parents Engaged</p>
                    <span class="impact-description">Parents staying connected to their child’s education.</span>
                </div>
            </div>
            <div class="impact-note">
                <span class="material-symbols-outlined" aria-hidden="true">lightbulb</span>
                <span>From school administration to everyday learning, the platform brings useful education tools into one connected experience.</span>
            </div>
        </div>
    </section>
    </main>

    <!-- Professional Footer -->
    <footer role="contentinfo">
        <div class="footer-content">
            <div class="footer-grid">
                <!-- Brand Column -->
                <div class="footer-brand">
                    <a href="./" class="footer-logo">
                        <?php require_once 'includes/logo.php'; ?>
                    </a>
                    <div class="footer-description">
                        Kenya's comprehensive education management platform connecting schools, students, parents, and teachers with powerful tools and free educational resources for academic excellence.
                    </div>
                    <div class="footer-contact">
                        <div class="footer-contact-item">
                            <i class="fas fa-phone"></i>
                            <span>+254 717 016 902</span>
                        </div>
                        <div class="footer-contact-item">
                            <i class="fas fa-envelope"></i>
                            <span>otienobrian029@gmail.com</span>
                        </div>
                        <div class="footer-contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>Nairobi, Kenya</span>
                        </div>
                    </div>
                    
                    <div class="footer-social">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <!-- Services Column -->
                <div class="footer-column">
                    <h3>Services</h3>
                    <div class="footer-links">
                        <a href="auth/login"><i class="fas fa-book-open"></i> Resource Library</a>
                        <a href="auth/login"><i class="fas fa-file-alt"></i> Study Materials</a>
                        <a href="auth/login"><i class="fas fa-clipboard-list"></i> Past Papers</a>
                        <a href="auth/login"><i class="fas fa-graduation-cap"></i> Research Papers</a>
                        <a href="auth/login"><i class="fas fa-chalkboard-teacher"></i> Teaching Guides</a>
                    </div>
                </div>
                
                <!-- Company Column -->
                <div class="footer-column">
                    <h3>Platform</h3>
                    <div class="footer-links">
                        <a href="#features"><i class="fas fa-star"></i> Features</a>
                        <a href="#"><i class="fas fa-database"></i> Resources</a>
                        <a href="#"><i class="fas fa-info-circle"></i> About Us</a>
                        <a href="#"><i class="fas fa-users"></i> Our Team</a>
                        <a href="#"><i class="fas fa-envelope"></i> Contact</a>
                    </div>
                </div>
                
                <!-- Legal Column -->
                <div class="footer-column">
                    <h3>Legal</h3>
                    <div class="footer-links">
                        <a href="#"><i class="fas fa-shield-alt"></i> Privacy Policy</a>
                        <a href="#"><i class="fas fa-file-contract"></i> Terms of Service</a>
                        <a href="#"><i class="fas fa-book"></i> Usage Guidelines</a>
                        <a href="#"><i class="fas fa-copyright"></i> Copyright Policy</a>
                        <a href="#"><i class="fas fa-cookie-bite"></i> Cookie Policy</a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <div style="text-align: center; width: 100%;">
                    <p style="margin: 0;">
                        <span style="color: #FF6B35;">&copy; 2026</span>
                        <span style="color: #FF6B35;">Kenya</span>
                        <span style="color: #008000;">EduHub</span>
                        <span style="color: var(--text-secondary);">. All rights reserved.</span>
                    </p>
                </div>
            </div>
        </div>
    </footer>
    
    <script>
        // Hero Slideshow
        document.addEventListener('DOMContentLoaded', function() {
            const slideshow = document.querySelector('.hero-slideshow');
            if (!slideshow) return;

            const slides = Array.from(slideshow.querySelectorAll('.hero-slide'));
            const controls = Array.from(document.querySelectorAll('.hero-image-control'));
            if (!slides.length) return;

            let currentSlide = 0;
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function showSlide(index) {
                currentSlide = index;
                slides.forEach((slide, slideIndex) => {
                    const isActive = slideIndex === currentSlide;
                    slide.classList.toggle('active', isActive);
                    slide.setAttribute('aria-hidden', String(!isActive));
                    if (controls[slideIndex]) {
                        controls[slideIndex].setAttribute('aria-current', String(isActive));
                    }
                });
            }

            function nextSlide() {
                showSlide((currentSlide + 1) % slides.length);
            }

            controls.forEach((control, index) => {
                control.addEventListener('click', () => showSlide(index));
            });

            if (!reduceMotion && slides.length > 1) {
                window.setInterval(() => {
                    if (!document.hidden) nextSlide();
                }, 5500);
            }
        });

        // Add mobile menu functionality
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const navButtons = document.getElementById('navButtons');
        
        if (mobileMenuToggle && navButtons) {
            mobileMenuToggle.addEventListener('click', function() {
                this.classList.toggle('active');
                navButtons.classList.toggle('active');
            });
            
            // Close menu when clicking outside
            document.addEventListener('click', function(event) {
                if (!mobileMenuToggle.contains(event.target) && !navButtons.contains(event.target)) {
                    mobileMenuToggle.classList.remove('active');
                    navButtons.classList.remove('active');
                }
            });
        }
        
        // Close menu when clicking on nav links
        const navLinks = document.querySelectorAll('.nav-btn');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                mobileMenuToggle.classList.remove('active');
                navButtons.classList.remove('active');
            });
        });

        // Close menu when clicking on mobile role links
        const mobileRoleLinks = document.querySelectorAll('.mobile-role-link');
        mobileRoleLinks.forEach(link => {
            link.addEventListener('click', function() {
                mobileMenuToggle.classList.remove('active');
                navButtons.classList.remove('active');
            });
        });

        // Dark Mode Toggle
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            document.body.classList.toggle('light-mode');
            const toggleBtn = document.querySelector('.dark-mode-toggle i');

            if (document.body.classList.contains('dark-mode')) {
                toggleBtn.classList.remove('fa-moon');
                toggleBtn.classList.add('fa-sun');
                localStorage.setItem('darkMode', 'enabled');
            } else {
                toggleBtn.classList.remove('fa-sun');
                toggleBtn.classList.add('fa-moon');
                localStorage.setItem('darkMode', 'disabled');
            }
        }

        // Check for saved dark mode preference
        document.addEventListener('DOMContentLoaded', function() {
            const savedDarkMode = localStorage.getItem('darkMode');
            if (savedDarkMode === 'enabled') {
                document.body.classList.add('dark-mode');
                document.body.classList.remove('light-mode');
                const toggleBtn = document.querySelector('.dark-mode-toggle i');
                if (toggleBtn) {
                    toggleBtn.classList.remove('fa-moon');
                    toggleBtn.classList.add('fa-sun');
                }
            }
        });
        
        // Add smooth scroll behavior for navigation
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Add parallax effect to hero section
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const hero = document.querySelector('.hero');
            if (hero && scrolled < window.innerHeight) {
                hero.style.transform = `translateY(${scrolled * 0.5}px)`;
            }
        });
        
        // Add fade-in animation for elements as they come into view
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animation = 'fadeInUp 0.8s ease forwards';
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);
        
        // Observe feature cards and stat items
        document.querySelectorAll('.feature-card, .stat-item').forEach(el => {
            observer.observe(el);
        });
    </script>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Admin Shortcuts -->
    <script src="assets/js/admin-shortcut.js"></script>
</body>
</html>
