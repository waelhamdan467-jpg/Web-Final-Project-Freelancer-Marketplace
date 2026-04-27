<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Freelance Marketplace</title>

    <link rel="stylesheet" href="../style/Style.css">
    <link rel="stylesheet" href="../style/header.css">
    <link rel="stylesheet" href="../style/class.css">
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/footer.css">
</head>

<body>

    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <main>
        <article class="home-intro">
            <section class="intro-section">
                <h1>Welcome to Freelance Services Marketplace</h1>
                <p>
                    The Freelance Services Marketplace is a web-based platform designed to connect
                    <strong>clients</strong> seeking professional services with <strong>freelancers</strong>
                    offering their expertise across multiple categories such as <em>web development, graphic design, writing, digital marketing</em>, and more.
                </p>
            </section>

            <section class="system-overview">
                <h2>Project Overview</h2>
                <p>
                    This system provides a complete online marketplace for freelance services where:
                </p>
                <ul>
                    <li><strong>Clients</strong> can browse services, filter by category, search for specific offerings, and place orders.</li>
                    <li><strong>Freelancers</strong> can create and manage their services, receive orders, deliver work, and respond to revision requests.</li>
                    <li>The platform includes <strong>role-based access control</strong>, distinguishing clients from freelancers, and ensuring proper authorization for each action.</li>
                    <li>Orders are tracked from placement to completion, supporting features such as <strong>revision requests, order delivery, and status updates</strong>.</li>
                    <li>Attached files can be uploaded and downloaded, allowing seamless communication and submission of deliverables between clients and freelancers.</li>
                    <li>The system maintains a history of all transactions, including revisions, to provide transparency and accountability for both parties.</li>
                </ul>
            </section>

            <section class="getting-started">
                <h2>Getting Started</h2>
                <p>
                    To explore the platform, you can start by signing up as either a client or a freelancer.
                    Clients can browse available services and place orders, while freelancers can showcase their skills
                    and manage their active projects.
                </p>
                <a href="Sign_up.php" class="btnsi">Sign Up</a>
            </section>

            <section class="system-benefits">
                <h2>Key Features</h2>
                <ul>
                    <li>Comprehensive <strong>order management</strong> system with status tracking and timeline visualization.</li>
                    <li>Secure <strong>user authentication</strong> and session management.</li>
                    <li>File management for service requirements and deliverables.</li>
                    <li>Revision management with limits and tracking of accepted/rejected requests.</li>
                    <li>User-friendly interface designed with <strong>CSS Grid</strong> and <strong>Flexbox</strong>.</li>
                    <li>Advanced search and filtering for services to improve client experience.</li>
                </ul>
            </section>
        </article>
    </main>

    <?php include "footer.php"; ?>

</body>

</html>