<?php
// Schools Main Router - Handles all school routes
if (in_array((string)($_GET['route'] ?? ''), ['help', 'meetings'], true)) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
}
session_start();
require_once __DIR__ . '/../config.php';

$route = $_GET['route'] ?? 'login';

// Whitelist of allowed routes
$allowed_routes = [
    'login',
    'logout',
    'dashboard',
    'account',
    'attendance',
    'calendar',
    'classes',
    'disciplinary-action-types',
    'disciplinary',
    'disciplinary_document',
    'disciplinary_view',
    'duty-assignments',
    'employees',
    'exam-types',
    'examination-heads',
    'examiners',
    'fees',
    'help',
    'finance-managers',
    'grading',
    'invoices',
    'librarians',
    'meetings',
    'messages',
    'parents',
    'payroll',
    'performance',
    'profile',
    'promotions',
    'results',
    'settings',
    'streams',
    'students',
    'subjects',
    'teachers',
    'payroll',
    'timetable'
    
    
];

// Validate route
if (!in_array($route, $allowed_routes)) {
    header('HTTP/1.0 404 Not Found');
    require __DIR__ . '/../404.php';
    exit;
}

// Handle login route separately (no auth required)
if ($route === 'login') {
    // If already logged in with valid school session, redirect to dashboard
    if (isset($_SESSION['school_id']) && isset($_SESSION['school_token'])) {
        try {
            $session_token = $_SESSION['school_token'];
            $stmt = $pdo->prepare("SELECT * FROM school_sessions WHERE session_token = ? AND expires_at > NOW()");
            $stmt->execute([$session_token]);
            $session = $stmt->fetch();
            
            if ($session) {
                header('Location: dashboard');
                exit;
            }
        } catch (PDOException $e) {
            // Invalid session, continue to login page
        }
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Kenya EduHub - Best School Management System in Kenya | School Portal Login</title>
    <meta name="description" content="Kenya's best school management system portal. Login to access student tracking, parent portal, teacher tools, fee management, attendance tracking, CBC curriculum support, and comprehensive school administration. Transform your school with modern education technology.">
    <meta name="keywords" content="best school management system in Kenya, school management system Kenya, school portal login, student tracking system, parent portal Kenya, teacher management tools, fee management system, attendance tracking Kenya, education management platform, school ERP system, LMS Kenya, learning management system, school software Kenya, academic management system, student information system, school administration software, school digitization Kenya, CBC curriculum management, Kenyan school portal, modern school software, comprehensive school management, education ERP Kenya, school management software for Kenyan schools">
    <meta name="author" content="Kenya EduHub">
    <meta name="robots" content="index, follow">
    <meta name="googlebot" content="index, follow">
    <meta name="language" content="English">
    <meta name="geo.region" content="KE">
    <meta name="geo.placename" content="Kenya">
    <meta name="category" content="Education">
    <meta name="distribution" content="global">
    <meta name="rating" content="general">
    <meta name="revisit-after" content="7 days">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://kenyaeduhub.kesug.com/schools/">
    <meta property="og:title" content="Kenya EduHub - Best School Management System in Kenya | School Portal Login">
    <meta property="og:description" content="Login to Kenya's best school management system. Access student tracking, parent portal, teacher tools, fee management, attendance tracking, CBC curriculum support, and comprehensive school administration. Transform your school with modern education technology.">
    <meta property="og:image" content="https://kenyaeduhub.kesug.com/assets/favicon.ico">
    <meta property="og:site_name" content="Kenya EduHub">
    <meta property="og:locale" content="en_KE">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="https://kenyaeduhub.kesug.com/schools/">
    <meta name="twitter:title" content="Kenya EduHub - Best School Management System in Kenya">
    <meta name="twitter:description" content="Kenya's best school management system portal. Login to access student tracking, parent portal, teacher tools, fee management, attendance tracking, CBC curriculum support, and comprehensive school administration. Transform your school with modern education technology.">
    <meta name="twitter:image" content="https://kenyaeduhub.kesug.com/assets/favicon.ico">
    <meta name="twitter:site" content="@KenyaEduHub">
    <meta name="twitter:creator" content="@KenyaEduHub">

    <!-- Canonical URL -->
    <link rel="canonical" href="https://kenyaeduhub.kesug.com/schools/">

    <!-- Google Material Icons -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">

    <!-- Structured Data for School Management System -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "EducationalOrganization",
        "name": "Kenya EduHub",
        "url": "https://kenyaeduhub.kesug.com/schools/",
        "logo": "https://kenyaeduhub.kesug.com/assets/favicon.ico",
        "description": "Kenya's best school management system with student tracking, parent portal, teacher tools, fee management, attendance tracking, CBC curriculum support, and comprehensive school administration. Transform your school with modern education technology.",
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
                "description": "Best school management system for Kenyan schools",
                "priceCurrency": "KES"
            },
            {
                "@type": "Offer",
                "description": "Comprehensive student tracking and parent portal",
                "priceCurrency": "KES"
            },
            {
                "@type": "Offer",
                "description": "Teacher management tools and fee management system",
                "priceCurrency": "KES"
            }
        ],
        "knowsAbout": [
            "Best School Management System in Kenya",
            "School Management System",
            "Student Tracking",
            "Parent Portal",
            "Teacher Tools",
            "Fee Management",
            "Attendance Tracking",
            "Grade Management",
            "Report Generation",
            "School Administration",
            "Learning Management System",
            "CBC Curriculum Management",
            "Kenyan School Portal",
            "Digital School Solutions",
            "Education ERP Kenya",
            "School Management Software",
            "Student Information System",
            "Academic Management System",
            "Education Technology Solutions"
        ]
    }
    </script>

    <!-- FAQ Schema for School Management -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "FAQPage",
        "mainEntity": [
            {
                "@type": "Question",
                "name": "What is the best school management system in Kenya?",
                "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "Kenya EduHub offers the best school management system in Kenya. It includes student tracking, parent portal, teacher tools, fee management, attendance tracking, grade management, CBC curriculum support, and report generation. The system is designed specifically for Kenyan schools."
                }
            },
            {
                "@type": "Question",
                "name": "How does the student tracking system work?",
                "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "Kenya EduHub's student tracking system allows schools to monitor student attendance, grades, performance, and disciplinary records in real-time. Parents can access their children's progress through the parent portal, while teachers can update records from their dashboard."
                }
            },
            {
                "@type": "Question",
                "name": "How do I get started with Kenya EduHub?",
                "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "Simply register your school on the platform, provide your school details, and you'll be ready to start using all the features. The system is designed specifically for Kenyan schools with CBC curriculum support."
                }
            },
            {
                "@type": "Question",
                "name": "What features does the parent portal include?",
                "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "The parent portal includes real-time access to student grades, attendance records, fee payment status, exam results, disciplinary reports, and direct communication with teachers. Parents can also track their children's academic performance and receive SMS notifications."
                }
            },
            {
                "@type": "Question",
                "name": "Does the system support CBC curriculum?",
                "acceptedAnswer": {
                    "@type": "Answer",
                    "text": "Yes, Kenya EduHub's school management system fully supports the Competency-Based Curriculum (CBC) for Grade 1-8, Junior Secondary, and Senior Secondary levels. It includes subject management, grade tracking, and report generation aligned with CBC requirements."
                }
            }
        ]
    }
    </script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background: #F0F4F9;
            font-family: 'Google Sans', 'Roboto', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #202124;
        }

        .material-icons {
            font-size: 24px;
            vertical-align: middle;
        }

        /* Hero Section */
        .hero-section {
            background: #F0F4F9;
            padding: 64px 20px 76px;
            color: #202124;
        }

        .hero-section::before {
            content: none;
        }

        .hero-section::after {
            content: none;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(-20px, 20px); }
        }

        .hero-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 0.92fr 1.08fr;
            align-items: center;
            gap: 64px;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 107, 53, 0.1);
            color: #FF6B35;
            padding: 9px 14px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 22px;
            border: 1px solid rgba(255, 107, 53, 0.18);
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .hero-title {
            max-width: 600px;
            font-size: clamp(42px, 5vw, 64px);
            font-weight: 800;
            margin-bottom: 20px;
            line-height: 1.08;
            letter-spacing: -1.8px;
            color: #202124;
        }

        .hero-subtitle {
            font-size: 17px;
            margin: 0 0 30px;
            max-width: 540px;
            line-height: 1.75;
            color: #5f6368;
        }

        .hero-cta {
            display: flex;
            gap: 16px;
            justify-content: flex-start;
            flex-wrap: wrap;
            margin-bottom: 0;
        }

        .hero-cta .btn-primary {
            background: white;
            color: #FF6B35;
            padding: 16px 40px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        .hero-cta .btn-primary:hover {
            background: #f8f8f8;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
        }

        .hero-cta .btn-secondary {
            background: white;
            color: #202124;
            padding: 16px 40px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid #dadce0;
            cursor: pointer;
            transition: all 0.3s;
        }

        .hero-cta .btn-secondary:hover {
            background: white;
            border-color: #FF6B35;
            color: #FF6B35;
        }

        .hero-visual {
            min-height: 430px;
            position: relative;
            overflow: hidden;
            border-radius: 22px;
            background: #008000;
            box-shadow: 0 20px 48px rgba(32, 33, 36, 0.16);
        }

        .hero-slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            transition: opacity 1.25s ease;
            pointer-events: none;
        }

        .hero-slide.active {
            opacity: 1;
            z-index: 1;
        }

        .hero-slide img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
            object-position: center 48%;
            transform: scale(1.025);
            transition: transform 6s ease;
        }

        .hero-slide.active img { transform: scale(1.08); }

        .hero-slide::after {
            content: '';
            position: absolute;
            inset: 45% 0 0;
            background: linear-gradient(transparent, rgba(32, 33, 36, 0.68));
        }

        .hero-visual-caption {
            position: absolute;
            z-index: 1;
            right: 20px;
            bottom: 20px;
            left: 20px;
            padding: 18px 20px;
            background: rgba(255, 255, 255, 0.96);
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .hero-visual-icon {
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            display: grid;
            place-items: center;
            color: #008000;
            background: rgba(0, 128, 0, 0.1);
            border-radius: 12px;
        }

        .hero-visual-caption strong {
            display: block;
            color: #202124;
            font-size: 15px;
            margin-bottom: 3px;
        }

        .hero-visual-caption span:last-child {
            color: #5f6368;
            font-size: 13px;
        }

        .hero-slide-controls {
            position: absolute;
            z-index: 2;
            top: 18px;
            right: 18px;
            display: flex;
            gap: 8px;
            padding: 8px 10px;
            background: rgba(32, 33, 36, 0.34);
            border-radius: 20px;
        }

        .hero-slide-control {
            width: 9px;
            height: 9px;
            padding: 0;
            border: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.65);
            cursor: pointer;
            transition: transform 0.2s ease, background-color 0.2s ease;
        }

        .hero-slide-control[aria-current="true"] {
            background: #FF6B35;
            transform: scale(1.25);
        }

        @media (prefers-reduced-motion: reduce) {
            .hero-slide,
            .hero-slide img,
            .hero-slide-control { transition: none; }
        }

        .hero-stats {
            display: flex;
            justify-content: center;
            gap: 80px;
            margin-top: 60px;
            position: relative;
            z-index: 1;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 8px;
            color: white;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        .stat-label {
            font-size: 16px;
            opacity: 0.9;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.9);
        }

        /* Features Section */
        .features-section {
            padding: 80px 20px;
            background: #F0F4F9;
        }

        .logo-container {
            margin-top: 40px;
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }

        .site-header {
            background: #F0F4F9;
            border-bottom: 1px solid #e8eaed;
        }

        .site-nav {
            max-width: 1200px;
            min-height: 82px;
            margin: 0 auto;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        .site-nav .logo-container {
            margin: 0;
            gap: 0;
            align-items: flex-start;
        }

        .site-nav-links {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 24px;
            flex-wrap: wrap;
        }

        .site-nav-links a {
            color: #202124;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
        }

        .site-nav-links a:hover { color: #FF6B35; }

        .site-nav-links .nav-account-link {
            color: white;
            background: #FF6B35;
            border-radius: 25px;
            padding: 11px 22px;
        }

        .site-nav-links .nav-account-link:hover {
            color: white;
            background: #e55a2b;
        }

        .overview-section {
            padding: 72px 20px;
            background: #F0F4F9;
        }

        .overview-content {
            max-width: 900px;
            margin: 0 auto;
            text-align: center;
        }

        .overview-content p {
            max-width: 820px;
            margin: 0 auto 16px;
            color: #5f6368;
            font-size: 16px;
            line-height: 1.8;
        }

        .logo-cta {
            padding: 12px 32px;
            background: #FF6B35;
            color: white;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(255, 107, 53, 0.3);
        }

        .logo-cta:hover {
            background: #e55a2b;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 53, 0.4);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-title {
            font-size: 36px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 16px;
            color: #202124;
        }

        .section-subtitle {
            font-size: 18px;
            text-align: center;
            color: #5f6368;
            margin-bottom: 60px;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .feature-card {
            background: #F0F4F9;
            padding: 40px 30px;
            border-radius: 12px;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
        }

        .feature-icon {
            font-size: 48px;
            color: #5f6368;
            margin-bottom: 20px;
        }

        .feature-card h3 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 12px;
            color: #202124;
        }

        .feature-card p {
            font-size: 14px;
            color: #5f6368;
            line-height: 1.6;
        }

        /* How It Works Section */
        .how-it-works-section {
            padding: 80px 20px;
            background: #F0F4F9;
        }

        .steps-container {
            display: flex;
            justify-content: center;
            gap: 40px;
            margin-top: 60px;
        }

        .step-item {
            flex: 1;
            max-width: 300px;
            text-align: center;
        }

        .step-number {
            width: 60px;
            height: 60px;
            background: #FF6B35;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
            margin: 0 auto 20px;
        }

        .step-item h3 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 12px;
            color: #202124;
        }

        .step-item p {
            font-size: 14px;
            color: #5f6368;
            line-height: 1.6;
        }

        /* Benefits Section */
        .benefits-section {
            padding: 80px 40px;
            background: #F0F4F9;
        }

        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 40px;
            margin-top: 60px;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
            padding: 0 20px;
        }

        .benefit-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 16px;
        }

        .benefit-icon {
            font-size: 40px;
            color: #008000;
            flex-shrink: 0;
        }

        .benefit-item h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #202124;
        }

        .benefit-item p {
            font-size: 14px;
            color: #5f6368;
            line-height: 1.7;
        }

        .benefits-section {
            padding: 76px 20px 72px;
        }

        .benefits-heading {
            max-width: 760px;
            margin: 0 auto;
            text-align: center;
        }

        .benefits-eyebrow {
            display: inline-block;
            margin-bottom: 14px;
            color: #008000;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .benefits-heading .section-subtitle {
            margin: 0 auto 38px;
            max-width: 680px;
            line-height: 1.7;
        }

        .benefits-grid {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
        }

        .benefit-card {
            min-height: 220px;
            padding: 26px 24px;
            align-items: flex-start;
            gap: 0;
            background: #fff;
            border: 1px solid #e8eaed;
            border-radius: 12px;
            text-align: left;
            transition: transform 0.25s, box-shadow 0.25s, border-color 0.25s;
        }

        .benefit-card:hover {
            transform: translateY(-4px);
            border-color: rgba(255, 107, 53, 0.4);
            box-shadow: 0 10px 26px rgba(32, 33, 36, 0.08);
        }

        .benefit-card .benefit-icon {
            width: 48px;
            height: 48px;
            margin-bottom: 18px;
            display: grid;
            place-items: center;
            background: rgba(0, 128, 0, 0.09);
            border-radius: 12px;
            font-size: 25px;
        }

        .benefit-card h3 {
            margin-bottom: 9px;
            font-size: 17px;
            line-height: 1.35;
        }

        .benefit-card p {
            color: #5f6368;
            font-size: 14px;
            line-height: 1.65;
        }

        .benefits-cta {
            max-width: 1200px;
            margin: 28px auto 0;
            padding: 24px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            background: #fff;
            border: 1px solid #e8eaed;
            border-left: 4px solid #FF6B35;
            border-radius: 10px;
        }

        .benefits-cta h3 {
            margin-bottom: 5px;
            color: #202124;
            font-size: 18px;
        }

        .benefits-cta p {
            margin: 0;
            color: #5f6368;
            font-size: 14px;
            line-height: 1.6;
        }

        .benefits-cta a {
            flex: 0 0 auto;
            color: #FF6B35;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }

        .benefits-cta a:hover { text-decoration: underline; }

        @media (max-width: 900px) {
            .benefits-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 600px) {
            .benefits-grid { grid-template-columns: 1fr; gap: 14px; }
            .benefit-card { min-height: 0; }
            .benefits-cta { align-items: flex-start; flex-direction: column; padding: 22px; }
        }

        /* Auth Section */
        .auth-section {
            padding: 80px 20px 0 20px;
            background: #F0F4F9;
        }

        /* CTA Section */
        .cta-section {
            padding: 80px 20px;
            background: #F0F4F9;
            text-align: center;
        }

        .cta-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            margin-top: 40px;
        }

        .cta-button {
            padding: 16px 40px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-block;
        }

        .cta-button.primary {
            background: #FF6B35;
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(255, 107, 53, 0.3);
        }

        .cta-button.primary:hover {
            background: #e55a2b;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 53, 0.4);
        }

        .cta-button.secondary {
            background: transparent;
            color: #FF6B35;
            border: 2px solid #FF6B35;
        }

        .cta-button.secondary:hover {
            background: rgba(255, 107, 53, 0.1);
            transform: translateY(-2px);
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 32px;
            }

            .hero-subtitle {
                font-size: 16px;
            }

            .hero-stats {
                flex-direction: column;
                gap: 30px;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }

            .steps-container {
                flex-direction: column;
                gap: 30px;
            }

            .benefits-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .auth-container {
                flex-direction: column;
                padding: 30px 20px;
            }

            .auth-info {
                padding-right: 0;
                text-align: center;
            }

            .auth-form-container {
                max-width: 100%;
            }

            .footer-content {
                grid-template-columns: 1fr;
            }

            .cta-buttons {
                flex-direction: column;
                align-items: center;
            }

            .cta-button {
                width: 100%;
                max-width: 300px;
            }
        }
        
        .auth-container {
            width: 100%;
            max-width: 900px;
            padding: 48px 40px;
            display: flex;
            gap: 60px;
            align-items: center;
            margin: 0 auto;
        }
        
        .auth-info {
            flex: 1;
            padding-right: 40px;
        }

        .auth-info h1 {
            font-size: 28px;
            font-weight: 600;
            color: #202124;
            margin-bottom: 16px;
        }

        .auth-info p {
            font-size: 14px;
            color: #5f6368;
            line-height: 1.6;
            margin-bottom: 12px;
        }
        
        .auth-form-container {
            flex: 1;
            max-width: 450px;
            width: 100%;
        }
        
        .auth-tabs {
            display: flex;
            gap: 16px;
            margin-bottom: 32px;
            border-bottom: 1px solid #e8eaed;
        }
        
        .auth-tab {
            padding: 12px 16px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            font-size: 14px;
            font-weight: 500;
            color: #5f6368;
            cursor: pointer;
            transition: color 0.2s, border-color 0.2s;
            font-family: inherit;
        }
        
        .auth-tab:hover {
            color: #202124;
        }
        
        .auth-tab.active {
            color: #FF6B35;
            border-bottom-color: #FF6B35;
        }
        
        .auth-form h2 {
            font-size: 24px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 8px;
            text-align: center;
        }

        .auth-form p {
            font-size: 14px;
            color: #5f6368;
            margin-bottom: 32px;
            text-align: center;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: #5f6368;
            margin-bottom: 8px;
            letter-spacing: 0.3px;
        }
        
        .form-control {
            width: 100%;
            padding: 13px 15px;
            font-size: 16px;
            border: 1px solid #dadce0;
            border-radius: 25px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            font-family: inherit;
            background: #F0F4F9;
        }

        .form-control:focus {
            border-color: #FF6B35;
            box-shadow: 0 0 0 2px rgba(255, 107, 53, 0.2);
        }
        
        .form-control::placeholder {
            color: #9aa0a6;
        }
        
        .form-control small {
            display: block;
            margin-top: 4px;
            font-size: 12px;
            color: #5f6368;
        }
        
        .btn-primary {
            width: 100%;
            padding: 12px 24px;
            background: #FF6B35;
            color: white;
            border: 2px solid #FF6B35;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: inherit;
            margin-top: 8px;
        }
        
        .btn-primary:hover {
            background: #e55a2b;
            border-color: #e55a2b;
            color: white;
        }
        
        .btn-primary:active {
            background: #cc4a20;
            border-color: #cc4a20;
        }
        
        .forgot-link {
            display: inline-block;
            margin-top: 8px;
            font-size: 14px;
            color: #FF6B35;
            text-decoration: none;
        }
        
        .forgot-link:hover {
            text-decoration: underline;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        @media (max-width: 900px) {
            .hero-title {
                font-size: 36px;
            }

            .hero-subtitle {
                font-size: 16px;
            }

            .hero-stats {
                gap: 40px;
            }

            .features-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }

            .steps-container {
                gap: 30px;
            }

            .auth-container {
                flex-direction: column;
                max-width: 450px;
                gap: 32px;
                padding: 32px 24px;
            }

            .auth-info {
                padding-right: 0;
                text-align: center;
            }

            .auth-form-container {
                max-width: 100%;
            }
        }
        
        @media (max-width: 768px) {
            .auth-container {
                flex-direction: column;
                padding: 30px 20px;
            }

            .auth-info {
                padding-right: 0;
                text-align: center;
            }

            .auth-info h1 { font-size: 24px; }
            .auth-info p { font-size: 14px; }
            .auth-form-container { max-width: 100%; }
        }

        @media (max-width: 480px) {
            .auth-container { padding: 20px 16px; }
            .auth-info h1 { font-size: 20px; }
            .auth-info p { font-size: 13px; }
            .form-control { padding: 12px 14px; font-size: 15px; }
            .btn-primary { padding: 11px 20px; font-size: 14px; }
            .auth-tabs { gap: 12px; }
            .auth-tab { padding: 10px 12px; font-size: 13px; }
        }

        /* Final layout refinements; retain the established Kenya EduHub palette. */
        .feature-card {
            background: #fff;
            border: 1px solid #e8eaed;
        }

        .feature-card:hover { border-color: rgba(255, 107, 53, 0.35); }

        .auth-section { padding: 64px 20px 72px; }

        .auth-container {
            max-width: 1100px;
            background: #fff;
            border: 1px solid #e8eaed;
            border-radius: 16px;
            box-shadow: 0 12px 36px rgba(32, 33, 36, 0.08);
        }

        .auth-form-container {
            padding: 24px;
            background: #F0F4F9;
            border: 1px solid #e8eaed;
            border-radius: 12px;
        }

        @media (max-width: 768px) {
            .hero-section { padding: 44px 20px 56px; }
            .hero-content { grid-template-columns: 1fr; gap: 32px; }
            .hero-title { font-size: 42px; letter-spacing: -1px; }
            .hero-visual { min-height: 330px; }
            .site-nav { align-items: flex-start; flex-direction: column; }
            .site-nav-links { justify-content: flex-start; gap: 14px 18px; }
            .auth-form-container { padding: 18px; }
        }

        @media (max-width: 480px) {
            .hero-title { font-size: 36px; }
            .hero-cta { align-items: stretch; flex-direction: column; }
            .hero-cta .btn-primary,
            .hero-cta .btn-secondary { width: 100%; text-align: center; }
            .hero-visual { min-height: 280px; }
        }
    </style>
</head>
<body class="login-page">
    <header class="site-header">
        <nav class="site-nav" aria-label="Main navigation">
            <div class="logo-container">
                <?php require_once __DIR__ . '/../includes/logo.php'; ?>
            </div>
            <div class="site-nav-links">
                <a href="#overview">About</a>
                <a href="#features">School Features</a>
                <a href="#how-it-works">How It Works</a>
                <a href="#auth-section" class="nav-account-link">Login / Register</a>
            </div>
        </nav>
    </header>

    <section class="hero-section">
        <div class="hero-content">
            <div class="hero-copy">
                <span class="hero-badge"><span class="material-icons" aria-hidden="true">verified</span> Built for Kenyan schools</span>
                <h1 class="hero-title">More time for teaching. Less time managing.</h1>
                <p class="hero-subtitle">Bring student records, fees, attendance and communication into one clear view, so your school team can focus on learners.</p>
                <div class="hero-cta">
                    <a href="#auth-section" class="btn-primary">Access Your School</a>
                    <a href="#features" class="btn-secondary">Explore Features</a>
                </div>
            </div>
            <div class="hero-visual" id="heroSlideshow" aria-label="Kenya EduHub school images">
                <div class="hero-slide active" aria-hidden="false">
                    <img src="../assets/images/back.jpg" alt="Students studying together around a laptop" fetchpriority="high">
                </div>
                <div class="hero-slide" aria-hidden="true">
                    <img src="../assets/images/Anjeline-C0XI691E.jpg" alt="Students learning together in a computer lab" loading="lazy">
                </div>
                <div class="hero-slide-controls" role="group" aria-label="Choose a hero image">
                    <button class="hero-slide-control" type="button" aria-label="Show first image" aria-current="true"></button>
                    <button class="hero-slide-control" type="button" aria-label="Show second image" aria-current="false"></button>
                </div>
                <div class="hero-visual-caption">
                    <span class="hero-visual-icon material-icons" aria-hidden="true">school</span>
                    <div>
                        <strong>Learning works better together</strong>
                        <span>Tools that connect classrooms, staff and families</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="overview-section" id="overview">
        <div class="overview-content">
            <h2 class="section-title">Who We Are</h2>
            <p>Kenya EduHub is a comprehensive digital platform designed specifically for Kenyan schools to streamline administration, enhance communication, and improve educational outcomes.</p>
            <p>Bring student management, parent access, teacher tools, fee tracking, attendance and CBC curriculum support together in one place.</p>
        </div>
    </section>

    <!-- School services and features -->
    <section class="features-section">
        <div class="container" id="features">
            <h2 class="section-title">School Management Services</h2>
            <p class="section-subtitle">Everything your school needs, organised in one platform</p>

            <div class="features-grid">
                <div class="feature-card">
                    <span class="material-icons feature-icon">school</span>
                    <h3>Student Management</h3>
                    <p>Complete student records management with enrollment, admission tracking, personal profiles, academic history, disciplinary records, and comprehensive data management for every student from admission to graduation.</p>
                </div>
                <div class="feature-card">
                    <span class="material-icons feature-icon">groups</span>
                    <h3>Class & Stream Management</h3>
                    <p>Organize classes, streams, and subjects efficiently. Assign teachers to specific classes, manage class schedules, track student assignments to classes and streams, and maintain structured academic organization.</p>
                </div>
                <div class="feature-card">
                    <span class="material-icons feature-icon">people</span>
                    <h3>Parent Portal</h3>
                    <p>Real-time access for parents to monitor their children's progress, attendance records, fee payment status, exam results, disciplinary reports, and direct communication with teachers via SMS and email notifications.</p>
                </div>
                <div class="feature-card">
                    <span class="material-icons feature-icon">trending_up</span>
                    <h3>Performance Tracking</h3>
                    <p>Track student performance with detailed analytics, comparative reports, grade management, subject-wise performance analysis, trend identification, and data-driven insights to improve academic outcomes.</p>
                </div>
                <div class="feature-card">
                    <span class="material-icons feature-icon">fact_check</span>
                    <h3>Attendance System</h3>
                    <p>Digital attendance tracking with automated reports, absence notifications to parents, pattern analysis, attendance percentage calculations, and daily/weekly/monthly attendance summaries for administrative oversight.</p>
                </div>
                <div class="feature-card">
                    <span class="material-icons feature-icon">payments</span>
                    <h3>Fee Management</h3>
                    <p>Streamline fee collection with automated invoicing, payment tracking, receipt generation, balance statements, payment reminders via SMS, and comprehensive financial reporting for school administrators.</p>
                </div>
                <div class="feature-card">
                    <span class="material-icons feature-icon">menu_book</span>
                    <h3>Exam & Grading</h3>
                    <p>Complete exam management with automated grading, report card generation, subject-wise assessment, term reports, performance analytics, and CBC-compliant grading scales and report formats.</p>
                </div>
                <div class="feature-card">
                    <span class="material-icons feature-icon">schedule</span>
                    <h3>Timetable Management</h3>
                    <p>Create and manage school timetables, assign teachers to classes, schedule exams and activities, avoid scheduling conflicts, and share timetables with teachers, students, and parents seamlessly.</p>
                </div>
                <div class="feature-card">
                    <span class="material-icons feature-icon">abc</span>
                    <h3>CBC Curriculum Support</h3>
                    <p>Full support for Competency-Based Curriculum with assessment tools, learning activity tracking, rubric-based grading, progress reports aligned with CBC requirements, and strand/sub-strand management.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-works-section" id="how-it-works">
        <div class="container">
            <h2 class="section-title">How Kenya EduHub Works</h2>
            <p class="section-subtitle">A simple three-step process to transform your school administration</p>
            
            <div class="steps-container">
                <div class="step-item">
                    <div class="step-number">1</div>
                    <h3>Register Your School</h3>
                    <p>Sign up with your school details including name, contact information, county, school type (Primary, Secondary, College, or University), and address. The registration process is straightforward and takes only a few minutes to complete.</p>
                </div>
                <div class="step-item">
                    <div class="step-number">2</div>
                    <h3>Setup Your School</h3>
                    <p>Configure your school by adding students, teachers, classes, streams, and subjects. Import data easily from spreadsheets, set up academic sessions, define fee structures, and customize the system to match your school's specific requirements and workflows.</p>
                </div>
                <div class="step-item">
                    <div class="step-number">3</div>
                    <h3>Start Managing</h3>
                    <p>Begin using all features immediately - track attendance, manage grades, handle fee payments, generate reports, communicate with parents, and streamline your entire school administration process from one centralized dashboard accessible from any device.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Benefits Section -->
    <section class="benefits-section">
        <div class="benefits-heading">
            <span class="benefits-eyebrow">A better way to run school</span>
            <h2 class="section-title">Why Choose Kenya EduHub?</h2>
            <p class="section-subtitle">Practical tools for the daily work of running a school, from the classroom to the office and home.</p>
        </div>

        <div class="benefits-grid">
            <article class="benefit-item benefit-card">
                <span class="material-icons benefit-icon" aria-hidden="true">dashboard</span>
                <h3>School operations in one place</h3>
                <p>Keep student records, classes, staff, fees and attendance together. Teams can find the information they need without switching between separate tools.</p>
            </article>
            <article class="benefit-item benefit-card">
                <span class="material-icons benefit-icon" aria-hidden="true">groups</span>
                <h3>Clearer family communication</h3>
                <p>Give parents access to attendance, results and fee updates, with school communication connected to the records staff already manage.</p>
            </article>
            <article class="benefit-item benefit-card">
                <span class="material-icons benefit-icon" aria-hidden="true">insights</span>
                <h3>Useful academic insight</h3>
                <p>Review grades and performance by learner, subject or class, then use reports to spot progress and areas that need attention.</p>
            </article>
            <article class="benefit-item benefit-card">
                <span class="material-icons benefit-icon" aria-hidden="true">menu_book</span>
                <h3>Support for CBC workflows</h3>
                <p>Record assessments, track learning progress and manage strands and sub-strands alongside your school's wider academic records.</p>
            </article>
            <article class="benefit-item benefit-card">
                <span class="material-icons benefit-icon" aria-hidden="true">devices</span>
                <h3>Access across your devices</h3>
                <p>Use the school portal on desktop, tablet or mobile, so authorised staff can work with school information wherever they are.</p>
            </article>
            <article class="benefit-item benefit-card">
                <span class="material-icons benefit-icon" aria-hidden="true">shield</span>
                <h3>Account-based access</h3>
                <p>School users sign in to access their portal, with school records available through authenticated accounts.</p>
            </article>
            </div>

        <div class="benefits-cta">
            <div>
                <h3>Bring your school's daily work together</h3>
                <p>Explore the tools for learners, staff, families and administration in one connected platform.</p>
            </div>
            <a href="#features">Explore school features <span aria-hidden="true">→</span></a>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2 class="section-title">Ready to organise your school?</h2>
            <p class="section-subtitle">Create your school account or access your dashboard to get started.</p>
            <div class="cta-buttons">
                <a href="#auth-section" class="cta-button primary">Login or Register</a>
                <a href="#overview" class="cta-button secondary">Learn More</a>
            </div>
        </div>
    </section>

    <!-- Login/Register Section -->
    <section class="auth-section" id="auth-section">
        <div class="auth-container">
        <div class="auth-info">
            <h2 class="section-title" style="text-align:left">Get Started with Kenya EduHub</h2>
            <p>Sign in to your school dashboard or register your school to bring administration, learning and communication together.</p>
            <p>Our platform supports schools across Kenya with student records, parent access, teacher tools, fee management, attendance tracking and CBC curriculum workflows.</p>
        </div>
        
        <div class="auth-form-container">
            <div class="auth-tabs">
                <button class="auth-tab active" data-tab="login">Login</button>
                <button class="auth-tab" data-tab="register">Register School</button>
            </div>
            
            <!-- Login Form -->
            <div class="tab-content active" id="login">
                <div class="auth-form">
                    <h2>Welcome Back</h2>
                    <p>Login to access your school dashboard</p>

                    <div id="loginError" class="error-message" style="display: none; background: #fee; color: #c33; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; border: 1px solid #fcc;"></div>

                    <form id="loginForm">
                        <div class="form-group">
                            <label for="loginEmail">Email</label>
                            <input type="email" class="form-control" id="loginEmail" placeholder="Enter your email" required autocomplete="email">
                        </div>
                        <div class="form-group">
                            <label for="loginPassword">Password</label>
                            <input type="password" class="form-control" id="loginPassword" placeholder="Enter your password" required autocomplete="current-password">
                        </div>
                        <a href="#" class="forgot-link">Forgot Password?</a>
                        <button type="submit" class="btn-primary">Login to Dashboard</button>
                    </form>
                </div>
            </div>
            
            <!-- Register Form -->
            <div class="tab-content" id="register">
                <div class="auth-form">
                    <h2>Register Your School</h2>
                    <p>Join Kenya EduHub and transform your school management</p>

                    <div id="registerMessage" class="message" style="display: none; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; border: 1px solid;"></div>

                    <form id="registerForm">
                        <div class="form-group">
                            <label for="schoolName">School Name</label>
                            <input type="text" class="form-control" id="schoolName" placeholder="Enter school name" required>
                        </div>
                        <div class="form-group">
                            <label for="schoolEmail">Email</label>
                            <input type="email" class="form-control" id="schoolEmail" placeholder="Enter school email" required autocomplete="email">
                        </div>
                        <div class="form-group">
                            <label for="schoolPhone">Phone Number</label>
                            <input type="tel" class="form-control" id="schoolPhone" placeholder="Enter phone number" required>
                        </div>
                        <div class="form-group">
                            <label for="schoolPassword">Password</label>
                            <input type="password" class="form-control" id="schoolPassword" placeholder="Create password (min 8 characters)" required autocomplete="new-password">
                            <small>Minimum 8 characters</small>
                        </div>
                        <div class="form-group">
                            <label for="schoolCounty">County</label>
                            <input type="text" class="form-control" id="schoolCounty" placeholder="Enter county" required>
                        </div>
                        <div class="form-group">
                            <label for="schoolType">School Type</label>
                            <select class="form-control" id="schoolType" required>
                                <option value="">Select Type</option>
                                <option value="Primary">Primary</option>
                                <option value="Secondary">Secondary</option>
                                <option value="College">College</option>
                                <option value="University">University</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="admissionPrefix">Admission Prefix</label>
                            <input type="text" class="form-control" id="admissionPrefix" placeholder="e.g., TKNP/B">
                            <small>Optional: Prefix for student admission numbers</small>
                        </div>
                        <div class="form-group">
                            <label for="schoolAddress">Address</label>
                            <textarea class="form-control" id="schoolAddress" rows="2" placeholder="Enter school address" required></textarea>
                        </div>
                        <button type="submit" class="btn-primary">Register School</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Smoothly rotate the hero photos; leave motion under the visitor's control when requested.
        const heroSlideshow = document.getElementById('heroSlideshow');
        if (heroSlideshow) {
            const heroSlides = Array.from(heroSlideshow.querySelectorAll('.hero-slide'));
            const heroControls = Array.from(heroSlideshow.querySelectorAll('.hero-slide-control'));
            const reduceHeroMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            let activeHeroSlide = 0;

            const showHeroSlide = (index) => {
                activeHeroSlide = index;
                heroSlides.forEach((slide, slideIndex) => {
                    const isActive = slideIndex === activeHeroSlide;
                    slide.classList.toggle('active', isActive);
                    slide.setAttribute('aria-hidden', String(!isActive));
                    heroControls[slideIndex].setAttribute('aria-current', String(isActive));
                });
            };

            heroControls.forEach((control, index) => {
                control.addEventListener('click', () => showHeroSlide(index));
            });

            if (!reduceHeroMotion && heroSlides.length > 1) {
                window.setInterval(() => {
                    if (!document.hidden) showHeroSlide((activeHeroSlide + 1) % heroSlides.length);
                }, 5500);
            }
        }

        // Tab switching
        document.querySelectorAll('.auth-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                this.classList.add('active');
                document.getElementById(this.dataset.tab).classList.add('active');
            });
        });
        
        // Login Form Handler
        document.getElementById('loginForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const email = document.getElementById('loginEmail').value;
            const password = document.getElementById('loginPassword').value;
            const errorDiv = document.getElementById('loginError');

            // Hide error on new submission
            errorDiv.style.display = 'none';

            try {
                const response = await fetch('api/login.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ email, password })
                });

                const data = await response.json();

                if (data.success) {
                    window.location.href = 'dashboard';
                } else {
                    errorDiv.textContent = data.error || 'Login failed';
                    errorDiv.style.display = 'block';
                }
            } catch (error) {
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.style.display = 'block';
            }
        });
        
        // Register Form Handler
        document.getElementById('registerForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const schoolData = {
                school_name: document.getElementById('schoolName').value,
                email: document.getElementById('schoolEmail').value,
                password: document.getElementById('schoolPassword').value,
                phone: document.getElementById('schoolPhone').value,
                county: document.getElementById('schoolCounty').value,
                school_type: document.getElementById('schoolType').value,
                admission_prefix: document.getElementById('admissionPrefix').value,
                address: document.getElementById('schoolAddress').value
            };

            const messageDiv = document.getElementById('registerMessage');

            // Hide message on new submission
            messageDiv.style.display = 'none';

            try {
                const response = await fetch('api/register.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(schoolData)
                });

                const data = await response.json();

                if (data.success) {
                    messageDiv.textContent = 'Registration successful! Your account is pending approval. You will be notified once approved.';
                    messageDiv.style.background = '#e8f5e9';
                    messageDiv.style.color = '#2e7d32';
                    messageDiv.style.borderColor = '#c8e6c9';
                    messageDiv.style.display = 'block';
                    document.getElementById('registerForm').reset();
                    setTimeout(() => {
                        document.querySelector('[data-tab="login"]').click();
                    }, 2000);
                } else {
                    messageDiv.textContent = data.error || 'Registration failed';
                    messageDiv.style.background = '#fee';
                    messageDiv.style.color = '#c33';
                    messageDiv.style.borderColor = '#fcc';
                    messageDiv.style.display = 'block';
                }
            } catch (error) {
                messageDiv.textContent = 'An error occurred. Please try again.';
                messageDiv.style.background = '#fee';
                messageDiv.style.color = '#c33';
                messageDiv.style.borderColor = '#fcc';
                messageDiv.style.display = 'block';
            }
        });
    </script>
</br>
</br>
</br>
</br>

    <?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
<?php
    exit;
}

// Handle logout route
if ($route === 'logout') {
    // Delete session from database
    if (isset($_SESSION['school_id'])) {
        try {
            $session_token = $_SESSION['school_session_token'] ?? '';
            if ($session_token) {
                $stmt = $pdo->prepare("DELETE FROM school_sessions WHERE session_token = ?");
                $stmt->execute([$session_token]);
            }
        } catch (PDOException $e) {
            error_log("Failed to delete school session: " . $e->getMessage());
        }
    }

    // Destroy session
    session_unset();
    session_destroy();

    header('Location: login');
    exit;
}

// Authentication check for all other routes
if (!isset($_SESSION['school_id']) || !isset($_SESSION['school_token'])) {
    header('Location: login');
    exit;
}

// Verify school session token is valid
try {
    $session_token = $_SESSION['school_token'];
    $stmt = $pdo->prepare("SELECT * FROM school_sessions WHERE session_token = ? AND expires_at > NOW()");
    $stmt->execute([$session_token]);
    $session = $stmt->fetch();
    
    if (!$session) {
        // Invalid or expired session
        session_unset();
        session_destroy();
        header('Location: login');
        exit;
    }
} catch (PDOException $e) {
    error_log("Session verification failed: " . $e->getMessage());
    header('Location: login');
    exit;
}

// Route to the appropriate page
$page_file = __DIR__ . "/{$route}.php";

if (file_exists($page_file)) {
    require $page_file;
} else {
    header('HTTP/1.0 404 Not Found');
    require __DIR__ . '/../404.php';
    exit;
}
?>
