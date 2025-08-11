<?php
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found - Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .error-container {
            text-align: center;
            color: white;
        }
        .error-code {
            font-size: 8rem;
            font-weight: bold;
            text-shadow: 3px 3px 0px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 error-container">
                <div class="error-code">404</div>
                <h1>Page Not Found</h1>
                <p class="lead">The page you're looking for doesn't exist or has been moved.</p>
                
                <div class="mt-4">
                    <a href="<?php echo BASE_URL; ?>" class="btn btn-light btn-lg me-3">
                        <i class="fas fa-home"></i> Go Home
                    </a>
                    <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                </div>
                
                <div class="mt-5">
                    <h5>Common Pages:</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo BASE_URL; ?>checkin.php" class="text-light">Check-in Page</a></li>
                        <li><a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="text-light">Admin Dashboard</a></li>
                        <li><a href="<?php echo BASE_URL; ?>admin/events.php" class="text-light">Events Management</a></li>
                    </ul>
                </div>
                
                <?php if (isset($_GET['debug']) && $_GET['debug'] === '1'): ?>
                <div class="mt-4 p-3 bg-dark bg-opacity-25 rounded">
                    <h6>Debug Information:</h6>
                    <small>
                        Requested URL: <?php echo $_SERVER['REQUEST_URI']; ?><br>
                        Base URL: <?php echo BASE_URL; ?><br>
                        Script Name: <?php echo $_SERVER['SCRIPT_NAME']; ?>
                    </small>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://kit.fontawesome.com/your-fontawesome-kit.js"></script>
</body>
</html>
